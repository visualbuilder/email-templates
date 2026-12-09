<?php

use Visualbuilder\EmailTemplates\Models\EmailTemplate;
use Visualbuilder\EmailTemplates\Models\EmailTemplateTheme;

function previewColours(array $overrides = []): array
{
    return [
        'header_bg_color' => '#FAFAFA', 'body_bg_color' => '#FAFAFA', 'content_bg_color' => '#FFFFFF',
        'footer_bg_color' => '#333333', 'callout_bg_color' => '#EEEEEE', 'button_bg_color' => '#1E88E5',
        'body_color' => '#333333', 'callout_color' => '#000000', 'button_color' => '#FFFFFF', 'anchor_color' => '#1E88E5',
        ...$overrides,
    ];
}

it('renders a button shortcode as a button in the template preview', function () {
    $theme = EmailTemplateTheme::factory()->create(['colours' => previewColours()]);
    $template = EmailTemplate::factory()->create([
        config('filament-email-templates.theme_table_name').'_id' => $theme->id,
        'content' => "<p>Welcome</p><p>{{button url='https://example.com/start' title='Set up your account'}}</p>",
    ]);

    $html = base64_decode($template->getBase64EmailPreviewData());

    expect($html)->not->toContain('{{button')
        ->toContain('href="https://example.com/start"')
        ->toContain('Set up your account');
});

it('colours the preview button with the theme being previewed', function () {
    $own = EmailTemplateTheme::factory()->create(['colours' => previewColours()]);
    $other = EmailTemplateTheme::factory()->create(['colours' => previewColours(['button_bg_color' => '#ABCDEF'])]);
    $template = EmailTemplate::factory()->create([
        config('filament-email-templates.theme_table_name').'_id' => $own->id,
        'content' => "<p>{{button url='https://example.com/start' title='Go'}}</p>",
    ]);

    expect($template->getEmailPreviewData($other)['content'])->toContain('#ABCDEF')
        ->and($template->theme->is($own))->toBeTrue();
});
