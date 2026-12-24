<?php

namespace App\Repairs;

/** Fixed steps of a job. The code follows the stage; the owner manages names and texts of statuses. */
enum Stage: string
{
    case Received = 'received';
    case Inspecting = 'inspecting';
    case Approval = 'approval';
    case Part = 'part';
    case Repairing = 'repairing';
    case Ready = 'ready';
    case HandedOver = 'handed_over';
    case Cancelled = 'cancelled';

    /** Nothing is expected from anyone any more. */
    public function closed(): bool
    {
        return $this === self::HandedOver || $this === self::Cancelled;
    }

    public function label(?string $locale = null): string
    {
        return __("admin.stages.{$this->value}", [], $locale);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
