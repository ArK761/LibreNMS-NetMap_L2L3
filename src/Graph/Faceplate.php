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
            && (! Lag::isVirtual($p['type'] ?? null) || self::looksPhysical($p['name']))   // some vendors report their real ports as "other"));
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
}
