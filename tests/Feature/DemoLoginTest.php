<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class DemoLoginTest extends TestCase
{
    protected bool $install = false;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost:8102', 'shop.admin.email' => null, 'shop.admin.password' => null]);
        $this->app['env'] = 'local';
        // Laravel skips the form token only when the environment is called "testing".
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    /** The password app:install wrote to the terminal. */
    private ?string $secret = null;

    private function install(): string
    {
        $this->assertSame(0, Artisan::call('app:install', ['--no-demo' => true, '--no-interaction' => true]));
        $output = Artisan::output();

        if (preg_match('/Password:\s+(\S+)/', $output, $found)) {
            $this->secret = $found[1];
        }

        return $output;
    }

    private function signIn(array $server = [], string $host = 'http://localhost:8102')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1', ...$server])->post("{$host}/admin/login", ['email' => 'admin', 'password' => $this->secret]);
    }

    public function test_the_trial_password_is_random_and_written_to_the_terminal_only(): void
    {
        $output = $this->install();
        $first = $this->secret;
        $this->assertGreaterThanOrEqual(12, strlen($first));
        $this->assertStringContainsString('admin', $output);
        $this->assertStringContainsString('http://localhost:8102/admin/login', $output);
        $this->assertTrue(password_verify($first, User::query()->value('password')));
        $this->assertFalse(password_verify('admin', User::query()->value('password')));
        $this->get('http://localhost:8102/admin/login')->assertDontSee($first)->assertSee('php artisan app:admin');

        // Installing again changes nothing and shows no password.
        $this->assertStringNotContainsString('Password:', $this->install());

        User::query()->delete();
        $this->install();
        $this->assertNotSame($first, $this->secret);
    }

    public function test_trial_login_works_on_your_own_computer(): void
    {
        $this->install();
        $this->assertSame(User::OWNER, User::query()->firstOrFail()->role);
        $this->get('http://localhost:8102/admin/login')->assertSee('<strong>admin</strong>', false);
        $this->signIn()->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        $this->get('http://localhost:8102/admin')->assertOk()->assertSee('trial login');
    }

    public function test_trial_account_is_not_created_on_a_real_site(): void
    {
        config(['app.url' => 'https://shop.example']);
        $this->install();
        $this->app['env'] = 'production';
        config(['app.url' => 'http://localhost']);
        $this->install();
        $this->assertSame(0, User::query()->count());
    }

    public function test_trial_login_is_refused_anywhere_else(): void
    {
        $this->install();
        $this->signIn(['REMOTE_ADDR' => '192.168.1.20'])->assertSessionHasErrors('email');
        $this->signIn(['HTTP_X_FORWARDED_FOR' => '203.0.113.5'])->assertSessionHasErrors('email');
        $this->signIn(host: 'http://my-tunnel.example')->assertSessionHasErrors('email');
        $this->app['env'] = 'production';
        $this->signIn()->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->get('http://localhost:8102/admin/login')->assertDontSee('<strong>admin</strong>', false);
    }

    public function test_an_open_trial_session_stops_when_the_site_goes_live(): void
    {
        $this->install();
        $this->actingAs(User::query()->firstOrFail());
        $this->get('http://localhost:8102/admin')->assertOk();
        $this->app['env'] = 'production';
        $this->get('http://localhost:8102/admin')->assertForbidden();
    }

    public function test_leaving_the_trial_login_needs_a_new_password(): void
    {
        $this->install();
        $this->signIn();
        $data = ['name' => 'Owner', 'email' => 'owner@example.com', 'locale' => 'en', 'current_password' => $this->secret];

        $this->put('http://localhost:8102/admin/account', $data)->assertSessionHasErrors('password');
        $this->put('http://localhost:8102/admin/account', [...$data, 'password' => 'my own long secret', 'password_confirmation' => 'my own long secret'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('users', ['email' => 'admin']);
        $this->get('http://localhost:8102/admin')->assertOk()->assertDontSee('trial login');
    }

    public function test_admin_command_creates_an_owner_and_removes_the_trial_account(): void
    {
        $this->install();
        // The console only takes scripted answers in the testing environment.
        $this->app['env'] = 'testing';
        $this->artisan('app:admin')
            ->expectsQuestion('Owner email', 'owner@example.com')
            ->expectsQuestion('Password (at least 10 characters)', 'my own long secret')
            ->assertSuccessful();

        $this->assertSame(['owner@example.com'], User::query()->pluck('email')->all());
        $this->assertSame(User::OWNER, User::query()->value('role'));
        $this->assertTrue(password_verify('my own long secret', User::query()->value('password')));
    }
}
