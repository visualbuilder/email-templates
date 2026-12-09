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

/**
 * Two or three equal columns side by side, each with an optional picture, a short label, a
 * heading, text and a link. The columns stack on a narrow screen.
 */
final class ColumnsBlock extends AbstractEmailBlock
{
    public const MAX_COLUMNS = 3;

    /** How the short label above each heading is drawn. */
    public const LABEL_STYLES = ['small' => 'Small capitals', 'large' => 'Large, for step numbers'];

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
        ];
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
