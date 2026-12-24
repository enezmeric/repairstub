<?php

namespace Tests\Feature;

use App\Models\Repair;
use App\Models\RepairPhoto;
use App\Models\Status;
use App\Models\User;
use App\Repairs\ChangeStatus;
use App\Repairs\PhotoStore;
use App\Repairs\Stage;
use App\Repairs\TrackingCode;
use App\Repairs\TrackingLink;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    protected bool $demo = false;

    private function newJob(array $data = []): array
    {
        return [
            'name' => 'New Person', 'phone' => '0555 111 22 33', 'category' => 'phone', 'brand' => 'Acme', 'model' => 'One',
            'fault' => 'Cracked', 'locale' => 'en', 'passcode' => 'SECRET-CODE', ...$data,
        ];
    }

    public function test_sessions_are_encrypted_unless_switched_off_on_purpose(): void
    {
        $this->assertTrue(config('session.encrypt'));
        $this->assertStringContainsString("\nSESSION_ENCRYPT=true\n", file_get_contents(base_path('.env.example')));
    }

    public function test_the_lock_code_is_never_kept_for_the_next_page(): void
    {
        $this->actingAs($this->owner());
        $this->repair()->customer->update(['phone' => '0555 111 22 33']);

        foreach ([
            ['find' => '1', 'customer_search' => 'new'],
            ['unpick' => '1'],
            ['fault' => ''],
            [], // the phone number is taken
        ] as $extra) {
            $this->from('/admin/repairs/create')->post('/admin/repairs', $this->newJob($extra))->assertRedirect();
            $this->assertSame('Acme', session()->getOldInput('brand'));
            $this->assertNull(session()->getOldInput('passcode'));
            $this->assertStringNotContainsString('SECRET-CODE', serialize(session()->all()));
            $this->get('/admin/repairs/create')->assertDontSee('SECRET-CODE')->assertSee(__('admin.passcode_again'));
        }

        $repair = Repair::query()->firstOrFail();
        $this->put("/admin/repairs/{$repair->id}", ['fault' => '', 'locale' => 'en', 'passcode' => 'SECRET-CODE', 'price_revision' => '0']);
        $this->assertNull(session()->getOldInput('passcode'));
    }

    public function test_the_limit_on_wrong_codes_leaves_room_for_a_shared_address(): void
    {
        $this->assertSame([60, 20], [config('shop.track_limit.per_address'), config('shop.track_limit.per_address_when_busy')]);
    }

    public function test_the_owner_hears_about_an_unnamed_proxy(): void
    {
        $owner = $this->owner();
        $technician = $this->technician();
        $proxied = ['HTTP_X_FORWARDED_FOR' => '203.0.113.5'];
        $notice = 'TRUSTED_PROXIES';

        $this->actingAs($owner)->get('/admin')->assertDontSee($notice);
        $this->actingAs($owner)->get('/admin', ['X-Forwarded-For' => '203.0.113.5'])->assertSee($notice);
        $this->actingAs($technician)->get('/admin', ['X-Forwarded-For' => '203.0.113.5'])->assertDontSee($notice);
        config(['trustedproxy.proxies' => '127.0.0.1']);
        $this->withServerVariables($proxied)->actingAs($owner)->get('/admin')->assertDontSee($notice);
    }

    public function test_on_a_live_site_the_tracking_address_comes_from_the_settings(): void
    {
        $repair = $this->repair();
        config(['app.url' => 'https://shop.example/']);
        $this->app['env'] = 'production';
        $code = TrackingCode::format($repair->code);

        $this->actingAs($this->owner())->get("http://192.168.9.9/admin/repairs/{$repair->id}")
            ->assertSee("https://shop.example/en/track/{$code}")->assertDontSee('192.168.9.9/en/track');
        $this->assertSame("https://shop.example/tr/takip/{$code}", TrackingLink::for($repair, 'tr'));
    }

    public function test_ipv4_addresses_written_as_ipv6_are_counted_one_by_one(): void
    {
        config(['shop.track_limit.per_address' => 3]);
        $try = fn (string $ip) => $this->withServerVariables(['REMOTE_ADDR' => $ip])->post('/en/track', ['code' => 'AAAAA-AAAAA']);

        for ($i = 0; $i < 3; $i++) {
            $try('::ffff:203.0.113.5')->assertRedirect();
        }

        $try('::ffff:203.0.113.9')->assertRedirect();
        $try('203.0.113.5')->assertStatus(429);
    }

    public function test_a_list_where_a_text_is_expected_does_not_break_a_page(): void
    {
        $this->post('/admin/login', ['email' => ['x'], 'password' => 'x'])->assertSessionHasErrors('email');
        $this->get('/admin/login')->assertOk();

        $repair = $this->repair();
        $this->actingAs($this->owner());

        foreach ([
            '/admin/search?q[]=1', '/admin/customers?q[]=1', '/admin/devices?q[]=1', '/admin?technician[]=1',
            '/admin/repairs?stage[]=1', '/admin/repairs/create?q[]=1&customer[]=1&device[]=1',
            "/admin/repairs/{$repair->id}/receipt?paper[]=1&lang[]=1",
        ] as $url) {
            $this->assertSame(200, $this->get($url)->status(), $url);
        }

        $this->post('/admin/repairs', ['find' => '1', 'customer_search' => ['x'], 'fault' => ['x'], 'brand' => ['x']])->assertRedirect();
        $this->get('/admin/repairs/create')->assertOk();
        $this->from('/admin/repairs/create')->post('/admin/repairs', $this->newJob(['fault' => ['x'], 'name' => ['x']]))->assertRedirect();
        $this->get('/admin/repairs/create')->assertOk();
    }

    public function test_the_admin_command_asks_before_it_makes_a_technician_an_owner(): void
    {
        $technician = $this->technician();
        $question = "{$technician->email} is a technician. Make this account an owner?";

        $this->artisan('app:admin')->expectsQuestion('Owner email', $technician->email)
            ->expectsConfirmation($question, 'no')->assertFailed();
        $this->assertSame([User::TECHNICIAN, $technician->password], [$technician->fresh()->role, $technician->fresh()->password]);

        $this->artisan('app:admin')->expectsQuestion('Owner email', $technician->email)
            ->expectsConfirmation($question, 'yes')
            ->expectsQuestion('Password (at least 10 characters)', 'my own long secret')->assertSuccessful();
        $this->assertSame(User::OWNER, $technician->fresh()->role);
    }

    public function test_a_user_is_deleted_inside_a_transaction(): void
    {
        $this->actingAs($this->owner());
        $other = User::createAs(User::OWNER, 'Other', 'other@example.com', self::PASSWORD);
        $outside = DB::transactionLevel();
        $inside = null;
        User::deleting(function () use (&$inside) {
            $inside = DB::transactionLevel();
        });

        $this->delete("/admin/users/{$other->id}")->assertSessionHasNoErrors();

        $this->assertGreaterThan($outside, $inside);
    }

    public function test_photos_of_a_job_that_was_not_saved_do_not_stay_on_disk(): void
    {
        $this->actingAs($this->owner());
        $photos = fn () => [UploadedFile::fake()->image('a.jpg', 40, 30), UploadedFile::fake()->image('b.jpg', 40, 30)];
        $rows = 0;
        RepairPhoto::creating(function () use (&$rows) {
            if (++$rows % 2 === 0) {
                throw new RuntimeException('The disk is full.');
            }
        });

        $this->post('/admin/repairs', $this->newJob(['photos' => $photos()]))->assertServerError();
        $this->assertSame(0, Repair::query()->count());
        $this->assertSame([], Storage::disk('private')->allFiles());

        $repair = $this->repair();
        $this->post("/admin/repairs/{$repair->id}/photos", ['photos' => $photos()])->assertServerError();
        $this->assertSame(0, $repair->photos()->count());
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_a_full_job_takes_no_photo_even_from_a_request_that_counted_earlier(): void
    {
        $repair = $this->repair();

        for ($i = 0; $i < config('shop.photos.max_per_job'); $i++) {
            $repair->photos()->create(['path' => "photos/{$i}.jpg"]);
        }

        try {
            app(PhotoStore::class)->add($repair, 'jpeg');
            $this->fail('A ninth photo was added.');
        } catch (ValidationException) {
            $this->assertSame([], Storage::disk('private')->allFiles());
        }
    }

    public function test_a_logo_is_written_anew_and_keeps_its_kind_and_transparency(): void
    {
        $this->actingAs($this->owner());

        foreach (['png' => IMAGETYPE_PNG, 'webp' => IMAGETYPE_WEBP, 'jpg' => IMAGETYPE_JPEG, 'palette.png' => IMAGETYPE_PNG] as $name => $type) {
            $image = $name === 'palette.png' ? imagecreate(20, 10) : imagecreatetruecolor(20, 10);

            if ($name !== 'palette.png') {
                imagealphablending($image, false);
                imagesavealpha($image, true);
            }

            $clear = imagecolorallocatealpha($image, 0, 0, 0, 127);
            imagefill($image, 0, 0, $clear);
            ob_start();
            match ($type) {
                IMAGETYPE_PNG => imagepng($image),
                IMAGETYPE_WEBP => imagewebp($image, null, IMG_WEBP_LOSSLESS),
                IMAGETYPE_JPEG => imagejpeg($image),
            };
            $bytes = (string) ob_get_clean().'GPS-SECRET-PLACE';

            $this->put('/admin/settings/look', ['logo' => UploadedFile::fake()->createWithContent("logo.{$name}", $bytes), 'brand_color' => '#123456'])
                ->assertSessionHasNoErrors($name);

            $stored = Storage::disk('public')->get(setting('logo'));
            $this->assertStringNotContainsString('GPS-SECRET-PLACE', $stored, $name);
            $this->assertSame([20, 10, $type], array_slice(getimagesizefromstring($stored), 0, 3), $name);

            if ($type !== IMAGETYPE_JPEG) {
                $written = imagecreatefromstring($stored);
                $this->assertSame(127, imagecolorsforindex($written, imagecolorat($written, 5, 5))['alpha'], $name);
            }
        }
    }

    public function test_a_lock_code_that_can_no_longer_be_read_does_not_break_the_job(): void
    {
        $repair = $this->repair(['passcode' => '4321']);
        DB::table('repairs')->where('id', $repair->id)->update(['passcode' => 'written-with-another-key']);
        $this->actingAs($this->owner());
        $url = "/admin/repairs/{$repair->id}";

        $this->get($url)->assertOk()->assertSee(__('admin.passcode_unreadable'));
        $this->get("{$url}/edit")->assertOk();
        $this->get("{$url}/receipt")->assertOk();

        $this->put($url, ['fault' => 'x', 'locale' => 'en', 'passcode' => '9999', 'price_revision' => '0'])->assertSessionHasNoErrors();
        $this->assertSame('9999', $repair->fresh()->passcode);

        DB::table('repairs')->where('id', $repair->id)->update(['passcode' => 'written-with-another-key']);
        $this->put($url, ['fault' => 'x', 'locale' => 'en', 'remove_passcode' => '1', 'price_revision' => '0'])->assertSessionHasNoErrors();
        $this->assertNull($repair->fresh()->passcode);

        // Closing the job clears it as usual.
        DB::table('repairs')->where('id', $repair->id)->update(['passcode' => 'written-with-another-key']);
        app(ChangeStatus::class)($repair->fresh(), Status::firstOfStage(Stage::HandedOver));
        $this->assertNull($repair->fresh()->passcode);
    }

    public function test_expired_cache_rows_and_sessions_are_cleared_daily(): void
    {
        config(['cache.default' => 'database', 'session.driver' => 'database']);
        DB::table('cache')->insert([
            ['key' => 'old', 'value' => 'x', 'expiration' => now()->subMinute()->getTimestamp()],
            ['key' => 'new', 'value' => 'x', 'expiration' => now()->addHour()->getTimestamp()],
        ]);
        DB::table('sessions')->insert([
            ['id' => 'old', 'payload' => 'x', 'last_activity' => now()->subDay()->getTimestamp()],
            ['id' => 'new', 'payload' => 'x', 'last_activity' => now()->getTimestamp()],
        ]);

        $events = collect(app(Schedule::class)->events());
        $this->assertSame(['0 0 * * *'], $events->pluck('expression')->all());
        $events->first()->run($this->app);

        $this->assertSame(['new'], DB::table('cache')->pluck('key')->all());
        $this->assertSame(['new'], DB::table('sessions')->pluck('id')->all());
    }
}
