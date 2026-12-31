<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks\Types;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;
use Visualbuilder\EmailTemplates\Blocks\BlockRenderContext;
use Visualbuilder\EmailTemplates\Blocks\Contracts\PlacesOfferedImages;
use Visualbuilder\EmailTemplates\Blocks\Contracts\ProvidesDataRules;

/**
 * A panel of the callout colour with an optional small picture beside a heading, text and a
 * button: event details, a product update, a "need help" note.
 */
final class CardBlock extends AbstractEmailBlock implements PlacesOfferedImages, ProvidesDataRules
{
    public function name(): string
    {
        return 'card';
    }

    public function label(): string
    {
        return 'Card';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedRectangleGroup;
    }

    public function schema(): array
    {
        return [
            self::imageUpload('image')
                ->label('Small picture or icon'),
            TextInput::make('image_alt')
                ->label('Image description (alt text)')
                ->maxLength(150),
            TextInput::make('heading')
                ->label('Heading')
                ->required()
                ->maxLength(120),
            Textarea::make('text')
                ->label('Text')
                ->maxLength(600)
                ->rows(4),
            TextInput::make('button_label')
                ->label('Button label')
                ->maxLength(40)
                ->requiredWith('button_url'),
            TextInput::make('button_url')
                ->label('Button link')
                ->maxLength(2048)
                ->requiredWith('button_label')
                ->regex(self::URL_PATTERN),
            ...self::buttonColourFields(),
        ];
    }

    public function dataRules(): array
    {
        return [
            'heading' => ['required', 'string', 'max:120', self::PLAIN_TEXT_RULE],
            'text' => ['nullable', 'string', 'max:600', self::PLAIN_TEXT_RULE],
            'button_label' => ['nullable', 'string', 'max:40', 'required_with:button_url', self::PLAIN_TEXT_RULE],
            'button_url' => ['nullable', 'string', 'max:2048', 'required_with:button_label', 'regex:'.self::URL_PATTERN],
            ...self::buttonColourRules(),
        ];
    }

    public function repeaterFields(): array
    {
        return [];
    }

    public function hostLockedFields(): array
    {
        return ['image', 'image_alt'];
    }

    public function offeredImageFields(): array
    {
        return ['image' => 'image_alt'];
    }

    public function requiresImage(): bool
    {
        return false;
    }

    public function summary(array $data): ?string
    {
        return filled($data['heading'] ?? null) ? (string) $data['heading'] : null;
    }

    protected function tokenFields(): array
    {
        return ['heading', 'text', 'button_label'];
    }

    protected function imageFields(): array
    {
        return ['image'];
    }

    protected function prepare(array $data, BlockRenderContext $context): array
    {
        $buttonUrl = static::webLink($data['button_url'] ?? null, $context);
        $data = parent::prepare($data, $context);
        $data['button_url'] = $buttonUrl;

        return $data;
    }
}
