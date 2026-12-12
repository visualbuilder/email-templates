<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Jobs;

use Filament\Facades\Filament;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SyncQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Throwable;
use Visualbuilder\EmailTemplates\EmailTemplatesPlugin;
use Visualbuilder\EmailTemplates\Models\EmailTemplate;
use Visualbuilder\EmailTemplates\Models\EmailTemplateTheme;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateThemeResource;

/**
 * Retakes the screenshot of an email template or theme a few minutes after it was saved.
 *
 * Each save queues one of these with a delay and writes its token to the cache. A later save
 * writes a new token, so when an earlier job wakes it finds it has been replaced and does
 * nothing: a run of quick edits produces one screenshot, taken from the content as it is when
 * the last job runs. Nobody asked for the capture, so a failure is logged and tells no one.
 */
class RefreshScreenshot implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function __construct(
        public string $modelClass,
        public int|string $recordId,
        public string $token,
        public ?int $queuedAt = null,
    ) {}

    /**
     * Queue a refresh for a saved template or theme, replacing any still waiting for it.
     * Does nothing when automatic screenshots are off, no panel has a capture configured, or
     * the queue is the sync driver. It never throws: a screenshot must not fail the save, or
     * stop the listeners that run after it.
     */
    public static function queueFor(Model $record): void
    {
        try {
            if (! config('filament-email-templates.screenshots.auto', true) || ! static::captureConfigured()) {
                return;
            }

            // A sync queue runs the job inside the save and ignores the delay: every save would
            // wait on a capture. Automatic screenshots need a real queue.
            if (Queue::connection() instanceof SyncQueue) {
                return;
            }

            $minutes = max(0, (int) config('filament-email-templates.screenshots.delay_minutes', 3));
            $token = (string) Str::uuid();

            // The package's lists read screenshots from its own model classes, so a host subclass
            // is refreshed as its package class or the new screenshot would be stored where no
            // list looks for it.
            $class = match (true) {
                $record instanceof EmailTemplate => EmailTemplate::class,
                $record instanceof EmailTemplateTheme => EmailTemplateTheme::class,
                default => $record::class,
            };
            $id = $record->getKey();

            // After the commit, token and job together: a save that rolls back must not replace
            // the token of a refresh still waiting for the last committed save.
            DB::afterCommit(function () use ($class, $id, $token, $minutes): void {
                Cache::put(static::cacheKey($class, $id), $token, now()->addDay());

                static::dispatch($class, $id, $token, now()->getTimestamp())->delay(now()->addMinutes($minutes));
            });
        } catch (Throwable $e) {
            Log::warning('RefreshScreenshot: the refresh could not be queued.', [
                'record_type' => $record::class,
                'record_id' => $record->getKey(),
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function handle(): void
    {
        // A different token means a later save queued its own refresh. No token at all (it
        // expired while the queue was down) means nothing replaced this one, so it still runs.
        $current = Cache::get(static::cacheKey($this->modelClass, $this->recordId));

        if ($current !== null && $current !== $this->token) {
            return;
        }

        // Host scopes must not hide the record from its own refresh; a deleted one is skipped.
        $record = $this->modelClass::query()->withoutGlobalScopes()->find($this->recordId);

        if ($record === null || (method_exists($record, 'trashed') && $record->trashed())) {
            return;
        }

        // A screenshot stored since this refresh was queued was uploaded or captured by a
        // person (the theme form saves its upload just after the save): leave it alone.
        if ($this->queuedAt !== null && $record instanceof HasMedia) {
            $latest = $record->getMedia('screenshot')->max('created_at');

            if ($latest !== null && $latest->getTimestamp() >= $this->queuedAt) {
                return;
            }
        }

        try {
            $html = $this->html($record);
        } catch (Throwable $e) {
            Log::warning('RefreshScreenshot: the record failed to render.', [
                'record_type' => $this->modelClass,
                'record_id' => $this->recordId,
                'error' => $e->getMessage(),
            ]);

            return;
        }

        if ($html === null) {
            return;
        }

        // Nobody asked for this capture, so a host without a working capture set-up (no
        // callback, a missing browser or service) gets a log line, never a failed job.
        try {
            (new CaptureEmailScreenshot($record, $html))->handle();
        } catch (Throwable $e) {
            Log::warning('RefreshScreenshot: the capture failed.', [
                'record_type' => $this->modelClass,
                'record_id' => $this->recordId,
                'error' => $e->getMessage(),
            ]);
        }

        // Only clear this refresh's own token: a save made while the capture ran has written a
        // newer one, and its refresh must still run.
        if (Cache::get(static::cacheKey($this->modelClass, $this->recordId)) === $this->token) {
            Cache::forget(static::cacheKey($this->modelClass, $this->recordId));
        }
    }

    /**
     * The HTML to capture: a template renders itself; a theme renders the first template in
     * its colours, as the Capture Screenshot action on the theme list does.
     */
    protected function html(Model $record): ?string
    {
        if ($record instanceof EmailTemplateTheme) {
            $sample = EmailTemplate::query()->first();

            return $sample === null ? null : EmailTemplateThemeResource::screenshotHtml($record, $sample);
        }

        /** @var EmailTemplate $record */
        return view($record->renderViewPath(), ['data' => $record->getEmailPreviewData()])->render();
    }

    /**
     * True when any panel carries the plugin with a capture callback. Not only the current
     * panel: a template can be saved from another panel, a command or a queue worker.
     */
    protected static function captureConfigured(): bool
    {
        $id = app(EmailTemplatesPlugin::class)->getId();

        foreach (Filament::getPanels() as $panel) {
            if ($panel->hasPlugin($id) && $panel->getPlugin($id)->hasScreenshotCapture()) {
                return true;
            }
        }

        return false;
    }

    protected static function cacheKey(string $modelClass, int|string $id): string
    {
        return 'vb-email-templates:screenshot-refresh:'.md5($modelClass).':'.$id;
    }
}
