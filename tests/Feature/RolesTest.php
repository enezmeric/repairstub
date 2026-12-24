<?php

namespace Tests\Feature;

use App\Models\Status;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RolesTest extends TestCase
{
    public function test_settings_statuses_and_users_are_for_owners_only(): void
    {
        $other = $this->owner();
        $status = Status::query()->firstOrFail();
        $this->actingAs($this->technician());

        foreach ([
            ['get', '/admin/settings'], ['get', '/admin/settings/languages'], ['put', '/admin/settings/shop'],
            ['get', '/admin/statuses'], ['get', '/admin/statuses/create'], ['post', '/admin/statuses'],
            ['get', "/admin/statuses/{$status->id}/edit"], ['put', "/admin/statuses/{$status->id}"],
            ['patch', "/admin/statuses/{$status->id}/toggle"], ['patch', "/admin/statuses/{$status->id}/move"],
            ['delete', "/admin/statuses/{$status->id}"],
            ['get', '/admin/users'], ['post', '/admin/users'], ['get', "/admin/users/{$other->id}/edit"],
            ['put', "/admin/users/{$other->id}"], ['delete', "/admin/users/{$other->id}"],
        ] as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }

        $this->get('/admin')->assertOk()->assertDontSee('/admin/settings');
        $this->get('/admin/account')->assertOk();
        $this->assertNotNull($other->fresh());
        $this->assertNotNull($status->fresh());
    }

    public function test_an_owner_manages_users(): void
    {
        $this->actingAs($this->owner());
        $new = ['name' => 'New', 'email' => 'new@example.com', 'role' => 'technician', 'password' => 'long enough secret'];

        $this->post('/admin/users', $new)->assertSessionHasErrors('current_password');
        $this->post('/admin/users', [...$new, 'role' => 'boss', 'current_password' => self::PASSWORD])->assertSessionHasErrors('role');
        $this->post('/admin/users', [...$new, 'current_password' => self::PASSWORD])->assertSessionHasNoErrors();
        $user = User::query()->firstWhere('email', 'new@example.com');
        $this->assertSame('technician', $user->role);

        $this->put("/admin/users/{$user->id}", ['name' => 'Renamed', 'email' => 'new@example.com', 'role' => 'owner', 'current_password' => self::PASSWORD])
            ->assertRedirect('/admin/users');
        $this->assertSame(['Renamed', 'owner', false], [$user->fresh()->name, $user->fresh()->role, $user->fresh()->active]);

        $this->delete("/admin/users/{$user->id}")->assertSessionHasNoErrors();
        $this->assertNull($user->fresh());
    }

    public function test_you_cannot_remove_or_demote_yourself_on_the_users_page(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $this->get("/admin/users/{$owner->id}/edit")->assertForbidden();
        $this->put("/admin/users/{$owner->id}", ['name' => 'X'])->assertForbidden();
        $this->delete("/admin/users/{$owner->id}")->assertForbidden();
        $this->assertSame('owner', $owner->fresh()->role);
    }

    public function test_the_last_active_owner_cannot_be_deleted_switched_off_or_demoted(): void
    {
        $owner = $this->owner();
        $second = $this->owner(['email' => 'second@example.com']);
        $second->active = false;
        $second->save();

        foreach ([
            fn (User $user) => $user->delete(),
            function (User $user) {
                $user->active = false;
                $user->save();
            },
            function (User $user) {
                $user->role = User::TECHNICIAN;
                $user->save();
            },
        ] as $attempt) {
            try {
                $attempt($owner->fresh());
                $this->fail('The last owner was lost.');
            } catch (ValidationException) {
                $this->assertSame(['owner', true], [$owner->fresh()->role, $owner->fresh()->active]);
            }
        }

        // With another active owner it is fine.
        $second->active = true;
        $second->save();
        $owner->fresh()->delete();
        $this->assertNull($owner->fresh());
    }
}
