<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks\Types;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;
use Visualbuilder\EmailTemplates\Blocks\BlockRenderContext;
use Visualbuilder\EmailTemplates\Blocks\Contracts\PlacesOfferedImages;
use Visualbuilder\EmailTemplates\Blocks\Contracts\ProvidesDataRules;

/**
 * Two or three equal columns side by side, each with an optional picture, a short label, a
 * heading, text and a link. The columns stack on a narrow screen.
 */
final class ColumnsBlock extends AbstractEmailBlock implements PlacesOfferedImages, ProvidesDataRules
{
    public const MAX_COLUMNS = 3;

    /** How the short label above each heading is drawn. */
    public const LABEL_STYLES = ['small' => 'Small capitals', 'large' => 'Large, for step numbers'];

    /**
     * The shape every column's image is drawn in, so pictures of different proportions line
     * up: height as a fraction of the column width, cropped around the centre. Classic Outlook
     * on Windows cannot crop, and shows each image as uploaded.
     */
    public const IMAGE_SHAPES = ['natural' => 'As uploaded', 'landscape' => 'Same height, landscape', 'square' => 'Same height, square'];

    /** @var array<string, float> */
    private const IMAGE_SHAPE_RATIOS = ['landscape' => 2 / 3, 'square' => 1.0];

    public function name(): string
    {
        return 'columns';
    }

    public function label(): string
    {
        return 'Columns';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedViewColumns;
    }

    public function schema(): array
    {
        return [
            Repeater::make('items')
                ->label('Columns')
                ->schema([
                    self::imageUpload('image')
                        ->label('Image'),
                    TextInput::make('image_alt')
                        ->label('Image description (alt text)')
                        ->maxLength(150)
                        ->requiredWith('image'),
                    TextInput::make('kicker')
                        ->label('Label')
                        ->maxLength(40),
                    TextInput::make('heading')
                        ->label('Heading')
                        ->required()
                        ->maxLength(120),
                    Textarea::make('text')
                        ->label('Text')
                        ->maxLength(400)
                        ->rows(3),
                    TextInput::make('link_label')
                        ->label('Link label')
                        ->maxLength(40)
                        ->requiredWith('link_url'),
                    TextInput::make('link_url')
                        ->label('Link')
                        ->maxLength(2048)
                        ->requiredWith('link_label')
                        ->regex(self::URL_PATTERN),
                ])
                ->minItems(2)
                ->maxItems(self::MAX_COLUMNS)
                ->defaultItems(2)
                ->reorderableWithButtons(),
            Select::make('kicker_style')
                ->label('Label style')
                ->options(self::LABEL_STYLES)
                ->default('small')
                ->selectablePlaceholder(false),
            Select::make('image_shape')
                ->label('Image shape')
                ->options(self::IMAGE_SHAPES)
                ->default('natural')
                ->selectablePlaceholder(false),
        ];
    }

    public function dataRules(): array
    {
        return [
            'items' => ['required', 'array', 'min:2', 'max:'.self::MAX_COLUMNS],
            'items.*.kicker' => ['nullable', 'string', 'max:40', self::PLAIN_TEXT_RULE],
            'items.*.heading' => ['required', 'string', 'max:120', self::PLAIN_TEXT_RULE],
            'items.*.text' => ['nullable', 'string', 'max:400', self::PLAIN_TEXT_RULE],
            'items.*.link_label' => ['nullable', 'string', 'max:40', 'required_with:items.*.link_url', self::PLAIN_TEXT_RULE],
            'items.*.link_url' => ['nullable', 'string', 'max:2048', 'required_with:items.*.link_label', 'regex:'.self::URL_PATTERN],
            'kicker_style' => ['nullable', 'in:'.implode(',', array_keys(self::LABEL_STYLES))],
            'image_shape' => ['nullable', 'in:'.implode(',', array_keys(self::IMAGE_SHAPES))],
        ];
    }

    public function repeaterFields(): array
    {
        return ['items'];
    }

    public function hostLockedFields(): array
    {
        return ['items.*.image', 'items.*.image_alt'];
    }

    public function offeredImageFields(): array
    {
        return ['items.*.image' => 'items.*.image_alt'];
    }

    public function requiresImage(): bool
    {
        return false;
    }

    public function summary(array $data): ?string
    {
        $headings = collect(self::items($data['items'] ?? null, self::MAX_COLUMNS))
            ->map(fn (array $item): mixed => $item['heading'] ?? null)
            ->filter(fn (mixed $heading): bool => is_string($heading) && $heading !== '');

        return $headings->isEmpty() ? null : $headings->implode(', ');
    }

    protected function prepare(array $data, BlockRenderContext $context): array
    {
        $data = parent::prepare($data, $context);
        $data['kicker_style'] = isset(self::LABEL_STYLES[$data['kicker_style'] ?? '']) ? $data['kicker_style'] : 'small';
        $data['image_ratio'] = self::IMAGE_SHAPE_RATIOS[$data['image_shape'] ?? ''] ?? null;
        $data['items'] = array_map(fn (array $item): array => [
            'image' => static::imageUrl($item['image'] ?? null),
            'image_alt' => (string) ($item['image_alt'] ?? ''),
            'kicker' => (string) static::withTokens($item['kicker'] ?? '', $context),
            'heading' => (string) static::withTokens($item['heading'] ?? '', $context),
            'text' => (string) static::withTokens($item['text'] ?? '', $context),
            'link_label' => (string) static::withTokens($item['link_label'] ?? '', $context),
            'link_url' => static::webLink($item['link_url'] ?? null, $context),
        ], self::items($data['items'] ?? null, self::MAX_COLUMNS));

        return $data;
    }
}
