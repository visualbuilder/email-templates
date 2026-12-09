<?php

use Illuminate\Support\Facades\Storage;
use Visualbuilder\EmailTemplates\Layout\EmailLayoutRenderer;
use Visualbuilder\EmailTemplates\Models\EmailBlock;
use Visualbuilder\EmailTemplates\Models\EmailTemplate;
use Visualbuilder\EmailTemplates\Models\EmailTemplateTheme;
use Visualbuilder\EmailTemplates\Tests\Fixtures\LayoutTestCampaignMail;
use Visualbuilder\EmailTemplates\Tests\Fixtures\LayoutTestMail;
use Visualbuilder\EmailTemplates\Tests\Models\User;

beforeEach(function () {
    $this->makeTheme();
    $this->user = User::factory()->create(['name' => 'Grace Hopper']);
});

function frameTemplate(?array $layout, array $attributes = []): EmailTemplate
{
    return EmailTemplate::factory()->create(array_merge([
        'key' => 'layout-test',
        'title' => 'Hello there',
        'content' => '<p>Classic body for ##user.name##</p>',
        'layout' => $layout,
    ], $attributes));
}

function frameTheme(?array $header, ?array $footer): EmailTemplateTheme
{
    $theme = EmailTemplateTheme::query()->where('name', 'Modern Bold')->firstOrFail();
    $theme->update(['header_layout' => $header, 'footer_layout' => $footer]);

    return $theme;
}

function frameHeader(): array
{
    return [
        'h1' => ['type' => 'logo', 'data' => ['align' => 'left']],
        'h2' => ['type' => 'hero_title', 'data' => []],
    ];
}

function frameFooter(): array
{
    return [
        'f1' => ['type' => 'rich_text', 'data' => ['content' => '<p>Footer for ##user.name##</p>']],
        'f2' => ['type' => 'social_links', 'data' => ['align' => 'center', 'links' => [
            ['label' => 'LinkedIn', 'url' => 'https://www.linkedin.com/company/example'],
            ['label' => 'Bad', 'url' => 'javascript:alert(1)'],
        ]]],
    ];
}

it('wraps a classic body in the theme header and footer blocks', function () {
    frameTheme(frameHeader(), frameFooter());
    frameTemplate(null);

    $mailable = new LayoutTestMail($this->user);
    $html = $mailable->render();

    expect($mailable->view)->toBe('vb-email-templates::email.themed')
        ->and($html)->toContain('<!-- BLOCK: LOGO -->')
        ->toContain('<!-- BLOCK: HERO TITLE -->')
        ->toContain('Hello there')
        ->toContain('Classic body for Grace Hopper')
        ->toContain('Footer for Grace Hopper')
        ->toContain('href="https://www.linkedin.com/company/example"')
        ->not->toContain('<!-- LOGO -->')
        ->not->toContain('<!-- SUPPORT CALLOUT -->')
        ->not->toContain('<!-- FOOTER -->')
        ->not->toContain('javascript:')
        ->and(strpos($html, '<!-- BLOCK: LOGO -->'))->toBeLessThan(strpos($html, 'Classic body'))
        ->and(strpos($html, 'Classic body'))->toBeLessThan(strpos($html, 'Footer for'));
});

it('wraps a block body in the theme header and footer blocks', function () {
    frameTheme(frameHeader(), frameFooter());
    frameTemplate(['u1' => ['type' => 'rich_text', 'data' => ['content' => '<p>First block for ##user.name##</p>']]]);

    $html = (new LayoutTestMail($this->user))->render();

    expect($html)->toContain('First block for Grace Hopper')
        ->not->toContain('Classic body')
        ->and(strpos($html, '<!-- BLOCK: LOGO -->'))->toBeLessThan(strpos($html, 'First block for'))
        ->and(strpos($html, 'First block for'))->toBeLessThan(strpos($html, 'Footer for'));
});

it('keeps the fixed header when only the footer has blocks', function () {
    frameTheme(null, frameFooter());
    frameTemplate(null);

    expect((new LayoutTestMail($this->user))->render())
        ->toContain('<!-- LOGO -->')
        ->toContain('Hello there')
        ->toContain('Footer for Grace Hopper')
        ->not->toContain('<!-- SUPPORT CALLOUT -->');
});

it('keeps the fixed footer when only the header has blocks', function () {
    frameTheme(frameHeader(), null);
    frameTemplate(null);

    expect((new LayoutTestMail($this->user))->render())
        ->toContain('<!-- SUPPORT CALLOUT -->')
        ->toContain('<!-- FOOTER -->')
        ->toContain('<!-- BLOCK: LOGO -->')
        ->not->toContain('<!-- LOGO -->');
});

it('keeps the unsubscribe line after a footer block list', function () {
    frameTheme(null, frameFooter());
    frameTemplate(null);

    $html = (new LayoutTestCampaignMail($this->user))->render();

    expect($html)->toContain('<!-- UNSUBSCRIBE -->')
        ->toContain('<a href="https://example.com/unsubscribe/abc123"')
        ->and(strpos($html, 'Footer for'))->toBeLessThan(strpos($html, '<!-- UNSUBSCRIBE -->'));
});

it('renders a balanced table structure through the themed view', function (?array $header, ?array $footer) {
    frameTheme($header, $footer);
    frameTemplate(null);

    $html = (new LayoutTestMail($this->user))->render();

    expect(substr_count($html, '<table'))->toBe(substr_count($html, '</table>'))
        ->and(substr_count($html, '<tr'))->toBe(substr_count($html, '</tr>'));
})->with([
    'header and footer' => [frameHeader(), frameFooter()],
    'header only' => [frameHeader(), null],
    'footer only' => [null, frameFooter()],
]);

it('uses the themed view for the default and layout views of a theme with lists', function () {
    $theme = frameTheme(frameHeader(), null);
    $template = frameTemplate(null);

    expect($template->frameViewPath('vb-email-templates::email.default'))->toBe('vb-email-templates::email.themed')
        ->and($template->frameViewPath('vb-email-templates::email.layout'))->toBe('vb-email-templates::email.themed')
        ->and($template->renderViewPath())->toBe('vb-email-templates::email.themed')
        ->and($theme->hasFrameLayout())->toBeTrue();
});

it('keeps a developer view for a theme with lists', function () {
    frameTheme(frameHeader(), frameFooter());
    $template = frameTemplate(null, ['view' => 'letter']);

    expect($template->renderViewPath())->toBe('vb-email-templates::email.letter')
        ->and($template->frameViewPath($template->view_path))->toBe('vb-email-templates::email.letter');
});

it('keeps the default and layout views for a theme without lists', function (?array $header, ?array $footer) {
    $theme = frameTheme($header, $footer);
    $template = frameTemplate(null);

    expect($theme->hasFrameLayout())->toBeFalse()
        ->and($template->frameViewPath('vb-email-templates::email.default'))->toBe('vb-email-templates::email.default')
        ->and($template->frameViewPath('vb-email-templates::email.layout'))->toBe('vb-email-templates::email.layout');
})->with([
    'null lists' => [null, null],
    'empty lists' => [[], []],
]);

it('resolves the view for a theme other than the template\'s own', function () {
    $template = frameTemplate(null);
    $other = EmailTemplateTheme::factory()->create(['name' => 'Other', 'header_layout' => frameHeader()]);

    expect($template->renderViewPath())->toBe('vb-email-templates::email.default')
        ->and($template->renderViewPath($other))->toBe('vb-email-templates::email.themed');
});

it('adds the rendered header blocks to the preview data', function () {
    frameTheme(frameHeader(), null);

    $data = frameTemplate(null)->getEmailPreviewData();

    expect($data['headerBlocks'])->toBeString()->toContain('<!-- BLOCK: LOGO -->')
        ->and($data['headerBlocks'])->toContain('Hello there')
        ->and($data['footerBlocks'])->toBeNull();
});

it('leaves the header blocks null in the preview data of a theme without a header list', function () {
    $data = frameTemplate(null)->getEmailPreviewData();

    expect($data['headerBlocks'])->toBeNull()
        ->and($data['footerBlocks'])->toBeNull();
});

it('places the logo at the stored position and centres an unknown one', function () {
    $renderer = app(EmailLayoutRenderer::class)->withFrame(['logo' => 'https://example.com/logo.png', 'title' => '']);

    $right = $renderer->renderBlock('logo', ['align' => 'right'], null);
    $unknown = $renderer->renderBlock('logo', ['align' => '"><script>'], null);

    expect($right)->toContain('align="right"')
        ->toContain('margin: 0 0 0 auto;')
        ->toContain('src="https://example.com/logo.png"')
        ->and($unknown)->toContain('<td align="center" valign="top"')
        ->not->toContain('script');
});

it('shows the configured logo when a logo block has no frame', function () {
    config(['filament-email-templates.logo' => 'media/email-templates/logo.png']);

    expect(app(EmailLayoutRenderer::class)->renderBlock('logo', ['align' => 'center'], null))
        ->toContain('src="'.asset('media/email-templates/logo.png').'"');
});

it('keeps the standard logo markup for a logo block without an image or a width', function () {
    config(['filament-email-templates.logo_width' => '400', 'filament-email-templates.logo_height' => '83']);
    $renderer = app(EmailLayoutRenderer::class)->withFrame(['logo' => 'https://example.com/logo.png', 'title' => '']);

    expect($renderer->renderBlock('logo', ['align' => 'center'], null))
        ->toContain('<img alt="'.config('app.name').'" src="https://example.com/logo.png" width="400" height="83" style="display: block; margin: 0 auto; width: 400px; max-width: 400px;" border="0">')
        ->not->toContain('<a ');
});

it('draws an uploaded logo at the chosen width with its own height, alt text and link', function () {
    config(['filament-email-templates.block_images_disk' => 'public', 'filament-email-templates.content_width' => '650']);
    $renderer = app(EmailLayoutRenderer::class)->withFrame(['logo' => 'https://example.com/template-logo.png', 'title' => '']);

    $html = $renderer->renderBlock('logo', [
        'align' => 'left',
        'image' => 'media/email-templates/blocks/brand.png',
        'width' => 180,
        'alt' => 'Example Ltd',
        'link_url' => 'https://example.com/',
    ], null);

    expect($html)
        ->toContain('src="'.Storage::disk('public')->url('media/email-templates/blocks/brand.png').'"')
        ->toContain('alt="Example Ltd"')
        ->toContain('width="180"')
        ->toContain('width: 180px; max-width: 100%; height: auto;')
        ->toContain('<a href="https://example.com/" target="_blank"')
        ->not->toContain('height="')
        ->not->toContain('template-logo.png');
});

it('keeps a logo width inside the content column and drops a link that is not a web address', function () {
    config(['filament-email-templates.content_width' => '650']);
    $renderer = app(EmailLayoutRenderer::class)->withFrame(['logo' => 'https://example.com/logo.png', 'title' => '']);

    expect($renderer->renderBlock('logo', ['align' => 'center', 'width' => 5000, 'link_url' => 'javascript:alert(1)'], null))
        ->toContain('width="650"')
        ->not->toContain('javascript')
        ->and($renderer->renderBlock('logo', ['align' => 'center', 'width' => '"><script>'], null))
        ->not->toContain('script');
});

it('draws a banner image edge to edge on the header colour, and an overlapping one over a split band', function () {
    config(['filament-email-templates.block_images_disk' => 'public', 'filament-email-templates.content_width' => '650']);
    $renderer = app(EmailLayoutRenderer::class)->withTheme(['header_bg_color' => '#111111', 'body_bg_color' => '#EEEEEE', 'content_bg_color' => '#FFFFFF']);
    $image = ['image' => 'media/email-templates/blocks/banner.png', 'alt' => 'Banner'];

    $content = $renderer->renderBlock('image', $image, null);
    $banner = $renderer->renderBlock('image', [...$image, 'placement' => 'banner'], null);
    $overlap = $renderer->renderBlock('image', [...$image, 'placement' => 'overlap', 'band_ends_at' => '64.15'], null);
    $unsafe = $renderer->renderBlock('image', [...$image, 'placement' => 'overlap', 'band_ends_at' => '50%);}</style><script>'], null);

    expect($content)->toContain('width="590"')->not->toContain('#111111')
        ->and($banner)->toContain('<td bgcolor="#111111" align="center" style="background-color: #111111;">')
        ->toContain('width="650"')
        ->not->toContain('linear-gradient')
        ->and($overlap)->toContain('linear-gradient(to bottom, #111111 0%, #111111 64.15%, #EEEEEE 64.15%, #EEEEEE 100%)')
        ->and($unsafe)->toContain('#111111 50%, #EEEEEE 50%')
        ->not->toContain('script');
});

it('shows a stand-in title in a preview and nothing in a send without a title', function () {
    $renderer = app(EmailLayoutRenderer::class)->withTheme(EmailTemplateTheme::query()->firstOrFail()->colours);

    expect($renderer->renderBlock('hero_title', [], null))->toContain('Email title')
        ->and($renderer->renderBlock('hero_title', [], $this->user))->not->toContain('Email title');
});

it('renders the support details through the support part', function () {
    $renderer = app(EmailLayoutRenderer::class)->withTheme(EmailTemplateTheme::query()->firstOrFail()->colours);

    expect($renderer->renderBlock('support', [], null))
        ->toContain('<!-- BLOCK: SUPPORT -->')
        ->toContain('<!-- SUPPORT CALLOUT -->');
});

it('keeps the frame for blocks inside a saved block', function () {
    $block = EmailBlock::create([
        'name' => 'Saved footer',
        'is_active' => true,
        'layout' => ['s1' => ['type' => 'rich_text', 'data' => ['content' => '<p>Saved footer for ##user.name##</p>']]],
    ]);
    frameTheme(null, ['f1' => ['type' => 'saved_block', 'data' => ['email_block_id' => $block->id]]]);
    frameTemplate(null);

    expect((new LayoutTestMail($this->user))->render())->toContain('Saved footer for Grace Hopper');
});

it('escapes a social link label and address', function () {
    $html = app(EmailLayoutRenderer::class)->renderBlock('social_links', ['align' => 'left', 'links' => [
        ['label' => '<b>X</b>', 'url' => 'https://example.com/?a=1&b="2"'],
        ['label' => 'Second', 'url' => 'https://example.com/second'],
    ]], null);

    expect($html)->toContain('&lt;b&gt;X&lt;/b&gt;')
        ->toContain('href="https://example.com/?a=1&amp;b=&quot;2&quot;"')
        ->toContain('&nbsp;|&nbsp;')
        ->not->toContain('<b>X</b>');
});

it('sends the template preheader in a classic email', function () {
    frameTemplate(null, ['preheader' => 'Read me first ##user.name##']);

    $mailable = new LayoutTestMail($this->user);
    $html = $mailable->render();

    expect($mailable->view)->toBe('vb-email-templates::email.default')
        ->and($html)->toMatch('/<!-- HIDDEN PREHEADER TEXT -->\s*<div[^>]*>\s*Read me first Grace Hopper\s*<\/div>/');
});

it('sends the template preheader in a block email', function () {
    frameTemplate(['u1' => ['type' => 'rich_text', 'data' => ['content' => '<p>x</p>']]], ['preheader' => 'Read me first ##user.name##']);

    $mailable = new LayoutTestMail($this->user);
    $html = $mailable->render();

    expect($mailable->view)->toBe('vb-email-templates::email.layout')
        ->and($html)->toMatch('/<!-- HIDDEN PREHEADER TEXT -->\s*<div[^>]*>\s*Read me first Grace Hopper\s*<\/div>/');
});

it('sends the template preheader under a theme header list', function () {
    frameTheme(frameHeader(), null);
    frameTemplate(null, ['preheader' => 'Read me first ##user.name##']);

    $mailable = new LayoutTestMail($this->user);
    $html = $mailable->render();

    expect($mailable->view)->toBe('vb-email-templates::email.themed')
        ->and($html)->toContain('<!-- BLOCK: LOGO -->')
        ->toMatch('/<!-- HIDDEN PREHEADER TEXT -->\s*<div[^>]*>\s*Read me first Grace Hopper\s*<\/div>/');
});

it('shows the template preheader in the template preview', function () {
    $template = frameTemplate(null, ['preheader' => 'Read me first']);

    expect(base64_decode($template->getBase64EmailPreviewData()))
        ->toMatch('/<!-- HIDDEN PREHEADER TEXT -->\s*<div[^>]*>\s*Read me first\s*<\/div>/');
});

it('draws a full width banner with no width limit outside Outlook', function () {
    config(['filament-email-templates.content_width' => 600]);
    $renderer = app(EmailLayoutRenderer::class)->withTheme(['header_bg_color' => '#111111']);

    $full = $renderer->renderBlock('image', ['image' => 'media/email-templates/blocks/banner.png', 'placement' => 'full'], null);

    expect($full)->toContain('<td bgcolor="#111111"')
        ->toContain('width="600" style="display: block; width: 100%;  height: auto;"')
        ->not->toContain('max-width: 600px')
        ->and(substr_count($full, '<table'))->toBe(substr_count($full, '</table>'));
});
