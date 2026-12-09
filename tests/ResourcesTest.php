<?php

use Filament\Actions;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\get;
use function Pest\Livewire\livewire;

use Visualbuilder\EmailTemplates\EmailTemplatesPlugin;
use Visualbuilder\EmailTemplates\Jobs\CaptureEmailScreenshot;
use Visualbuilder\EmailTemplates\Models\EmailTemplate;
use Visualbuilder\EmailTemplates\Models\EmailTemplateTheme;
use Visualbuilder\EmailTemplates\Tests\Fixtures\TemplateEditPolicy;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateResource;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateResource\Pages\CreateEmailTemplate;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateResource\Pages\EditEmailTemplate;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateResource\Pages\ListEmailTemplates;

beforeEach(function () {
    //
});

// listing tests
it('can access email template list page', function () {
    get(EmailTemplateResource::getUrl('index'))
        ->assertSuccessful();
});

it('can list email templates', function () {
    $emailTemplates = EmailTemplate::factory()->count(10)->create();

    livewire(ListEmailTemplates::class)
        ->assertCanSeeTableRecords($emailTemplates);
});

// create tests
it('can access email template create page', function () {
    $test =get(EmailTemplateResource::getUrl('create'));

    $test->assertSuccessful();
});

it('can create email template', function () {
    $newData = EmailTemplate::factory()->make();

    $storedData = livewire(CreateEmailTemplate::class)
        ->fillForm([
            'key' => $newData->key,
            'language' => $newData->language,
            'view' => $newData->view,
            'cc' => $newData->cc,
            'bcc' => $newData->bcc,
            //'from' => $newData->from,
            'name' => $newData->name,
            'preheader' => $newData->preheader,
            'subject' => $newData->subject,
            'title' => $newData->title,
            'content' => $newData->content,
            'deleted_at' => $newData->deleted_at,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(EmailTemplate::class, [
        'key' => $storedData->data['key'],
        'language' => $storedData->data['language'],
        'view' => $storedData->data['view'],
        'cc' => $storedData->data['cc'],
        'bcc' => $storedData->data['bcc'],
       //'from' => $storedData->data['from'],
        'name' => $storedData->data['name'],
        'preheader' => $storedData->data['preheader'],
        'subject' => $storedData->data['subject'],
        'title' => $storedData->data['title'],
        'content' => $storedData->data['content'],
        'deleted_at' => $storedData->data['deleted_at'],
    ]);
});

// edit tests
it('hides the template view select when only the default view exists', function () {
    livewire(CreateEmailTemplate::class)
        ->assertSchemaComponentHidden('view', 'form');
});

it('can access email template edit page', function () {
    get(EmailTemplateResource::getUrl('edit', [
        'record' => EmailTemplate::factory()->create(),
    ]))->assertSuccessful();
});

it('can update email an email template', function () {
    $data = EmailTemplate::factory()->create();
    $newData = EmailTemplate::factory()->make();

    $updatedData = livewire(EditEmailTemplate::class, [
        'record' => $data->getRouteKey(),
    ])
        ->fillForm([
            'language' => $newData->language,
            'view' => $newData->view,
            'cc' => $newData->cc,
            'bcc' => $newData->bcc,
            'from.email' => $newData->from['email'],
            'from.name' => $newData->from['name'],
            'name' => $newData->name,
            'preheader' => $newData->preheader,
            'subject' => $newData->subject,
            'title' => $newData->title,
            'content' => $newData->content,
            'deleted_at' => $newData->deleted_at,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(EmailTemplate::class, [
        'key' => $updatedData->data['key'],
        'language' => $updatedData->data['language'],
        'view' => $updatedData->data['view'],
        'cc' => $updatedData->data['cc'],
        'bcc' => $updatedData->data['bcc'],
        'name' => $updatedData->data['name'],
        'preheader' => $updatedData->data['preheader'],
        'subject' => $updatedData->data['subject'],
        'title' => $updatedData->data['title'],
        'content' => $updatedData->data['content'],
        'deleted_at' => $updatedData->data['deleted_at'],
    ]);
});

// delete and restore tests
it('can delete email template', function () {
    $emailTemplate = EmailTemplate::factory()->create();

    livewire(EditEmailTemplate::class, [
        'record' => $emailTemplate->getRouteKey(),
    ])->callAction(DeleteAction::class);

    $this->assertSoftDeleted($emailTemplate);
});

it('can restore email template', function () {
    $emailTemplate = EmailTemplate::factory()->create();

    livewire(EditEmailTemplate::class, [
        'record' => $emailTemplate->getRouteKey(),
    ])->callAction(DeleteAction::class);

    livewire(EditEmailTemplate::class, [
        'record' => $emailTemplate->getRouteKey(),
    ])->callAction(RestoreAction::class);

    $this->assertDatabaseHas(EmailTemplate::class, [
        'id' => $emailTemplate->getRouteKey(),
        'deleted_at' => null,
    ]);
});

it('can force delete email template', function () {
    $emailTemplate = EmailTemplate::factory()->create();

    livewire(EditEmailTemplate::class, [
        'record' => $emailTemplate->getRouteKey(),
    ])->callAction(DeleteAction::class);

    livewire(EditEmailTemplate::class, [
        'record' => $emailTemplate->getRouteKey(),
    ])->callAction(ForceDeleteAction::class);

    $this->assertModelMissing($emailTemplate);
});

// preview tests
it('can preview email template', function () {
    $emailTemplate = EmailTemplate::factory()->create();
    $this->makeTheme();
    livewire(EditEmailTemplate::class, [
        'record' => $emailTemplate->getRouteKey(),
    ])->callAction('preview')
    ->assertSuccessful();
});


it('can preview user welcome email', function () {
    $this->makeTheme();
    $emailData = EmailTemplate::factory()->create(['key' => 'user-welcome']);
    livewire(EditEmailTemplate::class, ['record' => $emailData->getRouteKey()])
        ->callAction('preview')
        ->assertSuccessful();
});

it('can preview user password reset request email', function () {
    $this->makeTheme();
    $emailData = EmailTemplate::factory()->create(['key' => 'user-request-reset']);
    livewire(EditEmailTemplate::class, ['record' => $emailData->getRouteKey()])
        ->callAction('preview')
        ->assertSuccessful();
});

it('can preview user password reset success email', function () {
    $this->makeTheme();
    $emailData = EmailTemplate::factory()->create(['key' => 'user-password-reset-success']);
    livewire(EditEmailTemplate::class, ['record' => $emailData->getRouteKey()])
        ->callAction('preview')
        ->assertSuccessful();
});

it('can preview user account locked out email', function () {
    $this->makeTheme();
    $emailData = EmailTemplate::factory()->create(['key' => 'user-locked-out']);
    livewire(EditEmailTemplate::class, ['record' => $emailData->getRouteKey()])
        ->callAction('preview')
        ->assertSuccessful();
});

it('can preview user verify email', function () {
    $this->makeTheme();
    $emailData = EmailTemplate::factory()->create(['key' => 'user-verify-email']);
    livewire(EditEmailTemplate::class, ['record' => $emailData->getRouteKey()])
        ->callAction('preview')
        ->assertSuccessful();
});

it('can preview user verified email', function () {
    $this->makeTheme();
    $emailData = EmailTemplate::factory()->create(['key' => 'user-verified']);
    livewire(EditEmailTemplate::class, ['record' => $emailData->getRouteKey()])
        ->callAction('preview')
        ->assertSuccessful();
});

it('can preview user logged in email', function () {
    $this->makeTheme();
    $emailData = EmailTemplate::factory()->create(['key' => 'user-login']);
    livewire(EditEmailTemplate::class, ['record' => $emailData->getRouteKey()])
        ->callAction('preview')
        ->assertSuccessful();
});

it('deletes previous logo when updated', function () {
    $relativePath = 'media/email-templates/logos/old-logo.png';
    $fullPath = storage_path('app/public/'.$relativePath);
    \Illuminate\Support\Facades\File::ensureDirectoryExists(dirname($fullPath));
    \Illuminate\Support\Facades\File::put($fullPath, 'fake');

    $emailTemplate = EmailTemplate::factory()->create([
        'logo' => $relativePath,
    ]);

    expect(file_exists($fullPath))->toBeTrue();

    $newData = EmailTemplate::factory()->make();
    $newLogoUrl = 'https://example.com/new-logo.png';

    livewire(EditEmailTemplate::class, [
        'record' => $emailTemplate->getRouteKey(),
    ])
        ->fillForm([
            'language' => $newData->language,
            'view' => $newData->view,
            'cc' => $newData->cc,
            'bcc' => $newData->bcc,
            'from.email' => $newData->from['email'],
            'from.name' => $newData->from['name'],
            'name' => $newData->name,
            'preheader' => $newData->preheader,
            'subject' => $newData->subject,
            'title' => $newData->title,
            'content' => $newData->content,
            'deleted_at' => $newData->deleted_at,
            'logo_type' => 'paste_url',
            'logo_url' => $newLogoUrl,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(file_exists($fullPath))->toBeFalse();
});

// block composer: template form
it('hides the block toggle on a quote template', function () {
    $table = config('filament-email-templates.table_name');
    if (! \Illuminate\Support\Facades\Schema::hasColumn($table, 'is_quote_template')) {
        \Illuminate\Support\Facades\Schema::table($table, fn ($blueprint) => $blueprint->boolean('is_quote_template')->default(false));
    }
    $quote = EmailTemplate::factory()->create();
    \Illuminate\Support\Facades\DB::table($table)->where('id', $quote->id)->update(['is_quote_template' => true]);
    $classic = EmailTemplate::factory()->create();

    livewire(EditEmailTemplate::class, ['record' => $quote->getRouteKey()])
        ->assertFormFieldHidden('use_layout')
        ->assertFormFieldVisible('content');

    livewire(EditEmailTemplate::class, ['record' => $classic->getRouteKey()])
        ->assertFormFieldVisible('use_layout');
});

it('shows the content editor and hides the builder for a classic template', function () {
    $template = EmailTemplate::factory()->create(['layout' => null]);

    livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->assertFormSet(['use_layout' => false])
        ->assertFormFieldVisible('content')
        ->assertFormFieldHidden('layout');
});

it('opens a layout template in block mode', function () {
    $template = EmailTemplate::factory()->create([
        'layout' => ['a' => ['type' => 'rich_text', 'data' => ['content' => '<p>Block body</p>']]],
    ]);

    livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->assertFormSet(['use_layout' => true])
        ->assertFormFieldVisible('layout')
        ->assertFormFieldHidden('content');
});

it('seeds a text block with the current content when block mode is switched on', function () {
    $template = EmailTemplate::factory()->create(['content' => '<p>Existing body</p>', 'layout' => null]);

    $component = livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->fillForm(['use_layout' => true]);

    $layout = array_values($component->get('data.layout'));
    expect($layout)->toHaveCount(1)
        ->and($layout[0]['type'])->toBe('rich_text')
        ->and($layout[0]['data']['content'])->toBe('<p>Existing body</p>');

    $component->call('save')->assertHasNoFormErrors();

    $saved = $template->fresh();
    expect($saved->usesLayout())->toBeTrue()
        ->and(array_values($saved->layout)[0]['type'])->toBe('rich_text')
        ->and(array_values($saved->layout)[0]['data']['content'])->toBe('<p>Existing body</p>')
        ->and($saved->content)->toBe('<p>Existing body</p>');
});

it('stores no layout when block mode is switched off and keeps the content', function () {
    $template = EmailTemplate::factory()->create([
        'content' => '<p>Old body</p>',
        'layout' => ['a' => ['type' => 'rich_text', 'data' => ['content' => '<p>Block body</p>']]],
    ]);

    livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->fillForm(['use_layout' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($template->fresh()->layout)->toBeNull()
        ->and($template->fresh()->content)->toBe('<p>Old body</p>');
});

it('creates a template without a layout when block mode is off', function () {
    $newData = EmailTemplate::factory()->make(['key' => 'created-without-layout']);

    livewire(CreateEmailTemplate::class)
        ->fillForm([
            'key' => $newData->key,
            'language' => $newData->language,
            'view' => $newData->view,
            'name' => $newData->name,
            'subject' => $newData->subject,
            'content' => '<p>Created</p>',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(EmailTemplate::where('key', $newData->key)->first()->layout)->toBeNull();
});

it('validates block fields in the composer', function () {
    $template = EmailTemplate::factory()->create([
        'layout' => ['a' => ['type' => 'button', 'data' => ['label' => 'Go', 'url' => 'javascript:alert(1)', 'align' => 'center']]],
    ]);

    $errors = livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->call('save')
        ->errors()
        ->toArray();

    // Builder items are re-keyed with UUIDs when the form is filled.
    expect(array_keys($errors))->toHaveCount(1)
        ->and(array_keys($errors)[0])->toMatch('/^data\.layout\.[0-9a-f-]+\.data\.url$/')
        ->and(array_values($errors)[0][0])->toContain('format is invalid')
        ->and($template->fresh()->layout['a']['data']['url'])->toBe('javascript:alert(1)');
});

it('accepts a token in place of a URL for block link fields', function () {
    $template = EmailTemplate::factory()->create([
        'layout' => ['a' => ['type' => 'button', 'data' => ['label' => 'Go', 'url' => '##endUser.magic_link##', 'align' => 'center']]],
    ]);

    livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(array_values($template->fresh()->layout)[0]['data']['url'])->toBe('##endUser.magic_link##');
});

it('requires the hero button label and URL together', function () {
    $template = EmailTemplate::factory()->create([
        'layout' => ['a' => ['type' => 'hero', 'data' => ['heading' => 'Spring offer', 'button_url' => 'https://example.com']]],
    ]);

    $errors = livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->call('save')
        ->errors()
        ->toArray();

    expect(array_keys($errors))->toHaveCount(1)
        ->and(array_keys($errors)[0])->toMatch('/^data\.layout\.[0-9a-f-]+\.data\.button_label$/');
});

it('previews a layout template with every block', function () {
    $this->makeTheme();
    $template = EmailTemplate::factory()->create([
        'title' => 'Preview title',
        'layout' => [
            ['type' => 'rich_text', 'data' => ['content' => '<p>Preview text block</p>']],
            ['type' => 'hero', 'data' => ['heading' => 'Preview hero']],
            ['type' => 'two_column', 'data' => ['left_content' => '<p>Preview left</p>', 'right_content' => '<p>Preview right</p>']],
            ['type' => 'button', 'data' => ['label' => 'Preview button', 'url' => 'https://example.com', 'align' => 'center']],
            ['type' => 'image', 'data' => ['image' => 'https://images.test/p.png', 'alt' => 'Preview image']],
            ['type' => 'divider', 'data' => ['spacing' => 'medium', 'show_line' => true]],
        ],
    ]);

    $html = base64_decode($template->getBase64EmailPreviewData());

    expect($html)->toContain('<p>Preview text block</p>')
        ->toContain('Preview hero')
        ->toContain('<p>Preview left</p>')
        ->toContain('Preview button')
        ->toContain('alt="Preview image"')
        ->toContain('<!-- BLOCK: DIVIDER -->')
        ->toContain('<!-- SUPPORT CALLOUT -->');

    livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->callAction('preview')
        ->assertSuccessful();
});

// screenshot capture needs the edit permission
it('offers the template screenshot capture only for a template the user may edit', function () {
    $editable = EmailTemplate::factory()->create(['name' => 'Editable']);
    $locked = EmailTemplate::factory()->create(['name' => 'Locked']);

    EmailTemplatesPlugin::get()->screenshotCapture(fn (string $html): ?array => null);
    Gate::policy(EmailTemplate::class, TemplateEditPolicy::class);

    livewire(ListEmailTemplates::class)
        ->assertActionVisible(TestAction::make('captureScreenshot')->table($editable))
        ->assertActionHidden(TestAction::make('captureScreenshot')->table($locked));
});

it('queues bulk template screenshots only for the templates the user may edit', function () {
    $this->makeTheme();
    $editable = EmailTemplate::factory()->create(['name' => 'Editable']);
    $locked = EmailTemplate::factory()->create(['name' => 'Locked']);

    EmailTemplatesPlugin::get()->screenshotCapture(fn (string $html): ?array => null);
    Gate::policy(EmailTemplate::class, TemplateEditPolicy::class);
    Queue::fake();

    livewire(ListEmailTemplates::class)
        ->selectTableRecords([$editable->id, $locked->id])
        ->callAction(TestAction::make('captureScreenshots')->table()->bulk());

    Queue::assertPushed(CaptureEmailScreenshot::class, 1);
    Queue::assertPushed(CaptureEmailScreenshot::class, fn (CaptureEmailScreenshot $job): bool => $job->record->is($editable));
});

it('logs a template that fails to render in a bulk screenshot capture', function () {
    // The factory colours are '{}', so a template on this theme fails to render.
    $broken = EmailTemplateTheme::factory()->create(['name' => 'Broken']);
    $template = EmailTemplate::factory()->create([
        config('filament-email-templates.theme_table_name').'_id' => $broken->id,
    ]);

    EmailTemplatesPlugin::get()->screenshotCapture(fn (string $html): ?array => null);
    Queue::fake();
    Log::spy();

    livewire(ListEmailTemplates::class)
        ->selectTableRecords([$template->id])
        ->callAction(TestAction::make('captureScreenshots')->table()->bulk());

    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context): bool => $context['email_template_id'] === $template->id);
    Queue::assertNotPushed(CaptureEmailScreenshot::class);
});

it('reports a template that fails to render in the bulk screenshot notification', function () {
    $broken = EmailTemplateTheme::factory()->create(['name' => 'Broken']);
    $template = EmailTemplate::factory()->create([
        config('filament-email-templates.theme_table_name').'_id' => $broken->id,
    ]);

    EmailTemplatesPlugin::get()->screenshotCapture(fn (string $html): ?array => null);
    Queue::fake();

    livewire(ListEmailTemplates::class)
        ->selectTableRecords([$template->id])
        ->callAction(TestAction::make('captureScreenshots')->table()->bulk())
        ->assertNotified(
            Filament\Notifications\Notification::make()
                ->title('0 screenshot jobs queued')
                ->body('Screenshots will appear as they complete. A capture that fails is reported in your notifications. 1 could not be rendered.')
                ->color('warning')
                ->icon('heroicon-o-exclamation-triangle')
        );
});

it('hands the signed in user to each queued bulk screenshot job', function () {
    $this->makeTheme();
    $template = EmailTemplate::factory()->create();

    EmailTemplatesPlugin::get()->screenshotCapture(fn (string $html): ?array => null);
    Queue::fake();

    livewire(ListEmailTemplates::class)
        ->selectTableRecords([$template->id])
        ->callAction(TestAction::make('captureScreenshots')->table()->bulk());

    Queue::assertPushed(CaptureEmailScreenshot::class, fn (CaptureEmailScreenshot $job): bool => $job->notify?->is(auth()->user()) === true);
});

it('shows a failure notification when the single screenshot capture returns no image', function () {
    $this->makeTheme();
    $template = EmailTemplate::factory()->create();

    EmailTemplatesPlugin::get()->screenshotCapture(fn (string $html): ?array => null);

    livewire(ListEmailTemplates::class)
        ->callAction(TestAction::make('captureScreenshot')->table($template))
        ->assertNotified('Screenshot capture failed');
});

it('notifies the admin when a queued screenshot capture returns no image', function () {
    $this->makeTheme();
    $template = EmailTemplate::factory()->create(['name' => 'Welcome']);
    $admin = auth()->user();

    EmailTemplatesPlugin::get()->screenshotCapture(fn (string $html): ?array => null);
    NotificationFacade::fake();

    (new CaptureEmailScreenshot($template, '<p>x</p>', $admin))->handle();

    NotificationFacade::assertSentTo($admin, Filament\Notifications\DatabaseNotification::class, fn ($notification): bool => $notification->toDatabase($admin)['title'] === 'Screenshot capture failed for Welcome');
});

it('does not notify anyone when a queued screenshot capture has no user or succeeds', function () {
    $this->makeTheme();
    $template = EmailTemplate::factory()->create();
    $admin = auth()->user();

    NotificationFacade::fake();

    EmailTemplatesPlugin::get()->screenshotCapture(fn (string $html): ?array => null);
    (new CaptureEmailScreenshot($template, '<p>x</p>'))->handle();

    EmailTemplatesPlugin::get()->screenshotCapture(fn (string $html): ?array => [
        'image' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='),
        'contentType' => 'image/png',
    ]);
    (new CaptureEmailScreenshot($template, '<p>x</p>', $admin))->handle();

    NotificationFacade::assertNothingSent();
});

it('rethrows without notifying, then notifies once when the queue reports the final failure', function () {
    $this->makeTheme();
    $template = EmailTemplate::factory()->create(['name' => 'Welcome']);
    $admin = auth()->user();

    EmailTemplatesPlugin::get()->screenshotCapture(fn (string $html): ?array => throw new RuntimeException('Browser crashed'));
    NotificationFacade::fake();

    $job = new CaptureEmailScreenshot($template, '<p>x</p>', $admin);

    expect(fn () => $job->handle())->toThrow(RuntimeException::class, 'Browser crashed');
    NotificationFacade::assertNothingSent();

    $job->failed(new RuntimeException('Browser crashed'));

    NotificationFacade::assertSentToTimes($admin, Filament\Notifications\DatabaseNotification::class, 1);
    NotificationFacade::assertSentTo($admin, Filament\Notifications\DatabaseNotification::class, fn ($notification): bool => $notification->toDatabase($admin)['title'] === 'Screenshot capture failed for Welcome');
});

it('gives the email preview iframe an accessible title', function () {
    $this->makeTheme();

    $html = view('vb-email-templates::forms.components.iframe', ['record' => EmailTemplate::factory()->create()])->render();

    expect($html)->toContain('title="Email preview"');
});
