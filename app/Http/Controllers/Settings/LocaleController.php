<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Locale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Saves the signed-in user's own language override (ADR-18, TBU B4).
 *
 * `null` clears the override, so the user follows the tenant default again —
 * that is the "follow tenant" option in the account menu.
 */
class LocaleController extends Controller
{
    /**
     * Update the user's language preference.
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var array{locale: string|null} $validated */
        $validated = $request->validate([
            'locale' => ['nullable', 'string', Rule::in(Locale::allowed())],
        ]);

        $user = $request->user();

        abort_unless($user instanceof User, 403);

        $user->update(['locale' => $validated['locale'] ?? null]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Language preference saved.'),
        ]);

        return back();
    }
}
