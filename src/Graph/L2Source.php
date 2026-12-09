<?php

namespace ArK761\NetMapL2L3\Graph;

use App\Models\Device;
use App\Models\Link;
use App\Models\Port;
use App\Models\PortStack;
use ArK761\NetMapL2L3\Config\DeviceConfig;
use ArK761\NetMapL2L3\Config\LagMapper;
use ArK761\NetMapL2L3\Support\PluginSettings;
use Illuminate\Support\Facades\Cache;

/**
 * Reads what LibreNMS already knows (devices, ports, CDP/LLDP links) with its Eloquent models,
 * respects the permissions of the user and hands plain arrays to L2Builder. Result is cached.
 */
class L2Source
{
    /** @return array{nodes: array, edges: array, generated: int} */
    public static function graph($user, bool $fresh = false): array
    {
        $selected = PluginSettings::selectedDevices();
        $showUnknown = (bool) PluginSettings::get('show_unknown');
        $scope = $user && $user->can('global-read') ? 'all' : 'u'.($user?->user_id ?? 0);
        $key = 'netmap-l2l3.l2.'.md5($scope.'|'.implode(',', $selected).'|'.(int) $showUnknown.'|'.json_encode(PluginSettings::portSelection()));

        if ($fresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, max(1, (int) PluginSettings::get('cache_ttl')) * 60, function () use ($user, $selected, $showUnknown) {
            return self::load($user, $selected, $showUnknown) + ['generated' => time()];
        });
    }

    private static function load($user, array $selected, bool $showUnknown): array
    {
        if (! $selected) {
            return ['nodes' => [], 'edges' => []];
        }

        $allowed = Device::hasAccess($user)->whereIn('device_id', $selected)->get()->keyBy('device_id');
        $allowedIds = $allowed->keys()->all();
        if (! $allowedIds) {
            return ['nodes' => [], 'edges' => []];
        }

        $links = Link::whereIn('local_device_id', $allowedIds)->where('active', 1)->get();

        // neighbours that LibreNMS knows (only when the user may see them)
        $remoteIds = $links->pluck('remote_device_id')->filter()->unique()->diff($allowedIds)->values()->all();
        $remote = $remoteIds ? Device::hasAccess($user)->whereIn('device_id', $remoteIds)->get()->keyBy('device_id') : collect();

        $portIds = $links->pluck('local_port_id')->merge($links->pluck('remote_port_id'))->filter()->unique()->values()->all();
        $ports = $portIds
            ? Port::whereIn('port_id', $portIds)->get(['port_id', 'ifName', 'ifDescr', 'ifSpeed', 'ifInOctets_rate', 'ifOutOctets_rate'])->keyBy('port_id')
            : collect();

        $lags = self::lagInfo($allowed);   // member port id => [lag port id, lag name]

        $devices = [];
        foreach ($allowed->concat($remote) as $d) {
            $devices[] = [
                'device_id' => (int) $d->device_id,
                'name' => (string) $d->displayName(),
                'type' => (string) $d->type,
                'os' => (string) $d->os,
                'status' => (bool) $d->status,
            ];
        }

        $rows = [];
        foreach ($links as $l) {
            $lp = $ports->get($l->local_port_id);
            $rp = $l->remote_port_id ? $ports->get($l->remote_port_id) : null;
            $remoteId = $l->remote_device_id && ($allowed->has($l->remote_device_id) || $remote->has($l->remote_device_id))
                ? (int) $l->remote_device_id : null;
            $rows[] = [
                'local_device_id' => (int) $l->local_device_id,
                'local_port_id' => $l->local_port_id ? (int) $l->local_port_id : null,
                'local_lag_id' => $lags[$l->local_port_id][0] ?? null,
                'local_lag_name' => $lags[$l->local_port_id][1] ?? null,
                'local_port' => (string) ($lp->ifName ?? $lp->ifDescr ?? ''),
                'local_speed' => $lp ? (int) $lp->ifSpeed : null,
                'local_in_bps' => $lp ? (float) $lp->ifInOctets_rate * 8 : null,   // LibreNMS stores bytes/s
                'local_out_bps' => $lp ? (float) $lp->ifOutOctets_rate * 8 : null,
                'remote_device_id' => $remoteId,
                'remote_port_id' => $l->remote_port_id ? (int) $l->remote_port_id : null,
                'remote_port' => (string) ($rp->ifName ?? $l->remote_port ?? ''),
                'remote_hostname' => (string) $l->remote_hostname,
                'remote_speed' => $rp ? (int) $rp->ifSpeed : null,
                'remote_in_bps' => $rp ? (float) $rp->ifInOctets_rate * 8 : null,
                'remote_out_bps' => $rp ? (float) $rp->ifOutOctets_rate * 8 : null,
                'protocol' => (string) $l->protocol,
            ];
        }

        $sel = array_intersect_key(PluginSettings::portSelection(), array_flip($allowedIds));

        // devices the user did not configure yet: LLDP-linked ports + port-channels (= everything LibreNMS knows)
        return L2Builder::build($devices, $rows, [
            'selected' => $allowedIds,
            'show_unknown' => $showUnknown,
            'ports' => $sel,
            'stub_ports' => self::stubs($sel, $rows),
        ]);
    }

    /**
     * port id => [port-channel port id, port-channel name], from the interface stack table (ifStackTable) of LibreNMS.
     *
     * @return array<int, array{0: int, 1: string}>
     */
    private static function lagInfo($devices): array
    {
        $deviceIds = $devices->keys()->all();
        $out = [];
        try {
            $stack = PortStack::whereIn('device_id', $deviceIds)->get(['port_id_high', 'port_id_low']);
            $ids = $stack->pluck('port_id_high')->unique()->values()->all();
            $lagPorts = $ids
                ? Port::whereIn('port_id', $ids)->get(['port_id', 'ifName', 'ifDescr', 'ifType'])
                    ->filter(fn ($p) => Lag::isLag($p->ifType, $p->ifName ?: $p->ifDescr))->keyBy('port_id')
                : collect();
            foreach ($stack as $row) {
                if ($lagPorts->has($row->port_id_high) && $row->port_id_low) {
                    $lp = $lagPorts->get($row->port_id_high);
                    $out[(int) $row->port_id_low] = [(int) $lp->port_id, (string) ($lp->ifName ?: $lp->ifDescr)];
                }
            }
        } catch (\Throwable) {
            // no stack table data -> port-channels simply are not recognised
        }

        // what the device config (Oxidized) says: channel-group / bonding slaves. Fills in what the stack table did not give.
        try {
            $ports = Port::whereIn('device_id', $deviceIds)->where('deleted', 0)->get(['port_id', 'device_id', 'ifName', 'ifDescr']);
            foreach ($devices as $d) {
                $cfg = DeviceConfig::get($d);
                if ($cfg['ok']) {
                    foreach (LagMapper::map($cfg['parsed'], $ports->where('device_id', $d->device_id))['members'] as $pid => $lag) {
                        $out[$pid] ??= $lag;
                    }
                }
            }
        } catch (\Throwable) {
            // no config -> only LibreNMS data
        }

        return $out;
    }

    /**
     * Ticked ports that have no neighbour in LibreNMS: drawn as "?" so the user sees they wait for an assignment.
     *
     * @return array<int, array{device_id: int, port_id: int, name: string}>
     */
    private static function stubs(array $selection, array $rows): array
    {
        $covered = [];
        foreach ($rows as $r) {
            foreach (['local_port_id', 'local_lag_id'] as $k) {
                if (! empty($r[$k])) {
                    $covered[(int) $r[$k]] = true;
                }
            }
        }
        $want = [];
        foreach ($selection as $ids) {
            foreach ($ids as $id) {
                if (! isset($covered[$id])) {
                    $want[] = $id;
                }
            }
        }
        if (! $want) {
            return [];
        }

        $out = [];
        foreach (Port::whereIn('port_id', $want)->get(['port_id', 'device_id', 'ifName', 'ifDescr']) as $p) {
            $out[] = ['device_id' => (int) $p->device_id, 'port_id' => (int) $p->port_id, 'name' => (string) ($p->ifName ?: $p->ifDescr)];
        }

        return $out;
    }
}
