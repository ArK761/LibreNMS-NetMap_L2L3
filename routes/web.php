<?php

use ArK761\NetMapL2L3\Http\Controllers\MapController;
use Illuminate\Support\Facades\Route;

// ONE route for the whole plugin. Tabs/actions/JSON endpoints use ?tab=... / ?api=...
// so the LibreNMS route cache does not need to change when the plugin is updated.
Route::middleware(['web', 'auth'])->group(function (): void {
    Route::match(['get', 'post'], 'plugin/netmap-l2l3', [MapController::class, 'index'])
        ->name('netmap-l2l3.index');
});
