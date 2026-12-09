<?php

namespace ArK761\NetMapL2L3\Graph;

use App\Models\Port;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Reads the interface stack table (ports_stack: which port sits on top of which, e.g. a port-channel over its members).
 * Column names differ between LibreNMS versions, so they are detected instead of assumed. Never throws.
 */
class StackReader
{
    /**
     * @param  int[]  $deviceIds
     * @return array{pairs: array<int, array{0: int, 1: int}>, rows: int, columns: string}
     *                                                                                    pairs = [high port id, low port id]; rows = rows in the table for these devices
     */
    public static function read(array $deviceIds): array
    {
        $none = ['pairs' => [], 'rows' => 0, 'columns' => '-'];
        if (! $deviceIds) {
            return $none;
        }

        try {
            $cols = Schema::getColumnListing('ports_stack');
            $rows = DB::table('ports_stack')->whereIn('device_id', $deviceIds)->get();
        } catch (Throwable $e) {
            return ['pairs' => [], 'rows' => 0, 'columns' => 'error: '.$e->getMessage()];
        }

        $has = fn (string ...$c) => count(array_intersect($c, $cols)) === count($c);
        $pairs = [];

        if ($has('high_port_id', 'low_port_id')) {
            $mode = 'high_port_id/low_port_id';
            foreach ($rows as $r) {
                if ($r->high_port_id && $r->low_port_id) {
                    $pairs[] = [(int) $r->high_port_id, (int) $r->low_port_id];
                }
            }
        } elseif ($has('port_id_high', 'port_id_low')) {
            $mode = 'port_id_high/port_id_low';
            foreach ($rows as $r) {
                if ($r->port_id_high && $r->port_id_low) {
                    $pairs[] = [(int) $r->port_id_high, (int) $r->port_id_low];
                }
            }
        } elseif ($has('high_ifIndex', 'low_ifIndex')) {
            $mode = 'high_ifIndex/low_ifIndex';
            try {
                $idx = [];
                foreach (Port::whereIn('device_id', $deviceIds)->get(['port_id', 'device_id', 'ifIndex']) as $p) {
                    $idx[$p->device_id.'|'.$p->ifIndex] = (int) $p->port_id;
                }
                foreach ($rows as $r) {
                    $h = $idx[$r->device_id.'|'.$r->high_ifIndex] ?? null;
                    $l = $idx[$r->device_id.'|'.$r->low_ifIndex] ?? null;
                    if ($h && $l) {
                        $pairs[] = [$h, $l];
                    }
                }
            } catch (Throwable $e) {
                $mode = 'error: '.$e->getMessage();
            }
        } else {
            $mode = 'unknown columns: '.implode(',', $cols);
        }

        return ['pairs' => $pairs, 'rows' => count($rows), 'columns' => $mode];
    }
}
