<?php

use Illuminate\Support\Str;
use Visualbuilder\EmailTemplates\Operations\InvalidTemplateOperation;
use Visualbuilder\EmailTemplates\Operations\TemplateFormOperations;

function templateOperations(): TemplateFormOperations
{
    return app(TemplateFormOperations::class);
}

/**
 * Form state with the given blocks under fixed keys a, b, c...
 *
 * @param  array<string, array<string, mixed>>  $layout
 * @return array<string, mixed>
 */
function templateState(array $layout = [], array $overrides = []): array
{
    return [
        'subject' => 'Old subject',
        'preheader' => 'Old preheader',
        'title' => 'Old title',
        'subtitle' => null,
        'layout' => $layout,
        'use_layout' => false,
        'name' => 'Untouched name',
        ...$overrides,
    ];
}

function textBlock(string $html = '<p>Hello</p>'): array
{
    return ['type' => 'rich_text', 'data' => ['content' => $html]];
}

it('sets the subject and leaves the other keys alone', function () {
    $result = templateOperations()->apply(templateState(), [
        ['op' => 'set_field', 'field' => 'subject', 'value' => 'New subject'],
    ]);

    expect($result->state['subject'])->toBe('New subject')
        ->and($result->state['preheader'])->toBe('Old preheader')
        ->and($result->state['name'])->toBe('Untouched name')
        ->and($result->state['use_layout'])->toBeFalse()
        ->and($result->descriptions)->toBe(['Set subject to "New subject"']);
});

it('refuses a title longer than its column', function () {
    templateOperations()->apply(templateState(), [
        ['op' => 'set_field', 'field' => 'title', 'value' => str_repeat('a', 51)],
    ]);
})->throws(InvalidTemplateOperation::class, 'Operation 1: value: The value field must not be greater than 50 characters.');

it('refuses HTML in a plain text field', function () {
    templateOperations()->apply(templateState(), [
        ['op' => 'set_field', 'field' => 'preheader', 'value' => '<b>x</b>'],
    ]);
})->throws(InvalidTemplateOperation::class, 'Operation 1: value: The value field contains HTML that is not allowed here.');

it('refuses a field that is not one of the four', function () {
    templateOperations()->apply(templateState(), [
        ['op' => 'set_field', 'field' => 'content', 'value' => 'x'],
    ]);
})->throws(InvalidTemplateOperation::class, 'Operation 1: Field "content" cannot be set.');

it('refuses an unknown operation', function () {
    templateOperations()->apply(templateState(), [['op' => 'save_template']]);
})->throws(InvalidTemplateOperation::class, 'Operation 1: Unknown operation "save_template".');

it('appends a block at count plus one and inserts a block at one', function () {
    $state = templateState(['a' => textBlock()]);

    $result = templateOperations()->apply($state, [
        ['op' => 'add_block', 'position' => 2, 'type' => 'button', 'data' => ['label' => 'Book', 'url' => 'https://example.com', 'align' => 'center', 'colour' => 'red']],
        ['op' => 'add_block', 'position' => 1, 'type' => 'divider', 'data' => ['spacing' => 'small', 'show_line' => false]],
    ]);

    $keys = array_keys($result->state['layout']);
    $blocks = array_values($result->state['layout']);

    expect($keys)->toHaveCount(3)
        ->and($keys[1])->toBe('a')
        ->and(Str::isUuid($keys[0]))->toBeTrue()
        ->and(Str::isUuid($keys[2]))->toBeTrue()
        ->and($blocks[0])->toBe(['type' => 'divider', 'data' => ['spacing' => 'small', 'show_line' => false]])
        // The unknown key `colour` is dropped.
        ->and($blocks[2])->toBe(['type' => 'button', 'data' => ['label' => 'Book', 'url' => 'https://example.com', 'align' => 'center']])
        ->and($result->state['use_layout'])->toBeTrue()
        ->and($result->descriptions)->toBe(['Add block 2, Button', 'Add block 1, Divider / spacer']);
});

it('adds a first block to a template with no layout', function () {
    $result = templateOperations()->apply(templateState(overrides: ['layout' => null]), [
        ['op' => 'add_block', 'position' => 1, 'type' => 'rich_text', 'data' => ['content' => '<p>First</p>']],
    ]);

    expect(array_values($result->state['layout']))->toBe([textBlock('<p>First</p>')])
        ->and($result->state['use_layout'])->toBeTrue();
});

it('refuses a position past the end when adding', function () {
    templateOperations()->apply(templateState(['a' => textBlock()]), [
        ['op' => 'add_block', 'position' => 3, 'type' => 'rich_text', 'data' => ['content' => '<p>x</p>']],
    ]);
})->throws(InvalidTemplateOperation::class, 'Operation 1: Position 3 is outside 1 to 2.');

it('refuses a button without a link', function () {
    templateOperations()->apply(templateState(['a' => textBlock()]), [
        ['op' => 'add_block', 'position' => 1, 'type' => 'button', 'data' => ['label' => 'Book', 'align' => 'center']],
    ]);
})->throws(InvalidTemplateOperation::class, 'Operation 1: url: The url field is required.');

it('refuses a block type a host cannot write', function (string $type) {
    expect(fn () => templateOperations()->apply(templateState(['a' => textBlock()]), [
        ['op' => 'add_block', 'position' => 1, 'type' => $type, 'data' => []],
    ]))->toThrow(InvalidTemplateOperation::class, "Operation 1: Block type \"{$type}\" cannot be added or replaced.");
})->with(['image', 'two_column', 'saved_block', 'masthead', 'no_such_block']);

it('refuses unsafe markup in rich text', function (string $html) {
    expect(fn () => templateOperations()->apply(templateState(['a' => textBlock()]), [
        ['op' => 'replace_block', 'position' => 1, 'type' => 'rich_text', 'data' => ['content' => $html]],
    ]))->toThrow(InvalidTemplateOperation::class, 'Operation 1: content: The content field contains HTML that is not allowed here.');
})->with([
    'script' => '<p>Hi</p><script>alert(1)</script>',
    'script, upper case' => '<SCRIPT src="https://example.com/x.js"></SCRIPT>',
    'style' => '<style>p { display: none }</style><p>Hi</p>',
    'iframe' => '<iframe src="https://example.com"></iframe>',
    'object' => '<object data="https://example.com/x.swf"></object>',
    'embed' => '<embed src="https://example.com/x.swf">',
    'form' => '<form action="https://example.com"><input name="q"></form>',
    'link' => '<link rel="stylesheet" href="https://example.com/x.css">',
    'meta' => '<meta http-equiv="refresh" content="0; url=https://example.com">',
    'event handler' => '<p onclick="alert(1)">Hi</p>',
    'event handler without quotes' => '<img src="https://example.com/x.png" onerror=alert(1)>',
    'event handler after a slash' => '<img/onerror=alert(1) src="https://example.com/x.png">',
    'event handler after a quoted bracket' => '<a title=">" onclick="alert(1)">Hi</a>',
    'javascript address' => '<a href="javascript:alert(1)">Hi</a>',
    'javascript address, spaced' => "<a href=\"java\tscript:alert(1)\">Hi</a>",
    'javascript address, character reference' => '<a href="jav&#97;script:alert(1)">Hi</a>',
    'javascript address, named colon' => '<a href="javascript&colon;alert(1)">Hi</a>',
]);

it('accepts ordinary rich text', function () {
    $html = '<h2>News</h2><p>Dear ##subscriber.first_name##, it&#39;s <strong>on</strong> Monday. <a href="https://example.com/?a=1&amp;b=2">Read more</a></p><ul><li>One</li></ul>';

    $result = templateOperations()->apply(templateState(['a' => textBlock()]), [
        ['op' => 'replace_block', 'position' => 1, 'type' => 'rich_text', 'data' => ['content' => $html]],
    ]);

    expect(array_values($result->state['layout'])[0]['data']['content'])->toBe($html);
});

it('replaces a block of the same type under a new key and keeps its band and images', function () {
    $state = templateState([
        'a' => textBlock(),
        'b' => ['type' => 'hero', 'data' => ['image' => ['f1' => 'blocks/hero.png'], 'image_alt' => 'A hall', 'heading' => 'Old', 'text' => 'Old text', 'band' => 'callout']],
    ]);

    $result = templateOperations()->apply($state, [
        ['op' => 'replace_block', 'position' => 2, 'type' => 'hero', 'data' => ['heading' => 'New heading', 'image' => 'https://example.com/other.png', 'image_alt' => 'Other']],
    ]);

    $keys = array_keys($result->state['layout']);

    // A new key makes the form mount the block afresh; the same key would leave an open editor showing the old text.
    expect($keys)->toHaveCount(2)
        ->and($keys[0])->toBe('a')
        ->and($keys[1])->not->toBe('b')
        ->and(Str::isUuid($keys[1]))->toBeTrue()
        ->and($result->state['layout'][$keys[1]])->toBe([
            'type' => 'hero',
            'data' => ['heading' => 'New heading', 'band' => 'callout', 'image' => ['f1' => 'blocks/hero.png'], 'image_alt' => 'A hall'],
        ])
        ->and($result->descriptions)->toBe(['Replace block 2, Hero']);
});

it('replaces a block with another type under a new key and keeps only its band', function () {
    $state = templateState([
        'a' => ['type' => 'hero', 'data' => ['image' => ['f1' => 'blocks/hero.png'], 'image_alt' => 'A hall', 'heading' => 'Old', 'band' => 'callout']],
        'b' => textBlock(),
    ]);

    $result = templateOperations()->apply($state, [
        ['op' => 'replace_block', 'position' => 1, 'type' => 'card', 'data' => ['heading' => 'Card heading']],
    ]);

    $keys = array_keys($result->state['layout']);

    expect($keys[0])->not->toBe('a')
        ->and(Str::isUuid($keys[0]))->toBeTrue()
        ->and($keys[1])->toBe('b')
        ->and($result->state['layout'][$keys[0]])->toBe(['type' => 'card', 'data' => ['heading' => 'Card heading', 'band' => 'callout']]);
});

it('keeps the images of the old columns in place and gives a new column none', function () {
    $state = templateState([
        'a' => ['type' => 'columns', 'data' => [
            'items' => [
                'i1' => ['image' => ['f1' => 'blocks/one.png'], 'image_alt' => 'One', 'heading' => 'Old one'],
                'i2' => ['image' => ['f2' => 'blocks/two.png'], 'image_alt' => 'Two', 'heading' => 'Old two'],
            ],
            'kicker_style' => 'small',
        ]],
    ]);

    $result = templateOperations()->apply($state, [
        ['op' => 'replace_block', 'position' => 1, 'type' => 'columns', 'data' => [
            'items' => [
                ['heading' => 'New one', 'image' => 'https://example.com/x.png'],
                ['heading' => 'New two'],
                ['heading' => 'New three', 'kicker' => 'Step 3'],
            ],
            'kicker_style' => 'large',
        ]],
    ]);

    $data = array_values($result->state['layout'])[0]['data'];
    $items = array_values($data['items']);

    expect(collect(array_keys($data['items']))->every(fn ($key): bool => Str::isUuid($key)))->toBeTrue()
        ->and($items)->toBe([
            ['heading' => 'New one', 'image' => ['f1' => 'blocks/one.png'], 'image_alt' => 'One'],
            ['heading' => 'New two', 'image' => ['f2' => 'blocks/two.png'], 'image_alt' => 'Two'],
            ['heading' => 'New three', 'kicker' => 'Step 3'],
        ])
        ->and($data['kicker_style'])->toBe('large');
});

it('drops an image a host passes for a new hero', function () {
    $result = templateOperations()->apply(templateState(['a' => textBlock()]), [
        ['op' => 'add_block', 'position' => 2, 'type' => 'hero', 'data' => ['heading' => 'Welcome', 'image' => 'https://example.com/x.png', 'image_alt' => 'X']],
    ]);

    expect(array_values($result->state['layout'])[1]['data'])->toBe(['heading' => 'Welcome']);
});

it('keys the entries of a dated list by UUID', function () {
    $result = templateOperations()->apply(templateState(['a' => textBlock()]), [
        ['op' => 'add_block', 'position' => 2, 'type' => 'event_list', 'data' => [
            'heading' => 'Dates',
            'items' => [
                ['day' => '12', 'month' => 'Jan', 'title' => 'Webinar', 'room' => 'B'],
                ['day' => '19', 'month' => 'Jan', 'title' => 'Workshop', 'link_label' => 'Book', 'link_url' => '##campaign.url##'],
            ],
        ]],
    ]);

    $items = array_values($result->state['layout'])[1]['data']['items'];

    expect(collect(array_keys($items))->every(fn ($key): bool => Str::isUuid($key)))->toBeTrue()
        ->and(array_values($items))->toBe([
            ['day' => '12', 'month' => 'Jan', 'title' => 'Webinar'],
            ['day' => '19', 'month' => 'Jan', 'title' => 'Workshop', 'link_label' => 'Book', 'link_url' => '##campaign.url##'],
        ]);
});

it('refuses a list entry with a link label and no link', function () {
    templateOperations()->apply(templateState(['a' => textBlock()]), [
        ['op' => 'add_block', 'position' => 1, 'type' => 'event_list', 'data' => [
            'items' => [['day' => '12', 'month' => 'Jan', 'title' => 'Webinar', 'link_label' => 'Book']],
        ]],
    ]);
})->throws(InvalidTemplateOperation::class, 'Operation 1: items.0.link_url: The items.0.link_url field is required when items.0.link_label is present.');

it('moves the first of three blocks to the end', function () {
    $state = templateState(['a' => textBlock('<p>a</p>'), 'b' => textBlock('<p>b</p>'), 'c' => textBlock('<p>c</p>')]);

    $result = templateOperations()->apply($state, [['op' => 'move_block', 'from' => 1, 'to' => 3]]);

    expect(array_keys($result->state['layout']))->toBe(['b', 'c', 'a'])
        ->and($result->state['layout']['a'])->toBe(textBlock('<p>a</p>'))
        ->and($result->state['use_layout'])->toBeTrue()
        ->and($result->descriptions)->toBe(['Move block 1 to position 3']);
});

it('removes a block and names its type, or the raw type when it is not registered', function () {
    $state = templateState(['a' => textBlock(), 'b' => ['type' => 'retired_block', 'data' => []], 'c' => ['type' => 'image', 'data' => []]]);

    $result = templateOperations()->apply($state, [
        ['op' => 'remove_block', 'position' => 3],
        ['op' => 'remove_block', 'position' => 2],
    ]);

    expect(array_keys($result->state['layout']))->toBe(['a'])
        ->and($result->descriptions)->toBe(['Remove block 3, Image', 'Remove block 2, retired_block']);
});

it('refuses to remove the only block', function () {
    templateOperations()->apply(templateState(['a' => textBlock()]), [['op' => 'remove_block', 'position' => 1]]);
})->throws(InvalidTemplateOperation::class, 'Operation 1: The template needs at least one block.');

it('refuses a position with no block', function (array $operation) {
    expect(fn () => templateOperations()->apply(templateState(['a' => textBlock(), 'b' => textBlock()]), [$operation]))
        ->toThrow(InvalidTemplateOperation::class, 'Operation 1: There is no block 3.');
})->with([
    'replace' => [['op' => 'replace_block', 'position' => 3, 'type' => 'rich_text', 'data' => ['content' => '<p>x</p>']]],
    'move from' => [['op' => 'move_block', 'from' => 3, 'to' => 1]],
    'move to' => [['op' => 'move_block', 'from' => 1, 'to' => 3]],
    'remove' => [['op' => 'remove_block', 'position' => 3]],
]);

it('applies nothing when a later operation is invalid', function () {
    $state = templateState(['a' => textBlock()]);
    $copy = $state;

    expect(fn () => templateOperations()->apply($state, [
        ['op' => 'set_field', 'field' => 'subject', 'value' => 'New subject'],
        ['op' => 'remove_block', 'position' => 2],
    ]))->toThrow(InvalidTemplateOperation::class, 'Operation 2: There is no block 2.');

    expect($state)->toBe($copy);
});

it('reads each position against the list the earlier operations left', function () {
    $state = templateState(['a' => textBlock('<p>a</p>'), 'b' => textBlock('<p>b</p>')]);

    $result = templateOperations()->apply($state, [
        ['op' => 'remove_block', 'position' => 1],
        ['op' => 'replace_block', 'position' => 1, 'type' => 'rich_text', 'data' => ['content' => '<p>new b</p>']],
    ]);

    expect(array_values($result->state['layout']))->toBe([textBlock('<p>new b</p>')]);
});

it('returns the six input values as previous, and a description per operation', function () {
    $state = templateState(['a' => textBlock()]);

    $result = templateOperations()->apply($state, [
        ['op' => 'set_field', 'field' => 'subject', 'value' => str_repeat('s', 70)],
        ['op' => 'set_field', 'field' => 'subtitle', 'value' => 'March'],
        ['op' => 'add_block', 'position' => 2, 'type' => 'pull_quote', 'data' => ['quote' => 'Well said']],
    ]);

    expect($result->previous)->toBe([
        'subject' => 'Old subject',
        'preheader' => 'Old preheader',
        'title' => 'Old title',
        'subtitle' => null,
        'layout' => ['a' => textBlock()],
        'use_layout' => false,
    ])->and($result->descriptions)->toBe([
        'Set subject to "'.str_repeat('s', 60).'..."',
        'Set subtitle to "March"',
        'Add block 2, Quote',
    ]);
});

it('places an offered image in a new hero, stored as the file upload keeps it', function () {
    $result = templateOperations()->apply(templateState(['a' => textBlock()]), [
        ['op' => 'add_block', 'position' => 2, 'type' => 'hero', 'data' => ['heading' => 'Welcome', 'image' => 'campaigns/7/hall.png', 'image_alt' => 'The hall']],
    ], ['campaigns/7/hall.png']);

    $data = array_values($result->state['layout'])[1]['data'];

    expect(array_values($data['image']))->toBe(['campaigns/7/hall.png'])
        ->and(Str::isUuid((string) array_key_first($data['image'])))->toBeTrue()
        ->and($data['image_alt'])->toBe('The hall');
});

it('refuses an image that was not offered', function (string $image) {
    templateOperations()->apply(templateState(['a' => textBlock()]), [
        ['op' => 'add_block', 'position' => 2, 'type' => 'hero', 'data' => ['heading' => 'Welcome', 'image' => $image, 'image_alt' => 'X']],
    ], ['campaigns/7/hall.png']);
})->with(['https://example.com/x.png', 'campaigns/8/other.png', '../campaigns/7/hall.png'])
    ->throws(InvalidTemplateOperation::class, 'one of the offered images');

it('needs alt text with an offered image', function () {
    templateOperations()->apply(templateState(['a' => textBlock()]), [
        ['op' => 'add_block', 'position' => 2, 'type' => 'hero', 'data' => ['heading' => 'Welcome', 'image' => 'campaigns/7/hall.png']],
    ], ['campaigns/7/hall.png']);
})->throws(InvalidTemplateOperation::class, 'image_alt');

it('adds an image block only with an offered image', function () {
    $operation = ['op' => 'add_block', 'position' => 2, 'type' => 'image', 'data' => ['image' => 'campaigns/7/hall.png', 'alt' => 'The hall', 'placement' => 'banner']];

    $result = templateOperations()->apply(templateState(['a' => textBlock()]), [$operation], ['campaigns/7/hall.png']);
    $data = array_values($result->state['layout'])[1]['data'];

    expect(array_values($data['image']))->toBe(['campaigns/7/hall.png'])
        ->and($data['alt'])->toBe('The hall')
        ->and($data['placement'])->toBe('banner');

    expect(fn () => templateOperations()->apply(templateState(['a' => textBlock()]), [
        ['op' => 'add_block', 'position' => 2, 'type' => 'image', 'data' => ['alt' => 'No picture']],
    ], ['campaigns/7/hall.png']))->toThrow(InvalidTemplateOperation::class, 'image');
});

it('swaps a hero image for an offered one and keeps the old pair when none is given', function () {
    $state = templateState([
        'a' => ['type' => 'hero', 'data' => ['image' => ['f1' => 'blocks/hero.png'], 'image_alt' => 'A hall', 'heading' => 'Old']],
    ]);

    $swapped = templateOperations()->apply($state, [
        ['op' => 'replace_block', 'position' => 1, 'type' => 'hero', 'data' => ['heading' => 'New', 'image' => 'campaigns/7/team.png', 'image_alt' => 'The team']],
    ], ['campaigns/7/team.png']);

    $kept = templateOperations()->apply($state, [
        ['op' => 'replace_block', 'position' => 1, 'type' => 'hero', 'data' => ['heading' => 'New', 'image_alt' => 'Rewritten blind']],
    ], ['campaigns/7/team.png']);

    expect(array_values(array_values($swapped->state['layout'])[0]['data']['image']))->toBe(['campaigns/7/team.png'])
        ->and(array_values($swapped->state['layout'])[0]['data']['image_alt'])->toBe('The team')
        ->and(array_values($kept->state['layout'])[0]['data']['image'])->toBe(['f1' => 'blocks/hero.png'])
        ->and(array_values($kept->state['layout'])[0]['data']['image_alt'])->toBe('A hall');
});

it('keeps a hero image\'s decorative tick when a replace keeps the image', function () {
    $state = templateState([
        'a' => ['type' => 'hero', 'data' => ['image' => ['f1' => 'blocks/hero.png'], 'image_decorative' => true, 'heading' => 'Old']],
    ]);

    $result = templateOperations()->apply($state, [
        ['op' => 'replace_block', 'position' => 1, 'type' => 'hero', 'data' => ['heading' => 'New']],
    ], ['campaigns/7/team.png']);

    $data = array_values($result->state['layout'])[0]['data'];

    expect($data['image'])->toBe(['f1' => 'blocks/hero.png'])
        ->and($data['image_decorative'])->toBeTrue()
        ->and($data)->not->toHaveKey('image_alt');
});

it('drops the decorative tick when a replace places a new image', function () {
    $state = templateState([
        'a' => ['type' => 'hero', 'data' => ['image' => ['f1' => 'blocks/hero.png'], 'image_decorative' => true, 'heading' => 'Old']],
    ]);

    $result = templateOperations()->apply($state, [
        ['op' => 'replace_block', 'position' => 1, 'type' => 'hero', 'data' => ['heading' => 'New', 'image' => 'campaigns/7/team.png', 'image_alt' => 'The team']],
    ], ['campaigns/7/team.png']);

    $data = array_values($result->state['layout'])[0]['data'];

    expect($data)->not->toHaveKey('image_decorative')
        ->and($data['image_alt'])->toBe('The team')
        ->and(array_values($data['image']))->toBe(['campaigns/7/team.png']);
});

it('does not let a host tick an offered image as decorative', function () {
    $operation = fn (array $data): array => [['op' => 'add_block', 'position' => 2, 'type' => 'hero', 'data' => ['heading' => 'Welcome', 'image' => 'campaigns/7/team.png', 'image_decorative' => true, ...$data]]];

    $result = templateOperations()->apply(templateState(['a' => textBlock()]), $operation(['image_alt' => 'The team']), ['campaigns/7/team.png']);

    expect(array_values($result->state['layout'])[1]['data'])->not->toHaveKey('image_decorative')
        ->and(fn () => templateOperations()->apply(templateState(['a' => textBlock()]), $operation([]), ['campaigns/7/team.png']))
        ->toThrow(InvalidTemplateOperation::class, 'image_alt');
});

it('places an offered image in one column and keeps the other column\'s image', function () {
    $state = templateState([
        'a' => ['type' => 'columns', 'data' => ['items' => [
            'i1' => ['image' => ['f1' => 'blocks/one.png'], 'image_alt' => 'One', 'heading' => 'Old one'],
            'i2' => ['image' => ['f2' => 'blocks/two.png'], 'image_alt' => 'Two', 'heading' => 'Old two'],
        ]]],
    ]);

    $result = templateOperations()->apply($state, [
        ['op' => 'replace_block', 'position' => 1, 'type' => 'columns', 'data' => ['items' => [
            ['heading' => 'New one'],
            ['heading' => 'New two', 'image' => 'campaigns/7/team.png', 'image_alt' => 'The team'],
        ]]],
    ], ['campaigns/7/team.png']);

    $items = array_values(array_values($result->state['layout'])[0]['data']['items']);

    expect($items[0]['image'])->toBe(['f1' => 'blocks/one.png'])
        ->and($items[0]['image_alt'])->toBe('One')
        ->and(array_values($items[1]['image']))->toBe(['campaigns/7/team.png'])
        ->and($items[1]['image_alt'])->toBe('The team');
});
