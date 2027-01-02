<?php

namespace App\Http\Controllers\Platform;

use App\Actions\Platform\RecordPlatformAudit;
use App\Enums\PlatformAuditAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\UpdateLandingRequest;
use App\Support\PlatformLanding;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Editing the public landing page from the SaaS dashboard (tugas 04 Des).
 *
 * The operator edits guided sections — hero, about, features, FAQ, contact, SEO —
 * while prices stay owned by the plan catalogue. Every save is written to the
 * platform audit trail, because this content is what every visitor sees.
 */
class LandingController extends Controller
{
    /**
     * Show the editor with the effective page (stored sections over defaults).
     */
    public function edit(PlatformLanding $landing): Response
    {
        return Inertia::render('platform/landing/Edit', [
            'landing' => $landing->all(),
            'locales' => PlatformLanding::LOCALES,
            'icons' => PlatformLanding::ICONS,
            'previewUrl' => route('home'),
        ]);
    }

    /**
     * Persist the page.
     */
    public function update(
        UpdateLandingRequest $request,
        PlatformLanding $landing,
        RecordPlatformAudit $audit,
    ): RedirectResponse {
        /** @var string $locale */
        $locale = $request->validated('locale');

        $setting = $landing->save($locale, $request->safe()->except('locale'));

        $audit->handle(PlatformAuditAction::LandingUpdated, $setting, [
            'key' => PlatformLanding::KEY,
            'locale' => $locale,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Landing page updated.'),
        ]);

        return to_route('platform.landing.edit');
    }
}
