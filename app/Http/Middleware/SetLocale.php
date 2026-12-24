<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/** Language of a public page, given by the route: middleware('locale:tr') on routes named tr.* */
class SetLocale
{
    public function handle(Request $request, Closure $next, string $locale)
    {
        if (! in_array($locale, Locales::visible(), true)) {
            // A switched-off language: show the same page in one that is on.
            $other = Locales::visible()[0];
            $name = $other.'.'.Str::after((string) $request->route()->getName(), "{$locale}.");

            return redirect(Route::has($name) ? route($name, [...$request->route()->originalParameters(), ...$request->query()]) : '/');
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
