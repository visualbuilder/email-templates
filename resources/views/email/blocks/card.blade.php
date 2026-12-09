<!-- BLOCK: CARD -->
@php
    use Visualbuilder\EmailTemplates\Layout\ThemeDesign;

    $cellBg = $theme['content_bg_color'] ?? '#ffffff';
    $panelBg = ThemeDesign::hex($theme['callout_bg_color'] ?? null) ?? '#f3f4f6';
    // On a band of the callout colour the panel would vanish: it takes the page text colour's
    // opposite instead, so it still reads as a panel.
    $panelText = ThemeDesign::hex($theme['callout_color'] ?? null) ?? ThemeDesign::readableOn($panelBg);
    if (strcasecmp($panelBg, (string) $cellBg) === 0) {
        $panelText = $theme['body_color'] ?? ThemeDesign::readableOn($panelBg);
        $panelBg = ThemeDesign::readableOn($panelText) === '#FFFFFF' ? '#FFFFFF' : '#1A1A1A';
        $panelText = ThemeDesign::readableOn($panelBg);
    }
    $radius = ThemeDesign::radius($theme);
    $hasButton = filled($block['button_label'] ?? null) && filled($block['button_url'] ?? null);
    // The button sits on the panel, so it is drawn against the panel colour.
    $panelTheme = ThemeDesign::onBand([...$theme, 'callout_bg_color' => $panelBg, 'callout_color' => $panelText], 'callout');
@endphp
@include('vb-email-templates::email.parts._block_open', ['theme' => $theme, 'padding' => '20px 30px 20px 30px'])
<table role="presentation" border="0" cellspacing="0" cellpadding="0" width="100%">
    <tr>
        @if(filled($block['image'] ?? null))
            <td bgcolor="{{ $panelBg }}" width="96" valign="top" style="width: 96px; padding: 24px 0 24px 24px; background-color: {{ $panelBg }}; border-radius: {{ $radius }}px 0 0 {{ $radius }}px;">
                <img src="{{ $block['image'] }}" alt="{{ $block['image_alt'] ?? '' }}" width="72" style="display: block; width: 72px; max-width: 72px; height: auto; border: 0;@if($radius > 0) border-radius: {{ min($radius, 12) }}px;@endif">
            </td>
        @endif
        <td bgcolor="{{ $panelBg }}" valign="top" style="padding: 24px 24px 24px 24px; background-color: {{ $panelBg }}; color: {{ $panelText }}; font-size: 16px; mso-line-height-rule: exactly; line-height: 26px; border-radius: {{ filled($block['image'] ?? null) ? '0 '.$radius.'px '.$radius.'px 0' : $radius.'px' }};">
            <h3 style="margin: 0 0 6px 0; font-size: 20px; mso-line-height-rule: exactly; line-height: 26px; {{ ThemeDesign::headingCss([...$theme, 'heading_color' => $panelText]) }}">{{ $block['heading'] ?? '' }}</h3>
            @if(filled($block['text'] ?? null))
                <p style="margin: 0; color: {{ $panelText }};">{!! nl2br(e($block['text'])) !!}</p>
            @endif
            @if($hasButton)
                @include('vb-email-templates::email.parts._block_button', ['theme' => $panelTheme, 'label' => $block['button_label'], 'url' => $block['button_url'], 'align' => 'left'])
            @endif
        </td>
    </tr>
</table>
@include('vb-email-templates::email.parts._block_close')
