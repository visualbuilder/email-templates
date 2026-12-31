<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Layout;

/**
 * The type, shape and band settings of a theme, read from the theme array the email views
 * receive (the theme's `colours`). Every value is written into a style attribute, so each reader
 * returns only a value from a fixed list or a number in range, whatever is stored.
 */
final class ThemeDesign
{
    /**
     * Font stacks of faces mail clients have without downloading anything. `default` is the
     * configured `font_family`.
     *
     * @var array<string, array{label: string, stack: string}>
     */
    public const FONTS = [
        'arial' => ['label' => 'Arial', 'stack' => 'Arial, Helvetica, sans-serif'],
        'trebuchet' => ['label' => 'Trebuchet', 'stack' => "'Trebuchet MS', 'Lucida Grande', 'Segoe UI', Arial, sans-serif"],
        'avenir' => ['label' => 'Avenir / Century Gothic', 'stack' => "'Avenir Next', Avenir, 'Century Gothic', 'Trebuchet MS', Arial, sans-serif"],
        'verdana' => ['label' => 'Verdana', 'stack' => "Verdana, Geneva, 'DejaVu Sans', sans-serif"],
        'georgia' => ['label' => 'Georgia (serif)', 'stack' => "Georgia, 'Times New Roman', Times, serif"],
    ];

    /** Backgrounds a block can sit on, each a full-width band of one theme colour. */
    public const BANDS = [
        'page' => 'Page background',
        'header' => 'Header colour',
        'button' => 'Button colour',
        'callout' => 'Callout colour',
        'footer' => 'Footer colour',
    ];

    /** Colours a block's button can take. `theme` keeps the theme's own button colours. */
    public const BUTTON_COLOURS = [
        'theme' => 'Theme default',
        'header' => 'Header colour',
        'callout' => 'Callout colour',
        'footer' => 'Footer colour',
        'custom' => 'Custom',
    ];

    /** A custom button colour: six-digit hex only, with nothing after it (not even a newline). */
    public const BUTTON_HEX_PATTERN = '/^#[0-9A-Fa-f]{6}\z/';

    public const MAX_RADIUS = 32;

    public const MAX_BUTTON_RADIUS = 40;

    /**
     * @return array<string, string>
     */
    public static function fontOptions(): array
    {
        return array_map(fn (array $font): string => $font['label'], self::FONTS);
    }

    /**
     * @param  array<string, mixed>  $theme
     */
    public static function font(array $theme): string
    {
        return self::FONTS[$theme['font_family'] ?? '']['stack'] ?? (string) config('filament-email-templates.font_family');
    }

    /**
     * The heading font: the theme's heading font, else its body font.
     *
     * @param  array<string, mixed>  $theme
     */
    public static function headingFont(array $theme): string
    {
        return self::FONTS[$theme['heading_font_family'] ?? '']['stack'] ?? self::font($theme);
    }

    /**
     * @param  array<string, mixed>  $theme
     */
    public static function headingWeight(array $theme): int
    {
        return (string) ($theme['heading_weight'] ?? '') === '400' ? 400 : 700;
    }

    /**
     * @param  array<string, mixed>  $theme
     */
    public static function headingStyle(array $theme): string
    {
        return ($theme['heading_style'] ?? '') === 'italic' ? 'italic' : 'normal';
    }

    /**
     * The heading colour: the theme's heading colour when it is a hex colour, else the body colour.
     *
     * @param  array<string, mixed>  $theme
     */
    public static function headingColor(array $theme): string
    {
        return self::hex($theme['heading_color'] ?? null) ?? self::hex($theme['body_color'] ?? null) ?? '#333333';
    }

    /**
     * The font, weight, style and colour declarations of a heading, for a style attribute.
     *
     * @param  array<string, mixed>  $theme
     */
    public static function headingCss(array $theme): string
    {
        return 'font-family: '.self::headingFont($theme).'; font-weight: '.self::headingWeight($theme).';'
            .(self::headingStyle($theme) === 'italic' ? ' font-style: italic;' : '')
            .' color: '.self::headingColor($theme).';';
    }

    /**
     * Corner radius of pictures and cards, in pixels.
     *
     * @param  array<string, mixed>  $theme
     */
    public static function radius(array $theme): int
    {
        return self::pixels($theme['radius'] ?? null, 0, self::MAX_RADIUS, 0);
    }

    /**
     * Corner radius of buttons, in pixels. 4 when the theme sets none, as before the setting existed.
     *
     * @param  array<string, mixed>  $theme
     */
    public static function buttonRadius(array $theme): int
    {
        return self::pixels($theme['button_radius'] ?? null, 0, self::MAX_BUTTON_RADIUS, 4);
    }

    /**
     * The theme as a block on the given band sees it: the band colour becomes both the page and
     * the content background, so the block reads as a full-width band; text and links take the
     * band's text colour; a button inverts when it would otherwise disappear into the band.
     * An unknown or empty band returns the theme unchanged.
     *
     * @param  array<string, mixed>  $theme
     * @return array<string, mixed>
     */
    public static function onBand(array $theme, mixed $band): array
    {
        if (! is_string($band) || ! isset(self::BANDS[$band])) {
            return $theme;
        }

        [$background, $text] = match ($band) {
            'page' => [$theme['body_bg_color'] ?? null, $theme['body_color'] ?? null],
            'header' => [$theme['header_bg_color'] ?? null, null],
            'button' => [$theme['button_bg_color'] ?? null, $theme['button_color'] ?? null],
            'callout' => [$theme['callout_bg_color'] ?? null, $theme['callout_color'] ?? null],
            'footer' => [$theme['footer_bg_color'] ?? null, $theme['footer_color'] ?? null],
        };

        $background = self::hex($background);

        if ($background === null) {
            return $theme;
        }

        $text = self::hex($text) ?? self::readableOn($background);
        $onBand = ['body_bg_color' => $background, 'content_bg_color' => $background];

        if ($band !== 'page') {
            $onBand += ['body_color' => $text, 'anchor_color' => $text, 'heading_color' => $text];
        }

        // A button the same colour as its band cannot be seen: swap its colours.
        if (strcasecmp((string) self::hex($theme['button_bg_color'] ?? null), $background) === 0) {
            $onBand += ['button_bg_color' => $text, 'button_color' => $background];
        }

        return [...$theme, ...$onBand];
    }

    /**
     * A whole HTML document holding rows of an email, for a preview frame in the admin: the
     * email's own <head> (fonts, link colour, narrow-screen rules) and the page colour behind the
     * rows, so a part looks as it does in the finished email.
     *
     * @param  array<string, mixed>  $theme
     */
    public static function previewDocument(array $theme, string $rows): string
    {
        $theme += ['anchor_color' => '#333333', 'header_bg_color' => '#ffffff', 'body_bg_color' => '#ffffff'];
        $page = self::hex($theme['body_bg_color']) ?? '#ffffff';

        return view('vb-email-templates::email.parts._head', ['data' => ['theme' => $theme]])->render()
            .'<div style="background-color: '.$page.';">'
            .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">'.$rows.'</table>'
            .'</div></body></html>';
    }

    /** White on a dark colour, near-black on a light one. */
    public static function readableOn(string $hex): string
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) < 6) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        [$red, $green, $blue] = [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];

        return (0.299 * $red + 0.587 * $green + 0.114 * $blue) < 150 ? '#FFFFFF' : '#1A1A1A';
    }

    /**
     * The background and label of a block's chosen button colour.
     *
     * @param  array<string, mixed>  $palette  The theme whose named colours the choice refers to.
     * @return array{background: string, label: string}|null Null keeps the theme's button colours.
     */
    public static function buttonColours(array $palette, mixed $choice, mixed $custom): ?array
    {
        if (! is_string($choice) || ! array_key_exists($choice, self::BUTTON_COLOURS) || $choice === 'theme') {
            return null;
        }

        $background = match ($choice) {
            'custom' => is_string($custom) && preg_match(self::BUTTON_HEX_PATTERN, $custom) === 1 ? $custom : null,
            'header' => self::hex($palette['header_bg_color'] ?? null),
            'callout' => self::hex($palette['callout_bg_color'] ?? null),
            'footer' => self::hex($palette['footer_bg_color'] ?? null),
        };

        if ($background === null) {
            return null;
        }

        return ['background' => $background, 'label' => self::readableLabelOn($background)];
    }

    /**
     * The theme with its button colours replaced by a block's choice.
     *
     * @param  array<string, mixed>  $theme
     * @param  array{background: string, label: string}|null  $colours
     * @return array<string, mixed>
     */
    public static function withButtonColours(array $theme, ?array $colours): array
    {
        if ($colours === null) {
            return $theme;
        }

        return [...$theme, 'button_bg_color' => $colours['background'], 'button_color' => $colours['label']];
    }

    /** White or black, whichever contrasts more with the colour; one of them always reaches WCAG AA (4.5:1). */
    public static function readableLabelOn(string $hex): string
    {
        return self::contrastRatio('#FFFFFF', $hex) >= self::contrastRatio('#000000', $hex) ? '#FFFFFF' : '#000000';
    }

    /** WCAG 2.1 contrast ratio of two colours, from 1 to 21. */
    public static function contrastRatio(string $first, string $second): float
    {
        $one = self::relativeLuminance($first);
        $two = self::relativeLuminance($second);

        return (max($one, $two) + 0.05) / (min($one, $two) + 0.05);
    }

    /** The value when it is a #rgb or #rrggbb colour, else null. */
    public static function hex(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $value) === 1 ? $value : null;
    }

    private static function relativeLuminance(string $hex): float
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) < 6) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        [$red, $green, $blue] = array_map(
            static function (string $pair): float {
                $channel = hexdec($pair) / 255;

                return $channel <= 0.03928 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
            },
            [substr($hex, 0, 2), substr($hex, 2, 2), substr($hex, 4, 2)]
        );

        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }

    private static function pixels(mixed $value, int $min, int $max, int $default): int
    {
        return is_numeric($value) ? min($max, max($min, (int) $value)) : $default;
    }
}
