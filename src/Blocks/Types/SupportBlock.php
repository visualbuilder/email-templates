<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks\Types;

use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;

/**
 * The support details part, for a theme header or footer. It has no fields: the details come
 * from the email settings.
 */
final class SupportBlock extends AbstractEmailBlock
{
    public function name(): string
    {
        return 'support';
    }

    public function label(): string
    {
        return 'Support details';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedLifebuoy;
    }

    public function schema(): array
    {
        return [
            Text::make(__('Shows the support details from the email settings.')),
        ];
    }

    public function nestable(): bool
    {
        return false;
    }

    public function bandable(): bool
    {
        return false;
    }
}
