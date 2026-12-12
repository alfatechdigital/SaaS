<?php

namespace App\Http\Requests\CompanyProfile;

use App\Enums\PublicTemplate;
use App\Enums\TeamPermission;
use App\Http\Requests\TeamRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

/**
 * Choosing the public page template (tugas 05 Des).
 *
 * Only templates that are actually built may be selected, so a tenant can never
 * store a choice that would render a different layout than the one promised.
 */
class UpdatePublicTemplateRequest extends TeamRequest
{
    /**
     * Get the permission required to perform this request.
     */
    protected function permission(): TeamPermission
    {
        return TeamPermission::ManageCompanyProfile;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'template' => [
                'required',
                Rule::in(array_map(
                    static fn (PublicTemplate $template): string => $template->value,
                    PublicTemplate::available(),
                )),
            ],
        ];
    }
}
