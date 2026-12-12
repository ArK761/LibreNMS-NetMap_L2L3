<?php

namespace ArK761\NetMapL2L3\Graph;

use App\Models\Port;
use ArK761\NetMapL2L3\Config\DeviceConfig;
use ArK761\NetMapL2L3\Config\Parser;
use Throwable;

/**
 * Which physical ports belong to which port-channel of one device (name => member names), from the interface stack of LibreNMS
 * and from the config in Oxidized. Used only to CHECK what the user entered; naming differs between vendors, so an empty
 * answer just means "unknown", never "wrong".
 */
class LagMembers
{
    /** Ports that the device config names as its WAN interface (pfSense `<wan><if>`), normalised; "igb0.100" = WAN inside a VLAN. */
    public static function wanPorts($device): array
    {
        try {
            $cfg = DeviceConfig::get($device);

            return array_values(array_map('strval', $cfg['parsed']['wan'] ?? []));
        } catch (Throwable) {
            return [];
        }
    }

    /** @return array<int, array{n: string, m: string[]}> */
    public static function forDevice($device): array
    {
        $lags = [];   // normalised name => ['n' => display name, 'm' => [names]]
        try {
            $ports = Port::where('device_id', $device->device_id)->where('deleted', 0)->get(['port_id', 'ifName', 'ifDescr', 'ifType'])->keyBy('port_id');
            $name = fn ($p) => (string) ($p->ifName ?: $p->ifDescr);
            foreach (StackReader::read([(int) $device->device_id])['pairs'] as [$high, $low]) {
                $h = $ports->get($high);
                $l = $ports->get($low);
                if ($h && $l && Lag::isLag($h->ifType, $name($h)) && ! Lag::isLag($l->ifType, $name($l))) {
                    $k = Parser::norm($name($h));
                    $lags[$k]['n'] = $name($h);
                    $lags[$k]['m'][] = $name($l);
                }
            }
        } catch (Throwable) {
        }
        try {
            $cfg = DeviceConfig::get($device);
            foreach ($cfg['parsed']['lags'] ?? [] as $key => $lag) {
                $names = $lag['names'] ?? [];
                $display = is_int($key) ? 'port-channel'.$key : (string) $key;
                $k = null;
                foreach (array_merge($names, [Parser::norm($display)]) as $cand) {
                    if (isset($lags[$cand])) {
                        $k = $cand;
                        break;
                    }
                }
                $k ??= Parser::norm($display);
                $lags[$k]['n'] ??= $display;
                foreach ($lag['members'] ?? [] as $m) {
                    $lags[$k]['m'][] = (string) $m;
                }
            }
        } catch (Throwable) {
        }

        $out = [];
        foreach ($lags as $l) {
            $out[] = ['n' => (string) $l['n'], 'm' => array_values(array_unique($l['m'] ?? []))];
        }

        return $out;
    }
}
