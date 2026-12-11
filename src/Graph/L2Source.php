<?php

namespace ArK761\NetMapL2L3\Graph;

use App\Models\Device;
use App\Models\Link;
use App\Models\Port;
use ArK761\NetMapL2L3\Config\DeviceConfig;
use ArK761\NetMapL2L3\Config\LagMapper;
use ArK761\NetMapL2L3\NetMapProvider;
use ArK761\NetMapL2L3\Support\PluginSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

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
        $scope = 'all';   // the plugin's own lists (editors / viewers) decide who may see the map; then everybody sees the same devices
        $key = 'netmap-l2l3.l2.'.md5(NetMapProvider::VERSION.'|'.$scope.'|'.implode(',', $selected).'|'.(int) $showUnknown.'|'.json_encode(PluginSettings::portSelection()).'|'.(string) Cache::get('netmap-l2l3.manual-rev', '0'));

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

        $allowed = PluginSettings::devices($user)->whereIn('device_id', $selected)->get()->keyBy('device_id');
        $allowedIds = $allowed->keys()->all();
        if (! $allowedIds) {
            return ['nodes' => [], 'edges' => []];
        }

        $links = Link::whereIn('local_device_id', $allowedIds)->where('active', 1)->get();

        // neighbours that LibreNMS knows (only when the user may see them)
        $remoteIds = $links->pluck('remote_device_id')->filter()->unique()->diff($allowedIds)->values()->all();
        $remote = $remoteIds ? PluginSettings::devices($user)->whereIn('device_id', $remoteIds)->get()->keyBy('device_id') : collect();

        $portIds = $links->pluck('local_port_id')->merge($links->pluck('remote_port_id'))->filter()->unique()->values()->all();
        $ports = $portIds
            ? Port::whereIn('port_id', $portIds)->get(['port_id', 'ifName', 'ifDescr', 'ifSpeed', 'ifInOctets_rate', 'ifOutOctets_rate'])->keyBy('port_id')
            : collect();

        $lagData = self::lagInfo($allowed);   // member port id => [lag port id, lag name, source]
        $lags = $lagData['map'];

        try {
            $panels = self::panels($allowedIds);
        } catch (\Throwable) {
            $panels = [];
        }
        $panelSrc = [];
        $upCount = [];
        // link state of the ports for the green LEDs; second way (Eloquent) when the plain query above gave nothing
        $missing = array_values(array_filter($allowedIds, fn ($id) => empty(self::$operUp[(int) $id])));
        if ($missing) {
            try {
                foreach (Port::whereIn('device_id', $missing)->where('deleted', 0)->get(['port_id', 'device_id', 'ifName', 'ifDescr', 'ifOperStatus']) as $p) {
                    $raw = $p->getRawOriginal('ifOperStatus');
                    $st = $raw instanceof \BackedEnum ? $raw->value : (string) $raw;
                    $name = (string) ($p->getRawOriginal('ifName') ?: $p->getRawOriginal('ifDescr'));
                    if ($name !== '') {
                        self::$operUp[(int) $p->device_id][strtolower($name)] = strtolower($st) === 'up';
                    }
                }
            } catch (\Throwable $e) {
                self::$panelStats['error'] = (self::$panelStats['error'] ?? '').' | oper: '.substr($e->getMessage(), 0, 150);
            }
        }
        // the device config (Oxidized) lists every physical port: it is the preferred source for the front panel
        foreach ($allowed as $d) {
            try {
                $cfg = DeviceConfig::get($d);
                $mt = Faceplate::fromMikrotikModel((string) $d->hardware, $cfg['parsed']['ports'] ?? []);
                if ($mt) {
                    $panels[(int) $d->device_id] = $mt;
                    $panelSrc[(int) $d->device_id] = 'model';
                } elseif (! empty($cfg['ok']) && ! empty($cfg['parsed']['ports'])) {
                    $panels[(int) $d->device_id] = Faceplate::fromConfig($cfg['parsed']['ports'], (string) $d->hardware);
                    $panelSrc[(int) $d->device_id] = 'config';
                }
            } catch (\Throwable) {
                // fall back to what LibreNMS knows
            }
            // green = link UP in LibreNMS (not "enabled in the config"); unknown = dark
            if (($panelSrc[(int) $d->device_id] ?? '') !== '') {
                $panels[(int) $d->device_id] = Faceplate::withOperStatus($panels[(int) $d->device_id], self::$operUp[(int) $d->device_id] ?? []);
            }
            $upCount[(int) $d->device_id] = count(array_filter($panels[(int) $d->device_id] ?? [], fn ($p) => $p[2] === 1));
        }

        $devices = [];
        foreach ($allowed->concat($remote) as $d) {
            $devices[] = [
                'hardware' => trim((string) $d->hardware),
                'panel' => $panels[(int) $d->device_id] ?? [],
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
                'local_lag_src' => $lags[$l->local_port_id][2] ?? null,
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
        $graph = L2Builder::build($devices, $rows, [
            'selected' => $allowedIds,
            'show_unknown' => $showUnknown,
            'ports' => $sel,
            'stub_ports' => self::stubs($sel, $rows),
        ]);

        // own objects drawn by hand (cloud, internet line, firewall without LibreNMS ...)
        foreach (self::ownNodes() as $n) {
            $graph['nodes'][] = $n;
        }

        // links drawn by hand win over automatic ones between the same ports / port-channel
        $manual = self::manualLinks();
        $graph['edges'] = ManualLinks::apply($graph['edges'], array_fill_keys(array_column($graph['nodes'], 'id'), true), $manual);

        // what the map was built from (shown in the "Diagnostics" panel, copy & paste friendly)
        $perDevice = [];
        foreach ($allowed as $d) {
            $mine = $links->where('local_device_id', $d->device_id);
            $cfg = $lagData['cfg'][$d->device_id] ?? '-';
            $perDevice[] = [
                'id' => (int) $d->device_id,
                'name' => (string) $d->displayName(),
                'type' => (string) $d->type,
                'os' => (string) $d->os,
                'links' => $mine->countBy(fn ($l) => strtolower((string) $l->protocol) ?: '?')->all(),
                'lag_members' => $mine->filter(fn ($l) => isset($lags[$l->local_port_id]))->count(),
                'oxidized' => $cfg,
                'panel_ports' => count($panels[(int) $d->device_id] ?? []),
                'panel_types' => collect(self::$panelStats['types'] ?? [])->filter(fn ($c, $k) => str_starts_with($k, (int) $d->device_id.'|'))->mapWithKeys(fn ($c, $k) => [substr($k, strlen((string) $d->device_id) + 1) => $c])->all(),
                'panel_rows' => self::$panelStats['rows'] ?? 0,
                'panel_error' => self::$panelStats['error'] ?? null,
                'panel_src' => $panelSrc[(int) $d->device_id] ?? 'librenms',
                'panel_up' => $upCount[(int) $d->device_id] ?? 0,
                'oper_known' => count(self::$operUp[(int) $d->device_id] ?? []),
                'hardware' => trim((string) $d->hardware),
                'ports' => array_key_exists($d->device_id, $sel) ? count($sel[$d->device_id]).' ticked' : 'not configured (all links, port-channels collapsed)',
            ];
        }
        $graph['diag'] = [
            'ifstack' => $lagData['stack'],
            'devices' => $perDevice,
            'links_total' => $links->count(),
            'manual_links' => count($manual),
        ];

        return $graph;
    }

    /** @return array<int, array> own objects (graph nodes m:<id>) */
    private static function ownNodes(): array
    {
        try {
            return DB::connection(NetMapProvider::DB_CONNECTION)->table('manual_nodes')->orderBy('id')->get()
                ->map(fn ($r) => ManualLinks::nodeFromRow($r))->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<int, array> manual links of the L2 map */
    private static function manualLinks(): array
    {
        try {
            $rows = DB::connection(NetMapProvider::DB_CONNECTION)->table('manual_links')->where('map', 'l2')->orderBy('id')->get()
                ->map(fn ($r) => ManualLinks::fromRow($r))->all();
        } catch (\Throwable) {
            return [];   // table not migrated yet
        }

        return self::fillSpeeds($rows);
    }

    /** @var array<int, array<string, string>> device_id => key => real LibreNMS port name (request cache) */
    private static array $portIndex = [];

    /** Index of the real LibreNMS port names of some devices: canonical name and the "1/1/53" tail (when unique) -> the exact name. */
    private static function portIndex(array $deviceIds): void
    {
        $need = array_values(array_filter($deviceIds, fn ($d) => ! isset(self::$portIndex[$d])));
        if (! $need) {
            return;
        }
        foreach ($need as $d) {
            self::$portIndex[$d] = [];
        }
        $tails = [];
        try {
            foreach (DB::table('ports')->whereIn('device_id', $need)->where('deleted', 0)->get(['device_id', 'ifName', 'ifDescr', 'ifSpeed']) as $p) {
                $name = (string) ($p->ifName ?: $p->ifDescr);
                if ($name === '') {
                    continue;
                }
                $d = (int) $p->device_id;
                $c = ManualLinks::canon($name);
                self::$portIndex[$d][$c] = $name;
                self::$portIndex[$d]['#'.$c] = (string) (float) $p->ifSpeed;   // speed lives next to the name
                $tail = preg_replace('/^[a-z\-]+/', '', $c);
                if ($tail !== $c && str_contains((string) $tail, '/')) {
                    $tails[$d][$tail][] = $name;
                }
            }
        } catch (\Throwable) {
            return;
        }
        foreach ($tails as $d => $list) {
            foreach ($list as $tail => $names) {
                if (count($names) === 1) {
                    self::$portIndex[$d]['~'.$tail] = $names[0];   // "1/1/53" is only taken when exactly one port ends like that
                }
            }
        }
    }

    /** The exact LibreNMS port name for what was typed ("e1/1/53", "1/1/53" -> "ethernet1/1/53"); unknown names stay as typed. */
    public static function realPort(string $node, string $port): string
    {
        if ($port === '' || ! str_starts_with($node, 'd:')) {
            return $port;
        }
        $d = (int) substr($node, 2);
        self::portIndex([$d]);
        $c = ManualLinks::canon($port);

        return self::$portIndex[$d][$c] ?? self::$portIndex[$d]['~'.preg_replace('/^[a-z\-]+/', '', $c)] ?? $port;
    }

    /** Ports of manual links are shown with the exact LibreNMS names; a link without a speed takes it from the ports (smaller side of a cable, sum of a port-channel). */
    public static function fillSpeeds(array $rows): array
    {
        $devs = [];
        foreach ($rows as $m) {
            foreach (['a_node', 'b_node'] as $k) {
                if (str_starts_with((string) $m[$k], 'd:')) {
                    $devs[] = (int) substr($m[$k], 2);
                }
            }
        }
        self::portIndex(array_values(array_unique($devs)));
        foreach ($rows as $i => $m) {
            foreach (['a' => 'a_node', 'b' => 'b_node'] as $s => $nk) {
                if (! empty($m[$s.'_port'])) {
                    $rows[$i][$s.'_port'] = self::realPort((string) $m[$nk], (string) $m[$s.'_port']);
                }
                $rows[$i][$s.'_ports'] = array_map(fn ($x) => self::realPort((string) $m[$nk], (string) $x), (array) ($m[$s.'_ports'] ?? []));
            }
            if (! empty($m['speed'])) {
                continue;
            }
            $lag = $m['kind'] === 'lag';
            $side = function (string $node, array $names): ?float {
                if (! str_starts_with($node, 'd:')) {
                    return null;
                }
                $sum = 0.0;
                foreach ($names as $n) {
                    $sum += (float) (self::$portIndex[(int) substr($node, 2)]['#'.ManualLinks::canon(self::realPort($node, (string) $n))] ?? 0);
                }

                return $sum > 0 ? $sum : null;
            };
            $a = $side((string) $m['a_node'], $lag ? (array) $rows[$i]['a_ports'] : [(string) ($rows[$i]['a_port'] ?? '')]);
            $b = $side((string) $m['b_node'], $lag ? (array) $rows[$i]['b_ports'] : [(string) ($rows[$i]['b_port'] ?? '')]);
            $v = array_filter([$a, $b]);
            if ($v) {
                $rows[$i]['speed'] = (int) min($v);
            }
        }

        return $rows;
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
        $cfgStatus = [];

        $stack = StackReader::read($deviceIds);
        if ($stack['pairs']) {
            $highIds = array_values(array_unique(array_column($stack['pairs'], 0)));
            $lagPorts = Port::whereIn('port_id', $highIds)->get(['port_id', 'ifName', 'ifDescr', 'ifType'])
                ->filter(fn ($p) => Lag::isLag($p->ifType, $p->ifName ?: $p->ifDescr))->keyBy('port_id');
            foreach ($stack['pairs'] as [$high, $low]) {
                if ($lagPorts->has($high)) {
                    $lp = $lagPorts->get($high);
                    $out[$low] = [(int) $lp->port_id, (string) ($lp->ifName ?: $lp->ifDescr), 'ifstack'];
                }
            }
        }
        $stackInfo = ['rows' => $stack['rows'], 'columns' => $stack['columns'], 'pairs' => count($stack['pairs']), 'lag_members' => count($out)];

        // what the device config (Oxidized) says: channel-group / bonding slaves. Fills in what the stack table did not give.
        try {
            $ports = Port::whereIn('device_id', $deviceIds)->where('deleted', 0)->get(['port_id', 'device_id', 'ifName', 'ifDescr']);
            foreach ($devices as $d) {
                $cfg = DeviceConfig::get($d);
                if (! $cfg['ok']) {
                    $cfgStatus[$d->device_id] = 'no config: '.$cfg['error'];
                    continue;
                }
                $m = LagMapper::map($cfg['parsed'], $ports->where('device_id', $d->device_id));
                $added = 0;
                foreach ($m['members'] as $pid => $lag) {
                    if (! isset($out[$pid])) {
                        $out[$pid] = [$lag[0], $lag[1], 'config'];
                        $added++;
                    }
                }
                $cfgStatus[$d->device_id] = 'OK ('.($cfg['parsed']['vendor'] ?? '?').', '.count($cfg['parsed']['lags'] ?? []).' port-channels in config, '
                    .count($m['lag_ids']).' matched to LibreNMS ports, '.count($m['members']).' members, '.count($m['desc']).' descriptions)';
            }
        } catch (\Throwable $e) {
            $cfgStatus['error'] = $e->getMessage();
        }

        return ['map' => $out, 'stack' => $stackInfo, 'cfg' => $cfgStatus];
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

    /** Physical ports of the selected devices for the front-panel picture. @return array<int, array> */
    /** @var array */
    private static $panelStats = [];

    /** @var array<int, array<string, bool>> device id => lower case port name => link up (LibreNMS ifOperStatus) */
    private static $operUp = [];

    private static function panels(array $deviceIds): array
    {
        self::$panelStats = ['rows' => 0, 'kept' => 0, 'types' => [], 'error' => null];
        self::$operUp = [];
        try {
            // plain query builder: no model casts (newer LibreNMS turns ifOperStatus into an enum)
            $rows = \Illuminate\Support\Facades\DB::table('ports')->whereIn('device_id', $deviceIds)->where('deleted', 0)
                ->get(['device_id', 'ifName', 'ifDescr', 'ifType', 'ifSpeed', 'ifOperStatus'])
                ->map(fn ($r) => new class($r)
                {
                    public function __construct(private object $r) {}

                    public function __get($k)
                    {
                        return $this->r->$k ?? null;
                    }

                    public function getRawOriginal($k)
                    {
                        return $this->r->$k ?? null;
                    }
                });
        } catch (\Throwable $e) {
            self::$panelStats['error'] = get_class($e).': '.substr($e->getMessage(), 0, 200);

            return [];
        }
        $by = [];
        self::$panelStats['rows'] = count($rows);
        foreach ($rows as $p) {
            try {
                $type = (string) $p->getRawOriginal('ifType');
                $name = (string) ($p->getRawOriginal('ifName') ?: $p->getRawOriginal('ifDescr'));
                self::$operUp[(int) $p->device_id][strtolower($name)] = strtolower((string) $p->getRawOriginal('ifOperStatus')) === 'up';
                $k = (int) $p->device_id.'|'.$type;
                self::$panelStats['types'][$k] = (self::$panelStats['types'][$k] ?? 0) + 1;
                // physical-looking: ethernet ifType, or a typical front-panel port name (vendors differ a lot)
                if (! preg_match('/ethernet|csmacd|gigabit|fast/i', $type)
                    && ! preg_match('/^(ethernet|eth|gi|te|fa|hu|fo|tw|xe|ge-|et-|sfp|qsfp|port\s*\d|\d+\/\d+)/i', $name)) {
                    continue;
                }
                self::$panelStats['kept']++;
                $by[(int) $p->device_id][] = [
                    'name' => $name,
                    'speed' => (float) $p->getRawOriginal('ifSpeed'),
                    'up' => strtolower((string) $p->getRawOriginal('ifOperStatus')) === 'up',   // newer LibreNMS casts this column to an enum
                    'type' => $type,
                ];
            } catch (\Throwable) {
                continue; // a broken port row must never break the map
            }
        }

        return array_map([Faceplate::class, 'compact'], $by);
    }
}
