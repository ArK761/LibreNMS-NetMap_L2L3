<?php

namespace ArK761\NetMapL2L3\Http\Controllers;

use App\Models\Device;
use App\Models\Link;
use App\Models\Port;
use ArK761\NetMapL2L3\Config\DeviceConfig;
use ArK761\NetMapL2L3\Config\LagMapper;
use ArK761\NetMapL2L3\Graph\L2Source;
use ArK761\NetMapL2L3\Graph\Lag;
use ArK761\NetMapL2L3\Graph\StackReader;
use ArK761\NetMapL2L3\NetMapProvider as P;
use ArK761\NetMapL2L3\Support\PluginSettings;
use ArK761\NetMapL2L3\Support\Updater;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Single entry point of the plugin UI. Tabs are selected by ?tab=...
 * (one URL only, so the LibreNMS route cache never breaks on plugin updates).
 */
class MapController extends Controller
{
    public const TABS = [
        'map' => 'fa-sitemap',
        'updates' => 'fa-cloud-download',
        'settings' => 'fa-cog',
    ];

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'map');
        if (! array_key_exists($tab, self::TABS)) {
            $tab = 'map';
        }

        // local JS libraries (no CDN, the vendor directory is not public)
        $assets = ['vis' => 'vis-network.min.js', 'picker' => 'picker.js'];
        if (isset($assets[$request->query('asset')])) {
            return response()->file(__DIR__.'/../../../resources/assets/'.$assets[$request->query('asset')], [
                'Content-Type' => 'application/javascript',
                'Cache-Control' => 'public, max-age=604800',
            ]);
        }

        // JSON API of the map (permissions of the logged in user are applied)
        if ($request->query('api') === 'graph') {
            return $this->graph($request);
        }
        if ($request->query('api') === 'ports') {
            return $this->ports($request);
        }
        if ($request->query('api') === 'layout') {
            return response()->json(['positions' => $this->layout($request->user(), $this->mapName($request))]);
        }

        if ($request->isMethod('post')) {
            return $this->post($request, $tab);
        }

        // lightweight status for background polling of a running update
        if ($request->query('poll') === 'update') {
            return response()->json(['running' => Updater::status()['running']]);
        }

        $isAdmin = (bool) $request->user()?->can('admin');
        $data = [
            'tab' => $tab,
            'tabs' => self::TABS,
            'version' => P::VERSION,
            'settings' => PluginSettings::all(),
            'options' => PluginSettings::OPTIONS,
            'isAdmin' => $isAdmin,
            'status' => session('netmap_status'),
            'rejected' => session('netmap_rejected', []),
        ];

        $t = fn ($k) => \ArK761\NetMapL2L3\Support\T::get($k);
        $data['pickerT'] = ['ports' => $t('settings.p_ports'), 'lags' => $t('settings.p_lags'), 'up' => $t('settings.p_up'), 'all' => $t('settings.p_all'),
            'none' => $t('settings.p_none'), 'onlyup' => $t('settings.p_onlyup'), 'withdesc' => $t('settings.p_withdesc'), 'default' => $t('settings.p_default'),
            'member' => $t('settings.p_member'), 'ticked' => $t('settings.p_ticked'), 'err' => $t('map.error'), 'filter' => $t('settings.p_filter'),
            'apply' => $t('settings.p_apply'), 'applied' => $t('settings.p_applied'), 'diag' => $t('settings.p_diag'), 'member_n' => $t('settings.p_member_n'),
            'no_lags' => $t('settings.p_no_lags')];

        if ($tab === 'map') {
            $data['selectedCount'] = count(PluginSettings::selectedDevices());
        }

        if ($tab === 'settings') {
            $data['deviceList'] = $this->deviceList($request->user());
            $data['selected'] = PluginSettings::selectedDevices();
        }

        if ($tab === 'updates') {
            $data['installed'] = Updater::installed();
            $data['latest'] = PluginSettings::get('update_check') ? Updater::latest() : ['error' => 'disabled'];
            $data['available'] = Updater::updateAvailable($data['latest']);
            $data['update'] = Updater::status();
            $data['history'] = Updater::history();
        }

        return view(P::PLUGIN_NAME.'::layout', $data);
    }

    private function mapName(Request $request): string
    {
        return $request->input('map') === 'l3' ? 'l3' : 'l2';
    }

    private function graph(Request $request)
    {
        if ($this->mapName($request) === 'l3') {
            return response()->json(['nodes' => [], 'edges' => [], 'generated' => time(), 'note' => 'l3_todo']);
        }
        try {
            $g = L2Source::graph($request->user(), (bool) $request->query('fresh'));
        } catch (Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }

        return response()->json($g + ['show_vlan' => (bool) PluginSettings::get('show_vlan'), 'version' => P::VERSION]);
    }

    /** Ports and port-channels of one device for the picker in Settings (permissions respected). */
    private function ports(Request $request)
    {
        $device = Device::hasAccess($request->user())->find((int) $request->query('device'));
        if (! $device) {
            return response()->json(['error' => 'device not found'], 404);
        }

        try {
            $ports = Port::where('device_id', $device->device_id)->where('deleted', 0)
                ->get(['port_id', 'ifName', 'ifDescr', 'ifAlias', 'ifType', 'ifOperStatus', 'ifSpeed']);
            $linked = Link::where('local_device_id', $device->device_id)->where('active', 1)->pluck('local_port_id')->filter()->flip();

            $parent = [];   // member port id => lag port id
            $lagIds = $ports->filter(fn ($p) => Lag::isLag($p->ifType, $p->ifName ?: $p->ifDescr))->pluck('port_id')->all();
            $stack = StackReader::read([(int) $device->device_id]);
            $lagSet = array_flip($lagIds);
            foreach ($stack['pairs'] as [$high, $low]) {
                if (isset($lagSet[$high])) {
                    $parent[$low] = $high;
                }
            }

            // device config from Oxidized: port-channels (channel-group / bonding slaves) and port descriptions
            $cfg = DeviceConfig::get($device, (bool) $request->query('fresh'));
            $cfgDesc = [];
            $cfgLagIds = [];
            if ($cfg['ok']) {
                $m = LagMapper::map($cfg['parsed'], $ports);
                foreach ($m['members'] as $pid => $lag) {
                    $parent[$pid] ??= $lag[0];
                }
                $cfgLagIds = array_flip($m['lag_ids']);
                $cfgDesc = $m['desc'];
            }

            $rows = [];
            foreach ($ports as $p) {
                $isLag = Lag::isLag($p->ifType, $p->ifName ?: $p->ifDescr) || isset($cfgLagIds[(int) $p->port_id]);
                if (! $isLag && Lag::isVirtual($p->ifType)) {
                    continue;
                }
                $rows[] = [
                    'id' => (int) $p->port_id,
                    'name' => (string) ($p->ifName ?: $p->ifDescr),
                    'alias' => (string) ($p->ifAlias ?: ($cfgDesc[(int) $p->port_id] ?? '')),
                    'lag' => $isLag,
                    'up' => $p->ifOperStatus === 'up',
                    'speed' => (int) $p->ifSpeed,
                    'linked' => $linked->has($p->port_id),
                    'parent' => $parent[(int) $p->port_id] ?? null,
                ];
            }
            usort($rows, fn ($a, $b) => strnatcasecmp($a['name'], $b['name']));

            $stored = PluginSettings::portSelection()[(int) $device->device_id] ?? null;
            $default = array_values(array_map(fn ($r) => $r['id'], array_filter($rows, fn ($r) => $r['lag'] || $r['linked'])));
        } catch (Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }

        return response()->json([
            'device' => (int) $device->device_id,
            'name' => (string) $device->displayName(),
            'ports' => $rows,
            'selected' => $stored ?? $default,
            'is_default' => $stored === null,
            'default' => $default,
            // what LibreNMS knows - helps when port-channels are not recognised
            'debug' => ['types' => $ports->countBy('ifType')->all(), 'stack_rows' => $stack['rows'] . ' [' . $stack['columns'] . ']', 'lags' => count($lagIds) + count($cfgLagIds), 'members' => count($parent),
                'config' => $cfg['ok'] ? 'OK ('.($cfg['parsed']['vendor'] ?? '?').', '.count($cfg['parsed']['lags'] ?? []).' port-channels)' : $cfg['error']],
        ]);
    }

    /** @return array<string, array{x: float, y: float}> */
    private function layout($user, string $map): array
    {
        try {
            $row = DB::connection(P::DB_CONNECTION)->table('layouts')->where(['user_id' => (int) $user->user_id, 'map' => $map])->first();
        } catch (Throwable) {
            return [];
        }

        return $row ? (json_decode($row->positions, true) ?: []) : [];
    }

    /** Saved positions are per user; every logged in user may save their own. */
    private function saveLayout(Request $request)
    {
        $map = $this->mapName($request);
        $uid = (int) $request->user()->user_id;
        $table = DB::connection(P::DB_CONNECTION)->table('layouts');

        if ($request->input('action') === 'reset_layout') {
            $table->where(['user_id' => $uid, 'map' => $map])->delete();

            return response()->json(['ok' => true]);
        }

        $raw = (string) $request->input('positions', '');
        $pos = strlen($raw) <= 1_000_000 ? json_decode($raw, true) : null;
        if (! is_array($pos)) {
            return response()->json(['ok' => false], 422);
        }
        $clean = [];
        foreach ($pos as $id => $p) {
            if (is_string($id) && preg_match('/^[a-z]:[\w.\-]{1,100}$/', $id) && isset($p['x'], $p['y']) && is_numeric($p['x']) && is_numeric($p['y'])) {
                $clean[$id] = ['x' => round((float) $p['x'], 1), 'y' => round((float) $p['y'], 1)];
            }
        }
        $now = now();
        $table->updateOrInsert(['user_id' => $uid, 'map' => $map], ['positions' => json_encode($clean), 'updated_at' => $now, 'created_at' => $now]);

        return response()->json(['ok' => true, 'count' => count($clean)]);
    }

    /** @return array<int, array{id: int, name: string, host: string, ip: string, type: string}> devices the user may see */
    private function deviceList($user): array
    {
        $out = [];
        foreach (Device::hasAccess($user)->orderBy('hostname')->get() as $d) {
            try {
                $ip = (string) $d->ip;
            } catch (Throwable) {
                $ip = '';
            }
            $out[] = [
                'id' => (int) $d->device_id,
                'name' => (string) $d->displayName(),
                'host' => (string) $d->hostname,
                'ip' => $ip,
                'type' => (string) $d->type,
            ];
        }

        return $out;
    }

    private function post(Request $request, string $tab)
    {
        if ($tab === 'map' && in_array($request->input('action'), ['save_layout', 'reset_layout'], true)) {
            return $this->saveLayout($request);
        }

        if (! $request->user()?->can('admin')) {
            abort(403);
        }
        $back = redirect(url('plugin/netmap-l2l3').'?tab='.$tab);

        if ($tab === 'map' && $request->input('action') === 'save_ports') {
            $did = (int) $request->input('device');
            if (! Device::hasAccess($request->user())->find($did)) {
                return response()->json(['ok' => false], 404);
            }
            $ids = json_decode((string) $request->input('ids', '[]'), true);
            PluginSettings::save(['ports' => ['loaded' => [$did], 'sel' => [$did => is_array($ids) ? $ids : []]]]);

            return response()->json(['ok' => true]);
        }

        if ($tab === 'map' && $request->input('action') === 'drop_ports') {
            // "?" nodes: the ticked port has no neighbour, so removing the node = un-ticking that port
            $drop = array_flip(array_map('intval', (array) json_decode((string) $request->input('ids', '[]'), true)));
            $sel = PluginSettings::portSelection();
            $touched = [];
            foreach ($sel as $did => $ids) {
                $keep = array_values(array_filter($ids, fn ($i) => ! isset($drop[$i])));
                if (count($keep) !== count($ids) && Device::hasAccess($request->user())->find($did)) {
                    $touched[$did] = $keep;
                }
            }
            if ($touched) {
                PluginSettings::save(['ports' => ['loaded' => array_keys($touched), 'sel' => $touched]]);
            }

            return response()->json(['ok' => true, 'changed' => count($touched)]);
        }

        if ($tab === 'settings') {
            $rejected = PluginSettings::save($request->only(array_keys(PluginSettings::DEFAULTS)) + ['devices' => (array) $request->input('devices', []),
                    'ports' => ['loaded' => (array) $request->input('ports_loaded', []), 'sel' => (array) $request->input('ports', [])]]);

            return $back->with('netmap_status', $rejected ? 'error' : 'saved')->with('netmap_rejected', $rejected);
        }

        if ($tab === 'updates') {
            if ($request->input('action') === 'check') {
                Updater::latest(true);

                return $back;
            }
            if ($request->input('action') === 'update') {
                $latest = Updater::latest();
                $ok = empty($latest['error']) && Updater::start($latest['version']);

                return $back->with('netmap_status', $ok ? 'update_started' : 'update_failed');
            }
        }

        return $back;
    }
}
