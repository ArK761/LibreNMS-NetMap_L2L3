<?php

namespace ArK761\NetMapL2L3\Hooks;

use LibreNMS\Interfaces\Plugins\Hooks\MenuEntryHook;

class MenuEntry implements MenuEntryHook
{
    public function authorize(): bool
    {
        return true;
    }

    public function handle(string $pluginName): array
    {
        return ["$pluginName::menu", []];
    }
}
