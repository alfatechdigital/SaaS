<?php

namespace App\Http\Controllers;

use App\Concerns\AuthorizesTeamModule;
use App\Enums\Feature;
use App\Enums\PublicTemplate;
use App\Enums\TeamPermission;
use App\Http\Requests\CompanyProfile\UpdateCompanyProfileRequest;
use App\Http\Requests\CompanyProfile\UpdatePublicTemplateRequest;
use App\Http\Resources\CompanyProfileResource;
use App\Models\CompanyProfile;
use App\Support\CurrentTeam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompanyProfileController extends Controller
{
    use AuthorizesTeamModule;

    /**
     * Show the company profile editor.
     */
    public function edit(Request $request): Response
    {
        $team = CurrentTeam::from($request);

        $this->authorizeModule($request->user(), $team, TeamPermission::ManageCompanyProfile);
        $this->authorizeFeature($team, Feature::CompanyProfile);

        $profile = CompanyProfile::query()->first();

        return Inertia::render('admin/company-profile/Edit', [
            'profile' => $profile === null
                ? null
                : CompanyProfileResource::make($profile)->resolve(),
            'template' => $team->publicTemplate()->value,
            'templates' => array_map(
                static fn (PublicTemplate $template): array => [
                    'value' => $template->value,
                    'label' => $template->label(),
                    'description' => $template->description(),
                ],
                PublicTemplate::available(),
            ),
        ]);
    }

    /**
     * Update the company profile.
     */
    public function update(UpdateCompanyProfileRequest $request): RedirectResponse
    {
        $team = $request->team();

        $this->authorizeFeature($team, Feature::CompanyProfile);

        $profile = CompanyProfile::query()
            ->firstOrNew(['team_id' => $team->id]);

        $profile->fill($request->validated());
        $profile->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Profil perusahaan diperbarui.'),
        ]);

        return back();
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
