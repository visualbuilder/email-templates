<!-- BLOCK: HERO -->
@php($imageWidth = (int) config('filament-email-templates.content_width') - 60)
@include('vb-email-templates::email.parts._block_open', ['theme' => $theme, 'padding' => '30px 30px 30px 30px'])
@if(filled($block['image'] ?? null))
    <img src="{{ $block['image'] }}" alt="{{ ! empty($block['image_decorative']) ? '' : ($block['image_alt'] ?? '') }}" width="{{ $imageWidth }}" style="display: block; width: 100%; max-width: {{ $imageWidth }}px; height: auto; border: 0; margin: 0 0 20px 0;@if(\Visualbuilder\EmailTemplates\Layout\ThemeDesign::radius($theme) > 0) border-radius: {{ \Visualbuilder\EmailTemplates\Layout\ThemeDesign::radius($theme) }}px;@endif">
@endif
<h2 style="margin: 0 0 10px 0; font-family: {{ \Visualbuilder\EmailTemplates\Layout\ThemeDesign::headingFont($theme) }}; font-size: 28px; font-weight: {{ \Visualbuilder\EmailTemplates\Layout\ThemeDesign::headingWeight($theme) }};@if(\Visualbuilder\EmailTemplates\Layout\ThemeDesign::headingStyle($theme) === 'italic') font-style: italic;@endif mso-line-height-rule: exactly; line-height: 34px; color: {{ \Visualbuilder\EmailTemplates\Layout\ThemeDesign::headingColor($theme) }};">{{ $block['heading'] ?? '' }}</h2>
@if(filled($block['text'] ?? null))
    <p style="margin: 0 0 10px 0; mso-line-height-rule: exactly; line-height: 28px;">{!! nl2br(e($block['text'])) !!}</p>
@endif
@if(filled($block['button_label'] ?? null) && filled($block['button_url'] ?? null))
    @include('vb-email-templates::email.parts._block_button', ['theme' => \Visualbuilder\EmailTemplates\Layout\ThemeDesign::withButtonColours($theme, \Visualbuilder\EmailTemplates\Layout\ThemeDesign::buttonColours($theme, $block['button_colour'] ?? null, $block['button_custom_colour'] ?? null)), 'label' => $block['button_label'], 'url' => $block['button_url'], 'align' => in_array($block['button_align'] ?? null, ['center', 'right'], true) ? $block['button_align'] : 'left'])
@endif
@include('vb-email-templates::email.parts._block_close')
