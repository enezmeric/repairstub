<?php

namespace Tests\Feature;

use App\Repairs\CustomerMessage;
use App\Repairs\TrackingCode;
use App\Repairs\TrackingLink;
use App\Support\Phone;
use Tests\TestCase;

class CustomerMessageTest extends TestCase
{
    public function test_numbers_are_joined_with_the_country_code(): void
    {
        $cases = [
            ['0555 123 45 67', '90', '905551234567'],
            ['555 123 45 67', '90', '905551234567'],
            ['+90 555 123 45 67', '90', '905551234567'],
            ['90 555 123 45 67', '90', '905551234567'],
            ['0090 555 123 45 67', '90', '905551234567'],
            ['+90 (0) 555 123 45 67', '90', '905551234567'],
            ['+44 7911 123456', '90', '447911123456'],
            ['07911 123456', '44', '447911123456'],
            ['(212) 555-0100', '1', '12125550100'],
            ['123', '90', null],
            ['', '90', null],
            ['0555 123 45 67', '', null],
            ['+1234567890123456789', '90', null],
        ];

        foreach ($cases as [$typed, $country, $expected]) {
            $this->assertSame($expected, Phone::international($typed, $country), "{$typed} / {$country}");
        }
    }

    public function test_the_message_is_filled_in_the_jobs_language(): void
    {
        $repair = $this->repair(['locale' => 'tr', 'estimated_price' => 125000]);
        $repair->customer->update(['phone' => '0555 123 45 67']);
        $repair->load(['status', 'customer', 'device']);

        $text = app(CustomerMessage::class)->text($repair);

        $this->assertStringContainsString('Merhaba Test Customer, Acme One cihazınızı teslim aldık.', $text);
        $this->assertStringContainsString(TrackingCode::format($repair->code), $text);
        $this->assertStringContainsString(TrackingLink::for($repair), $text);
        $this->assertStringContainsString('/tr/', TrackingLink::for($repair));
        $this->assertDoesNotMatchRegularExpression('/\{[a-z]+\}/', $text);
        $this->assertSame('https://wa.me/905551234567?text='.rawurlencode($text), app(CustomerMessage::class)->whatsappUrl($repair));
    }

    public function test_the_job_page_explains_a_number_that_cannot_be_used(): void
    {
        $this->actingAs($this->owner());
        $repair = $this->repair();

        $this->get("/admin/repairs/{$repair->id}")->assertSee('https://wa.me/905550000099?text=', false);

        $repair->customer->update(['phone' => '12']);
        $this->get("/admin/repairs/{$repair->id}")->assertDontSee('wa.me')->assertSee('this phone number is not complete');
    }
}
