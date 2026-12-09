<?php

use Visualbuilder\EmailTemplates\Blocks\EmailBlockRegistry;
use Visualbuilder\EmailTemplates\Blocks\Types\ButtonBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\CardBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\ColumnsBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\DividerBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\EventListBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\HeroBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\HeroTitleBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\ImageBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\LogoBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\MastheadBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\PullQuoteBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\RichTextBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\SavedBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\SocialLinksBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\SupportBlock;
use Visualbuilder\EmailTemplates\Blocks\Types\TwoColumnBlock;
use Visualbuilder\EmailTemplates\Layout\EmailLayoutRenderer;
use Visualbuilder\EmailTemplates\Tests\Fixtures\QuoteBlock;
use Visualbuilder\EmailTemplates\Tests\Fixtures\ReplacementHeroBlock;

it('lists the sixteen default block types in menu order keyed by name', function () {
    $all = app(EmailBlockRegistry::class)->all();

    expect(array_keys($all))->toBe(['rich_text', 'hero', 'two_column', 'columns', 'button', 'image', 'card', 'pull_quote', 'event_list', 'divider', 'saved_block', 'logo', 'masthead', 'hero_title', 'support', 'social_links'])
        ->and(array_map(fn ($definition) => $definition::class, array_values($all)))->toBe(EmailBlockRegistry::DEFAULT_TYPES)
        ->and(EmailBlockRegistry::DEFAULT_TYPES)->toBe([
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
        ]);
});

it('falls back to the default types when the config key is empty', function () {
    config(['filament-email-templates.block_types' => []]);

    expect(array_keys((new EmailBlockRegistry)->all()))->toHaveCount(16);
});

it('excludes saved blocks from the nestable types', function () {
    $nestable = app(EmailBlockRegistry::class)->nestable();

    expect($nestable)->not->toHaveKey('saved_block')
        ->and(array_keys($nestable))->toBe(['rich_text', 'hero', 'two_column', 'columns', 'button', 'image', 'card', 'pull_quote', 'event_list', 'divider']);
});

it('adds a host block registered at runtime last and renders it', function () {
    $registry = app(EmailBlockRegistry::class);
    $registry->all();

    $registry->register(QuoteBlock::class);

    expect(array_key_last($registry->all()))->toBe('quote')
        ->and(app(EmailLayoutRenderer::class)->render([['type' => 'quote', 'data' => []]], null))
        ->toBe('<tr><td>quote block</td></tr>');
});

it('adds a host block listed in the block_types config', function () {
    config(['filament-email-templates.block_types' => [...EmailBlockRegistry::DEFAULT_TYPES, QuoteBlock::class]]);

    expect(array_keys((new EmailBlockRegistry)->all()))->toContain('quote')
        ->and(array_key_last((new EmailBlockRegistry)->all()))->toBe('quote');
});

it('replaces a package block in place when a later class has the same name', function () {
    $registry = (new EmailBlockRegistry)->register(ReplacementHeroBlock::class);

    expect(array_keys($registry->all()))->toBe(['rich_text', 'hero', 'two_column', 'columns', 'button', 'image', 'card', 'pull_quote', 'event_list', 'divider', 'saved_block', 'logo', 'masthead', 'hero_title', 'support', 'social_links'])
        ->and($registry->get('hero'))->toBeInstanceOf(ReplacementHeroBlock::class);
});

it('offers every type except the frame-only ones in an email body', function () {
    expect(array_keys(app(EmailBlockRegistry::class)->body()))
        ->toBe(['rich_text', 'hero', 'two_column', 'columns', 'button', 'image', 'card', 'pull_quote', 'event_list', 'divider', 'saved_block']);
});

it('offers the frame types in frame menu order', function () {
    expect(array_keys(app(EmailBlockRegistry::class)->frame()))->toBe(EmailBlockRegistry::FRAME_TYPES)
        ->and(EmailBlockRegistry::FRAME_TYPES)->toBe(['logo', 'masthead', 'image', 'hero_title', 'support', 'rich_text', 'social_links', 'divider', 'saved_block']);
});

it('leaves a frame type out of the frame menu when the host config does not list it', function () {
    config(['filament-email-templates.block_types' => [RichTextBlock::class, DividerBlock::class, SavedBlock::class]]);

    expect(array_keys((new EmailBlockRegistry)->frame()))->toBe(['rich_text', 'divider', 'saved_block']);
});

it('rejects a class that does not implement the contract', function () {
    (new EmailBlockRegistry)->register(stdClass::class)->all();
})->throws(InvalidArgumentException::class, 'stdClass must implement EmailBlockDefinition');

it('returns null for an unknown block name', function () {
    expect(app(EmailBlockRegistry::class)->get('nope'))->toBeNull();
});
