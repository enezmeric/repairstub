<?php

namespace App\Repairs;

use App\Models\Repair;
use App\Models\Status;
use Illuminate\Support\Facades\DB;

/** The customer's yes or no. */
class AnswerPrice
{
    public function __construct(private readonly ChangeStatus $changeStatus) {}

    /**
     * @param  int  $revision  price_revision of the price the customer was looking at
     * @return bool false when the answer does not count: already answered, price changed or job closed
     */
    public function __invoke(Repair $repair, bool $accept, int $revision): bool
    {
        return DB::transaction(function () use ($repair, $accept, $revision) {
            $answer = $accept ? PriceAnswer::Accepted : PriceAnswer::Declined;

            // One conditional update, so only the first of two answers can win.
            $taken = Repair::query()
                ->whereKey($repair->getKey())
                ->where('price_answer', PriceAnswer::Waiting)
                ->where('price_revision', $revision)
                ->open()
                ->update(['price_answer' => $answer, 'price_answered_at' => now()]);

            if (! $taken) {
                return false;
            }

            $repair->refresh()->load('status');
            $repair->record('price_answer', ['answer' => $answer->value, 'price' => $repair->estimated_price, 'currency' => $repair->currency, 'revision' => $revision], true);

            // No means back on the bench: the shop decides what happens next.
            $stage = $accept ? Stage::Repairing : Stage::Inspecting;

            if ($repair->status->stage !== $stage) {
                ($this->changeStatus)($repair, Status::firstOfStage($stage));
            }

            return true;
        });
    }
}
