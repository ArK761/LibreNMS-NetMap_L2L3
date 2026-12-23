<?php

namespace ArK761\NetMapL2L3\Config;

/**
 * IPv4 layer of a device config (as stored by Oxidized): interfaces with their addresses and VLANs, gateways, static routes.
 * Pure functions, read only. IPv6, VRF and dynamic routing (OSPF / BGP) are NOT read.
 *
 * Result: ['vendor' => string,
 *          'ifaces'   => [ ['name' => string, 'descr' => string, 'ips' => string[] (a.b.c.d/len), 'dhcp' => bool, 'vlan' => ?int, 'parent' => string, 'disabled' => bool] ],
 *          'gateways' => [ ['name' => string, 'ip' => string, 'iface' => string, 'descr' => string] ],
 *          'routes'   => [ ['dst' => string, 'via' => string, 'iface' => string, 'descr' => string, 'default' => bool, 'disabled' => bool] ]]
 */
class L3Parser
{
    public static function parse(string $config): array
    {
        $config = str_replace(["\r\n", "\r"], "\n", $config);
        if (preg_match('/<pfsense>|<interfaces>/i', $config)) {
            return self::pfsense($config);
        }
        if (preg_match('/^\/(interface|ip)\s/m', $config)) {
            return self::mikrotik($config);
        }

        return self::cli($config);
    }

    private static function empty(string $vendor): array
    {
        return ['vendor' => $vendor, 'ifaces' => [], 'gateways' => [], 'routes' => []] + L3Services::EMPTY;
    }

    /** "255.255.255.0" -> 24; "24" -> 24; invalid -> null */
    private static function prefix(string $mask): ?int
    {
        $mask = trim($mask);
        if (preg_match('/^\d{1,2}$/', $mask)) {
            return (int) $mask <= 32 ? (int) $mask : null;
        }
        if (! filter_var($mask, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return null;
        }
        $bin = sprintf('%032b', ip2long($mask));
        if (! preg_match('/^1*0*$/', $bin)) {
            return null;   // wildcard mask or invalid
        }

        return substr_count($bin, '1');
    }

    private static function isV4(string $ip): bool
    {
        return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4);
    }

    /** @return string[] natural sort helper for interface names */
    private static function sortIfaces(array &$list): void
    {
        usort($list, fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));
    }

    /** pfSense config.xml */
    private static function pfsense(string $config): array
    {
        $out = self::empty('pfsense');
        $prev = libxml_use_internal_errors(true);
        $x = simplexml_load_string($config, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (! $x) {
            return $out;
        }

        $vlans = [];   // vlanif => [tag, parent]
        foreach ($x->vlans->vlan ?? [] as $v) {
            $vlans[(string) $v->vlanif] = [(int) $v->tag, (string) $v->{'if'}];
        }
        $gwIp = [];
        foreach ($x->gateways->gateway_item ?? [] as $g) {
            if (strtolower((string) $g->ipprotocol) === 'inet6') {
                continue;
            }
            $name = (string) $g->name;
            $ip = (string) $g->gateway;
            $out['gateways'][] = ['name' => $name, 'ip' => $ip, 'iface' => (string) $g->interface, 'descr' => (string) $g->descr];
            $gwIp[$name] = $ip;
            if (isset($g->defaultgw)) {
                $out['routes'][] = ['dst' => '0.0.0.0/0', 'via' => $ip !== '' ? $ip : $name, 'iface' => (string) $g->interface, 'descr' => 'default gateway '.$name, 'default' => true, 'disabled' => isset($g->disabled)];
            }
        }

        $byKey = [];
        foreach ($x->interfaces->children() ?? [] as $key => $i) {
            $ifname = (string) $i->{'if'};
            $ip = trim((string) $i->ipaddr);
            $row = ['name' => $ifname !== '' ? $ifname : (string) $key, 'descr' => trim((string) $i->descr) !== '' ? trim((string) $i->descr) : strtoupper((string) $key),
                'ips' => [], 'dhcp' => false, 'vlan' => null, 'parent' => '', 'disabled' => ! isset($i->enable), 'key' => (string) $key];
            if (self::isV4($ip)) {
                $len = self::prefix((string) $i->subnet);
                $row['ips'][] = $ip.($len !== null ? '/'.$len : '');
            } elseif ($ip !== '') {
                $row['dhcp'] = true;   // dhcp / pppoe / ... = the address is not in the config
                $row['mode'] = $ip;
            }
            if (isset($vlans[$ifname])) {
                [$row['vlan'], $row['parent']] = $vlans[$ifname];
            } elseif (preg_match('/^(.+)\.(\d{1,4})$/', $ifname, $m)) {
                $row['vlan'] = (int) $m[2];
                $row['parent'] = $m[1];
            }
            $byKey[(string) $key] = count($out['ifaces']);
            $out['ifaces'][] = $row;
        }
        foreach ($x->virtualip->vip ?? [] as $v) {   // additional addresses on an interface
            $k = (string) $v->interface;
            $ip = (string) $v->subnet;
            if (isset($byKey[$k]) && self::isV4($ip)) {
                $out['ifaces'][$byKey[$k]]['ips'][] = $ip.'/'.(int) $v->subnet_bits.' (VIP '.(string) $v->mode.')';
            }
        }

        foreach ($x->staticroutes->route ?? [] as $r) {
            $gw = (string) $r->gateway;
            $out['routes'][] = ['dst' => (string) $r->network, 'via' => ($gwIp[$gw] ?? '') !== '' ? $gwIp[$gw].' ('.$gw.')' : $gw, 'iface' => '', 'descr' => (string) $r->descr, 'default' => false, 'disabled' => isset($r->disabled)];
        }

        $out = array_merge($out, L3Services::pfsense($x));
        array_walk_recursive($out, fn (&$v) => $v = is_string($v) ? html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $v);

        return $out;
    }

    /** MikroTik RouterOS export: /ip address, /ip route, /interface vlan, /ip dhcp-client. */
    private static function mikrotik(string $config): array
    {
        $out = self::empty('routeros');
        $config = preg_replace('/\\\\\n\s*/', '', $config) ?? $config;
        $section = '';
        $by = [];
        $iface = function (string $name) use (&$by, &$out): int {
            if (! isset($by[$name])) {
                $by[$name] = count($out['ifaces']);
                $out['ifaces'][] = ['name' => $name, 'descr' => '', 'ips' => [], 'dhcp' => false, 'vlan' => null, 'parent' => '', 'disabled' => false];
            }

            return $by[$name];
        };
        $vlans = [];
        $lines = [];
        foreach (explode("\n", $config) as $raw) {
            $line = trim($raw);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if ($line[0] === '/') {
                $section = preg_replace('/\s+/', ' ', $line);
                continue;
            }
            $lines[] = [$section, $line, self::kv($line)];
        }
        foreach ($lines as [$sec, $line, $kv]) {
            if ($sec === '/interface vlan' && str_starts_with($line, 'add') && isset($kv['name'])) {
                $vlans[$kv['name']] = [(int) ($kv['vlan-id'] ?? 0), $kv['interface'] ?? ''];
            }
        }
        foreach ($lines as [$sec, $line, $kv]) {
            if ($sec === '/ip address' && str_starts_with($line, 'add') && isset($kv['address'], $kv['interface'])) {
                if (! self::isV4(explode('/', $kv['address'])[0])) {
                    continue;
                }
                $i = $iface($kv['interface']);
                $out['ifaces'][$i]['ips'][] = $kv['address'];
                if (! empty($kv['comment']) && $out['ifaces'][$i]['descr'] === '') {
                    $out['ifaces'][$i]['descr'] = $kv['comment'];
                }
                if (($kv['disabled'] ?? 'no') === 'yes') {
                    $out['ifaces'][$i]['disabled'] = true;
                }
            } elseif ($sec === '/ip dhcp-client' && str_starts_with($line, 'add') && isset($kv['interface'])) {
                $i = $iface($kv['interface']);
                $out['ifaces'][$i]['dhcp'] = true;
                $out['ifaces'][$i]['mode'] = 'dhcp';
            } elseif ($sec === '/ip route' && str_starts_with($line, 'add') && (isset($kv['dst-address']) || isset($kv['gateway']))) {
                $dst = $kv['dst-address'] ?? '0.0.0.0/0';
                $out['routes'][] = ['dst' => $dst, 'via' => $kv['gateway'] ?? '', 'iface' => '', 'descr' => $kv['comment'] ?? '', 'default' => $dst === '0.0.0.0/0', 'disabled' => ($kv['disabled'] ?? 'no') === 'yes'];
            }
        }
        foreach ($out['ifaces'] as &$r) {
            if (isset($vlans[$r['name']])) {
                [$r['vlan'], $r['parent']] = $vlans[$r['name']];
            }
        }
        unset($r);
        self::sortIfaces($out['ifaces']);

        return array_merge($out, L3Services::mikrotik($lines));
    }

    /** @return array<string, string> */
    private static function kv(string $line): array
    {
        $kv = [];
        if (preg_match_all('/([A-Za-z][\w-]*)=("(?:[^"\\\\]|\\\\.)*"|[^\s\]]+)/', $line, $m, PREG_SET_ORDER)) {
            foreach ($m as $p) {
                $kv[$p[1]] = trim($p[2], '"');
            }
        }

        return $kv;
    }

    /** Dell OS10 / N-series / Cisco-like CLI: "interface X" blocks with "ip address", global "ip route". */
    private static function cli(string $config): array
    {
        $out = self::empty('cli');
        $cur = null;
        foreach (explode("\n", $config) as $raw) {
            $line = trim($raw);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if (preg_match('/^interface\s+(.+)$/i', $line, $m)) {
                $name = trim($m[1]);
                if (preg_match('/^range\s/i', $name)) {
                    $cur = null;
                    continue;
                }
                $cur = count($out['ifaces']);
                $vlan = preg_match('/^vlan\s*(\d+)$/i', $name, $vm) ? (int) $vm[1] : null;
                $out['ifaces'][] = ['name' => $name, 'descr' => '', 'ips' => [], 'dhcp' => false, 'vlan' => $vlan, 'parent' => '', 'disabled' => false];
                continue;
            }
            if ($line === 'exit' || $line === '!' || $line === 'end') {
                $cur = null;
                continue;
            }
            if (preg_match('/^ip\s+route\s+(\S+)\s+(\S+)(?:\s+(\S+))?/i', $line, $m)) {
                $cur = null;
                // "ip route 10.0.0.0/8 10.1.1.1" (Dell OS10) or "ip route 10.0.0.0 255.0.0.0 10.1.1.1" (Cisco-like)
                if (str_contains($m[1], '/')) {
                    $dst = $m[1];
                    $via = $m[2];
                } else {
                    $len = self::prefix($m[2]);
                    $dst = $m[1].($len !== null ? '/'.$len : '');
                    $via = $m[3] ?? '';
                }
                $out['routes'][] = ['dst' => $dst, 'via' => $via, 'iface' => '', 'descr' => '', 'default' => $dst === '0.0.0.0/0', 'disabled' => false];
                continue;
            }
            if ($cur === null) {
                continue;
            }
            if (preg_match('/^ip\s+address\s+(\d+\.\d+\.\d+\.\d+)\/(\d+)/i', $line, $m)) {
                $out['ifaces'][$cur]['ips'][] = $m[1].'/'.$m[2];
            } elseif (preg_match('/^ip\s+address\s+(\d+\.\d+\.\d+\.\d+)\s+(\d+\.\d+\.\d+\.\d+)/i', $line, $m)) {
                $len = self::prefix($m[2]);
                $out['ifaces'][$cur]['ips'][] = $m[1].($len !== null ? '/'.$len : '');
            } elseif (preg_match('/^ip\s+address\s+dhcp/i', $line)) {
                $out['ifaces'][$cur]['dhcp'] = true;
                $out['ifaces'][$cur]['mode'] = 'dhcp';
            } elseif (preg_match('/^description\s+(.*)$/i', $line, $m)) {
                $out['ifaces'][$cur]['descr'] = trim($m[1], " \t\"'");
            } elseif (strtolower($line) === 'shutdown') {
                $out['ifaces'][$cur]['disabled'] = true;
            }
        }
        // only interfaces that carry a Layer 3 address (a switch has hundreds of plain ports)
        $out['ifaces'] = array_values(array_filter($out['ifaces'], fn ($r) => $r['ips'] || $r['dhcp']));
        self::sortIfaces($out['ifaces']);

        return $out;
    }
}
