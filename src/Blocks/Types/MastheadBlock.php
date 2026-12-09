<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks\Types;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;
use Visualbuilder\EmailTemplates\Blocks\BlockRenderContext;

/**
 * A masthead for a theme header: the logo on the left, the email's title and subtitle on the
 * right. The words come from the email (BlockRenderContext::$frame), so one theme serves every
 * issue: a newsletter sets its name as the title and the month as the subtitle.
 */
final class MastheadBlock extends AbstractEmailBlock
{
    /** The widest the logo is drawn, so the title always has room beside it. */
    public const MAX_LOGO_WIDTH = 300;

    public function name(): string
    {
        return 'masthead';
    }

    public function label(): string
    {
        return 'Masthead';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedNewspaper;
    }

    public function schema(): array
    {
        return [
            Text::make(__('Shows the logo beside the title and subtitle of the email template.')),
            self::imageUpload('image')
                ->label('Logo image')
                ->automaticallyResizeImagesMode('contain')
                ->automaticallyUpscaleImagesWhenResizing(false)
                ->automaticallyResizeImagesToWidth(fn (Get $get): string => (string) (2 * self::logoWidth($get('width')))),
            TextInput::make('width')
                ->label('Logo width (pixels)')
                ->integer()
                ->minValue(LogoBlock::MIN_WIDTH)
                ->maxValue(self::MAX_LOGO_WIDTH)
                ->placeholder((string) self::logoWidth(null))
                // The upload is resized in the browser to twice this width, so the uploader must see a change.
                ->live(onBlur: true),
            TextInput::make('alt')
                ->label('Image description (alt text)')
                ->maxLength(150)
                ->placeholder((string) config('app.name')),
            TextInput::make('link_url')
                ->label('Link')
                ->maxLength(2048)
                ->regex(self::URL_PATTERN),
        ];
    }

    public function nestable(): bool
    {
        return false;
    }

    public function bandable(): bool
    {
        return false;
    }

    /**
     * The logo's display width in whole pixels: the stored width, or the standard logo width,
     * never wider than MAX_LOGO_WIDTH. The value is written into an HTML attribute.
     */
    public static function logoWidth(mixed $value): int
    {
        return min(self::MAX_LOGO_WIDTH, LogoBlock::width($value) ?? LogoBlock::standardWidth());
    }

    protected function tokenFields(): array
    {
        return ['link_url'];
    }

    protected function prepare(array $data, BlockRenderContext $context): array
    {
        $data = parent::prepare($data, $context);
        $data['width'] = self::logoWidth($data['width'] ?? null);
        $data['alt'] = filled($data['alt'] ?? null) ? (string) $data['alt'] : (string) config('app.name');
        $data['link_url'] = is_string($data['link_url'] ?? null) && preg_match(self::URL_PATTERN, $data['link_url']) === 1 && ! str_starts_with($data['link_url'], '##')
            ? $data['link_url']
            : null;

        $uploaded = static::imageUrl($data['image'] ?? null);

        if ($uploaded !== null) {
            $data['logo'] = $uploaded;
        } elseif (filled($context->frame['logo'] ?? null)) {
            $data['logo'] = $context->frame['logo'];
        } else {
            // A Builder block preview has no frame, so it shows the configured logo.
            $logo = (string) config('filament-email-templates.logo');
            $data['logo'] = Str::isUrl($logo) ? $logo : asset($logo);
        }

        // A preview without a title shows a stand-in; a send shows nothing.
        $data['title'] = filled($context->frame['title'] ?? null)
            ? (string) $context->frame['title']
            : ($context->models === null ? 'Email title' : '');
        $data['subtitle'] = (string) ($context->frame['subtitle'] ?? '');

        return $data;
    }
}
