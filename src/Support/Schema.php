<?php

namespace ArK761\NetMapL2L3\Support;

use ArK761\NetMapL2L3\NetMapProvider as P;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Keeps the plugin database schema up to date automatically
 * (no matter how the plugin was updated). Cheap: one cache read per request.
 */
class Schema
{
    public static function latestMigration(): string
    {
        $files = glob(P::MIGRATIONS_PATH.'/*.php') ?: [];
        sort($files);

        return $files ? basename(end($files), '.php') : '';
    }

    public static function ensureUpToDate(): void
    {
        $latest = self::latestMigration();
        if ($latest === '' || Cache::get('netmap-l2l3.schema') === $latest || Cache::has('netmap-l2l3.schema-failed')) {
            return;
        }

        $lock = Cache::lock('netmap-l2l3.migrating', 120);
        if (! $lock->get()) {
            return; // another process is migrating right now
        }

        try {
            $code = Artisan::call('netmap:install');
            if ($code === 0) {
                Cache::forever('netmap-l2l3.schema', $latest);
            } else {
                Cache::put('netmap-l2l3.schema-failed', true, 600); // retry in 10 minutes, avoid log spam
                Log::warning('NetMapL2L3: automatic DB update failed: '.trim(Artisan::output()));
            }
        } catch (Throwable $e) {
            Cache::put('netmap-l2l3.schema-failed', true, 600);
            Log::warning('NetMapL2L3: automatic DB update failed: '.$e->getMessage());
        } finally {
            $lock->release();
        }
    }
}
