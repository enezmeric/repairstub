<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Repair;
use App\Models\Status;
use App\Models\User;
use App\Repairs\PriceAnswer;
use App\Repairs\Stage;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class InstallTest extends TestCase
{
    public function test_the_demo_shop_covers_every_stage(): void
    {
        $repairs = Repair::query()->with(['status', 'customer'])->get();

        $this->assertThat(Customer::query()->count(), $this->logicalAnd($this->greaterThanOrEqual(10), $this->lessThanOrEqual(14)));
        $this->assertThat($repairs->count(), $this->logicalAnd($this->greaterThanOrEqual(16), $this->lessThanOrEqual(20)));
        $this->assertEqualsCanonicalizing(Stage::values(), $repairs->map(fn (Repair $repair) => $repair->status->stage->value)->unique()->values()->all());
        $this->assertGreaterThanOrEqual(2, $repairs->where('price_answer', PriceAnswer::Waiting)->count());
        $this->assertGreaterThanOrEqual(2, $repairs->countBy('customer_id')->filter(fn (int $jobs) => $jobs > 1)->count());

        foreach ($repairs as $repair) {
            $this->assertMatchesRegularExpression('/^\+90 555 000 00 \d\d$/', $repair->customer->phone);
            $this->assertTrue($repair->created_at->lessThanOrEqualTo(now()));
            $this->assertTrue($repair->updated_at->greaterThanOrEqualTo($repair->created_at));

            if ($repair->status->stage === Stage::HandedOver) {
                $this->assertNotNull($repair->handed_over_at);
                $this->assertNull($repair->passcode);
            }
        }

        foreach (Customer::query()->whereNotNull('email')->pluck('email') as $email) {
            $this->assertStringEndsWith('@example.com', $email);
        }

        // The clock is back where it was.
        $this->assertEquals('2027-06-07 09:00', Carbon::now()->format('Y-m-d H:i'));
    }

    public function test_demo_parts_add_up_to_the_price_the_customer_sees(): void
    {
        $repairs = Repair::query()->with('items')->has('items')->get();

        $this->assertGreaterThanOrEqual(3, $repairs->whereNotNull('public_note')->count());

        foreach ($repairs as $repair) {
            $this->assertSame($repair->estimated_price, $repair->itemsTotal(), "Job {$repair->number}");
        }
    }

    public function test_installing_again_changes_nothing(): void
    {
        $counts = [Customer::query()->count(), Repair::query()->count(), Status::query()->count(), User::query()->count()];

        $this->artisan('app:install', ['--no-admin' => true])->assertSuccessful();

        $this->assertSame($counts, [Customer::query()->count(), Repair::query()->count(), Status::query()->count(), User::query()->count()]);
    }

    public function test_the_first_owner_can_come_from_the_environment_file(): void
    {
        config(['shop.admin.email' => 'boss@example.com', 'shop.admin.password' => 'short']);
        $this->artisan('app:install', ['--no-interaction' => true])->assertSuccessful();
        $this->assertDatabaseMissing('users', ['role' => User::OWNER]);

        config(['shop.admin.password' => 'long enough secret']);
        $this->artisan('app:install', ['--no-interaction' => true])->assertSuccessful();
        $this->assertDatabaseHas('users', ['email' => 'boss@example.com', 'role' => User::OWNER, 'active' => true]);
    }
}
