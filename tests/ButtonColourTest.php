<?php

use Visualbuilder\EmailTemplates\Blocks\Filament\EmailBuilderBlock;
use Visualbuilder\EmailTemplates\Layout\EmailLayoutRenderer;
use Visualbuilder\EmailTemplates\Layout\ThemeDesign;
use Visualbuilder\EmailTemplates\Models\EmailTemplate;
use Visualbuilder\EmailTemplates\Operations\InvalidTemplateOperation;
use Visualbuilder\EmailTemplates\Operations\TemplateFormOperations;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateResource\Pages\EditEmailTemplate;
use Visualbuilder\EmailTemplates\Tests\Fixtures\LayoutTestMail;
use Visualbuilder\EmailTemplates\Tests\Models\User;

use function Pest\Livewire\livewire;

/** @return array<string, string> */
function buttonColourTheme(): array
{
    return [
        'header_bg_color' => '#1E88E5',
        'body_bg_color' => '#F4F4F4',
        'content_bg_color' => '#FFFFFB',
        'footer_bg_color' => '#34495E',
        'callout_bg_color' => '#FFC107',
        'button_bg_color' => '#FFEB3B',
        'body_color' => '#333333',
        'callout_color' => '#212121',
        'button_color' => '#2A2A11',
        'anchor_color' => '#1E88E5',
    ];
}

/** @param  array<string, mixed>  $data */
function buttonColourHtml(string $type, array $data): string
{
    return app(EmailLayoutRenderer::class)->withTheme(buttonColourTheme())->renderBlock($type, $data, null);
}

/** @return array<string, string> */
function buttonColourBase(string $type): array
{
    return match ($type) {
        'button' => ['label' => 'Book', 'url' => 'https://example.com', 'align' => 'center'],
        'hero' => ['heading' => 'Spring', 'button_label' => 'Book', 'button_url' => 'https://example.com'],
        'card' => ['heading' => 'Help', 'button_label' => 'Book', 'button_url' => 'https://example.com'],
    };
}

/** @return array<string, mixed> */
function buttonColourState(): array
{
    return ['subject' => 'Old subject', 'preheader' => 'Old preheader', 'title' => 'Old title', 'subtitle' => null, 'layout' => [], 'use_layout' => false, 'name' => 'Untouched name'];
}

it('draws a button with no colour setting exactly as with theme default', function (string $type) {
    $html = buttonColourHtml($type, buttonColourBase($type));

    expect($html)->toBe(buttonColourHtml($type, [...buttonColourBase($type), 'button_colour' => 'theme']));

    if ($type !== 'card') {
        expect($html)->toContain('fillcolor="#FFEB3B"')->toContain('color: #2A2A11; text-decoration: none;');
    }
})->with(['button', 'hero', 'card']);

it('draws a custom colour in the VML fallback and the inline styles, with a readable label', function (string $type) {
    $html = buttonColourHtml($type, [...buttonColourBase($type), 'button_colour' => 'custom', 'button_custom_colour' => '#0B3D91']);

    expect($html)
        ->toContain('fillcolor="#0B3D91"')
        ->toContain('bgcolor="#0B3D91"')
        ->toContain('background-color: #0B3D91;')
        ->toContain('border: 1px solid #0B3D91;')
        ->toContain('<center style="color:#FFFFFF;')
        ->toContain('color: #FFFFFF; text-decoration: none;')
        ->not->toContain('fillcolor="#FFEB3B"');
})->with(['button', 'hero', 'card']);

it('uses a light custom colour with a black label', function () {
    $html = buttonColourHtml('button', [...buttonColourBase('button'), 'button_colour' => 'custom', 'button_custom_colour' => '#FFF59D']);

    expect($html)->toContain('fillcolor="#FFF59D"')->toContain('<center style="color:#000000;')->toContain('color: #000000; text-decoration: none;');
});

it('draws a named theme colour', function (string $choice, string $background, string $label) {
    $html = buttonColourHtml('button', [...buttonColourBase('button'), 'button_colour' => $choice]);

    expect($html)->toContain('fillcolor="'.$background.'"')->toContain('color: '.$label.'; text-decoration: none;');
})->with([['header', '#1E88E5', '#000000'], ['callout', '#FFC107', '#000000'], ['footer', '#34495E', '#FFFFFF']]);

it('takes the callout choice on a card from the theme, not the panel', function () {
    $html = buttonColourHtml('card', [...buttonColourBase('card'), 'button_colour' => 'callout']);

    expect($html)->toContain('fillcolor="#FFC107"')->toContain('color: #000000; text-decoration: none;');
});

it('falls back to the theme button for a stored value that is not a choice or a six-digit hex', function (array $extra) {
    $html = buttonColourHtml('button', [...buttonColourBase('button'), ...$extra]);

    expect($html)->toBe(buttonColourHtml('button', buttonColourBase('button')))
        ->not->toContain('url(x)')
        ->not->toContain('0B3D91');
})->with([
    [['button_colour' => 'red']],
    [['button_colour' => 'custom', 'button_custom_colour' => '#FFF']],
    [['button_colour' => 'custom', 'button_custom_colour' => 'red;background:url(x)']],
    [['button_colour' => 'custom', 'button_custom_colour' => "#0B3D91\n"]],
    [['button_colour' => 'custom']],
    [['button_colour' => ['custom']]],
]);

it('always picks a label with at least 4.5:1 contrast', function (string $hex) {
    expect(ThemeDesign::contrastRatio(ThemeDesign::readableLabelOn($hex), $hex))->toBeGreaterThanOrEqual(4.5);
})->with(['#767676', '#777777', '#808080', '#FF0000', '#00FF00', '#0000FF', '#FFFFFF', '#000000', '#5B34FF']);

it('measures black on white as 21:1', function () {
    expect(round(ThemeDesign::contrastRatio('#FFFFFF', '#000000'), 2))->toBe(21.0);
});

it('shows the same colour in the editor preview as in the sent email', function () {
    $this->makeTheme();
    $data = [...buttonColourBase('button'), 'button_colour' => 'custom', 'button_custom_colour' => '#0B3D91'];

    $html = EmailBuilderBlock::make('button')->preview('vb-email-templates::forms.block-preview')->renderPreview($data)->render();
    expect(preg_match('/srcdoc="([^"]*)"/', $html, $match))->toBe(1);
    expect(html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5))
        ->toContain('fillcolor="#0B3D91"')
        ->toContain('color: #FFFFFF; text-decoration: none;');

    EmailTemplate::factory()->create([
        'key' => 'layout-test',
        'title' => 'Hello there',
        'content' => '<p>Classic body</p>',
        'layout' => ['u1' => ['type' => 'button', 'data' => $data]],
    ]);
    $user = User::factory()->create(['name' => 'Grace Hopper']);

    expect((new LayoutTestMail($user))->render())
        ->toContain('fillcolor="#0B3D91"')
        ->toContain('color: #FFFFFF; text-decoration: none;');
});

it('refuses a colour that is not a choice in the block editor', function () {
    $template = EmailTemplate::factory()->create([
        'layout' => ['a' => ['type' => 'button', 'data' => [...buttonColourBase('button'), 'button_colour' => 'red']]],
    ]);

    $errors = livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])->call('save')->errors()->toArray();

    expect(array_keys($errors))->toHaveCount(1)
        ->and(array_keys($errors)[0])->toMatch('/^data\.layout\.[0-9a-f-]+\.data\.button_colour$/')
        ->and($template->fresh()->layout['a']['data']['button_colour'])->toBe('red');
});

it('refuses a custom colour that is not a six-digit hex in the block editor', function (string $value) {
    $template = EmailTemplate::factory()->create([
        'layout' => ['a' => ['type' => 'button', 'data' => [...buttonColourBase('button'), 'button_colour' => 'custom', 'button_custom_colour' => $value]]],
    ]);

    $errors = livewire(EditEmailTemplate::class, ['record' => $template->getRouteKey()])->call('save')->errors()->toArray();

    expect(array_keys($errors))->toHaveCount(1)
        ->and(array_keys($errors)[0])->toMatch('/^data\.layout\.[0-9a-f-]+\.data\.button_custom_colour$/')
        ->and($template->fresh()->layout['a']['data']['button_custom_colour'])->toBe($value);
})->with(['#FFF', 'red', '#0B3D91;background:url(x)']);

it('lets a host set a button colour', function () {
    $data = [...buttonColourBase('button'), 'button_colour' => 'custom', 'button_custom_colour' => '#0B3D91'];

    $result = app(TemplateFormOperations::class)->apply(buttonColourState(), [['op' => 'add_block', 'position' => 1, 'type' => 'button', 'data' => $data]]);

    expect(array_values($result->state['layout'])[0]['data'])->toBe($data);
});

it('refuses a host button colour that is not valid', function (array $invalid) {
    expect(fn () => app(TemplateFormOperations::class)->apply(buttonColourState(), [['op' => 'add_block', 'position' => 1, 'type' => 'button', 'data' => [...buttonColourBase('button'), ...$invalid]]]))
        ->toThrow(InvalidTemplateOperation::class);
})->with([
    [['button_colour' => 'custom', 'button_custom_colour' => 'red']],
    [['button_colour' => 'custom', 'button_custom_colour' => "#0B3D91\n"]],
    [['button_colour' => 'custom']],
    [['button_colour' => 'pink']],
]);

it('applies the button colour rules to the hero and card blocks', function (string $type) {
    $apply = fn (array $extra) => app(TemplateFormOperations::class)->apply(
        buttonColourState(),
        [['op' => 'add_block', 'position' => 1, 'type' => $type, 'data' => [...buttonColourBase($type), ...$extra]]],
    );
    $valid = ['button_colour' => 'custom', 'button_custom_colour' => '#0B3D91'];

    expect(array_values($apply($valid)->state['layout'])[0]['data'])->toBe([...buttonColourBase($type), ...$valid])
        ->and(fn () => $apply(['button_colour' => 'pink']))->toThrow(InvalidTemplateOperation::class)
        ->and(fn () => $apply(['button_colour' => 'custom', 'button_custom_colour' => 'red']))->toThrow(InvalidTemplateOperation::class)
        ->and(fn () => $apply(['button_colour' => 'custom']))->toThrow(InvalidTemplateOperation::class);
})->with(['hero', 'card']);
