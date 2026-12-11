<?php

namespace ArK761\NetMapL2L3\Support;

use ArK761\NetMapL2L3\NetMapProvider as P;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Plugin's own settings, stored in the plugin database (table `settings`). */
class PluginSettings
{
    /** Default values of every setting. */
    public const DEFAULTS = [
        'language' => 'auto',       // auto (= LibreNMS user language) | en | sk
        'update_check' => 1,        // 1 = check GitHub for a new version
        'default_map' => 'l2',      // l2 | l3
        'refresh_seconds' => 60,    // dynamic map: how often the browser reloads the data
        'cache_ttl' => 5,           // minutes the server caches the built graph
        'show_unknown' => 1,        // 1 = neighbours outside the selection are shown as grey nodes
        'show_vlan' => 1,           // 1 = VLAN layer (trunk/access, VLAN list) on the L2 map; 0 = connections only
        'devices' => '',            // ids of the devices shown on the map, comma separated
        'editors' => '',            // ids of the LibreNMS users who may edit the map (admins always may), comma separated
        'viewers' => '',            // ids of the LibreNMS users who may only look at the map
        'ports' => '',              // JSON {device_id: [port ids]} ticked ports / port-channels; no entry = default
    ];

    /** Allowed values of option settings. */
    public const OPTIONS = [
        'language' => ['auto', 'en', 'sk'],
        'update_check' => [0, 1],
        'default_map' => ['l2', 'l3'],
        'refresh_seconds' => [15, 30, 60, 120, 300],
        'cache_ttl' => [1, 2, 5, 10, 30, 60],
        'show_unknown' => [0, 1],
        'show_vlan' => [0, 1],
    ];

    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            $stored = [];
            try {
                $stored = DB::connection(P::DB_CONNECTION)->table('settings')->pluck('value', 'key')->all();
            } catch (Throwable) {
                // plugin DB not installed yet -> defaults
            }
            self::$cache = array_merge(self::DEFAULTS, array_intersect_key($stored, self::DEFAULTS));
        }

        return self::$cache;
    }

    public static function get(string $key): mixed
    {
        return self::all()[$key] ?? null;
    }

    /** Validate and save. Returns the list of keys that were rejected. */
    public static function save(array $input): array
    {
        $rejected = [];
        $now = now();
        if (isset($input['ports']) && is_array($input['ports'])) {
            // only devices whose port list was loaded in the form are replaced, the others keep their stored selection
            $stored = self::portSelection();
            foreach ((array) ($input['ports']['loaded'] ?? []) as $did) {
                $did = (int) $did;
                if ($did > 0) {
                    $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($input['ports']['sel'][$did] ?? [])), fn ($i) => $i > 0)));
                    sort($ids);
                    $stored[$did] = $ids;
                }
            }
            DB::connection(P::DB_CONNECTION)->table('settings')->updateOrInsert(
                ['key' => 'ports'],
                ['value' => json_encode($stored, JSON_FORCE_OBJECT), 'updated_at' => $now, 'created_at' => $now]
            );
        }
        if (array_key_exists('devices', $input)) {
            $ids = is_array($input['devices']) ? $input['devices'] : explode(',', (string) $input['devices']);
            $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn ($i) => $i > 0)));
            sort($ids);
            DB::connection(P::DB_CONNECTION)->table('settings')->updateOrInsert(
                ['key' => 'devices'],
                ['value' => implode(',', $ids), 'updated_at' => $now, 'created_at' => $now]
            );
        }
        if (array_key_exists('editors_present', $input)) {
            $vi = array_values(array_unique(array_filter(array_map('intval', is_array($input['viewers'] ?? null) ? $input['viewers'] : []), fn ($i) => $i > 0)));
            sort($vi);
            DB::connection(P::DB_CONNECTION)->table('settings')->updateOrInsert(
                ['key' => 'viewers'],
                ['value' => implode(',', $vi), 'updated_at' => $now, 'created_at' => $now]
            );   // the checklist was in the form: no ticks = nobody but admins
            $ids = array_values(array_unique(array_filter(array_map('intval', is_array($input['editors'] ?? null) ? $input['editors'] : []), fn ($i) => $i > 0)));
            sort($ids);
            DB::connection(P::DB_CONNECTION)->table('settings')->updateOrInsert(
                ['key' => 'editors'],
                ['value' => implode(',', $ids), 'updated_at' => $now, 'created_at' => $now]
            );
        }
        foreach (self::OPTIONS as $key => $allowed) {
            if (! array_key_exists($key, $input)) {
                continue;
            }
            $value = is_string($input[$key]) ? trim($input[$key]) : $input[$key];
            if (! is_scalar($value) || ! in_array((string) $value, array_map('strval', $allowed), true)) {
                $rejected[] = $key;
                continue;
            }
            DB::connection(P::DB_CONNECTION)->table('settings')->updateOrInsert(
                ['key' => $key],
                ['value' => (string) $value, 'updated_at' => $now, 'created_at' => $now]
            );
        }
        self::$cache = null;

        return $rejected;
    }

    /** @return array<int, int[]> device_id => ticked port ids (a device without an entry = default selection) */
    public static function portSelection(): array
    {
        $raw = json_decode((string) self::get('ports'), true);
        $out = [];
        foreach (is_array($raw) ? $raw : [] as $did => $ids) {
            if ((int) $did > 0 && is_array($ids)) {
                $out[(int) $did] = array_values(array_map('intval', $ids));
            }
        }

        return $out;
    }

    /** @return int[] ids of the users who may edit the map besides the admins */
    public static function editors(): array
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) self::get('editors'))), fn ($i) => $i > 0));
    }

    /** @return int[] ids of the users who may only look at the map */
    public static function viewers(): array
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) self::get('viewers'))), fn ($i) => $i > 0));
    }

    /** 'edit' (admins and the listed editors), 'view' (listed viewers) or null: whoever is not on a list has no access to the map. */
    public static function role($user): ?string
    {
        if (! $user) {
            return null;
        }
        $id = (int) $user->user_id;
        if ($user->can('admin') || in_array($id, self::editors(), true)) {
            return 'edit';
        }

        return in_array($id, self::viewers(), true) ? 'view' : null;
    }

    public static function canEdit($user): bool
    {
        return self::role($user) === 'edit';
    }

    /** Devices a listed user sees on the map: the plugin's own lists decide, not the LibreNMS device permissions (the access check happens before). */
    public static function devices($user)
    {
        return \App\Models\Device::query();
    }

    /** @return int[] ids of the devices selected for the map */
    public static function selectedDevices(): array
    {
        $ids = array_filter(array_map('intval', explode(',', (string) self::get('devices'))), fn ($i) => $i > 0);

        return array_values(array_unique($ids));
    }

    /** Language of the plugin UI: setting, or the language of the LibreNMS user. */
    public static function locale(): string
    {
        $lang = (string) self::get('language');
        if (in_array($lang, ['en', 'sk'], true)) {
            return $lang;
        }
        $app = (string) app()->getLocale();

        return str_starts_with($app, 'sk') ? 'sk' : 'en';
    }
}
