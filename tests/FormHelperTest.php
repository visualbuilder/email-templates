<?php

use Illuminate\Support\Facades\File;
use Visualbuilder\EmailTemplates\Helpers\FormHelper;
use Visualbuilder\EmailTemplates\Models\EmailTemplate;
use Visualbuilder\EmailTemplates\Resources\EmailTemplateThemeResource;

it('recursively collects blade views and ignores underscore directories', function () {
    $baseDir = base_path('tests/tmp/views');

    File::deleteDirectory($baseDir);

    // create nested directories
    File::ensureDirectoryExists($baseDir.'/sub/nested', 0755, true);
    File::ensureDirectoryExists($baseDir.'/_ignored');
    File::ensureDirectoryExists($baseDir.'/sub/_private');

    // create files
    File::put($baseDir.'/welcome.blade.php', '');
    File::put($baseDir.'/_hidden.blade.php', '');
    File::put($baseDir.'/sub/alpha.blade.php', '');
    File::put($baseDir.'/sub/nested/detail.blade.php', '');
    File::put($baseDir.'/_ignored/hidden.blade.php', '');
    File::put($baseDir.'/sub/_private/secret.blade.php', '');

    // access private method
    $method = new ReflectionMethod(FormHelper::class, 'getFiles');
    $method->setAccessible(true);
    $files = $method->invoke(null, $baseDir, $baseDir);

    expect($files)->toEqualCanonicalizing([
        'welcome',
        'sub.alpha',
        'sub.nested.detail',
    ]);

    File::deleteDirectory($baseDir);
});

it('offers only frame views in the template view options', function () {
    expect((new FormHelper)->getTemplateViewOptions())->toBe(['default' => 'default']);
});

it('hides the theme modal preview view from the template view options', function () {
    expect(view()->exists('vb-email-templates::email.theme_modal_preview'))->toBeTrue()
        ->and(view()->exists('vb-email-templates::email.theme_preview_modal'))->toBeFalse()
        ->and((new FormHelper)->getTemplateViewOptions())
        ->not->toHaveKey('theme_modal_preview')
        ->not->toHaveKey('theme_preview_modal');
});

it('clamps the custom preview width between 320 and 1600 in the theme modal preview view', function () {
    EmailTemplate::factory()->create();
    $this->makeTheme();

    $html = view('vb-email-templates::email.theme_modal_preview', ['data' => EmailTemplateThemeResource::getPreviewData()])->render();

    expect($html)->toContain('Math.min(1600, Math.max(320');
});
