<?php

namespace ArK761\NetMapL2L3\Support;

/**
 * Manual links and own objects inside a backup: {nodes: rows of manual_nodes, links: rows of manual_links}.
 * Rows are kept with their ids, so saved positions (m:<id>) and link looks (e:m<id>) still match after a restore.
 */
class ManualBackup
{
    /** @return array{nodes: array<int, array>, links: array<int, array>} */
    public static function read($db): array
    {
        $rows = fn (string $t) => $db->table($t)->orderBy('id')->get()->map(fn ($r) => (array) $r)->all();

        return ['nodes' => $rows('manual_nodes'), 'links' => $rows('manual_links')];
    }

    /** Replaces the current manual links and own objects by those of a backup. Call inside a transaction. */
    public static function write($db, array $data): void
    {
        foreach (['manual_nodes' => 'nodes', 'manual_links' => 'links'] as $table => $key) {
            $db->table($table)->delete();
            foreach ($data[$key] ?? [] as $row) {
                $db->table($table)->insert($row);
            }
        }
    }

    /** The stored JSON of a backup, or null for backups that have none. */
    public static function decode(?string $json): ?array
    {
        $d = $json === null ? null : json_decode($json, true);

        return is_array($d) && isset($d['nodes'], $d['links']) ? $d : null;
    }

    /**
     * What differs between the current state ($now) and a backup ($old), same meaning as the other parts of the diff:
     * add = only in the backup, del = only there now, chg = both but different.
     *
     * @param  array<string, string>  $deviceNames  "d:<id>" => name
     */
    public static function diff(array $now, array $old, array $deviceNames): array
    {
        $names = $deviceNames;
        foreach (array_merge($old['nodes'], $now['nodes']) as $n) {
            $names['m:'.$n['id']] = (string) $n['name'];
        }
        $link = function (array $l) use ($names): string {
            $end = fn ($side) => trim(($names[$l[$side.'_node']] ?? $l[$side.'_node']).' '.($l[$side.'_port'] ?? ''));

            return (($l['kind'] ?? '') === 'lag' ? ($l['label'] ?? '').': ' : '').$end('a').' ↔ '.$end('b');
        };

        return [
            'manual_links' => self::part($now['links'], $old['links'], $link),
            'manual_nodes' => self::part($now['nodes'], $old['nodes'], fn (array $n) => (string) $n['name']),
        ];
    }

    /** @return array{add: string[], del: string[], chg: string[]} */
    private static function part(array $now, array $old, callable $name): array
    {
        $byId = function (array $rows): array {
            $o = [];
            foreach ($rows as $r) {
                $o[(int) $r['id']] = $r;
            }

            return $o;
        };
        $a = $byId($now);
        $b = $byId($old);
        $plain = fn (array $r) => array_diff_key($r, ['created_at' => 1, 'updated_at' => 1]);
        $chg = [];
        foreach ($b as $id => $r) {
            if (isset($a[$id]) && $plain($a[$id]) != $plain($r)) {
                $chg[] = $name($r);
            }
        }

        return ['add' => array_values(array_map($name, array_diff_key($b, $a))), 'del' => array_values(array_map($name, array_diff_key($a, $b))), 'chg' => $chg];
    }
}
