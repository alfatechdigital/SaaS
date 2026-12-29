<?php

namespace App\Http\Responses\Concerns;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends a login that started at `/platform/login` to the SaaS dashboard
 * (tugas 04 Des).
 *
 * The marker is stored in the session by the platform login screen, not in the
 * form body, so it survives the two-factor challenge: Fortify redirects to that
 * challenge *before* the normal login response runs, and a hidden input would be
 * lost by then.
 *
 * An account that is not a platform admin is logged out and told so. Silently
 * dropping it into a tenant dashboard would look like the operator login worked.
 */
trait HandlesPlatformLogin
{
    protected function platformLoginResponse(Request $request): ?Response
    {
        if ($request->session()->pull('platform_login', false) !== true) {
            return null;
        }

        $user = $request->user();

        if ($user instanceof User && $user->isPlatformOperator()) {
            return $request->wantsJson()
                ? new JsonResponse(['two_factor' => false], 200)
                : to_route('platform.tenants.index');
        }

        Auth::guard((string) config('fortify.guard'))->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('platform.login')->withErrors([
            'email' => $user instanceof User && $user->isPlatformAdmin()
                ? __('Akun operator platform tidak boleh terhubung ke tenant.')
                : __('Akun ini bukan operator platform.'),
        ]);
    }

    protected function forgetPlatformLogin(Request $request): void
    {
        $request->session()->forget('platform_login');
    }
}
