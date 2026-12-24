<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\DemoLogin;
use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(Request $request): View
    {
        app()->setLocale($request->getPreferredLanguage(Locales::codes()) ?? Locales::default());

        return view('admin.login', ['demo' => DemoLogin::allowed($request) && DemoLogin::exists()]);
    }

    public function store(Request $request): RedirectResponse
    {
        app()->setLocale($request->getPreferredLanguage(Locales::codes()) ?? Locales::default());

        $credentials = $request->validate([
            'email' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string'],
        ]);

        if (strtolower(trim($credentials['email'])) === DemoLogin::NAME && ! DemoLogin::allowed($request)) {
            throw ValidationException::withMessages(['email' => __('admin.demo_blocked')]);
        }

        if (! Auth::attempt([...$credentials, 'active' => true], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
