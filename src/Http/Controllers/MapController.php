<?php

namespace ArK761\NetMapL2L3\Http\Controllers;

use ArK761\NetMapL2L3\NetMapProvider as P;
use ArK761\NetMapL2L3\Support\PluginSettings;
use ArK761\NetMapL2L3\Support\Updater;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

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

        if ($tab === 'updates') {
            $data['installed'] = Updater::installed();
            $data['latest'] = PluginSettings::get('update_check') ? Updater::latest() : ['error' => 'disabled'];
            $data['available'] = Updater::updateAvailable($data['latest']);
            $data['update'] = Updater::status();
            $data['history'] = Updater::history();
        }

        return view(P::PLUGIN_NAME.'::layout', $data);
    }

    private function post(Request $request, string $tab)
    {
        if (! $request->user()?->can('admin')) {
            abort(403);
        }
        $back = redirect(url('plugin/netmap-l2l3').'?tab='.$tab);

        if ($tab === 'settings') {
            $rejected = PluginSettings::save($request->only(array_keys(PluginSettings::DEFAULTS)));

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
