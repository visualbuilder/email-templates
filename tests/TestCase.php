<?php

namespace Visualbuilder\EmailTemplates\Tests;

use Visualbuilder\FilamentTinyEditor\TinyeditorServiceProvider;
use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Livewire\LivewireServiceProvider;
use Livewire\Mechanisms\DataStore;
use Spatie\MediaLibrary\MediaLibraryServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RyanChandler\BladeCaptureDirective\BladeCaptureDirectiveServiceProvider;
use Visualbuilder\EmailTemplates\EmailTemplatesServiceProvider;
use Visualbuilder\EmailTemplates\Models\EmailTemplateTheme;
use Visualbuilder\EmailTemplates\Tests\Models\User;

class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(
            User::create(['email' => 'admin@domain.com', 'name' => 'Admin', 'password' => 'password'])
        );

        Config::set('filament-email-templates.recipients', ['\\Visualbuilder\\EmailTemplates\\Tests\\Models\\User']);
        Config::set('auth.providers.users.model', User::class);
        View::addNamespace('vb-email-templates', __DIR__.'/../resources/views');
        View::share('errors', new ViewErrorBag);

        // Ensure Livewire DataStore is a proper singleton. Livewire's Mechanism::register()
        // uses app()->instance() but Orchestra Testbench can resolve DataStore before that,
        // or the instance can be lost between Livewire component renders within a single test.
        // Re-register the current instance as a singleton to prevent new instances being created.
        $dataStore = app(DataStore::class);
        app()->instance(DataStore::class, $dataStore);
    }

    protected function getPackageProviders($app): array
    {
        return [
            EmailTemplatesServiceProvider::class,
            BladeCaptureDirectiveServiceProvider::class,
            // Filament registers its Livewire partials hook while booting, and Livewire fixes its hook
            // list when it boots. Boot Support first, or the first test in a run gets no action modal.
            SupportServiceProvider::class,
            LivewireServiceProvider::class,
            FilamentServiceProvider::class,
            SchemasServiceProvider::class,
            FormsServiceProvider::class,
            TablesServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            BladeIconsServiceProvider::class,
            NotificationsServiceProvider::class,
            AdminPanelProvider::class,
            ActionsServiceProvider::class,
            WidgetsServiceProvider::class,
            TinyEditorServiceProvider::class,
            MediaLibraryServiceProvider::class,

        ];
    }

    protected function defineDatabaseMigrations()
    {
        $this->loadLaravelMigrations();
        $this->loadMigrationsFrom(__DIR__ . '/migrations');
    }

    protected function defineDatabaseFactories()
    {
        $this->withFactories(__DIR__ . '/factories');
    }

    protected function enableMultitenancy(): void
    {
        Config::set('filament-email-templates.multitenancy.enabled', true);
        Config::set('filament-email-templates.multitenancy.tenant_model', \Visualbuilder\EmailTemplates\Tests\Models\Tenant::class);
        Config::set('filament-email-templates.multitenancy.tenant_foreign_key', 'tenant_id');
        Config::set('filament-email-templates.multitenancy.ownership_relationship', 'tenant');
    }

    protected function createTenant(array $attributes = []): \Visualbuilder\EmailTemplates\Tests\Models\Tenant
    {
        return \Visualbuilder\EmailTemplates\Tests\Models\Tenant::create(array_merge([
            'name' => 'Test Tenant',
            'slug' => 'test-tenant',
        ], $attributes));
    }

    public function makeTheme()
    {
        EmailTemplateTheme::factory()->create(
            [
                'name' => 'Modern Bold',
                'colours' => [
                    'header_bg_color' => '#1E88E5',
                    'body_bg_color' => '#f4f4f4',
                    'content_bg_color' => '#FFFFFB',
                    'footer_bg_color' => '#34495E',

                    'callout_bg_color' => '#FFC107',
                    'button_bg_color' => '#FFEB3B',

                    'body_color' => '#333333',
                    'callout_color' => '#212121',
                    'button_color' => '#2A2A11',
                    'anchor_color' => '#1E88E5',
                ],
                'is_default' => 1,
            ]
        );
    }
}
