<?php

namespace App\Support;

use App\Models\Customer;
use App\Models\Status;
use App\Models\User;
use App\Repairs\AnswerPrice;
use App\Repairs\AskPrice;
use App\Repairs\ChangeStatus;
use App\Repairs\OpenRepair;
use App\Repairs\Stage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Loads database/demo.php. Jobs go through the same classes as real ones, with the clock
 * set back, so their history looks like a shop that has been working for a while.
 */
class DemoShop
{
    public function __construct(
        private readonly Settings $settings,
        private readonly OpenRepair $open,
        private readonly ChangeStatus $changeStatus,
        private readonly AskPrice $askPrice,
        private readonly AnswerPrice $answerPrice,
    ) {}

    public function load(): void
    {
        $demo = require database_path('demo.php');
        $clock = Carbon::getTestNow();
        $now = Carbon::now();

        try {
            DB::transaction(function () use ($demo, $now) {
                $this->settings->put($demo['settings']);
                $technicians = array_map($this->technician(...), $demo['technicians']);
                $customers = array_map(fn (array $data) => [
                    'record' => Customer::query()->create(collect($data)->except('locale')->all()),
                    'locale' => $data['locale'],
                ], $demo['customers']);

                // Oldest first, so job numbers grow with time.
                $jobs = collect($demo['jobs'])->sortByDesc('days_ago');

                foreach ($jobs as $job) {
                    $this->job($job, $customers[$job['customer']], $technicians, $now);
                }
            });
        } finally {
            Carbon::setTestNow($clock);
        }
    }

    /** Somebody to assign jobs to. Nobody knows the password; the owner can set one. */
    private function technician(array $data): User
    {
        return User::query()->firstWhere('email', $data['email'])
            ?? User::createAs(User::TECHNICIAN, $data['name'], $data['email'], Str::random(40));
    }

    private function job(array $job, array $customer, array $technicians, Carbon $now): void
    {
        $device = $customer['record']->devices()->firstOrCreate(
            ['brand' => $job['device'][1], 'model' => $job['device'][2]],
            ['category' => $job['device'][0], 'serial' => $job['device'][3] ?? null],
        );

        $steps = $job['steps'];
        $opened = $now->copy()->subDays($job['days_ago'])->subHours(3);
        // The steps are spread evenly between the hand-in and now.
        $gap = (int) ($opened->diffInSeconds($now) / (count($steps) + 1));
        Carbon::setTestNow($opened);

        $by = isset($job['technician']) ? $technicians[$job['technician']] : null;
        $repair = ($this->open)($device, [
            'locale' => $customer['locale'],
            'technician_id' => $by?->getKey(),
            'promised_on' => isset($job['due']) ? $now->copy()->addDays($job['due'])->toDateString() : null,
            ...collect($job)->only(['fault', 'accessories', 'passcode', 'public_note', 'internal_note', 'estimated_price'])->all(),
        ], $by);

        foreach ($job['items'] ?? [] as [$kind, $name, $quantity, $price]) {
            $repair->items()->create(['kind' => $kind, 'name' => $name, 'quantity' => $quantity, 'unit_price' => $price]);
        }

        foreach ($steps as $index => $step) {
            Carbon::setTestNow($opened->copy()->addSeconds($gap * ($index + 1)));

            if (str_starts_with($step, 'ask:')) {
                ($this->askPrice)($repair, (int) substr($step, 4), $by);
            } elseif ($step === 'accept' || $step === 'decline') {
                ($this->answerPrice)($repair, $step === 'accept', $repair->price_revision);
            } else {
                ($this->changeStatus)($repair, Status::firstOfStage(Stage::from($step)), $by);
            }
        }
    }
}
