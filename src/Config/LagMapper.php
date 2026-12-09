<?php

namespace ArK761\NetMapL2L3\Config;

/** Matches the port-channels found in a config with the ports LibreNMS knows (by interface name). */
class LagMapper
{
    /**
     * @param  array  $parsed  Parser::parse() result
     * @param  iterable  $ports  objects with port_id, ifName, ifDescr
     * @return array{members: array<int, array{0: int, 1: string}>, lag_ids: int[], desc: array<int, string>}
     */
    public static function map(array $parsed, iterable $ports): array
    {
        $byName = [];
        foreach ($ports as $p) {
            foreach ([$p->ifName ?? null, $p->ifDescr ?? null] as $n) {
                if ($n) {
                    $byName[Parser::norm((string) $n)] ??= $p;
                }
            }
        }

        $members = [];
        $lagIds = [];
        foreach ($parsed['lags'] ?? [] as $lag) {
            $lagPort = null;
            foreach ($lag['names'] as $n) {
                if (isset($byName[$n])) {
                    $lagPort = $byName[$n];
                    break;
                }
            }
            if (! $lagPort) {
                continue;
            }
            $lagIds[] = (int) $lagPort->port_id;
            foreach ($lag['members'] as $m) {
                if (isset($byName[$m])) {
                    $members[(int) $byName[$m]->port_id] = [(int) $lagPort->port_id, (string) ($lagPort->ifName ?: $lagPort->ifDescr)];
                }
            }
        }

        $desc = [];
        foreach ($parsed['desc'] ?? [] as $name => $text) {
            if (isset($byName[$name])) {
                $desc[(int) $byName[$name]->port_id] = (string) $text;
            }
        }

        return ['members' => $members, 'lag_ids' => array_values(array_unique($lagIds)), 'desc' => $desc];
    }
}
