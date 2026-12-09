<?php

namespace Visualbuilder\EmailTemplates\Resources\EmailTemplateThemeResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateThemeResource;

class CreateEmailTemplateTheme extends CreateRecord
{
    protected static string $resource = EmailTemplateThemeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EmailTemplateThemeResource\Actions\PreviewThemeAction::make(),
        ];
    }
}
