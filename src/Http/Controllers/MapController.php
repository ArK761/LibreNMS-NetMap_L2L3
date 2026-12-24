<?php

namespace ArK761\NetMapL2L3\Http\Controllers;

use App\Models\Device;
use App\Models\Link;
use App\Models\Port;
use ArK761\NetMapL2L3\Config\DeviceConfig;
use ArK761\NetMapL2L3\Config\LagMapper;
use ArK761\NetMapL2L3\Graph\L2Source;
use ArK761\NetMapL2L3\Graph\Lag;
use ArK761\NetMapL2L3\Graph\ManualLinks;
use ArK761\NetMapL2L3\Graph\StackReader;
use ArK761\NetMapL2L3\NetMapProvider as P;
use ArK761\NetMapL2L3\Support\ManualBackup;
use ArK761\NetMapL2L3\Support\PluginSettings;
use ArK761\NetMapL2L3\Support\Updater;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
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
        'backups' => 'fa-history',
        'l3' => 'fa-table',
    ];

    public function index(Request $request)
    {
        $tab = $request->query('tab', 'map');
        if (! array_key_exists($tab, self::TABS)) {
            $tab = 'map';
        }

        // local JS libraries (no CDN, the vendor directory is not public)
        $assets = ['vis' => 'vis-network.min.js', 'picker' => 'picker.js', 'export' => 'export.js', 'jspdf' => 'jspdf.umd.min.js',
            'svg2pdf' => 'svg2pdf.umd.min.js', 'font-r' => 'LiberationSans-Regular.ttf', 'font-b' => 'LiberationSans-Bold.ttf'];
        if (isset($assets[$request->query('asset')])) {
            $file = $assets[$request->query('asset')];

            return response()->file(__DIR__.'/../../../resources/assets/'.$file, [
                'Content-Type' => str_ends_with($file, '.ttf') ? 'font/ttf' : 'application/javascript',
                'Cache-Control' => 'public, max-age=604800',
            ]);
        }

        // whoever is on neither the editors nor the viewers list (and is no admin) has no access to the map
        if (PluginSettings::role($request->user()) === null) {
            abort(403, \ArK761\NetMapL2L3\Support\T::get('map.no_access'));
        }

        if ($request->query('tab') === 'backups' && $request->query('download') !== null) {
            $st = PluginSettings::canEdit($request->user()) ? $this->loadState($this->mapName($request), (string) $request->query('download')) : abort(403);
            abort_unless($st, 404);

            return response()->json(self::cfg($st), 200, ['Content-Disposition' => 'attachment; filename="netmap-backup-'.preg_replace('/\W+/', '', (string) $request->query('download')).'.json"'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        // JSON API of the map (permissions of the logged in user are applied)
        if ($request->query('api') === 'graph') {
            return $this->graph($request);
        }
        if ($request->query('api') === 'ports') {
            return $this->ports($request);
        }
        if ($request->query('api') === 'history') {
            return PluginSettings::canEdit($request->user()) ? $this->history($request) : abort(403);
        }
        if ($request->query('api') === 'layout') {
            return response()->json($this->layout($request->user(), $this->mapName($request), true));
        }
        if ($request->query('api') === 'devices') {
            // devices for "add device" in the map (admins choose what is on the map)
            return response()->json(['devices' => $this->deviceList($request->user()), 'selected' => PluginSettings::selectedDevices()]);
        }
        if ($request->query('api') === 'locations') {
            // LibreNMS "Location" of the devices on the map (devices.location_id -> locations.location): a proposal for the map locations
            $out = [];
            try {
                foreach (PluginSettings::devices($request->user())->whereIn('device_id', PluginSettings::selectedDevices())->with('location')->get() as $d) {
                    $loc = trim((string) ($d->location?->location ?? ''));
                    if ($loc !== '') {
                        $out['d:'.(int) $d->device_id] = $loc;
                    }
                }
            } catch (Throwable $e) {
                return response()->json(['error' => $e->getMessage()], 500);
            }

            return response()->json(['locations' => (object) $out]);
        }
        if ($request->query('api') === 'portnames') {
            return $this->portNames($request);
        }
        if ($request->query('api') === 'lagmembers') {
            $device = $this->readableDevice($request);

            return $device ? response()->json(['lags' => \ArK761\NetMapL2L3\Graph\LagMembers::forDevice($device), 'wan' => \ArK761\NetMapL2L3\Graph\LagMembers::wanPorts($device)]) : response()->json(['error' => 'device not found'], 404);
        }

        if ($request->query('api') === 'l3dev') {
            abort_unless(PluginSettings::canSeeL3($request->user()), 404);
            $device = PluginSettings::l3Devices()->find((int) $request->query('device'));
            if (! $device) {
                return response()->json(['error' => 'device not found'], 404);
            }
            $cfg = \ArK761\NetMapL2L3\Config\DeviceConfig::get($device, $this->wantsFresh($request));
            $now = ['id' => (int) $device->device_id, 'name' => (string) $device->displayName(), 'host' => (string) $device->hostname, 'type' => (string) $device->type, 'os' => (string) $device->os];

            return response()->json(['device' => $now, 'ok' => (bool) ($cfg['ok'] ?? false), 'error' => $cfg['error'] ?? null, 'l3' => $cfg['parsed']['l3'] ?? null]);
        }

        if ($request->isMethod('post')) {
            return $this->post($request, $tab);
        }

        // lightweight status for background polling of a running update
        if ($request->query('poll') === 'update') {
            return response()->json(['running' => Updater::status()['running']]);
        }

        $isAdmin = (bool) $request->user()?->can('admin');
        $canEdit = PluginSettings::canEdit($request->user());
        $data = [
            'tab' => $tab,
            'tabs' => array_diff_key(self::TABS, ($canEdit ? [] : ['backups' => 1]) + (PluginSettings::canSeeL3($request->user()) ? [] : ['l3' => 1])),
            'version' => P::VERSION,
            'settings' => PluginSettings::all(),
            'options' => PluginSettings::OPTIONS,
            'isAdmin' => $isAdmin,
            'canEdit' => $canEdit,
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

        if ($tab === 'l3') {
            abort_unless(PluginSettings::canSeeL3($request->user()), 404);
            if ($isAdmin) {
                $data['l3TypeList'] = array_values(array_unique(array_merge(['firewall', 'network', 'server'], \App\Models\Device::query()->distinct()->pluck('type')->filter()->map(fn ($v) => (string) $v)->all())));
                sort($data['l3TypeList']);
                $data['l3GroupList'] = \App\Models\DeviceGroup::query()->orderBy('name')->get(['id', 'name'])->map(fn ($g) => ['id' => (int) $g->id, 'name' => (string) $g->name])->all();
            }
            $data['l3Devices'] = [];
            foreach (PluginSettings::l3Devices()->orderBy('hostname')->get() as $d) {
                $data['l3Devices'][] = ['id' => (int) $d->device_id, 'name' => (string) $d->displayName(), 'host' => (string) $d->hostname, 'type' => (string) $d->type];
            }
        }

        if ($tab === 'backups') {
            if (! $canEdit) {
                abort(403);
            }
            $map = $this->mapName($request);
            $data['items'] = $this->historyItems($map, 300);   // the tab lists every kept state
            $data['mapName'] = $map;
            $data['view'] = null;
            if (preg_match('/^[hp]\d+$/', (string) $request->query('view'))) {
                $st = $this->loadState($map, (string) $request->query('view'));
                if ($st) {
                    $data['view'] = ['id' => (string) $request->query('view'), 'cfg' => self::cfg($st),
                        'diff' => self::diff(self::cfg($this->currentRow($map)), self::cfg($st)) + $this->manualDiff($st)];
                }
            }
        }

        if ($tab === 'settings') {
            $data['deviceList'] = $this->deviceList($request->user());
            $data['userList'] = $isAdmin ? self::userList() : [];
            $data['editorIds'] = $isAdmin ? PluginSettings::editors() : [];
            $data['viewerIds'] = $isAdmin ? PluginSettings::viewers() : [];
            $data['selected'] = PluginSettings::selectedDevices();
        }

        if ($tab === 'updates') {
            $data['installed'] = Updater::installed();
            $data['latest'] = PluginSettings::get('update_check') ? Updater::latest() : ['error' => 'disabled'];
            $data['available'] = Updater::updateAvailable($data['latest']);
            $data['update'] = Updater::status();
            $data['history'] = $isAdmin ? Updater::history() : [];
        }

        return view(P::PLUGIN_NAME.'::layout', $data);
    }

    /** The device of an ?api= call, or null when this user must not read it. */
    private function readableDevice(Request $request)
    {
        $id = (int) $request->query('device');

        return PluginSettings::mayReadDevice($request->user(), $id) ? PluginSettings::devices($request->user())->find($id) : null;
    }

    /** "?fresh=1" (skip the caches, ask Oxidized again) is for editors only. */
    private function wantsFresh(Request $request): bool
    {
        return (bool) $request->query('fresh') && PluginSettings::canEdit($request->user());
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
            $g = L2Source::graph($request->user(), $this->wantsFresh($request));
        } catch (Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }

        return response()->json($g + ['show_vlan' => (bool) PluginSettings::get('show_vlan'), 'version' => P::VERSION]);
    }

    /** Ports and port-channels of one device for the picker in Settings (permissions respected). */
    private function ports(Request $request)
    {
        $device = $this->readableDevice($request);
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
            $cfg = DeviceConfig::get($device, $this->wantsFresh($request));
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

    /** Manual links (admins only): add or change one, delete one. */
    private function manualLink(Request $request)
    {
        $table = DB::connection(P::DB_CONNECTION)->table('manual_links');
        if ($request->input('action') === 'delete_link') {
            self::snapshot('l2', (int) $request->user()->user_id);
            $n = $table->where('id', (int) $request->input('id'))->delete();
            Cache::forever('netmap-l2l3.manual-rev', uniqid('', true));

            return response()->json(['ok' => $n > 0]);
        }

        $row = ManualLinks::clean(json_decode((string) $request->input('link', '{}'), true) ?: []);
        if (is_string($row)) {
            return response()->json(['ok' => false, 'error' => $row], 422);
        }
        foreach (['a_node', 'b_node'] as $k) {
            $id = (int) substr($row[$k], 2);
            $ok = $row[$k][0] === 'm'
                ? DB::connection(P::DB_CONNECTION)->table('manual_nodes')->where('id', $id)->exists()
                : (bool) PluginSettings::devices($request->user())->find($id);
            if (! $ok) {
                return response()->json(['ok' => false, 'error' => 'nodes'], 404);
            }
        }
        if ($row['kind'] !== 'lag') {   // store the exact LibreNMS port names
            $row['a_port'] = $row['a_port'] ? \ArK761\NetMapL2L3\Graph\L2Source::realPort($row['a_node'], $row['a_port']) : null;
            $row['b_port'] = $row['b_port'] ? \ArK761\NetMapL2L3\Graph\L2Source::realPort($row['b_node'], $row['b_port']) : null;
        }
        $now = now();
        $id = (int) $request->input('id');
        // the same port of a device carries one cable only: no duplicate manual links
        if ($row['kind'] !== 'lag') {
            $others = DB::connection(P::DB_CONNECTION)->table('manual_links')->where('kind', '!=', 'lag')->where('id', '!=', $id)->get(['a_node', 'b_node', 'a_port', 'b_port']);
            $L2 = \ArK761\NetMapL2L3\Graph\L2Source::class;
            foreach ([['a_node', 'a_port'], ['b_node', 'b_port']] as [$nk, $pk]) {
                if (empty($row[$pk])) {
                    continue;
                }
                foreach ($others as $o) {
                    foreach ([['a_node', 'a_port'], ['b_node', 'b_port']] as [$ok, $op]) {
                        if ($o->$ok === $row[$nk] && ! empty($o->$op) && $L2::realPort($o->$ok, (string) $o->$op) === $row[$pk]) {
                            return response()->json(['ok' => false, 'error' => 'dup'], 422);   // the same port already has a cable
                        }
                    }
                }
            }
        }
        self::snapshot('l2', (int) $request->user()->user_id);
        if ($id > 0 && $table->where('id', $id)->exists()) {
            $table->where('id', $id)->update($row + ['updated_at' => $now]);
        } else {
            $id = (int) $table->insertGetId($row + ['created_at' => $now, 'updated_at' => $now]);
        }
        Cache::forever('netmap-l2l3.manual-rev', uniqid('', true));

        return response()->json(['ok' => true, 'id' => $id]);
    }

    /** Saved positions (and with $all also the look of the links) of one user. */
    private function layout($user, string $map, bool $all = false): array
    {
        try {
            $tbl = fn () => DB::connection(P::DB_CONNECTION)->table('layouts');
            $row = $tbl()->where(['user_id' => 0, 'map' => $map])->first();
            // the shared layout is missing, or it was only ever created by position saves (no styles: no locations, port-channels, groups):
            // it starts from the fullest personal layout, and is stored at once so every user gets the very same map
            $empty = ! $row || trim((string) ($row->styles ?? '')) === '' || trim((string) $row->styles) === '{}' || trim((string) $row->styles) === 'null';
            if ($empty) {
                $best = null;
                $bestScore = -1;
                foreach ($tbl()->where('map', $map)->where('user_id', '!=', 0)->get() as $r) {
                    $st = json_decode((string) ($r->styles ?? ''), true) ?: [];
                    $score = count($st['locations'] ?? []) * 1000 + count($st['bundles'] ?? []) * 1000 + count($st['groups'] ?? []) * 100 + count(json_decode((string) $r->positions, true) ?: []);
                    if ($score > $bestScore) {
                        $best = $r;
                        $bestScore = $score;
                    }
                }
                $bs = trim((string) ($best->styles ?? ''));
                if ($best && $bs !== '' && $bs !== '{}' && $bs !== 'null') {   // nothing to repair from when no personal layout ever saved styles
                    $now = now();
                    $tbl()->updateOrInsert(['user_id' => 0, 'map' => $map], ['positions' => $best->positions, 'styles' => $best->styles ?? null, 'updated_at' => $now, 'created_at' => $now]);
                    $row = $best;
                } elseif (! $row && $best) {
                    $row = $best;   // positions only
                }
            }
        } catch (Throwable) {
            $row = null;
        }
        $pos = $row ? (json_decode($row->positions, true) ?: []) : [];
        if (! $all) {
            return $pos;
        }

        $st = $row && isset($row->styles) ? (json_decode((string) $row->styles, true) ?: []) : [];

        return ['positions' => (object) $pos, 'styles' => (object) ($st['edges'] ?? []), 'groups' => $st['groups'] ?? [], 'locations' => $st['locations'] ?? [], 'bundles' => $st['bundles'] ?? [], 'uplinks' => (object) ($st['uplinks'] ?? [])];
    }

    /** @return array<string, string> device node id => the uplink (AGG) port name */
    private static function cleanUplinks(mixed $in): array
    {
        $o = [];
        foreach (is_array($in) ? $in : [] as $k => $v) {
            if (is_string($k) && preg_match('/^d:\d{1,10}$/', $k) && is_string($v) && $v !== '' && count($o) < 500) {
                $o[$k] = mb_substr($v, 0, 120);
            }
        }

        return $o;
    }

    /** Groups of devices that move together (e.g. a pair of core switches). @return array<int, string[]> */
    private static function cleanGroups(mixed $in): array
    {
        $out = [];
        $used = [];
        foreach (is_array($in) ? $in : [] as $g) {
            $ids = array_values(array_unique(array_filter((array) $g, fn ($id) => is_string($id) && preg_match('/^[dm]:\d{1,10}$/', $id) && ! isset($used[$id]))));
            if (count($ids) >= 2 && count($ids) <= 50 && count($out) < 200) {
                foreach ($ids as $id) {
                    $used[$id] = true;
                }
                $out[] = $ids;
            }
        }

        return $out;
    }

    /** Look of the links (shape, bend, width, colour, dashes, arrows, label, hidden), per user. */
    private static function cleanStyles(mixed $in): array
    {
        $out = [];
        foreach (is_array($in) ? $in : [] as $id => $st) {
            if (! is_string($id) || ! preg_match('/^e:[\w.\-]{1,64}$/', $id) || ! is_array($st) || count($out) >= 5000) {
                continue;
            }
            $c = [];
            if (in_array($st['shape'] ?? null, ['straight', 'arc', 'elbow_h', 'elbow_v'], true)) {
                $c['shape'] = $st['shape'];
            }
            if (isset($st['bend']) && is_numeric($st['bend'])) {
                $c['bend'] = round(max(-1, min(1, (float) $st['bend'])), 3);
            }
            if (isset($st['vx']) && is_numeric($st['vx'])) {   // place of a vertical link: 0 = left edge .. 1 = right edge
                $c['vx'] = round(max(0, min(1, (float) $st['vx'])), 4);
            }
            if (isset($st['width']) && is_numeric($st['width'])) {
                $c['width'] = round(max(0.5, min(30, (float) $st['width'])), 1);
            }
            if (isset($st['color']) && is_string($st['color']) && preg_match('/^#[0-9a-f]{6}$/i', $st['color'])) {
                $c['color'] = strtolower($st['color']);
            }
            if (in_array($st['dash'] ?? null, ['solid', 'dashed', 'dotted'], true)) {
                $c['dash'] = $st['dash'];
            }
            if (in_array($st['arrows'] ?? null, ['none', 'to', 'from', 'both'], true)) {
                $c['arrows'] = $st['arrows'];
            }
            if (isset($st['label']) && is_string($st['label'])) {
                $c['label'] = mb_substr($st['label'], 0, 80);
            }
            if (in_array($st['wan'] ?? null, ['ext', 'hyb'], true)) {   // link type: absent = internal, ext = WAN / Internet from a provider, hyb = WAN carried inside a VLAN (tagged)
                $c['wan'] = $st['wan'];
            }
            if (in_array($st['par'] ?? null, ['a', 'b'], true)) {   // which end is the superior (parent) one: a = the 'from' end, b = the 'to' end; absent = decided from the AGG (uplink) port
                $c['par'] = $st['par'];
            }
            foreach (['nolabel', 'hidden'] as $flag) {
                if (! empty($st[$flag])) {
                    $c[$flag] = true;
                }
            }
            if ($c) {
                $out[$id] = $c;
            }
        }

        return $out;
    }

    /** Ports of one device for the "add link" dialog: physical ports + port-channels with description and link state, from LibreNMS and the config. */
    private function portNames(Request $request)
    {
        $device = $this->readableDevice($request);
        if (! $device) {
            return response()->json(['error' => 'device not found'], 404);
        }
        $ports = [];   // name => [description, up]
        $lags = [];
        try {
            foreach (DB::table('ports')->where('device_id', $device->device_id)->where('deleted', 0)->get(['ifName', 'ifDescr', 'ifAlias', 'ifType', 'ifOperStatus', 'ifSpeed']) as $p) {
                $name = (string) ($p->ifName ?: $p->ifDescr);
                if ($name === '') {
                    continue;
                }
                $alias = trim((string) $p->ifAlias);
                $info = [$alias !== $name && $alias !== (string) $p->ifDescr ? $alias : '', strtolower((string) $p->ifOperStatus) === 'up', (float) $p->ifSpeed];
                if (Lag::isLag($p->ifType, $name)) {
                    $lags[$name] = $info;
                } elseif (! Lag::isVirtual($p->ifType) || \ArK761\NetMapL2L3\Graph\Faceplate::looksPhysical($name)) {
                    $ports[$name] = $info;
                }
            }
        } catch (Throwable) {
            // config below
        }
        try {
            $cfg = DeviceConfig::get($device);
            $desc = $cfg['parsed']['desc'] ?? [];   // normalised port name => description
            foreach (array_keys($cfg['parsed']['ports'] ?? []) as $name) {
                $ports[(string) $name] ??= ['', false];
            }
            foreach ($cfg['parsed']['lags'] ?? [] as $key => $lag) {
                $lags[is_int($key) ? 'port-channel'.$key : (string) $key] ??= ['', false];
            }
            $fill = function (array $list) use ($desc): array {
                foreach ($list as $name => $info) {
                    $k = \ArK761\NetMapL2L3\Config\Parser::norm((string) $name);
                    if ($info[0] === '' && ! empty($desc[$k])) {
                        $list[$name][0] = (string) $desc[$k];
                    }
                }

                return $list;
            };
            $ports = $fill($ports);
            $lags = $fill($lags);
        } catch (Throwable) {
        }
        $out = function (array $list): array {
            uksort($list, 'strnatcasecmp');
            $r = [];
            foreach ($list as $name => $info) {
                $r[] = ['n' => (string) $name, 'd' => mb_substr((string) $info[0], 0, 80), 'u' => (bool) $info[1], 's' => (float) ($info[2] ?? 0)];
            }

            return $r;
        };

        return response()->json(['device' => (int) $device->device_id, 'ports' => $out($ports), 'lags' => $out($lags)]);
    }

    /** Saved positions are per user; every logged in user may save their own. */
    private function saveLayout(Request $request)
    {
        $map = $this->mapName($request);
        $uid = 0;   // ONE layout for everybody: all editors work on the same map and everybody sees what the editors saved
        $table = DB::connection(P::DB_CONNECTION)->table('layouts');
        self::snapshot($map, (int) $request->user()->user_id);   // backup of the state that is about to be replaced

        if ($request->input('action') === 'reset_layout') {
            // keep a backup ("b:l2"), so the reset can be undone
            $row = (array) ($table->where(['user_id' => $uid, 'map' => $map])->first() ?? []);
            if ($row) {
                $table->where(['user_id' => $uid, 'map' => 'b:'.$map])->delete();
                $table->insert(array_merge($row, ['map' => 'b:'.$map, 'updated_at' => now()]));
                $table->where(['user_id' => $uid, 'map' => $map])->delete();
            }

            return response()->json(['ok' => true, 'backup' => (bool) $row]);
        }
        if ($request->input('action') === 'restore_layout') {
            $row = (array) ($table->where(['user_id' => $uid, 'map' => 'b:'.$map])->first() ?? []);
            if (! $row) {
                return response()->json(['ok' => false, 'error' => 'no_backup']);
            }
            $table->where(['user_id' => $uid, 'map' => $map])->delete();
            $table->insert(array_merge($row, ['map' => $map, 'updated_at' => now()]));

            return response()->json(['ok' => true]);
        }
        if ($request->input('action') === 'save_styles') {
            $raw = (string) $request->input('styles', '');
            $data = strlen($raw) <= 1_000_000 ? json_decode($raw, true) : null;
            $styles = self::cleanStyles($data['edges'] ?? null);
            $groups = self::cleanGroups($data['groups'] ?? null);
            $json = json_encode(['edges' => (object) $styles, 'groups' => $groups, 'locations' => \ArK761\NetMapL2L3\Graph\Locations::clean($data['locations'] ?? null), 'bundles' => \ArK761\NetMapL2L3\Graph\Bundles::clean($data['bundles'] ?? null), 'uplinks' => (object) self::cleanUplinks($data['uplinks'] ?? null)]);
            $now = now();
            if ($table->where(['user_id' => $uid, 'map' => $map])->exists()) {
                $table->where(['user_id' => $uid, 'map' => $map])->update(['styles' => $json, 'updated_at' => $now]);
            } else {
                $table->insert(['user_id' => $uid, 'map' => $map, 'positions' => '{}', 'styles' => $json, 'created_at' => $now, 'updated_at' => $now]);
            }

            return response()->json(['ok' => true, 'count' => count($styles)]);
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

    /**
     * Keeps the current state (shared layout; for the L2 map also the manual links and own objects) in layout_history before it
     * is changed. Identical states are stored once, the newest 300 are kept. False = the backup could not be written.
     */
    public static function snapshot(string $map, int $by, string $note = ''): bool
    {
        try {
            $db = DB::connection(P::DB_CONNECTION);
            $row = $db->table('layouts')->where(['user_id' => 0, 'map' => $map])->first();
            $manual = $map === 'l2' ? ManualBackup::read($db) : null;
            if (! $row && empty($manual['nodes']) && empty($manual['links'])) {
                return true;   // nothing to keep yet
            }
            $positions = (string) ($row->positions ?? '{}');
            $styles = $row->styles ?? null;
            $json = $manual === null ? null : json_encode($manual);
            $hash = md5($positions.'|'.(string) $styles.'|'.(string) $json);
            $last = $db->table('layout_history')->where('map', $map)->orderByDesc('id')->first();
            if ($note === '' && $last && $last->hash === $hash) {
                return true;
            }
            $db->table('layout_history')->insert(['map' => $map, 'saved_by' => $by, 'hash' => $hash, 'positions' => $positions, 'styles' => $styles, 'manual' => $json, 'created_at' => now()] + ($note !== '' ? ['note' => mb_substr($note, 0, 120)] : []));
            $old = $db->table('layout_history')->where('map', $map)->orderByDesc('id')->skip(300)->take(1)->value('id');
            if ($old) {
                $db->table('layout_history')->where('map', $map)->where('id', '<=', $old)->delete();
            }

            return true;
        } catch (Throwable) {
            return false;   // table not migrated yet: no history, a plain save goes on
        }
    }

    private function history(Request $request)
    {
        return response()->json(['items' => $this->historyItems($this->mapName($request))]);
    }

    /** The saved states of the map (history + the old personal layouts) for the backups tab / panel. */
    private function historyItems(string $map, int $limit = 60): array
    {
        $db = DB::connection(P::DB_CONNECTION);
        $names = [];
        foreach (self::userList() as $u) {
            $names[$u['id']] = $u['name'];
        }
        $info = function ($positions, $styles, $manual = null): array {
            $st = json_decode((string) $styles, true) ?: [];

            $m = ManualBackup::decode($manual);

            return ['loc' => count($st['locations'] ?? []), 'bun' => count($st['bundles'] ?? []), 'grp' => count($st['groups'] ?? []), 'pos' => count(json_decode((string) $positions, true) ?: []),
                'lnk' => $m === null ? null : count($m['links']), 'obj' => $m === null ? null : count($m['nodes'])];
        };
        $out = [];
        try {
            foreach ($db->table('layout_history')->where('map', $map)->orderByDesc('id')->limit($limit)->get() as $h) {
                $out[] = ['id' => 'h'.$h->id, 'at' => (string) $h->created_at, 'who' => $names[(int) $h->saved_by] ?? '', 'kind' => 'history', 'note' => (string) ($h->note ?? '')] + $info($h->positions, $h->styles, $h->manual ?? null);
            }
            foreach ($db->table('layouts')->where('map', $map)->where('user_id', '!=', 0)->get() as $r) {
                $out[] = ['id' => 'p'.$r->user_id, 'at' => (string) $r->updated_at, 'who' => $names[(int) $r->user_id] ?? ('#'.$r->user_id), 'kind' => 'personal', 'note' => ''] + $info($r->positions, $r->styles ?? null);
            }
        } catch (Throwable) {
        }

        return $out;
    }

    private function loadState(string $map, string $id): ?object
    {
        $db = DB::connection(P::DB_CONNECTION);
        try {
            if (preg_match('/^h(\d+)$/', $id, $m)) {
                return $db->table('layout_history')->where(['map' => $map, 'id' => (int) $m[1]])->first();
            }
            if (preg_match('/^p(\d+)$/', $id, $m)) {
                return $db->table('layouts')->where(['map' => $map, 'user_id' => (int) $m[1]])->first();
            }
        } catch (Throwable) {
        }

        return null;
    }

    private function currentRow(string $map): ?object
    {
        try {
            return DB::connection(P::DB_CONNECTION)->table('layouts')->where(['user_id' => 0, 'map' => $map])->first();
        } catch (Throwable) {
            return null;
        }
    }

    /** The configuration of a saved state as one readable array. */
    private static function cfg(?object $row): array
    {
        $st = $row ? (json_decode((string) ($row->styles ?? ''), true) ?: []) : [];

        $m = ManualBackup::decode($row->manual ?? null);

        return ['locations' => $st['locations'] ?? [], 'bundles' => $st['bundles'] ?? [], 'groups' => $st['groups'] ?? [], 'edges' => $st['edges'] ?? new \stdClass,
            'positions' => $row ? (json_decode((string) $row->positions, true) ?: new \stdClass) : new \stdClass]
            + ($m === null ? [] : ['manual_links' => $m['links'], 'manual_nodes' => $m['nodes']]);
    }

    /** What differs between the current map ($now) and a saved state ($old): added / removed / changed items per part. */
    private static function diff(array $now, array $old): array
    {
        $out = [];
        foreach (['locations', 'bundles'] as $part) {
            $a = []; $b = [];
            foreach ($now[$part] as $x) { $a[$x['id'] ?? md5(json_encode($x))] = $x; }
            foreach ($old[$part] as $x) { $b[$x['id'] ?? md5(json_encode($x))] = $x; }
            $out[$part] = ['add' => array_values(array_map(fn ($x) => $x['name'] ?? '?', array_diff_key($b, $a))), 'del' => array_values(array_map(fn ($x) => $x['name'] ?? '?', array_diff_key($a, $b))),
                'chg' => array_values(array_map(fn ($k) => $b[$k]['name'] ?? '?', array_keys(array_filter($b, fn ($x, $k) => isset($a[$k]) && $a[$k] != $x, ARRAY_FILTER_USE_BOTH))))];
        }
        $out['groups'] = ['now' => count($now['groups']), 'then' => count($old['groups'])];
        $out['positions'] = ['moved' => count(array_filter((array) $old['positions'], fn ($p, $k) => isset(((array) $now['positions'])[$k]) && ((array) $now['positions'])[$k] != $p, ARRAY_FILTER_USE_BOTH))];
        $out['edges'] = ['now' => count((array) $now['edges']), 'then' => count((array) $old['edges'])];

        return $out;
    }

    /** Difference of the manual links / own objects; empty when the backup does not hold them. */
    private function manualDiff(object $state): array
    {
        $old = ManualBackup::decode($state->manual ?? null);
        if ($old === null) {
            return [];
        }
        $now = ManualBackup::read(DB::connection(P::DB_CONNECTION));
        $ids = [];
        foreach (array_merge($now['links'], $old['links']) as $l) {
            foreach ([$l['a_node'], $l['b_node']] as $n) {
                if (str_starts_with((string) $n, 'd:')) {
                    $ids[] = (int) substr($n, 2);
                }
            }
        }
        $names = [];
        foreach (Device::whereIn('device_id', array_unique($ids))->get() as $d) {
            $names['d:'.(int) $d->device_id] = (string) $d->displayName();
        }

        return ManualBackup::diff($now, $old, $names);
    }

    /** Puts a saved state back as the shared layout (the current one is kept in the history first). */
    private function restoreHistory(Request $request)
    {
        $map = $this->mapName($request);
        $id = (string) $request->input('id');
        $db = DB::connection(P::DB_CONNECTION);
        $src = $this->loadState($map, $id);
        if (! $src) {
            return $request->expectsJson() ? response()->json(['ok' => false], 404) : redirect(url('plugin/netmap-l2l3').'?tab=backups');
        }
        // never replace the current state when it could not be backed up first
        abort_unless(self::snapshot($map, (int) $request->user()->user_id), 500, 'backup failed');
        $now = now();
        $manual = ManualBackup::decode($src->manual ?? null);
        $db->transaction(function () use ($db, $map, $src, $manual, $now) {
            $db->table('layouts')->updateOrInsert(['user_id' => 0, 'map' => $map], ['positions' => $src->positions, 'styles' => $src->styles ?? null, 'updated_at' => $now, 'created_at' => $now]);
            if ($manual !== null) {
                ManualBackup::write($db, $manual);
            }
        });
        Cache::forever('netmap-l2l3.manual-rev', uniqid('', true));

        return $request->input('tab_form') ? redirect(url('plugin/netmap-l2l3').'?tab=backups') : response()->json(['ok' => true]);
    }

    /** @return array<int, array{id: int, name: string}> LibreNMS users, for the list of editors */
    private static function userList(): array
    {
        try {
            return DB::table('users')->orderBy('username')->get(['user_id', 'username', 'realname'])
                ->map(fn ($u) => ['id' => (int) $u->user_id, 'name' => trim($u->username.($u->realname ? ' ('.$u->realname.')' : ''))])->all();
        } catch (Throwable) {
            return [];
        }
    }

    /** @return array<int, array{id: int, name: string, host: string, ip: string, type: string}> devices the user may see */
    private function deviceList($user): array
    {
        $out = [];
        foreach (PluginSettings::devices($user)->orderBy('hostname')->get() as $d) {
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
        if ($tab === 'backups') {
            abort_unless(PluginSettings::canEdit($request->user()), 403);
            if ($request->input('action') === 'backup_now') {
                self::snapshot($this->mapName($request), (int) $request->user()->user_id, trim((string) $request->input('note')) ?: '*');
            } elseif ($request->input('action') === 'restore_history') {
                $request->merge(['tab_form' => 1]);
                $this->restoreHistory($request);
            }

            return redirect(url('plugin/netmap-l2l3').'?tab=backups');
        }
        if ($tab === 'map' && $request->input('action') === 'restore_history') {
            return PluginSettings::canEdit($request->user()) ? $this->restoreHistory($request) : abort(403);
        }
        if ($tab === 'map' && in_array($request->input('action'), ['save_layout', 'reset_layout', 'restore_layout', 'save_styles'], true)) {
            if (! PluginSettings::canEdit($request->user())) {
                abort(403);
            }

            return $this->saveLayout($request);
        }

        // the settings and the updater are admin only; editing the map objects / links / devices is for the editors too
        if (! ($tab === 'map' ? PluginSettings::canEdit($request->user()) : $request->user()?->can('admin'))) {
            abort(403);
        }
        $back = redirect(url('plugin/netmap-l2l3').'?tab='.$tab);

        if ($tab === 'map' && $request->input('action') === 'save_ports') {
            $did = (int) $request->input('device');
            if (! PluginSettings::devices($request->user())->find($did)) {
                return response()->json(['ok' => false], 404);
            }
            $ids = json_decode((string) $request->input('ids', '[]'), true);
            PluginSettings::save(['ports' => ['loaded' => [$did], 'sel' => [$did => is_array($ids) ? $ids : []]]]);

            return response()->json(['ok' => true]);
        }

        if ($tab === 'map' && in_array($request->input('action'), ['add_link', 'delete_link'], true)) {
            return $this->manualLink($request);
        }

        if ($tab === 'map' && in_array($request->input('action'), ['add_node', 'delete_node'], true)) {
            // own objects: cloud, internet line, ... (deleting one deletes its links too)
            $db = DB::connection(P::DB_CONNECTION);
            $id = (int) $request->input('id');
            if ($request->input('action') === 'delete_node') {
                self::snapshot('l2', (int) $request->user()->user_id);
                $n = $db->table('manual_nodes')->where('id', $id)->delete();
                $db->table('manual_links')->where('a_node', 'm:'.$id)->orWhere('b_node', 'm:'.$id)->delete();
                Cache::forever('netmap-l2l3.manual-rev', uniqid('', true));

                return response()->json(['ok' => $n > 0]);
            }
            $row = ManualLinks::cleanNode(json_decode((string) $request->input('node', '{}'), true) ?: []);
            if (is_string($row)) {
                return response()->json(['ok' => false, 'error' => $row], 422);
            }
            $now = now();
            self::snapshot('l2', (int) $request->user()->user_id);
            if ($id > 0 && $db->table('manual_nodes')->where('id', $id)->exists()) {
                $db->table('manual_nodes')->where('id', $id)->update($row + ['updated_at' => $now]);
            } else {
                $id = (int) $db->table('manual_nodes')->insertGetId($row + ['created_at' => $now, 'updated_at' => $now]);
            }
            Cache::forever('netmap-l2l3.manual-rev', uniqid('', true));

            return response()->json(['ok' => true, 'id' => $id, 'node' => 'm:'.$id]);
        }

        if ($tab === 'map' && $request->input('action') === 'add_devices') {
            $add = array_map('intval', (array) json_decode((string) $request->input('ids', '[]'), true));
            $ok = PluginSettings::devices($request->user())->whereIn('device_id', $add)->pluck('device_id')->map(fn ($i) => (int) $i)->all();
            PluginSettings::save(['devices' => array_merge(PluginSettings::selectedDevices(), $ok)]);

            return response()->json(['ok' => true, 'added' => count($ok)]);
        }

        if ($tab === 'map' && $request->input('action') === 'remove_devices') {
            // take devices off the map = un-select them (same as in Settings); their manual links stay stored
            $drop = array_flip(array_map('intval', (array) json_decode((string) $request->input('ids', '[]'), true)));
            $left = array_values(array_filter(PluginSettings::selectedDevices(), fn ($id) => ! isset($drop[$id])));
            PluginSettings::save(['devices' => $left]);

            return response()->json(['ok' => true, 'left' => count($left)]);
        }

        if ($tab === 'map' && $request->input('action') === 'drop_ports') {
            // "?" nodes: the ticked port has no neighbour, so removing the node = un-ticking that port
            $drop = array_flip(array_map('intval', (array) json_decode((string) $request->input('ids', '[]'), true)));
            $sel = PluginSettings::portSelection();
            $touched = [];
            foreach ($sel as $did => $ids) {
                $keep = array_values(array_filter($ids, fn ($i) => ! isset($drop[$i])));
                if (count($keep) !== count($ids) && PluginSettings::devices($request->user())->find($did)) {
                    $touched[$did] = $keep;
                }
            }
            if ($touched) {
                PluginSettings::save(['ports' => ['loaded' => array_keys($touched), 'sel' => $touched]]);
            }

            return response()->json(['ok' => true, 'changed' => count($touched)]);
        }

        if ($tab === 'l3') {   // settings of this tab (admin only, checked above)
            $rejected = PluginSettings::save($request->only(['l3_enabled', 'l3_present', 'l3_types', 'l3_groups']));

            return $back->with('netmap_status', $rejected ? 'error' : 'saved')->with('netmap_rejected', $rejected);
        }

        if ($tab === 'settings') {
            $rejected = PluginSettings::save($request->only(array_keys(PluginSettings::DEFAULTS)) + ['devices' => (array) $request->input('devices', []), 'editors_present' => $request->input('editors_present'), 'editors' => (array) $request->input('editors', []), 'viewers' => (array) $request->input('viewers', []),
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
