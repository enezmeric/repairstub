<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Device;
use App\Models\Repair;
use App\Models\User;
use App\Repairs\Stage;
use Tests\TestCase;

class NewJobTest extends TestCase
{
    protected bool $demo = false;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->technician();
        $this->actingAs($this->user);
    }

    private function form(array $data = []): array
    {
        return [
            'name' => 'Işıl Güneş', 'phone' => '0555 111 22 33', 'category' => 'phone', 'brand' => 'Acme', 'model' => 'Two',
            'serial' => 'SN-77', 'fault' => 'Cracked screen', 'accessories' => 'Case', 'passcode' => '2468',
            'estimated_price' => '1,250.50', 'promised_on' => '2027-06-10', 'locale' => 'tr', ...$data,
        ];
    }

    public function test_a_new_customer_device_and_job_in_one_go(): void
    {
        $response = $this->post('/admin/repairs', $this->form(['technician_id' => $this->user->id]));

        $repair = Repair::query()->with(['customer', 'device', 'status', 'events'])->sole();
        $response->assertRedirect("/admin/repairs/{$repair->id}");
        $this->assertSame('Işıl Güneş', $repair->customer->name);
        $this->assertSame(['Acme Two', 'SN-77'], [$repair->device->title(), $repair->device->serial]);
        $this->assertSame([125050, '2468', 'tr', $this->user->id], [$repair->estimated_price, $repair->passcode, $repair->locale, $repair->technician_id]);
        $this->assertSame(Stage::Received, $repair->status->stage);
        $this->assertSame($this->user->id, $repair->events->sole()->user_id);
    }

    public function test_an_existing_customer_and_device_are_not_copied(): void
    {
        $this->post('/admin/repairs', $this->form());
        $device = Device::query()->sole();

        $this->post('/admin/repairs', $this->form([
            'customer_id' => $device->customer_id, 'device_id' => $device->id, 'name' => null, 'phone' => null, 'brand' => null, 'model' => null,
        ]))->assertSessionHasNoErrors();

        $this->post('/admin/repairs', $this->form(['customer_id' => $device->customer_id, 'device_id' => 'new', 'brand' => 'Other']))
            ->assertSessionHasNoErrors();

        $this->assertSame([1, 2, 3], [Customer::query()->count(), Device::query()->count(), Repair::query()->count()]);
    }

    public function test_another_customers_device_cannot_be_taken(): void
    {
        $this->post('/admin/repairs', $this->form());
        $other = Customer::query()->create(['name' => 'Else', 'phone' => '0555 999 88 77']);

        $this->post('/admin/repairs', $this->form(['customer_id' => $other->id, 'device_id' => Device::query()->sole()->id]))
            ->assertSessionHasErrors('device_id');
    }

    public function test_the_same_phone_number_is_pointed_out_before_a_second_customer_is_made(): void
    {
        $this->post('/admin/repairs', $this->form());

        $this->from('/admin/repairs/create')->post('/admin/repairs', $this->form(['name' => 'Isil', 'phone' => '+90 (555) 111-22-33']))
            ->assertRedirect('/admin/repairs/create')->assertSessionHasErrors('phone');
        $this->assertSame(1, Customer::query()->count());

        $this->get('/admin/repairs/create')->assertSee('Işıl Güneş')->assertSee('name="confirm_new"', false)->assertSee('Cracked screen');

        $this->post('/admin/repairs', $this->form(['name' => 'Isil', 'phone' => '+90 555 111 22 33', 'confirm_new' => '1']))
            ->assertSessionHasNoErrors();
        $this->assertSame(2, Customer::query()->count());
    }

    public function test_after_a_mistake_everything_typed_is_still_there(): void
    {
        $this->from('/admin/repairs/create')->post('/admin/repairs', $this->form([
            'fault' => '', 'estimated_price' => '12.5.0', 'public_note' => 'Kept note', 'promised_on' => '2027-01-01',
        ]))->assertRedirect('/admin/repairs/create')->assertSessionHasErrors(['fault', 'estimated_price', 'promised_on']);

        $this->get('/admin/repairs/create')
            ->assertSee('value="Işıl Güneş"', false)->assertSee('value="0555 111 22 33"', false)->assertSee('value="SN-77"', false)
            ->assertSee('value="12.5.0"', false)->assertSee('Kept note')->assertDontSee('value="2468"', false);
        $this->assertSame(0, Customer::query()->count());
    }

    public function test_finding_and_choosing_a_customer_keeps_the_rest_of_the_form(): void
    {
        $customer = Customer::query()->create(['name' => 'İlker Şen', 'phone' => '0555 444 33 22']);

        $this->post('/admin/repairs', ['find' => '1', 'customer_search' => 'ilker', 'fault' => 'Half typed'])
            ->assertRedirect('/admin/repairs/create?q=ilker');
        $this->get('/admin/repairs/create?q=ilker')->assertSee('İlker Şen')->assertSee('Half typed');

        $this->post('/admin/repairs', ['pick' => (string) $customer->id, 'fault' => 'Half typed'])
            ->assertRedirect("/admin/repairs/create?customer={$customer->id}");
        $this->get("/admin/repairs/create?customer={$customer->id}")->assertSee('name="customer_id"', false)->assertSee('Half typed');
        $this->assertSame(0, Repair::query()->count());
    }
}
