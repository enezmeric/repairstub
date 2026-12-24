<?php

namespace Tests\Feature;

use App\Models\Repair;
use App\Repairs\TrackingCode;
use Tests\TestCase;

class ReceiptTest extends TestCase
{
    protected bool $demo = false;

    private function job(array $data = []): Repair
    {
        $repair = $this->repair([
            'locale' => 'tr', 'accessories' => 'Kılıf', 'estimated_price' => 125000, 'promised_on' => '2027-06-10',
            'passcode' => 'SECRET-PASSCODE', 'internal_note' => 'SECRET-INTERNAL', ...$data,
        ]);
        $repair->device->update(['serial' => 'SN-42']);
        setting()->put(['name' => 'My Shop', 'receipt_terms' => ['en' => 'Our terms.', 'tr' => 'Şartlarımız.']]);

        return $repair;
    }

    public function test_the_receipt_needs_a_signed_in_person(): void
    {
        $this->get('/admin/repairs/'.$this->job()->id.'/receipt')->assertRedirect('/admin/login');
    }

    public function test_two_copies_in_the_customers_language(): void
    {
        $this->actingAs($this->technician());
        $repair = $this->job();
        $code = TrackingCode::format($repair->code);

        $response = $this->get("/admin/repairs/{$repair->id}/receipt")->assertOk()
            ->assertSee('receipt-a4.css')
            ->assertSee('Müşteri nüshası')->assertSee('Dükkân nüshası')->assertSee('Müşteri imzası')
            ->assertSee('My Shop')->assertSee((string) $repair->number)->assertSee('Acme One')->assertSee('SN-42')
            ->assertSee('Does not turn on.')->assertSee('Kılıf')->assertSee('1.250,00 ₺')->assertSee('10 Haz 2027')
            ->assertSee($code)->assertSee('Şartlarımız.')
            ->assertSee('Kilit kodu alındı')
            ->assertSee("/tr/takip/{$code}")
            ->assertSee('data:image/svg+xml;base64,', false)
            // The buttons stay in the panel's language.
            ->assertSee('Back to the job')
            ->assertDontSee('SECRET');

        $this->assertDoesNotMatchRegularExpression('/<script|<style|\sstyle=/i', $response->getContent());
        preg_match('/data:image\/svg\+xml;base64,([^"]+)/', $response->getContent(), $image);
        $this->assertStringNotContainsString('style=', base64_decode($image[1]));

        $this->get("/admin/repairs/{$repair->id}/receipt?lang=en&paper=80")->assertOk()
            ->assertSee('receipt-80.css')->assertSee('Customer copy')->assertSee('Our terms.')->assertSee("/en/track/{$code}")->assertSee('₺1,250.00');
    }

    public function test_the_paper_comes_from_the_settings(): void
    {
        $this->actingAs($this->technician());
        $repair = $this->job(['passcode' => null]);
        setting()->put(['receipt_paper' => '80']);

        $this->get("/admin/repairs/{$repair->id}/receipt")->assertSee('receipt-80.css')->assertDontSee('Kilit kodu alındı');
        $this->get("/admin/repairs/{$repair->id}/receipt?paper=a4")->assertSee('receipt-a4.css');
        $this->get("/admin/repairs/{$repair->id}/receipt?paper=../x&lang=de")->assertSee('receipt-80.css')->assertSee('Müşteri nüshası');
    }

    public function test_a_very_long_fault_is_shortened(): void
    {
        $this->actingAs($this->technician());
        $repair = $this->job(['fault' => str_repeat('very long ', 190).'THE-END']);

        $this->get("/admin/repairs/{$repair->id}/receipt")->assertDontSee('THE-END')->assertSee('kısaltıldı');

        $repair->update(['accessories' => str_repeat('cable, ', 60).'LAST-ITEM']);
        $this->get("/admin/repairs/{$repair->id}/receipt")->assertDontSee('LAST-ITEM');
    }

    public function test_the_job_page_puts_the_receipt_forward(): void
    {
        $this->actingAs($this->technician());
        $repair = $this->job();
        $url = "/admin/repairs/{$repair->id}";

        $this->get($url)->assertSee("{$url}/receipt", false)->assertDontSee('next-step');
        $this->withSession(['new_job' => true])->get($url)->assertSee('next-step');
    }
}
