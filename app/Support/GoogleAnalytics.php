<?php

namespace App\Support;

use App\Models\Team;

/**
 * Decides which GA4 measurement ID the document being rendered reports to.
 *
 * A tenant reports to its own property (Measurement ID stored in
 * `teams.settings.google_analytics_id`) and only while its plan includes
 * `google_analytics`. Anything outside a tenant — platform landing page, login,
 * operator console — falls back to the platform property configured through
 * `GOOGLE_ANALYTICS_ID`.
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
        $team = app(TenantContext::class)->team();

        if ($team instanceof Team) {
            return $team->googleAnalyticsId();
        }

        $platformId = config('services.google.analytics_id');

        return self::isValidMeasurementId($platformId) ? $platformId : null;
    }
}
