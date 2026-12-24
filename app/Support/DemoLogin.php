<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * The "admin" account for trying the app on your own computer. app:install gives it a
 * random password and writes it to the terminal.
 *
 * It is a throw-away account, so it is accepted only when the app is a local copy and the
 * visitor sits at that same computer.
 */
class DemoLogin
{
    public const NAME = 'admin';

    public static function allowedByConfig(): bool
    {
        return app()->environment('local') && self::isLocalHost(parse_url((string) config('app.url'), PHP_URL_HOST));
    }

    public static function allowed(Request $request): bool
    {
        return self::allowedByConfig()
            && self::isLocalHost($request->getHost())
            && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)
            // A proxy or a tunnel in front means the visitor may be anywhere.
            && ! $request->headers->has('X-Forwarded-For')
            && ! $request->headers->has('Forwarded');
    }

    public static function exists(): bool
    {
        return User::query()->where('email', self::NAME)->exists();
    }

    private static function isLocalHost(?string $host): bool
    {
        return $host !== null && preg_match('/^(localhost|127\.0\.0\.1|\[::1\]|[a-z0-9.-]+\.(localhost|test))$/i', $host) === 1;
    }
}
