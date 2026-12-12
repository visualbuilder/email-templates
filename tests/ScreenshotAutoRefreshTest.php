<?php

use Illuminate\Support\Facades\Queue;
use Visualbuilder\EmailTemplates\EmailTemplatesPlugin;
use Visualbuilder\EmailTemplates\Jobs\RefreshScreenshot;
use Visualbuilder\EmailTemplates\Models\EmailTemplate;
use Visualbuilder\EmailTemplates\Models\EmailTemplateTheme;

/** A 1x1 PNG, so the media library accepts what the fake capture returns. */
function fakeScreenshotCapture(array &$captured): void
{
    EmailTemplatesPlugin::get()->screenshotCapture(function (string $html) use (&$captured): array {
        $captured[] = $html;

        return [
            'image' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='),
            'contentType' => 'image/png',
        ];
    });
}

it('queues a delayed screenshot refresh when a template or theme is saved', function () {
    $captured = [];
    fakeScreenshotCapture($captured);
    Queue::fake();

    $template = EmailTemplate::factory()->create();
    $theme = EmailTemplateTheme::factory()->create();

    Queue::assertPushed(RefreshScreenshot::class, fn (RefreshScreenshot $job): bool => $job->modelClass === $template::class
        && $job->recordId === $template->getKey()
        && now()->addMinutes(3)->diffInSeconds($job->delay, true) < 5);
    Queue::assertPushed(RefreshScreenshot::class, fn (RefreshScreenshot $job): bool => $job->modelClass === $theme::class && $job->recordId === $theme->getKey());
});

it('queues nothing when capture is not configured, when switched off, or when nothing changed', function () {
    Queue::fake();

    $template = EmailTemplate::factory()->create();
    Queue::assertNotPushed(RefreshScreenshot::class);

    $captured = [];
    fakeScreenshotCapture($captured);

    $template->save();
    $template->touch();
    Queue::assertNotPushed(RefreshScreenshot::class);

    config(['filament-email-templates.screenshots.auto' => false]);
    $template->update(['subject' => 'Changed while switched off']);
    Queue::assertNotPushed(RefreshScreenshot::class);
});

it('takes one screenshot for a run of saves, from the content as it is when the last job runs', function () {
    $captured = [];
    fakeScreenshotCapture($captured);
    Queue::fake();
    $this->makeTheme(); // A template renders in its theme.

    $template = EmailTemplate::factory()->create(['subject' => 'First subject']);
    $template->update(['content' => '<p>Second edit marker</p>']);
    $template->update(['content' => '<p>Final edit marker</p>']);

    $jobs = Queue::pushed(RefreshScreenshot::class)->filter(fn (RefreshScreenshot $job): bool => $job->modelClass === $template::class && $job->recordId === $template->getKey())->values();

    expect($jobs)->toHaveCount(3);

    $jobs->each(fn (RefreshScreenshot $job) => $job->handle());

    expect($captured)->toHaveCount(1)
        ->and($captured[0])->toContain('Final edit marker')
        ->and($template->fresh()->getMedia('screenshot'))->toHaveCount(1);
});

it('skips a record deleted before its refresh runs', function () {
    $captured = [];
    fakeScreenshotCapture($captured);
    Queue::fake();

    $template = EmailTemplate::factory()->create();
    $job = Queue::pushed(RefreshScreenshot::class)->last();
    $template->delete();

    $job->handle();

    expect($captured)->toBe([]);
});

it('never captures inside the save on a sync queue', function () {
    $captured = [];
    fakeScreenshotCapture($captured);
    config(['queue.default' => 'sync']);
    $this->makeTheme();

    EmailTemplate::factory()->create()->update(['subject' => 'Saved on a sync queue']);

    expect($captured)->toBe([]);
});

it('logs and carries on when the capture set-up throws', function () {
    EmailTemplatesPlugin::get()->screenshotCapture(fn (string $html) => throw new RuntimeException('No browser installed'));
    Queue::fake();
    $this->makeTheme();

    $template = EmailTemplate::factory()->create();
    $job = Queue::pushed(RefreshScreenshot::class)->last();

    $job->handle();

    expect($template->fresh()->getMedia('screenshot'))->toHaveCount(0);
});

it('leaves alone a screenshot a person stored after the save', function () {
    $captured = [];
    fakeScreenshotCapture($captured);
    Queue::fake();
    $this->makeTheme();

    $template = EmailTemplate::factory()->create();
    $job = Queue::pushed(RefreshScreenshot::class)->last();

    // As the theme form does: the upload is stored just after the save.
    $template->addMedia(\Illuminate\Http\UploadedFile::fake()->image('mine.png', 40, 60))->toMediaCollection('screenshot');

    $job->handle();

    expect($captured)->toBe([])
        ->and($template->fresh()->getFirstMedia('screenshot')->file_name)->toBe('mine.png');
});

it('queues a refresh when a deleted template is restored, and still runs a late job whose token expired', function () {
    $captured = [];
    fakeScreenshotCapture($captured);
    Queue::fake();
    $this->makeTheme();

    $template = EmailTemplate::factory()->create();
    $template->delete();
    $before = Queue::pushed(RefreshScreenshot::class)->count();
    $template->restore();

    expect(Queue::pushed(RefreshScreenshot::class)->count())->toBe($before + 1);

    \Illuminate\Support\Facades\Cache::flush();
    Queue::pushed(RefreshScreenshot::class)->last()->handle();

    expect($captured)->toHaveCount(1);
});
