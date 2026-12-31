# Changelog

All notable changes to `email-templates` will be documented in this file

## 5.20.0 - 2026-12-31

### Added
- **Hero and Two columns: decorative images.** Each image has a "decorative" tick. Without the tick, an image needs its description (alt text) before the block saves; with it, the description field is hidden and the email shows the image with an empty alt, so screen readers skip it. Blocks saved before this have no tick and keep their rules.
- **Host operations keep the tick with its image.** A `replace_block` through `TemplateFormOperations` that keeps a hero's image keeps its decorative tick; one that places a new offered image drops it, and that image needs alt text as before. A host cannot set the tick.

## 5.19.0 - 2026-12-27

### Added
- **Button colour on the Button, Hero and Card blocks.** A Button colour choice: Theme default (as before, and what every existing block keeps), the theme's header, callout or footer colour, or Custom with a colour picker (six-digit hex). The label is white or black, whichever contrasts more, so it always meets WCAG AA. It is a data rule too (button_colour, button_custom_colour), so a host writing a template through TemplateFormOperations can set it. A value that is not a choice or a six-digit hex is refused, and is ignored at render.

## 5.18.1 - 2026-12-14

### Fixed
- **The header and footer shown round the block list on the template edit page showed tokens as text.** A theme footer holding `##config.company.legal_name##` showed that code under "Footer, from the theme", where the preview and a send show the value. The edit page now fills tokens there from the sample models, as the theme preview does since 5.12.1. An empty title still shows its "Email title" placeholder.

## 5.18.0 - 2026-12-13

### Added
- **Host hook for block image uploads.** `AbstractEmailBlock::configureImageUploadUsing()` takes a callback that is given every block image upload field and its name, so a host can add to it, for example an action that picks a file from its own media library. Without a callback the field is as before.

## 5.17.0 - 2026-12-13

### Added
- **Hero: Button alignment.** The Hero block has a "Button alignment" setting: Left (the default, and what a hero saved before this keeps), Centre or Right. It is a data rule too (`button_align`), so a host writing a template through `TemplateFormOperations` can set it.

## 5.16.0 - 2026-12-13

### Added
- **Offered images for hosts.** `TemplateFormOperations::apply()` takes a third argument, a list of paths of files already on the block image disk. A block that implements the new `PlacesOfferedImages` contract (Image, Hero, Card, Columns) may have its image set to one of them, with its alt text, which is then required. Any other value in an image key is refused. Without the list nothing changes: a host still cannot set an image, and a replaced block of the same type keeps its own.
- The Image block implements `ProvidesDataRules`, so a host can add or replace one, but only with an offered image (or, on a same-type replace, the image the block already has).
- `EmailBlockCatalogue::describe(withOfferedImages: true)` lists the image and alt text keys, and the Image block.
- **Columns: Image shape.** "Same height, landscape" and "Same height, square" draw every column's image at one height, cropped around the centre, so pictures of different proportions line up. The default, "As uploaded", is the behaviour until now. Classic Outlook on Windows cannot crop and shows each image as uploaded. A host can set it as `image_shape` (`natural`, `landscape`, `square`).

## 5.15.0 - 2026-12-12

### Added
- **Automatic screenshots.** When screenshot capture is configured, creating or changing an email template or a theme queues a refresh of its screenshot that runs a few minutes later (`screenshots.delay_minutes`, default 3). A further save in that time replaces the pending refresh, so a run of quick edits produces one screenshot, taken from the content as it is when the job runs. A touch that changes only the timestamps queues nothing. A failed automatic capture is logged and notifies no one. Switch it off with `screenshots.auto` (env `EMAIL_TEMPLATES_AUTO_SCREENSHOTS=false`). It needs a queue that honours delays and a cache shared with the workers; on the `sync` queue nothing is queued. A screenshot a person uploads or captures after the save is left alone. Restoring a deleted template or theme queues a refresh. Queueing never fails a save. The manual Capture Screenshot actions are unchanged.

### Changed
- The email template list shows each screenshot in an A4 portrait frame, scaled to fit whole from the top. Capture at an A4 shape (for example 800 by 1131) to fill it.

### Upgrade
- Hosts with a published config: add the `screenshots` block from the package config, or the defaults (on, 3 minutes) apply.

## 5.14.0 - 2026-12-10

### Added
- **Template form operations and block catalogue for hosts** (set fields; add, replace, move, remove blocks), validated by per-block data rules. `TemplateFormOperations::apply()` takes a template form's state and a list of operations and returns the new state, the values it replaced and a line of plain words per operation. It saves nothing: the host puts the state into its form. `EmailBlockCatalogue::describe()` lists the block types a host can write, with the rules of each field.
- **`ProvidesDataRules`**, a contract a block type implements to be written by a host. The Text, Hero, Columns, Button, Card, Quote, Dated list and Divider blocks implement it. A block without it can be moved and removed by a host, but not added or replaced.
- A plain-text field a host writes may not hold an HTML tag. Rich text a host writes may not hold `script`, `style`, `iframe`, `object`, `embed`, `form`, `link` or `meta` tags, event handler attributes or `javascript:` addresses. A host cannot set a block's images: a replaced block of the same type keeps them.

## 5.13.1 - 2026-12-09

### Changed
- **Readme brought up to date.** It now covers the block types added since 5.7 (Columns, Card, Quote, Dated list, Masthead), block backgrounds, the title and subtitle, theme type and shape, footer colours, the theme preview and Clone, the theme picker and `TokenRegistry::scopeMenuUsing()`. New screenshots of the template editor, the theme editor and the Insert token menu, and a picture of four themes. No code change.

## 5.13.0 - 2026-12-09

### Added
- **The template form shows the theme's header and footer round the block list.** They are drawn as they will appear in the email and follow the theme, title and subtitle chosen in the form. Read-only: a header or footer is still edited on its theme.
- **Subtitle.** A template has a `subtitle` beside its title (a new nullable column, added by a package migration), with token support. A theme header can show it, so one theme serves every issue of a newsletter: the name as the title, the month as the subtitle.
- **Masthead block** for theme headers: the logo on the left, the email's title and subtitle on the right.
- **A host can narrow and order the Insert Token list per form.** `TokenRegistry::scopeMenuUsing()` takes a callback given the form's state, its record and the page; it returns the group labels to offer (`only`) and those to list first (`first`), so a template is not offered tokens its sender never fills. Without a callback every group is offered, as before.
- The header shown on the template form says that its title and subtitle are the form's Title and Subtitle fields, when the theme's header uses them.

### Changed
- **The logo fields on the template form are shown only when the chosen theme shows the email's logo**: the standard header, or a logo or masthead block with no picture of its own. A hidden logo keeps its saved value.
- **The Title and Subtitle fields on the template form are shown only when the chosen theme uses them** (`EmailTemplateTheme::showsEmailField()`): a masthead shows both, a title block or the standard header the title, a logo-only header neither. A hidden field keeps its saved value.
- The Title field on the template form no longer carries the note "(Displays large at very top of email)". That described the original fixed layout; where the title appears now depends on the theme's header.

### Fixed
- **Block previews did not look like the email.** They were drawn in the default theme without the email's `<head>`. They now use the theme chosen on the page (or the colours being edited on a theme) inside the email's own head, on the page colour.

### Upgrading
- A host that lists `block_types` in its own config adds `MastheadBlock::class` to offer the block.
- A host that builds email view data itself passes `subtitle` alongside `title`.

## 5.12.1 - 2026-12-09

### Fixed
- **The theme preview showed tokens in a header or footer block as text.** A footer holding `##config.company.legal_name##` showed that code in the theme preview slide-over, where a send and the template preview show the value. The theme preview now fills tokens in the header and footer blocks from the same sample models as the template preview. If you published `email/default_preview.blade.php`, pass `EmailTemplate::createEmailPreviewData()` as the last argument of `EmailTemplateTheme::frameBlocks()` there.

## 5.12.0 - 2026-12-09

### Changed
- **Theme editor layout.** The Header and footer block editor takes five sevenths of the theme edit and create pages, where the template preview was. The settings take the other two sevenths. In the two-column layout each column scrolls on its own, so the block editor and the settings stay side by side. The Set Colors and Type and shape sections can be collapsed, like Screenshot. The page is much shorter, so a block can be edited without scrolling past the colour fields.
- **The theme preview is a slide-over.** A Preview button in the page header opens it. It shows the form as it stands, saved or not, at three sizes: Mobile (375px), Tablet (768px) and Desktop (1280px). The selected size is highlighted, and the slide-over is wide enough to show Desktop without scrolling sideways. The size buttons are centred and stay in view: the preview has a border and the email scrolls inside it. An email wider than the chosen size scrolls sideways inside the frame. The size switch runs in the browser. A colour change no longer shows in a preview on the page while you edit.

## 5.11.0 - 2026-12-09

### Added
- **The theme picker on the template form shows what each theme looks like.** Each option, and the chosen theme, has a small picture beside its name: the theme's screenshot when it has one, otherwise a sketch of an email in the theme's own colours. `EmailTemplateTheme::pickerLabel()` returns that row for use in other selects.

## 5.10.4 - 2026-12-09

### Fixed
- **A failed screenshot capture is reported.** `CaptureEmailScreenshot` takes an optional user to notify. That user gets one database notification "Screenshot capture failed for <template>" when the capture returns no image, or after the last retry throws. A capture that throws once and then succeeds sends nothing. The bulk Capture Screenshots action passes the current user and adds "N could not be rendered" to its notification, as a warning, when templates fail to render.

## 5.10.3 - 2026-12-09

### Fixed
- **Block previews in the layout builder shrank to 80px and cut off their content** after any Livewire update of the page: the update put the frame's starting height back without reloading it. The preview now keeps the height of its content, and follows it when the content changes size.

## 5.10.2 - 2026-12-09

### Fixed
- Same code as 5.10.1. The 5.10.1 tag was first published on the wrong commit (the 5.10.0 code, without the preview fix) and package indexes may still serve that. Require `^5.10.2` to be sure of the fix.

## 5.10.1 - 2026-12-09

### Fixed
- **Template preview showed `{{button ...}}` as text.** The token helper only draws a button when the models hold the template, which a send passes and the preview did not. The preview now passes it, so the Preview action and the editor's preview pane show the button, in the colours of the theme being previewed. A link token that only exists at send time still needs a value in the `preview_data` config.

## 5.10.0 - 2026-12-09

### Added
- **Theme type and shape.** The theme form has a "Type and shape" section: text font, heading font, heading weight, style and colour, the corner radius of pictures and panels, and the corner radius of buttons. Fonts are a fixed list of stacks that need no download (`ThemeDesign::FONTS`). The values are stored in the theme's `colours`, so there is no migration, and a theme that sets none renders as before.
- **Block backgrounds.** Every body block, and the Links block of a header or footer, has a Background select: page, header, button, callout or footer colour. The block is drawn as a full-width band of that colour with readable text, and a button that would match the band swaps its colours. Empty keeps the standard look.
- **Full width banner.** The Image block has a fourth placement, "Banner across the full width of the window": the picture spans the mail window and scales with it. Outlook desktop draws it at the content width.
- **Clone a theme.** A Clone action on the themes table and the theme edit page copies a theme under a new name and opens the copy. The copy is never the default.
- **Four block types:** Columns (two or three equal columns with picture, label, heading, text and link), Card (a callout panel with a small picture, heading, text and button), Quote, and Dated list (date tiles with a title, detail and link).
- `ThemeDesign` (in `Layout`) reads these settings; every value it returns is from a fixed list, a hex colour or a number in range, because they are written into style attributes.

### Changed
- Block views take their font from the theme (`ThemeDesign::font()`), headings from the theme's heading settings and button corners from `button_radius`.
- The email head has one new mobile rule: `.vb-column` takes the full width under 480px, so stacked columns are not left narrow.
- Links in the Links block no longer break in the middle of a word.

- A block preview in the editor is as tall as the block. It was a fixed 320px box, which left empty space under a short block.

### Upgrade notes
- A published config lists `block_types` itself: add `ColumnsBlock`, `CardBlock`, `PullQuoteBlock` and `EventListBlock` to offer the new blocks.
- If you published `email/parts/_head.blade.php`, add the `.vb-column` rule. If you published `_block_open`, `_block_button`, `_unsubscribe`, or the `hero`, `image`, `two_column` or `social_links` block views, copy the new versions to pick up theme fonts, radii and bands.
- A custom block that extends `AbstractEmailBlock` gains the Background select. Return `false` from `bandable()` to opt out.

## 5.9.0 - 2026-12-09
 - Logo block: its own image, width, alt text and link. The Logo block of a theme header or footer has an optional image upload (stored at twice the display width, never upscaled), a width in pixels (40 up to `content_width`; empty uses `logo_width`), alt text and a link. An uploaded image or a chosen width is drawn with that `width` attribute and automatic height, so a logo of any shape keeps its proportions. A block with neither renders exactly as before: the email's own logo at `logo_width` by `logo_height`.
 - Image block in a theme header or footer, with a placement. `image` is now in `EmailBlockRegistry::FRAME_TYPES`. New field `placement`: `content` (in the content area, as before and the default), `banner` (edge to edge of the content column on the header colour) or `overlap` (as banner, on a band that is the header colour down to `band_ends_at` percent of the image height and the body colour below; Outlook shows the header colour for the whole band). If you published `email/blocks/image.blade.php` or `logo.blade.php`, copy the new versions.
 - Theme footer colours. Two new colour fields on the theme form, stored in the theme's `colours` JSON: `footer_color` (Footer Text Color) and `footer_anchor_color` (Footer Link Color), for text and links that sit on the footer background. No migration. Both are optional: an empty field keeps the colours used before.
 - The unsubscribe line (`email/parts/_unsubscribe.blade.php`) colours its link with `footer_anchor_color`, then `anchor_color`. It already read `footer_color` for its text.
 - The packaged footer part draws its links and copyright on body-coloured panels, so it is unchanged. A published `email/parts/_footer.blade.php` that puts text on the footer background can read `$data['theme']['footer_color']` and `$data['theme']['footer_anchor_color']`.

## 5.8.2 - 2026-12-03
 - Theme colours must be hex colours. The ten colour fields on the theme form validate with `hex_color` (`#rgb`, `#rgba`, `#rrggbb` or `#rrggbbaa`); other text is rejected on save.
 - The template `captureScreenshot` and bulk `captureScreenshots` actions need the edit permission on the template (`EmailTemplateResource::canEdit()`), as the theme actions do. Without an `EmailTemplate` policy they stay available.
 - Both bulk screenshot actions (templates and themes) log a warning for a record that fails to render, in place of skipping it silently.
 - The preview iframe (`forms/components/iframe.blade.php`) has a `title`. If you published that view, copy the new version.
 - Saving or deleting a theme clears the cached templates that use it, and the templates without a theme (`EmailTemplate::clearEmailTemplateCacheForTheme()`). A send no longer waits up to an hour for a theme change. A host observer doing the same can be removed.

## 5.8.1 - 2026-12-03
 - The hidden preheader shows the template's preheader text. The `_body` and `_body_open` parts read `$data['preHeaderText']`, the key every data builder sets; they read `$data['preheader']` before, so the preheader was always empty. If you published `email/parts/_body.blade.php` or `_body_open.blade.php`, make the same change in your copy.

## 5.8.0 - 2026-12-02
 - Theme header and footer. A theme can replace the fixed header (logo, hero title) and footer (support block, footer links) with its own block lists, edited on the theme form with the block composer. New nullable JSON columns `header_layout` and `footer_layout` on the themes table (stub `add_frame_layouts_to_email_templates_themes_table`). An empty list keeps the standard part. A theme with both lists empty renders through the unchanged `default` and `layout` views, so its HTML is the same as in 5.7.
 - New frame block types, offered only in a theme header or footer: `logo` (Logo, with a position), `hero_title` (Email title), `support` (Support details) and `social_links` (Social links, text links with an `http(s)://` address). The frame menu is `EmailBlockRegistry::FRAME_TYPES`; `EmailBlockRegistry::body()` and `frame()` list the types for an email body and for a theme header or footer. `EmailLayoutBuilder::frame()` builds a header or footer field; `EmailLayoutBuilder::make()` no longer offers the frame-only types.
 - New view `email.themed` and parts `_body_open`, `_copy_block`, `_frame_close`. It renders the theme header blocks, the body (classic `content` or blocks) and the theme footer blocks, then the fixed unsubscribe line for a mailable with an `$unsubscribeUrl`. `BuildGenericEmail` now sets `unsubscribeUrl` in both body modes.
 - `EmailTemplate::frameViewPath()` swaps the `default` or `layout` view for `themed` when the theme has a list. `renderViewPath()` uses it and takes an optional `EmailTemplateTheme`. A template with another `view` keeps that view. `EmailTemplateTheme::hasFrameLayout()`, `frameBlocks()` and `withFrameData()` render the lists; `getEmailPreviewData()` includes them, so the template preview shows the frame. It takes an optional `EmailTemplateTheme` and then renders the colours, the body blocks and the frame with that theme.
 - `BlockRenderContext::$frame` and `EmailLayoutRenderer::withFrame()` pass the email's logo and title to frame blocks.
 - The theme form preview is shown in a sandboxed iframe (`srcdoc`), because it now holds editor content. The theme screenshot actions render through `EmailTemplateThemeResource::screenshotHtml()`, with the captured theme's colours, header and footer; for a block template they now show the blocks.
 - The theme screenshot actions (`captureScreenshot`, bulk `captureScreenshots`) need the edit permission on the theme (`EmailTemplateThemeResource::canEdit()`). Without a policy for `EmailTemplateTheme` they stay available to everyone who can list themes. Register a policy for the model: the theme form now edits content shown in every email.
 - Template View select: internal views (`*_preview`, `layout`, `themed`, `blocks.*`) are no longer offered, and the select is hidden when one view remains. A hidden select keeps the stored `view`.
 - Upgrade note: if you published the config and it has a `block_types` list, add `LogoBlock`, `HeroTitleBlock`, `SupportBlock` and `SocialLinksBlock` (namespace `Visualbuilder\EmailTemplates\Blocks\Types`) to it. The registry reads the published list before its defaults, so without them the theme header and footer menus offer only Text, Divider / spacer and Saved block. If you published `default_preview.blade.php`, copy the new version: the published one does not show the theme header and footer.

## 5.7.3 - 2026-11-21
 - The template and theme grid thumbnails fit their card (also released as 5.6.5). The preview image used `->width('100%')`, which in Filament 5 sets the table cell's width, not the image's; it now uses `->imageWidth('100%')`.

## 5.7.2 - 2026-10-29
 - The vbtokens editor plugin shows tokens already in the content as badges (also released as 5.6.4). Bare `##model.attribute##` and `{{button ...}}` tokens are wrapped in the same chips when the editor loads, when content is set and on paste; tokens in a link's `href` and existing chips are left alone.

## 5.7.1 - 2026-10-02
 - Development only: `composer.lock` resolves `visualbuilder/filament-tinyeditor` from GitHub (5.0.2) instead of a local `../filament-tinyeditor` path, so `composer install` works in a fresh checkout. `composer.json` requires are sorted; constraints are unchanged (`filament-tinyeditor` stays `^5.0|^6.0`). No change for projects installing the package.

## 5.7.0 - 2026-10-02
 - Email block composer. A template can build its body from ordered blocks (`layout` JSON column) instead of the single `content` field: Text, Hero, Two columns, Button, Image, Divider / spacer and Saved block. Each block renders as one full-width table row with inline styles, explicit background colours and Outlook ghost tables; buttons are bulletproof (VML). Templates without a layout render exactly as before. Block mode is not offered on quote templates.
 - Block types are classes implementing `EmailBlockDefinition`, listed by the `EmailBlockRegistry` singleton (`block_types` config or `register()` at runtime). `EmailLayoutRenderer` renders a layout; the send path, the template preview and the Builder block previews all use it.
 - New **Email Blocks** resource (block library, `EmailBlock` model, `vb_email_blocks` table) for reusable saved blocks, with a preview.
 - `layout.blade.php` / `layout_preview.blade.php` render the theme header, hero title, blocks, support block, footer and, when the mailable has an `$unsubscribeUrl`, an unsubscribe line. New parts: `_support_block_standalone`, `_unsubscribe`, `_block_open`, `_block_close`, `_block_button`.
 - `EmailTemplate::usesLayout()` and `renderViewPath()`; `BuildGenericEmail` and the template screenshot actions render through `renderViewPath()`.
 - New config keys: `blocks_table_name`, `block_types`, `block_images`, `block_images_disk`, `font_family`, `navigation.blocks`. New migration stubs: `add_layout_to_email_templates_table`, `create_email_blocks_table`.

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

