<?php

namespace ArK761\NetMapL2L3\Graph;

/**
 * Builds the L2 graph (nodes + edges) from plain arrays. No framework code here, so it is easy to test.
 *
 * Device:  ['device_id' => int, 'name' => string, 'type' => string, 'os' => string, 'status' => bool]
 * Link:    ['local_device_id' => int, 'local_port_id' => ?int, 'local_port' => string, 'local_speed' => ?int (bit/s),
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
     * @return array{nodes: array<int, array>, edges: array<int, array>}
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
        foreach ($links as $l) {
            $local = (int) $l['local_device_id'];
            if (! isset($selected[$local]) || ! isset($nodes['d:'.$local])) {
                continue; // only links of selected devices
            }

            $remote = isset($l['remote_device_id']) ? (int) $l['remote_device_id'] : 0;
            if ($remote === $local) {
                continue;
            }

            if ($remote && isset($byId[$remote])) {
                $to = 'd:'.$remote;
                if (! isset($selected[$remote])) {
                    if (! $showUnknown) {
                        continue;
                    }
                    $nodes[$to] ??= self::deviceNode($byId[$remote], 'outside');
                }
            } else {
                $host = strtolower(trim((string) ($l['remote_hostname'] ?? '')));
                if ($host === '' || ! $showUnknown || self::isJunkHost($host)) {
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

        ksort($nodes);
        ksort($edges);

        return ['nodes' => array_values($nodes), 'edges' => array_values($edges)];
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
            'title' => (string) $d['name'].($os !== '' ? "\n".$os : '')."\n".$status,
        ];
    }

    private static function edge(string $from, string $to, array $l): array
    {
        $speed = self::minSpeed($l['local_speed'] ?? null, $l['remote_speed'] ?? null);
        $in = max((float) ($l['local_in_bps'] ?? 0), (float) ($l['remote_out_bps'] ?? 0));
        $out = max((float) ($l['local_out_bps'] ?? 0), (float) ($l['remote_in_bps'] ?? 0));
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
        $a = $edge['from'].'|'.strtolower($edge['from_port']);
        $b = $edge['to'].'|'.strtolower($edge['to_port']);
        $key = $a <=> $b ? ($a < $b ? $a.'#'.$b : $b.'#'.$a) : $a.'#'.$b;
        $edge['id'] = 'e:'.substr(md5($key), 0, 12);

        return $key;
    }

    /** Fills what one direction missed (port id, speed, rates). */
    private static function merge(array $a, array $b): array
    {
        $a['from_port_id'] ??= $b['from_port_id'];
        $a['to_port_id'] ??= $b['to_port_id'];
        $a['speed'] ??= $b['speed'];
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
