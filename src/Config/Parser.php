<?php

namespace ArK761\NetMapL2L3\Config;

/**
 * Reads what the map needs from a device config (as stored by Oxidized): port-channels with their member ports
 * and port descriptions. Pure functions, no framework, easy to test.
 *
 * Supported: Dell (OS10 "interface ethernet1/1/1", N-series/OS6 "interface Te1/0/1"), Cisco-like CLI, MikroTik RouterOS export.
 * VLANs are NOT read here (VLAN layer comes later).
 *
 * Result: ['vendor' => string,
 *          'lags'   => [ lagKey => ['names' => [candidate names, normalised], 'members' => [port names, normalised], 'description' => string] ],
 *          'desc'   => [ normalised port name => description ]]
 */
class Parser
{
    /** Lower case, without spaces: "Port-channel 10" -> "port-channel10", "Te1/0/1" -> "te1/0/1". */
    public static function norm(string $name): string
    {
        return strtolower(preg_replace('/\s+/', '', trim($name)) ?? '');
    }

    public static function parse(string $config): array
    {
        $config = str_replace(["\r\n", "\r"], "\n", $config);
        if (preg_match('/<pfsense>|<laggs>/i', $config)) {
            $out = self::pfsense($config);
        } elseif (preg_match('/^\/interface\s/m', $config)) {
            $out = self::mikrotik($config);
        } else {
            $out = self::cli($config);
        }
        $out['l3'] = L3Parser::parse($config);   // interfaces with IPv4 addresses, gateways, static routes

        return $out;
    }

    /** pfSense config.xml: <laggs><lagg><members>ix0,ix1</members><laggif>lagg0</laggif>. */
    private static function pfsense(string $config): array
    {
        $out = ['vendor' => 'pfsense', 'lags' => [], 'desc' => [], 'ports' => []];
        if (preg_match_all('/<lagg>(.*?)<\/lagg>/is', $config, $blocks)) {
            foreach ($blocks[1] as $b) {
                if (!preg_match('/<laggif>\s*([^<\s]+)\s*<\/laggif>/i', $b, $n)) {
                    continue;
                }
                $lag = self::lag([self::norm($n[1])]);
                if (preg_match('/<members>([^<]*)<\/members>/i', $b, $m)) {
                    foreach (preg_split('/[\s,]+/', trim($m[1]), -1, PREG_SPLIT_NO_EMPTY) as $port) {
                        $lag['members'][] = self::norm($port);
                    }
                }
                if (preg_match('/<descr>([^<]*)<\/descr>/i', $b, $d)) {
                    $lag['description'] = trim($d[1]);
                }
                $out['lags'][self::norm($n[1])] = $lag;
            }
        }

        if (preg_match('/<interfaces>.*?<wan>(.*?)<\/wan>/is', $config, $w) && preg_match('/<if>\s*([^<\s]+)\s*<\/if>/i', $w[1], $i)) {
            $out['wan'] = [self::norm($i[1])];   // physical port (or "port.vlan" when the WAN runs in a VLAN)
        }

        return $out;
    }

    /** Dell OS10 / N-series / Cisco-like: blocks "interface X" ... "exit" or "!". */
    private static function cli(string $config): array
    {
        $out = ['vendor' => 'cli', 'lags' => [], 'desc' => [], 'ports' => []];
        $curPort = null;
        $cur = null;
        $curLag = null;
        $vlt = false;   // inside "vlt-domain": the VLTi is port-channel1000, built from the discovery-interface ports (no channel-group lines)

        foreach (explode("\n", $config) as $raw) {
            $line = trim($raw);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if (preg_match('/^vlt-domain\s+\d+/i', $line)) {
                $vlt = true;
                $cur = null;
                $curPort = null;
                $curLag = null;
                continue;
            }
            if ($vlt && preg_match('/^discovery-interface\s+(.+)$/i', $line, $m)) {
                $out['lags'][1000] ??= self::lag(self::dellNames(1000));
                foreach (self::portList($m[1]) as $port) {
                    $out['lags'][1000]['members'][] = self::norm($port);
                }
                continue;
            }
            if (preg_match('/^interface\s+(.+)$/i', $line, $m)) {
                $vlt = false;
                $cur = null;
                $curLag = null;
                $curPort = null;
                $name = trim($m[1]);
                if (preg_match('/^range\s/i', $name)) {
                    continue; // "interface range ..." is not expanded
                }
                if (preg_match('/^(?:port-?channel|po)\s*(\d+)$/i', $name, $lm)) {
                    $curLag = (int) $lm[1];
                    $out['lags'][$curLag] ??= self::lag(self::dellNames($curLag));
                    $cur = self::norm($name);
                } else {
                    $cur = self::norm($name);
                    if (preg_match('/^(ethernet|gigabitethernet|tengigabitethernet|twentyfivegige|fortygige|hundredgige|eth|gi|te|tw|fo|hu|fa)\s*\d/i', $name)) {
                        $curPort = $name;
                        $out['ports'][$name] ??= false;   // false = shut down / not enabled
                    }
                }
                continue;
            }
            if ($line === 'exit' || $line === '!' || $line === 'end') {
                $vlt = false;
                $curPort = null;
                $cur = null;
                $curLag = null;
                continue;
            }
            if ($cur === null) {
                continue;
            }
            if ($curPort !== null && strtolower($line) === 'no shutdown') {
                $out['ports'][$curPort] = true;
            }
            if (preg_match('/^description\s+(.*)$/i', $line, $m)) {
                $text = trim($m[1], " \t\"'");
                $out['desc'][$cur] = $text;
                if ($curLag !== null) {
                    $out['lags'][$curLag]['description'] = $text;
                }
            } elseif (preg_match('/^channel-group\s+(\d+)/i', $line, $m)) {
                $n = (int) $m[1];
                $out['lags'][$n] ??= self::lag(self::dellNames($n));
                $out['lags'][$n]['members'][] = $cur;
            }
        }

        return $out;
    }

    /** MikroTik RouterOS export: /interface bonding (slaves=), /interface ethernet (comment=). */
    private static function mikrotik(string $config): array
    {
        $out = ['vendor' => 'routeros', 'lags' => [], 'desc' => [], 'ports' => []];
        $config = preg_replace('/\\\\\n\s*/', '', $config) ?? $config; // long lines are wrapped with a backslash
        $section = '';

        foreach (explode("\n", $config) as $raw) {
            $line = trim($raw);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if ($line[0] === '/') {
                $section = preg_replace('/\s+/', ' ', $line);
                continue;
            }
            $kv = self::keyValues($line);
            if (preg_match('#^/interface (ethernet|ether)#', $section) && isset($kv['default-name']) && preg_match('/^(ether|sfp|qsfp|combo)/i', $kv['default-name'])) {
                $out['ports'][$kv['default-name']] = ($kv['disabled'] ?? 'no') !== 'yes';
            }

            if ($section === '/interface bonding' && str_starts_with($line, 'add') && isset($kv['name'])) {
                $out['lags'][$kv['name']] = self::lag([self::norm($kv['name'])]);
                $out['lags'][$kv['name']]['members'] = array_map([self::class, 'norm'], array_filter(explode(',', $kv['slaves'] ?? '')));
                $out['lags'][$kv['name']]['description'] = $kv['comment'] ?? '';
                if (! empty($kv['comment'])) {
                    $out['desc'][self::norm($kv['name'])] = $kv['comment'];
                }
            } elseif (preg_match('#^/interface (ethernet|ether|sfp|wireless)#', $section) && isset($kv['comment'])) {
                // set [ find default-name=ether1 ] comment=...   or   set ether1 comment=...
                $name = $kv['default-name'] ?? $kv['name'] ?? null;
                if ($name === null && preg_match('/^set\s+(?!\[)(\S+)/', $line, $m)) {
                    $name = $m[1];
                }
                if ($name !== null) {
                    $out['desc'][self::norm($name)] = $kv['comment'];
                }
            }
        }

        return $out;
    }

    /** @return array<string, string> key=value pairs, values may be "quoted with spaces" */
    private static function keyValues(string $line): array
    {
        $kv = [];
        if (preg_match_all('/([A-Za-z][\w-]*)=("(?:[^"\\\\]|\\\\.)*"|[^\s\]]+)/', $line, $m, PREG_SET_ORDER)) {
            foreach ($m as $p) {
                $kv[$p[1]] = trim($p[2], '"');
            }
        }

        return $kv;
    }

    /** Names LibreNMS may use for Dell port-channel N. */
    /**
     * "ethernet1/1/49-1/1/52" / "ethernet 1/1/49-52" / "ethernet1/1/49,ethernet1/1/51" -> list of port names.
     *
     * @return string[]
     */
    private static function portList(string $text): array
    {
        $out = [];
        $kind = 'ethernet';
        foreach (explode(',', $text) as $item) {
            $item = trim($item);
            if (! preg_match('/^(?:([a-z\-]+)\s*)?(\d+(?:\/\d+)*\/)?(\d+)(?:\s*-\s*(?:\d+(?:\/\d+)*\/)?(\d+))?$/i', $item, $m)) {
                continue;
            }
            $kind = $m[1] !== '' ? $m[1] : $kind;
            $prefix = $m[2];
            $from = (int) $m[3];
            $to = isset($m[4]) && $m[4] !== '' ? (int) $m[4] : $from;
            for ($i = $from; $i <= min($to, $from + 128); $i++) {
                $out[] = $kind.$prefix.$i;
            }
        }

        return $out;
    }

    private static function dellNames(int $n): array
    {
        return ['po'.$n, 'port-channel'.$n, 'portchannel'.$n];
    }

    private static function lag(array $names): array
    {
        return ['names' => $names, 'members' => [], 'description' => ''];
    }
}
