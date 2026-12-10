<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Operations;

/**
 * What TemplateFormOperations::apply() returns: the new form state, the values it replaced
 * (so a host can undo) and one plain-words line per operation.
 */
final readonly class TemplateOperationResult
{
    /**
     * @param  array<string, mixed>  $state  The full new form state.
     * @param  array<string, mixed>  $previous  The input values of TemplateFormOperations::STATE_KEYS.
     * @param  list<string>  $descriptions  One per operation, in order.
     */
    public function __construct(
        public array $state,
        public array $previous,
        public array $descriptions,
    ) {}
}
