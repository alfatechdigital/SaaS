<?php

namespace App\Http\Requests\Settings;

use App\Enums\TeamPermission;
use App\Http\Requests\TeamRequest;
use App\Support\GoogleAnalytics;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Saving the tenant's own Google Analytics Measurement ID.
 *
 * Leaving the field empty is allowed and means "remove the tag": a tenant that
 * wants to stop reporting should not have to keep a stale ID just to keep the
 * form valid.
 */
class UpdateGoogleAnalyticsRequest extends TeamRequest
{
    /**
     * Get the permission required to perform this request.
     */
    protected function permission(): TeamPermission
    {
        return TeamPermission::UpdateTeam;
    }

    /**
     * Normalise the pasted ID before validation.
     *
     * Measurement IDs are upper-case; copying one by hand often brings a
     * trailing space or lower-case letters, neither of which is a typo worth
     * rejecting.
     */
    protected function prepareForValidation(): void
    {
        $value = $this->input('google_analytics_id');

        if (! is_string($value)) {
            return;
        }

        $value = strtoupper(trim($value));

        $this->merge(['google_analytics_id' => $value === '' ? null : $value]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'google_analytics_id' => [
                'nullable',
                'string',
                'max:32',
                'regex:'.GoogleAnalytics::MEASUREMENT_ID_PATTERN,
            ],
        ];
    }

    /**
     * Get the validation messages that apply to the request.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'google_analytics_id.regex' => __('Measurement ID harus berformat G-XXXXXXXXXX.'),
        ];
    }
}
