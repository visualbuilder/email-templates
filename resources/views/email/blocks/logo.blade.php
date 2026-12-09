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
@php
    // The email's own logo at the standard size keeps the configured height, as before. An
    // uploaded image or a chosen width has an unknown shape, so the height follows the width.
    $logoWidth = $block['width'] ?? $logoWidth;
    $fixedHeight = ! ($block['uploaded'] ?? false) && ($block['width'] ?? null) === null;
    $heightAttribute = $fixedHeight ? ' height="'.e(config('filament-email-templates.logo_height')).'"' : '';
    $sizeStyle = $fixedHeight
        ? "width: {$logoWidth}px; max-width: {$logoWidth}px;"
        : "width: {$logoWidth}px; max-width: 100%; height: auto;";
@endphp
                    @if(filled($block['link_url'] ?? null))<a href="{{ $block['link_url'] }}" target="_blank" style="display: block; text-decoration: none;">@endif
                    <img alt="{{ $block['alt'] ?? config('app.name') }}" src="{{ $block['logo'] }}" width="{{ $logoWidth }}"{!! $heightAttribute !!} style="display: block; margin: {{ $margin }}; {{ $sizeStyle }}" border="0">
                    @if(filled($block['link_url'] ?? null))</a>@endif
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
