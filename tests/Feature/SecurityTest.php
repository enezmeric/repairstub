<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    public function test_every_answer_carries_the_security_headers(): void
    {
        $this->get('/admin/login')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy', "default-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'")
            ->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/admin/login')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_a_proxy_is_believed_only_when_it_is_named(): void
    {
        $forwarded = ['X-Forwarded-Proto' => 'https'];

        $this->get('/admin/login', $forwarded)->assertHeaderMissing('Strict-Transport-Security');

        config(['trustedproxy.proxies' => '10.0.0.9']);
        $this->get('/admin/login', $forwarded)->assertHeaderMissing('Strict-Transport-Security');

        config(['trustedproxy.proxies' => '127.0.0.1']);
        $this->get('/admin/login', $forwarded)->assertHeader('Strict-Transport-Security');
    }

    public function test_a_switched_off_language_leads_to_one_that_is_on(): void
    {
        foreach (['en', 'tr'] as $locale) {
            Route::middleware(['web', "locale:{$locale}"])->get("/{$locale}/probe", fn () => app()->getLocale())->name("{$locale}.probe");
        }
        Route::getRoutes()->refreshNameLookups();

        $this->get('/tr/probe')->assertOk()->assertSee('tr');

        setting()->put(['language_tr' => false]);
        $this->get('/tr/probe')->assertRedirect('/en/probe');
    }
}
