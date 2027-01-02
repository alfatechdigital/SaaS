<?php

namespace App\Http\Controllers;

use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Guest language switch (ADR-18, TBU B7).
 *
 * Only a cookie: no account exists yet on the landing page or the auth screens.
 * Once a user signs in, `users.locale` (or the tenant default) decides, and on a
 * tenant page this cookie is ignored entirely (see {@see Locale::resolve()}).
 */
class LocaleController extends Controller
{
    /**
     * Remember the guest's language choice for the next requests.
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var array{locale: string} $validated */
        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in(Locale::allowed())],
        ]);

        return back()->withCookie(
            cookie()->forever('locale', $validated['locale']),
        );
    }
}
