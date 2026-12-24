<?php

namespace App\Repairs;

use App\Models\Repair;
use App\Models\Status;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ChangeStatus
{
    public function __invoke(Repair $repair, Status $to, ?User $by = null): Repair
    {
        DB::transaction(function () use ($repair, $to, $by) {
            // Work on what is stored now, not on a page that may have been open for a while.
            $repair->refresh()->load('status');
            $from = $repair->status;

            if ($from->is($to)) {
                return;
            }

            $repair->status()->associate($to);

            $repair->handed_over_at = $to->stage === Stage::HandedOver ? ($repair->handed_over_at ?? now()) : null;

            // Handed over or cancelled, the device goes back: nobody needs the lock code any more.
            if ($to->stage->closed()) {
                $repair->passcode = null;
            }

            // The shop moved on without waiting, so the open price question is withdrawn.
            if ($to->stage !== Stage::Approval && $repair->price_answer === PriceAnswer::Waiting) {
                $repair->price_answer = PriceAnswer::None;
            }

            $repair->save();
            $repair->record('status', ['from' => $this->snapshot($from), 'to' => $this->snapshot($to)], true, $by);
        });

        return $repair;
    }

    /** Kept in the history, so it still reads right after a status is renamed or deleted. */
    private function snapshot(Status $status): array
    {
        return ['id' => $status->id, 'stage' => $status->stage->value, 'name' => $status->name];
    }
}
