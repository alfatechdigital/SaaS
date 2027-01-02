<?php

namespace App\Http\Requests\Settings;

use App\Enums\TeamPermission;
use App\Http\Requests\TeamRequest;
use App\Support\IndustryPreset;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Chooses the tenant's industry preset (ADR-18, TBU C3).
 *
 * Only configured presets are accepted, so a tenant can never store a
 * vocabulary that would render missing labels.
 */
class UpdateTenantIndustryRequest extends TeamRequest
{
    /**
     * Get the permission required to perform this request.
     */
    protected function permission(): TeamPermission
    {
        return TeamPermission::UpdateTeam;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'industry' => ['required', 'string', Rule::in(IndustryPreset::keys())],
        ];
    }
}
