<?php

use Visualbuilder\EmailTemplates\Models\EmailTemplate;
use Visualbuilder\EmailTemplates\Models\EmailTemplateTheme;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateResource\Pages\EditEmailTemplate;

use function Pest\Livewire\livewire;

function mastheadColours(): array
{
    return [
        'header_bg_color' => '#FAFAFA', 'body_bg_color' => '#FAFAFA', 'content_bg_color' => '#FFFFFF',
        'footer_bg_color' => '#333333', 'callout_bg_color' => '#EEEEEE', 'button_bg_color' => '#1E88E5',
        'body_color' => '#333333', 'callout_color' => '#000000', 'button_color' => '#FFFFFF', 'anchor_color' => '#1E88E5',
    ];
}

function mastheadTheme(array $attributes = []): EmailTemplateTheme
{
    return EmailTemplateTheme::factory()->create([
        'colours' => mastheadColours(),
        'header_layout' => [['type' => 'masthead', 'data' => ['width' => 150, 'alt' => 'Example Co', 'link_url' => 'https://example.com']]],
        'footer_layout' => [['type' => 'rich_text', 'data' => ['content' => '<p>Example Co, 1 Example Street</p>']]],
        ...$attributes,
    ]);
}

function mastheadTemplate(EmailTemplateTheme $theme, array $attributes = []): EmailTemplate
{
    return EmailTemplate::factory()->create([
        config('filament-email-templates.theme_table_name').'_id' => $theme->id,
        'title' => 'Navigator news',
        'subtitle' => 'December 2026',
        'layout' => [['type' => 'rich_text', 'data' => ['content' => '<p>Body text</p>']]],
        ...$attributes,
    ]);
}

it('draws the logo, the email title and its subtitle in a masthead', function () {
    $template = mastheadTemplate(mastheadTheme());

    $html = base64_decode($template->getBase64EmailPreviewData());

    expect($html)
        ->toContain('<!-- BLOCK: MASTHEAD -->')
        ->toContain('Navigator news')
        ->toContain('December 2026')
        ->toContain('alt="Example Co"')
        ->toContain('width="150"')
        ->toContain('href="https://example.com"');
});

it('leaves the subtitle line out of a masthead when the email has none', function () {
    $template = mastheadTemplate(mastheadTheme(), ['subtitle' => null]);

    $html = base64_decode($template->getBase64EmailPreviewData());

    expect($html)->toContain('Navigator news')
        ->not->toContain('font-weight: 400;"></p>')
        ->and(substr_count($html, 'line-height: 20px; font-weight: 400;'))->toBe(0);
});

it('replaces tokens in the subtitle of a sent email', function () {
    $template = mastheadTemplate(mastheadTheme(), ['subtitle' => 'Issue for ##config.app.name##']);

    expect($template->getEmailPreviewData()['subtitle'])->toBe('Issue for '.config('app.name'));
});

it('never draws a masthead logo wider than its limit', function () {
    $template = mastheadTemplate(mastheadTheme([
        'header_layout' => [['type' => 'masthead', 'data' => ['width' => 5000]]],
    ]));

    expect(base64_decode($template->getBase64EmailPreviewData()))->toContain('width="300"');
});

it('shows the theme header and footer round the block list on the edit page', function () {
    $template = mastheadTemplate(mastheadTheme());

    livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->assertSee('Header, from the theme')
        // The masthead takes its words from the email, so the page says where to change them.
        ->assertSee('Title and Subtitle fields')
        ->assertSee('Footer, from the theme')
        // The frames are escaped into the srcdoc of their sandboxed iframes.
        ->assertSeeHtml('title="Theme header preview"')
        ->assertSeeHtml('title="Theme footer preview"')
        ->assertSee('Navigator news')
        ->assertSee('December 2026')
        ->assertSee('1 Example Street');
});

it('fills tokens in the theme header and footer on the edit page', function () {
    config(['app.name' => 'Token Check Ltd']);
    $template = mastheadTemplate(mastheadTheme([
        'footer_layout' => [['type' => 'rich_text', 'data' => ['content' => '<p>Registered name: ##config.app.name##</p>']]],
    ]));

    livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->assertSee('Registered name: Token Check Ltd')
        ->assertDontSee('##config.app.name##');
});

it('follows the title, the subtitle and the theme typed into the form', function () {
    $template = mastheadTemplate(mastheadTheme());
    $other = mastheadTheme([
        'name' => 'Other theme',
        'footer_layout' => [['type' => 'rich_text', 'data' => ['content' => '<p>Other Co footer</p>']]],
    ]);

    livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->fillForm(['title' => 'Spring bulletin', 'subtitle' => 'April 2027'])
        ->assertSee('Spring bulletin')
        ->assertSee('April 2027')
        ->assertDontSee('December 2026')
        ->fillForm([config('filament-email-templates.theme_table_name').'_id' => $other->id])
        ->assertSee('Other Co footer')
        ->assertDontSee('1 Example Street');
});

it('saves the subtitle typed on the edit page', function () {
    $template = mastheadTemplate(mastheadTheme());

    livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->fillForm(['subtitle' => 'January 2027'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($template->refresh()->subtitle)->toBe('January 2027');
});

it('draws the header on the edit page with the logo the email sends', function () {
    $template = mastheadTemplate(mastheadTheme(), ['logo' => 'https://cdn.example.com/saved-logo.png']);

    livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->assertSee('https://cdn.example.com/saved-logo.png')
        ->fillForm(['logo_type' => 'paste_url', 'logo_url' => 'https://cdn.example.com/pasted-logo.png'])
        ->assertSee('https://cdn.example.com/pasted-logo.png');
});

it('previews the body blocks in the theme chosen for the template, not the default theme', function () {
    EmailTemplateTheme::factory()->create(['is_default' => true, 'colours' => [...mastheadColours(), 'button_bg_color' => '#111111']]);
    $theme = mastheadTheme(['colours' => [...mastheadColours(), 'button_bg_color' => '#ABCDEF']]);
    $other = mastheadTheme(['name' => 'Other theme', 'colours' => [...mastheadColours(), 'button_bg_color' => '#FEDCBA']]);
    $template = mastheadTemplate($theme, [
        'layout' => [['type' => 'button', 'data' => ['label' => 'Book now', 'url' => 'https://example.com', 'align' => 'center']]],
    ]);

    livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->assertSee('Book now')
        // The button's own fill, as escaped into the preview frame. The theme picker also lists
        // every theme's colours, so a bare colour would match there.
        ->assertSeeHtml('fillcolor=&quot;#ABCDEF&quot;')
        ->assertDontSeeHtml('fillcolor=&quot;#111111&quot;')
        ->fillForm([config('filament-email-templates.theme_table_name').'_id' => $other->id])
        ->assertSeeHtml('fillcolor=&quot;#FEDCBA&quot;')
        ->assertDontSeeHtml('fillcolor=&quot;#ABCDEF&quot;');
});

it('shows the title and subtitle fields only when the chosen theme uses them', function () {
    $masthead = mastheadTheme();
    $logoOnly = mastheadTheme(['name' => 'Logo only', 'header_layout' => [['type' => 'logo', 'data' => []]]]);
    $titleBlock = mastheadTheme(['name' => 'Title block', 'header_layout' => [['type' => 'logo', 'data' => []], ['type' => 'hero_title', 'data' => []]]]);
    $standard = mastheadTheme(['name' => 'Standard header', 'header_layout' => null, 'footer_layout' => null]);
    $template = mastheadTemplate($masthead, ['title' => 'Navigator news', 'subtitle' => 'December 2026']);
    $themeField = config('filament-email-templates.theme_table_name').'_id';

    livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->assertFormFieldVisible('title')
        ->assertFormFieldVisible('subtitle')
        ->fillForm([$themeField => $titleBlock->id])
        ->assertFormFieldVisible('title')
        ->assertFormFieldHidden('subtitle')
        ->fillForm([$themeField => $standard->id])
        ->assertFormFieldVisible('title')
        ->assertFormFieldHidden('subtitle')
        ->fillForm([$themeField => $logoOnly->id])
        ->assertFormFieldHidden('title')
        ->assertFormFieldHidden('subtitle')
        ->call('save')
        ->assertHasNoFormErrors();

    // A hidden field keeps what was saved, so going back to the first theme brings the words back.
    expect($template->refresh())
        ->title->toBe('Navigator news')
        ->subtitle->toBe('December 2026');
});

it('asks for the email logo only when the chosen theme shows it', function () {
    $ownPicture = mastheadTheme(['name' => 'Own picture', 'header_layout' => [['type' => 'logo', 'data' => ['image' => 'media/logo.png']]]]);
    $emailLogo = mastheadTheme(['name' => 'Email logo', 'header_layout' => [['type' => 'logo', 'data' => []]]]);
    $standard = mastheadTheme(['name' => 'Standard header', 'header_layout' => null, 'footer_layout' => null]);
    $template = mastheadTemplate($ownPicture, ['logo' => 'https://example.com/saved-logo.png']);
    $themeField = config('filament-email-templates.theme_table_name').'_id';

    livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])
        ->assertFormFieldHidden('logo_type')
        ->assertFormFieldHidden('logo')
        ->call('save')
        ->assertHasNoFormErrors()
        ->fillForm([$themeField => $emailLogo->id])
        ->assertFormFieldVisible('logo_type')
        ->fillForm([$themeField => $standard->id])
        ->assertFormFieldVisible('logo_type');

    // Saving with the logo fields hidden keeps the logo the email already had.
    expect($template->refresh()->getRawOriginal('logo'))->toBe('https://example.com/saved-logo.png');
});
