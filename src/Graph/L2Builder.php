<?php

namespace ArK761\NetMapL2L3\Graph;

/**
 * Builds the L2 graph (nodes + edges) from plain arrays. No framework code here, so it is easy to test.
 *
 * Device:  ['device_id' => int, 'name' => string, 'type' => string, 'os' => string, 'status' => bool]
 * Options: selected (device ids), show_unknown, ports = [device_id => selected port ids] (no key = all ports of that device),
 *          stub_ports = [['device_id' => int, 'port_id' => int, 'name' => string]] selected ports without a neighbour.
 * Link:    ['local_lag_id' => ?int, 'local_lag_name' => ?string, (port-channel the local port belongs to)
 *           'local_device_id' => int, 'local_port_id' => ?int, 'local_port' => string, 'local_speed' => ?int (bit/s),
 *           'local_in_bps' => ?float, 'local_out_bps' => ?float,
 *           'remote_device_id' => ?int, 'remote_port_id' => ?int, 'remote_port' => string, 'remote_hostname' => string,
 *           'remote_speed' => ?int, 'remote_in_bps' => ?float, 'remote_out_bps' => ?float, 'protocol' => string]
 */
class L2Builder
{
    /**
     * @param  array<int, array>  $devices  selected devices AND known neighbours (selection decides who is "outside")
     * @param  array<int, array>  $links
     * @param  array{selected: int[], show_unknown?: bool}  $options
     * @return array{nodes: array<int, array>, edges: array<int, array>, stats: array<string, int>}
     */
    public static function build(array $devices, array $links, array $options): array
    {
        $selected = array_flip(array_map('intval', $options['selected'] ?? []));
        $showUnknown = (bool) ($options['show_unknown'] ?? true);

        $byId = [];
        foreach ($devices as $d) {
            $byId[(int) $d['device_id']] = $d;
        }

        $nodes = [];
        foreach ($selected as $id => $_) {
            if (isset($byId[$id])) {
                $nodes['d:'.$id] = self::deviceNode($byId[$id], 'selected');
            }
        }

        $edges = [];
        $stats = ['rows' => count($links), 'not_ticked' => 0, 'outside_hidden' => 0, 'junk' => 0, 'self' => 0, 'not_selected_device' => 0];
        $kept = self::applyPortSelection($links, $options['ports'] ?? []);
        $own = array_filter($links, fn ($l) => isset($selected[(int) $l['local_device_id']]));
        $membersInLags = array_sum(array_map(fn ($l) => ($l['kind'] ?? '') === 'lag' ? (int) ($l['members'] ?? 1) : 1, $kept));
        $stats['not_selected_device'] = count($links) - count($own);
        $stats['not_ticked'] = max(0, count($own) - $membersInLags);
        foreach ($kept as $l) {
            $local = (int) $l['local_device_id'];
            if (! isset($selected[$local]) || ! isset($nodes['d:'.$local])) {
                continue; // only links of selected devices
            }

            $remote = isset($l['remote_device_id']) ? (int) $l['remote_device_id'] : 0;
            if ($remote === $local) {
                $stats['self']++;
                continue;
            }

            if ($remote && isset($byId[$remote])) {
                $to = 'd:'.$remote;
                if (! isset($selected[$remote])) {
                    if (! $showUnknown) {
                        $stats['outside_hidden']++;
                        continue;
                    }
                    $nodes[$to] ??= self::deviceNode($byId[$remote], 'outside');
                }
            } else {
                $host = strtolower(trim((string) ($l['remote_hostname'] ?? '')));
                if ($host === '' || ! $showUnknown || self::isJunkHost($host)) {
                    $host !== '' && self::isJunkHost($host) ? $stats['junk']++ : $stats['outside_hidden']++;
                    continue;
                }
                $to = 'u:'.$host;
                $nodes[$to] ??= [
                    'id' => $to, 'label' => (string) $l['remote_hostname'], 'kind' => 'unknown', 'group' => 'unknown',
                    'status' => 'unknown', 'device_id' => null, 'title' => (string) $l['remote_hostname'],
                ];
            }

            $from = 'd:'.$local;
            $edge = self::edge($from, $to, $l);
            $key = self::edgeKey($edge);

            if (isset($edges[$key])) {
                $edges[$key] = self::merge($edges[$key], $edge); // the same link seen from both ends
            } else {
                $edges[$key] = $edge;
            }
        }

        foreach ($options['stub_ports'] ?? [] as $sp) {
            $dev = 'd:'.(int) $sp['device_id'];
            if (! isset($nodes[$dev])) {
                continue;
            }
            $id = 'p:'.(int) $sp['port_id'];
            $nodes[$id] = [
                'id' => $id, 'label' => '?', 'kind' => 'stub', 'group' => 'stub', 'status' => 'unknown', 'device_id' => null,
                'title' => (string) $sp['name'].' – '.'no neighbour',
            ];
            $edges['s#'.$id] = [
                'id' => 'e:s'.(int) $sp['port_id'], 'from' => $dev, 'to' => $id, 'from_port' => (string) $sp['name'], 'to_port' => '',
                'from_port_id' => (int) $sp['port_id'], 'to_port_id' => null, 'speed' => null, 'in_bps' => 0.0, 'out_bps' => 0.0,
                'util' => null, 'protocol' => '', 'source' => 'stub', 'kind' => 'stub', 'members' => 1,
            ];
        }

        foreach ($edges as &$e) {
            unset($e['endpoints'], $e['member_speed']);
        }
        unset($e);

        ksort($nodes);
        ksort($edges);

        return ['nodes' => array_values($nodes), 'edges' => array_values($edges), 'stats' => $stats];
    }

    /**
     * Keeps only the ports the user ticked. Links of the members of a ticked port-channel are collapsed into ONE link
     * (per neighbour). Devices without an entry in $selection keep all their links.
     *
     * @param  array<int, array>  $links
     * @param  array<int, int[]>  $selection  device_id => port ids
     * @return array<int, array>
     */
    public static function applyPortSelection(array $links, array $selection): array
    {
        $out = [];
        $groups = [];
        $lagByName = [];
        $lagById = [];
        foreach ($links as $l) {
            if ((int) ($l['local_lag_id'] ?? 0)) {
                $lg = ['id' => (int) $l['local_lag_id'], 'name' => (string) ($l['local_lag_name'] ?? 'LAG')];
                $lagByName[(int) $l['local_device_id'].'|'.strtolower((string) ($l['local_port'] ?? ''))] = $lg;
                if (! empty($l['local_port_id'])) {
                    $lagById[(int) $l['local_port_id']] = $lg;
                }
            }
        }
        foreach ($links as $l) {
            $d = (int) $l['local_device_id'];
            // which port-channel does the port on the other end belong to (if we know that device)?
            if (! empty($l['remote_device_id'])) {
                $rl = (! empty($l['remote_port_id']) ? ($lagById[(int) $l['remote_port_id']] ?? null) : null)
                    ?? $lagByName[(int) $l['remote_device_id'].'|'.strtolower((string) ($l['remote_port'] ?? ''))] ?? null;
                if ($rl) {
                    $l['remote_lag_id'] = $rl['id'];
                    $l['remote_lag_name'] = $rl['name'];
                }
            }
            $configured = array_key_exists($d, $selection);
            $set = $configured ? array_flip(array_map('intval', $selection[$d])) : [];
            $lag = (int) ($l['local_lag_id'] ?? 0);
            if (! $configured && ! $lag) {
                $out[] = $l; // no port selection and not a port-channel member: keep
                continue;
            }
            // no selection yet: a recognised port-channel is collapsed automatically
            if ($lag && (! $configured || isset($set[$lag]))) {
                $remote = ! empty($l['remote_device_id']) ? 'd:'.(int) $l['remote_device_id'] : 'u:'.strtolower(trim((string) ($l['remote_hostname'] ?? '')));
                $groups[$d.'|'.$lag.'|'.$remote][] = $l;
                continue;
            }
            $pid = (int) ($l['local_port_id'] ?? 0);
            if ($configured && $pid && isset($set[$pid])) {
                $out[] = $l;
            }
        }
        foreach ($groups as $rows) {
            $out[] = self::collapse($rows);
        }

        return $out;
    }

    /** Member links of one port-channel (same neighbour) -> one aggregated link. */
    private static function collapse(array $rows): array
    {
        $sum = function (string $k) use ($rows): float {
            return array_sum(array_map(fn ($r) => (float) ($r[$k] ?? 0), $rows));
        };
        $ports = [];
        $pairs = [];
        foreach ($rows as $r) {
            $pairs[] = [(string) ($r['local_port'] ?? ''), (string) ($r['remote_port'] ?? '')];
            if (($r['remote_port'] ?? '') !== '') {
                $ports[(string) $r['remote_port']] = true;
            }
        }
        $first = $rows[0];
        $remoteLag = (string) ($first['remote_lag_name'] ?? '');

        return [
            'remote_lag' => $remoteLag,
            'member_speed' => max($sum('local_speed'), $sum('remote_speed')) / max(1, count($rows)),
            'local_device_id' => $first['local_device_id'],
            'local_port_id' => (int) $first['local_lag_id'],
            'local_port' => (string) ($first['local_lag_name'] ?? 'LAG'),
            'local_speed' => (int) $sum('local_speed') ?: null,
            'local_in_bps' => $sum('local_in_bps'),
            'local_out_bps' => $sum('local_out_bps'),
            'remote_device_id' => $first['remote_device_id'] ?? null,
            'remote_port_id' => null,
            'remote_port' => $remoteLag !== '' ? $remoteLag : implode(', ', array_keys($ports)),
            'remote_hostname' => (string) ($first['remote_hostname'] ?? ''),
            'remote_speed' => (int) $sum('remote_speed') ?: null,
            'remote_in_bps' => $sum('remote_in_bps'),
            'remote_out_bps' => $sum('remote_out_bps'),
            'protocol' => (string) ($first['protocol'] ?? ''),
            'kind' => 'lag',
            'members' => count($rows),
            'member_pairs' => $pairs,
            'lag_src' => implode('+', array_values(array_unique(array_filter(array_map(fn ($r) => (string) ($r['local_lag_src'] ?? ''), $rows))))),
        ];
    }

    /** LLDP garbage instead of a name: "Not Advertised", a bare MAC address. */
    public static function isJunkHost(string $host): bool
    {
        return in_array($host, ['not advertised', 'not received', 'unknown', 'n/a', '-'], true)
            || (bool) preg_match('/^([0-9a-f]{2}[:\-. ]){5}[0-9a-f]{2}$/i', $host);
    }

    private static function deviceNode(array $d, string $group): array
    {
        $type = strtolower((string) ($d['type'] ?? ''));
        $os = strtolower((string) ($d['os'] ?? ''));
        $kind = $type === 'firewall' ? 'firewall' : (in_array($os, ['routeros', 'iosxe', 'ios'], true) && $type === 'router' ? 'router' : 'switch');
        $status = ! array_key_exists('status', $d) ? 'unknown' : ($d['status'] ? 'up' : 'down');

        return [
            'id' => 'd:'.(int) $d['device_id'],
            'label' => (string) $d['name'],
            'kind' => $kind,
            'group' => $group,
            'status' => $status,
            'device_id' => (int) $d['device_id'],
            'title' => (string) $d['name'].(! empty($d['hardware']) ? "\n".$d['hardware'] : ($os !== '' ? "\n".$os : ''))."\n".$status,
            'hardware' => (string) ($d['hardware'] ?? ''),
            'panel' => in_array($kind, ['switch', 'firewall'], true) ? ($d['panel'] ?? []) : [],
        ];
    }

    private static function edge(string $from, string $to, array $l): array
    {
        $speed = self::minSpeed($l['local_speed'] ?? null, $l['remote_speed'] ?? null);
        $in = max((float) ($l['local_in_bps'] ?? 0), (float) ($l['remote_out_bps'] ?? 0));
        $out = max((float) ($l['local_out_bps'] ?? 0), (float) ($l['remote_in_bps'] ?? 0));
        if (($l['kind'] ?? '') === 'lag' && ! empty($l['member_speed'])) {
            // port-channel: members x speed of one member (one end may report fewer members than the other)
            $speed = (int) round($l['member_speed'] * (int) ($l['members'] ?? 1));
        }
        $util = $speed ? min(1.0, max($in, $out) / $speed) : null;

        return [
            'id' => '',
            'from' => $from,
            'to' => $to,
            'from_port' => (string) ($l['local_port'] ?? ''),
            'to_port' => (string) ($l['remote_port'] ?? ''),
            'from_port_id' => isset($l['local_port_id']) ? (int) $l['local_port_id'] : null,
            'to_port_id' => isset($l['remote_port_id']) ? (int) $l['remote_port_id'] : null,
            'speed' => $speed,
            'in_bps' => $in,
            'out_bps' => $out,
            'util' => $util === null ? null : round($util, 4),
            'protocol' => (string) ($l['protocol'] ?? ''),
            'source' => 'auto',
            'kind' => (string) ($l['kind'] ?? 'link'),
            'members' => (int) ($l['members'] ?? 1),
            'lag_src' => (string) ($l['lag_src'] ?? ''),
            'remote_lag' => (string) ($l['remote_lag'] ?? ''),
            'member_speed' => (float) ($l['member_speed'] ?? 0),
            'endpoints' => array_map(fn ($p) => $from.'|'.strtolower($p[0]).'#'.$to.'|'.strtolower($p[1]), $l['member_pairs'] ?? []),
        ];
    }

    private static function minSpeed(mixed $a, mixed $b): ?int
    {
        $v = array_filter([(int) $a, (int) $b], fn ($x) => $x > 0);

        return $v ? min($v) : null;
    }

    /** Same key for both directions of one link: endpoints sorted, ports by name. */
    private static function edgeKey(array &$edge): string
    {
        if ($edge['kind'] === 'lag' && $edge['remote_lag'] !== '') {
            // both ends are known port-channels: one link per pair of port-channels
            $a = $edge['from'].'|'.strtolower($edge['from_port']);
            $b = $edge['to'].'|'.strtolower($edge['remote_lag']);
            $key = 'P#'.($a < $b ? $a.'#'.$b : $b.'#'.$a);
            $edge['id'] = 'e:'.substr(md5($key), 0, 12);

            return $key;
        }
        if ($edge['kind'] === 'lag') {
            // same key from both ends: every member cable as an unordered pair of endpoints
            $cables = array_map(function ($c) {
                [$x, $y] = explode('#', $c);

                return $x < $y ? $x.'#'.$y : $y.'#'.$x;
            }, $edge['endpoints']);
            sort($cables);
            $key = 'L#'.implode(';', $cables);
            $edge['id'] = 'e:'.substr(md5($key), 0, 12);

            return $key;
        }
        $a = $edge['from'].'|'.strtolower($edge['from_port']);
        $b = $edge['to'].'|'.strtolower($edge['to_port']);
        $key = $a <=> $b ? ($a < $b ? $a.'#'.$b : $b.'#'.$a) : $a.'#'.$b;
        $edge['id'] = 'e:'.substr(md5($key), 0, 12);

        return $key;
    }

    /** Fills what one direction missed (port id, speed, rates). */
    private static function merge(array $a, array $b): array
    {
        if ($a['kind'] === 'lag' && $b['kind'] === 'lag') {
            // the other end of the same port-channel: take its port-channel name as the remote name
            $a['to_port'] = $b['from_port'];
            $a['to_port_id'] = $b['from_port_id'];
            $norm = function (array $e): array {
                return array_map(function ($c) {
                    [$x, $y] = explode('#', $c);

                    return $x < $y ? $x.'#'.$y : $y.'#'.$x;
                }, $e['endpoints'] ?? []);
            };
            $a['endpoints'] = array_values(array_unique(array_merge($norm($a), $norm($b))));
            $a['members'] = max((int) $a['members'], (int) $b['members'], count($a['endpoints']));
            $ms = max($a['member_speed'], $b['member_speed']);
            $a['speed'] = $ms > 0 ? (int) round($ms * $a['members']) : max((int) $a['speed'], (int) $b['speed']);
        }
        $a['from_port_id'] ??= $b['from_port_id'];
        $a['to_port_id'] ??= $b['to_port_id'];
        $a['speed'] = $a['speed'] ?? $b['speed'];
        $a['in_bps'] = max($a['in_bps'], $b['in_bps']);
        $a['out_bps'] = max($a['out_bps'], $b['out_bps']);
        if ($a['speed']) {
            $a['util'] = round(min(1.0, max($a['in_bps'], $a['out_bps']) / $a['speed']), 4);
        }
        $a['protocol'] = $a['protocol'] === '' || $a['protocol'] === $b['protocol']
            ? $b['protocol'] ?: $a['protocol']
            : $a['protocol'].'+'.$b['protocol'];

        return $a;
    }
}
