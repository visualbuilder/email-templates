<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Resources\EmailTemplateThemeResource\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Visualbuilder\EmailTemplates\Models\EmailTemplateTheme;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateThemeResource;

/**
 * Copies a theme (colours, type and shape, header and footer blocks) under a new name and opens
 * the copy. A row action on the themes table and a header action on the edit page. The copy is
 * never the default theme and has no screenshot until one is captured.
 */
class CloneThemeAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'clone';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('Clone'))
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->color('gray')
            ->visible(fn (EmailTemplateTheme $record): bool => ! $record->trashed() && EmailTemplateThemeResource::canCreate())
            ->modalHeading(__('Clone theme'))
            ->modalSubmitActionLabel(__('Clone'))
            ->modalWidth('md')
            ->fillForm(fn (EmailTemplateTheme $record): array => ['name' => self::defaultName($record)])
            ->schema([
                TextInput::make('name')
                    ->label(__('Name of the copy'))
                    ->required()
                    ->maxLength(191),
            ])
            ->action(function (EmailTemplateTheme $record, array $data): void {
                $copy = self::cloneTheme($record, (string) $data['name']);

                Notification::make()
                    ->title(__('Theme cloned'))
                    ->success()
                    ->send();

                $this->redirect(EmailTemplateThemeResource::getUrl('edit', ['record' => $copy]));
            });
    }

    public static function defaultName(EmailTemplateTheme $theme): string
    {
        return Str::limit((string) $theme->name, 184, '').' (copy)';
    }

    public static function cloneTheme(EmailTemplateTheme $theme, string $name): EmailTemplateTheme
    {
        // Raw attributes: the stored JSON (colours, block lists) is copied as it is.
        $copy = (new EmailTemplateTheme)->setRawAttributes($theme->replicate(['is_default', 'deleted_at'])->getAttributes());
        $copy->forceFill(['name' => Str::limit(trim($name), 191, ''), 'is_default' => false])->save();

        return $copy;
    }
}
