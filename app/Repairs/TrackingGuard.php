<?php

namespace App\Repairs;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Slows down guessing of tracking codes. Only wrong codes are counted, so a customer with
 * the right one is never slowed, and a right code does not clear the count.
 *
 * There is deliberately no limit that shuts out everyone: it would let anybody lock real
 * customers out. When wrong codes pour in from many addresses, each address gets fewer
 * tries instead. An address that typed nothing wrong is not affected.
 */
class TrackingGuard
{
    private const EVERYONE = 'track-miss';

    public function blocked(string $ip): bool
    {
        return RateLimiter::tooManyAttempts($this->key($ip), $this->limit());
    }

    public function miss(string $ip): void
    {
        $seconds = config('shop.track_limit.minutes') * 60;

        RateLimiter::hit($this->key($ip), $seconds);
        RateLimiter::hit(self::EVERYONE, $seconds);
    }

    /** Seconds until the address may try again. */
    public function retryAfter(string $ip): int
    {
        return max(1, RateLimiter::availableIn($this->key($ip)));
    }

    private function limit(): int
    {
        $busy = RateLimiter::attempts(self::EVERYONE) >= config('shop.track_limit.everyone');

        return config($busy ? 'shop.track_limit.per_address_when_busy' : 'shop.track_limit.per_address');
    }

    /** One IPv6 customer usually holds a whole /64, so that is counted as one address. */
    private function key(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $ip = bin2hex(substr((string) inet_pton($ip), 0, 8));
        }

        return self::EVERYONE.':'.$ip;
    }
}
