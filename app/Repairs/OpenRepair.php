<?php

namespace App\Repairs;

use App\Models\Device;
use App\Models\Repair;
use App\Models\Status;
use App\Models\User;
use App\Support\Locales;
use App\Support\Money;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Takes a device in: gives the job its number, tracking code and first status. */
class OpenRepair
{
    public const FIRST_NUMBER = 1001;

    /**
     * @param  array<string, mixed>  $data  fault (required), locale, accessories, passcode,
     *                                      estimated_price (cents), promised_on, public_note, internal_note, technician_id
     */
    public function __invoke(Device $device, array $data, ?User $by = null): Repair
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($device, $data, $by) {
                    $repair = new Repair([...$data, 'locale' => $data['locale'] ?? Locales::default()]);
                    $repair->number = max(self::FIRST_NUMBER - 1, (int) Repair::query()->max('number')) + 1;
                    $repair->code = TrackingCode::generate();
                    $repair->currency = Money::currency();
                    $repair->device()->associate($device);
                    $repair->customer_id = $device->customer_id;
                    $repair->status()->associate(Status::firstOfStage(Stage::Received));
                    $repair->save();
                    $repair->record('created', [], true, $by);

                    return $repair;
                });
            } catch (UniqueConstraintViolationException $e) {
                // Two jobs saved at the same moment took the same number.
                if ($attempt >= 3) {
                    throw $e;
                }
            }
        }
    }
}
