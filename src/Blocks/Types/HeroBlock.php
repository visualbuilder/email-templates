<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks\Types;

use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;
use Visualbuilder\EmailTemplates\Blocks\Contracts\PlacesOfferedImages;
use Visualbuilder\EmailTemplates\Blocks\Contracts\ProvidesDataRules;

final class HeroBlock extends AbstractEmailBlock implements PlacesOfferedImages, ProvidesDataRules
{
    /** Where the button sits under the text. A hero saved before the setting existed has none and stays left. */
    public const BUTTON_ALIGNMENTS = ['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'];

    public function name(): string
    {
        return 'hero';
    }

    public function label(): string
    {
        return 'Hero';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedPhoto;
    }

    public function schema(): array
    {
        return [
            self::imageUpload('image')
                ->label('Image'),
            Checkbox::make('image_decorative')
                ->label('Decorative image, no description needed')
                ->live(),
            TextInput::make('image_alt')
                ->label('Image description (alt text)')
                ->maxLength(150)
                ->hidden(fn (Get $get): bool => (bool) $get('image_decorative'))
                ->required(fn (Get $get): bool => filled($get('image')) && ! $get('image_decorative')),
            TextInput::make('heading')
                ->label('Heading')
                ->required()
                ->maxLength(120),
            Textarea::make('text')
                ->label('Text')
                ->maxLength(500)
                ->rows(3),
            TextInput::make('button_label')
                ->label('Button label')
                ->maxLength(40)
                ->requiredWith('button_url'),
            TextInput::make('button_url')
                ->label('Button link')
                ->maxLength(2048)
                ->requiredWith('button_label')
                ->regex(self::URL_PATTERN),
            Select::make('button_align')
                ->label('Button alignment')
                ->options(self::BUTTON_ALIGNMENTS)
                ->default('left')
                ->selectablePlaceholder(false),
            ...self::buttonColourFields(),
        ];
    }

    public function dataRules(): array
    {
        return [
            'heading' => ['required', 'string', 'max:120', self::PLAIN_TEXT_RULE],
            'text' => ['nullable', 'string', 'max:500', self::PLAIN_TEXT_RULE],
            'button_label' => ['nullable', 'string', 'max:40', 'required_with:button_url', self::PLAIN_TEXT_RULE],
            'button_url' => ['nullable', 'string', 'max:2048', 'required_with:button_label', 'regex:'.self::URL_PATTERN],
            'button_align' => ['nullable', 'in:'.implode(',', array_keys(self::BUTTON_ALIGNMENTS))],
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
        return ['heading', 'text', 'button_label', 'button_url'];
    }

    protected function imageFields(): array
    {
        return ['image'];
    }
}
