<?php

namespace Tests\Feature;

use App\Admin\SettingGroups;
use App\Models\Status;
use Tests\TestCase;

class PanelTest extends TestCase
{
    public function test_every_page_opens_in_both_languages_without_missing_texts(): void
    {
        $owner = $this->owner();
        $technician = $this->technician();
        $status = Status::query()->firstOrFail();

        $pages = [
            '/admin', '/admin/account', '/admin/statuses', '/admin/statuses/create', "/admin/statuses/{$status->id}/edit",
            '/admin/users', "/admin/users/{$technician->id}/edit", '/admin/settings',
            ...array_map(fn (string $group) => "/admin/settings/{$group}", array_keys(SettingGroups::all())),
        ];

        foreach (['en', 'tr'] as $locale) {
            $owner->update(['locale' => $locale]);

            foreach ($pages as $page) {
                $html = $this->actingAs($owner)->get($page)->assertOk()->getContent();

                $this->assertStringContainsString("<html lang=\"{$locale}\">", $html);
                $this->assertDoesNotMatchRegularExpression('/\b(admin|public|validation)\.[a-z_]+/', strip_tags($html), "{$page} ({$locale})");
                // The content security policy allows no inline code.
                $this->assertDoesNotMatchRegularExpression('/<script|<style|\sstyle=|\son[a-z]+=/i', $html, "{$page} ({$locale})");
            }
        }
    }

    public function test_the_login_page_follows_the_browser_language(): void
    {
        $this->get('/admin/login', ['Accept-Language' => 'tr'])->assertSee('Giriş yap');
        $this->get('/admin/login', ['Accept-Language' => 'en'])->assertSee('Sign in');
    }

    public function test_typed_markup_is_escaped(): void
    {
        $this->actingAs($this->owner(['name' => '<script>alert(1)</script>']))->get('/admin/users')
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
