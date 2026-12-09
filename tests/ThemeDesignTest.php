<?php

use Visualbuilder\EmailTemplates\Layout\EmailLayoutRenderer;
use Visualbuilder\EmailTemplates\Layout\ThemeDesign;

function designTheme(array $overrides = []): array
{
    return [
        'header_bg_color' => '#5B34FF',
        'body_bg_color' => '#FFFFFF',
        'content_bg_color' => '#FFFFFF',
        'footer_bg_color' => '#0D0B29',
        'callout_bg_color' => '#D8CDFF',
        'button_bg_color' => '#5B34FF',
        'body_color' => '#1A1A1A',
        'callout_color' => '#1A1A1A',
        'button_color' => '#FFFFFF',
        'anchor_color' => '#5B34FF',
        ...$overrides,
    ];
}

it('keeps the configured font, bold upright headings and 4px buttons for a theme with no design settings', function () {
    config(['filament-email-templates.font_family' => 'Lato, Arial']);

    expect(ThemeDesign::font([]))->toBe('Lato, Arial')
        ->and(ThemeDesign::headingFont([]))->toBe('Lato, Arial')
        ->and(ThemeDesign::headingWeight([]))->toBe(700)
        ->and(ThemeDesign::headingStyle([]))->toBe('normal')
        ->and(ThemeDesign::headingColor(['body_color' => '#222222']))->toBe('#222222')
        ->and(ThemeDesign::radius([]))->toBe(0)
        ->and(ThemeDesign::buttonRadius([]))->toBe(4);
});

it('reads only listed fonts, hex colours and radii in range from a theme', function () {
    $theme = [
        'font_family' => 'georgia',
        'heading_font_family' => 'x; background: url(evil)',
        'heading_color' => 'red; }',
        'body_color' => '#123456',
        'radius' => 900,
        'button_radius' => '-3',
        'heading_style' => 'oblique"><script>',
    ];

    expect(ThemeDesign::font($theme))->toBe(ThemeDesign::FONTS['georgia']['stack'])
        ->and(ThemeDesign::headingFont($theme))->toBe(ThemeDesign::FONTS['georgia']['stack'])
        ->and(ThemeDesign::headingColor($theme))->toBe('#123456')
        ->and(ThemeDesign::radius($theme))->toBe(ThemeDesign::MAX_RADIUS)
        ->and(ThemeDesign::buttonRadius($theme))->toBe(0)
        ->and(ThemeDesign::headingStyle($theme))->toBe('normal');
});

it('turns a band into the page and content colour with readable text', function () {
    $onHeader = ThemeDesign::onBand(designTheme(), 'header');
    $onCallout = ThemeDesign::onBand(designTheme(), 'callout');

    expect($onHeader)->toMatchArray([
        'body_bg_color' => '#5B34FF',
        'content_bg_color' => '#5B34FF',
        'body_color' => '#FFFFFF',
        'anchor_color' => '#FFFFFF',
        'heading_color' => '#FFFFFF',
        // The button is the band colour, so it swaps to stay visible.
        'button_bg_color' => '#FFFFFF',
        'button_color' => '#5B34FF',
    ])
        ->and($onCallout)->toMatchArray(['content_bg_color' => '#D8CDFF', 'body_color' => '#1A1A1A', 'button_bg_color' => '#5B34FF']);
});

it('leaves the theme alone for no band, an unknown band or a band with no colour', function (mixed $band, array $overrides) {
    $theme = designTheme($overrides);

    expect(ThemeDesign::onBand($theme, $band))->toBe($theme);
})->with([
    'none' => [null, []],
    'unknown' => ['"><script>', []],
    'not text' => [['header'], []],
    'no colour' => ['footer', ['footer_bg_color' => null]],
]);

it('draws a block on its band and the next block on the standard background', function () {
    $renderer = app(EmailLayoutRenderer::class)->withTheme(designTheme());

    $banded = $renderer->renderBlock('hero', ['heading' => 'Spring training', 'band' => 'header'], null);
    $plain = $renderer->renderBlock('hero', ['heading' => 'Spring training'], null);

    expect($banded)->toContain('bgcolor="#5B34FF"')
        ->not->toContain('bgcolor="#FFFFFF"')
        ->toContain('color: #FFFFFF;')
        ->and($plain)->toContain('bgcolor="#FFFFFF"')
        ->not->toContain('bgcolor="#5B34FF"');
});

it('draws headings, buttons and pictures in the theme type and shape', function () {
    $renderer = app(EmailLayoutRenderer::class)->withTheme(designTheme([
        'heading_font_family' => 'georgia',
        'heading_style' => 'italic',
        'heading_color' => '#5B34FF',
        'button_radius' => 25,
    ]));

    $html = $renderer->renderBlock('hero', ['heading' => 'Hello', 'button_label' => 'Book', 'button_url' => 'https://example.com'], null);

    expect($html)->toContain('font-family: '.e(ThemeDesign::FONTS['georgia']['stack']))
        ->toContain('font-style: italic;')
        ->toContain('color: #5B34FF;')
        ->toContain('border-radius: 25px')
        ->toContain('arcsize="50%"');
});

it('keeps the button markup of a theme with no button radius', function () {
    $html = app(EmailLayoutRenderer::class)->withTheme(designTheme())
        ->renderBlock('button', ['label' => 'Book', 'url' => 'https://example.com'], null);

    expect($html)->toContain('border-radius: 4px')->toContain('arcsize="8%"');
});

it('draws footer links on the footer colour when the block is given that band', function () {
    $html = app(EmailLayoutRenderer::class)->withTheme(designTheme(['footer_color' => '#EEEEEE']))
        ->renderBlock('social_links', ['band' => 'footer', 'align' => 'center', 'links' => [['label' => 'Website', 'url' => 'https://example.com']]], null);

    expect($html)->toContain('bgcolor="#0D0B29"')->toContain('color: #EEEEEE;')->not->toContain('bgcolor="#FFFFFF"');
});
