<?php

namespace App\Repairs;

use App\Models\Status;
use Illuminate\Validation\ValidationException;

/** Every stage must keep at least one active status, and a status in use stays what it is. */
class StatusRules
{
    public function checkUpdate(Status $status): void
    {
        $was = Stage::from($status->getRawOriginal('stage'));
        $moved = $status->stage !== $was;

        if ($moved && $status->repairs()->exists()) {
            $this->refuse('stage', 'admin.status_used_stage');
        }

        if (($moved || ! $status->active) && $status->getOriginal('active') && $this->isLast($status, $was)) {
            $this->refuse($moved ? 'stage' : 'active', 'admin.status_last');
        }
    }

    public function checkDelete(Status $status): void
    {
        if ($status->repairs()->exists()) {
            $this->refuse('status', 'admin.status_used');
        }

        if ($status->getOriginal('active') && $this->isLast($status, Stage::from($status->getRawOriginal('stage')))) {
            $this->refuse('status', 'admin.status_last');
        }
    }

    private function isLast(Status $status, Stage $stage): bool
    {
        return Status::query()->active()->where('stage', $stage)->whereKeyNot($status->getKey())->doesntExist();
    }

    private function refuse(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => __($message)]);
    }
}
