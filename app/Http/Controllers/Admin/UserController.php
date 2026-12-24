<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\DemoLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** People who can sign in to the panel. Your own record is changed under Account. */
class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', ['users' => User::query()->orderByDesc('active')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users'],
            'role' => ['required', Rule::in(User::ROLES)],
            'password' => ['required', Password::defaults()],
            'current_password' => ['required', 'current_password'],
        ], [], $this->names());

        User::createAs($data['role'], $data['name'], $data['email'], $data['password']);

        return back()->with('status', __('admin.saved'));
    }

    public function edit(Request $request, User $user): View
    {
        abort_if($user->is($request->user()), 403);

        return view('admin.users.edit', ['person' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::in(User::ROLES)],
            'password' => [Rule::requiredIf($user->email === DemoLogin::NAME), 'nullable', Password::defaults()],
            'current_password' => ['required', 'current_password'],
        ], [], $this->names());

        DB::transaction(function () use ($request, $user, $data) {
            $user->fill(['name' => $data['name'], 'email' => $data['email']]);
            $user->role = $data['role'];
            $user->active = $request->boolean('active');

            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }

            $user->save();

            if (! $user->active || ! empty($data['password'])) {
                $user->endSessions();
            }
        });

        return redirect()->route('admin.users.index')->with('status', __('admin.saved'));
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403);
        // Checking for another owner and deleting are one step: two cannot delete each other.
        DB::transaction(fn () => $user->delete());

        return back()->with('status', __('admin.deleted'));
    }

    private function names(): array
    {
        return collect(['name', 'email', 'role', 'password', 'current_password'])
            ->mapWithKeys(fn (string $key) => [$key => __("admin.account_{$key}")])
            ->all();
    }
}
