<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks\Contracts;

/**
 * A block type whose data a host can write without the form: TemplateFormOperations validates
 * the data with these rules, and EmailBlockCatalogue lists the block for the host to describe.
 * A block without it can be moved and removed by a host, but not added or replaced.
 */
interface ProvidesDataRules
{
    /**
     * Laravel validation rules for the block's data, one key per editable field.
     * Image upload fields and the Background band are left out: a host cannot set them.
     *
     * @return array<string, list<string>>
     */
    public function dataRules(): array;

    /**
     * Data keys holding a Filament Repeater: a host passes a list, the form keeps it keyed by UUID.
     *
     * @return list<string>
     */
    public function repeaterFields(): array;

    /**
     * Data keys a host cannot set: image uploads and their alt text. A repeater item key is
     * written as `items.*.image`. A same-type replace keeps these values from the old block.
     *
     * @return list<string>
     */
    public function hostLockedFields(): array;
}
