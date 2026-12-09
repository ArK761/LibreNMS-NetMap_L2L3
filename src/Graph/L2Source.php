<?php

namespace ArK761\NetMapL2L3\Graph;

use App\Models\Device;
use App\Models\Link;
use App\Models\Port;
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
        $key = 'netmap-l2l3.l2.'.md5($scope.'|'.implode(',', $selected).'|'.(int) $showUnknown);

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

        return L2Builder::build($devices, $rows, ['selected' => $allowedIds, 'show_unknown' => $showUnknown]);
    }
}
