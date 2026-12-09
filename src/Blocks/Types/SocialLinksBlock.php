<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks\Types;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;
use Visualbuilder\EmailTemplates\Blocks\BlockRenderContext;

/**
 * A row of text links, for a theme header or footer. Each link is a label and an http(s) address.
 */
final class SocialLinksBlock extends AbstractEmailBlock
{
    public function name(): string
    {
        return 'social_links';
    }

    public function label(): string
    {
        return 'Social links';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedShare;
    }

    public function schema(): array
    {
        return [
            Repeater::make('links')
                ->label('Links')
                ->schema([
                    TextInput::make('label')
                        ->label('Label')
                        ->required()
                        ->maxLength(50),
                    TextInput::make('url')
                        ->label('Address')
                        ->required()
                        ->url()
                        ->rule('url:http,https')
                        ->maxLength(255),
                ])
                ->minItems(1)
                ->defaultItems(1)
                ->reorderableWithButtons()
                ->columns(2),
            Select::make('align')
                ->label('Position')
                ->options(LogoBlock::ALIGNMENTS)
                ->default('center')
                ->required(),
        ];
    }

    public function summary(array $data): ?string
    {
        $labels = collect(is_array($data['links'] ?? null) ? $data['links'] : [])
            ->map(fn (mixed $link): mixed => is_array($link) ? ($link['label'] ?? null) : null)
            ->filter(fn (mixed $label): bool => is_string($label) && $label !== '');

        return $labels->isEmpty() ? null : $labels->implode(', ');
    }

    public function nestable(): bool
    {
        return false;
    }

    public function bandable(): bool
    {
        return false;
    }

    protected function prepare(array $data, BlockRenderContext $context): array
    {
        $data = parent::prepare($data, $context);
        $data['align'] = LogoBlock::alignment($data['align'] ?? null);

        // The form validates the address, but stored data is not trusted: only http(s) links are output.
        $data['links'] = collect(is_array($data['links'] ?? null) ? $data['links'] : [])
            ->filter(fn (mixed $link): bool => is_array($link)
                && is_string($link['label'] ?? null) && $link['label'] !== ''
                && is_string($link['url'] ?? null) && preg_match('/^https?:\/\//i', $link['url']) === 1)
            ->values()
            ->all();

        return $data;
    }
}
