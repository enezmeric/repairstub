<?php

namespace Tests;

use App\Models\Customer;
use App\Models\Repair;
use App\Models\User;
use App\Repairs\OpenRepair;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    public const PASSWORD = 'correct horse battery';

    /** Set to false for tests that need the app without the demo shop. */
    protected bool $install = true;

    protected bool $demo = true;

    protected function setUp(): void
    {
        parent::setUp();

        // Tests do not depend on a .env file.
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
        Storage::fake('public');
        Storage::fake('private');
        $this->travelTo('2027-06-07 09:00');

        if ($this->install) {
            $this->artisan('app:install', ['--no-admin' => true, '--no-demo' => ! $this->demo, '--no-interaction' => true])->assertSuccessful();
        }
    }

    protected function owner(array $attributes = []): User
    {
        return $this->user(User::OWNER, ['email' => 'owner@example.com', ...$attributes]);
    }

    protected function technician(array $attributes = []): User
    {
        return $this->user(User::TECHNICIAN, ['email' => 'tech@example.com', ...$attributes]);
    }

    private function user(string $role, array $attributes): User
    {
        return User::createAs($role, $attributes['name'] ?? ucfirst($role), $attributes['email'], self::PASSWORD)->fresh();
    }

    /** A new job for a new customer, with the status "received". */
    protected function repair(array $data = []): Repair
    {
        $customer = Customer::query()->create(['name' => 'Test Customer', 'phone' => '+90 555 000 00 99']);
        $device = $customer->devices()->create(['category' => 'phone', 'brand' => 'Acme', 'model' => 'One']);

        return app(OpenRepair::class)($device, ['fault' => 'Does not turn on.', ...$data])->fresh();
    }
}
