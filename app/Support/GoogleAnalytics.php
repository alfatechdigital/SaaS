<?php

namespace App\Support;

use App\Models\Team;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Decides which GA4 measurement ID the document being rendered reports to.
 *
 * A tenant reports to its own property (Measurement ID stored in
 * `teams.settings.google_analytics_id`) and only while its plan includes
 * `google_analytics`, and only on its public page (`/p/{slug}`). Anything
 * outside a tenant — platform landing page, login, operator console — falls
 * back to the platform property configured through `GOOGLE_ANALYTICS_ID`.
 *
 * Tenant pages deliberately never fall back to the platform ID: counting a
 * tenant's visitors into the platform property is the mirror image of the leak
 * this class exists to prevent.
 *
 * @see \docs\IMPLEMENTATION_PLAN.md §B.4.1 (paket Basic: "Tenant mengisi Measurement ID sendiri")
 */
final class GoogleAnalytics
{
    /**
     * Shape of a GA4 measurement ID, e.g. `G-ABC123DEF4`.
     */
    public const MEASUREMENT_ID_PATTERN = '/^G-[A-Z0-9]{6,}$/';

    /**
     * Whether the given value is shaped like a measurement ID.
     *
     * Checked both on the way in (request validation) and on the way out
     * (rendering), so a value stored before the rule existed can never reach a
     * script tag.
     */
    public static function isValidMeasurementId(mixed $value): bool
    {
        return is_string($value) && preg_match(self::MEASUREMENT_ID_PATTERN, $value) === 1;
    }

    /**
     * The measurement ID for the current request, or `null` when none applies.
     */
    public function measurementId(): ?string
    {
        $platformId = config('services.google.analytics_id');
        $validPlatformId = self::isValidMeasurementId($platformId) ? $platformId : null;

        if ($validPlatformId === null) {
            $this->warnAboutInvalidPlatformId($platformId);
        }

        $team = app(TenantContext::class)->team();

        if ($team instanceof Team) {
            return $this->isTenantPublicPage() ? $team->googleAnalyticsId() : null;
        }

        return $validPlatformId;
    }

    /**
     * Whether the request is the tenant's public page (`/p/{slug}`).
     *
     * A tenant's property measures its *visitors*. Its dashboard is internal
     * usage — staff opening menus would otherwise be reported as website
     * traffic — and the token-bearing public pages (invoices) must not put
     * their tokens in a third-party URL. So only the public profile is tagged.
     */
    private function isTenantPublicPage(): bool
    {
        return request()->routeIs('public.company-profile');
    }

    /**
     * Tell ops about a misconfigured `GOOGLE_ANALYTICS_ID` instead of dropping it
     * in silence.
     *
     * Rendering must stay safe — an unusable value is simply not printed — but a
     * typo in the env would otherwise never surface: the platform pages would
     * just stop reporting. Warn at most once a day (cache gate) so a busy site
     * does not write one log line per page view.
     */
    private function warnAboutInvalidPlatformId(mixed $platformId): void
    {
        if ($platformId === null || $platformId === '') {
            return;
        }

        if (! Cache::add('google-analytics:invalid-platform-id', true, now()->addDay())) {
            return;
        }

        Log::warning('GOOGLE_ANALYTICS_ID is not a GA4 Measurement ID (expected G-XXXXXXXXXX); the platform tag is disabled.', [
            'configured' => Str::mask((string) $platformId, '*', 4),
        ]);
    }
}
