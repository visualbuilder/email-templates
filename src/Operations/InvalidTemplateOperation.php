<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Operations;

use InvalidArgumentException;

/**
 * An operation TemplateFormOperations refuses. The message names the operation by its 1-based
 * place in the list, so a host can show it or return it to whatever wrote the operations.
 */
final class InvalidTemplateOperation extends InvalidArgumentException
{
    public static function forOperation(int $number, string $reason): self
    {
        return new self("Operation {$number}: {$reason}");
    }
}
