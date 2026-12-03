<?php

namespace Visualbuilder\EmailTemplates\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Visualbuilder\EmailTemplates\Database\Factories\EmailTemplateThemeFactory;
use Visualbuilder\EmailTemplates\Layout\EmailLayoutRenderer;

class EmailTemplateTheme extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'colours',
        'header_layout',
        'footer_layout',
        'is_default',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'id' => 'integer',
        'colours' => 'array',
        'header_layout' => 'array',
        'footer_layout' => 'array',
        'deleted_at' => 'datetime:Y-m-d H:i:s',
    ];

    protected $dates = ['deleted_at'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->setTableFromConfig();

        if (EmailTemplate::isMultitenancyEnabled()) {
            $this->fillable[] = EmailTemplate::getTenantForeignKeyName();
        }
    }

    protected static function boot()
    {
        parent::boot();

        if (EmailTemplate::isMultitenancyEnabled()) {
            $fk = EmailTemplate::getTenantForeignKeyName();
            $tenantModel = EmailTemplate::getTenantModelClass();
            $relationship = EmailTemplate::getOwnershipRelationshipName();

            if ($tenantModel && $relationship) {
                static::resolveRelationUsing($relationship, function ($model) use ($tenantModel, $fk) {
                    return $model->belongsTo($tenantModel, $fk);
                });
            }

            static::creating(function ($model) use ($fk) {
                if (is_null($model->$fk)) {
                    try {
                        $tenant = class_exists(\Filament\Facades\Filament::class)
                            ? \Filament\Facades\Filament::getTenant()
                            : null;
                    } catch (\Throwable) {
                        $tenant = null;
                    }

                    if ($tenant) {
                        $model->$fk = $tenant->getKey();
                    }
                }
            });
        }

        // A send caches its template with the theme loaded for an hour (EmailTemplate::findEmailByKey());
        // a changed theme must reach the next send.
        static::saved(fn (self $theme) => EmailTemplate::clearEmailTemplateCacheForTheme($theme));
        static::deleted(fn (self $theme) => EmailTemplate::clearEmailTemplateCacheForTheme($theme));
    }

    public function setTableFromConfig()
    {
        $this->table = config('filament-email-templates.theme_table_name');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('screenshot')
            ->singleFile()
            ->acceptsMimeTypes(['image/png', 'image/jpeg', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->fit(Fit::Contain, 400, 600)
            ->nonQueued();
    }

    /**
     * Check if this theme is a global (system) theme.
     */
    public function isGlobal(): bool
    {
        if (! EmailTemplate::isMultitenancyEnabled()) {
            return true;
        }

        $fk = EmailTemplate::getTenantForeignKeyName();

        return is_null($this->$fk);
    }

    /**
     * True when the theme has its own header or footer block list. An empty list counts as none.
     */
    public function hasFrameLayout(): bool
    {
        return (is_array($this->header_layout) && $this->header_layout !== [])
            || (is_array($this->footer_layout) && $this->footer_layout !== []);
    }

    /**
     * Renders header and footer block lists to email table rows. A null or empty list gives null,
     * which tells the frame view to use the standard part.
     *
     * @param  array<array-key, mixed>|null  $headerLayout
     * @param  array<array-key, mixed>|null  $footerLayout
     * @param  array<string, mixed>  $data  The view data of the email: theme colours, logo and title are read from it.
     * @param  object|array<string, mixed>|null  $models  Token sources; null leaves tokens as they are (a form preview).
     * @return array{headerBlocks: ?string, footerBlocks: ?string}
     */
    public static function frameBlocks(?array $headerLayout, ?array $footerLayout, array $data, object|array|null $models): array
    {
        $renderer = app(EmailLayoutRenderer::class)
            ->withTheme(is_array($data['theme'] ?? null) ? $data['theme'] : [])
            ->withFrame([
                'logo' => (string) ($data['logo'] ?? ''),
                'title' => (string) ($data['title'] ?? ''),
            ]);

        $render = fn (?array $layout): ?string => is_array($layout) && $layout !== []
            ? $renderer->render($layout, $models)
            : null;

        return [
            'headerBlocks' => $render($headerLayout),
            'footerBlocks' => $render($footerLayout),
        ];
    }

    /**
     * Adds this theme's rendered header and footer blocks to the view data of an email. Both keys
     * are always set, so data built for another theme gets this theme's blocks.
     *
     * @param  array<string, mixed>  $data
     * @param  object|array<string, mixed>|null  $models
     * @return array<string, mixed>
     */
    public function withFrameData(array $data, object|array|null $models): array
    {
        return array_merge($data, self::frameBlocks($this->header_layout, $this->footer_layout, $data, $models));
    }

    protected static function newFactory()
    {
        return EmailTemplateThemeFactory::new();
    }
}
