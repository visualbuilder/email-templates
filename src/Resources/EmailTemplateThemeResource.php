<?php

namespace Visualbuilder\EmailTemplates\Resources;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Visualbuilder\EmailTemplates\Layout\ThemeDesign;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateThemeResource\Actions\CloneThemeAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Table;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Log;
use Visualbuilder\EmailTemplates\EmailTemplatesPlugin;
use Visualbuilder\EmailTemplates\Models\EmailTemplate;
use Visualbuilder\EmailTemplates\Models\EmailTemplateTheme;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateThemeResource\Pages;
use Visualbuilder\EmailTemplates\Resources\Schemas\EmailLayoutBuilder;

class EmailTemplateThemeResource extends Resource
{
    protected static ?string $model = EmailTemplateTheme::class;


    public static function shouldRegisterNavigation(): bool
    {
        return EmailTemplatesPlugin::get()->shouldRegisterNavigation();
    }

    public static function getNavigationIcon(): ?string
    {
        return config('filament-email-templates.navigation.themes.icon');
    }

    public static function getNavigationGroup(): ?string
    {
        return EmailTemplatesPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return config('filament-email-templates.navigation.themes.sort');
    }

    public static function getModelLabel(): string
    {
        return __(config('filament-email-templates.navigation.themes.label'));
    }

    public static function getPluralModelLabel(): string
    {
        return __(config('filament-email-templates.navigation.themes.label'));
    }

    public static function getCluster(): string
    {
        return config('filament-email-templates.navigation.themes.cluster');
    }

    public static function getSubNavigationPosition(): SubNavigationPosition
    {
        return config('filament-email-templates.navigation.templates.position');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
                ->schema([
                        Group::make()
                                ->schema([
                                        Section::make(__('vb-email-templates::email-templates.theme-form-fields-labels.template-preview'))
                                                ->schema([
                                                        View::make('preview')
                                                                ->view('vb-email-templates::email.default_preview',
                                                                        ['data' => self::getPreviewData()])
                                                                ->dehydrated(false),
                                                ])
                                                ->columnSpan(['lg' => 2]),
                                ])
                                ->columnSpan(['lg' => 2]),
                        Group::make()
                                ->schema([
                                        Section::make()
                                                ->schema([
                                                        TextInput::make('name')
                                                                ->label(__('vb-email-templates::email-templates.theme-form-fields-labels.theme-name'))
                                                                ->columnSpan(3),

                                                        Toggle::make('is_default')
                                                                ->label(__('vb-email-templates::email-templates.theme-form-fields-labels.is-default'))
                                                                ->inline(false)
                                                                ->onColor('success')
                                                                ->offColor('danger'),
                                                ]),

                                        Section::make(__('Screenshot'))
                                                ->schema([
                                                        SpatieMediaLibraryFileUpload::make('screenshot')
                                                                ->collection('screenshot')
                                                                ->image()
                                                                ->imageEditor()
                                                                ->label(__('Theme Screenshot'))
                                                                ->helperText(__('Upload or auto-capture a preview of this theme')),
                                                ])
                                                ->collapsed(),

                                        Section::make(__('vb-email-templates::email-templates.theme-form-fields-labels.set-colors'))
                                                ->schema([
                                                        ColorPicker::make('colours.header_bg_color')
                                                                ->label(__('vb-email-templates::email-templates.theme-form-fields-labels.header-bg'))
                                                                ->hexColor()
                                                                ->live(),

                                                        ColorPicker::make('colours.body_bg_color')
                                                                ->label(__('vb-email-templates::email-templates.theme-form-fields-labels.body-bg'))
                                                                ->hexColor()
                                                                ->live(),

                                                        ColorPicker::make('colours.content_bg_color')
                                                                ->label(__('vb-email-templates::email-templates.theme-form-fields-labels.content-bg'))
                                                                ->hexColor()
                                                                ->live(),

                                                        ColorPicker::make('colours.footer_bg_color')
                                                                ->label(__('vb-email-templates::email-templates.theme-form-fields-labels.footer-bg'))
                                                                ->hexColor(),

                                                        ColorPicker::make('colours.callout_bg_color')
                                                                ->label(__('vb-email-templates::email-templates.theme-form-fields-labels.callout-bg'))
                                                                ->hexColor()
                                                                ->live(),

                                                        ColorPicker::make('colours.button_bg_color')
                                                                ->label(__('vb-email-templates::email-templates.theme-form-fields-labels.button-bg'))
                                                                ->hexColor()
                                                                ->live(),

                                                        ColorPicker::make('colours.body_color')
                                                                ->label(__('vb-email-templates::email-templates.theme-form-fields-labels.body-color'))
                                                                ->hexColor()
                                                                ->live(),

                                                        ColorPicker::make('colours.callout_color')
                                                                ->label(__('vb-email-templates::email-templates.theme-form-fields-labels.callout-color'))
                                                                ->hexColor()
                                                                ->live(),

                                                        ColorPicker::make('colours.button_color')
                                                                ->label(__('vb-email-templates::email-templates.theme-form-fields-labels.button-color'))
                                                                ->hexColor()
                                                                ->live(),

                                                        ColorPicker::make('colours.anchor_color')
                                                                ->label(__('vb-email-templates::email-templates.theme-form-fields-labels.anchor-color'))
                                                                ->hexColor()
                                                                ->live(),

                                                        // Text and links that sit on the footer background. Empty keeps the
                                                        // body and anchor colours, as before these settings existed.
                                                        ColorPicker::make('colours.footer_color')
                                                                ->label(__('vb-email-templates::email-templates.theme-form-fields-labels.footer-color'))
                                                                ->hexColor()
                                                                ->live(),

                                                        ColorPicker::make('colours.footer_anchor_color')
                                                                ->label(__('vb-email-templates::email-templates.theme-form-fields-labels.footer-anchor-color'))
                                                                ->hexColor()
                                                                ->live(),
                                                ]),

                                        // Empty values keep the look from before these settings existed:
                                        // the configured font, bold upright headings in the text colour,
                                        // square pictures and 4px buttons.
                                        Section::make(__('Type and shape'))
                                                ->schema([
                                                        Select::make('colours.font_family')
                                                                ->label(__('Text font'))
                                                                ->options(ThemeDesign::fontOptions())
                                                                ->placeholder(__('Standard'))
                                                                ->live(),

                                                        Select::make('colours.heading_font_family')
                                                                ->label(__('Heading font'))
                                                                ->options(ThemeDesign::fontOptions())
                                                                ->placeholder(__('Same as text'))
                                                                ->live(),

                                                        Select::make('colours.heading_weight')
                                                                ->label(__('Heading weight'))
                                                                ->options(['700' => __('Bold'), '400' => __('Regular')])
                                                                ->placeholder(__('Bold'))
                                                                ->live(),

                                                        Select::make('colours.heading_style')
                                                                ->label(__('Heading style'))
                                                                ->options(['normal' => __('Upright'), 'italic' => __('Italic')])
                                                                ->placeholder(__('Upright'))
                                                                ->live(),

                                                        ColorPicker::make('colours.heading_color')
                                                                ->label(__('Heading color'))
                                                                ->hexColor()
                                                                ->live(),

                                                        TextInput::make('colours.radius')
                                                                ->label(__('Corner radius of pictures and panels (px)'))
                                                                ->integer()
                                                                ->minValue(0)
                                                                ->maxValue(ThemeDesign::MAX_RADIUS)
                                                                ->placeholder('0')
                                                                ->live(onBlur: true),

                                                        TextInput::make('colours.button_radius')
                                                                ->label(__('Corner radius of buttons (px)'))
                                                                ->integer()
                                                                ->minValue(0)
                                                                ->maxValue(ThemeDesign::MAX_BUTTON_RADIUS)
                                                                ->placeholder('4')
                                                                ->live(onBlur: true),
                                                ]),

                                ])
                                ->columnSpan(['lg' => 1]),

                        Section::make(__('Header and footer'))
                                ->schema([
                                        EmailLayoutBuilder::frame('header_layout', 'Header'),
                                        Text::make(__('Leave the header empty to use the standard logo and title.'))
                                                ->key('header_note'),
                                        EmailLayoutBuilder::frame('footer_layout', 'Footer'),
                                        Text::make(__('Leave the footer empty to use the standard support details and footer links. Campaign sends add an unsubscribe link below the footer, which cannot be removed.'))
                                                ->key('footer_note'),
                                ])
                                ->columnSpanFull(),
                ])->columns(3);
    }

    public static function getPreviewData()
    {
        $emailTemplate = EmailTemplate::first();

        return $emailTemplate->getEmailPreviewData();
    }

    /**
     * The HTML a theme screenshot is taken from: the template rendered with the captured theme's
     * colours, header and footer, whichever theme the template itself uses.
     */
    public static function screenshotHtml(EmailTemplateTheme $theme, EmailTemplate $emailTemplate): string
    {
        return view($emailTemplate->renderViewPath($theme), ['data' => $emailTemplate->getEmailPreviewData($theme)])->render();
    }

    public static function table(Table $table): Table
    {
        return $table
                ->contentGrid([
                        'md' => 2,
                        'lg' => 3,
                        'xl' => 4,
                ])
                ->columns([
                        Stack::make([
                                SpatieMediaLibraryImageColumn::make('screenshot')
                                        ->collection('screenshot')
                                        ->conversion('thumb')
                                        ->circular(false)
                                        ->imageWidth('100%')
                                        ->height(180)
                                        ->extraImgAttributes(['style' => 'object-fit: cover; object-position: top; border-radius: 8px; margin: 0 auto; margin-bottom: 0.5rem;'])
                                        ->defaultImageUrl(fn () => 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="400" height="250" fill="none"><rect width="400" height="250" rx="8" fill="#1f2937"/><text x="200" y="130" text-anchor="middle" fill="#6b7280" font-size="14">No preview</text></svg>'))
                                        ->label(__('Preview')),
                                Tables\Columns\TextColumn::make('name')
                                        ->weight('bold')
                                        ->sortable()
                                        ->searchable()
                                        ->alignment('center'),
                                Tables\Columns\TextColumn::make('is_default')
                                        ->label('')
                                        ->badge()
                                        ->state(fn ($record) => $record->is_default ? __('Default') : null)
                                        ->icon(fn ($state) => $state ? 'heroicon-o-check-circle' : null)
                                        ->color('success')
                                        ->alignment('center'),
                        ]),
                ])
                ->actionsAlignment('end')
                ->filters([
                    //
                ])
                ->actions([
                        Action::make('captureScreenshot')
                                ->label(__('Capture'))
                                ->icon('heroicon-o-camera')
                                ->color('info')
                                ->visible(fn () => EmailTemplatesPlugin::get()->hasScreenshotCapture())
                                // The capture replaces the theme's screenshot, so it needs the edit permission.
                                ->authorize(fn (EmailTemplateTheme $record): bool => static::canEdit($record))
                                ->action(function ($record): void {
                                    $emailTemplate = EmailTemplate::first();

                                    if (! $emailTemplate) {
                                        Notification::make()
                                                ->title(__('No email template found'))
                                                ->body(__('Create at least one email template to generate a preview.'))
                                                ->danger()
                                                ->send();
                                        return;
                                    }

                                    $html = self::screenshotHtml($record, $emailTemplate);

                                    $callback = EmailTemplatesPlugin::get()->getScreenshotCaptureCallback();
                                    $result = $callback($html);

                                    if (! $result || ! isset($result['image'])) {
                                        Notification::make()
                                                ->title(__('Screenshot capture failed'))
                                                ->body(__('The screenshot service did not return an image.'))
                                                ->danger()
                                                ->persistent()
                                                ->send();
                                        return;
                                    }

                                    $extension = str_contains($result['contentType'] ?? '', 'jpeg') ? 'jpg' : 'png';
                                    $tempPath = tempnam(sys_get_temp_dir(), 'theme_screenshot_') . '.' . $extension;
                                    file_put_contents($tempPath, $result['image']);

                                    $record->addMedia($tempPath)
                                            ->toMediaCollection('screenshot');

                                    Notification::make()
                                            ->title(__('Screenshot captured successfully'))
                                            ->success()
                                            ->send();
                                }),
                        EditAction::make(),
                        CloneThemeAction::make(),
                ])
                ->bulkActions([
                        BulkActionGroup::make([
                                \Filament\Actions\BulkAction::make('captureScreenshots')
                                        ->label(__('Capture Screenshots'))
                                        ->icon('heroicon-o-camera')
                                        ->color('info')
                                        ->visible(fn () => EmailTemplatesPlugin::get()->hasScreenshotCapture())
                                        ->authorizeIndividualRecords(fn (EmailTemplateTheme $record): bool => static::canEdit($record))
                                        ->deselectRecordsAfterCompletion()
                                        ->action(function (\Illuminate\Database\Eloquent\Collection $records): void {
                                            $emailTemplate = EmailTemplate::first();

                                            if (! $emailTemplate) {
                                                Notification::make()
                                                        ->title(__('No email template found'))
                                                        ->danger()
                                                        ->send();
                                                return;
                                            }

                                            $dispatched = 0;

                                            foreach ($records as $record) {
                                                try {
                                                    $html = self::screenshotHtml($record, $emailTemplate);

                                                    \Visualbuilder\EmailTemplates\Jobs\CaptureEmailScreenshot::dispatch($record, $html);
                                                    $dispatched++;
                                                } catch (\Throwable $e) {
                                                    Log::warning('Email theme screenshot skipped: the theme failed to render.', ['theme_id' => $record->getKey(), 'exception' => $e]);
                                                }
                                            }

                                            Notification::make()
                                                    ->title(__(':count screenshot jobs queued', ['count' => $dispatched]))
                                                    ->body(__('Screenshots will appear as they complete.'))
                                                    ->success()
                                                    ->send();
                                        }),
                                DeleteBulkAction::make(),
                        ]),
                ])
                ->emptyStateActions([
                        CreateAction::make(),
                ]);
    }

    public static function getPages(): array
    {
        return [
                'index'  => Pages\ListEmailTemplateThemes::route('/'),
                'create' => Pages\CreateEmailTemplateTheme::route('/create'),
                'edit'   => Pages\EditEmailTemplateTheme::route('/{record}/edit'),
        ];
    }

    public static function isScopedToTenant(): bool
    {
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
}
