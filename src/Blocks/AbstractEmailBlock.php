<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks;

use Closure;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Visualbuilder\EmailTemplates\Blocks\Contracts\EmailBlockDefinition;
use Visualbuilder\EmailTemplates\Enums\BlockRenderMode;
use Visualbuilder\EmailTemplates\Facades\TokenHelper;
use Visualbuilder\EmailTemplates\Layout\ThemeDesign;
use Visualbuilder\EmailTemplates\TokenRegistry;
use Visualbuilder\FilamentTinyEditor\TinyEditor;

/**
 * Base for block types: token replacement on tokenFields(), public image
 * URLs for imageFields(), and rendering through view($mode).
 */
abstract class AbstractEmailBlock implements EmailBlockDefinition
{
    /** A link field accepts an http(s) URL or a single token such as ##endUser.magic_link##. */
    public const URL_PATTERN = '/^(https?:\/\/\S+|##[A-Za-z0-9_.]+##)$/';

    /** Data rule of a plain-text field (ProvidesDataRules): no HTML tag. */
    public const PLAIN_TEXT_RULE = 'not_regex:/<[^>]*>/';

    /** @var (Closure(FileUpload, string): mixed)|null */
    protected static ?Closure $configureImageUploadUsing = null;

    /**
     * Lets a host add to every block image upload, for example an action that picks a file
     * from its own media library. The callback is given the upload field and its name. The
     * field still stores a path on the block image disk, so whatever the host sets there must
     * be a file on that disk. Null removes the callback.
     *
     * @param  (Closure(FileUpload, string): mixed)|null  $callback
     */
    public static function configureImageUploadUsing(?Closure $callback): void
    {
        self::$configureImageUploadUsing = $callback;
    }

    /**
     * Data rules of rich text a host writes (ProvidesDataRules). A person types into an editor
     * that does not produce these; a host can pass any HTML. Refused, in order: script, style,
     * iframe, object, embed, form, link and meta tags; an event handler attribute (on...=); a
     * javascript: address; a character reference inside a link or source address, which can
     * spell one.
     *
     * @var list<string>
     */
    public const RICH_TEXT_RULES = [
        'not_regex:/<\s*\/?\s*(script|style|iframe|object|embed|form|link|meta)\b/i',
        'not_regex:/[\s\/"\']on[a-z]+\s*=/i',
        'not_regex:/j\s*a\s*v\s*a\s*s\s*c\s*r\s*i\s*p\s*t\s*:/i',
        'not_regex:/(href|src|action|data)\s*=\s*("[^"]*|\'[^\']*|[^\s>]*)&(#|colon|tab|newline)/i',
    ];

    /**
     * Data keys whose string values go through token replacement.
     *
     * @return array<int, string>
     */
    protected function tokenFields(): array
    {
        return [];
    }

    /**
     * Data keys holding a stored upload path, replaced by a public URL.
     *
     * @return array<int, string>
     */
    protected function imageFields(): array
    {
        return [];
    }

    /**
     * Public URL for a stored block image. An image picked but not saved yet
     * (a Livewire temporary upload) returns null, so a preview leaves it out
     * until the record is saved.
     */
    public static function imageUrl(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = Arr::first($value);
        }

        if ($value instanceof TemporaryUploadedFile || blank($value) || ! is_string($value)) {
            return null;
        }

        return Str::isUrl($value) ? $value : Storage::disk(static::imageDisk())->url($value);
    }

    /**
     * Images must be served from a public URL that mail clients can fetch;
     * asset() would point at the (possibly protected) admin domain.
     */
    public static function imageDisk(): string
    {
        return config('filament-email-templates.block_images_disk')
            ?: (config('filament.default_filesystem_disk') ?: 'public');
    }

    public function view(BlockRenderMode $mode): ?string
    {
        return match ($mode) {
            BlockRenderMode::Email => 'vb-email-templates::email.blocks.'.$this->name(),
        };
    }

    public function summary(array $data): ?string
    {
        return null;
    }

    public function nestable(): bool
    {
        return true;
    }

    /**
     * Whether the editor offers a Background for this block and the block is drawn on it
     * (ThemeDesign::onBand()). Blocks that draw their own band return false.
     */
    public function bandable(): bool
    {
        return true;
    }

    public function render(array $data, BlockRenderContext $context): string
    {
        $view = $this->view($context->mode);

        if ($view === null) {
            return '';
        }

        // A block on a band is prepared and drawn with the band's colours, so anything prepare()
        // works out from the theme (a divider's line colour) matches the background it sits on.
        if ($this->bandable()) {
            $context = new BlockRenderContext(
                $context->renderer,
                ThemeDesign::onBand($context->theme, $data['band'] ?? null),
                $context->models,
                $context->mode,
                $context->depth,
                $context->frame,
            );
        }

        return view($view, [
            'block' => $this->prepare($data, $context),
            'theme' => $context->theme,
            'frame' => $context->frame,
        ])->render();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function prepare(array $data, BlockRenderContext $context): array
    {
        if ($context->models !== null) {
            foreach ($this->tokenFields() as $key) {
                if (is_string($data[$key] ?? null)) {
                    $data[$key] = TokenHelper::replace($data[$key], $context->models);
                }
            }
        }

        foreach ($this->imageFields() as $key) {
            $data[$key] = static::imageUrl($data[$key] ?? null);
        }

        return $data;
    }

    /**
     * The value with tokens replaced, for a send; unchanged in a Builder preview or when it is not text.
     */
    protected static function withTokens(mixed $value, BlockRenderContext $context): mixed
    {
        return is_string($value) && $context->models !== null ? TokenHelper::replace($value, $context->models) : $value;
    }

    /**
     * The address when it is an http(s) link after token replacement (or, in a preview, a single
     * token), else null. Stored data is not trusted: nothing else is written into an href.
     */
    protected static function webLink(mixed $value, BlockRenderContext $context): ?string
    {
        // A Builder preview has no models, so a token link stays a token: keep it, or the link
        // would vanish from the preview. A send replaces it first and then must be http(s).
        if ($context->models === null) {
            return is_string($value) && preg_match(self::URL_PATTERN, $value) === 1 ? $value : null;
        }

        $value = static::withTokens($value, $context);

        return is_string($value) && preg_match('/^https?:\/\/\S+$/i', $value) === 1 ? $value : null;
    }

    /**
     * The items of a repeater field as a list of arrays, whatever is stored.
     *
     * @return array<int, array<string, mixed>>
     */
    protected static function items(mixed $value, int $max): array
    {
        return collect(is_array($value) ? $value : [])
            ->filter(fn (mixed $item): bool => is_array($item))
            ->take($max)
            ->values()
            ->all();
    }

    /**
     * First $limit characters of the text in an HTML fragment, or null when empty.
     */
    protected static function textSummary(mixed $html, int $limit = 50): ?string
    {
        $text = trim(html_entity_decode(strip_tags(is_string($html) ? $html : ''), ENT_QUOTES | ENT_HTML5));

        return $text === '' ? null : Str::substr($text, 0, $limit);
    }

    /** Raster image upload (no SVG) stored with public visibility on the block image disk. */
    protected static function imageUpload(string $name): FileUpload
    {
        $upload = FileUpload::make($name)
            ->image()
            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/gif', 'image/webp'])
            ->disk(static::imageDisk())
            ->visibility('public')
            ->directory(config('filament-email-templates.block_images'))
            ->maxSize(2048);

        if (self::$configureImageUploadUsing !== null) {
            (self::$configureImageUploadUsing)($upload, $name);
        }

        return $upload;
    }

    /**
     * Button colour choice and its custom colour picker, shared by the blocks that draw a button.
     *
     * @return list<Field>
     */
    protected static function buttonColourFields(): array
    {
        return [
            Select::make('button_colour')
                ->label('Button colour')
                ->options(ThemeDesign::BUTTON_COLOURS)
                ->default('theme')
                ->selectablePlaceholder(false)
                ->live(),
            ColorPicker::make('button_custom_colour')
                ->label('Custom button colour')
                ->hexColor()
                ->regex(ThemeDesign::BUTTON_HEX_PATTERN)
                ->required()
                ->visible(fn (Get $get): bool => $get('button_colour') === 'custom'),
        ];
    }

    /**
     * Data rules for the fields of buttonColourFields().
     *
     * @return array<string, list<string>>
     */
    protected static function buttonColourRules(): array
    {
        return [
            'button_colour' => ['nullable', 'in:'.implode(',', array_keys(ThemeDesign::BUTTON_COLOURS))],
            'button_custom_colour' => ['nullable', 'required_if:button_colour,custom', 'regex:'.ThemeDesign::BUTTON_HEX_PATTERN],
        ];
    }

    /** Rich text editor configured like the template body editor. */
    protected static function richEditor(string $name): TinyEditor
    {
        return TinyEditor::make($name)
            ->profile('email-template')
            ->setCustomConfigs(fn ($livewire) => ['vbtokens_list' => TokenRegistry::menuForPage($livewire)]);
    }
}
