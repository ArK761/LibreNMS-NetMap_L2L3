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
        if (preg_match('/(?:^|[^a-z])s(\d)\d(\d{2})/i', $hardware, $m)) {   // Dell S5248, not MikroTik CRS354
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

    /**
     * MikroTik names its models after the ports: CRS326-24S+2Q+ = 24 x SFP+ and 2 x QSFP+, CRS354-48G-4S+2Q+, CCR2004-1G-12S+2XS.
     * Port names are those of RouterOS (ether1, sfp-sfpplus1, sfp28-1, qsfpplus1-1, qsfp28-1-1).
     *
     * @param  array<string, bool>  $enabled  port name => enabled, from the config (RouterOS ports are enabled unless disabled=yes)
     * @return array<int, array{0:string,1:int,2:int}>  empty when the model is not recognised
     */
    public static function fromMikrotikModel(string $hardware, array $enabled = []): array
    {
        if (! preg_match('/\b(?:CRS|CCR|CSS|RB|NetSFP)\d{3,4}[A-Z]*-([0-9A-Z+\-]+)/i', $hardware, $m)) {
            return [];
        }
        // order inside a token list matters: longer codes first
        if (! preg_match_all('/(\d+)(XQ|Q28|Q\+|XS|S28|S\+|C\+|C|S|XG|G|P)/i', $m[1], $tok, PREG_SET_ORDER)) {
            return [];
        }
        $kinds = [
            'G' => ['ether', 1], 'P' => ['ether', 1], 'C+' => ['combo', 10], 'C' => ['combo', 1], 'XG' => ['ether', 10], 'S' => ['sfp', 1], 'S+' => ['sfp-sfpplus', 10],
            'XS' => ['sfp28-', 10], 'S28' => ['sfp28-', 10], 'Q+' => ['qsfpplus', 40], 'XQ' => ['qsfp28-', 40], 'Q28' => ['qsfp28-', 40],
        ];
        $out = [];
        $seen = [];
        foreach ($tok as $t) {
            [$prefix, $class] = $kinds[strtoupper($t[2])];
            $n = (int) $t[1];
            for ($i = 1; $i <= $n && count($out) < self::MAX_PORTS; $i++) {
                $seen[$prefix] = ($seen[$prefix] ?? 0) + 1;
                $no = $seen[$prefix];
                $name = $class >= 40 ? $prefix.$no.'-1' : $prefix.$no;
                $out[] = [$name, $class, ($enabled[$name] ?? true) ? 1 : 0];
            }
        }

        return $out;
    }

    /**
     * Lights the ports whose link is UP in LibreNMS. A breakout port (ethernet1/1/35:1) lights its physical port.
     *
     * @param  array<int, array{0:string,1:int,2:int}>  $panel
     * @param  array<string, bool>  $up  lower case port name => link up
     */
    public static function withOperStatus(array $panel, array $up): array
    {
        $base = [];
        foreach ($up as $name => $isUp) {
            if ($isUp) {
                $base[preg_replace('/:\d+$/', '', (string) $name)] = true;
            }
        }
        foreach ($panel as &$p) {
            $p[2] = isset($base[strtolower($p[0])]) ? 1 : 0;
        }

        return $panel;
    }
}
