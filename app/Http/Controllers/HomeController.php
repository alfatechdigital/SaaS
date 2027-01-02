<?php

namespace App\Http\Controllers;

use App\Enums\Feature;
use App\Models\Plan;
use App\Support\PlatformLanding;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public landing page (tugas 04 Des).
 *
 * Entirely public and data-driven: copy comes from {@see PlatformLanding}, prices
 * from the `plans` table (falling back to `config/billing.php` when the seeder has
 * not run yet). Nothing on the page is hardcoded per tenant or per deployment.
 */
class HomeController extends Controller
{
    /**
     * Display the landing page.
     */
    public function __invoke(PlatformLanding $landing): Response
    {
        /** @var array<string, array{name: string, features: array<int, string>, limits: array<string, int>}> $config */
        $config = config('plans.plans');

        $rows = Plan::query()->get()->keyBy('code');

        $plans = [];

        foreach ($config as $code => $plan) {
            $row = $rows->get($code);

            if ($row instanceof Plan && ! $row->is_active) {
                continue;
            }

            $plans[] = [
                'code' => $code,
                'name' => $plan['name'],
                'description' => $row instanceof Plan ? $row->description : null,
                'priceMonthly' => $row instanceof Plan
                    ? $row->price_monthly
                    : config("billing.plans.{$code}.price_monthly"),
                'priceYearly' => $row instanceof Plan
                    ? $row->price_yearly
                    : config("billing.plans.{$code}.price_yearly"),
                'features' => $this->featureLabels($plan['features']),
            ];
        }

        $page = $landing->present(app()->getLocale());

        return Inertia::render('Welcome', [
            'landing' => $page,
            'plans' => $plans,
            'trialDays' => (int) config('billing.trial_days', 30),
            'meta' => [
                'title' => $page['seo']['title'] ?? $page['brand']['name'] ?? '',
                'description' => $page['seo']['description'] ?? '',
            ],
        ]);
    }

    /**
     * Turn stored feature values into display labels, skipping unknown ones.
     *
     * @param  array<int, string>  $values
     * @return array<int, string>
     */
    private function featureLabels(array $values): array
    {
        $labels = [];

        foreach ($values as $value) {
            $feature = Feature::tryFrom($value);

            if ($feature !== null) {
                $labels[] = $feature->label();
            }
        }

        return $labels;
    }
}
