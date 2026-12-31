# Email Template Editor for Filament

[![Latest Version on Packagist](https://img.shields.io/packagist/v/visualbuilder/email-templates.svg?style=flat-square)](https://packagist.org/packages/visualbuilder/email-templates)
![Packagist Downloads](https://img.shields.io/packagist/dt/visualbuilder/email-templates)
[![run-tests](https://github.com/visualbuilder/email-templates/actions/workflows/run-tests.yml/badge.svg)](https://github.com/visualbuilder/email-templates/actions/workflows/run-tests.yml)
![GitHub last commit](https://img.shields.io/github/last-commit/visualbuilder/email-templates)


![Email Preview](https://raw.githubusercontent.com/visualbuilder/email-templates/5.x/media/social-card.jpg)


### Why businesses and applications should use Email Templates

- **Time-saving**: Email templates eliminate the need to create emails from scratch, saving valuable time and effort.
- **Customisability**: Quick editing capabilities enable employees to personalise the content of the templates while
  maintaining a professional appearance.
- **Consistent branding**: Templates ensure that all emails adhere to the brand's guidelines, reinforcing brand
  recognition and professionalism.
- **Professional appearance**: Well-designed templates provide a polished and consistent look, enhancing the business's
  credibility and reputation.
- **Streamlined communication**: Prompt and efficient communication.
- **Flexibility**: Templates can be adapted for various purposes, such as promotional emails, customer support
  responses, newsletters, and more.
- **Easy updates**: Templates can be easily modified to reflect changes in offers, policies, or design elements,
  ensuring that communication remains current and aligned with business objectives.
- **Standardisation**: Templates enforce a standardized structure and format for emails, reducing errors and improving
  clarity in communication.
- **Scalability**: Email templates facilitate consistent messaging even as the business grows, ensuring a cohesive
  customer experience across all interactions.
- **Improved productivity**: With quick access to templates, employees can focus more on core tasks, increasing overall
  productivity within the business.

### This package provides:-

- Content management for email templates allowing authorised users to edit email template content in the admin.
- Templates can include model attribute tokens or config values which will be replaced, eg ##user.name## or
  ##config.app.name##
- Templates can be saved with different locales for multi-lingual capability.
- A generic method for quickly creating mail classes to speed up adding new templates and faster automation
  possiblities.
- Theme editor - Set your own colours, fonts and corner shapes, and apply a theme to specific templates.
- Block editor - Build an email body from blocks (hero, columns, cards, quotes, dated lists, buttons, images) in place
  of one rich text field, with a preview of each block as it will look in the email.
- Theme header and footer - A theme can own the frame round every email that uses it: logo or masthead, banner image,
  links and legal text.
- Insert token menu - Authors pick tokens from a menu or type `##` to search, so no token name has to be remembered.
- Previews at mobile, tablet and desktop widths, and optional screenshots of each theme and template.

We use the standard Laravel mail sending capability, the package simply allows content editing and faster adding of new
template Classes

### Themes and blocks

One set of blocks, four themes. Each email below is built in the block editor; the header, footer, colours, fonts and
corner shapes come from its theme.

![Four emails built from blocks, each in a different theme](https://raw.githubusercontent.com/visualbuilder/email-templates/5.x/media/ThemeShowcase.png)

### Theme Editor
![Email Preview](https://raw.githubusercontent.com/visualbuilder/email-templates/5.x/media/ThemeEditor.jpg)

### Email Template Editor

Edit email content in the admin. Build the body from blocks, each shown as it will look in the email, inside the
header and footer of the chosen theme. Use tokens to inject model or config content.

![Email Preview](https://raw.githubusercontent.com/visualbuilder/email-templates/5.x/media/EmailEditor.png)


## Version Compatibility

| Package Version | Filament | Laravel | PHP |
|-----------------|----------|---------|-----|
| 5.x | 5.x | 11.x, 12.x, 13.x | 8.2+ |
| 4.x | 4.x | 10.x, 11.x | 8.2+ |
| 3.x | 3.x | 10.x, 11.x | 8.1+ |

## Multitenancy

This package supports Filament's built-in multi-tenancy. When enabled, tenants can customise their own email templates while falling back to global system templates.

### Enabling Multitenancy

#### Via Config

In `config/filament-email-templates.php`:

```php
'multitenancy' => [
    'enabled' => true,
    'tenant_model' => App\Models\Team::class,
    // Optional - derived automatically from tenant model if not set:
    // 'tenant_foreign_key' => 'team_id',
    // 'ownership_relationship' => 'team',
],
```

#### Via Plugin (Panel Provider)

```php
use Visualbuilder\EmailTemplates\EmailTemplatesPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        ->plugins([
            EmailTemplatesPlugin::make()
                ->multitenancy()
                ->tenantModel(Team::class),
        ]);
}
```

### Running the Migration

After enabling multitenancy, publish and run the migration to add the tenant column:

```bash
php artisan migrate
```

The migration adds a nullable tenant foreign key to both the `vb_email_templates` and `vb_email_templates_themes` tables.

### How It Works

**Template Fallback Chain**

When retrieving a template (e.g. for sending an email), the package checks:

1. **Tenant-specific template** — a template with the matching key AND the current tenant's ID
2. **Global template** — a template with the matching key and a NULL tenant ID

This means tenants only need to create templates they want to customise. All other emails automatically use the global system templates.

**In Filament Panels**

Tenant users see both their own templates and global system templates in the resource list. When a tenant creates a new template, it is automatically assigned to their tenant.

**Sending Emails**

Pass the tenant ID explicitly when outside a Filament context (e.g. in queue workers or artisan commands):

```php
$template = EmailTemplate::findEmailByKey('user-welcome', 'en_GB', $tenantId);
```

Within a Filament panel, the tenant is resolved automatically from `Filament::getTenant()`.

### Cache Behaviour

Cache keys include the tenant context to prevent cross-tenant cache pollution. When a template is updated or deleted, both the tenant-specific and global cache entries are cleared to ensure the fallback chain stays consistent.

After enabling multitenancy on an existing installation, run `php artisan cache:clear` to reset stale cache keys.

## Installation
Get the package via composer:

```bash
# For Filament 5.x
composer require visualbuilder/email-templates:^5.0

# For Filament 4.x
composer require visualbuilder/email-templates:^4.0
```

Running the install command will copy the template views, migrations, seeders and config file to your app.

The --seed option will populate 7 default templates which you can then edit in the admin panel.

```bash
 php artisan filament-email-templates:install --seed
```

Note: The seeder can also be edited directly if you wish to prepopulate with your own content.
`database\Seeders\EmailTemplateSeeder.php`

### Adding the plugin to a panel

Add this plugin to panel using plugins() method in app/Providers/Filament/AdminPanelProvider.php:

```php
use Visualbuilder\EmailTemplates\EmailTemplatesPlugin;
 
public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->plugins([
            EmailTemplatesPlugin::make(),
            // ...
        ]);
}
```

Menu Group and sort order can be set in the config

### Enabling navigation

In the config file ``config/filament-email-templates.php`` navigation can be disabled/enabled

```php
use Filament\Pages\Enums\SubNavigationPosition;

    /**
     * Admin panel navigation options
     */
    'navigation' => [
        'enabled' => true,
        'templates' => [
            'sort' => 10,
            'label' => 'Email Templates',
            'icon' => 'heroicon-o-envelope',
            'group' => 'Content',
            'cluster' => false,
            'position' => SubNavigationPosition::Top
        ],
        'themes' => [
            'sort' => 20,
            'label' => 'Email Template Themes',
            'icon' => 'heroicon-o-paint-brush',
            'group' => 'Content',
            'cluster' => false,
            'position' => SubNavigationPosition::Top
        ],
    ],

```

Or you can use a closure to enable navigation only for specific users:

```php
// AdminPanelProvider.php
    ->plugins([
// ...
        EmailTemplatesPlugin::make()
                ->enableNavigation(
                    fn () => auth()->user()->can('view_email_templates') || auth()->user()->can('view_any_email_templates'),
               ),
    ])
```

### Theme Screenshots

The package supports optional screenshot capture for email template themes. When configured, a "Capture" button appears on the theme list page that generates a preview image of how emails look with that theme's colours. Screenshots are stored via Spatie MediaLibrary on the `EmailTemplateTheme` model.

#### Configuring Screenshot Capture

Provide a `screenshotCapture` closure on the plugin. The closure receives the rendered email HTML string and should return `['image' => binary, 'contentType' => 'image/png']` or `null`.

```php
// AdminPanelProvider.php
->plugins([
    EmailTemplatesPlugin::make()
        ->screenshotCapture(function (string $html): ?array {
            // Example using a screenshot service (Browsershot, Puppeteer Lambda, etc.)
            return app(ScreenshotService::class)->htmlToBase64($html, [
                'viewport' => 'mobile',
                'fullPage' => true,
            ]);
        }),
])
```

When configured, the theme list page will show:
- A **preview thumbnail** column showing the captured screenshot
- A **Capture** button on each row to capture/recapture a single theme
- A **Capture Screenshots** bulk action to capture multiple themes at once
- A **manual upload** field in the theme edit form

When `screenshotCapture` is not configured, these features are hidden and the package works exactly as before.

#### Automatic screenshots

When `screenshotCapture` is configured, creating or changing a template or a theme queues a refresh of its screenshot, so thumbnails stay current without anyone pressing Capture.

- The refresh runs `screenshots.delay_minutes` later (default 3). A further save in that time replaces the pending refresh, so a run of quick edits produces one screenshot.
- The screenshot is taken from the content as it is when the job runs.
- A save that changes only the timestamps queues nothing. A failed capture is logged and notifies no one.
- It needs a queue that honours delays and a cache shared with the workers. On the `sync` queue nothing is queued.
- Switch it off with `'screenshots' => ['auto' => false]` in the config, or `EMAIL_TEMPLATES_AUTO_SCREENSHOTS=false`.

#### Screenshot Storage

Screenshots are stored as a `screenshot` media collection (single file) on the `EmailTemplateTheme` model. A `thumb` conversion (400x600, contain) is generated automatically for the list view.

The model implements `Spatie\MediaLibrary\HasMedia`, so you can access screenshots programmatically:

```php
$theme->getFirstMediaUrl('screenshot');           // Original
$theme->getFirstMediaUrl('screenshot', 'thumb');  // Thumbnail
```

## Usage



### Tokens

Token format is ##model.attribute##. When calling the email pass any referenced models to replace the tokens
automatically.

You can also include config values in the format ##config.file.key## eg ##config.app.name##.

*In the email templates config file you must specify keys that are allowed to be replaced.*

```php
    /**
     * Allowed config keys which can be inserted into email templates
     * eg use ##config.app.name## in the email template for automatic replacement.
     */
    'config_keys' => [
        'app.name',
        'app.url',
        'email-templates.customer-services'
```

### Insert Token control & token catalogue

Template authors no longer need to remember token names. The content editor has an
**Insert token** toolbar menu listing every available token (grouped by model / Config /
General, sorted alphabetically), and typing `##` opens an inline autocompleter to search
and insert without leaving the keyboard. Inserted tokens render as non-editable badge
chips so they can't be mistyped or half-deleted; the badge wrapper is stripped
automatically at send time.

![Insert token menu](https://raw.githubusercontent.com/visualbuilder/email-templates/5.x/media/TokenMenu.png)

The catalogue is powered by the `TokenRegistry` singleton and built from:

- `recipients` and `preview_models` config (attributes derived from each model's
  fillable + appended attributes, minus hidden and a secrets denylist:
  `token_excluded_attributes`),
- a `tokenAttributes(): array` method on the model (optionally via the
  `HasTokenAttributes` contract) for accessor-backed attributes the derivation
  can't see - e.g. a `first_name` accessor delegating to a related contact
  model. Declared names are merged in; hidden + denylist still apply,
- `token_models` config for anything else (explicit attribute lists supported),
- `config_keys` and `known_tokens`,
- runtime registrations:

```php
use Visualbuilder\EmailTemplates\TokenRegistry;

app(TokenRegistry::class)
    ->registerModel('order', Order::class, ['reference', 'total'], 'Sales Order')
    ->registerConfigKeys(['mail.from.address'])
    ->registerToken('##unsubscribeUrl##', 'Unsubscribe link', 'Campaign');
```

By default every editor offers every group. To offer a template only the tokens its sender fills, give the registry a
callback. It receives the form's state, its record and the page, and returns the group labels to offer (`only`), the
group labels to list first (`first`), or `null` to offer every group:

```php
app(TokenRegistry::class)->scopeMenuUsing(function (array $state, ?Model $record, mixed $page): ?array {
    return ($state['key'] ?? null) === 'order-confirmation'
        ? ['only' => ['Sales Order', 'User', 'Config'], 'first' => ['Sales Order']]
        : null;
});
```

Labels the registry does not know are ignored. Passing `null` as the callback removes the scope.

After upgrading, publish the editor plugin asset:

```bash
php artisan vendor:publish --tag="filament-email-templates-assets" --force
```

The editor uses a `filament-tinyeditor` profile named `email-template` (your default
profile plus the token plugin). Define your own `email-template` profile in
`filament-tinyeditor` config to take full control.

> **Why still TinyMCE?** Filament 5's RichEditor was evaluated for this feature: its
> native merge tags are flat `{{ name }}` keys that cannot express dotted
> `##model.attribute##` paths (which would force a migration of all existing template
> content), badge chips would need a custom TipTap node with a JS build pipeline, and
> its document sanitizer still normalizes the table-based/inline-styled HTML email
> markup this package produces. TinyMCE with a native plugin delivers the same UX with
> zero content migration.

### Custom token helpers - IMPORTANT badge-stripping requirement

You can replace the token engine by pointing `tokenHelperClass` config at your own
class. If your helper **overrides `replaceTokens()` without calling the parent**, you
MUST strip the editor's badge wrapper yourself as the first step - otherwise the
`<span class="vb-token">` chip markup around inserted tokens leaks into sent emails:

```php
namespace App\Helpers;

use Visualbuilder\EmailTemplates\DefaultTokenHelper;

class MyTokenHelper extends DefaultTokenHelper
{
    public function replaceTokens(string $content, $models): string
    {
        // REQUIRED when not calling parent::replaceTokens():
        // unwrap the editor's badge spans before any replacement.
        $content = $this->stripTokenBadges($content);

        // ... your custom replacements ...

        return $this->replaceButtonTokens($models, $content);
    }
}
```

If you simply extend behaviour, prefer calling the parent (which strips badges for
you) and post-processing its output:

```php
public function replaceTokens(string $content, $models): string
{
    $content = parent::replaceTokens($content, $models);

    return str_replace('##customThing##', 'value', $content);
}
```

### Implementing out of the box templates

Emails may be sent directly, via a notification or an event listener.

The following email templates are included to get you started and show different methods of sending.

- **User Registered**  - Welcome them to the platform
- **User Verify Email** - Check they are human
- **User Verified Email** - Yes they are
- **User Request Password Reset** - Let them change the password
- **User Password Reset Success** - Yay, you changed your password
- **User Locked Out** - Oops - What to do now?
- **User Login** - Success

Not all systems will require a login notification, but it's good practice for security so included here.

#### New User Registered Email

A new **Registered** event is triggered when creating a new user.

We want to welcome new users with a friendly email so we've included a listener for the
Illuminate\Auth\Events\Registered Event
which will send the email if enabled in the config:-

```php
  'send_emails'             => [
        'new_user_registered'    => true,
        'verification'           => true,
        'user_verified'          => true,
        'login'                  => true,
        'password_reset_success' => true,
    ],

```

#### User Verify Email

This notification is built in to Laravel so we have overidden the default toMail function to use our custom email
template.

For reference this is done in the `EmailTemplatesAuthServiceProvider`.

> **Important** Register this provider so the override takes effect.
> Add `Visualbuilder\EmailTemplates\EmailTemplatesAuthServiceProvider::class`
> to the `providers` array in `config/app.php` (or within your own
> `AppServiceProvider`). Without this, Laravel will send its default
> verification email instead of your customised template.

This can be disabled in the config.

To Enable email verification ensure the User model implements the Laravel MustVerifyEmail contract:-

```php
class User extends Authenticatable implements MustVerifyEmail
```

and include the **verified** middleware in your routes.

If you have a custom registration page and need to manually generate the
verification URL, you can send the notification like this:

```php
use Illuminate\Support\Facades\URL;

$notification = new \Filament\Notifications\Auth\VerifyEmail();
$notification->url = URL::temporarySignedRoute(
    'filament.actor.auth.email-verification.verify',
    now()->addMinutes(config('auth.verification.expire', 60)),
    [
        'id' => $user->getKey(),
        'hash' => sha1($user->getEmailForVerification()),
    ]
);

$user->notify($notification);

Auth::login($user);
```

> **Note** The `notify()` call must occur **before** logging in the user.

#### User Request Password Reset

Replacing the Filament default email requires extending the Filament RequestPasswordReset class to override the default request method like this:-

```php

namespace App\Filament\Resources\Auth;

use Visualbuilder\EmailTemplates\Notifications\UserResetPasswordRequestNotification;


class RequestPasswordReset extends \Filament\Pages\Auth\PasswordReset\RequestPasswordReset
{
    public function request(): void
    {
        try {
            $this->rateLimit(2);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();
            return;
        }

        $data = $this->form->getState();

        $status = Password::broker(Filament::getAuthPasswordBroker())->sendResetLink(
            $data,
            function (CanResetPassword $user, string $token): void {
                if (! method_exists($user, 'notify')) {
                    $userClass = $user::class;
                    throw new Exception("Model [{$userClass}] does not have a [notify()] method.");
                }
                $tokenUrl = Filament::getResetPasswordUrl($token, $user);

                /**
                * Use our custom notification is the only difference.
                */
                $user->notify( new UserResetPasswordRequestNotification($tokenUrl));
            },
        );

        if ($status !== Password::RESET_LINK_SENT) {
            Notification::make()
                ->title(__($status))
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title(__($status))
            ->success()
            ->send();

        $this->form->fill();
    }
}
```

And then add this class into the admin panel provider:-

```php
use App\Filament\Resources\Auth\RequestPasswordReset;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->plugins([
                EmailTemplatesPlugin::make(),
            ])
            ->passwordReset(RequestPasswordReset::class)
```

### User Password Reset Success Notification

```php

use Visualbuilder\EmailTemplates\Notifications\UserResetPasswordRequestNotification;

/**
     * @param $token
     *
     * @return void
     */
    public function sendPasswordResetNotification($token)
    {
        $url = \Illuminate\Support\Facades\URL::secure(route('password.reset', ['token' => $token, 'email' =>$this->email]));

        $this->notify(new UserResetPasswordRequestNotification($url));
    }
```

### Customising the email template

Some theme colour options have been provided. Email templates will use the default theme unless you specify otherwise on
the email template.

In the config file ``config/filament-email-templates.php`` logo, contacts, links and admin preferences can be set

```php

    //Default Logo
    'logo'                    => 'media/email-templates/logo.png',

    //Logo size in pixels -> 200 pixels high is plenty big enough.
    'logo_width'              => '476',
    'logo_height'             => '117',

    //Content Width in Pixels
    'content_width'           => '600',

    //Contact details included in default email templates
    'customer-services'  => ['email' => 'support@yourcompany.com',
                             'phone' => '+441273 455702'],

    //Footer Links
    'links'                   => [
        ['name' => 'Website', 'url' => 'https://yourwebsite.com', 'title' => 'Goto website'],
        ['name' => 'Privacy Policy', 'url' => 'https://yourwebsite.com/privacy-policy', 'title' => 'View Privacy Policy'],
    ],

```

If you wish to directly edit the template blade files, see the primary template here:

- **Path**: `resources/views/vendor/vb-email-templates/email/default.php`

A new view in this directory is offered in the **Template View** select of the email template editor. The select is
hidden while `default` is the only view. Internal views (`*_preview`, `layout`, `themed`, `blocks/*`) are never offered.

#### Useful Tip

Not all email clients (e.g., Outlook) render CSS from a stylesheet effectively. To ensure maximum compatibility, it's
best to **put styles inline**. For checking how your email looks across different
clients, [Litmus Email Previews](https://www.litmus.com/landing-page/email-previews) is highly recommended.

### Email blocks

A template can build its body from an ordered list of blocks instead of the single rich text `content` field. On the
template form, switch on **Build the body from blocks**: the current body is copied into a first Text block, and the
Builder replaces the editor. Switching it off stores no layout and the original `content` is used again. Templates
without a layout send exactly as before. Block mode is not offered on templates where `is_quote_template` is true.

In block mode the email renders the theme's frame around the blocks. By default that is the logo header, hero title,
"Need help?" support block and footer. A theme can replace the header and the footer with its own blocks (see
[Theme header and footer](#theme-header-and-footer)). A mailable with a public `$unsubscribeUrl` property (for example a
campaign mail) also gets an unsubscribe line under the footer.

Each block renders as one full-width table row with inline styles, an Outlook ghost table at `content_width`, and
explicit background colours, so it holds up in Outlook and Gmail. The package ships these block types:

| Name | Label | Fields |
|---|---|---|
| `rich_text` | Text | rich text |
| `hero` | Hero | image with alt text (required unless the image is ticked as decorative), heading, text, optional button with its alignment (left, centre, right) and colour |
| `two_column` | Two columns | image with alt text (required unless ticked as decorative) and rich text per column; columns stack on narrow screens |
| `columns` | Columns | two or three equal columns, each with picture, label, heading, text and link; an Image shape setting draws the pictures at one height |
| `button` | Button | label, link, alignment, colour (bulletproof button with VML for Outlook) |
| `image` | Image | image, alt text, optional link, placement (in the content area, banner across the content column, banner overlapping the header band, or banner across the full width of the window) |
| `card` | Card | a callout panel with a small picture, heading, text and button, with the button's colour |
| `pull_quote` | Quote | quote, who said it, their role or organisation |
| `event_list` | Dated list | date tiles, each with a title, detail and link |
| `divider` | Divider / spacer | small, medium or large spacing, optional line |
| `saved_block` | Saved block | a block from the block library |
| `logo` | Logo | position (left, centre, right), optional image of its own, width, alt text and link; theme header and footer only |
| `masthead` | Masthead | the logo on the left, the email's title and subtitle on the right; theme header and footer only |
| `hero_title` | Email title | no fields, shows the template title; theme header and footer only |
| `support` | Support details | no fields, shows the support part; theme header and footer only |
| `social_links` | Social links | label and `http(s)://` address per link, position; theme header and footer only |

Every body block, and the Social links block of a header or footer, has a **Background** select: page, header, button,
callout or footer colour. The block is drawn as a full-width band of that colour with readable text. Empty keeps the
standard look. A custom block opts out by returning `false` from `bandable()`.

The Button, Hero and Card blocks also have a **Button colour** select: Theme default, the theme's header, callout or footer colour, or Custom (a six-digit hex). The label is white or black, whichever contrasts more.

Links accept an `http(s)://` URL or a single token such as `##tokenUrl##`. Tokens are replaced in text, headings,
button labels and links when the email is sent. Builder previews and the template preview use the same renderer as the
send, so they match the email (Builder previews show tokens unreplaced).

#### Theme header and footer

A theme can own the frame around every email that uses it. The theme form has two block lists, **Header** and
**Footer** (`header_layout` and `footer_layout`, nullable JSON columns on the themes table, same shape as a template
`layout`). They offer the frame block types in `EmailBlockRegistry::FRAME_TYPES`: Logo, Masthead, Image, Email title,
Support details, Text (with tokens), Social links, Divider / spacer and Saved block.

- An empty list uses the standard part for that half: the logo header and hero title, or the support block and footer.
  A theme with both lists empty renders exactly as before, through the `default` and `layout` views.
- A theme with a header or footer list renders through one frame view, `vb-email-templates::email.themed`, in both body
  modes (classic `content` and blocks). `EmailTemplate::renderViewPath()` and `frameViewPath()` choose it.
- The unsubscribe line is fixed. It is added under the footer for a mailable with an `$unsubscribeUrl` and cannot be
  removed or edited in a theme.
- A template whose `view` is not `default` keeps its own view, and the theme lists are not applied to it. Use this for a
  frame a developer supplies as a Blade view (for example a plain letter style).
- The theme preview and the theme screenshot capture show the theme's header and footer.

Logo, Masthead, Email title, Support details and Social links are offered only in a theme header or footer, never in
an email body or a saved block.

A template has a **Title** and a **Subtitle** (both take tokens). A Masthead shows both beside the logo, so one theme
serves every issue of a newsletter: the name as the title, the month as the subtitle. The template form shows the
Title, Subtitle and logo fields only when the chosen theme uses them (`EmailTemplateTheme::showsEmailField()`); a hidden
field keeps its saved value.

The template form draws the theme's header and footer round the block list, as they will appear in the email, and
follows the theme, title and subtitle chosen in the form. They are read-only there: a header or footer is edited on
its theme.

#### Theme design

Beside its colours, the theme form has:

- **Type and shape**: text font, heading font, heading weight, style and colour, the corner radius of pictures and
  panels, and the corner radius of buttons. Fonts are a fixed list of stacks that need no download
  (`ThemeDesign::FONTS`).
- **Footer Text Color** and **Footer Link Color** (`footer_color`, `footer_anchor_color`) for text and links on the
  footer background. Both are optional.
- A **Preview** button in the page header. It opens a slide-over showing the form as it stands, saved or not, at
  Mobile (375px), Tablet (768px) and Desktop (1280px).
- A **Clone** action, on the themes table and the theme edit page, which copies the theme under a new name. The copy
  is never the default.

All of these are stored in the theme's `colours` JSON, so they need no migration, and a theme that sets none renders as
before. Colours must be hex values.

The theme select on the template form shows a small picture of each theme beside its name: the theme's screenshot when
it has one, otherwise a sketch in the theme's colours. `EmailTemplateTheme::pickerLabel()` returns that row for use in
your own selects.

Upgrading an existing installation: add nullable JSON `header_layout` and `footer_layout` columns to the themes table
(stub: `database/migrations/add_frame_layouts_to_email_templates_themes_table.php.stub`). If you published the config
and it has a `block_types` list, add the four frame block classes to it. The registry reads the published list before
its defaults, so without them the header and footer menus offer only Text, Divider / spacer and Saved block:

```php
'block_types' => [
    // ... your existing block types
    \Visualbuilder\EmailTemplates\Blocks\Types\LogoBlock::class,
    \Visualbuilder\EmailTemplates\Blocks\Types\HeroTitleBlock::class,
    \Visualbuilder\EmailTemplates\Blocks\Types\SupportBlock::class,
    \Visualbuilder\EmailTemplates\Blocks\Types\SocialLinksBlock::class,
    \Visualbuilder\EmailTemplates\Blocks\Types\MastheadBlock::class,   // 5.13
    \Visualbuilder\EmailTemplates\Blocks\Types\ColumnsBlock::class,    // 5.10
    \Visualbuilder\EmailTemplates\Blocks\Types\CardBlock::class,       // 5.10
    \Visualbuilder\EmailTemplates\Blocks\Types\PullQuoteBlock::class,  // 5.10
    \Visualbuilder\EmailTemplates\Blocks\Types\EventListBlock::class,  // 5.10
],
```

The Subtitle needs a nullable `subtitle` column on the templates table, added by a package migration in 5.13.

Register a policy for `Visualbuilder\EmailTemplates\Models\EmailTemplateTheme` in your application: the theme form
edits content shown in every email.

#### Block library

The **Email Blocks** resource stores reusable groups of blocks (a signature, an event banner). Add one to a template with
a **Saved block** item; it renders from the library's current content, so editing the library block updates every
template that uses it. A saved block cannot contain another saved block. A deleted or inactive library block is left out
of the email (and a warning is logged).

Register a policy for `Visualbuilder\EmailTemplates\Models\EmailBlock` in your application so only the users you choose
can view and edit library blocks.

Block images are uploaded with public visibility to `block_images` on `block_images_disk`. Mail clients must be able to
fetch them, so use a disk with public URLs:

```php
'block_images' => 'media/email-templates/blocks',
'block_images_disk' => 's3_public', // null: filament.default_filesystem_disk, then 'public'
'font_family' => "'Lato', Helvetica, Arial, sans-serif",
'blocks_table_name' => 'vb_email_blocks',
```

A host can add to every block image upload, for example an action that picks a file from its own media library. Call
this once, in a service provider:

```php
use Filament\Forms\Components\FileUpload;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;

AbstractEmailBlock::configureImageUploadUsing(function (FileUpload $upload, string $name): void {
    $upload->hintAction(MyLibraryAction::make());
});
```

The field still stores a path on the block image disk, so an action that sets it must first put the file on that disk
and then set the state as the upload does: `[Str::uuid()->toString() => $path]`.

Upgrading an existing installation: add a nullable JSON `layout` column to the templates table and create the blocks
table (stubs: `database/migrations/add_layout_to_email_templates_table.php.stub` and
`create_email_blocks_table.php.stub`). If you published the config, copy the new keys above plus `navigation.blocks`
and `block_types` from the package config.

#### Adding a block type

Block types are classes implementing `Visualbuilder\EmailTemplates\Blocks\Contracts\EmailBlockDefinition`, listed by
`Visualbuilder\EmailTemplates\Blocks\EmailBlockRegistry`. Both the form (`EmailLayoutBuilder`) and the output
(`EmailLayoutRenderer`) read the registry, so a new block type is one class plus one email view. Extending
`AbstractEmailBlock` gives you token replacement (`tokenFields()`), public image URLs (`imageFields()`) and rendering
through `resources/views/vendor/vb-email-templates/email/blocks/{name}.blade.php`:

```php
namespace App\EmailBlocks;

use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;

class QuoteBlock extends AbstractEmailBlock
{
    public function name(): string { return 'quote'; }   // stored in layouts: never rename

    public function label(): string { return 'Quote'; }

    public function icon(): Heroicon { return Heroicon::OutlinedChatBubbleLeft; }

    public function schema(): array
    {
        return [
            TextInput::make('quote')->required()->maxLength(300),
            TextInput::make('author')->maxLength(120),
        ];
    }

    public function summary(array $data): ?string { return $data['author'] ?? null; }

    protected function tokenFields(): array { return ['quote']; }
}
```

The view receives `$block` (the block's data after token and image processing) and `$theme` (the theme colours). Wrap
your markup in the shared row partials so it lines up with the other blocks:

```blade
{{-- resources/views/vendor/vb-email-templates/email/blocks/quote.blade.php --}}
@include('vb-email-templates::email.parts._block_open', ['theme' => $theme])
<blockquote style="margin: 0;">{{ $block['quote'] }}</blockquote>
@include('vb-email-templates::email.parts._block_close')
```

Register the class in config (the list is also the order of the "Add block" menu):

```php
'block_types' => [
    ...\Visualbuilder\EmailTemplates\Blocks\EmailBlockRegistry::DEFAULT_TYPES,
    \App\EmailBlocks\QuoteBlock::class,
],
```

or at runtime, e.g. in a service provider's `boot()`:

```php
app(\Visualbuilder\EmailTemplates\Blocks\EmailBlockRegistry::class)->register(\App\EmailBlocks\QuoteBlock::class);
```

A class whose `name()` matches a package block replaces it in the same menu position.

If your `_support_block.blade.php` override is a fragment without its own `<tr><td>` wrapper, override
`email/parts/_support_block_standalone.blade.php` to wrap it for block mode.

### Writing a template from a host

A host (an assistant, an importer) can change a template form's state without the form. `TemplateFormOperations::apply($state, $operations)` sets the subject, preheader, title or subtitle and adds, replaces, moves or removes blocks, validating each block with its `ProvidesDataRules` rules. It saves nothing: put the returned state into your form. `EmailBlockCatalogue::describe()` lists the block types and field rules a host may write.

A host cannot set a block's image, with one exception. Pass a list of **offered images**, paths of files already on the block image disk, as the third argument, and a block that implements `PlacesOfferedImages` (Image, Hero, Card, Columns) may be given one of them with its alt text:

```php
$result = app(TemplateFormOperations::class)->apply($state, [
    ['op' => 'add_block', 'position' => 1, 'type' => 'image', 'data' => [
        'image' => 'media/campaigns/42/team-photo.png',
        'alt' => 'The team at the January open day',
    ]],
], offeredImages: ['media/campaigns/42/team-photo.png']);
```

Any other value in an image key, a web address included, is refused. The Image block can only be added with an offered image. A replaced block of the same type keeps its image when none is given. `EmailBlockCatalogue::describe(withOfferedImages: true)` adds the image keys, and the Image block, to the list.

### Translations

Each email template is identified by a key and a language:

- **Key**: `user-password-reset`
- **Language**: `en_gb`

This allows the relevant template to be selected based on the users locale - You will need to save the users preferred
language to implement this.

Please note laravel default locale is just "en" we prefer to separate British and American English so typically use
en_GB and en_US instead but you can set this value as you wish.

Languages that should be shown on the language picker can be set in the config

```php
    'default_locale'   => 'en_GB',

    //These will be included in the language picker when editing an email template
    'languages'        => [
        'en_GB' => ['display' => 'British', 'flag-icon' => 'gb'],
        'en_US' => ['display' => 'USA', 'flag-icon' => 'us'],
        'es'    => ['display' => 'Español', 'flag-icon' => 'es'],
        'fr'    => ['display' => 'Français', 'flag-icon' => 'fr'],
        'in'    => ['display' => 'Hindi', 'flag-icon' => 'in'],
        'pt'    => ['display' => 'Brasileiro', 'flag-icon' => 'br'],
    ]
```

![Language Picker](https://raw.githubusercontent.com/visualbuilder/email-templates/5.x/media/Languages.png)

Flag icons are loaded from CDN: https://cdn.jsdelivr.net/gh/lipis/flag-icons@6.6.6/css/flag-icons.min.css
see https://www.npmjs.com/package/flag-icons

### Creating new Mail Classes

We've currently opted to keep using a separate Mailable Class for each email type. This means when you create a new
template in the admin, it will require a new php Class.
The package provides an action to build the class if the file does not exist in app\Mail\VisualBuilder\EmailTemplates.

![Build Class](https://raw.githubusercontent.com/visualbuilder/email-templates/5.x/media/BuildClass.png)
Currently generated Mailable Classes will use the BuildGenericEmail Trait

```php
<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Visualbuilder\EmailTemplates\Traits\BuildGenericEmail;

class MyFunkyNewEmail extends Mailable
{
    use Queueable, SerializesModels, BuildGenericEmail;

    public string $template = 'email-template-key';  //Change this to the key of the email template content to load
    public string $sendTo;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($user) {
        $this->sendTo = $user;
    }
}
```

### Including other models in the email for token replacement

Just pass through the models you need and assign them in the constructor.

```php
class MyFunkyNewEmail extends Mailable
{
    use Queueable, SerializesModels, BuildGenericEmail;

    public string $template = 'email-template-key';  //Change this to the key of the email template content to load
    public string $sendTo;
    public Model $booking;

    public function __construct($user, Booking $booking) {
            $this->user       = $user;
            $this->booking    = $booking;
            $this->sendTo     = $user->email;
        }
```

In this example you can then use **##booking.date##** or whatever attributes are available in the booking model.

If you need to derive some attribute you can add Accessors to your model.

Both of these function will allow you to use:-

**##user.full_name##** in the email template:-

```php
public function getFullNameAttribute()
{
  return $this->firstname.' '.$this->lastname;
}
```

OR

```php
protected function fullName(): Attribute
{
    return Attribute::make(
        get: fn () => $this->firstname.' '.$this->lastname,
    );
}
```

### Adding Attachments

In here you can see how to pass an attachment:-

The attachment should be passed to the Mail Class and set as a public property.

In this case we've passed an Order model and an Invoice model which has a PDF.

```php
class SalesOrderEmail extends Mailable
{
    use Queueable, SerializesModels, BuildGenericEmail;

    public string $template = 'email-template-key';
    public string $sendTo;
    public $attachment;
    public User $user;
    public Order $order;
    public Invoice $invoice;

    /**
     * Constructor for SalesOrderEmail.
     *
     * @param User $user User object
     * @param Order $order Order object
     * @param Invoice $invoice Invoice object
     */
    public function __construct($user, $order, $invoice) {
        $this->user = $user;
        $this->order = $order;
        $this->invoice = $invoice;
        $this->attachment = $invoice->getPdf(); // Missing semicolon added
        $this->sendTo = $user->email;
    }
}
```

*** Update ***
From php8.0 the above code can be shortend to:_

```php
class SalesOrderEmail extends Mailable
{
    use Queueable, SerializesModels, BuildGenericEmail;

    public string $template = 'email-template-key'; 
    public string $sendTo;
    public $attachment;

    /**
     * Constructor for SalesOrderEmail using PHP 8 constructor property promotion.
     *
     * @param User $user User object
     * @param Order $order Order object
     * @param Invoice $invoice Invoice object
     */
    public function __construct(public User $user, public Order $order, public Invoice $invoice) {
        $this->attachment = $invoice->getPdf(); 
        $this->sendTo = $user->email;
    }
}

```

The attachment is handled in the build function of the BuildGenericEmail trait.
Customise the filename with attachment->filename
You should also include the filetype.

```php
 public function build() {
        $template = EmailTemplate::findEmailByKey($this->template, App::currentLocale());

        if($this->attachment ?? false) {
            $this->attach(
                $this->attachment->filepath, [
                'as'   => $this->attachment->filename,
                'mime' => $this->attachment->filetype
            ]
            );
        }

        $data = [
            'content'       => TokenHelper::replace($template->content, $this),
            'preHeaderText' => TokenHelper::replace($template->preheader ?? '', $this),
            'title'         => TokenHelper::replace($template->title ?? '', $this)
        ];

        return $this->from($template->from['email'],$template->from['name'])
            ->view($template->view_path)
            ->subject(TokenHelper::replace($template->subject, $this))
            ->to($this->sendTo)
            ->with(['data'=>$data]);
    }
```

Compatible with Laravel 11.x and 12.x mailable methods.

### Testing

```bash
./vendor/bin/pest      
```

### Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information what has changed recently.

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) for details.

### Security

If you discover any security related issues, please email support@ekouk.com instead of using the issue tracker.

## Credits

- [Visual Builder](https://github.com/visualbuilder)

## License

The GNU GPLv3. Please see [License File](LICENSE.md) for more information.

