<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Resources\EmailTemplateThemeResource\Actions;

use Filament\Actions\Action;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Visualbuilder\EmailTemplates\Models\EmailTemplate;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateThemeResource;

/**
 * Opens the theme preview in a slide-over, on the edit and create pages. The preview shows the
 * form as it stands, saved or not. The action writes nothing.
 */
class PreviewThemeAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'preview';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('vb-email-templates::email-templates.theme-form-fields-labels.preview'))
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->slideOver()
            ->modalWidth(Width::ScreenTwoExtraLarge)
            ->modalHeading(__('vb-email-templates::email-templates.theme-form-fields-labels.template-preview'))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('Close'))
            ->modalContent(fn (): View => view('vb-email-templates::email.theme_modal_preview', [
                'data' => EmailTemplate::exists() ? EmailTemplateThemeResource::getPreviewData() : null,
            ]));
    }
}
