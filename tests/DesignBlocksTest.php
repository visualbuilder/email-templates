<?php

use Visualbuilder\EmailTemplates\Layout\EmailLayoutRenderer;

function blockRenderer(): EmailLayoutRenderer
{
    return app(EmailLayoutRenderer::class)->withTheme([
        'header_bg_color' => '#5B34FF',
        'body_bg_color' => '#FFFFFF',
        'content_bg_color' => '#FFFFFF',
        'callout_bg_color' => '#D8CDFF',
        'callout_color' => '#1A1A1A',
        'button_bg_color' => '#5B34FF',
        'button_color' => '#FFFFFF',
        'body_color' => '#1A1A1A',
        'anchor_color' => '#5B34FF',
        'radius' => 16,
    ]);
}

function balanced(string $html): bool
{
    return substr_count($html, '<table') === substr_count($html, '</table>')
        && substr_count($html, '<tr') === substr_count($html, '</tr>')
        && substr_count($html, '<td') === substr_count($html, '</td>');
}

it('renders three columns at a third of the content width each, with label, heading, text and link', function () {
    config(['filament-email-templates.content_width' => 600]);

    $html = blockRenderer()->renderBlock('columns', ['kicker_style' => 'large', 'items' => [
        ['kicker' => '1', 'heading' => 'Scope', 'text' => 'We agree the brief.', 'link_label' => 'Read more', 'link_url' => 'https://example.com/scope'],
        ['kicker' => '2', 'heading' => 'Deliver', 'text' => 'Two sessions.'],
        ['kicker' => '3', 'heading' => 'Embed', 'text' => 'A follow up.', 'link_label' => 'Bad', 'link_url' => 'javascript:alert(1)'],
    ]], null);

    expect($html)->toContain('max-width: 186px')
        ->toContain('Scope')->toContain('Deliver')->toContain('Embed')
        ->toContain('font-size: 40px')
        ->toContain('href="https://example.com/scope"')
        ->not->toContain('javascript:')
        ->not->toContain('>Bad<')
        ->and(substr_count($html, '<h3'))->toBe(3)
        ->and(balanced($html))->toBeTrue();
});

it('draws at most three columns and survives stored data that is not a list', function () {
    $item = ['heading' => 'One'];

    expect(substr_count(blockRenderer()->renderBlock('columns', ['items' => [$item, $item, $item, $item, 'junk']], null), '<h3'))->toBe(3)
        ->and(balanced(blockRenderer()->renderBlock('columns', ['items' => 'junk'], null)))->toBeTrue();
});

it('renders a quote on a rounded callout panel with who said it', function () {
    $html = blockRenderer()->renderBlock('pull_quote', ['quote' => 'It changed <how> we work.', 'name' => 'A. Manager', 'role' => 'Head of People'], null);

    expect($html)->toContain('bgcolor="#D8CDFF"')
        ->toContain('border-radius: 16px')
        ->toContain('It changed &lt;how&gt; we work.')
        ->toContain('<strong>A. Manager</strong>')
        ->toContain('Head of People')
        ->and(balanced($html))->toBeTrue();
});

it('renders a card with its button, and without one when the link is not a web address', function () {
    $card = ['heading' => 'Need a hand?', 'text' => 'Reply to this email.', 'button_label' => 'Contact us'];

    $withButton = blockRenderer()->renderBlock('card', [...$card, 'button_url' => 'https://example.com/contact'], null);
    $without = blockRenderer()->renderBlock('card', [...$card, 'button_url' => 'javascript:alert(1)'], null);

    expect($withButton)->toContain('Need a hand?')
        ->toContain('href="https://example.com/contact"')
        ->toContain('bgcolor="#D8CDFF"')
        ->and($without)->not->toContain('javascript:')->not->toContain('Contact us')
        ->and(balanced($withButton))->toBeTrue();
});

it('keeps a card readable on a band of its own panel colour', function () {
    $html = blockRenderer()->renderBlock('card', ['heading' => 'On the callout band', 'band' => 'callout'], null);

    // The band is the callout colour, so the panel takes a contrasting colour.
    expect($html)->toContain('bgcolor="#D8CDFF"')->toContain('bgcolor="#FFFFFF"');
});

it('renders a dated list with a tile per entry and only web links', function () {
    $html = blockRenderer()->renderBlock('event_list', ['heading' => 'Coming up', 'items' => [
        ['day' => '14', 'month' => 'Jan', 'title' => 'Open session', 'text' => 'Online, 10am', 'link_label' => 'Book', 'link_url' => 'https://example.com/book'],
        ['day' => '02', 'month' => 'Feb', 'title' => 'Managers <forum>', 'link_label' => 'Bad', 'link_url' => 'data:text/html,x'],
    ]], null);

    expect($html)->toContain('Coming up')
        ->toContain('>14<')->toContain('>Jan<')
        ->toContain('Managers &lt;forum&gt;')
        ->toContain('href="https://example.com/book"')
        ->not->toContain('data:text')
        ->and(balanced($html))->toBeTrue();
});
