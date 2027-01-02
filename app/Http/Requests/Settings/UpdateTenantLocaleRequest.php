<?php

namespace App\Http\Requests\Settings;

use App\Enums\TeamPermission;
use App\Http\Requests\TeamRequest;
use App\Support\Locale;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Sets the tenant's default language (ADR-18, TBU B4).
 *
 * Members may still override it for themselves; this value decides what a
 * visitor or a member without an override sees.
 */
class UpdateTenantLocaleRequest extends TeamRequest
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
            'locale' => ['required', 'string', Rule::in(Locale::allowed())],
        ];
    }
}
