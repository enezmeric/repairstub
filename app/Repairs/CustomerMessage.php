<?php

namespace App\Repairs;

use App\Models\Repair;
use App\Support\Money;
use App\Support\Phone;

/**
 * The ready-made message of the job's status, in the job's language, and the WhatsApp link
 * that opens it. Nothing is sent by the app: a person presses send in WhatsApp.
 */
class CustomerMessage
{
    public function text(Repair $repair): string
    {
        $template = (string) $repair->status->t('message', $repair->locale);

        return trim(strtr($template, [
            '{customer}' => $repair->customer->name,
            '{device}' => $repair->device->title(),
            '{code}' => TrackingCode::format($repair->code),
            '{link}' => TrackingLink::for($repair),
            '{price}' => $repair->estimated_price === null ? '—' : Money::format($repair->estimated_price, $repair->locale),
            '{shop}' => shop_name(),
        ]));
    }

    /** True when the message mentions a price that has not been written down yet. */
    public function lacksPrice(Repair $repair): bool
    {
        return $repair->estimated_price === null
            && str_contains((string) $repair->status->t('message', $repair->locale), '{price}');
    }

    /** Null when the customer's number cannot be used. */
    public function whatsappUrl(Repair $repair): ?string
    {
        $number = Phone::international($repair->customer->phone, setting('whatsapp_code', '90'));

        if ($number === null) {
            return null;
        }

        $text = $this->text($repair);

        return "https://wa.me/{$number}".($text === '' ? '' : '?text='.rawurlencode($text));
    }
}
