<?php

namespace App\Repairs;

use App\Models\Status;

/** The statuses a new shop starts with, one per stage, from database/statuses.php. */
class DefaultStatuses
{
    public function __invoke(): void
    {
        if (Status::query()->exists()) {
            return;
        }

        foreach (require database_path('statuses.php') as $sort => $status) {
            Status::query()->create([...$status, 'sort' => $sort + 1]);
        }
    }
}
