<?php

namespace App\Repairs;

use App\Models\Repair;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * The only place that changes the price of a job, or what the customer is shown of it.
 *
 * Everything is decided on the row read inside the transaction, never on the copy the
 * caller holds: the customer may have answered in the meantime.
 */
class SetPrice
{
    /**
     * @param  int|null  $price  in cents
     * @param  bool  $ask  send the price to the customer and wait for yes or no
     * @param  int|null  $seenRevision  price_revision the person was looking at; a later one stops the change
     *
     * @throws ValidationException when the job is closed (asking) or the price moved on
     */
    public function __invoke(Repair $repair, ?int $price, ?User $by = null, bool $ask = false, ?int $seenRevision = null): Repair
    {
        if ($price !== null && $price < 0) {
            throw new InvalidArgumentException('A price cannot be negative.');
        }

        DB::transaction(function () use ($repair, $price, $by, $ask, $seenRevision) {
            $repair->refresh()->load('status');

            if ($seenRevision !== null && $seenRevision !== $repair->price_revision) {
                $this->refuseStale($repair);
            }

            if ($ask && $repair->isClosed()) {
                throw ValidationException::withMessages(['estimated_price' => __('admin.job_closed')]);
            }

            if (! $ask && $price === $repair->estimated_price) {
                return;
            }

            // While the question is open it stays open, for the new price.
            $waiting = $ask || ($price !== null && $repair->price_answer === PriceAnswer::Waiting);

            $repair->estimated_price = $price;
            $repair->price_revision++;
            $repair->price_answer = $waiting ? PriceAnswer::Waiting : PriceAnswer::None;
            $repair->price_answered_at = null;
            $repair->save();

            $repair->record('price', [
                'price' => $price, 'currency' => $repair->currency,
                'revision' => $repair->price_revision, 'asked' => $ask,
            ], true, $by);
        });

        return $repair;
    }

    /**
     * The parts and labour changed. The customer who is being asked sees them, so an
     * answer to the page as it was no longer counts, even when the total is the same.
     */
    public function linesChanged(Repair $repair): void
    {
        DB::transaction(function () use ($repair) {
            $repair->refresh();

            if ($repair->price_answer === PriceAnswer::Waiting) {
                $repair->price_revision++;
                $repair->save();
            }
        });
    }

    private function refuseStale(Repair $repair): never
    {
        $now = $repair->estimated_price === null ? '—' : $repair->money($repair->estimated_price);

        if ($repair->price_answer !== PriceAnswer::None) {
            $now .= ' ('.__("admin.price_answers.{$repair->price_answer->value}").')';
        }

        throw ValidationException::withMessages(['estimated_price' => __('admin.price_moved', ['price' => $now])]);
    }
}
