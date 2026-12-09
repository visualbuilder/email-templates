<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks\Types;

use Filament\Support\Icons\Heroicon;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;
use Visualbuilder\EmailTemplates\Blocks\Contracts\ProvidesDataRules;

final class RichTextBlock extends AbstractEmailBlock implements ProvidesDataRules
{
    public function name(): string
    {
        return 'rich_text';
    }

    public function label(): string
    {
        return 'Text';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedDocumentText;
    }

    public function schema(): array
    {
        return [
            self::richEditor('content')
                ->label('Text')
                ->required(),
        ];
    }

    public function dataRules(): array
    {
        return [
            'content' => ['required', 'string', ...self::RICH_TEXT_RULES],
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
        return self::textSummary($data['content'] ?? null);
    }

    protected function tokenFields(): array
    {
        return ['content'];
    }
}
