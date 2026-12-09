<!-- BLOCK: QUOTE -->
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
@endphp
@include('vb-email-templates::email.parts._block_open', ['theme' => $theme, 'padding' => '20px 30px 20px 30px'])
<table role="presentation" border="0" cellspacing="0" cellpadding="0" width="100%">
    <tr>
        <td bgcolor="{{ $panelBg }}" style="padding: 28px 30px 28px 30px; background-color: {{ $panelBg }}; color: {{ $panelText }}; border-radius: {{ $radius }}px;">
            <p style="margin: 0; font-size: 22px; mso-line-height-rule: exactly; line-height: 32px; {{ ThemeDesign::headingCss([...$theme, 'heading_color' => $panelText]) }}">&ldquo;{!! nl2br(e($block['quote'] ?? '')) !!}&rdquo;</p>
            @if(filled($block['name'] ?? null) || filled($block['role'] ?? null))
                <p style="margin: 14px 0 0 0; font-size: 16px; mso-line-height-rule: exactly; line-height: 24px; color: {{ $panelText }};">
                    @if(filled($block['name'] ?? null))<strong>{{ $block['name'] }}</strong>@endif
                    @if(filled($block['name'] ?? null) && filled($block['role'] ?? null))<br>@endif
                    {{ $block['role'] ?? '' }}
                </p>
            @endif
        </td>
    </tr>
</table>
@include('vb-email-templates::email.parts._block_close')
