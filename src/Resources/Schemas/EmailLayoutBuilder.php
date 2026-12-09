<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Resources\Schemas;

use Filament\Forms\Components\Select;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;
use Visualbuilder\EmailTemplates\Layout\ThemeDesign;
use Filament\Forms\Components\Builder;
use Illuminate\Support\Str;
use Visualbuilder\EmailTemplates\Blocks\Contracts\EmailBlockDefinition;
use Visualbuilder\EmailTemplates\Blocks\EmailBlockRegistry;
use Visualbuilder\EmailTemplates\Blocks\Filament\EmailBuilderBlock;

/**
 * The block composer field. make() offers the body block types; frame() offers the theme header
 * and footer block types.
 */
class EmailLayoutBuilder
{
    public static function make(string $name = 'layout', bool $allowSavedBlocks = true): Builder
    {
        $registry = app(EmailBlockRegistry::class);

        return static::builder($name, 'Email body', $allowSavedBlocks ? $registry->body() : $registry->nestable())
            ->minItems(1);
    }

    /**
     * A theme header or footer. It has no minimum: an empty list means the standard part is used.
     */
    public static function frame(string $name, string $label): Builder
    {
        return static::builder($name, $label, app(EmailBlockRegistry::class)->frame());
    }

    /**
     * The block's own fields, followed by the Background select for a block that can sit on a
     * band of a theme colour. Empty is the standard look: the content colour on the page colour.
     *
     * @return array<int, \Filament\Schemas\Components\Component>
     */
    protected static function withBackground(EmailBlockDefinition $definition): array
    {
        $schema = $definition->schema();

        if (! $definition instanceof AbstractEmailBlock || ! $definition->bandable()) {
            return $schema;
        }

        return [
            ...$schema,
            Select::make('band')
                ->label('Background')
                ->options(ThemeDesign::BANDS)
                ->placeholder('Standard'),
        ];
    }

    /**
     * @param  array<string, EmailBlockDefinition>  $definitions
     */
    protected static function builder(string $name, string $label, array $definitions): Builder
    {
        return Builder::make($name)
            ->label($label)
            ->addActionLabel('Add block')
            ->blockNumbers(false)
            ->blockPreviews()
            ->reorderableWithButtons()
            ->collapsible()
            ->blocks(collect($definitions)->map(
                fn (EmailBlockDefinition $definition): EmailBuilderBlock => EmailBuilderBlock::make($definition->name())
                    ->label(fn (?array $state): string => filled($summary = $definition->summary($state ?? []))
                        ? $definition->label().': '.Str::limit($summary, 50)
                        : $definition->label())
                    ->icon($definition->icon())
                    ->preview('vb-email-templates::forms.block-preview')
                    ->schema(static::withBackground($definition)),
            )->values()->all())
            ->columnSpanFull();
    }
}
