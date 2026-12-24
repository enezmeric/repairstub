<?php

namespace Tests\Feature;

use App\Support\Locales;
use App\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    private function shop(array $data = []): array
    {
        return ['name' => 'My Shop', 'phone' => '+90 555 000 00 00', 'address' => 'Somewhere', 'currency' => 'EUR', 'whatsapp_code' => '44', 'track_days' => '30', ...$data];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->owner());
    }

    public function test_shop_details_are_saved(): void
    {
        $this->put('/admin/settings/shop', $this->shop())->assertSessionHasNoErrors();

        $this->assertSame('My Shop', shop_name());
        $this->assertSame('€1,250.50', Money::format(125050));
        app()->setLocale('tr');
        $this->assertSame('1.250,50 €', Money::format(125050));

        $this->put('/admin/settings/shop', $this->shop(['name' => '', 'currency' => 'XXX', 'whatsapp_code' => '+90']))
            ->assertSessionHasErrors(['name', 'currency', 'whatsapp_code']);
    }

    public function test_a_logo_is_uploaded_and_removed(): void
    {
        $this->put('/admin/settings/look', ['logo' => UploadedFile::fake()->image('logo.png'), 'brand_color' => '#123456'])->assertSessionHasNoErrors();
        $logo = setting('logo');
        Storage::disk('public')->assertExists($logo);

        $this->put('/admin/settings/look', ['remove_logo' => '1', 'brand_color' => '#123456'])->assertSessionHasNoErrors();
        $this->assertNull(setting('logo'));
        Storage::disk('public')->assertMissing($logo);

        $this->put('/admin/settings/look', ['logo' => UploadedFile::fake()->create('logo.svg', 1, 'image/svg+xml'), 'brand_color' => '#123456'])
            ->assertSessionHasErrors('logo');
    }

    public function test_the_brand_colour_must_stay_readable(): void
    {
        $this->put('/admin/settings/look', ['brand_color' => '#ffee00'])->assertSessionHasErrors('brand_color');
        $this->put('/admin/settings/look', ['brand_color' => 'red; }'])->assertSessionHasErrors('brand_color');
        $this->put('/admin/settings/look', ['brand_color' => '#5b21b6'])->assertSessionHasNoErrors();

        $this->get('/brand.css')->assertOk()->assertHeader('Content-Type', 'text/css; charset=UTF-8')
            ->assertSee('--brand: #5b21b6', false)->assertSee('--status: #', false);
    }

    public function test_languages_can_be_switched_off_but_not_all(): void
    {
        $this->put('/admin/settings/languages', ['start_language' => 'auto'])->assertSessionHasErrors('language_en');
        $this->put('/admin/settings/languages', ['language_tr' => '1', 'start_language' => 'en'])->assertSessionHasErrors('start_language');
        $this->put('/admin/settings/languages', ['language_tr' => '1', 'start_language' => 'tr'])->assertSessionHasNoErrors();

        $this->assertSame(['tr'], Locales::visible());
    }

    public function test_receipt_and_public_texts_follow_the_language(): void
    {
        $this->put('/admin/settings/receipt', ['receipt_paper' => '80', 'receipt_header' => ['en' => 'Hello', 'tr' => 'Merhaba']])->assertSessionHasNoErrors();
        $this->put('/admin/settings/texts', ['text_track__title' => ['en' => 'Where is my device?']])->assertSessionHasNoErrors();

        $this->assertSame('80', setting('receipt_paper'));
        // The stored number is shown as chosen.
        $this->get('/admin/settings/receipt')->assertSee('value="80" selected', false);
        $this->assertSame('Hello', setting('receipt_header'));
        $this->assertSame('Where is my device?', label('track.title'));
        $this->assertSame(__('public.track.intro'), label('track.intro'));
        app()->setLocale('tr');
        $this->assertSame('Merhaba', setting('receipt_header'));
    }

    public function test_an_unknown_group_is_not_found(): void
    {
        $this->get('/admin/settings/nothing')->assertNotFound();
    }
}
