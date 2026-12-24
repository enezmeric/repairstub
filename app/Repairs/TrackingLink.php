<?php

namespace App\Repairs;

use App\Models\Repair;
use Illuminate\Support\Facades\Route;

/** The address where a customer follows a job. The only place that builds it. */
class TrackingLink
{
    public static function for(Repair $repair): string
    {
        $locale = $repair->locale;
        $code = TrackingCode::format($repair->code);

        return Route::has("{$locale}.track.show")
            ? route("{$locale}.track.show", ['code' => $code])
            : url("{$locale}/track/{$code}");
    }

    /** False until the public tracking page exists. */
    public static function available(Repair $repair): bool
    {
        return Route::has("{$repair->locale}.track.show");
    }
}
