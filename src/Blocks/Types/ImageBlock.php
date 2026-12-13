<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks\Types;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;
use Visualbuilder\EmailTemplates\Blocks\BlockRenderContext;
use Visualbuilder\EmailTemplates\Blocks\Contracts\PlacesOfferedImages;
use Visualbuilder\EmailTemplates\Blocks\Contracts\ProvidesDataRules;

/**
 * A picture. In the content area by default; a banner placement draws it edge to edge of the
 * content column on the header colour, for a theme header.
 */
final class ImageBlock extends AbstractEmailBlock implements PlacesOfferedImages, ProvidesDataRules
{
    /** Inside the padded content area, on the content colour. */
    public const PLACEMENT_CONTENT = 'content';

    /** Edge to edge of the content column, on a band of the header colour. */
    public const PLACEMENT_BANNER = 'banner';

    /**
     * Edge to edge, on a band that is the header colour down to `band_ends_at` percent of the
     * image height and the body colour below, so a picture can overlap the edge of the header.
     */
    public const PLACEMENT_OVERLAP = 'overlap';

    /** Edge to edge of the mail window, scaling with it. Outlook desktop shows it at the content width. */
    public const PLACEMENT_FULL = 'full';

    public const PLACEMENTS = [
        self::PLACEMENT_CONTENT => 'In the content area',
        self::PLACEMENT_BANNER => 'Banner on the header colour',
        self::PLACEMENT_OVERLAP => 'Banner overlapping the edge of the header colour',
        self::PLACEMENT_FULL => 'Banner across the full width of the window',
    ];

    public function name(): string
    {
        return 'image';
    }

    public function label(): string
    {
        return 'Image';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedPhoto;
    }

    public function schema(): array
    {
        return [
            self::imageUpload('image')
                ->label('Image')
                ->required(),
            TextInput::make('alt')
                ->label('Image description (alt text)')
                ->required()
                ->maxLength(150),
            TextInput::make('link_url')
                ->label('Link')
                ->maxLength(2048)
                ->regex(self::URL_PATTERN),
            Select::make('placement')
                ->label('Placement')
                ->options(self::PLACEMENTS)
                ->default(self::PLACEMENT_CONTENT)
                ->selectablePlaceholder(false)
                ->live(),
            TextInput::make('band_ends_at')
                ->label('Header colour ends at (% of the image height)')
                ->numeric()
                ->minValue(0)
                ->maxValue(100)
                ->default(50)
                ->visible(fn (Get $get): bool => $get('placement') === self::PLACEMENT_OVERLAP),
        ];
    }

    /**
     * The stored placement when it is one of PLACEMENTS, the content area otherwise.
     */
    public static function placement(mixed $value): string
    {
        return is_string($value) && isset(self::PLACEMENTS[$value]) ? $value : self::PLACEMENT_CONTENT;
    }

    /**
     * Where the header colour stops, as a percentage of the image height between 0 and 100
     * with at most two decimals. It is written into a style attribute, so nothing else may pass.
     */
    public static function bandEndsAt(mixed $value): string
    {
        $percent = is_numeric($value) ? min(100.0, max(0.0, (float) $value)) : 50.0;

        return rtrim(rtrim(number_format($percent, 2, '.', ''), '0'), '.');
    }

    protected function prepare(array $data, BlockRenderContext $context): array
    {
        $data = parent::prepare($data, $context);
        $data['placement'] = self::placement($data['placement'] ?? null);
        $data['band_ends_at'] = self::bandEndsAt($data['band_ends_at'] ?? null);

        return $data;
    }

    public function dataRules(): array
    {
        return [
            'link_url' => ['nullable', 'string', 'max:2048', 'regex:'.self::URL_PATTERN],
            'placement' => ['nullable', 'in:'.implode(',', array_keys(self::PLACEMENTS))],
            'band_ends_at' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function repeaterFields(): array
    {
        return [];
    }

    public function hostLockedFields(): array
    {
        return ['image', 'alt'];
    }

    public function offeredImageFields(): array
    {
        return ['image' => 'alt'];
    }

    public function requiresImage(): bool
    {
        return true;
    }

    public function summary(array $data): ?string
    {
        return filled($data['alt'] ?? null) ? (string) $data['alt'] : null;
    }

    protected function tokenFields(): array
    {
        return ['link_url'];
    }

    protected function imageFields(): array
    {
        return ['image'];
    }
}
