<?php

namespace Visualbuilder\EmailTemplates\Tests\Fixtures;

use Visualbuilder\EmailTemplates\Models\EmailTemplateTheme;

/** A host policy that lets a user list every theme and edit only the one named "Editable". */
class ThemeEditPolicy
{
    public function viewAny($user): bool
    {
        return true;
    }

    public function update($user, EmailTemplateTheme $theme): bool
    {
        return $theme->name === 'Editable';
    }
}
