<?php

namespace Tests\Feature;

use App\Models\Repair;
use App\Models\Status;
use App\Repairs\AskPrice;
use App\Repairs\ChangeStatus;
use App\Repairs\PriceAnswer;
use App\Repairs\Stage;
use App\Repairs\TrackingCode;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    protected bool $demo = false;

    private const PATHS = ['en' => '/en/track', 'tr' => '/tr/takip'];

    private function url(Repair $repair, string $locale = 'en'): string
    {
        return self::PATHS[$locale].'/'.TrackingCode::format($repair->code);
    }

    private function move(Repair $repair, Stage $stage): void
    {
        app(ChangeStatus::class)($repair, Status::firstOfStage($stage));
    }

    private function ask(Repair $repair, int $price): Repair
    {
        return app(AskPrice::class)($repair, $price)->fresh();
    }

    private function answer(Repair $repair, string $answer, ?int $revision = null, string $locale = 'en'): TestResponse
    {
        return $this->post($this->url($repair, $locale).'/answer', [
            'answer' => $answer,
            'price_revision' => (string) ($revision ?? $repair->price_revision),
        ]);
    }

    private function wrong(int $times, string $ip = '203.0.113.5'): void
    {
        for ($i = 0; $i < $times; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])->post('/en/track', ['code' => 'AAAAA-AAAAA'])->assertRedirect('/en/track');
        }
    }

    public function test_the_front_door_picks_a_language(): void
    {
        $this->get('/', ['Accept-Language' => 'tr-TR,tr;q=0.9'])->assertRedirect('/tr/takip');
        $this->get('/', ['Accept-Language' => 'de'])->assertRedirect('/en/track');

        setting()->put(['start_language' => 'tr']);
        $this->get('/', ['Accept-Language' => 'en'])->assertRedirect('/tr/takip');

        setting()->put(['start_language' => 'auto', 'language_tr' => false]);
        $this->get('/', ['Accept-Language' => 'tr'])->assertRedirect('/en/track');
    }

    public function test_a_switched_off_language_keeps_the_visitor_on_the_same_job(): void
    {
        $repair = $this->repair();
        $this->get($this->url($repair))->assertOk()->assertSee($this->url($repair, 'tr'));

        setting()->put(['language_tr' => false]);
        $this->get($this->url($repair, 'tr'))->assertRedirect($this->url($repair));
        $this->get($this->url($repair))->assertDontSee($this->url($repair, 'tr'));
    }

    public function test_a_code_is_accepted_however_it_is_typed(): void
    {
        $repair = $this->repair();
        $typed = ' '.strtolower(substr($repair->code, 0, 5).' - '.substr($repair->code, 5)).' ';

        $this->post('/en/track', ['code' => $typed])->assertRedirect($this->url($repair));
        $this->post('/tr/takip', ['code' => $repair->code])->assertRedirect($this->url($repair, 'tr'));
        $this->get('/en/track/'.strtolower($repair->code))->assertRedirect($this->url($repair));
    }

    public function test_every_wrong_code_gets_the_same_message(): void
    {
        foreach (['AAAAA-AAAAA', 'nonsense', '<script>'] as $code) {
            $this->followingRedirects()->post('/en/track', ['code' => $code])->assertSee(__('public.track.not_found', [], 'en'));
        }

        $this->get('/tr/takip/AAAAA-AAAAA')->assertNotFound()->assertSee(__('public.track.not_found', [], 'tr'));
        $this->followingRedirects()->post('/en/track', ['code' => ''])->assertSee('Write the code first.');
    }

    public function test_a_job_goes_from_hand_in_to_hand_over_in_both_languages(): void
    {
        foreach (['en' => ['Received', 'Do you accept this price?', 'you accepted the price', 'Ready for pick-up', 'Handed back'],
            'tr' => ['Teslim alındı', 'Bu fiyatı onaylıyor musunuz?', 'fiyatı kabul ettiniz', 'Teslime hazır', 'Teslim edildi']] as $locale => [$received, $question, $thanks, $ready, $gone]) {
            $repair = $this->repair(['locale' => $locale, 'promised_on' => '2027-06-10', 'public_note' => 'Note for you']);
            $page = $this->url($repair, $locale);

            $this->get($page)->assertOk()->assertSee($received)->assertSee('Note for you')->assertSee('Acme One')->assertSee((string) $repair->number)->assertDontSee($question);

            $this->move($repair, Stage::Inspecting);
            $repair->items()->create(['kind' => 'part', 'name' => 'Battery', 'quantity' => 1, 'unit_price' => 100000]);
            $repair->items()->create(['kind' => 'labour', 'name' => 'Fitting', 'quantity' => 1, 'unit_price' => 25000]);
            $repair = $this->ask($repair, 125000);
            $this->get($page)->assertSee($question)->assertSee('Battery')->assertSee($locale === 'tr' ? '1.250,00 ₺' : '₺1,250.00');

            // Step one changes nothing.
            $this->get($page.'/answer?answer=accept&price_revision=1')->assertOk()->assertSee('name="answer" value="accept"', false);
            $this->assertSame(PriceAnswer::Waiting, $repair->fresh()->price_answer);

            $this->answer($repair, 'accept', locale: $locale)->assertRedirect($page);
            $this->get($page)->assertSee($thanks)->assertDontSee($question);
            $this->assertSame(Stage::Repairing, $repair->fresh()->status->stage);

            $this->move($repair, Stage::Part);
            $this->get($page)->assertSee(__('public.stages.part', [], $locale));
            $this->move($repair, Stage::Repairing);
            $this->move($repair, Stage::Ready);
            $this->get($page)->assertSee($ready);
            $this->move($repair, Stage::HandedOver);
            $this->get($page)->assertOk()->assertSee($gone);
        }
    }

    public function test_the_customer_can_say_no(): void
    {
        $repair = $this->ask($this->repair(), 50000);

        $this->get($this->url($repair).'/answer?answer=decline&price_revision=1')->assertSee('Decline this price?')->assertSee('₺500.00');
        $this->answer($repair, 'decline')->assertRedirect($this->url($repair));

        $this->assertSame([PriceAnswer::Declined, Stage::Inspecting], [$repair->fresh()->price_answer, $repair->fresh()->status->stage]);
        $this->get($this->url($repair))->assertSee('you declined the price')->assertSee('You declined this price on');
    }

    public function test_an_old_price_or_a_second_answer_does_not_count(): void
    {
        $repair = $this->ask($this->repair(), 50000);
        $repair = $this->ask($repair, 90000);

        $this->get($this->url($repair).'/answer?answer=accept&price_revision=1')->assertRedirect($this->url($repair));
        $this->answer($repair, 'accept', 1)->assertRedirect($this->url($repair));
        $this->assertSame(PriceAnswer::Waiting, $repair->fresh()->price_answer);
        $this->get($this->url($repair))->assertSee('has changed since you opened the page')->assertSee('₺900.00');

        $this->answer($repair, 'accept');
        $this->answer($repair, 'decline')->assertRedirect($this->url($repair));
        $this->assertSame(PriceAnswer::Accepted, $repair->fresh()->price_answer);
        $this->get($this->url($repair))->assertSee('Your first answer counts.');

        $this->answer($repair, 'maybe');
        $this->assertSame(PriceAnswer::Accepted, $repair->fresh()->price_answer);
    }

    public function test_getting_a_page_never_answers(): void
    {
        $repair = $this->ask($this->repair(), 50000);

        $this->get($this->url($repair).'/answer?answer=accept&price_revision=1')->assertOk();
        $this->get($this->url($repair).'?answer=accept&price_revision=1')->assertOk();

        $this->assertSame(PriceAnswer::Waiting, $repair->fresh()->price_answer);
    }

    public function test_parts_are_listed_only_when_they_add_up_to_the_price(): void
    {
        $repair = $this->repair();
        $repair->items()->create(['kind' => 'part', 'name' => 'Battery', 'quantity' => 1, 'unit_price' => 100000]);
        $repair = $this->ask($repair, 90000);

        $this->get($this->url($repair))->assertDontSee('Battery');
        $this->get($this->url($repair).'/answer?answer=accept&price_revision=1')->assertDontSee('Battery');
    }

    public function test_the_page_shows_nothing_about_the_person_or_the_shop_floor(): void
    {
        $technician = $this->technician(['name' => 'Hidden Technician']);
        $repair = $this->repair([
            'passcode' => 'SECRET-PASSCODE', 'internal_note' => 'SECRET-INTERNAL', 'technician_id' => $technician->id,
        ]);
        $repair->customer->update(['name' => 'Secret Person', 'phone' => '+90 555 111 22 33', 'email' => 'secret@example.com', 'note' => 'SECRET-CUSTOMER']);
        $repair->device->update(['serial' => 'SECRET-SERIAL', 'note' => 'SECRET-DEVICE']);
        $repair->photos()->create(['path' => 'photos/1/secret.jpg']);
        $repair->record('note', ['text' => 'SECRET-EVENT'], false, $technician);
        $this->move($repair, Stage::Inspecting);
        $repair = $this->ask($repair, 1000);

        $pages = [$this->url($repair), $this->url($repair, 'tr'), $this->url($repair).'/answer?answer=accept&price_revision=1'];

        foreach ($pages as $page) {
            $response = $this->get($page)->assertOk();

            foreach (['Secret Person', '555 111', '5551112233', 'secret@', 'SECRET', 'secret.jpg', 'Hidden Technician', '/photos/'] as $value) {
                $response->assertDontSee($value);
            }
        }
    }

    public function test_public_pages_are_not_cached_indexed_or_referred(): void
    {
        $repair = $this->ask($this->repair(), 1000);

        foreach ([$this->url($repair), '/en/track', '/en/track/AAAAA-AAAAA', $this->url($repair).'/answer?answer=accept&price_revision=1'] as $page) {
            $response = $this->get($page)
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
                ->assertHeader('Referrer-Policy', 'no-referrer')
                ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertStringContainsString("default-src 'self'", $response->headers->get('Content-Security-Policy'));
            // The policy allows no inline styles or scripts.
            $this->assertDoesNotMatchRegularExpression('/<script|<style|\sstyle=|\son[a-z]+=/i', $response->getContent());
        }
    }

    public function test_wrong_codes_are_limited_for_the_form_and_the_address_together(): void
    {
        config(['shop.track_limit.per_address' => 10]);
        $repair = $this->repair();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5']);

        $this->wrong(5);
        // A right code is not counted, and does not clear the count either.
        for ($i = 0; $i < 20; $i++) {
            $this->get($this->url($repair))->assertOk();
        }
        for ($i = 0; $i < 4; $i++) {
            $this->get('/tr/takip/BBBBB-BBBBB')->assertNotFound();
        }
        $this->get($this->url($repair).'/answer?answer=accept&price_revision=1')->assertRedirect();
        $this->post('/en/track/CCCCC-CCCCC/answer', ['answer' => 'accept', 'price_revision' => '1'])->assertNotFound();

        $this->get($this->url($repair))->assertStatus(429)->assertHeader('Retry-After')->assertHeader('X-Robots-Tag')->assertSee('Too many wrong codes')->assertDontSee('Acme One');
        $this->post('/tr/takip', ['code' => $repair->code])->assertStatus(429)->assertSee('Çok fazla yanlış kod');
        $this->answer($repair, 'accept', 1)->assertStatus(429);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.6'])->get($this->url($repair))->assertOk();

        $this->travel(11)->minutes();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.5'])->get($this->url($repair))->assertOk();
    }

    public function test_a_flood_from_many_addresses_shortens_the_tries_but_locks_nobody_out(): void
    {
        $repair = $this->repair();
        config(['shop.track_limit.everyone' => 20, 'shop.track_limit.per_address_when_busy' => 3]);

        for ($i = 1; $i <= 5; $i++) {
            $this->wrong(4, "198.51.100.{$i}");
        }

        // An address that has typed nothing wrong gets in.
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.1'])->get($this->url($repair))->assertOk();

        $this->wrong(3, '192.0.2.1');
        $this->get($this->url($repair))->assertStatus(429);
    }

    public function test_one_ipv6_network_counts_as_one_address(): void
    {
        config(['shop.track_limit.per_address' => 10]);
        for ($i = 1; $i <= 10; $i++) {
            $this->wrong(1, "2001:db8:1:2::{$i}");
        }

        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1:2:ffff::1'])->post('/en/track', ['code' => 'AAAAA-AAAAA'])->assertStatus(429);
        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8:1:3::1'])->post('/en/track', ['code' => 'AAAAA-AAAAA'])->assertRedirect();
    }

    public function test_a_code_stops_working_after_the_device_has_left(): void
    {
        $handedOver = $this->repair();
        $cancelled = $this->repair();
        $open = $this->repair();
        $this->move($handedOver, Stage::HandedOver);
        $this->move($cancelled, Stage::Cancelled);

        $this->travel(89)->days();
        // Writing a note later does not start the period again.
        $cancelled->update(['internal_note' => 'Later']);
        $this->get($this->url($handedOver))->assertOk();
        $this->get($this->url($cancelled))->assertOk();

        $this->travel(2)->days();
        $this->get($this->url($handedOver))->assertNotFound()->assertDontSee('Acme One');
        $this->get($this->url($cancelled))->assertNotFound();
        $this->post('/en/track', ['code' => $handedOver->code])->assertRedirect('/en/track');
        $this->get($this->url($open))->assertOk();

        setting()->put(['track_days' => '180']);
        $this->get($this->url($handedOver))->assertOk();
    }

    public function test_the_owner_words_the_texts(): void
    {
        setting()->put(['text_track__title' => ['en' => 'Where is it?'], 'phone' => '+90 555 000 11 22']);

        $this->get('/en/track')->assertOk()->assertSee('Where is it?')->assertSee('tel:+905550001122', false);
    }
}
