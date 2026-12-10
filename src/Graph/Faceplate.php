<?php

namespace ArK761\NetMapL2L3\Graph;

/**
 * Compact description of the front panel of a device, built from what LibreNMS knows (model + physical ports).
 * The browser turns it into an SVG picture of a switch.
 */
class Faceplate
{
    public const MAX_PORTS = 96;

    /**
     * @param  array<int, array{name:string, speed:int|float|null, up:bool, type?:string}>  $ports  physical ports of ONE device
     * @return array<int, array{0:string,1:int,2:int}>  [name, class (1 = 1G and below, 10 = 10/25G, 40 = 40G and up), up 0|1]
     */
    public static function compact(array $ports): array
    {
        $ports = array_values(array_filter($ports, fn ($p) => ! Lag::isLag($p['type'] ?? null, $p['name'])
            && (! Lag::isVirtual($p['type'] ?? null) || self::looksPhysical($p['name']))));   // some vendors report real ports as "other"
        usort($ports, fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));
        $ports = array_slice($ports, 0, self::MAX_PORTS);

        $out = [];
        $prev = 1;
        foreach ($ports as $p) {
            $mbps = (float) ($p['speed'] ?? 0) / 1e6;
            $class = $mbps >= 40000 ? 40 : ($mbps >= 10000 ? 10 : ($mbps > 0 ? 1 : $prev)); // speed unknown (port down): like its neighbour
            $prev = $class;
            $out[] = [(string) $p['name'], $class, ! empty($p['up']) ? 1 : 0];
        }

        return $out;
    }

    public static function looksPhysical(string $name): bool
    {
        return (bool) preg_match('/^(ethernet|eth|gi|te|fa|hu|fo|tw|xe|ge-|et-|sfp|qsfp|port\s*\d|\d+\/\d+)/i', $name);
    }

    /**
     * Front panel from the ports named in the device config (every physical port, used or not).
     *
     * @param  array<string, bool>  $ports  port name => enabled ("no shutdown")
     * @return array<int, array{0:string,1:int,2:int}>
     */
    public static function fromConfig(array $ports, string $hardware = ''): array
    {
        $base = [];
        foreach ($ports as $name => $on) {
            $b = preg_replace('/:\d+$/', '', (string) $name);   // breakout ethernet1/1/35:1 -> one physical port
            $base[$b] = ($base[$b] ?? false) || $on;
        }
        uksort($base, 'strnatcasecmp');
        $down = 1;       // speed class of the ordinary ports, derived from the model: Dell S3xxx = 1G, S4xxx/S5xxx = 10/25G
        $count = null;   // number of ordinary ports: S5248 -> 48, the rest are uplinks
        if (preg_match('/s(\d)\d(\d{2})/i', $hardware, $m)) {
            $down = (int) $m[1] >= 4 ? 10 : 1;
            $count = (int) $m[2];
        }
        $out = [];
        foreach (array_slice($base, 0, self::MAX_PORTS, true) as $name => $on) {
            preg_match('/(\d+)$/', $name, $n);
            $no = (int) ($n[1] ?? 0);
            $class = $count !== null ? ($no > $count ? 40 : $down) : (preg_match('/^(hu|hundred|fo|forty|et-)/i', $name) ? 40 : (preg_match('/^(te|ten|tw|twenty|sfp)/i', $name) ? 10 : 1));
            $out[] = [(string) $name, $class, $on ? 1 : 0];
        }

        return $out;
    }
}
