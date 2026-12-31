<!-- BLOCK: CARD -->
@php
    use Visualbuilder\EmailTemplates\Layout\ThemeDesign;

    $cellBg = $theme['content_bg_color'] ?? '#ffffff';
    $panelBg = ThemeDesign::hex($theme['callout_bg_color'] ?? null) ?? '#f3f4f6';
    // On a band of the callout colour the panel would vanish: it takes a contrasting colour
    // instead, so it still reads as a panel.
    $panelText = ThemeDesign::hex($theme['callout_color'] ?? null) ?? ThemeDesign::readableOn($panelBg);
    if (strcasecmp($panelBg, (string) $cellBg) === 0) {
        // Light band: a white panel, or pale grey when the band is itself white. Dark band: near-black, or dark grey.
        $panelBg = ThemeDesign::readableOn($panelBg) === '#FFFFFF'
            ? (strcasecmp($panelBg, '#1A1A1A') === 0 ? '#333333' : '#1A1A1A')
            : (in_array(strtoupper($panelBg), ['#FFFFFF', '#FFF'], true) ? '#F3F4F6' : '#FFFFFF');
        $panelText = ThemeDesign::readableOn($panelBg);
    }
    $radius = ThemeDesign::radius($theme);
    $hasButton = filled($block['button_label'] ?? null) && filled($block['button_url'] ?? null);
    // With Theme default the button sits on the panel, so it is drawn against the panel colour.
    $panelTheme = ThemeDesign::onBand([...$theme, 'callout_bg_color' => $panelBg, 'callout_color' => $panelText], 'callout');
@endphp
@include('vb-email-templates::email.parts._block_open', ['theme' => $theme, 'padding' => '20px 30px 20px 30px'])
<table role="presentation" border="0" cellspacing="0" cellpadding="0" width="100%">
    <tr>
        @if(filled($block['image'] ?? null))
            <td bgcolor="{{ $panelBg }}" width="72" valign="top" style="width: 72px; padding: 24px 0 24px 24px; background-color: {{ $panelBg }}; border-radius: {{ $radius }}px 0 0 {{ $radius }}px;">
                <img src="{{ $block['image'] }}" alt="{{ $block['image_alt'] ?? '' }}" width="72" style="display: block; width: 72px; max-width: 72px; height: auto; border: 0;@if($radius > 0) border-radius: {{ min($radius, 12) }}px;@endif">
            </td>
        @endif
        <td bgcolor="{{ $panelBg }}" valign="top" style="padding: 24px 24px 24px 24px; background-color: {{ $panelBg }}; color: {{ $panelText }}; font-size: 16px; mso-line-height-rule: exactly; line-height: 26px; border-radius: {{ filled($block['image'] ?? null) ? '0 '.$radius.'px '.$radius.'px 0' : $radius.'px' }};">
            <h3 style="margin: 0 0 6px 0; font-size: 20px; mso-line-height-rule: exactly; line-height: 26px; {{ ThemeDesign::headingCss([...$theme, 'heading_color' => $panelText]) }}">{{ $block['heading'] ?? '' }}</h3>
            @if(filled($block['text'] ?? null))
                <p style="margin: 0; color: {{ $panelText }};">{!! nl2br(e($block['text'])) !!}</p>
            @endif
            @if($hasButton)
                {{-- A chosen button colour takes its palette from the email's theme ($theme), is not inverted on a matching panel, and Theme default keeps $panelTheme. --}}
                @include('vb-email-templates::email.parts._block_button', ['theme' => ThemeDesign::withButtonColours($panelTheme, ThemeDesign::buttonColours($theme, $block['button_colour'] ?? null, $block['button_custom_colour'] ?? null)), 'label' => $block['button_label'], 'url' => $block['button_url'], 'align' => 'left'])
            @endif
        </td>
    </tr>
</table>
@include('vb-email-templates::email.parts._block_close')
