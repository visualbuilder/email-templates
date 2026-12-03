<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Visualbuilder\EmailTemplates\Mail\UserRegisteredEmail;
use Visualbuilder\EmailTemplates\Models\EmailTemplate;
use Visualbuilder\EmailTemplates\Models\EmailTemplateTheme;

beforeEach(function () {
    Cache::flush();
    Mail::fake();

    // Create a theme for the template
    $this->theme = EmailTemplateTheme::factory()->create([
        'is_default' => true,
    ]);
});

it('uses updated template content immediately after save', function () {
    // 1. Create an email template with original content
    $template = EmailTemplate::factory()->create([
        'key' => 'test-cache-invalidation',
        'language' => config('filament-email-templates.default_locale'),
        'subject' => 'Original Subject',
        'content' => '<p>Original Content</p>',
        'view' => 'default',
        'from' => ['email' => 'test@example.com', 'name' => 'Test'],
    ]);

    // 2. Retrieve the template (this will cache it)
    $cachedTemplate = EmailTemplate::findEmailByKey('test-cache-invalidation', config('filament-email-templates.default_locale'));
    expect($cachedTemplate->content)->toBe('<p>Original Content</p>');
    expect($cachedTemplate->subject)->toBe('Original Subject');

    // 3. Update the template content
    $template->update([
        'subject' => 'Updated Subject',
        'content' => '<p>Updated Content</p>',
    ]);

    // 4. Retrieve the template again - should get updated content, not cached
    $updatedTemplate = EmailTemplate::findEmailByKey('test-cache-invalidation', config('filament-email-templates.default_locale'));

    // 5. Assert the new template contains updated content immediately
    expect($updatedTemplate->content)->toBe('<p>Updated Content</p>');
    expect($updatedTemplate->subject)->toBe('Updated Subject');

    // 6. Verify database has the updated content
    $freshTemplate = EmailTemplate::where('key', 'test-cache-invalidation')->first();
    expect($freshTemplate->content)->toBe('<p>Updated Content</p>');
    expect($freshTemplate->subject)->toBe('Updated Subject');
});

it('clears cache when template is updated', function () {
    $template = EmailTemplate::factory()->create([
        'key' => 'cache-test',
        'language' => config('filament-email-templates.default_locale'),
        'content' => '<p>Original</p>',
        'view' => 'default',
        'from' => ['email' => 'test@example.com', 'name' => 'Test'],
    ]);

    // Cache the template
    EmailTemplate::findEmailByKey('cache-test', config('filament-email-templates.default_locale'));
    $cacheKey = "email_by_key_cache-test_" . config('filament-email-templates.default_locale') . "_none";

    // Verify cache exists
    expect(Cache::has($cacheKey))->toBeTrue();

    // Update the template (should clear cache)
    $template->update(['content' => '<p>Updated</p>']);

    // Verify cache was cleared
    expect(Cache::has($cacheKey))->toBeFalse();
});

it('clears cache when template is deleted', function () {
    $template = EmailTemplate::factory()->create([
        'key' => 'delete-test',
        'language' => config('filament-email-templates.default_locale'),
        'content' => '<p>Content</p>',
        'view' => 'default',
        'from' => ['email' => 'test@example.com', 'name' => 'Test'],
    ]);

    // Cache the template
    EmailTemplate::findEmailByKey('delete-test', config('filament-email-templates.default_locale'));
    $cacheKey = "email_by_key_delete-test_" . config('filament-email-templates.default_locale') . "_none";

    // Verify cache exists
    expect(Cache::has($cacheKey))->toBeTrue();

    // Delete the template (should clear cache)
    $template->delete();

    // Verify cache was cleared
    expect(Cache::has($cacheKey))->toBeFalse();
});

it('prevents race condition when template is updated and immediately retrieved', function () {
    // This test replicates NB-1574: sam's exact scenario where:
    // 1. User edits template in admin UI and saves
    // 2. User immediately refreshes wizard and clicks next
    // 3. Updated content should be visible, not cached old content

    $template = EmailTemplate::factory()->create([
        'key' => 'race-condition-test',
        'language' => config('filament-email-templates.default_locale'),
        'subject' => 'Test Subject',
        'content' => '<p>Original Content v1</p>',
        'view' => 'default',
        'from' => ['email' => 'test@example.com', 'name' => 'Test'],
    ]);

    // Step 1: User views wizard (this caches the template)
    $firstView = EmailTemplate::findEmailByKey('race-condition-test', config('filament-email-templates.default_locale'));
    expect($firstView->content)->toBe('<p>Original Content v1</p>');

    // Step 2: User edits template in admin and saves
    $template->update(['content' => '<p>Updated Content v2</p>']);

    // Step 3: User IMMEDIATELY refreshes and goes to wizard (within 1 second)
    // This simulates the race condition where cache clearing hasn't propagated yet
    $immediateView = EmailTemplate::findEmailByKey('race-condition-test', config('filament-email-templates.default_locale'));

    // CRITICAL: Must get updated content, not cached original
    expect($immediateView->content)->toBe('<p>Updated Content v2</p>')
        ->and($immediateView->content)->not->toBe('<p>Original Content v1</p>');

    // Step 4: Subsequent views should also get updated content
    $laterView = EmailTemplate::findEmailByKey('race-condition-test', config('filament-email-templates.default_locale'));
    expect($laterView->content)->toBe('<p>Updated Content v2</p>');
});

it('handles multiple rapid updates correctly', function () {
    // Tests scenario where admin makes multiple quick edits
    $template = EmailTemplate::factory()->create([
        'key' => 'rapid-updates-test',
        'language' => config('filament-email-templates.default_locale'),
        'content' => '<p>Version 1</p>',
        'view' => 'default',
        'from' => ['email' => 'test@example.com', 'name' => 'Test'],
    ]);

    // Initial cache
    EmailTemplate::findEmailByKey('rapid-updates-test', config('filament-email-templates.default_locale'));

    // Rapid updates (like admin fixing typos quickly)
    $template->update(['content' => '<p>Version 2</p>']);
    $v2 = EmailTemplate::findEmailByKey('rapid-updates-test', config('filament-email-templates.default_locale'));
    expect($v2->content)->toBe('<p>Version 2</p>');

    $template->update(['content' => '<p>Version 3</p>']);
    $v3 = EmailTemplate::findEmailByKey('rapid-updates-test', config('filament-email-templates.default_locale'));
    expect($v3->content)->toBe('<p>Version 3</p>');

    $template->update(['content' => '<p>Final Version</p>']);
    $final = EmailTemplate::findEmailByKey('rapid-updates-test', config('filament-email-templates.default_locale'));
    expect($final->content)->toBe('<p>Final Version</p>');
});

it('serves updated content to a lookup that fell back from another language', function () {
    $default = config('filament-email-templates.default_locale');

    $template = EmailTemplate::factory()->create([
        'key' => 'fallback-cache-invalidation',
        'language' => $default,
        'subject' => 'Original Subject',
        'content' => '<p>Original Content</p>',
        'view' => 'default',
        'from' => ['email' => 'test@example.com', 'name' => 'Test'],
    ]);

    // A lookup in a language with no template falls back to the default one
    // and is cached under the requested language.
    expect(EmailTemplate::findEmailByKey('fallback-cache-invalidation', 'xx')->content)->toBe('<p>Original Content</p>');

    $template->update(['content' => '<p>Updated Content</p>']);

    expect(EmailTemplate::findEmailByKey('fallback-cache-invalidation', 'xx')->content)->toBe('<p>Updated Content</p>');
});

/** Creates a template on the theme (or on no theme) and caches it through a send lookup; returns its cache key. */
function cacheTemplateOnTheme(string $key, ?EmailTemplateTheme $theme): string
{
    $language = config('filament-email-templates.default_locale');

    EmailTemplate::factory()->create([
        'key' => $key,
        'language' => $language,
        'view' => 'default',
        config('filament-email-templates.theme_table_name').'_id' => $theme?->id,
    ]);

    EmailTemplate::findEmailByKey($key, $language);
    $cacheKey = "email_by_key_{$key}_{$language}_none";
    expect(Cache::has($cacheKey))->toBeTrue();

    return $cacheKey;
}

it('clears the cached template when its theme is saved or deleted', function (string $change) {
    $theme = EmailTemplateTheme::factory()->create(['is_default' => false]);
    $cacheKey = cacheTemplateOnTheme('theme-change-test', $theme);

    $change === 'save' ? $theme->update(['name' => 'Renamed']) : $theme->delete();

    expect(Cache::has($cacheKey))->toBeFalse();
})->with(['save', 'delete']);

it('clears a cached template without a theme when any theme is saved', function () {
    $other = EmailTemplateTheme::factory()->create(['is_default' => false]);
    $cacheKey = cacheTemplateOnTheme('no-theme-test', null);

    $other->update(['name' => 'Renamed']);

    expect(Cache::has($cacheKey))->toBeFalse();
});

it('keeps the cache of a template on another theme', function () {
    $first = EmailTemplateTheme::factory()->create(['is_default' => false]);
    $second = EmailTemplateTheme::factory()->create(['is_default' => false]);
    $firstKey = cacheTemplateOnTheme('first-theme-test', $first);
    $secondKey = cacheTemplateOnTheme('second-theme-test', $second);

    $first->update(['name' => 'Renamed']);

    expect(Cache::has($firstKey))->toBeFalse()
        ->and(Cache::has($secondKey))->toBeTrue();
});
