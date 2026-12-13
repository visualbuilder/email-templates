<!-- BLOCK: COLUMNS -->
@php
    use Visualbuilder\EmailTemplates\Layout\ThemeDesign;

    $items = $block['items'] ?? [];
    $count = max(1, count($items));
    // 20px block padding each side and 10px each side of every column: 30px edges, 20px gutters.
    $column = intdiv((int) config('filament-email-templates.content_width') - 40 - 20 * $count, $count);
    $cellBg = $theme['content_bg_color'] ?? '#ffffff';
    $textColor = $theme['body_color'] ?? '#333333';
    $accent = $theme['anchor_color'] ?? $textColor;
    $radius = ThemeDesign::radius($theme);
    $largeLabel = ($block['kicker_style'] ?? 'small') === 'large';
    // A set shape crops every image to one height. Word-engine Outlook cannot crop, so it gets the image as uploaded.
    $imageHeight = isset($block['image_ratio']) ? (int) round($column * $block['image_ratio']) : null;
@endphp
@include('vb-email-templates::email.parts._block_open', ['theme' => $theme, 'padding' => '20px 20px 10px 20px', 'align' => 'center'])
<div style="font-size: 0; text-align: center;">
<!--[if mso]><table role="presentation" border="0" cellspacing="0" cellpadding="0" width="100%"><tr><![endif]-->
@foreach($items as $item)
<!--[if mso]><td width="{{ $column + 20 }}" valign="top"><![endif]-->
<div class="vb-column" style="display: inline-block; width: 100%; max-width: {{ $column + 20 }}px; vertical-align: top;">
    <table role="presentation" border="0" cellspacing="0" cellpadding="0" width="100%">
        <tr>
            <td bgcolor="{{ $cellBg }}" valign="top" style="padding: 0 10px 20px 10px; background-color: {{ $cellBg }}; color: {{ $textColor }}; font-family: {{ ThemeDesign::font($theme) }}; font-size: 16px; font-weight: 400; mso-line-height-rule: exactly; line-height: 24px; text-align: left; word-wrap: break-word; word-break: break-word; overflow-wrap: anywhere;">
                @if(filled($item['image']) && $imageHeight !== null)
                    <!--[if mso]><img src="{{ $item['image'] }}" alt="{{ $item['image_alt'] }}" width="{{ $column }}" style="display: block; border: 0; margin: 0 0 14px 0;"><![endif]-->
                    <!--[if !mso]><!--><img src="{{ $item['image'] }}" alt="{{ $item['image_alt'] }}" width="{{ $column }}" style="display: block; width: 100%; max-width: {{ $column }}px; height: {{ $imageHeight }}px; object-fit: cover; border: 0; margin: 0 0 14px 0;@if($radius > 0) border-radius: {{ $radius }}px;@endif"><!--<![endif]-->
                @elseif(filled($item['image']))
                    <img src="{{ $item['image'] }}" alt="{{ $item['image_alt'] }}" width="{{ $column }}" style="display: block; width: 100%; max-width: {{ $column }}px; height: auto; border: 0; margin: 0 0 14px 0;@if($radius > 0) border-radius: {{ $radius }}px;@endif">
                @endif
                @if(filled($item['kicker']))
                    @if($largeLabel)
                        <p style="margin: 0 0 6px 0; font-size: 40px; mso-line-height-rule: exactly; line-height: 44px; {{ ThemeDesign::headingCss($theme) }} color: {{ $accent }};">{{ $item['kicker'] }}</p>
                    @else
                        <p style="margin: 0 0 6px 0; font-size: 13px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; mso-line-height-rule: exactly; line-height: 18px; color: {{ $accent }};">{{ $item['kicker'] }}</p>
                    @endif
                @endif
                <h3 style="margin: 0 0 6px 0; font-size: 20px; mso-line-height-rule: exactly; line-height: 26px; {{ ThemeDesign::headingCss($theme) }}">{{ $item['heading'] }}</h3>
                @if(filled($item['text']))
                    <p style="margin: 0 0 8px 0;">{!! nl2br(e($item['text'])) !!}</p>
                @endif
                @if(filled($item['link_label']) && filled($item['link_url']))
                    <p style="margin: 0;"><a href="{{ $item['link_url'] }}" target="_blank" style="font-weight: 700; color: {{ $accent }};">{{ $item['link_label'] }}</a></p>
                @endif
            </td>
        </tr>
    </table>
</div>
<!--[if mso]></td><![endif]-->
@endforeach
<!--[if mso]></tr></table><![endif]-->
</div>
@include('vb-email-templates::email.parts._block_close')
