<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The operator's own login screen (tugas 04 Des).
 *
 * Authentication itself stays with Fortify — two-factor and passkey flows must not
 * be duplicated. This screen only marks the session as a platform login, so the
 * shared login response can send an operator to `/platform` instead of a tenant
 * dashboard, and reject an account that is not a platform admin.
 */
class PlatformLoginController extends Controller
{
    /**
     * Show the platform login screen and mark the next login as a platform one.
     */
    public function show(Request $request): Response
    {
        $request->session()->put('platform_login', true);

        return Inertia::render('platform/auth/Login', [
            'status' => $request->session()->get('status'),
        ]);
    }
}
