<!-- BLOCK: MASTHEAD -->
@php
    use Visualbuilder\EmailTemplates\Layout\ThemeDesign;
@endphp
@include('vb-email-templates::email.parts._block_open', ['theme' => $theme, 'padding' => '24px 30px 16px 30px', 'align' => 'left'])
<table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%">
    <tr>
        <td align="left" valign="bottom" width="{{ $block['width'] }}" style="font-size: 0; line-height: 0;">
            @if(filled($block['link_url'] ?? null))<a href="{{ $block['link_url'] }}" target="_blank" style="display: block; text-decoration: none;">@endif
            <img alt="{{ $block['alt'] }}" src="{{ $block['logo'] }}" width="{{ $block['width'] }}" style="display: block; width: {{ $block['width'] }}px; max-width: 100%; height: auto;" border="0">
            @if(filled($block['link_url'] ?? null))</a>@endif
        </td>
        <td align="right" valign="bottom" style="padding-left: 16px; font-family: {{ ThemeDesign::font($theme) }}; color: {{ $theme['heading_color'] ?? ($theme['body_color'] ?? '#333333') }};">
            @if(filled($block['title']))
                <p style="margin: 0; font-size: 20px; mso-line-height-rule: exactly; line-height: 26px; {{ ThemeDesign::headingCss($theme) }}">{{ $block['title'] }}</p>
            @endif
            @if(filled($block['subtitle']))
                <p style="margin: 0; font-size: 14px; mso-line-height-rule: exactly; line-height: 20px; font-weight: 400;">{{ $block['subtitle'] }}</p>
            @endif
        </td>
    </tr>
</table>
@include('vb-email-templates::email.parts._block_close')
