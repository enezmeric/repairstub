<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

// The database cache and session stores keep expired rows until somebody removes them.
// Needs "php artisan schedule:run" in cron; see README.
Schedule::call(function () {
    if (config('cache.default') === 'database') {
        $store = config('cache.stores.database');

        foreach ([$store['table'], $store['lock_table'] ?: 'cache_locks'] as $table) {
            DB::connection($store['connection'])->table($table)->where('expiration', '<', now()->getTimestamp())->delete();
        }
    }

    if (config('session.driver') === 'database') {
        DB::connection(config('session.connection'))->table(config('session.table'))
            ->where('last_activity', '<', now()->subMinutes((int) config('session.lifetime'))->getTimestamp())
            ->delete();
    }
})->daily()->name('prune-expired');
