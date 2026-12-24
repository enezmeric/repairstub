<?php

namespace App\Http\Middleware;

use App\Support\DemoLogin;
use App\Support\Locales;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The panel: any active owner or technician. Use after the "auth" middleware. */
class AdminOnly
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user, 403);

        // Switched off while signed in: the session ends here.
        if (! $user->active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login');
        }

        // A trial session must not survive a move to a real server.
        abort_if($user->email === DemoLogin::NAME && ! DemoLogin::allowed($request), 403);

        $locale = $user->locale ?? $request->getPreferredLanguage(Locales::codes());

        if (in_array($locale, Locales::codes(), true)) {
            app()->setLocale($locale);
            Carbon::setLocale($locale);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
