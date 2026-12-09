<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks\Types;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;
use Visualbuilder\EmailTemplates\Blocks\Contracts\ProvidesDataRules;

/**
 * A quotation on a panel of the callout colour, with who said it underneath.
 */
final class PullQuoteBlock extends AbstractEmailBlock implements ProvidesDataRules
{
    public function name(): string
    {
        return 'pull_quote';
    }

    public function label(): string
    {
        return 'Quote';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedChatBubbleBottomCenterText;
    }

    public function schema(): array
    {
        return [
            Textarea::make('quote')
                ->label('Quote')
                ->required()
                ->maxLength(600)
                ->rows(4),
            TextInput::make('name')
                ->label('Who said it')
                ->maxLength(100),
            TextInput::make('role')
                ->label('Their role or organisation')
                ->maxLength(150),
        ];
    }

    public function dataRules(): array
    {
        return [
            'quote' => ['required', 'string', 'max:600', self::PLAIN_TEXT_RULE],
            'name' => ['nullable', 'string', 'max:100', self::PLAIN_TEXT_RULE],
            'role' => ['nullable', 'string', 'max:150', self::PLAIN_TEXT_RULE],
        ];
    }

    public function repeaterFields(): array
    {
        return [];
    }

    public function hostLockedFields(): array
    {
        return [];
    }

    public function summary(array $data): ?string
    {
        return self::textSummary($data['quote'] ?? null);
    }

    protected function tokenFields(): array
    {
        return ['quote', 'name', 'role'];
    }
}
