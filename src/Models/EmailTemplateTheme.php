<?php

namespace Visualbuilder\EmailTemplates\Models;

use Visualbuilder\EmailTemplates\Layout\ThemeDesign;
use Throwable;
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
        // Retake the screenshot a few minutes after it is created or changed (not for a touch).
        static::created(fn (self $theme) => \Visualbuilder\EmailTemplates\Jobs\RefreshScreenshot::queueFor($theme));
        static::restored(fn (self $theme) => \Visualbuilder\EmailTemplates\Jobs\RefreshScreenshot::queueFor($theme));
        static::updated(function (self $theme): void {
            if (array_diff(array_keys($theme->getChanges()), ['updated_at', 'deleted_at']) !== []) {
                \Visualbuilder\EmailTemplates\Jobs\RefreshScreenshot::queueFor($theme);
            }
        });
        static::deleted(fn (self $theme) => EmailTemplate::clearEmailTemplateCacheForTheme($theme));
    }

    public function setTableFromConfig()
    {
        $this->table = config('filament-email-templates.theme_table_name');
    }

    /**
     * The theme as a row in a picker: a small picture, then the name. The picture is the theme's
     * screenshot when it has one, otherwise a sketch of an email in the theme's own colours.
     * Returned as HTML for a select that allows it; the name is escaped and every colour checked.
     */
    public function pickerLabel(): string
    {
        $box = 'display: inline-block; width: 40px; height: 52px; flex-shrink: 0; overflow: hidden; border: 1px solid rgba(128, 128, 128, 0.35); border-radius: 4px;';
        $url = $this->pickerThumbnailUrl();

        if ($url !== null) {
            $picture = '<img src="'.e($url).'" alt="" loading="lazy" style="'.$box.' object-fit: cover; object-position: top;">';
        } else {
            $colours = is_array($this->colours) ? $this->colours : [];
            $colour = static fn (string $key, string $default): string => ThemeDesign::hex($colours[$key] ?? null) ?? $default;

            $picture = '<span aria-hidden="true" style="'.$box.' background-color: '.$colour('body_bg_color', '#f4f4f4').';">'
                .'<span style="display: block; height: 11px; background-color: '.$colour('header_bg_color', '#ffffff').';"></span>'
                .'<span style="display: block; height: 30px; margin: 0 5px; background-color: '.$colour('content_bg_color', '#ffffff').';">'
                .'<span style="display: block; width: 14px; height: 5px; position: relative; top: 19px; left: 4px; border-radius: 2px; background-color: '.$colour('button_bg_color', '#333333').';"></span>'
                .'</span>'
                .'<span style="display: block; height: 11px; background-color: '.$colour('footer_bg_color', '#333333').';"></span>'
                .'</span>';
        }

        return '<span style="display: flex; align-items: center; gap: 10px;">'.$picture.'<span>'.e((string) $this->name).'</span></span>';
    }

    /** The screenshot's address, signed when its disk is private; null when there is none. */
    protected function pickerThumbnailUrl(): ?string
    {
        $media = $this->getFirstMedia('screenshot');

        if ($media === null) {
            return null;
        }

        $conversion = $media->hasGeneratedConversion('thumb') ? 'thumb' : '';

        try {
            return $media->getTemporaryUrl(now()->addHour(), $conversion);
        } catch (Throwable) {
            return $media->getUrl($conversion);
        }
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
     * Whether an email on this theme shows its own title, subtitle or logo anywhere, so a form can
     * hide a field that would change nothing. A theme with no header blocks has the standard
     * header, which shows the logo and the title. Otherwise it depends on the blocks: a masthead
     * shows the title and subtitle, a title block the title, and a logo or masthead block the
     * email's logo only when it has no picture of its own.
     *
     * @param  'title'|'subtitle'|'logo'  $field
     */
    public function showsEmailField(string $field): bool
    {
        $header = is_array($this->header_layout) ? $this->header_layout : [];

        if ($header === []) {
            return in_array($field, ['title', 'logo'], true);
        }

        $blocks = collect([...$header, ...(is_array($this->footer_layout) ? $this->footer_layout : [])]);
        $types = $blocks->pluck('type');

        return match ($field) {
            'title' => $types->intersect(['masthead', 'hero_title'])->isNotEmpty(),
            'subtitle' => $types->contains('masthead'),
            'logo' => $blocks->contains(fn ($block): bool => in_array($block['type'] ?? null, ['logo', 'masthead'], true) && blank($block['data']['image'] ?? null)),
            default => false,
        };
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
                'subtitle' => (string) ($data['subtitle'] ?? ''),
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
