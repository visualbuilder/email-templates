<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks\Types;

use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;
use Visualbuilder\EmailTemplates\Blocks\BlockRenderContext;

/**
 * The template's logo, for a theme header or footer. The logo itself comes from the email
 * (BlockRenderContext::$frame); the block only sets its position.
 */
final class LogoBlock extends AbstractEmailBlock
{
    public const ALIGNMENTS = ['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'];

    public function name(): string
    {
        return 'logo';
    }

    public function label(): string
    {
        return 'Logo';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedPhoto;
    }

    public function schema(): array
    {
        return [
            Select::make('align')
                ->label('Position')
                ->options(self::ALIGNMENTS)
                ->default('center')
                ->required(),
        ];
    }

    public function summary(array $data): ?string
    {
        return self::ALIGNMENTS[$data['align'] ?? ''] ?? null;
    }

    public function nestable(): bool
    {
        return false;
    }

    /**
     * The stored alignment when it is one of ALIGNMENTS, 'center' otherwise. The value is written
     * into an HTML attribute, so nothing else may pass.
     */
    public static function alignment(mixed $value): string
    {
        return is_string($value) && isset(self::ALIGNMENTS[$value]) ? $value : 'center';
    }

    protected function prepare(array $data, BlockRenderContext $context): array
    {
        $data = parent::prepare($data, $context);
        $data['align'] = self::alignment($data['align'] ?? null);

        // A Builder block preview has no frame, so it shows the configured logo.
        if (filled($context->frame['logo'] ?? null)) {
            $data['logo'] = $context->frame['logo'];
        } else {
            $logo = (string) config('filament-email-templates.logo');
            $data['logo'] = Str::isUrl($logo) ? $logo : asset($logo);
        }

        return $data;
    }
}
