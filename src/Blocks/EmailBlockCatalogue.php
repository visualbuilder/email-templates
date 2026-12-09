<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks;

use Visualbuilder\EmailTemplates\Blocks\Contracts\EmailBlockDefinition;
use Visualbuilder\EmailTemplates\Blocks\Contracts\ProvidesDataRules;

/**
 * The body block types a host can write through TemplateFormOperations, in a form a host can
 * show to a tool or a person: the type, its label and the rules of each field.
 */
final class EmailBlockCatalogue
{
    public function __construct(private EmailBlockRegistry $registry) {}

    /**
     * Body block types a host may add or replace, with their editable fields.
     *
     * @return list<array{type: string, label: string, fields: array<string, list<string>>, repeaters: list<string>}>
     */
    public function describe(): array
    {
        return collect($this->registry->body())
            ->filter(fn (EmailBlockDefinition $definition): bool => $definition instanceof ProvidesDataRules)
            ->map(fn (EmailBlockDefinition&ProvidesDataRules $definition): array => [
                'type' => $definition->name(),
                'label' => $definition->label(),
                'fields' => $definition->dataRules(),
                'repeaters' => $definition->repeaterFields(),
            ])
            ->values()
            ->all();
    }
}
