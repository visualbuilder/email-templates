<!-- BLOCK: LOGO -->
@php
    $contentWidth = (int) config('filament-email-templates.content_width');
    $logoWidth = config('filament-email-templates.logo_width');
    $bandBg = $theme['header_bg_color'] ?? '#ffffff';
    $margin = ['left' => '0 auto 0 0', 'center' => '0 auto', 'right' => '0 0 0 auto'][$block['align']];
@endphp
<tr>
    <td bgcolor="{{ $bandBg }}" align="center" style="background-color: {{ $bandBg }};">
        <!--[if (gte mso 9)|(IE)]>
        <table role="presentation" align="center" border="0" cellspacing="0" cellpadding="0" width="{{ $contentWidth }}">
            <tr>
                <td align="center" valign="top" width="{{ $contentWidth }}">
        <![endif]-->
        <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: {{ $contentWidth }}px;">
            <tr>
                <td align="{{ $block['align'] }}" valign="top" style="padding: 30px 10px 30px 10px;">
                    <img alt="{{ config('app.name') }}" src="{{ $block['logo'] }}" width="{{ $logoWidth }}" height="{{ config('filament-email-templates.logo_height') }}" style="display: block; margin: {{ $margin }}; width: {{ $logoWidth }}px; max-width: {{ $logoWidth }}px;" border="0">
                </td>
            </tr>
        </table>
        <!--[if (gte mso 9)|(IE)]>
                </td>
            </tr>
        </table>
        <![endif]-->
    </td>
</tr>
