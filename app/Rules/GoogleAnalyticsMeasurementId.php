<?php

namespace App\Rules;

use App\Support\GoogleAnalytics;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A GA4 Measurement ID (`G-XXXXXXXXXX`), with a message that names the ID the
 * tenant actually pasted.
 *
 * The wrong value is rarely random: GA's own screens offer a *Google tag*
 * (`GT-…`) and Google Ads (`AW-…`), and tenants on old accounts still have a
 * Universal Analytics id (`UA-…`). "Format salah" would leave them stuck; each
 * of these gets told what it is and where the right ID lives.
 */
final class GoogleAnalyticsMeasurementId implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (GoogleAnalytics::isValidMeasurementId($value)) {
            return;
        }

        $fail(self::messageFor(is_string($value) ? strtoupper($value) : ''));
    }

    /**
     * The explanation for a value that is not a Measurement ID.
     */
    public static function messageFor(string $value): string
    {
        if (str_starts_with($value, 'GT-')) {
            return __('Itu ID Google Tag (GT-…), bukan Measurement ID. Salin Measurement ID yang diawali G- dari Admin → Data collection and modification → Data streams.');
        }

        if (str_starts_with($value, 'AW-')) {
            return __('Itu ID Google Ads (AW-…), bukan Measurement ID Google Analytics. Salin Measurement ID yang diawali G- dari Data streams.');
        }

        if (str_starts_with($value, 'UA-')) {
            return __('Universal Analytics (UA-…) sudah tidak didukung Google. Buat properti Google Analytics 4 lalu salin Measurement ID yang diawali G-.');
        }

        return __('Measurement ID harus berformat G-XXXXXXXXXX, misalnya G-ABC123DEF4.');
    }
}
