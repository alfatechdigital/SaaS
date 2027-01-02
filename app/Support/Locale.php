<?php

namespace App\Support;

use App\Models\CustomerInvoice;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

/**
 * Locale resolution for every surface (ADR-18, TBU §5.2).
 *
 * The locale is always decided on the server and handed to the client as a prop,
 * so the SSR render and the browser render agree (ADR-19, nomor lama). Two
 * contexts exist because a guest cookie must never outrank a tenant's own
 * language:
 *
 * - With a tenant: `users.locale` → `teams.settings.locale` → default.
 * - Without a tenant (landing, auth, platform login): `users.locale` →
 *   cookie `locale` → default.
 *
 * `config('tenancy.locales')` is the release switch: when it only contains `id`,
 * `en` is not allowed and every surface falls back to Indonesian.
 *
 * @see \docs\implementation\tenant-backend-generalisasi.md §5.2, §5.15
 */
final class Locale
{
    public const FALLBACK = 'en';

    /**
     * Allowed locales in config order. The first entry is the product default.
     *
     * @return array<int, string>
     */
    public static function allowed(): array
    {
        $configured = config('tenancy.locales', [self::FALLBACK]);
        $list = is_array($configured) ? $configured : explode(',', (string) $configured);

        $locales = [];

        foreach ($list as $locale) {
            $code = strtolower(trim((string) $locale));

            if ($code !== '' && ! in_array($code, $locales, true)) {
                $locales[] = $code;
            }
        }

        return $locales !== [] ? $locales : [self::FALLBACK];
    }

    /**
     * Whether the given value is one of the allowed locales.
     */
    public static function isAllowed(mixed $locale): bool
    {
        return is_string($locale) && in_array(strtolower(trim($locale)), self::allowed(), true);
    }

    /**
     * The product default: `tenancy.defaults.locale` when allowed, otherwise the
     * first allowed locale.
     */
    public static function default(): string
    {
        $configured = config('tenancy.defaults.locale');

        return self::isAllowed($configured)
            ? strtolower(trim((string) $configured))
            : self::allowed()[0];
    }

    /**
     * Human label for a language switcher, written in the language itself.
     */
    public static function label(string $locale): string
    {
        $labels = config('tenancy.locale_labels', []);
        $label = is_array($labels) ? ($labels[$locale] ?? null) : null;

        return is_string($label) ? $label : strtoupper($locale);
    }

    /**
     * Allowed locales as switcher options.
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            static fn (string $locale): array => ['value' => $locale, 'label' => self::label($locale)],
            self::allowed(),
        );
    }

    /**
     * The locale this request should render in.
     */
    public static function resolve(Request $request): string
    {
        $team = self::team($request);
        $user = $request->user();

        $candidates = [$user instanceof User ? $user->locale : null];

        if ($team instanceof Team) {
            $candidates[] = $team->setting('locale');
        } else {
            $candidates[] = $request->cookie('locale');
        }

        $candidates[] = self::default();

        foreach ($candidates as $candidate) {
            if (self::isAllowed($candidate)) {
                return strtolower(trim((string) $candidate));
            }
        }

        return self::allowed()[0];
    }

    /**
     * The locale a tenant's own surfaces render in, ignoring the visitor.
     *
     * Used where there is no request to resolve from: the WhatsApp bot replies
     * and mail addressed to a non-user (TBU 5.7, 5.12).
     */
    public static function forTenant(?Team $team): string
    {
        $configured = $team?->setting('locale');

        return self::isAllowed($configured)
            ? strtolower(trim((string) $configured))
            : self::default();
    }

    /**
     * Run a callback with the application rendering in a given locale.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function using(?string $locale, callable $callback): mixed
    {
        $previous = app()->getLocale();

        app()->setLocale(self::isAllowed($locale) ? strtolower(trim((string) $locale)) : self::default());

        try {
            return $callback();
        } finally {
            app()->setLocale($previous);
        }
    }

    /**
     * The tenant this request belongs to, if any.
     *
     * The tenant is not activated yet when the locale middleware runs, so this
     * resolves from the route the same way the controllers do. Public routes
     * carry their tenant in a different parameter name than the tenant shell.
     */
    private static function team(Request $request): ?Team
    {
        $active = app(TenantContext::class)->team();

        if ($active instanceof Team) {
            return $active;
        }

        $route = $request->route();

        if (! $route instanceof Route) {
            return null;
        }

        foreach (['current_team', 'team'] as $parameter) {
            $value = $route->parameter($parameter);

            if ($value instanceof Team) {
                return $value;
            }

            if (is_string($value) && $value !== '') {
                return Team::query()->where('slug', $value)->first();
            }
        }

        $teamId = $route->parameter('teamId');

        if (is_numeric($teamId)) {
            return Team::query()->find((int) $teamId);
        }

        $token = $route->parameter('invoiceToken');

        if (is_string($token) && $token !== '') {
            // The public invoice route has no tenant in the URL; the opaque token
            // is the only selector, exactly like the controller resolves it.
            $invoiceTeamId = CustomerInvoice::query()
                ->withoutTeamScope()
                ->where('public_token', $token)
                ->value('team_id');

            return is_numeric($invoiceTeamId) ? Team::query()->find((int) $invoiceTeamId) : null;
        }

        return null;
    }
}
