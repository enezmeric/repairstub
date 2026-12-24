<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\DemoLogin;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(): View
    {
        return view('admin.account');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        // Leaving the trial login must not keep the password that was printed in a terminal.
        $trial = $user->email === DemoLogin::NAME;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($user)],
            'locale' => ['required', Rule::in(Locales::codes())],
            'current_password' => ['nullable', Rule::requiredIf($request->filled('password') || $request->input('email') !== $user->email), 'current_password'],
            'password' => [Rule::requiredIf($trial), 'nullable', 'confirmed', Password::defaults()],
        ], [], collect(['name', 'email', 'locale', 'current_password', 'password'])->mapWithKeys(fn ($key) => [$key => __("admin.account_{$key}")])->all());

        $user->fill($request->only(['name', 'email', 'locale']));

        if (! empty($data['password'])) {
            $user->password = $data['password'];
            $user->save();
            $user->endSessions();
            Auth::login($user);
            $request->session()->regenerate();
        } else {
            $user->save();
        }

        return back()->with('status', __('admin.saved', [], $user->locale));
    }
}
