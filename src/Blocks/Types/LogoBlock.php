<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks\Types;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;
use Visualbuilder\EmailTemplates\Blocks\BlockRenderContext;

/**
 * A logo, for a theme header or footer. Without an uploaded image it shows the email's own logo
 * (BlockRenderContext::$frame). The block sets the position, the display width and an optional
 * link.
 */
final class LogoBlock extends AbstractEmailBlock
{
    public const ALIGNMENTS = ['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'];

    public function name(): string
    {
        return 'logo';
    }

    public function label(): string
    {
        return 'Logo';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedPhoto;
    }

    /** Narrowest and widest display width offered, in pixels. The widest is the content width. */
    public const MIN_WIDTH = 40;

    public function schema(): array
    {
        return [
            // Stored at twice the display width: sharp on high-density screens, and no larger
            // than it needs to be. A smaller upload is kept as it is.
            self::imageUpload('image')
                ->label('Logo image')
                ->automaticallyResizeImagesMode('contain')
                ->automaticallyUpscaleImagesWhenResizing(false)
                ->automaticallyResizeImagesToWidth(fn (Get $get): string => (string) (2 * (self::width($get('width')) ?? self::standardWidth()))),
            TextInput::make('width')
                ->label('Width (pixels)')
                ->integer()
                ->minValue(self::MIN_WIDTH)
                ->maxValue(self::maxWidth())
                ->placeholder((string) self::standardWidth())
                // The upload is resized in the browser to twice this width, so the uploader must see a change.
                ->live(onBlur: true),
            Select::make('align')
                ->label('Position')
                ->options(self::ALIGNMENTS)
                ->default('center')
                ->required(),
            TextInput::make('alt')
                ->label('Image description (alt text)')
                ->maxLength(150)
                ->placeholder((string) config('app.name')),
            TextInput::make('link_url')
                ->label('Link')
                ->maxLength(2048)
                ->regex(self::URL_PATTERN),
        ];
    }

    public function summary(array $data): ?string
    {
        $position = self::ALIGNMENTS[$data['align'] ?? ''] ?? null;
        $width = self::width($data['width'] ?? null);

        return $width === null ? $position : trim("{$position}, {$width}px", ', ');
    }

    public function nestable(): bool
    {
        return false;
    }

    public function bandable(): bool
    {
        return false;
    }

    /**
     * The stored alignment when it is one of ALIGNMENTS, 'center' otherwise. The value is written
     * into an HTML attribute, so nothing else may pass.
     */
    public static function alignment(mixed $value): string
    {
        return is_string($value) && isset(self::ALIGNMENTS[$value]) ? $value : 'center';
    }

    /** The widest a logo can be drawn: the width of the content column. */
    public static function maxWidth(): int
    {
        return (int) config('filament-email-templates.content_width');
    }

    /** The width used when the block sets none: the configured logo width. */
    public static function standardWidth(): int
    {
        return min(self::maxWidth(), max(self::MIN_WIDTH, (int) config('filament-email-templates.logo_width')));
    }

    /**
     * The stored width as a whole number of pixels within the allowed range, or null when the
     * block sets none. The value is written into an HTML attribute, so nothing else may pass.
     */
    public static function width(mixed $value): ?int
    {
        if (! is_numeric($value) || (int) $value <= 0) {
            return null;
        }

        return min(self::maxWidth(), max(self::MIN_WIDTH, (int) $value));
    }

    protected function tokenFields(): array
    {
        return ['link_url'];
    }

    protected function prepare(array $data, BlockRenderContext $context): array
    {
        $data = parent::prepare($data, $context);
        $data['align'] = self::alignment($data['align'] ?? null);
        $data['width'] = self::width($data['width'] ?? null);
        $data['alt'] = filled($data['alt'] ?? null) ? (string) $data['alt'] : (string) config('app.name');
        $data['link_url'] = is_string($data['link_url'] ?? null) && preg_match(self::URL_PATTERN, $data['link_url']) === 1 && ! str_starts_with($data['link_url'], '##')
            ? $data['link_url']
            : null;

        $uploaded = static::imageUrl($data['image'] ?? null);
        $data['uploaded'] = $uploaded !== null;

        if ($uploaded !== null) {
            $data['logo'] = $uploaded;
        } elseif (filled($context->frame['logo'] ?? null)) {
            $data['logo'] = $context->frame['logo'];
        } else {
            // A Builder block preview has no frame, so it shows the configured logo.
            $logo = (string) config('filament-email-templates.logo');
            $data['logo'] = Str::isUrl($logo) ? $logo : asset($logo);
        }

        return $data;
    }
}
