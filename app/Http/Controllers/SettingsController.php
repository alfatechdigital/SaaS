<?php

namespace App\Http\Controllers;

use App\Concerns\AuthorizesTeamModule;
use App\Enums\Feature;
use App\Enums\PublicTemplate;
use App\Enums\TeamPermission;
use App\Http\Requests\Settings\UpdatePublicTemplateRequest;
use App\Support\CurrentTeam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    use AuthorizesTeamModule;

    /**
     * Display the account, system, and public-page preferences overview.
     *
     * The React template showed a "Cloud Firestore connection" panel here. There
     * is no Firestore any more, so that panel now reports the actual stack the
     * app runs on instead of a status that would be a lie.
     */
    public function __invoke(Request $request): Response
    {
        $team = CurrentTeam::from($request);
        $user = $request->user();

        return Inertia::render('admin/settings/Index', [
            'system' => [
                'database' => (string) config('database.default'),
                'cache' => (string) config('cache.default'),
                'queue' => (string) config('queue.default'),
                'session' => (string) config('session.driver'),
                'mail' => (string) config('mail.default'),
                'laravel' => app()->version(),
                'php' => PHP_VERSION,
            ],
            // Tenant-wide presentation preference, kept beside the browser theme
            // but shared from the tenant's own setting (teams.settings).
            'template' => $team->publicTemplate()->value,
            'templates' => array_map(
                static fn (PublicTemplate $template): array => [
                    'value' => $template->value,
                    'label' => $template->label(),
                    'description' => $template->description(),
                ],
                PublicTemplate::available(),
            ),
            'canSelectTemplate' => $user !== null
                && $team->can(Feature::TemplateSelection)
                && $user->hasTeamPermission($team, TeamPermission::UpdateTeam),
            'publicPageUrl' => route('public.company-profile', ['team' => $team->slug]),
        ]);
    }

    /**
     * Change the public page template.
     *
     * The choice is a tenant preference (`teams.settings`), not a domain record:
     * switching templates changes presentation only and never touches content.
     */
    public function updateTemplate(UpdatePublicTemplateRequest $request): RedirectResponse
    {
        $team = $request->team();

        $this->authorizeFeature($team, Feature::TemplateSelection);

        $team->setSetting('public_template', $request->validated('template'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Template halaman publik diperbarui.'),
        ]);

        return back();
    }
}
