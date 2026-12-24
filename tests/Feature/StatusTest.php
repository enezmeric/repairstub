<?php

namespace Tests\Feature;

use App\Models\Status;
use App\Repairs\DefaultStatuses;
use App\Repairs\Stage;
use Tests\TestCase;

class StatusTest extends TestCase
{
    // No jobs, so that only the rule under test can refuse.
    protected bool $demo = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->owner());
    }

    private function form(array $data = []): array
    {
        return [
            'name' => ['en' => 'Testing', 'tr' => 'Test ediliyor'],
            'stage' => 'repairing',
            'color' => '#ff0000',
            'customer_text' => ['en' => 'We are testing it.'],
            'message' => ['en' => 'Hello {customer}'],
            'active' => '1',
            ...$data,
        ];
    }

    private function add(array $data = []): Status
    {
        $this->post('/admin/statuses', $this->form($data))->assertRedirect('/admin/statuses');

        return Status::query()->latest('id')->firstOrFail();
    }

    public function test_a_new_shop_has_an_active_status_for_every_stage(): void
    {
        foreach (Stage::cases() as $stage) {
            $status = Status::firstOfStage($stage);
            $this->assertNotEmpty($status->t('name', 'tr'));
            $this->assertNotEmpty($status->t('customer_text', 'en'));
            $this->assertNotEmpty($status->t('message', 'tr'));
        }

        app(DefaultStatuses::class)();
        $this->assertSame(count(Stage::cases()), Status::query()->count());
    }

    public function test_add_edit_order_and_delete(): void
    {
        $status = $this->add();
        $this->assertSame(Stage::Repairing, $status->stage);
        $this->assertSame('Test ediliyor', $status->t('name', 'tr'));

        $this->put("/admin/statuses/{$status->id}", $this->form(['name' => ['en' => 'Final test']]))->assertSessionHasNoErrors();
        $this->assertSame('Final test', $status->fresh()->t('name', 'tr'));

        $last = $status->fresh()->sort;
        $this->patch("/admin/statuses/{$status->id}/move", ['direction' => 'up']);
        $this->assertSame($last - 1, $status->fresh()->sort);
        $this->patch("/admin/statuses/{$status->id}/move", ['direction' => 'down']);
        $this->assertSame($last, $status->fresh()->sort);

        $this->patch("/admin/statuses/{$status->id}/toggle")->assertSessionHasNoErrors();
        $this->assertFalse($status->fresh()->active);

        $this->delete("/admin/statuses/{$status->id}")->assertSessionHasNoErrors();
        $this->assertNull($status->fresh());
    }

    public function test_the_form_is_checked(): void
    {
        $this->post('/admin/statuses', $this->form(['name' => [], 'stage' => 'lost', 'color' => 'blue']))
            ->assertSessionHasErrors(['name.en', 'stage', 'color']);
    }

    public function test_every_stage_keeps_one_active_status(): void
    {
        $only = Status::firstOfStage(Stage::Ready);

        $this->patch("/admin/statuses/{$only->id}/toggle")->assertSessionHasErrors('active');
        $this->put("/admin/statuses/{$only->id}", $this->form(['stage' => 'repairing']))->assertSessionHasErrors('stage');
        $this->delete("/admin/statuses/{$only->id}")->assertSessionHasErrors('status');
        $this->assertSame([Stage::Ready, true], [$only->fresh()->stage, $only->fresh()->active]);

        // A second one frees the first.
        $this->add(['stage' => 'ready']);
        $this->patch("/admin/statuses/{$only->id}/toggle")->assertSessionHasNoErrors();
        $this->delete("/admin/statuses/{$only->id}")->assertSessionHasNoErrors();
    }

    public function test_a_status_in_use_stays(): void
    {
        $used = Status::firstOfStage(Stage::Received);
        $this->repair();
        $this->add(['stage' => 'received']);
        $this->assertTrue($used->repairs()->exists());

        $this->delete("/admin/statuses/{$used->id}")->assertSessionHasErrors('status');
        $this->put("/admin/statuses/{$used->id}", $this->form(['stage' => 'ready']))->assertSessionHasErrors('stage');
        // Switching it off is fine: the jobs keep it, new ones take the other.
        $this->patch("/admin/statuses/{$used->id}/toggle")->assertSessionHasNoErrors();
        $this->assertNotSame($used->id, $this->repair()->status_id);
    }
}
