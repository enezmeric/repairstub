<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_the_panel_needs_a_sign_in(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/settings')->assertRedirect('/admin/login');
        $this->get('/admin/users')->assertRedirect('/admin/login');
        $this->put('/admin/account')->assertRedirect('/admin/login');
    }

    public function test_sign_in_and_out(): void
    {
        $this->technician();
        $this->post('/admin/login', ['email' => 'tech@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/admin/login', ['email' => 'tech@example.com', 'password' => self::PASSWORD])->assertRedirect('/admin');
        $this->assertAuthenticated();
        $this->get('/admin')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_a_switched_off_user_cannot_sign_in(): void
    {
        $user = $this->technician();
        $user->active = false;
        $user->save();

        $this->post('/admin/login', ['email' => 'tech@example.com', 'password' => self::PASSWORD])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_switching_a_user_off_ends_the_open_session(): void
    {
        $user = $this->technician();
        $this->actingAs($user)->get('/admin')->assertOk();

        $user->active = false;
        $user->save();

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_sign_in_tries_are_limited(): void
    {
        $this->technician();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'tech@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        }

        $this->post('/admin/login', ['email' => 'tech@example.com', 'password' => self::PASSWORD])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_changing_your_password_needs_the_current_one(): void
    {
        $user = $this->technician();
        $data = ['name' => 'T', 'email' => 'tech@example.com', 'locale' => 'tr', 'password' => 'a brand new secret', 'password_confirmation' => 'a brand new secret'];

        $this->actingAs($user)->put('/admin/account', $data)->assertSessionHasErrors('current_password');
        $this->put('/admin/account', [...$data, 'current_password' => self::PASSWORD])->assertSessionHasNoErrors();

        $this->assertTrue(password_verify('a brand new secret', $user->fresh()->password));
        $this->assertSame('tr', $user->fresh()->locale);
        $this->assertSame('technician', $user->fresh()->role);
        $this->assertAuthenticated();
    }
}
