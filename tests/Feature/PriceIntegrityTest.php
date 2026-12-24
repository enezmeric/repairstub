<?php

namespace Tests\Feature;

use App\Models\Repair;
use App\Repairs\AnswerPrice;
use App\Repairs\AskPrice;
use App\Repairs\CustomerMessage;
use App\Repairs\PriceAnswer;
use App\Repairs\TrackingCode;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** What the customer saw is what the customer accepted. */
class PriceIntegrityTest extends TestCase
{
    protected bool $demo = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->owner());
    }

    private function ask(Repair $repair, int $price): Repair
    {
        return app(AskPrice::class)($repair, $price)->fresh();
    }

    private function accept(Repair $repair): void
    {
        $this->assertTrue(app(AnswerPrice::class)($repair->fresh(), true, $repair->fresh()->price_revision));
    }

    private function form(Repair $repair, array $data = []): array
    {
        return [
            'fault' => $repair->fault, 'locale' => 'en', 'passcode' => '',
            'estimated_price' => number_format($repair->estimated_price / 100, 2, '.', ''),
            'price_was' => number_format($repair->estimated_price / 100, 2, '.', ''),
            'price_revision' => (string) $repair->price_revision,
            ...$data,
        ];
    }

    private function page(Repair $repair): string
    {
        return '/en/track/'.TrackingCode::format($repair->code);
    }

    public function test_an_answer_arriving_while_the_edit_is_being_saved_does_not_stick_to_the_new_price(): void
    {
        $repair = $this->ask($this->repair(), 10000);

        // The customer answers after the request has read the job and before it saves.
        $done = false;
        Repair::retrieved(function (Repair $found) use (&$done) {
            if (! $done) {
                $done = true;
                DB::table('repairs')->where('id', $found->id)->update(['price_answer' => 'accepted', 'price_answered_at' => now()]);
            }
        });

        $this->put("/admin/repairs/{$repair->id}", $this->form($repair, ['estimated_price' => '999.00']))->assertSessionHasNoErrors();

        $repair->refresh();
        $this->assertSame([99900, PriceAnswer::None], [$repair->estimated_price, $repair->price_answer]);
    }

    public function test_an_edit_form_left_open_cannot_undo_a_newer_price_and_its_answer(): void
    {
        $repair = $this->ask($this->repair(['estimated_price' => 10000]), 10000);
        $open = $this->form($repair, ['accessories' => 'Charger']);
        $this->get("/admin/repairs/{$repair->id}/edit")->assertSee('name="price_revision" value="'.$repair->price_revision.'"', false);

        $this->accept($this->ask($repair, 20000));

        $edit = "/admin/repairs/{$repair->id}/edit";
        // No session assertion here: it would use up the flashed message before the page shows it.
        $this->from($edit)->put("/admin/repairs/{$repair->id}", $open)->assertRedirect($edit);

        $repair->refresh();
        $this->assertSame([20000, PriceAnswer::Accepted, null], [$repair->estimated_price, $repair->price_answer, $repair->accessories]);
        // What was typed is still there; the price nobody touched shows what is stored now.
        $this->get($edit)->assertSee('value="Charger"', false)->assertSee('value="200.00"', false)
            ->assertSee('name="price_revision" value="'.$repair->price_revision.'"', false)->assertSee('₺200.00');

        // Without the number at all nothing is saved either.
        $this->put("/admin/repairs/{$repair->id}", [...$open, 'price_revision' => null])->assertSessionHasErrors('estimated_price');
        $this->assertNull($repair->fresh()->accessories);
    }

    public function test_a_price_typed_into_an_old_form_is_kept_for_a_second_look(): void
    {
        $repair = $this->ask($this->repair(), 10000);
        $open = $this->form($repair, ['estimated_price' => '150.00']);
        $this->ask($repair, 20000);
        $edit = "/admin/repairs/{$repair->id}/edit";

        $this->from($edit)->put("/admin/repairs/{$repair->id}", $open)->assertSessionHasErrors('estimated_price');

        $this->get($edit)->assertSee('value="150.00"', false);
        $this->assertSame(20000, $repair->fresh()->estimated_price);
    }

    public function test_a_price_changed_on_the_edit_form_is_written_into_the_history(): void
    {
        $repair = $this->ask($this->repair(), 10000);
        $this->accept($repair);
        $repair->refresh();

        $this->put("/admin/repairs/{$repair->id}", $this->form($repair, ['estimated_price' => '300.00']))->assertSessionHasNoErrors();
        $event = $repair->events()->reorder()->latest('id')->first();
        $this->assertSame(['price', 30000, false, 'TRY', true], [
            $event->type, $event->data['price'], $event->data['asked'], $event->data['currency'], $event->public,
        ]);
        $this->get("/admin/repairs/{$repair->id}")->assertSee('Price changed: ₺300.00');
        $this->get($this->page($repair))->assertSee('Price changed: ₺300.00');

        $repair->refresh();
        $this->put("/admin/repairs/{$repair->id}", $this->form($repair, ['estimated_price' => '']))->assertSessionHasNoErrors();
        $this->get("/admin/repairs/{$repair->id}")->assertSee('Price removed');
    }

    public function test_a_job_keeps_the_currency_it_was_opened_in(): void
    {
        $old = $this->ask($this->repair(), 150000);
        $old->items()->create(['kind' => 'part', 'name' => 'Screen', 'quantity' => 1, 'unit_price' => 150000]);

        $this->put('/admin/settings/shop', ['name' => 'My Shop', 'currency' => 'USD', 'track_days' => '90'])->assertSessionHasNoErrors();

        $this->get($this->page($old))->assertSee('₺1,500.00')->assertDontSee('$1,500.00');
        $this->get($this->page($old).'/answer?answer=accept&price_revision=1')->assertSee('₺1,500.00')->assertDontSee('$1,500.00');
        $this->accept($old);
        $this->get($this->page($old))->assertSee('₺1,500.00')->assertDontSee('$1,500.00');
        $this->get("/admin/repairs/{$old->id}")->assertSee('₺1,500.00')->assertDontSee('$1,500.00');
        $this->get("/admin/repairs/{$old->id}/receipt?lang=en")->assertSee('₺1,500.00')->assertDontSee('$1,500.00');
        $this->get('/admin')->assertSee('₺1,500.00')->assertDontSee('$1,500.00');
        $old->fresh()->status->update(['message' => ['en' => 'Price {price}']]);
        $this->assertSame('Price ₺1,500.00', app(CustomerMessage::class)->text($old->fresh()));

        $new = $this->ask($this->repair(), 150000);
        $this->assertSame(['TRY', 'USD'], [$old->fresh()->currency, $new->currency]);
        $this->get($this->page($new))->assertSee('$1,500.00');
        $this->assertSame('USD', $new->events()->where('type', 'price')->sole()->data['currency']);
        $this->assertSame('TRY', $old->events()->where('type', 'price_answer')->sole()->data['currency']);
        $this->get('/admin/settings/shop')->assertSee(__('admin.settings_hints.currency'));
    }

    public function test_changing_the_lines_while_waiting_needs_a_new_look_even_with_the_same_total(): void
    {
        $repair = $this->repair();
        $item = $repair->items()->create(['kind' => 'part', 'name' => 'Original screen', 'quantity' => 1, 'unit_price' => 10000]);
        $repair = $this->ask($repair, 10000);
        $url = "/admin/repairs/{$repair->id}/items";
        $line = ['kind' => 'part', 'name' => 'Original screen', 'quantity' => 1, 'unit_price' => '100.00'];

        // Saving a line as it was changes nothing.
        $this->put("{$url}/{$item->id}", $line);
        $this->assertSame(1, $repair->fresh()->price_revision);

        $this->put("{$url}/{$item->id}", [...$line, 'name' => 'Copy screen']);
        $this->assertSame([2, PriceAnswer::Waiting], [$repair->fresh()->price_revision, $repair->fresh()->price_answer]);
        $this->assertFalse(app(AnswerPrice::class)($repair->fresh(), true, 1));

        $this->post($url, [...$line, 'name' => 'Glue', 'unit_price' => '0.00']);
        $this->assertSame(3, $repair->fresh()->price_revision);
        $this->delete("{$url}/{$item->id}");
        $this->assertSame(4, $repair->fresh()->price_revision);

        // An answered price is not touched by the lines.
        $this->accept($repair);
        $this->post($url, $line);
        $this->assertSame([4, PriceAnswer::Accepted], [$repair->fresh()->price_revision, $repair->fresh()->price_answer]);
    }

    public function test_the_price_cannot_be_written_around_the_rules(): void
    {
        $repair = $this->ask($this->repair(), 10000);

        $this->expectException(\LogicException::class);
        $repair->update(['estimated_price' => 1]);
    }
}
