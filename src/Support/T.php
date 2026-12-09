<?php

namespace ArK761\NetMapL2L3\Support;

/** Plugin translator: uses the plugin's own language setting, not the global app locale. */
class T
{
    public static function get(string $key, array $replace = []): string
    {
        return __('netmap-l2l3::messages.'.$key, $replace, PluginSettings::locale());
    }
}
