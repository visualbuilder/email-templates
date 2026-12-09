<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Visualbuilder\EmailTemplates\Models\EmailTemplateTheme;

it('sketches a theme with no screenshot in its own colours, beside its name', function () {
    $theme = EmailTemplateTheme::factory()->create([
        'name' => 'Spring <b>sale</b>',
        'colours' => ['header_bg_color' => '#112233', 'body_bg_color' => '#445566', 'content_bg_color' => '#778899', 'button_bg_color' => '#AABBCC', 'footer_bg_color' => '#DDEEFF'],
    ]);

    $label = $theme->pickerLabel();

    expect($label)
        ->toContain('#112233')->toContain('#445566')->toContain('#778899')->toContain('#AABBCC')->toContain('#DDEEFF')
        ->toContain('Spring &lt;b&gt;sale&lt;/b&gt;')
        ->not->toContain('<b>sale</b>')
        ->not->toContain('<img');
});

it('never puts a stored colour that is not a hex colour into the picker label', function () {
    $theme = EmailTemplateTheme::factory()->create([
        'colours' => ['header_bg_color' => 'red;" onmouseover="alert(1)', 'footer_bg_color' => '#00ff00'],
    ]);

    expect($theme->pickerLabel())
        ->not->toContain('onmouseover')
        ->toContain('#00ff00');
});

it('shows the screenshot of a theme that has one', function () {
    Storage::fake('public');
    config(['media-library.disk_name' => 'public']);

    $theme = EmailTemplateTheme::factory()->create(['name' => 'Captured']);
    $theme->addMedia(UploadedFile::fake()->image('shot.png', 400, 600))->toMediaCollection('screenshot');

    $label = $theme->refresh()->pickerLabel();

    expect($label)
        ->toContain('<img src="')
        ->toContain('object-position: top')
        ->toContain('Captured');
});
