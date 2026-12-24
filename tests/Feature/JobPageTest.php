<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Device;
use App\Models\Repair;
use App\Models\Status;
use App\Repairs\PriceAnswer;
use App\Repairs\Stage;
use App\Repairs\TrackingCode;
use Tests\TestCase;

class JobPageTest extends TestCase
{
    protected bool $demo = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->technician());
    }

    private function statusOf(Stage $stage): int
    {
        return Status::firstOfStage($stage)->id;
    }

    public function test_the_board_shows_open_jobs_and_changes_their_status(): void
    {
        $repair = $this->repair(['promised_on' => '2027-06-01']);

        $this->get('/admin')->assertOk()->assertSee('Acme One')->assertSee('Overdue')->assertSee('is-late');

        $this->from('/admin')->patch("/admin/repairs/{$repair->id}/status", ['status_id' => $this->statusOf(Stage::Ready)])
            ->assertRedirect('/admin');
        $this->assertSame(Stage::Ready, $repair->fresh()->status->stage);
        // Ready means the promise was kept.
        $this->get('/admin')->assertDontSee('is-late')->assertSee('Ready since today');

        $this->travel(9)->days();
        $this->get('/admin')->assertSee('Waiting for pick-up: 9 days')->assertSee('1 device has been ready for 7 days or more.');

        $this->patch("/admin/repairs/{$repair->id}/status", ['status_id' => $this->statusOf(Stage::HandedOver)]);
        $this->get('/admin')->assertDontSee('Acme One');
        $this->get('/admin/repairs')->assertSee('Acme One');
    }

    public function test_a_switched_off_status_cannot_be_chosen(): void
    {
        $repair = $this->repair();
        $status = Status::firstOfStage(Stage::Part);
        $status->replicate()->save();
        $status->update(['active' => false]);

        $this->patch("/admin/repairs/{$repair->id}/status", ['status_id' => $status->id])->assertSessionHasErrors('status_id');
    }

    public function test_parts_labour_and_the_price_question(): void
    {
        $repair = $this->repair();
        $items = "/admin/repairs/{$repair->id}/items";

        $this->post($items, ['kind' => 'part', 'name' => 'Screen', 'quantity' => 2, 'unit_price' => '100.25'])->assertSessionHasNoErrors();
        $this->post($items, ['kind' => 'labour', 'name' => 'Fitting', 'quantity' => 1, 'unit_price' => '50']);
        $this->assertSame(25050, $repair->fresh()->itemsTotal());

        $item = $repair->items()->first();
        $this->put("{$items}/{$item->id}", ['kind' => 'part', 'name' => 'Screen', 'quantity' => 1, 'unit_price' => '100.25']);
        // The total is offered as the price to ask.
        $this->get("/admin/repairs/{$repair->id}")->assertSee('value="150.25"', false)->assertSee('₺150.25');

        $this->post("/admin/repairs/{$repair->id}/price", ['price' => '150.25'])->assertSessionHasNoErrors();
        $repair = $repair->fresh();
        $this->assertSame([15025, PriceAnswer::Waiting, Stage::Approval], [$repair->estimated_price, $repair->price_answer, $repair->status->stage]);
        $this->get("/admin/repairs/{$repair->id}")->assertSee('Waiting for answer')->assertSee('is-waiting');

        $this->delete("{$items}/{$item->id}");
        $this->assertSame(1, $repair->items()->count());
    }

    public function test_an_item_is_only_reached_through_its_own_job(): void
    {
        $mine = $this->repair();
        $theirs = $this->repair();
        $item = $theirs->items()->create(['kind' => 'part', 'name' => 'X', 'quantity' => 1, 'unit_price' => 1]);

        $this->delete("/admin/repairs/{$mine->id}/items/{$item->id}")->assertNotFound();
        $this->assertNotNull($item->fresh());
    }

    public function test_notes_and_editing(): void
    {
        $repair = $this->repair(['passcode' => '1357', 'estimated_price' => 10000]);

        $this->put("/admin/repairs/{$repair->id}/notes", ['public_note' => 'Ordered', 'internal_note' => 'Call first']);
        $this->assertSame(['Ordered', 'Call first'], [$repair->fresh()->public_note, $repair->fresh()->internal_note]);

        $form = ['fault' => 'New fault', 'locale' => 'en', 'estimated_price' => '100.00', 'passcode' => '', 'price_revision' => '0'];
        $this->put("/admin/repairs/{$repair->id}", $form)->assertSessionHasNoErrors();
        $this->assertSame(['New fault', '1357', 'Ordered', 0], [
            $repair->fresh()->fault, $repair->fresh()->passcode, $repair->fresh()->public_note, $repair->fresh()->price_revision,
        ]);

        $this->put("/admin/repairs/{$repair->id}", [...$form, 'remove_passcode' => '1']);
        $this->assertNull($repair->fresh()->passcode);

        // A closed job takes no new code.
        $this->patch("/admin/repairs/{$repair->id}/status", ['status_id' => $this->statusOf(Stage::Cancelled)]);
        $this->put("/admin/repairs/{$repair->id}", [...$form, 'passcode' => '9999']);
        $this->assertNull($repair->fresh()->passcode);
    }

    public function test_a_note_is_added_to_the_history_by_hand(): void
    {
        $repair = $this->repair();
        $url = "/admin/repairs/{$repair->id}/history";

        $this->post($url, ['history_note' => 'Called, no answer.'])->assertSessionHasNoErrors();
        $this->post($url, ['history_note' => 'The part has arrived.', 'history_public' => '1'])->assertSessionHasNoErrors();
        $this->post($url, ['history_note' => ''])->assertSessionHasErrors('history_note');

        $this->assertSame([false, true], $repair->events()->where('type', 'note')->pluck('public')->all());
        $this->get("/admin/repairs/{$repair->id}")->assertSee('Called, no answer.')->assertSee('Shown to customer');
        $this->get('/en/track/'.TrackingCode::format($repair->code))->assertSee('The part has arrived.')->assertDontSee('Called, no answer.');
    }

    public function test_the_lock_code_is_folded_away(): void
    {
        $repair = $this->repair(['passcode' => '8642']);

        $this->get("/admin/repairs/{$repair->id}")->assertSee('<details class="passcode">', false)->assertSee('8642')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/admin')->assertDontSee('8642');
        $this->get("/admin/repairs/{$repair->id}/edit")->assertDontSee('8642');
    }

    public function test_only_an_owner_deletes_a_job(): void
    {
        $repair = $this->repair();

        $this->delete("/admin/repairs/{$repair->id}")->assertForbidden();
        $this->assertNotNull($repair->fresh());

        $this->actingAs($this->owner())->delete("/admin/repairs/{$repair->id}")->assertRedirect('/admin');
        $this->assertNull(Repair::query()->find($repair->id));
    }

    public function test_customers_and_devices_with_jobs_stay(): void
    {
        $repair = $this->repair();

        $this->delete("/admin/customers/{$repair->customer_id}")->assertForbidden();
        $this->actingAs($this->owner());
        $this->delete("/admin/customers/{$repair->customer_id}")->assertSessionHasErrors('status');
        $this->delete("/admin/devices/{$repair->device_id}")->assertSessionHasErrors('status');
        $this->assertNotNull(Device::query()->find($repair->device_id));

        $idle = Customer::query()->create(['name' => 'No jobs', 'phone' => '1234567']);
        $idle->devices()->create(['category' => 'other', 'brand' => 'A', 'model' => 'B']);
        $this->delete("/admin/customers/{$idle->id}")->assertRedirect('/admin/customers');
        $this->assertNull(Customer::query()->find($idle->id));
        $this->assertSame(1, Device::query()->count());
    }

    public function test_customers_and_devices_can_be_edited(): void
    {
        $repair = $this->repair();

        $this->put("/admin/customers/{$repair->customer_id}", ['name' => 'Şule Çınar', 'phone' => '0555 000 11 22'])->assertSessionHasNoErrors();
        $this->put("/admin/devices/{$repair->device_id}", ['category' => 'computer', 'brand' => 'Zed', 'model' => '9'])->assertSessionHasNoErrors();

        $this->get("/admin/customers/{$repair->customer_id}")->assertSee('Şule Çınar')->assertSee('Zed 9')->assertSee((string) $repair->number);
        $this->get('/admin/search?q=sule zed')->assertSee((string) $repair->number);
    }
}
