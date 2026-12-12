<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SyncQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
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
    ) {}

    /**
     * Queue a refresh for a saved template or theme, replacing any still waiting for it.
     * Does nothing when automatic screenshots are off, the panel has no capture configured, or
     * the queue is the sync driver.
     */
    public static function queueFor(Model $record): void
    {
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

        Cache::put(static::cacheKey($class, $record->getKey()), $token, now()->addMinutes($minutes + 60));

        static::dispatch($class, $record->getKey(), $token)
            ->delay(now()->addMinutes($minutes))
            ->afterCommit();
    }

    public function handle(): void
    {
        if (Cache::get(static::cacheKey($this->modelClass, $this->recordId)) !== $this->token) {
            return; // A later save queued its own refresh.
        }

        // Host scopes must not hide the record from its own refresh; a deleted one is skipped.
        $record = $this->modelClass::query()->withoutGlobalScopes()->find($this->recordId);

        if ($record === null || (method_exists($record, 'trashed') && $record->trashed())) {
            return;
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

        Cache::forget(static::cacheKey($this->modelClass, $this->recordId));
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

    protected static function captureConfigured(): bool
    {
        try {
            return EmailTemplatesPlugin::get()->hasScreenshotCapture();
        } catch (Throwable) {
            return false; // No panel with the plugin in this process.
        }
    }

    protected static function cacheKey(string $modelClass, int|string $id): string
    {
        return 'vb-email-templates:screenshot-refresh:'.md5($modelClass).':'.$id;
    }
}
