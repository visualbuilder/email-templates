<?php

use Filament\Forms\Components\Field;
use Visualbuilder\EmailTemplates\Blocks\Contracts\ProvidesDataRules;
use Visualbuilder\EmailTemplates\Blocks\EmailBlockCatalogue;
use Visualbuilder\EmailTemplates\Blocks\EmailBlockRegistry;
use Visualbuilder\EmailTemplates\Tests\Fixtures\QuoteBlock;

it('lists the eight block types a host can write, in menu order', function () {
    $catalogue = app(EmailBlockCatalogue::class)->describe();

    expect(array_column($catalogue, 'type'))
        ->toBe(['rich_text', 'hero', 'columns', 'button', 'card', 'pull_quote', 'event_list', 'divider'])
        ->and($catalogue[1])->toBe([
            'type' => 'hero',
            'label' => 'Hero',
            'fields' => app(EmailBlockRegistry::class)->get('hero')->dataRules(),
            'repeaters' => [],
        ])
        ->and($catalogue[2]['repeaters'])->toBe(['items']);
});

it('leaves out a host block that has no data rules', function () {
    app(EmailBlockRegistry::class)->register(QuoteBlock::class);

    expect(array_column(app(EmailBlockCatalogue::class)->describe(), 'type'))->not->toContain('quote');
});

it('has a rule or a lock for every field of a block form', function (string $type) {
    $definition = app(EmailBlockRegistry::class)->get($type);

    expect($definition)->toBeInstanceOf(ProvidesDataRules::class);

    $topLevel = fn (array $keys): array => array_values(array_filter($keys, fn (string $key): bool => ! str_contains($key, '.')));

    $ruled = [...$topLevel(array_keys($definition->dataRules())), ...$topLevel($definition->hostLockedFields())];

    // A decorative tick has neither: a host cannot set it, and a replace keeps it with its image.
    $fields = collect($definition->schema())
        ->filter(fn ($component): bool => $component instanceof Field)
        ->map(fn (Field $component): string => $component->getName())
        ->reject(fn (string $name): bool => str_ends_with($name, '_decorative'))
        ->all();

    sort($ruled);
    sort($fields);

    // Fails when a block's form gains a field without a data rule: a host could then not set it.
    expect($ruled)->toBe($fields);
})->with(['rich_text', 'hero', 'columns', 'button', 'card', 'pull_quote', 'event_list', 'divider']);

it('has a rule or a lock for every field of a repeater item', function (string $type, array $expected) {
    $definition = app(EmailBlockRegistry::class)->get($type);

    $itemKeys = collect([...array_keys($definition->dataRules()), ...$definition->hostLockedFields()])
        ->filter(fn (string $key): bool => str_starts_with($key, 'items.*.'))
        ->map(fn (string $key): string => substr($key, strlen('items.*.')))
        ->sort()
        ->values()
        ->all();

    sort($expected);

    expect($itemKeys)->toBe($expected);
})->with([
    'columns' => ['columns', ['image', 'image_alt', 'kicker', 'heading', 'text', 'link_label', 'link_url']],
    'event_list' => ['event_list', ['day', 'month', 'title', 'text', 'link_label', 'link_url']],
]);

it('lists the image block and the image keys only when there are images to place', function () {
    $without = collect(app(EmailBlockCatalogue::class)->describe())->keyBy('type');
    $with = collect(app(EmailBlockCatalogue::class)->describe(withOfferedImages: true))->keyBy('type');

    expect($without->has('image'))->toBeFalse()
        ->and($without['hero']['fields'])->not->toHaveKey('image')
        ->and($with['image']['fields']['image'])->toBe(['required', 'string'])
        ->and($with['image']['fields'])->toHaveKey('alt')
        ->and($with['hero']['fields']['image'])->toBe(['nullable', 'string'])
        ->and($with['columns']['fields'])->toHaveKeys(['items.*.image', 'items.*.image_alt']);
});
