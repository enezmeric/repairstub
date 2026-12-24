<?php

namespace App\Repairs;

use App\Models\Repair;
use Illuminate\Support\Facades\Route;

/** The address where a customer follows a job. The only place that builds it. */
class TrackingLink
{
    public static function for(Repair $repair, ?string $locale = null): string
    {
        $locale ??= $repair->locale;
        $code = TrackingCode::format($repair->code);

        // On a live site the address is the configured one, whatever the request calls the host.
        if (app()->isProduction()) {
            $path = config("shop.locales.{$locale}.track", 'track');

            return rtrim((string) config('app.url'), '/')."/{$locale}/{$path}/{$code}";
        }

        return Route::has("{$locale}.track.show")
            ? route("{$locale}.track.show", ['code' => $code])
            : url("{$locale}/track/{$code}");
    }
}
