<?php

namespace ArK761\NetMapL2L3\Graph;

/**
 * Port-channel bundles on the map (per user): a logical link between two sides (one device or a group of devices each)
 * that collects existing physical links. {id, name, a: node ids, b: node ids, members: link ids, color, open}.
 */
class Bundles
{
    public const MAX = 300;

    /** @return array<int, array{id: string, name: string, a: string[], b: string[], members: string[], color: ?string, open: bool}> */
    public static function clean(mixed $in): array
    {
        $out = [];
        $seen = [];
        $used = [];
        foreach (is_array($in) ? $in : [] as $b) {
            if (! is_array($b) || count($out) >= self::MAX) {
                continue;
            }
            $id = is_string($b['id'] ?? null) && preg_match('/^b\d{1,9}$/', $b['id']) ? $b['id'] : null;
            $a = self::nodes($b['a'] ?? null);
            $z = self::nodes($b['b'] ?? null);
            if ($id === null || isset($seen[$id]) || ! $a || ! $z || array_intersect($a, $z)) {
                continue;
            }
            $seen[$id] = true;
            // a physical link belongs to one bundle only (the first one wins)
            $members = array_values(array_filter(array_unique(array_filter((array) ($b['members'] ?? []),
                fn ($m) => is_string($m) && preg_match('/^e:[\w.\-]{1,64}$/', $m))), function ($m) use (&$used) {
                    if (isset($used[$m])) {
                        return false;
                    }

                    return $used[$m] = true;
                }));
            $out[] = [
                'id' => $id,
                'name' => mb_substr(trim(is_string($b['name'] ?? null) ? $b['name'] : ''), 0, 80),
                'a' => $a,
                'b' => $z,
                'members' => array_slice($members, 0, 200),
                'color' => is_string($b['color'] ?? null) && preg_match('/^#[0-9a-f]{6}$/i', $b['color']) ? strtolower($b['color']) : null,
                'open' => ! empty($b['open']),
                'edge' => ! empty($b['edge']),
                'sa' => in_array($b['sa'] ?? null, ['top', 'bottom', 'left', 'right'], true) ? $b['sa'] : '',
                'sb' => in_array($b['sb'] ?? null, ['top', 'bottom', 'left', 'right'], true) ? $b['sb'] : '',
                'lag' => self::lags($b['lag'] ?? null, array_merge($a, $z)),
                'bend' => is_numeric($b['bend'] ?? null) ? max(-1.0, min(1.0, round((float) $b['bend'], 2))) : 0,
                'dx' => is_numeric($b['dx'] ?? null) ? max(-5000.0, min(5000.0, round((float) $b['dx'], 1))) : 0,
                'dy' => is_numeric($b['dy'] ?? null) ? max(-5000.0, min(5000.0, round((float) $b['dy'], 1))) : 0,
                'src' => is_string($b['src'] ?? null) && preg_match('/^e:[\w.\-]{1,64}$/', $b['src']) ? $b['src'] : null,
            ];
        }

        return $out;
    }

    /** @return array<string, string> device node id => name of its logical port-channel interface */
    private static function lags(mixed $in, array $allowed): array
    {
        $o = [];
        foreach (is_array($in) ? $in : [] as $k => $v) {
            if (is_string($k) && in_array($k, $allowed, true) && is_string($v) && trim($v) !== '') {
                $o[$k] = mb_substr(trim($v), 0, 120);
            }
        }

        return $o;
    }

    /** @return string[] */
    private static function nodes(mixed $in): array
    {
        return array_slice(array_values(array_unique(array_filter((array) $in, fn ($n) => is_string($n) && preg_match('/^[dm]:\d{1,10}$/', $n)))), 0, 50);
    }
}
