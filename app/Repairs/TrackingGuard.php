<?php

namespace App\Repairs;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Slows down guessing of tracking codes. Only wrong codes are counted and a right code
 * does not clear the count. An address that has used up its tries is turned away for the
 * rest of the window, right code or not: otherwise guessing would go on. Many people can
 * share one address (mobile networks, shop Wi-Fi), so the limit is generous; the codes are
 * far too many to guess at that rate.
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
            $packed = (string) inet_pton($ip);

            // An IPv4 address written as IPv6 (::ffff:1.2.3.4) is that one IPv4 address.
            $ip = str_starts_with($packed, str_repeat("\0", 10)."\xff\xff")
                ? (string) inet_ntop(substr($packed, 12))
                : bin2hex(substr($packed, 0, 8));
        }

        return self::EVERYONE.':'.$ip;
    }
}
