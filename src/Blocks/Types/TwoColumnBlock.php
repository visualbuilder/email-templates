<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks\Types;

use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;

final class TwoColumnBlock extends AbstractEmailBlock
{
    public function name(): string
    {
        return 'two_column';
    }

    public function label(): string
    {
        return 'Two columns';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedViewColumns;
    }

    public function schema(): array
    {
        return [
            self::imageUpload('left_image')
                ->label('Left image'),
            Checkbox::make('left_image_decorative')
                ->label('Left image is decorative, no description needed')
                ->live(),
            TextInput::make('left_image_alt')
                ->label('Left image description (alt text)')
                ->maxLength(150)
                ->hidden(fn (Get $get): bool => (bool) $get('left_image_decorative'))
                ->required(fn (Get $get): bool => filled($get('left_image')) && ! $get('left_image_decorative')),
            self::richEditor('left_content')
                ->label('Left text')
                ->required(),
            self::imageUpload('right_image')
                ->label('Right image'),
            Checkbox::make('right_image_decorative')
                ->label('Right image is decorative, no description needed')
                ->live(),
            TextInput::make('right_image_alt')
                ->label('Right image description (alt text)')
                ->maxLength(150)
                ->hidden(fn (Get $get): bool => (bool) $get('right_image_decorative'))
                ->required(fn (Get $get): bool => filled($get('right_image')) && ! $get('right_image_decorative')),
            self::richEditor('right_content')
                ->label('Right text')
                ->required(),
        ];
    }

    public function summary(array $data): ?string
    {
        return self::textSummary($data['left_content'] ?? null);
    }

    protected function tokenFields(): array
    {
        return ['left_content', 'right_content'];
    }

    protected function imageFields(): array
    {
        return ['left_image', 'right_image'];
    }
}
