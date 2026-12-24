<?php

namespace App\Repairs;

use App\Models\Repair;
use App\Models\Status;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Sends a price to the customer and waits for yes or no. */
class AskPrice
{
    public function __construct(private readonly ChangeStatus $changeStatus) {}

    /** @param int $price in cents */
    public function __invoke(Repair $repair, int $price, ?User $by = null): Repair
    {
        if ($price < 0) {
            throw new InvalidArgumentException('A price cannot be negative.');
        }

        DB::transaction(function () use ($repair, $price, $by) {
            $repair->refresh()->load('status');

            if ($repair->isClosed()) {
                throw ValidationException::withMessages(['estimated_price' => __('admin.job_closed')]);
            }

            $repair->estimated_price = $price;
            $repair->price_revision++;
            $repair->price_answer = PriceAnswer::Waiting;
            $repair->price_answered_at = null;
            $repair->save();
            $repair->record('price', ['price' => $price, 'revision' => $repair->price_revision], true, $by);

            if ($repair->status->stage !== Stage::Approval) {
                ($this->changeStatus)($repair, Status::firstOfStage(Stage::Approval), $by);
            }
        });

        return $repair;
    }
}
