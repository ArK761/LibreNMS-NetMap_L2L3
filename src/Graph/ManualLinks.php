<?php

namespace ArK761\NetMapL2L3\Graph;

/**
 * Links drawn by hand in the map (between two devices on the map): a plain link or a port-channel with member ports.
 * A manual link wins over an automatic one between the same ports / the same port-channel. Pure functions, easy to test.
 */
class ManualLinks
{
    public const MAX_MEMBERS = 32;

    /** "Port-channel 5", "port-channel5", "Po5" -> "po5"; "ethernet1/1/49" -> "ethernet1/1/49"; "e1/1/49" -> "ethernet1/1/49". */
    public static function canon(string $port): string
    {
        $p = strtolower(preg_replace('/\s+/', '', $port) ?? '');
        if (preg_match('/^(?:po|port-?channel)(\d+)$/', $p, $m)) {
            return 'po'.$m[1];
        }
        if (preg_match('/^e(\d.*)$/', $p, $m)) {
            return 'ethernet'.$m[1];
        }

        return $p;
    }

    /**
     * @param  array<int, array>  $edges  edges of the graph (L2Builder output)
     * @param  array<string, true>  $nodeIds  ids of the nodes on the map
     * @param  array<int, array{id:int, a_node:string, b_node:string, a_port:?string, b_port:?string, a_ports:array, b_ports:array, kind:string, speed:?int, label:?string, note:?string}>  $manual
     * @return array<int, array>
     */
    public static function apply(array $edges, array $nodeIds, array $manual): array
    {
        $out = [];
        $replace = [];   // "nodeA|port#nodeB|port" (both orders) of automatic edges to drop
        $add = [];
        foreach ($manual as $m) {
            if (! isset($nodeIds[$m['a_node']], $nodeIds[$m['b_node']]) || $m['a_node'] === $m['b_node']) {
                continue;   // a device that is no longer on the map
            }
            $lag = $m['kind'] === 'lag';
            $aName = $lag ? (string) ($m['label'] ?? '') : (string) ($m['a_port'] ?? '');
            $bName = $lag ? (string) ($m['label'] ?? '') : (string) ($m['b_port'] ?? '');
            $members = $lag ? max(count($m['a_ports']), count($m['b_ports']), 1) : 1;
            foreach (self::names($m) as [$pa, $pb]) {
                $replace[$m['a_node'].'|'.$pa.'#'.$m['b_node'].'|'.$pb] = true;
                $replace[$m['b_node'].'|'.$pb.'#'.$m['a_node'].'|'.$pa] = true;
            }
            $speed = $m['speed'] ? (int) $m['speed'] : null;
            $add[] = [
                'id' => 'e:m'.(int) $m['id'],
                'from' => $m['a_node'], 'to' => $m['b_node'],
                'from_port' => $aName, 'to_port' => $bName,
                'from_port_id' => null, 'to_port_id' => null,
                'speed' => $speed, 'in_bps' => 0.0, 'out_bps' => 0.0, 'util' => null,
                'protocol' => 'manual', 'source' => 'manual', 'kind' => $lag ? 'lag' : 'link', 'members' => $members,
                'lag_src' => 'manual', 'remote_lag' => '',
                'manual_id' => (int) $m['id'],
                'a_ports' => array_values($m['a_ports']), 'b_ports' => array_values($m['b_ports']),
                'note' => (string) ($m['note'] ?? ''),
            ];
        }
        foreach ($edges as $e) {
            $k = $e['from'].'|'.self::canon((string) $e['from_port']).'#'.$e['to'].'|'.self::canon((string) $e['to_port']);
            if (($e['source'] ?? '') !== 'stub' && isset($replace[$k])) {
                continue;
            }
            $out[] = $e;
        }
        // port-channel members: any automatic link that starts at a member port belongs to the manual port-channel
        $memberOf = [];
        foreach ($manual as $m) {
            if ($m['kind'] === 'lag' && isset($nodeIds[$m['a_node']], $nodeIds[$m['b_node']])) {
                foreach ($m['a_ports'] as $p) {
                    $memberOf[$m['a_node'].'|'.self::canon($p)] = $m['b_node'];
                }
                foreach ($m['b_ports'] as $p) {
                    $memberOf[$m['b_node'].'|'.self::canon($p)] = $m['a_node'];
                }
            }
        }
        if ($memberOf) {
            $out = array_values(array_filter($out, function ($e) use ($memberOf) {
                $f = $memberOf[$e['from'].'|'.self::canon((string) $e['from_port'])] ?? null;
                $t = $memberOf[$e['to'].'|'.self::canon((string) $e['to_port'])] ?? null;

                return ! (($f !== null && $f === $e['to']) || ($t !== null && $t === $e['from']));
            }));
        }

        return array_merge($out, $add);
    }

    /** Port name pairs a manual link stands for (canonical). @return array<int, array{0:string,1:string}> */
    private static function names(array $m): array
    {
        if ($m['kind'] === 'lag') {
            $n = self::canon((string) ($m['label'] ?? ''));

            return $n !== '' ? [[$n, $n]] : [];
        }

        return [[self::canon((string) ($m['a_port'] ?? '')), self::canon((string) ($m['b_port'] ?? ''))]];
    }

    /** Cleans one link coming from the browser. @return array|string the row to store, or an error code */
    public static function clean(array $in): array|string
    {
        $kind = ($in['kind'] ?? '') === 'lag' ? 'lag' : 'link';
        $a = (string) ($in['a_node'] ?? '');
        $b = (string) ($in['b_node'] ?? '');
        if (! preg_match('/^d:\d{1,10}$/', $a) || ! preg_match('/^d:\d{1,10}$/', $b) || $a === $b) {
            return 'nodes';
        }
        $port = fn ($v) => mb_substr(trim((string) $v), 0, 64);
        $list = function ($v) use ($port) {
            $v = is_array($v) ? $v : preg_split('/[\s,;]+/', (string) $v);
            $v = array_values(array_unique(array_filter(array_map($port, (array) $v), fn ($x) => $x !== '')));

            return array_slice($v, 0, self::MAX_MEMBERS);
        };
        $row = [
            'a_node' => $a, 'b_node' => $b, 'kind' => $kind, 'map' => 'l2',
            'a_port' => null, 'b_port' => null, 'a_ports' => null, 'b_ports' => null,
            'speed' => is_numeric($in['speed'] ?? null) && $in['speed'] > 0 ? (int) min((float) $in['speed'], 1e13) : null,
            'label' => null,
            'note' => mb_substr(trim((string) ($in['note'] ?? '')), 0, 255) ?: null,
        ];
        if ($kind === 'lag') {
            $row['label'] = mb_substr(trim((string) ($in['label'] ?? '')), 0, 64);
            $ap = $list($in['a_ports'] ?? []);
            $bp = $list($in['b_ports'] ?? []);
            if ($row['label'] === '' || (! $ap && ! $bp)) {
                return 'lag';
            }
            $row['a_ports'] = json_encode($ap);
            $row['b_ports'] = json_encode($bp);
        } else {
            $row['a_port'] = $port($in['a_port'] ?? '') ?: null;
            $row['b_port'] = $port($in['b_port'] ?? '') ?: null;
            if ($row['a_port'] === null || $row['b_port'] === null) {
                return 'ports';
            }
        }

        return $row;
    }

    /** Stored row -> array for apply(). */
    public static function fromRow(object|array $r): array
    {
        $r = (array) $r;

        return [
            'id' => (int) $r['id'], 'a_node' => (string) $r['a_node'], 'b_node' => (string) $r['b_node'],
            'a_port' => $r['a_port'] ?? null, 'b_port' => $r['b_port'] ?? null,
            'a_ports' => json_decode((string) ($r['a_ports'] ?? '[]'), true) ?: [],
            'b_ports' => json_decode((string) ($r['b_ports'] ?? '[]'), true) ?: [],
            'kind' => (string) ($r['kind'] ?? 'link'), 'speed' => isset($r['speed']) ? (int) $r['speed'] : null,
            'label' => $r['label'] ?? null, 'note' => $r['note'] ?? null,
        ];
    }
}
