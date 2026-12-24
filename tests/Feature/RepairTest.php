<?php

namespace Tests\Feature;

use App\Models\Repair;
use App\Models\Status;
use App\Repairs\AnswerPrice;
use App\Repairs\AskPrice;
use App\Repairs\ChangeStatus;
use App\Repairs\PriceAnswer;
use App\Repairs\SetPrice;
use App\Repairs\Stage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RepairTest extends TestCase
{
    private function move(Repair $repair, Stage $stage): Repair
    {
        return app(ChangeStatus::class)($repair, Status::firstOfStage($stage));
    }

    private function ask(Repair $repair, int $price = 50000): Repair
    {
        return app(AskPrice::class)($repair, $price);
    }

    private function answer(Repair $repair, bool $accept, ?int $revision = null): bool
    {
        return app(AnswerPrice::class)($repair, $accept, $revision ?? $repair->price_revision);
    }

    public function test_a_new_job_gets_a_number_a_code_and_a_first_status(): void
    {
        $first = $this->repair();
        $second = $this->repair(['locale' => 'tr']);

        $this->assertSame($first->number + 1, $second->number);
        $this->assertNotSame($first->code, $second->code);
        $this->assertSame(Stage::Received, $first->status->stage);
        $this->assertSame(['en', 'tr'], [$first->locale, $second->locale]);
        $this->assertSame(['created'], $first->events->pluck('type')->all());
    }

    public function test_a_status_change_is_written_down(): void
    {
        $repair = $this->repair();
        $by = $this->technician();

        app(ChangeStatus::class)($repair, Status::firstOfStage(Stage::Inspecting), $by);
        // The same status again changes nothing.
        $this->move($repair, Stage::Inspecting);

        $events = $repair->events()->where('type', 'status')->get();
        $this->assertCount(1, $events);
        $this->assertSame($by->id, $events[0]->user_id);
        $this->assertTrue($events[0]->public);
        $this->assertSame(['received', 'inspecting'], [$events[0]->data['from']['stage'], $events[0]->data['to']['stage']]);
    }

    public function test_handing_over_forgets_the_lock_code(): void
    {
        $repair = $this->repair(['passcode' => '4321']);

        $stored = DB::table('repairs')->where('id', $repair->id)->value('passcode');
        $this->assertStringNotContainsString('4321', $stored);
        $this->assertSame('4321', $repair->passcode);
        $this->assertArrayNotHasKey('passcode', $repair->toArray());

        $this->move($repair, Stage::HandedOver);
        $this->assertNull($repair->fresh()->passcode);
        $this->assertNotNull($repair->fresh()->handed_over_at);

        // Taken back: not handed over any more, and the code stays forgotten.
        $this->move($repair, Stage::Repairing);
        $this->assertNull($repair->fresh()->handed_over_at);
        $this->assertNull($repair->fresh()->passcode);
    }

    public function test_cancelling_forgets_the_lock_code_too(): void
    {
        $repair = $this->repair(['passcode' => '4321']);

        $this->move($repair, Stage::Cancelled);

        $this->assertNull($repair->fresh()->passcode);
        $this->assertNull($repair->fresh()->handed_over_at);
    }

    public function test_asking_for_a_price_waits_for_the_customer(): void
    {
        $repair = $this->ask($this->repair(), 125050)->fresh();

        $this->assertSame([125050, 1, PriceAnswer::Waiting], [$repair->estimated_price, $repair->price_revision, $repair->price_answer]);
        $this->assertSame(Stage::Approval, $repair->status->stage);
        $this->assertSame(['price' => 125050, 'currency' => 'TRY', 'revision' => 1, 'asked' => true], $repair->events()->where('type', 'price')->first()->data);
    }

    public function test_yes_starts_the_repair_and_no_goes_back_to_the_bench(): void
    {
        $yes = $this->ask($this->repair());
        $this->assertTrue($this->answer($yes, true));
        $this->assertSame([PriceAnswer::Accepted, Stage::Repairing], [$yes->fresh()->price_answer, $yes->fresh()->status->stage]);
        $this->assertNotNull($yes->fresh()->price_answered_at);

        $no = $this->ask($this->repair());
        $this->assertTrue($this->answer($no, false));
        $this->assertSame([PriceAnswer::Declined, Stage::Inspecting], [$no->fresh()->price_answer, $no->fresh()->status->stage]);
        $this->assertSame('declined', $no->events()->where('type', 'price_answer')->first()->data['answer']);
    }

    public function test_only_the_first_answer_counts(): void
    {
        $repair = $this->ask($this->repair());
        $samePage = Repair::query()->findOrFail($repair->id);

        $this->assertTrue($this->answer($repair, true));
        $this->assertFalse($this->answer($samePage, false));
        $this->assertSame(PriceAnswer::Accepted, $repair->fresh()->price_answer);
        $this->assertSame(1, $repair->events()->where('type', 'price_answer')->count());
    }

    public function test_an_answer_to_an_old_price_is_refused(): void
    {
        $repair = $this->ask($this->repair(), 50000);
        $seen = $repair->price_revision;
        $this->ask($repair, 90000);

        $this->assertFalse($this->answer($repair, true, $seen));
        $this->assertSame(PriceAnswer::Waiting, $repair->fresh()->price_answer);
        $this->assertTrue($this->answer($repair, true));
    }

    public function test_editing_the_price_cancels_the_old_answer(): void
    {
        $repair = $this->ask($this->repair(), 50000);
        $this->answer($repair, true);

        app(SetPrice::class)($repair->refresh(), 60000);
        $this->assertSame([PriceAnswer::None, 2, null], [$repair->price_answer, $repair->price_revision, $repair->price_answered_at]);

        // While waiting, the customer has to see the new price first.
        $waiting = $this->ask($this->repair(), 50000);
        app(SetPrice::class)($waiting, 70000);
        $this->assertSame(PriceAnswer::Waiting, $waiting->fresh()->price_answer);
        $this->assertFalse($this->answer($waiting, true, 1));
        $this->assertTrue($this->answer($waiting, true, 2));
    }

    public function test_moving_on_without_an_answer_withdraws_the_question(): void
    {
        $repair = $this->ask($this->repair());
        $this->move($repair, Stage::Repairing);

        $this->assertSame(PriceAnswer::None, $repair->fresh()->price_answer);
        $this->assertFalse($this->answer($repair, false));
        $this->assertSame(Stage::Repairing, $repair->fresh()->status->stage);
    }

    public function test_a_closed_job_takes_no_answer_and_no_price(): void
    {
        foreach ([Stage::HandedOver, Stage::Cancelled] as $stage) {
            $repair = $this->ask($this->repair());
            // Even if the question were left open, the closed status blocks it.
            DB::table('repairs')->where('id', $repair->id)->update(['status_id' => Status::firstOfStage($stage)->id]);
            $this->assertFalse($this->answer($repair, true));

            try {
                $this->ask($repair, 1000);
                $this->fail('A closed job was given a price.');
            } catch (ValidationException) {
                $this->assertSame(50000, $repair->fresh()->estimated_price);
            }
        }
    }

    public function test_items_add_up_and_deleting_a_job_removes_its_photos(): void
    {
        $repair = $this->repair();
        $repair->items()->create(['kind' => 'part', 'name' => 'Screen', 'quantity' => 2, 'unit_price' => 10050]);
        $repair->items()->create(['kind' => 'labour', 'name' => 'Fitting', 'unit_price' => 5000]);
        $this->assertSame(25100, $repair->load('items')->itemsTotal());

        Storage::disk('private')->put('photos/a.jpg', 'x');
        Storage::disk('private')->put('photos/b.jpg', 'x');
        $repair->photos()->create(['path' => 'photos/a.jpg']);
        $repair->photos()->create(['path' => 'photos/b.jpg']);

        $repair->photos()->first()->delete();
        Storage::disk('private')->assertMissing('photos/a.jpg');
        $repair->delete();
        Storage::disk('private')->assertMissing('photos/b.jpg');
        $this->assertNotSame(config('filesystems.disks.public.root'), config('filesystems.disks.private.root'));
    }
}
