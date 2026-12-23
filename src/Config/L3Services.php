<?php

namespace ArK761\NetMapL2L3\Config;

/**
 * DHCP, DNS resolver, VPN tunnels and NAT of a firewall / router config (pfSense config.xml, MikroTik export).
 * Pure functions. Passwords, pre-shared and private keys are NEVER read.
 *
 * Every list is a list of rows with fixed columns:
 *  dhcp: interface, kind (server|relay), range / target server, DNS, gateway, note
 *  dns:  service, interfaces, note
 *  vpn:  kind, name, local end, remote peer, remote networks, note
 *  nat:  kind, interface, source, destination, translated to, note
 */
class L3Services
{
    public const EMPTY = ['dhcp' => [], 'dns' => [], 'vpn' => [], 'nat' => [], 'aliases' => []];

    public static function pfsense(\SimpleXMLElement $x): array
    {
        $out = self::EMPTY;
        foreach ($x->aliases->alias ?? [] as $a) {   // named lists of addresses / networks / ports used in the rules
            $values = preg_split('/\s+/', trim((string) $a->address), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            if (! $values && trim((string) $a->url) !== '') {
                $values = [trim((string) $a->url)];
            }
            $details = explode('||', (string) $a->detail);
            $items = [];
            foreach ($values as $n => $v) {
                $d = trim($details[$n] ?? '');
                $items[] = [$v, str_starts_with($d, 'Entry added') ? '' : $d];   // pfSense writes that text by itself
            }
            $out['aliases'][(string) $a->name] = ['type' => (string) $a->type, 'descr' => trim((string) $a->descr), 'items' => $items];
        }
        $names = [];
        foreach ($x->interfaces->children() ?? [] as $key => $i) {
            $names[(string) $key] = trim((string) $i->descr) !== '' ? trim((string) $i->descr) : strtoupper((string) $key);
        }
        $if = fn ($keys) => implode(', ', array_map(fn ($k) => $names[$k] ?? $k, array_values(array_filter(array_map('trim', explode(',', (string) $keys))))));
        $list = fn ($nodes) => implode(', ', array_values(array_filter(array_map(fn ($n) => trim((string) $n), iterator_to_array($nodes, false)))));
        $off = fn (bool $disabled) => $disabled ? 'off' : '';

        foreach ($x->dhcpd->children() ?? [] as $key => $d) {
            if (! isset($d->enable)) {
                continue;
            }
            $static = isset($d->staticmap) ? count($d->staticmap) : 0;
            $out['dhcp'][] = [$if($key), 'server', trim($d->range->from.' - '.$d->range->to, ' -'), $list($d->dnsserver ?? []), (string) $d->gateway, $static ? 'static: '.$static : ''];
        }
        if (isset($x->dhcrelay->enable)) {
            $servers = implode(', ', array_values(array_filter(array_map('trim', explode(',', (string) $x->dhcrelay->server)))));
            foreach (array_filter(array_map('trim', explode(',', (string) $x->dhcrelay->interface))) as $k) {
                $out['dhcp'][] = [$if($k), 'relay', $servers, '', '', ''];   // one row per interface
            }
        }

        $system = $list($x->system->dnsserver ?? []);
        foreach (['unbound' => 'DNS resolver (unbound)', 'dnsmasq' => 'DNS forwarder (dnsmasq)'] as $k => $label) {
            if (isset($x->{$k}->enable)) {
                $ifs = (string) ($k === 'unbound' ? $x->{$k}->active_interface : $x->{$k}->interface);
                $note = ($k === 'unbound' && isset($x->{$k}->forwarding) ? 'forwarding; ' : '').($system !== '' ? 'upstream: '.$system : '');
                $out['dns'][] = [$label, $ifs === '' || $ifs === 'all' ? 'all' : $if($ifs), rtrim($note, '; ')];
            }
        }
        if (! $out['dns'] && $system !== '') {
            $out['dns'][] = ['DNS servers', '', $system];
        }

        $net = function ($id) use ($names): string {
            $type = (string) $id->type;
            if ($type === 'network') {
                return $id->address.'/'.$id->netbits;
            }

            return $type === 'address' ? (string) $id->address : ($names[$type] ?? $type).' net';
        };
        $phase2 = [];
        foreach ($x->ipsec->phase2 ?? [] as $p) {
            if (! isset($p->disabled)) {
                $phase2[(string) $p->ikeid][] = [$net($p->localid), $net($p->remoteid)];
            }
        }
        foreach ($x->ipsec->phase1 ?? [] as $p) {
            $nets = $phase2[(string) $p->ikeid] ?? [];
            $out['vpn'][] = ['IPsec', (string) $p->descr, trim($if($p->interface).' '.implode(', ', array_unique(array_column($nets, 0)))), (string) $p->{'remote-gateway'}, implode(', ', array_unique(array_column($nets, 1))), $off(isset($p->disabled))];
        }
        foreach ($x->openvpn->{'openvpn-server'} ?? [] as $s) {
            $out['vpn'][] = ['OpenVPN server', (string) $s->description, trim($if($s->interface).' '.$s->protocol.':'.$s->local_port.' '.$s->local_network), trim((string) $s->tunnel_network) !== '' ? 'tunnel '.$s->tunnel_network : '', (string) $s->remote_network, $off(isset($s->disable))];
        }
        foreach ($x->openvpn->{'openvpn-client'} ?? [] as $s) {
            $out['vpn'][] = ['OpenVPN client', (string) $s->description, trim($if($s->interface).' '.$s->tunnel_network), trim($s->server_addr.':'.$s->server_port, ':'), (string) $s->remote_network, $off(isset($s->disable))];
        }
        $wg = $x->installedpackages->wireguard ?? null;
        if ($wg) {
            $rows = function ($r) {
                $a = [];
                foreach ($r->row ?? [] as $n) {
                    $a[] = $n->address.'/'.$n->mask;
                }

                return implode(', ', $a);
            };
            foreach ($wg->tunnels->item ?? [] as $t) {
                $out['vpn'][] = ['WireGuard tunnel', trim($t->name.' '.$t->descr), trim($rows($t->addresses).' port '.$t->listenport), '', '', $off((string) $t->enabled === 'no')];
            }
            foreach ($wg->peers->item ?? [] as $p) {
                $out['vpn'][] = ['WireGuard peer', (string) $p->descr, (string) $p->tun, trim($p->endpoint.':'.$p->port, ':'), $rows($p->allowedips), $off((string) $p->enabled === 'no')];
            }
        }

        $end = function ($e) use ($names): string {
            if (isset($e->any)) {
                $a = 'any';
            } elseif ((string) $e->network !== '') {
                $n = (string) $e->network;
                $a = str_ends_with($n, 'ip') && isset($names[substr($n, 0, -2)]) ? $names[substr($n, 0, -2)].' address' : ($names[$n] ?? $n);
            } else {
                $a = (string) $e->address;
            }

            return trim((isset($e->not) ? '! ' : '').$a.((string) $e->port !== '' ? ' :'.$e->port : ''));
        };
        foreach ($x->nat->rule ?? [] as $r) {
            $out['nat'][] = ['port forward', $if($r->interface), $end($r->source), trim($r->protocol.' '.$end($r->destination)), trim($r->target.((string) $r->{'local-port'} !== '' ? ' :'.$r->{'local-port'} : '')), trim((string) $r->descr.(isset($r->disabled) ? ' [off]' : ''))];
        }
        foreach ($x->nat->onetoone ?? [] as $r) {
            $out['nat'][] = ['1:1', $if($r->interface), $end($r->source), isset($r->destination) ? $end($r->destination) : '', (string) $r->external, trim((string) $r->descr.(isset($r->disabled) ? ' [off]' : ''))];
        }
        $mode = (string) ($x->nat->outbound->mode ?? '');
        if ($mode !== '') {
            $out['nat'][] = ['outbound mode', '', '', '', $mode, ''];
        }
        if ($mode === 'advanced' || $mode === 'hybrid') {
            foreach ($x->nat->outbound->rule ?? [] as $r) {
                $out['nat'][] = ['outbound', $if($r->interface), $end($r->source), $end($r->destination), (string) $r->target !== '' ? (string) $r->target : 'interface address', trim((string) $r->descr.(isset($r->disabled) ? ' [off]' : ''))];
            }
        }

        // pfSense stores texts with HTML entities ("&gt;") inside CDATA: show the real characters
        array_walk_recursive($out, fn (&$v) => $v = is_string($v) ? html_entity_decode($v, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $v);

        return $out;
    }

    /** @param array<int, array{0: string, 1: string, 2: array<string, string>}> $lines [section, line, key=values] of a RouterOS export */
    public static function mikrotik(array $lines): array
    {
        $out = self::EMPTY;
        $pools = $nets = $ovpn = [];
        foreach ($lines as [$s, $line, $kv]) {
            if ($s === '/ip pool' && isset($kv['name'])) {
                $pools[$kv['name']] = $kv['ranges'] ?? '';
            } elseif ($s === '/ip dhcp-server network' && isset($kv['address'])) {
                $nets[] = $kv;
            }
        }
        $inNet = function (string $range, string $cidr): bool {
            [$n, $len] = explode('/', $cidr) + [1 => '32'];
            $ip = ip2long(trim(explode('-', explode(',', $range)[0])[0]));
            $n = ip2long($n);
            $mask = (int) $len === 0 ? 0 : (~0 << (32 - (int) $len)) & 0xFFFFFFFF;

            return $ip !== false && $n !== false && ($ip & $mask) === ($n & $mask);
        };
        $off = fn (array $kv) => ($kv['disabled'] ?? 'no') === 'yes' ? 'off' : '';

        foreach ($lines as [$s, $line, $kv]) {
            $add = str_starts_with($line, 'add');
            if ($s === '/ip dhcp-server' && $add && isset($kv['interface'])) {
                $range = $pools[$kv['address-pool'] ?? ''] ?? ($kv['address-pool'] ?? '');
                $net = [];
                foreach ($nets as $n) {
                    if ($range !== '' && $inNet($range, $n['address'])) {
                        $net = $n;
                    }
                }
                $out['dhcp'][] = [$kv['interface'], 'server', $range, $net['dns-server'] ?? '', $net['gateway'] ?? '', $off($kv)];
            } elseif ($s === '/ip dhcp-relay' && $add && isset($kv['interface'])) {
                $out['dhcp'][] = [$kv['interface'], 'relay', $kv['dhcp-server'] ?? '', '', '', $off($kv)];
            } elseif ($s === '/ip dns' && str_starts_with($line, 'set')) {
                if (isset($kv['servers']) || ($kv['allow-remote-requests'] ?? '') === 'yes') {
                    $out['dns'][] = [($kv['allow-remote-requests'] ?? '') === 'yes' ? 'DNS resolver (remote requests allowed)' : 'DNS servers', '', isset($kv['servers']) ? 'upstream: '.$kv['servers'] : ''];
                }
            } elseif ($s === '/interface wireguard' && $add && isset($kv['name'])) {
                $out['vpn'][] = ['WireGuard tunnel', $kv['name'], isset($kv['listen-port']) ? 'port '.$kv['listen-port'] : '', '', '', $off($kv)];
            } elseif ($s === '/interface wireguard peers' && $add) {
                $out['vpn'][] = ['WireGuard peer', $kv['comment'] ?? ($kv['name'] ?? ''), $kv['interface'] ?? '', isset($kv['endpoint-address']) ? $kv['endpoint-address'].(isset($kv['endpoint-port']) ? ':'.$kv['endpoint-port'] : '') : '', $kv['allowed-address'] ?? '', $off($kv)];
            } elseif ($s === '/ip ipsec peer' && $add) {
                $out['vpn'][] = ['IPsec peer', $kv['name'] ?? ($kv['comment'] ?? ''), $kv['local-address'] ?? '', $kv['address'] ?? '', '', $off($kv)];
            } elseif ($s === '/ip ipsec policy' && $add && isset($kv['dst-address'])) {
                $out['vpn'][] = ['IPsec policy', $kv['peer'] ?? '', $kv['src-address'] ?? '', '', $kv['dst-address'], $off($kv)];
            } elseif (preg_match('#^/interface (ovpn|l2tp|sstp|pptp)-client$#', $s, $m) && $add) {
                $out['vpn'][] = [strtoupper($m[1]).' client', $kv['name'] ?? '', '', $kv['connect-to'] ?? '', '', $off($kv)];
            } elseif (preg_match('#^/interface (ovpn|l2tp|sstp|pptp)-server server$#', $s, $m) && ($kv['enabled'] ?? '') === 'yes') {
                $ovpn[] = [strtoupper($m[1]).' server', '', isset($kv['port']) ? 'port '.$kv['port'] : '', '', '', ''];
            } elseif ($s === '/ip firewall nat' && $add) {
                $with = fn (string $a, string $p) => trim(($kv[$a] ?? '').(isset($kv[$p]) ? ' :'.$kv[$p] : ''));
                $out['nat'][] = [
                    ($kv['chain'] ?? '').' '.($kv['action'] ?? ''),
                    $kv['in-interface'] ?? ($kv['out-interface'] ?? ($kv['in-interface-list'] ?? ($kv['out-interface-list'] ?? ''))),
                    $with('src-address', 'src-port'),
                    trim(($kv['protocol'] ?? '').' '.$with('dst-address', 'dst-port')),
                    $with('to-addresses', 'to-ports'),
                    trim(($kv['comment'] ?? '').($off($kv) !== '' ? ' [off]' : '')),
                ];
            }
        }
        $out['vpn'] = array_merge($out['vpn'], $ovpn);

        return $out;
    }
}
