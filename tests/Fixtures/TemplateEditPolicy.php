<?php

namespace Visualbuilder\EmailTemplates\Tests\Fixtures;

use Visualbuilder\EmailTemplates\Models\EmailTemplate;

/** A host policy that lets a user list every template and edit only the one named "Editable". */
class TemplateEditPolicy
{
    public function viewAny($user): bool
    {
        return true;
    }

    public function update($user, EmailTemplate $template): bool
    {
        return $template->name === 'Editable';
    }
}
