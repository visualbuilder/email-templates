<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks\Types;

use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;
use Visualbuilder\EmailTemplates\Blocks\BlockRenderContext;

/**
 * The title of the email template, for a theme header or footer. It has no fields: the title
 * comes from the email (BlockRenderContext::$frame).
 */
final class HeroTitleBlock extends AbstractEmailBlock
{
    public function name(): string
    {
        return 'hero_title';
    }

    public function label(): string
    {
        return 'Email title';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedH1;
    }

    public function schema(): array
    {
        return [
            Text::make(__('Shows the title of the email template.')),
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

    protected function prepare(array $data, BlockRenderContext $context): array
    {
        $data = parent::prepare($data, $context);

        if (filled($context->frame['title'] ?? null)) {
            $data['title'] = $context->frame['title'];
        } else {
            // A preview without a title shows a stand-in; a send shows nothing.
            $data['title'] = $context->models === null ? 'Email title' : '';
        }

        return $data;
    }
}
