<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Settings, statuses and users. Use after "auth" and "admin". */
class OwnerOnly
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->isOwner(), 403);

        return $next($request);
    }
}
