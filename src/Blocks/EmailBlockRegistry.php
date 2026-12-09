<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks;

use InvalidArgumentException;
use Visualbuilder\EmailTemplates\Blocks\Contracts\EmailBlockDefinition;
use Visualbuilder\EmailTemplates\Blocks\Types\ButtonBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\EventListBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\PullQuoteBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\CardBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\ColumnsBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\DividerBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\HeroBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\HeroTitleBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\ImageBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\LogoBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\MastheadBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\RichTextBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\SavedBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\SocialLinksBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\SupportBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\TwoColumnBlock;

/**
 * The block types offered by the email block composer.
 *
 * Sources, in order:
 * - config('filament-email-templates.block_types'), or DEFAULT_TYPES when unset/empty
 * - runtime registrations via register()
 *
 * A later class with the same name() replaces the earlier one in the same
 * position, so a host can override a package block.
 */
class EmailBlockRegistry
{
    /** @var array<int, class-string<EmailBlockDefinition>> The order of the "Add block" menu. */
    public const DEFAULT_TYPES = [
        RichTextBlock::class,
        HeroBlock::class,
        TwoColumnBlock::class,
        ColumnsBlock::class,
        ButtonBlock::class,
        ImageBlock::class,
        CardBlock::class,
        PullQuoteBlock::class,
        EventListBlock::class,
        DividerBlock::class,
        SavedBlock::class,
        LogoBlock::class,
        MastheadBlock::class,
        HeroTitleBlock::class,
        SupportBlock::class,
        SocialLinksBlock::class,
    ];

    /** @var array<int, string> The "Add block" menu of a theme header or footer, in order. */
    public const FRAME_TYPES = ['logo', 'masthead', 'image', 'hero_title', 'support', 'rich_text', 'social_links', 'divider', 'saved_block'];

    /** @var array<int, string> Block types offered only in a theme header or footer, never in an email body. */
    public const FRAME_ONLY_TYPES = ['logo', 'masthead', 'hero_title', 'support', 'social_links'];

    /** @var array<int, string> */
    protected array $registered = [];

    /** @var array<string, EmailBlockDefinition>|null */
    protected ?array $definitions = null;

    public function register(string $class): static
    {
        $this->registered[] = $class;
        $this->definitions = null;

        return $this;
    }

    /**
     * @return array<string, EmailBlockDefinition> keyed by name()
     */
    public function all(): array
    {
        if ($this->definitions !== null) {
            return $this->definitions;
        }

        $classes = array_merge(
            config('filament-email-templates.block_types') ?: self::DEFAULT_TYPES,
            $this->registered,
        );

        $definitions = [];

        foreach ($classes as $class) {
            $definition = app($class);

            if (! $definition instanceof EmailBlockDefinition) {
                throw new InvalidArgumentException("{$class} must implement EmailBlockDefinition");
            }

            // Assigning to an existing key keeps its position.
            $definitions[$definition->name()] = $definition;
        }

        return $this->definitions = $definitions;
    }

    public function get(string $name): ?EmailBlockDefinition
    {
        return $this->all()[$name] ?? null;
    }

    /**
     * Block types that may be used inside a saved block.
     *
     * @return array<string, EmailBlockDefinition>
     */
    public function nestable(): array
    {
        return array_filter($this->all(), fn (EmailBlockDefinition $definition): bool => $definition->nestable());
    }

    /**
     * Block types offered in an email body: every type except the frame-only ones.
     *
     * @return array<string, EmailBlockDefinition>
     */
    public function body(): array
    {
        return array_diff_key($this->all(), array_flip(self::FRAME_ONLY_TYPES));
    }

    /**
     * Block types offered in a theme header or footer, in FRAME_TYPES order.
     *
     * @return array<string, EmailBlockDefinition>
     */
    public function frame(): array
    {
        $definitions = $this->all();

        return collect(self::FRAME_TYPES)
            ->filter(fn (string $name): bool => isset($definitions[$name]))
            ->mapWithKeys(fn (string $name): array => [$name => $definitions[$name]])
            ->all();
    }
}
