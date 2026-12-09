<?php

use Filament\Actions\Testing\TestAction;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Visualbuilder\EmailTemplates\EmailTemplatesPlugin;
use Visualbuilder\EmailTemplates\Jobs\CaptureEmailScreenshot;
use Visualbuilder\EmailTemplates\Models\EmailTemplate;
use Visualbuilder\EmailTemplates\Models\EmailTemplateTheme;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateThemeResource;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateThemeResource\Pages\CreateEmailTemplateTheme;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateThemeResource\Pages\EditEmailTemplateTheme;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateThemeResource\Pages\ListEmailTemplateThemes;
use Visualbuilder\EmailTemplates\Tests\Fixtures\ThemeEditPolicy;

use function Pest\Laravel\get;
use function Pest\Livewire\livewire;

beforeEach(function () {
    //
});

// listing tests
it('can access email template theme list page', function () {
    EmailTemplate::factory()->create();
    get(EmailTemplateThemeResource::getUrl('index'))
        ->assertSuccessful();
});

it('can list email template themes', function () {
    EmailTemplate::factory()->create();
    $themes = EmailTemplateTheme::factory()->count(10)->create();

    livewire(ListEmailTemplateThemes::class)
        ->assertCanSeeTableRecords($themes);
});

// create tests
it('can access email template theme create page', function () {
    EmailTemplate::factory()->create();
    get(EmailTemplateThemeResource::getUrl('create'))
        ->assertSuccessful();
});

it('can create email template theme', function () {
    EmailTemplate::factory()->create();
    $colours = [
        'header_bg_color' => '#1E88E5',
        'body_bg_color' => '#f4f4f4',
        'content_bg_color' => '#FFFFFB',
        'footer_bg_color' => '#34495E',
        'callout_bg_color' => '#FFC107',
        'button_bg_color' => '#FFEB3B',
        'body_color' => '#333333',
        'callout_color' => '#212121',
        'button_color' => '#2A2A11',
        'anchor_color' => '#1E88E5',
    ];

    $newData = EmailTemplateTheme::factory()->make([
        'colours' => $colours,
        'is_default' => true,
    ]);

    $storedData = livewire(CreateEmailTemplateTheme::class)
        ->fillForm([
            'name' => $newData->name,
            'is_default' => $newData->is_default,
            'colours.header_bg_color' => $newData->colours['header_bg_color'],
            'colours.body_bg_color' => $newData->colours['body_bg_color'],
            'colours.content_bg_color' => $newData->colours['content_bg_color'],
            'colours.footer_bg_color' => $newData->colours['footer_bg_color'],
            'colours.callout_bg_color' => $newData->colours['callout_bg_color'],
            'colours.button_bg_color' => $newData->colours['button_bg_color'],
            'colours.body_color' => $newData->colours['body_color'],
            'colours.callout_color' => $newData->colours['callout_color'],
            'colours.button_color' => $newData->colours['button_color'],
            'colours.anchor_color' => $newData->colours['anchor_color'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(EmailTemplateTheme::class, [
        'name' => $storedData->data['name'],
        'is_default' => $storedData->data['is_default'],
        'colours->header_bg_color' => $newData->colours['header_bg_color'],
        'colours->body_bg_color' => $newData->colours['body_bg_color'],
        'colours->content_bg_color' => $newData->colours['content_bg_color'],
        'colours->footer_bg_color' => $newData->colours['footer_bg_color'],
        'colours->callout_bg_color' => $newData->colours['callout_bg_color'],
        'colours->button_bg_color' => $newData->colours['button_bg_color'],
        'colours->body_color' => $newData->colours['body_color'],
        'colours->callout_color' => $newData->colours['callout_color'],
        'colours->button_color' => $newData->colours['button_color'],
        'colours->anchor_color' => $newData->colours['anchor_color'],
    ]);
});

it('saves the footer text and link colours and rejects a value that is not a hex colour', function () {
    EmailTemplate::factory()->create();
    $theme = EmailTemplateTheme::factory()->create();

    livewire(EditEmailTemplateTheme::class, ['record' => $theme->getRouteKey()])
        ->fillForm(['colours.footer_color' => 'white'])
        ->call('save')
        ->assertHasFormErrors(['colours.footer_color'])
        ->fillForm([
            'colours.footer_color' => '#EEEEEE',
            'colours.footer_anchor_color' => '#FFFFFF',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($theme->refresh()->colours)
        ->toMatchArray(['footer_color' => '#EEEEEE', 'footer_anchor_color' => '#FFFFFF']);
});

it('saves the type and shape settings and rejects a radius out of range', function () {
    EmailTemplate::factory()->create();
    $theme = EmailTemplateTheme::factory()->create();

    livewire(EditEmailTemplateTheme::class, ['record' => $theme->getRouteKey()])
        ->fillForm(['colours.radius' => 500])
        ->call('save')
        ->assertHasFormErrors(['colours.radius'])
        ->fillForm([
            'colours.font_family' => 'trebuchet',
            'colours.heading_style' => 'italic',
            'colours.heading_color' => '#5B34FF',
            'colours.radius' => 16,
            'colours.button_radius' => 25,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($theme->refresh()->colours)->toMatchArray([
        'font_family' => 'trebuchet',
        'heading_style' => 'italic',
        'heading_color' => '#5B34FF',
    ])
        ->and((int) $theme->colours['radius'])->toBe(16)
        ->and((int) $theme->colours['button_radius'])->toBe(25);
});

it('clones a theme from the table row under a new name, never as the default', function () {
    EmailTemplate::factory()->create();
    $theme = EmailTemplateTheme::factory()->create([
        'name' => 'Brand',
        'is_default' => true,
        'colours' => ['header_bg_color' => '#5B34FF', 'radius' => 16],
        'header_layout' => [['type' => 'logo', 'data' => ['align' => 'left']]],
    ]);

    livewire(ListEmailTemplateThemes::class)
        ->mountTableAction('clone', $theme)
        ->assertSet('mountedActions.0.data.name', 'Brand (copy)')
        ->fillForm(['name' => 'Brand for events'])
        ->callMountedTableAction()
        ->assertHasNoFormErrors()
        ->assertNotified('Theme cloned');

    $copy = EmailTemplateTheme::query()->where('name', 'Brand for events')->firstOrFail();

    expect($copy->colours)->toEqual($theme->colours)
        ->and($copy->header_layout)->toEqual($theme->header_layout)
        ->and((bool) $copy->is_default)->toBeFalse()
        ->and($theme->fresh()->name)->toBe('Brand')
        ->and((bool) $theme->fresh()->is_default)->toBeTrue();
});

it('clones a theme from the edit page and opens the copy', function () {
    EmailTemplate::factory()->create();
    $theme = EmailTemplateTheme::factory()->create(['name' => 'Letter']);

    livewire(EditEmailTemplateTheme::class, ['record' => $theme->getRouteKey()])
        ->callAction('clone', ['name' => 'Letter two'])
        ->assertHasNoFormErrors()
        ->assertRedirect(EmailTemplateThemeResource::getUrl('edit', [
            'record' => EmailTemplateTheme::query()->where('name', 'Letter two')->firstOrFail(),
        ]));
});

// edit tests
it('can access email template theme edit page', function () {
    EmailTemplate::factory()->create();
    get(EmailTemplateThemeResource::getUrl('edit', [
        'record' => EmailTemplateTheme::factory()->create(),
    ]))->assertSuccessful();
});

it('can update an email template theme', function () {
    EmailTemplate::factory()->create();
    $theme = EmailTemplateTheme::factory()->create();
    $colours = [
        'header_bg_color' => '#AA88E5',
        'body_bg_color' => '#e4e4e4',
        'content_bg_color' => '#AAAAAA',
        'footer_bg_color' => '#123456',
        'callout_bg_color' => '#CCF107',
        'button_bg_color' => '#CCEB3B',
        'body_color' => '#111111',
        'callout_color' => '#000000',
        'button_color' => '#EEEE11',
        'anchor_color' => '#FF00FF',
    ];
    $newData = EmailTemplateTheme::factory()->make([
        'colours' => $colours,
        'is_default' => false,
    ]);

    $updatedData = livewire(EditEmailTemplateTheme::class, [
        'record' => $theme->getRouteKey(),
    ])
        ->fillForm([
            'name' => $newData->name,
            'is_default' => $newData->is_default,
            'colours.header_bg_color' => $newData->colours['header_bg_color'],
            'colours.body_bg_color' => $newData->colours['body_bg_color'],
            'colours.content_bg_color' => $newData->colours['content_bg_color'],
            'colours.footer_bg_color' => $newData->colours['footer_bg_color'],
            'colours.callout_bg_color' => $newData->colours['callout_bg_color'],
            'colours.button_bg_color' => $newData->colours['button_bg_color'],
            'colours.body_color' => $newData->colours['body_color'],
            'colours.callout_color' => $newData->colours['callout_color'],
            'colours.button_color' => $newData->colours['button_color'],
            'colours.anchor_color' => $newData->colours['anchor_color'],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(EmailTemplateTheme::class, [
        'id' => $theme->id,
        'name' => $updatedData->data['name'],
        'is_default' => $updatedData->data['is_default'],
        'colours->header_bg_color' => $newData->colours['header_bg_color'],
        'colours->body_bg_color' => $newData->colours['body_bg_color'],
        'colours->content_bg_color' => $newData->colours['content_bg_color'],
        'colours->footer_bg_color' => $newData->colours['footer_bg_color'],
        'colours->callout_bg_color' => $newData->colours['callout_bg_color'],
        'colours->button_bg_color' => $newData->colours['button_bg_color'],
        'colours->body_color' => $newData->colours['body_color'],
        'colours->callout_color' => $newData->colours['callout_color'],
        'colours->button_color' => $newData->colours['button_color'],
        'colours->anchor_color' => $newData->colours['anchor_color'],
    ]);
});

it('toggling is_default resets other themes', function () {
    EmailTemplate::factory()->create();
    $defaultTheme = EmailTemplateTheme::factory()->create(['is_default' => true]);
    $otherTheme = EmailTemplateTheme::factory()->create(['is_default' => false]);

    livewire(EditEmailTemplateTheme::class, [
        'record' => $otherTheme->getRouteKey(),
    ])
        ->fillForm([
            'name' => $otherTheme->name,
            'is_default' => true,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas(EmailTemplateTheme::class, [
        'id' => $otherTheme->id,
        'is_default' => true,
    ]);

    $this->assertDatabaseHas(EmailTemplateTheme::class, [
        'id' => $defaultTheme->id,
        'is_default' => false,
    ]);
});

// header and footer block lists
function themeFormHeader(): array
{
    return [
        'h1' => ['type' => 'logo', 'data' => ['align' => 'left']],
        'h2' => ['type' => 'hero_title', 'data' => []],
    ];
}

function themeFormFooter(string $url): array
{
    return [
        'f1' => ['type' => 'rich_text', 'data' => ['content' => '<p>Footer text</p>']],
        'f2' => ['type' => 'social_links', 'data' => ['align' => 'center', 'links' => ['l1' => ['label' => 'LinkedIn', 'url' => $url]]]],
    ];
}

function themeFormTheme(): EmailTemplateTheme
{
    return EmailTemplateTheme::query()->where('name', 'Modern Bold')->firstOrFail();
}

it('saves the header and footer block lists of a theme', function () {
    $this->makeTheme();
    EmailTemplate::factory()->create();
    $theme = themeFormTheme();

    livewire(EditEmailTemplateTheme::class, ['record' => $theme->getRouteKey()])
        ->set('data.header_layout', themeFormHeader())
        ->set('data.footer_layout', themeFormFooter('https://www.linkedin.com/company/example'))
        ->call('save')
        ->assertHasNoFormErrors();

    $theme->refresh();

    expect([collect($theme->header_layout)->pluck('type')->all(), collect($theme->footer_layout)->pluck('type')->all()])
        ->toBe([['logo', 'hero_title'], ['rich_text', 'social_links']]);
});

it('rejects a social link that is not an http or https address', function () {
    $this->makeTheme();
    EmailTemplate::factory()->create();
    $theme = themeFormTheme();

    livewire(EditEmailTemplateTheme::class, ['record' => $theme->getRouteKey()])
        ->set('data.footer_layout', themeFormFooter('javascript:alert(1)'))
        ->call('save')
        ->assertHasFormErrors(['footer_layout.f2.data.links.l1.url']);

    $theme->refresh();

    expect($theme->footer_layout)->toBeNull();
});

it('previews the unsaved header blocks in the slide-over', function () {
    $this->makeTheme();
    EmailTemplate::factory()->create();
    $theme = themeFormTheme();

    // The preview is a sandboxed iframe: the frame HTML is in its escaped srcdoc, never inline in the page.
    livewire(EditEmailTemplateTheme::class, ['record' => $theme->getRouteKey()])
        ->set('data.header_layout', themeFormHeader())
        ->mountAction('preview')
        ->assertMountedActionModalSeeHtml(['srcdoc=', e('<!-- BLOCK: LOGO -->')])
        ->assertMountedActionModalDontSeeHtml(['<!-- BLOCK: LOGO -->', e('<!-- LOGO -->')]);
});

it('fills tokens in the header and footer of the slide-over preview', function () {
    $this->makeTheme();
    EmailTemplate::factory()->create();
    $theme = themeFormTheme();
    config(['app.name' => 'Token Check Ltd']);

    livewire(EditEmailTemplateTheme::class, ['record' => $theme->getRouteKey()])
        ->set('data.footer_layout', [
            ['type' => 'rich_text', 'data' => ['content' => '<p>Registered name: ##config.app.name##</p>']],
        ])
        ->mountAction('preview')
        ->assertMountedActionModalSeeHtml(e('Registered name: Token Check Ltd'))
        ->assertMountedActionModalDontSeeHtml('##config.app.name##');
});

it('previews an unsaved colour in the slide-over', function () {
    $this->makeTheme();
    EmailTemplate::factory()->create();
    $theme = themeFormTheme();

    // $this inside the modal content is the page, so the unsaved form state is read.
    livewire(EditEmailTemplateTheme::class, ['record' => $theme->getRouteKey()])
        ->fillForm(['colours.body_bg_color' => '#123456'])
        ->mountAction('preview')
        ->assertMountedActionModalSeeHtml(e('background-color: #123456'));
});

it('moves the block editor to the left of the theme form and the preview out of it', function () {
    $this->makeTheme();
    EmailTemplate::factory()->create();
    $theme = themeFormTheme();

    $component = livewire(EditEmailTemplateTheme::class, ['record' => $theme->getRouteKey()]);
    $schema = $component->instance()->getSchema('form');
    $components = collect($schema->getComponents());

    expect($components->first()->getHeading())->toBe(__('Header and footer'))
        ->and($components->first()->getColumnSpan('lg'))->toBe(5)
        ->and($components->last()->getColumnSpan('lg'))->toBe(2)
        ->and($schema->getColumns('lg'))->toBe(7)
        // Each column scrolls on its own, so the block editor and the settings stay side by side.
        ->and($components->first()->getExtraAttributes()['style'] ?? '')->toContain('overflow-y: auto')->toContain('max-height')
        ->and($components->last()->getExtraAttributes()['style'] ?? '')->toContain('overflow-y: auto')->toContain('max-height')
        ->and(collect($schema->getFlatComponents())->contains(fn ($c) => $c instanceof View))->toBeFalse();
});

it('lets the titled settings sections of the theme form collapse', function () {
    $this->makeTheme();
    $theme = themeFormTheme();

    $schema = livewire(EditEmailTemplateTheme::class, ['record' => $theme->getRouteKey()])->instance()->getSchema('form');
    $collapsible = collect($schema->getFlatComponents())
        ->filter(fn ($component): bool => $component instanceof Section && $component->isCollapsible())
        ->map(fn (Section $section): string => (string) $section->getHeading())
        ->values()
        ->all();

    expect($collapsible)->toBe([
        'Screenshot',
        __('vb-email-templates::email-templates.theme-form-fields-labels.set-colors'),
        'Type and shape',
    ]);
});

it('offers the preview on the create page for an empty form', function () {
    EmailTemplate::factory()->create();

    livewire(CreateEmailTemplateTheme::class)
        ->assertActionExists('preview')
        ->mountAction('preview')
        ->assertMountedActionModalSeeHtml('srcdoc=');
});

it('shows the no email template text in the preview slide-over when none exists', function () {
    EmailTemplate::query()->delete();

    livewire(CreateEmailTemplateTheme::class)
        ->mountAction('preview')
        ->assertMountedActionModalSeeHtml('No email template found')
        ->assertMountedActionModalDontSeeHtml('srcdoc=');
});

it('offers Mobile, Tablet and Desktop sizes in the slide-over, with no width field and no submit button', function () {
    $this->makeTheme();
    EmailTemplate::factory()->create();
    $theme = themeFormTheme();

    livewire(EditEmailTemplateTheme::class, ['record' => $theme->getRouteKey()])
        ->assertActionExists('preview', fn ($action): bool => $action->getModalSubmitAction() === null)
        ->mountAction('preview')
        ->assertMountedActionModalSeeHtml(['Mobile', 'Tablet', 'Desktop'])
        ->assertMountedActionModalDontSeeHtml(['Custom', 'type="number"', 'Laptop'])
        ->assertMountedActionModalSeeHtml('aria-pressed');
});

it('keeps the default preview frame size for a caller that sets none', function () {
    $this->makeTheme();
    EmailTemplate::factory()->create();
    $data = EmailTemplateThemeResource::getPreviewData();

    $default = view('vb-email-templates::email.default_preview', ['data' => $data])->render();
    $custom = view('vb-email-templates::email.default_preview', ['data' => $data, 'frameAttributes' => 'width: 400px; height: 300px;'])->render();

    expect($default)->toContain('display: block; width: 100%; height: 900px; border: 0;')
        ->and($custom)->toContain('display: block; width: 400px; height: 300px; border: 0;')
        ->and($custom)->not->toContain('height: 900px');
});

it('previews an unsaved header colour in the slide-over and writes nothing', function () {
    $this->makeTheme();
    EmailTemplate::factory()->create();
    $theme = themeFormTheme();
    $before = $theme->fresh()->colours;

    livewire(EditEmailTemplateTheme::class, ['record' => $theme->getRouteKey()])
        ->fillForm(['colours.header_bg_color' => '#123456'])
        ->mountAction('preview')
        ->assertMountedActionModalSeeHtml(e('#123456'));

    expect($theme->fresh()->colours)->toEqual($before);
});

it('sets the preview slide-over width and the preview size values', function () {
    $this->makeTheme();
    EmailTemplate::factory()->create();
    $theme = themeFormTheme();

    livewire(EditEmailTemplateTheme::class, ['record' => $theme->getRouteKey()])
        ->assertActionExists('preview', fn ($action): bool => $action->isModalSlideOver() && $action->getModalWidth() === Width::ScreenTwoExtraLarge)
        ->mountAction('preview')
        ->assertMountedActionModalSeeHtml(["choose('mobile', 375)", "choose('tablet', 768)", "choose('desktop', 1280)", "mode: 'desktop'"]);
});

it('marks the selected preview size', function () {
    $this->makeTheme();
    EmailTemplate::factory()->create();
    $theme = themeFormTheme();

    livewire(EditEmailTemplateTheme::class, ['record' => $theme->getRouteKey()])
        ->mountAction('preview')
        ->assertMountedActionModalSeeHtml(["mode === 'mobile' ? 'background-color: var(--primary-600)", "mode === 'desktop' ? 'background-color: var(--primary-600)"]);
});

it('keeps rich text of the theme preview out of the admin page', function () {
    $this->makeTheme();
    EmailTemplate::factory()->create();
    $theme = themeFormTheme();

    livewire(EditEmailTemplateTheme::class, ['record' => $theme->getRouteKey()])
        ->set('data.footer_layout', [
            'f1' => ['type' => 'rich_text', 'data' => ['content' => '<p>Footer</p><script>alert(1)</script>']],
        ])
        ->mountAction('preview')
        ->assertMountedActionModalSeeHtml(e('<script>alert(1)</script>'))
        ->assertMountedActionModalDontSeeHtml('<script>alert(1)</script>');
});

it('captures a theme screenshot with the theme frame', function () {
    $this->makeTheme();
    $template = EmailTemplate::factory()->create();

    $screenshotTheme = EmailTemplateTheme::factory()->create([
        'name' => 'Screenshot Theme',
        'is_default' => false,
        'colours' => [
            'header_bg_color' => '#123456',
            'body_bg_color' => '#f4f4f4',
            'content_bg_color' => '#FFFFFB',
            'footer_bg_color' => '#34495E',
            'callout_bg_color' => '#FFC107',
            'button_bg_color' => '#FFEB3B',
            'body_color' => '#333333',
            'callout_color' => '#212121',
            'button_color' => '#2A2A11',
            'anchor_color' => '#1E88E5',
        ],
        'header_layout' => themeFormHeader(),
    ]);

    $html = EmailTemplateThemeResource::screenshotHtml($screenshotTheme, $template);

    expect($html)->toContain('<!-- BLOCK: LOGO -->')
        ->and($html)->toContain('#123456');
});

it('renders the body blocks of a theme screenshot once, in the captured theme colours', function () {
    $this->makeTheme();
    $template = EmailTemplate::factory()->create([
        'layout' => [
            'b1' => ['type' => 'button', 'data' => ['label' => 'Open', 'url' => 'https://example.com', 'align' => 'center']],
            'b2' => ['type' => 'rich_text', 'data' => ['content' => '<p>Body text</p>']],
        ],
    ]);

    // No colour of this theme is used by the template's own theme (Modern Bold).
    $screenshotTheme = EmailTemplateTheme::factory()->create([
        'name' => 'Screenshot Theme',
        'is_default' => false,
        'colours' => [
            'header_bg_color' => '#A10001',
            'body_bg_color' => '#A10002',
            'content_bg_color' => '#A10003',
            'footer_bg_color' => '#A10004',
            'callout_bg_color' => '#A10005',
            'button_bg_color' => '#A10006',
            'body_color' => '#A10007',
            'callout_color' => '#A10008',
            'button_color' => '#A10009',
            'anchor_color' => '#A1000A',
        ],
        'header_layout' => themeFormHeader(),
    ]);

    $html = EmailTemplateThemeResource::screenshotHtml($screenshotTheme, $template);
    $button = Str::between($html, '<!-- BLOCK: BUTTON -->', '<!-- BLOCK: TEXT -->');

    expect($template->theme->name)->toBe('Modern Bold')
        ->and($button)->toContain('background-color: #A10006')
        ->toContain('color: #A10009')
        ->not->toContain('#FFEB3B')
        ->not->toContain('#2A2A11')
        ->and($html)->not->toContain('#FFFFFB')
        ->and(substr_count($html, '<!-- BLOCK: LOGO -->'))->toBe(1);
});

// screenshot capture needs the edit permission
it('offers the screenshot capture only for a theme the user may edit', function () {
    EmailTemplate::factory()->create();
    $editable = EmailTemplateTheme::factory()->create(['name' => 'Editable']);
    $locked = EmailTemplateTheme::factory()->create(['name' => 'Locked']);

    EmailTemplatesPlugin::get()->screenshotCapture(fn (string $html): ?array => null);
    Gate::policy(EmailTemplateTheme::class, ThemeEditPolicy::class);

    livewire(ListEmailTemplateThemes::class)
        ->assertActionVisible(TestAction::make('captureScreenshot')->table($editable))
        ->assertActionHidden(TestAction::make('captureScreenshot')->table($locked));
});

it('queues bulk screenshots only for the themes the user may edit', function () {
    $this->makeTheme();
    EmailTemplate::factory()->create();

    // A theme needs its colours to render; the action skips a theme that fails to render.
    $colours = themeFormTheme()->colours;
    $editable = EmailTemplateTheme::factory()->create(['name' => 'Editable', 'colours' => $colours]);
    $locked = EmailTemplateTheme::factory()->create(['name' => 'Locked', 'colours' => $colours]);

    EmailTemplatesPlugin::get()->screenshotCapture(fn (string $html): ?array => null);
    Gate::policy(EmailTemplateTheme::class, ThemeEditPolicy::class);
    Queue::fake();

    livewire(ListEmailTemplateThemes::class)
        ->selectTableRecords([$editable->id, $locked->id])
        ->callAction(TestAction::make('captureScreenshots')->table()->bulk());

    Queue::assertPushed(CaptureEmailScreenshot::class, 1);
    Queue::assertPushed(CaptureEmailScreenshot::class, fn (CaptureEmailScreenshot $job): bool => $job->record->is($editable));
});

it('rejects a theme colour that is not a hex colour', function () {
    $this->makeTheme();
    EmailTemplate::factory()->create();
    $theme = themeFormTheme();

    livewire(EditEmailTemplateTheme::class, ['record' => $theme->getRouteKey()])
        ->fillForm([
            'colours.header_bg_color' => '#fff',
            'colours.body_bg_color' => 'red; background: url(x)',
        ])
        ->call('save')
        ->assertHasFormErrors(['colours.body_bg_color' => 'hex_color'])
        ->assertHasNoFormErrors(['colours.header_bg_color']);

    expect($theme->fresh()->colours['body_bg_color'])->toBe('#f4f4f4');
});

it('logs a theme that fails to render in a bulk screenshot capture', function () {
    $this->makeTheme();
    EmailTemplate::factory()->create();

    // The factory colours are '{}', so this theme fails to render.
    $broken = EmailTemplateTheme::factory()->create(['name' => 'Broken']);

    EmailTemplatesPlugin::get()->screenshotCapture(fn (string $html): ?array => null);
    Queue::fake();
    Log::spy();

    livewire(ListEmailTemplateThemes::class)
        ->selectTableRecords([$broken->id])
        ->callAction(TestAction::make('captureScreenshots')->table()->bulk());

    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context): bool => $context['theme_id'] === $broken->id);
    Queue::assertNotPushed(CaptureEmailScreenshot::class);
});
