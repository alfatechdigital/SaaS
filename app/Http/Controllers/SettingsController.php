<?php

namespace App\Http\Controllers;

use App\Concerns\AuthorizesTeamModule;
use App\Enums\Feature;
use App\Enums\PublicTemplate;
use App\Enums\TeamPermission;
use App\Http\Requests\Settings\UpdateGoogleAnalyticsRequest;
use App\Http\Requests\Settings\UpdatePublicTemplateRequest;
use App\Http\Requests\Settings\UpdateTenantIndustryRequest;
use App\Http\Requests\Settings\UpdateTenantLocaleRequest;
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
            // The tenant's own GA4 property (B.4.1). The raw stored value is
            // shown so a tenant that lost the feature can still see what is on
            // file, while `canUseGoogleAnalytics` decides whether it may edit.
            'googleAnalyticsId' => is_string($storedId = $team->setting('google_analytics_id'))
                ? $storedId
                : '',
            'canUseGoogleAnalytics' => $user !== null
                && $team->can(Feature::GoogleAnalytics)
                && $user->hasTeamPermission($team, TeamPermission::UpdateTeam),
            // Tenant default language (ADR-18). Nothing else reads it from the
            // settings JSON, so the value is passed explicitly.
            'tenantLocale' => (string) $team->setting('locale'),
            'canUpdateLocale' => $user !== null
                && $user->hasTeamPermission($team, TeamPermission::UpdateTeam),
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

    /**
     * Change the tenant's default language.
     *
     * A presentation preference in `teams.settings`, like the public template:
     * it never touches content, and a member's own override still wins.
     */
    public function updateLocale(UpdateTenantLocaleRequest $request): RedirectResponse
    {
        $team = $request->team();

        $team->setSetting('locale', $request->validated('locale'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Language saved.'),
        ]);

        return back();
    }

    /**
     * Change the tenant's industry preset.
     *
     * Only the vocabulary changes; features, permissions, routes and data are
     * untouched (TBU-PDR-04).
     */
    public function updateIndustry(UpdateTenantIndustryRequest $request): RedirectResponse
    {
        $team = $request->team();

        $team->setSetting('industry', $request->validated('industry'));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Business type saved.'),
        ]);

        return back();
    }

    /**
     * Save the tenant's own Google Analytics Measurement ID.
     *
     * Stored in `teams.settings` (no migration): it is a preference, not a
     * domain record, and an empty value simply means "no tag".
     */
    public function updateGoogleAnalytics(UpdateGoogleAnalyticsRequest $request): RedirectResponse
    {
        $team = $request->team();

        $this->authorizeFeature($team, Feature::GoogleAnalytics);

        $measurementId = $request->validated('google_analytics_id');

        $team->setSetting('google_analytics_id', $measurementId);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $measurementId === null
                ? __('Google Analytics dinonaktifkan.')
                : __('Google Analytics diperbarui.'),
        ]);

        return back();
    }
}
