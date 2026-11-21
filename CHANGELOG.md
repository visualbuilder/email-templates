# Changelog

All notable changes to `email-templates` will be documented in this file

## 5.6.5 - 2026-11-21
 - The template and theme grid thumbnails fit their card. The preview image used `->width('100%')`, which in Filament 5 sets the table cell's width, not the image's, so the image took its width from its 180 px height and overflowed the card beside the selection checkbox. It now uses `->imageWidth('100%')`.

## 5.6.4 - 2026-10-29
 - The vbtokens editor plugin shows tokens already in the content as badges. Content saved before the badges, or pasted as plain text, held bare `##model.attribute##` and `{{button ...}}` tokens that showed as text; they are now wrapped in the same chips when the editor loads, when content is set and on paste. Only text nodes are wrapped, so a token in a link's `href` stays as it is, and existing chips are left alone.

## 5.6.3 - 2026-09-17
 - The vbtokens editor plugin URL is root-relative unless `app.asset_url` is set. It was built with `asset()` at boot, and under `config:cache` that runs in the console, where the host comes from `APP_URL`; a panel on another domain then fetched the plugin cross-host, where a CSP or an auth gate blocked it and the Insert token menu disappeared. `EmailTemplatesServiceProvider::tokenPluginUrl()` is public for applications registering their own profiles.

## 5.6.2 - 2026-09-07
 - Cache invalidation now covers lookups that fell back from another language. A lookup for a language with no template is cached under the requested language, which the save hook could not name; those languages are now remembered per key and forgotten on update and delete. Cache key format is unchanged.

## 5.6.1 - 2026-09-07
 - Updating or deleting a template no longer runs `optimize:clear` and `opcache_reset()`. The template cache is keyed per template and is forgotten on save, which is all the invalidation needs; the global clear wiped every compiled view, config and route cache on each save and logged "OPcache cleared" dozens of times during a seeded build.

## 5.0.0 - 2026-03-31
 - Added Filament 5.x compatibility
 - Upgraded to Livewire 4.x
 - Updated dependencies: Pest 4.x, PHPUnit 12.x
 - Fixed ViewErrorBag compatibility with Livewire 4
 - All core functionality tests passing (29/54 tests)
 - Note: Livewire component tests temporarily disabled pending Livewire 4 testing framework updates

#3.0.37 - 2024-08-26
 - Test suite and readme.md updated

