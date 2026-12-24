<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Repair;
use App\Repairs\OpenRepair;
use App\Repairs\Search;
use App\Repairs\TrackingCode;
use Tests\TestCase;

class SearchTest extends TestCase
{
    protected bool $demo = false;

    private Repair $repair;

    protected function setUp(): void
    {
        parent::setUp();

        $customer = Customer::query()->create(['name' => 'IŞIL İnce Öztürk', 'phone' => '0555 123 45 67']);
        $device = $customer->devices()->create(['category' => 'phone', 'brand' => 'Samsung', 'model' => 'Galaxy S22', 'serial' => 'R58-T 90']);
        $this->repair = app(OpenRepair::class)($device, ['fault' => 'x']);
        // Another job that must never be found.
        $this->repair();
    }

    /** @return list<int> */
    private function find(string $term): array
    {
        return app(Search::class)->jobs($term)->pluck('number')->all();
    }

    public function test_turkish_letters_in_any_case(): void
    {
        foreach (['ışıl', 'IŞIL', 'isil', 'İSİL', 'ince', 'İNCE', 'özTÜRK', 'ozturk', 'ışıl samsung', 'öztürk s22'] as $term) {
            $this->assertSame([$this->repair->number], $this->find($term), $term);
        }
    }

    public function test_phone_numbers_however_they_are_written(): void
    {
        foreach (['05551234567', '0555 123 45 67', '555 123 45 67', '+90 555 123 45 67', '0090 555 123 4567', '90(555)123-45-67', '4567'] as $term) {
            $this->assertSame([$this->repair->number], $this->find($term), $term);
        }
    }

    public function test_number_code_and_device(): void
    {
        $code = strtolower(TrackingCode::format($this->repair->code));

        foreach ([(string) $this->repair->number, "#{$this->repair->number}", $code, 'galaxy', 'r58-t 90', 'R58T90'] as $term) {
            $this->assertSame([$this->repair->number], $this->find($term), $term);
        }
    }

    public function test_nothing_is_found_for_nothing(): void
    {
        foreach (['', '   ', '%', '_', 'nokia', 'ışıl nokia', "' or 1=1 --"] as $term) {
            $this->assertSame([], $this->find($term), $term);
        }
    }

    public function test_the_search_page_lists_customers_and_jobs(): void
    {
        $this->actingAs($this->technician())->get('/admin/search?q=ozturk')
            ->assertSee('IŞIL İnce Öztürk')->assertSee('Samsung Galaxy S22')->assertDontSee('Acme One');
    }
}
