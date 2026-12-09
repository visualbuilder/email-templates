<!-- BLOCK: IMAGE -->
@php
    $contentWidth = (int) config('filament-email-templates.content_width');
    $imageWidth = $contentWidth - 60;
    $placement = $block['placement'] ?? 'content';
@endphp
@if(filled($block['image'] ?? null))
@if($placement === 'content')
@include('vb-email-templates::email.parts._block_open', ['theme' => $theme, 'align' => 'center'])
@if(filled($block['link_url'] ?? null))<a href="{{ $block['link_url'] }}" target="_blank" style="display: block;">@endif
<img src="{{ $block['image'] }}" alt="{{ $block['alt'] ?? '' }}" width="{{ $imageWidth }}" style="display: block; width: 100%; max-width: {{ $imageWidth }}px; height: auto; border: 0; margin: 0 auto;@if(\Visualbuilder\EmailTemplates\Layout\ThemeDesign::radius($theme) > 0) border-radius: {{ \Visualbuilder\EmailTemplates\Layout\ThemeDesign::radius($theme) }}px;@endif">
@if(filled($block['link_url'] ?? null))</a>@endif
@include('vb-email-templates::email.parts._block_close')
@else
@php
    // A banner sits edge to edge of the content column on the header colour. Overlapping, the
    // band turns to the body colour part-way down the image. Outlook has no gradients and shows
    // the header colour for the whole band.
    // Full width: the image spans the window and scales with it. Outlook ignores percentage
    // widths and draws it at the width attribute, the content width.
    $maxWidth = $placement === 'full' ? '' : 'max-width: '.$contentWidth.'px;';
    $headerBg = $theme['header_bg_color'] ?? '#ffffff';
    $bodyBg = $theme['body_bg_color'] ?? '#ffffff';
    $ends = $block['band_ends_at'] ?? '50';
    $gradient = $placement === 'overlap'
        ? " background-image: linear-gradient(to bottom, {$headerBg} 0%, {$headerBg} {$ends}%, {$bodyBg} {$ends}%, {$bodyBg} 100%);"
        : '';
@endphp
<tr>
    <td bgcolor="{{ $headerBg }}" align="center" style="background-color: {{ $headerBg }};{{ $gradient }}">
        <!--[if (gte mso 9)|(IE)]>
        <table role="presentation" align="center" border="0" cellspacing="0" cellpadding="0" width="{{ $contentWidth }}">
            <tr>
                <td align="center" valign="top" width="{{ $contentWidth }}">
        <![endif]-->
        <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="{{ $maxWidth }}">
            <tr>
                <td align="center" valign="bottom" style="font-size: 0; line-height: 0;">
                    @if(filled($block['link_url'] ?? null))<a href="{{ $block['link_url'] }}" target="_blank" style="display: block;">@endif
                    <img src="{{ $block['image'] }}" alt="{{ $block['alt'] ?? '' }}" width="{{ $contentWidth }}" style="display: block; width: 100%; {{ $maxWidth }} height: auto;" border="0">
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
@endif
@endif
