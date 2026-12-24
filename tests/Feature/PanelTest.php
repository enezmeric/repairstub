<?php

namespace Tests\Feature;

use App\Admin\SettingGroups;
use App\Models\Repair;
use App\Models\Status;
use Tests\TestCase;

class PanelTest extends TestCase
{
    public function test_every_page_opens_in_both_languages_without_missing_texts(): void
    {
        $owner = $this->owner();
        $technician = $this->technician();
        $status = Status::query()->firstOrFail();
        $repair = Repair::query()->whereNotNull('passcode')->firstOrFail();

        $pages = [
            '/admin?technician=none', "/admin?technician={$technician->id}", '/admin/menu', '/admin/search', '/admin/search?q=samsung',
            '/admin/search?q=zzzz', '/admin/repairs', '/admin/repairs?stage=cancelled', '/admin/repairs/create',
            '/admin/repairs/create?q=ayse', "/admin/repairs/create?customer={$repair->customer_id}",
            "/admin/repairs/{$repair->id}", "/admin/repairs/{$repair->id}/edit",
            '/admin/customers', '/admin/customers?q=ayse', "/admin/customers/{$repair->customer_id}", "/admin/customers/{$repair->customer_id}/edit",
            '/admin/devices', "/admin/devices/{$repair->device_id}", "/admin/devices/{$repair->device_id}/edit",
            '/admin', '/admin/account', '/admin/statuses', '/admin/statuses/create', "/admin/statuses/{$status->id}/edit",
            '/admin/users', "/admin/users/{$technician->id}/edit", '/admin/settings',
            ...array_map(fn (string $group) => "/admin/settings/{$group}", array_keys(SettingGroups::all())),
        ];

        foreach (['en', 'tr'] as $locale) {
            $owner->update(['locale' => $locale]);

            foreach ($pages as $page) {
                $html = $this->actingAs($owner)->get($page)->assertOk()->getContent();

                $this->assertStringContainsString("<html lang=\"{$locale}\">", $html);
                // Visible text and the labels read aloud; addresses may well contain "admin.".
                $text = strip_tags($html).' '.implode(' ', $this->spoken($html));
                $this->assertDoesNotMatchRegularExpression('/\b(admin|public|validation)\.[a-z_]+/', $text, "{$page} ({$locale})");
                // The content security policy allows no inline code.
                $this->assertDoesNotMatchRegularExpression('/<script|<style|\sstyle=|\son[a-z]+=/i', $html, "{$page} ({$locale})");
            }
        }
    }

    /** @return list<string> */
    private function spoken(string $html): array
    {
        preg_match_all('/(?:aria-label|placeholder|alt|label)="([^"]*)"/', $html, $found);

        return $found[1];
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
