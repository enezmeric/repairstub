<?php

namespace App\Http\Controllers;

use App\Support\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The front door: picks a language and goes to the tracking page. */
class StartController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $visible = Locales::visible();
        $locale = setting('start_language', 'auto');

        // "auto", or a language that has been switched off since.
        if (! in_array($locale, $visible, true)) {
            $locale = $locale === 'auto' ? $request->getPreferredLanguage($visible) : $visible[0];
        }

        return redirect()->route("{$locale}.track")->withHeaders(['Vary' => 'Accept-Language']);
    }
}
