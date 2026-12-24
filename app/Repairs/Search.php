<?php

namespace App\Repairs;

use App\Models\Customer;
use App\Models\Repair;
use App\Support\Phone;
use App\Support\Text;
use Illuminate\Database\Eloquent\Builder;

/**
 * One search box for the whole panel: job number, tracking code, customer name, phone,
 * make, model and serial number.
 */
class Search
{
    /** Jobs that match, open ones first. */
    public function jobs(string $term): Builder
    {
        $words = $this->words($term);
        $phones = $this->phones($term);
        $code = TrackingCode::normalize($term);
        $number = preg_match('/^#?\s*(\d{1,9})$/', trim($term), $match) ? (int) $match[1] : null;

        return Repair::query()->where(function (Builder $query) use ($words, $phones, $code, $number) {
            // Every word must be found somewhere: "ayse samsung".
            $query->where(function (Builder $query) use ($words) {
                if (! $words) {
                    $query->whereRaw('1 = 0');
                }

                foreach ($words as $word) {
                    $query->where(fn (Builder $query) => $query
                        ->whereHas('customer', fn (Builder $customer) => $this->contains($customer, 'search_text', $word))
                        ->orWhereHas('device', fn (Builder $device) => $this->contains($device, 'search_text', $word)));
                }
            });

            if ($phones) {
                $query->orWhereHas('customer', fn (Builder $customer) => $this->anyPhone($customer, $phones));
            }

            if ($code) {
                $query->orWhere('code', $code);
            }

            if ($number !== null) {
                $query->orWhere('number', $number);
            }
        })->orderByRaw('(select stage from statuses where statuses.id = repairs.status_id) in (?, ?)', [
            Stage::HandedOver->value, Stage::Cancelled->value,
        ])->orderByDesc('number');
    }

    /** Customers that match by name, email or phone. */
    public function customers(string $term): Builder
    {
        $words = $this->words($term);
        $phones = $this->phones($term);

        return Customer::query()->where(function (Builder $query) use ($words, $phones) {
            $query->where(function (Builder $query) use ($words) {
                if (! $words) {
                    $query->whereRaw('1 = 0');
                }

                foreach ($words as $word) {
                    $this->contains($query, 'search_text', $word);
                }
            });

            if ($phones) {
                $query->orWhere(fn (Builder $query) => $this->anyPhone($query, $phones));
            }
        })->orderBy('search_text');
    }

    /** @return list<string> */
    private function words(string $term): array
    {
        return array_slice(array_values(array_filter(explode(' ', Text::fold($term)), fn (string $word) => $word !== '')), 0, 6);
    }

    /** Digits to look for when the whole term reads as a phone number. */
    private function phones(string $term): array
    {
        if (! preg_match('/^[\d\s+().\/\-]+$/', $term) || strlen(Phone::digits($term)) < 4) {
            return [];
        }

        return array_values(array_filter(
            Phone::searchDigits($term, setting('whatsapp_code', '90')),
            fn (string $digits) => strlen($digits) >= 4,
        ));
    }

    private function anyPhone(Builder $query, array $phones): void
    {
        $query->where(function (Builder $query) use ($phones) {
            foreach ($phones as $digits) {
                $query->orWhere('phone_key', 'like', "%{$digits}%");
            }
        });
    }

    private function contains(Builder $query, string $column, string $word): void
    {
        $query->whereRaw("{$column} like ? escape '\\'", [Text::like($word)]);
    }
}
