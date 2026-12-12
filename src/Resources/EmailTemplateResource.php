<?php

namespace Visualbuilder\EmailTemplates\Resources;

use Visualbuilder\EmailTemplates\Models\EmailTemplateTheme;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Illuminate\View\View;
use Visualbuilder\EmailTemplates\Contracts\CreateMailableInterface;
use Visualbuilder\EmailTemplates\Contracts\FormHelperInterface;
use Visualbuilder\EmailTemplates\EmailTemplatesPlugin;
use Visualbuilder\EmailTemplates\Models\EmailTemplate;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateResource\Pages;
use Visualbuilder\EmailTemplates\Resources\Schemas\EmailLayoutBuilder;
use Visualbuilder\FilamentTinyEditor\TinyEditor;

class EmailTemplateResource extends Resource
{
    protected static ?string $model = EmailTemplate::class;

    public static function shouldRegisterNavigation(): bool
    {
        return EmailTemplatesPlugin::get()->shouldRegisterNavigation();
    }

    public static function getNavigationIcon(): ?string
    {
        return config('filament-email-templates.navigation.templates.icon');
    }

    public static function getNavigationGroup(): ?string
    {
        return EmailTemplatesPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return config('filament-email-templates.navigation.templates.sort');
    }

    public static function getModelLabel(): string
    {
        return __(config('filament-email-templates.navigation.templates.label'));
    }

    public static function getPluralModelLabel(): string
    {
        return __(config('filament-email-templates.navigation.templates.label'));
    }

    public static function getCluster(): string
    {
        return config('filament-email-templates.navigation.templates.cluster');
    }

    public static function getSubNavigationPosition(): SubNavigationPosition
    {
        return config('filament-email-templates.navigation.templates.position');
    }

    /**
     * Whether the theme chosen in the form (or the default theme) shows the email's title,
     * subtitle or logo. A field the theme never shows is hidden; its saved value is kept.
     *
     * @param  'title'|'subtitle'|'logo'  $field
     */
    protected static function themeShows(string $field, Get $get): bool
    {
        $themeId = $get(config('filament-email-templates.theme_table_name').'_id');
        $theme = filled($themeId)
            ? EmailTemplateTheme::query()->find($themeId)
            : EmailTemplateTheme::query()->where('is_default', true)->first();

        return $theme?->showsEmailField($field) ?? ($field !== 'subtitle');
    }

    /**
     * What the header or footer shown round the block list is drawn from: the theme, title and
     * subtitle in the form, and the logo the email would send. A pasted logo address is used as
     * typed; an upload not yet saved cannot be shown, so the saved logo stands in until it is.
     *
     * @return array{part: string, themeId: mixed, title: mixed, subtitle: mixed, logo: ?string}
     */
    protected static function framePreviewData(string $part, Get $get, ?Model $record): array
    {
        $pasted = $get('logo_type') === 'paste_url' && is_string($get('logo_url')) && filled($get('logo_url'));

        return [
            'part' => $part,
            'themeId' => $get(config('filament-email-templates.theme_table_name').'_id'),
            'title' => $get('title'),
            'subtitle' => $get('subtitle'),
            'logo' => $pasted ? $get('logo_url') : ($record instanceof EmailTemplate ? $record->logo : null),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
                ->query(EmailTemplate::query())
                ->contentGrid([
                        'md' => 2,
                        'lg' => 3,
                        'xl' => 4,
                ])
                ->columns(
                        [
                                Stack::make([
                                        SpatieMediaLibraryImageColumn::make('screenshot')
                                                ->collection('screenshot')
                                                ->conversion('thumb')
                                                ->circular(false)
                                                ->imageWidth('100%')
                                                // An A4 portrait frame. The screenshot is scaled to fit it whole, from the top, whatever
                                                // shape it was captured at; it is never cropped to a zoomed-in corner.
                                                ->imageHeight('auto')
                                                ->extraImgAttributes(['style' => 'aspect-ratio: 210 / 297; object-fit: contain; object-position: top; border-radius: 8px; margin: 0 auto; margin-bottom: 0.5rem;'])
                                                ->defaultImageUrl(fn () => 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="420" height="594" fill="none"><rect width="420" height="594" rx="8" fill="#1f2937"/><text x="210" y="300" text-anchor="middle" fill="#6b7280" font-size="14">No preview</text></svg>'))
                                                ->label(__('Preview')),
                                        TextColumn::make('name')
                                                ->weight('bold')
                                                ->sortable()
                                                ->searchable()
                                                ->alignment('center'),
                                        TextColumn::make('subject')
                                                ->color('gray')
                                                ->searchable()
                                                ->limit(60)
                                                ->alignment('center'),
                                ]),
                        ]
                )
                ->filters(
                        [
                                Tables\Filters\TrashedFilter::make(),
                        ]
                )
                ->actionsAlignment('end')
                ->actions(
                        [
                                ActionGroup::make([
                                        Action::make('create-mail-class')
                                                ->label(__('Build Class'))
                                                ->visible(fn (EmailTemplate $record) => ! $record->mailable_exists)
                                                ->icon('heroicon-o-document-text')
                                                ->action(function (EmailTemplate $record) {
                                                    $notify = app(CreateMailableInterface::class)->createMailable($record);
                                                    Notification::make()
                                                            ->title($notify->title)
                                                            ->icon($notify->icon)
                                                            ->iconColor($notify->icon_color)
                                                            ->duration(10000)
                                                            ->body("<span style='overflow-wrap: anywhere;'>".$notify->body."</span>")
                                                            ->send();
                                                }),
                                        Action::make('captureScreenshot')
                                                ->label(__('Capture Screenshot'))
                                                ->icon('heroicon-o-camera')
                                                ->color('info')
                                                ->visible(fn () => EmailTemplatesPlugin::get()->hasScreenshotCapture())
                                                // The capture replaces the template's screenshot, so it needs the edit permission.
                                                ->authorize(fn (EmailTemplate $record): bool => static::canEdit($record))
                                                ->action(function (EmailTemplate $record): void {
                                                    $data = $record->getEmailPreviewData();
                                                    $html = view($record->renderViewPath(), ['data' => $data])->render();

                                                    $callback = EmailTemplatesPlugin::get()->getScreenshotCaptureCallback();
                                                    $result = $callback($html);

                                                    if (! $result || ! isset($result['image'])) {
                                                        Notification::make()
                                                                ->title(__('Screenshot capture failed'))
                                                                ->danger()
                                                                ->send();
                                                        return;
                                                    }

                                                    $extension = str_contains($result['contentType'] ?? '', 'jpeg') ? 'jpg' : 'png';
                                                    $tempPath = tempnam(sys_get_temp_dir(), 'email_screenshot_') . '.' . $extension;
                                                    file_put_contents($tempPath, $result['image']);

                                                    $record->addMedia($tempPath)
                                                            ->toMediaCollection('screenshot');

                                                    Notification::make()
                                                            ->title(__('Screenshot captured'))
                                                            ->success()
                                                            ->send();
                                                }),
                                        ViewAction::make('Preview')
                                                ->icon('heroicon-o-magnifying-glass')
                                                ->modalContent(fn (EmailTemplate $record): View => view(
                                                        'vb-email-templates::forms.components.iframe',
                                                        ['record' => $record],
                                                ))
                                                ->modalHeading(fn (EmailTemplate $record): string => 'Preview Email: ' . $record->name)
                                                ->modalSubmitAction(false)
                                                ->modalCancelAction(false)
                                                ->slideOver(),
                                        EditAction::make(),
                                        DeleteAction::make(),
                                        ForceDeleteAction::make()
                                                ->before(function (EmailTemplate $record, EmailTemplateResource $emailTemplateResource) {
                                                    $emailTemplateResource->handleLogoDelete($record->logo);
                                                }),
                                        RestoreAction::make(),
                                ]),
                        ]
                )
                ->bulkActions(
                        [
                                \Filament\Actions\BulkAction::make('captureScreenshots')
                                        ->label(__('Capture Screenshots'))
                                        ->icon('heroicon-o-camera')
                                        ->color('info')
                                        ->visible(fn () => EmailTemplatesPlugin::get()->hasScreenshotCapture())
                                        ->authorizeIndividualRecords(fn (EmailTemplate $record): bool => static::canEdit($record))
                                        ->deselectRecordsAfterCompletion()
                                        ->action(function (\Illuminate\Database\Eloquent\Collection $records): void {
                                            $dispatched = 0;
                                            $unrendered = 0;

                                            foreach ($records as $record) {
                                                try {
                                                    $data = $record->getEmailPreviewData();
                                                    $html = view($record->renderViewPath(), ['data' => $data])->render();

                                                    \Visualbuilder\EmailTemplates\Jobs\CaptureEmailScreenshot::dispatch($record, $html, auth()->user());
                                                    $dispatched++;
                                                } catch (\Throwable $e) {
                                                    $unrendered++;
                                                    Log::warning('Email template screenshot skipped: the template failed to render.', ['email_template_id' => $record->getKey(), 'exception' => $e]);
                                                }
                                            }

                                            $body = __('Screenshots will appear as they complete. A capture that fails is reported in your notifications.');

                                            if ($unrendered > 0) {
                                                $body .= ' '.__(':count could not be rendered.', ['count' => $unrendered]);
                                            }

                                            Notification::make()
                                                    ->title(__(':count screenshot jobs queued', ['count' => $dispatched]))
                                                    ->body($body)
                                                    ->color($unrendered > 0 ? 'warning' : 'success')
                                                    ->icon($unrendered > 0 ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-check-circle')
                                                    ->send();
                                        }),
                                DeleteBulkAction::make(),
                                ForceDeleteBulkAction::make(),
                                RestoreBulkAction::make(),
                        ]
                )
                ->defaultPaginationPageOption(12)
                ->paginationPageOptions([12, 24, 48]);
    }

    public static function form(Schema $schema): Schema
    {
        $formHelper = app(FormHelperInterface::class);
        $templates = $formHelper->getTemplateViewOptions();

        return $schema->schema(
                [
                        Section::make()
                                ->columnSpanFull()
                                ->schema(
                                        [
                                                Grid::make(['default' => 1])
                                                        ->schema(
                                                                [
                                                                        TextInput::make('name')
                                                                                ->live()
                                                                                ->label(__('vb-email-templates::email-templates.form-fields-labels.template-name'))
                                                                                ->hint(__('vb-email-templates::email-templates.form-fields-labels.template-name-hint'))
                                                                                ->required(),
                                                                ]
                                                        ),

                                                Grid::make(['default' => 1, 'sm' => 1, 'md' => 2])
                                                        ->schema(
                                                                [
                                                                        TextInput::make('key')
                                                                                ->afterStateUpdated(
                                                                                        fn(Set $set, ?string $state) => $set('key', Str::slug($state))
                                                                                )
                                                                                ->label(__('vb-email-templates::email-templates.form-fields-labels.key'))
                                                                                ->hint(__('vb-email-templates::email-templates.form-fields-labels.key-hint'))
                                                                                ->required()
                                                                                ->unique(table: EmailTemplate::class,
                                                                                        column: 'key',
                                                                                        ignoreRecord: true,
                                                                                        modifyRuleUsing: function (Unique $rule, $get) {
                                                                                            $rule->where('language', $get('language'));
                                                                                            if (EmailTemplate::isMultitenancyEnabled() && Filament::getTenant()) {
                                                                                                $rule->where(EmailTemplate::getTenantForeignKeyName(), Filament::getTenant()->getKey());
                                                                                            }
                                                                                            return $rule;
                                                                                        })
                                                                                ->maxLength(191),
                                                                        Select::make('language')
                                                                                ->options($formHelper->getLanguageOptions())
                                                                                ->default(config('filament-email-templates.default_locale'))
                                                                                ->searchable()
                                                                                ->allowHtml(),
                                                                        TextInput::make('from.email')->default(config('mail.from.address'))
                                                                                ->label(__('vb-email-templates::email-templates.form-fields-labels.email-from'))
                                                                                ->email(),
                                                                        TextInput::make('from.name')->default(config('mail.from.name'))
                                                                                ->label(__('vb-email-templates::email-templates.form-fields-labels.email-from-name'))
                                                                                ->string()
                                                                                ->maxLength(191),

                                                                        Select::make('view')
                                                                                ->label(__('vb-email-templates::email-templates.form-fields-labels.template-view'))
                                                                                ->options($templates)
                                                                                ->default(current($templates))
                                                                                ->searchable()
                                                                                ->required()
                                                                                ->visible(fn (): bool => count($templates) > 1),

                                                                        Select::make(config('filament-email-templates.theme_table_name').'_id')
                                                                                ->label(__('vb-email-templates::email-templates.form-fields-labels.theme'))
                                                                                ->relationship(name: 'theme', titleAttribute: 'name', modifyQueryUsing: fn (Builder $query): Builder => $query->with('media'))
                                                                                // Each option, and the chosen one, shows the theme's screenshot or its colours beside the name.
                                                                                ->getOptionLabelFromRecordUsing(fn (EmailTemplateTheme $record): string => $record->pickerLabel())
                                                                                ->allowHtml()
                                                                                // The header and footer shown round the block list follow the chosen theme.
                                                                                ->live()
                                                                                ->native(false)
                                                                ]
                                                        ),

                                                Grid::make(['default' => 1])
                                                        ->schema(
                                                                [
                                                                        TextInput::make('subject')
                                                                                ->label(__('vb-email-templates::email-templates.form-fields-labels.subject'))
                                                                                ->maxLength(191),

                                                                        TextInput::make('preheader')
                                                                                ->label(__('vb-email-templates::email-templates.form-fields-labels.header'))
                                                                                ->hint(__('vb-email-templates::email-templates.form-fields-labels.header-hint'))
                                                                                ->maxLength(191),

                                                                        TextInput::make('title')
                                                                                ->label(__('vb-email-templates::email-templates.form-fields-labels.title'))
                                                                                ->maxLength(191)
                                                                                // A theme header can show the title, so the header on this page follows it.
                                                                                ->visible(fn (Get $get): bool => static::themeShows('title', $get))
                                                                                ->live(onBlur: true),

                                                                        TextInput::make('subtitle')
                                                                                ->label(__('vb-email-templates::email-templates.form-fields-labels.subtitle'))
                                                                                ->maxLength(191)
                                                                                ->visible(fn (Get $get): bool => static::themeShows('subtitle', $get))
                                                                                ->live(onBlur: true),

                                                                        Toggle::make('use_layout')
                                                                                ->label(__('Build the body from blocks'))
                                                                                ->live()
                                                                                ->dehydrated(false)
                                                                                ->afterStateHydrated(fn (Toggle $component, ?Model $record) => $component->state($record instanceof EmailTemplate && $record->usesLayout()))
                                                                                ->hidden(fn (?Model $record): bool => (bool) ($record?->is_quote_template ?? false))
                                                                                ->afterStateUpdated(function (bool $state, Get $get, Set $set): void {
                                                                                    // Switching on copies the current body into a first Text block.
                                                                                    if ($state && blank($get('layout'))) {
                                                                                        $set('layout', [
                                                                                                (string) Str::uuid() => ['type' => 'rich_text', 'data' => ['content' => (string) $get('content')]],
                                                                                        ]);
                                                                                    }
                                                                                }),

                                                                        TinyEditor::make('content')
                                                                                ->label(__('vb-email-templates::email-templates.form-fields-labels.content'))
                                                                                ->profile('email-template')
                                                                                ->setCustomConfigs(fn ($livewire) => [
                                                                                        'vbtokens_list' => \Visualbuilder\EmailTemplates\TokenRegistry::menuForPage($livewire),
                                                                                ])
                                                                                ->default("<p>Dear ##user.first_name##, </p>")
                                                                                ->visible(fn (Get $get): bool => ! $get('use_layout')),

                                                                        SchemaView::make('vb-email-templates::forms.frame-preview')
                                                                                ->viewData(fn (Get $get, ?Model $record): array => static::framePreviewData('header', $get, $record))
                                                                                ->key('layout_header')
                                                                                ->visible(fn (Get $get): bool => (bool) $get('use_layout')),

                                                                        EmailLayoutBuilder::make('layout')
                                                                                ->visible(fn (Get $get): bool => (bool) $get('use_layout')),

                                                                        SchemaView::make('vb-email-templates::forms.frame-preview')
                                                                                ->viewData(fn (Get $get, ?Model $record): array => static::framePreviewData('footer', $get, $record))
                                                                                ->key('layout_footer')
                                                                                ->visible(fn (Get $get): bool => (bool) $get('use_layout')),

                                                                        Text::make(__('Campaign sends also add an unsubscribe link below the footer, which cannot be removed.'))
                                                                                ->key('layout_footer_note')
                                                                                ->visible(fn (Get $get): bool => (bool) $get('use_layout')),

                                                                        Radio::make('logo_type')
                                                                        // The email's own logo is asked for only when the theme's header shows it.
                                                                        ->visible(fn (Get $get): bool => static::themeShows('logo', $get))
                                                                                ->label(__('vb-email-templates::email-templates.form-fields-labels.logo-type'))
                                                                                ->options([
                                                                                        'browse_another' => __('vb-email-templates::email-templates.form-fields-labels.browse-another'),
                                                                                        'paste_url'      => __('vb-email-templates::email-templates.form-fields-labels.paste-url'),
                                                                                ])
                                                                                ->default('browse_another')
                                                                                ->inline()
                                                                                ->live(),

                                                                        FileUpload::make('logo')
                                                                                ->label(__('vb-email-templates::email-templates.form-fields-labels.logo'))
                                                                                ->hint(__('vb-email-templates::email-templates.form-fields-labels.logo-hint'))
                                                                                ->hidden(fn (Get $get): bool => $get('logo_type') !== 'browse_another' || ! static::themeShows('logo', $get))
                                                                                ->directory(config('filament-email-templates.browsed_logo'))
                                                                                ->image(),

                                                                        TextInput::make('logo_url')
                                                                                ->label(__('vb-email-templates::email-templates.form-fields-labels.logo-url'))
                                                                                ->hint(__('vb-email-templates::email-templates.form-fields-labels.logo-url-hint'))
                                                                                ->placeholder('https://www.example.com/media/test.png')
                                                                                ->hidden(fn (Get $get): bool => $get('logo_type') !== 'paste_url' || ! static::themeShows('logo', $get))
                                                                                ->activeUrl()
                                                                                ->maxLength(191),
                                                                ]
                                                        ),

                                        ]
                                ),
                ]
        );
    }

    public function handleLogoDelete($logo)
    {
        if ($logo) {
            $defaultLogoPath = config('filament-email-templates.logo');
            $parsedLogoPath = str_replace(asset('/'), storage_path('app/public/'), $logo);

            if (!str_contains($parsedLogoPath, $defaultLogoPath) && File::exists($parsedLogoPath)) {
                File::delete($parsedLogoPath);
            }
        }
    }

    public static function getPages(): array
    {
        return [
                'index'  => Pages\ListEmailTemplates::route('/'),
                'create' => Pages\CreateEmailTemplate::route('/create'),
                'edit'   => Pages\EditEmailTemplate::route('/{record}/edit'),
        ];
    }

    public static function isScopedToTenant(): bool
    {
        // We handle tenant scoping ourselves to support global+tenant template visibility
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
                ->withoutGlobalScopes([SoftDeletingScope::class]);

        if (EmailTemplate::isMultitenancyEnabled()) {
            $tenant = Filament::getTenant();
            if ($tenant) {
                $fk = EmailTemplate::getTenantForeignKeyName();
                $query->where(function ($q) use ($fk, $tenant) {
                    $q->where($fk, $tenant->getKey())->orWhereNull($fk);
                });
            }
        }

        return $query;
    }

    public function handleLogo(array $data): array
    {
        // The logo fields are absent when the theme does not show the email's logo.
        if (($data['logo_type'] ?? null) === 'paste_url' && filled($data['logo_url'] ?? null)) {
            $data['logo'] = $data['logo_url'];
        }
        unset($data['logo_type'], $data['logo_url']);
        return $data;
    }
}
