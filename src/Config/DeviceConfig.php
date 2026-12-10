<?php

namespace ArK761\NetMapL2L3\Config;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use LibreNMS\Config;
use Throwable;

/**
 * Gets the config of a LibreNMS device from Oxidized (through LibreNMS's own Oxidized client, the same as the device Config tab) and parses it.
 * Everything is cached (configs change rarely). Read only.
 */
class DeviceConfig
{
    private const TTL = 1800;

    /** @return array{ok: bool, error?: string, parsed?: array} */
    public static function get($device, bool $fresh = false): array
    {
        $key = 'netmap-l2l3.cfg2.'.(int) $device->device_id;
        if ($fresh) {
            Cache::forget($key);
        }
        $hit = Cache::get($key);
        if ($hit !== null) {
            return $hit;
        }

        $res = self::load($device);
        Cache::put($key, $res, $res['ok'] ? self::TTL : 300);

        return $res;
    }

    private static function load($device): array
    {
        // Preferred: the Oxidized client of LibreNMS itself (the one behind the Config tab of a device):
        // finds the node by hostname variants / IP and fetches the current config.
        if (class_exists(\App\ApiClients\Oxidized::class)) {
            try {
                if (! \App\ApiClients\Oxidized::isConfigured()) {
                    return ['ok' => false, 'error' => 'Oxidized is not enabled in LibreNMS (oxidized.enabled / oxidized.url)'];
                }
                $client = new \App\ApiClients\Oxidized();
                $node = $client->findNode($device);
                if (! $node) {
                    return ['ok' => false, 'error' => $client->lastError() ? 'Oxidized is unreachable' : 'device not found in Oxidized'];
                }
                $text = $client->getNodeConfig((string) $node['name'], ($node['group'] ?? '') !== '' ? (string) $node['group'] : null);
                if ($text === null || trim($text) === '') {
                    return ['ok' => false, 'error' => 'empty config from Oxidized'];
                }

                return ['ok' => true, 'parsed' => Parser::parse($text)];
            } catch (Throwable $e) {
                return ['ok' => false, 'error' => $e->getMessage()];
            }
        }

        // Fallback for versions without that client: plain HTTP to oxidized.url
        $base = rtrim((string) Config::get('oxidized.url', ''), '/');
        if ($base === '') {
            return ['ok' => false, 'error' => 'oxidized.url is not set in LibreNMS'];
        }

        try {
            $node = self::findNode($base, $device);
            if (! $node) {
                return ['ok' => false, 'error' => 'device not found in Oxidized'];
            }
            $path = '/node/fetch/'.(($node['group'] ?? '') !== '' ? rawurlencode($node['group']).'/' : '').rawurlencode($node['name']);
            $r = Http::timeout(15)->get($base.$path);
            if (! $r->successful() || trim($r->body()) === '') {
                return ['ok' => false, 'error' => 'Oxidized HTTP '.$r->status()];
            }

            return ['ok' => true, 'parsed' => Parser::parse($r->body())];
        } catch (Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** Oxidized node of the device: matched by hostname, sysName, display name or IP. */
    private static function findNode(string $base, $device): ?array
    {
        $nodes = Cache::remember('netmap-l2l3.oxidized-nodes', 300, function () use ($base) {
            $r = Http::timeout(15)->get($base.'/nodes.json');

            return $r->successful() ? (array) $r->json() : [];
        });

        $want = [];
        foreach ([$device->hostname ?? null, $device->sysName ?? null, $device->display ?? null] as $n) {
            if ($n) {
                $want[strtolower((string) $n)] = true;
            }
        }
        try {
            $ip = (string) $device->ip;
        } catch (Throwable) {
            $ip = '';
        }

        foreach ($nodes as $n) {
            $name = strtolower((string) ($n['name'] ?? ''));
            if (isset($want[$name]) || ($ip !== '' && ($n['ip'] ?? '') === $ip)) {
                return ['name' => (string) $n['name'], 'group' => (string) ($n['group'] ?? '')];
            }
        }

        return null;
    }
}
