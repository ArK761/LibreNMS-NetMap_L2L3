<?php

namespace ArK761\NetMapL2L3\Hooks;

use ArK761\NetMapL2L3\NetMapProvider;
use Illuminate\Foundation\Auth\User;
use LibreNMS\Interfaces\Plugins\Hooks\SettingsHook;

class Settings implements SettingsHook
{
    public function authorize(User $user): bool
    {
        return true;
    }

    public function handle(string $pluginName, array $settings): array
    {
        return [
            'content_view' => "$pluginName::settings",
            'settings' => $settings,
            'version' => NetMapProvider::VERSION,
            'database' => config('netmap-l2l3.connection.database'),
        ];
    }
}
