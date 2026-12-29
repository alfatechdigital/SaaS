<?php

namespace App\Http\Responses\Concerns;

use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

trait RedirectsToCurrentTeam
{
    protected function redirectPathForCurrentTeam(Request $request, string $redirect): string
    {
        // Platform operators sign in through the same Fortify form, but they
        // belong on the SaaS backend — never inside a tenant shell.
        if ($request->user()?->isPlatformAdmin() === true) {
            return route('platform.tenants.index');
        }

        $team = $this->currentTeam($request);

        URL::defaults(['current_team' => $team->slug]);

        return "/{$team->slug}{$redirect}";
    }

    protected function currentTeam(Request $request): Team
    {
        $user = $request->user();

        abort_if(! $user, 403);

        $team = $user->currentTeam ?? $user->fallbackTeam();

        abort_if(! $team, 403);

        return $team;
    }
}
