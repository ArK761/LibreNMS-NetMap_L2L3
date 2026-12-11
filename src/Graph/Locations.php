<?php

namespace ArK761\NetMapL2L3\Graph;

/**
 * Locations on the map (per user): a tree of up to 4 levels: site > building > floor > server room.
 * Every device / own object is in at most one location (the most specific one); a location contains its children too.
 */
class Locations
{
    public const MAX = 300;

    public const DEPTH = 4;

    /** @return array<int, array{id: string, name: string, parent: ?string, color: ?string, collapsed: bool, members: string[]}> */
    /** The saved frame (canvas coordinates) the user sized; null = fitted around the devices. */
    private static function box(mixed $in): ?array
    {
        if (! is_array($in)) {
            return null;
        }
        $o = [];
        foreach (['x', 'y', 'w', 'h'] as $k) {
            if (! is_numeric($in[$k] ?? null)) {
                return null;
            }
            $o[$k] = (int) round(max(-100000, min(100000, (float) $in[$k])));
        }

        return $o['w'] > 0 && $o['h'] > 0 ? $o : null;
    }

    public static function clean(mixed $in): array
    {
        $rows = [];
        foreach (is_array($in) ? $in : [] as $l) {
            if (! is_array($l) || count($rows) >= self::MAX) {
                continue;
            }
            $id = is_string($l['id'] ?? null) && preg_match('/^l\d{1,9}$/', $l['id']) ? $l['id'] : null;
            $name = trim(is_string($l['name'] ?? null) ? $l['name'] : '');
            if ($id === null || $name === '' || isset($rows[$id])) {
                continue;
            }
            $rows[$id] = [
                'id' => $id,
                'name' => mb_substr($name, 0, 80),
                'parent' => is_string($l['parent'] ?? null) && preg_match('/^l\d{1,9}$/', $l['parent']) ? $l['parent'] : null,
                'color' => is_string($l['color'] ?? null) && preg_match('/^#[0-9a-f]{6}$/i', $l['color']) ? strtolower($l['color']) : null,
                'collapsed' => ! empty($l['collapsed']),
                'box' => self::box($l['box'] ?? null),
                'members' => array_values(array_unique(array_filter((array) ($l['members'] ?? []),
                    fn ($m) => is_string($m) && preg_match('/^[dm]:\d{1,10}$/', $m)))),
            ];
        }
        // parents must exist, no cycles, at most DEPTH levels (a too deep / broken parent -> top level)
        foreach ($rows as $id => $r) {
            $seen = [$id => true];
            $p = $r['parent'];
            $depth = 1;
            while ($p !== null) {
                if (! isset($rows[$p]) || isset($seen[$p]) || ++$depth > self::DEPTH) {
                    $rows[$id]['parent'] = null;
                    break;
                }
                $seen[$p] = true;
                $p = $rows[$p]['parent'];
            }
        }
        // a device is in one location only (first one wins)
        $used = [];
        foreach ($rows as $id => $r) {
            $rows[$id]['members'] = array_values(array_filter($r['members'], function ($m) use (&$used) {
                if (isset($used[$m])) {
                    return false;
                }

                return $used[$m] = true;
            }));
            $rows[$id]['members'] = array_slice($rows[$id]['members'], 0, 2000);
        }

        return array_values($rows);
    }
}
