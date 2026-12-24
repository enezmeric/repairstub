<?php

namespace App\Repairs;

use App\Models\Repair;
use App\Models\Status;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Sends a price to the customer and waits for yes or no. */
class AskPrice
{
    public function __construct(
        private readonly SetPrice $setPrice,
        private readonly ChangeStatus $changeStatus,
    ) {}

    /** @param int $price in cents */
    public function __invoke(Repair $repair, int $price, ?User $by = null): Repair
    {
        DB::transaction(function () use ($repair, $price, $by) {
            ($this->setPrice)($repair, $price, $by, ask: true);

            if ($repair->status->stage !== Stage::Approval) {
                ($this->changeStatus)($repair, Status::firstOfStage(Stage::Approval), $by);
            }
        });

        return $repair;
    }
}
