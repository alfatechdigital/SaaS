<?php

namespace App\Http\Requests\Platform;

use App\Support\PlatformLanding;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Editing the public landing page from the SaaS dashboard (tugas 04 Des).
 *
 * The sections are guided on purpose: the operator edits copy, not layout. Prices
 * are not part of this payload — they come from the plan catalogue, so the page
 * cannot advertise a number that differs from what is invoiced.
 */
class UpdateLandingRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'locale' => ['required', Rule::in(PlatformLanding::LOCALES)],

            'brand.name' => ['required', 'string', 'max:60'],
            'brand.tagline' => ['required', 'string', 'max:120'],

            'hero.badge' => ['nullable', 'string', 'max:60'],
            'hero.title' => ['required', 'string', 'max:120'],
            'hero.subtitle' => ['required', 'string', 'max:300'],
            'hero.primary_cta' => ['required', 'string', 'max:40'],
            'hero.secondary_cta' => ['nullable', 'string', 'max:40'],

            'about.title' => ['required', 'string', 'max:120'],
            'about.body' => ['required', 'string', 'max:2000'],

            'features' => ['required', 'array', 'min:1', 'max:6'],
            'features.*.icon' => ['required', Rule::in(PlatformLanding::ICONS)],
            'features.*.title' => ['required', 'string', 'max:80'],
            'features.*.description' => ['required', 'string', 'max:300'],

            'faq' => ['array', 'max:8'],
            'faq.*.question' => ['required', 'string', 'max:200'],
            'faq.*.answer' => ['required', 'string', 'max:1000'],

            'contact.email' => ['nullable', 'email', 'max:120'],
            'contact.whatsapp' => ['nullable', 'string', 'max:30'],
            'contact.address' => ['nullable', 'string', 'max:200'],

            'seo.title' => ['required', 'string', 'max:120'],
            'seo.description' => ['required', 'string', 'max:300'],
        ];
    }
}
