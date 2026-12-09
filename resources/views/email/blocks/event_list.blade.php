<!-- BLOCK: DATED LIST -->
@php
    use Visualbuilder\EmailTemplates\Layout\ThemeDesign;

    $cellBg = $theme['content_bg_color'] ?? '#ffffff';
    $textColor = $theme['body_color'] ?? '#333333';
    $accent = $theme['anchor_color'] ?? $textColor;
    $tileBg = ThemeDesign::hex($theme['button_bg_color'] ?? null) ?? '#1e88e5';
    $tileText = ThemeDesign::hex($theme['button_color'] ?? null) ?? ThemeDesign::readableOn($tileBg);
    $radius = min(ThemeDesign::radius($theme), 12);
@endphp
@include('vb-email-templates::email.parts._block_open', ['theme' => $theme, 'padding' => '20px 30px 10px 30px'])
@if(filled($block['heading'] ?? null))
    <h2 style="margin: 0 0 14px 0; font-size: 24px; mso-line-height-rule: exactly; line-height: 30px; {{ ThemeDesign::headingCss($theme) }}">{{ $block['heading'] }}</h2>
@endif
<table role="presentation" border="0" cellspacing="0" cellpadding="0" width="100%">
    @foreach($block['items'] ?? [] as $item)
        <tr>
            <td bgcolor="{{ $cellBg }}" width="64" valign="top" style="width: 64px; padding: 0 0 14px 0; background-color: {{ $cellBg }};">
                <table role="presentation" border="0" cellspacing="0" cellpadding="0" width="64">
                    <tr>
                        <td bgcolor="{{ $tileBg }}" align="center" style="padding: 8px 4px 8px 4px; background-color: {{ $tileBg }}; color: {{ $tileText }}; font-family: {{ ThemeDesign::font($theme) }}; border-radius: {{ $radius }}px;">
                            <span style="display: block; font-size: 22px; font-weight: 700; mso-line-height-rule: exactly; line-height: 26px;">{{ $item['day'] }}</span>
                            <span style="display: block; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; mso-line-height-rule: exactly; line-height: 16px;">{{ $item['month'] }}</span>
                        </td>
                    </tr>
                </table>
            </td>
            <td bgcolor="{{ $cellBg }}" valign="top" style="padding: 0 0 14px 16px; background-color: {{ $cellBg }}; color: {{ $textColor }}; font-family: {{ ThemeDesign::font($theme) }}; font-size: 16px; mso-line-height-rule: exactly; line-height: 24px;">
                <strong style="font-size: 18px;">{{ $item['title'] }}</strong>
                @if(filled($item['text']))<br>{{ $item['text'] }}@endif
                @if(filled($item['link_label']) && filled($item['link_url']))
                    <br><a href="{{ $item['link_url'] }}" target="_blank" style="font-weight: 700; color: {{ $accent }};">{{ $item['link_label'] }}</a>
                @endif
            </td>
        </tr>
    @endforeach
</table>
@include('vb-email-templates::email.parts._block_close')
