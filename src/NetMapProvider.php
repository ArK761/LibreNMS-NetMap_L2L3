<?php

namespace ArK761\NetMapL2L3;

use ArK761\NetMapL2L3\Console\InstallCommand;
use ArK761\NetMapL2L3\Hooks\MenuEntry;
use ArK761\NetMapL2L3\Hooks\Settings;
use ArK761\NetMapL2L3\Support\Schema;
use Illuminate\Support\ServiceProvider;
use LibreNMS\Interfaces\Plugins\Hooks\MenuEntryHook;
use LibreNMS\Interfaces\Plugins\Hooks\SettingsHook;
use LibreNMS\Interfaces\Plugins\PluginManagerInterface;

class NetMapProvider extends ServiceProvider
{
    public const PLUGIN_NAME = 'netmap-l2l3';

    public const VERSION = '0.15.17';

    /** Name of the Laravel DB connection pointing to the plugin's own database. */
    public const DB_CONNECTION = 'netmap';

    public const MIGRATIONS_PATH = __DIR__.'/../database/migrations';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/netmap-l2l3.php', 'netmap-l2l3');

        // Own connection to the plugin database. The LibreNMS database is never written to.
        config(['database.connections.'.self::DB_CONNECTION => array_merge([
            'driver' => 'mysql',
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
        ], config('netmap-l2l3.connection'))]);
    }

    public function boot(PluginManagerInterface $pluginManager): void
    {
        // Registered also for web requests: the update calls netmap:install via Artisan.
        $this->commands([InstallCommand::class]);

        // Views and translations always: Plugin Admin and the menu render them even before the plugin is enabled.
        $this->loadViewsFrom(__DIR__.'/../resources/views', self::PLUGIN_NAME);
        $this->loadTranslationsFrom(__DIR__.'/../lang', self::PLUGIN_NAME);

        // Hooks must always be published, otherwise LibreNMS removes the plugin from the UI.
        $pluginManager->publishHook(self::PLUGIN_NAME, MenuEntryHook::class, MenuEntry::class);
        $pluginManager->publishHook(self::PLUGIN_NAME, SettingsHook::class, Settings::class);

        if (! $pluginManager->pluginEnabled(self::PLUGIN_NAME)) {
            return;
        }

        // Keep the plugin DB schema up to date automatically (web requests only; CLI uses netmap:install).
        if (! $this->app->runningInConsole()) {
            Schema::ensureUpToDate();
        }

        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
    }
}
