<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks\Types;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;
use Visualbuilder\EmailTemplates\Blocks\BlockRenderContext;

/**
 * A list of dated entries: a date tile beside a title, a line of detail and a link. For
 * upcoming events, deadlines or a timetable.
 */
final class EventListBlock extends AbstractEmailBlock
{
    public const MAX_ITEMS = 8;

    public function name(): string
    {
        return 'event_list';
    }

    public function label(): string
    {
        return 'Dated list';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedCalendarDays;
    }

    public function schema(): array
    {
        return [
            TextInput::make('heading')
                ->label('Heading')
                ->maxLength(120),
            Repeater::make('items')
                ->label('Entries')
                ->schema([
                    TextInput::make('day')
                        ->label('Day')
                        ->required()
                        ->maxLength(4),
                    TextInput::make('month')
                        ->label('Month')
                        ->required()
                        ->maxLength(9),
                    TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->maxLength(120)
                        ->columnSpan(2),
                    TextInput::make('text')
                        ->label('Detail')
                        ->maxLength(200)
                        ->columnSpan(2),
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
                ->minItems(1)
                ->maxItems(self::MAX_ITEMS)
                ->defaultItems(1)
                ->reorderableWithButtons()
                ->columns(2),
        ];
    }

    public function summary(array $data): ?string
    {
        if (filled($data['heading'] ?? null)) {
            return (string) $data['heading'];
        }

        $first = self::items($data['items'] ?? null, 1)[0]['title'] ?? null;

        return is_string($first) && $first !== '' ? $first : null;
    }

    protected function tokenFields(): array
    {
        return ['heading'];
    }

    protected function prepare(array $data, BlockRenderContext $context): array
    {
        $data = parent::prepare($data, $context);
        $data['items'] = array_map(fn (array $item): array => [
            'day' => (string) ($item['day'] ?? ''),
            'month' => (string) ($item['month'] ?? ''),
            'title' => (string) static::withTokens($item['title'] ?? '', $context),
            'text' => (string) static::withTokens($item['text'] ?? '', $context),
            'link_label' => (string) static::withTokens($item['link_label'] ?? '', $context),
            'link_url' => static::webLink($item['link_url'] ?? null, $context),
        ], self::items($data['items'] ?? null, self::MAX_ITEMS));

        return $data;
    }
}
