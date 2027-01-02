<?php

namespace App\Support;

use App\Models\Team;

/**
 * Resolves the vocabulary preset a tenant chose (`teams.settings.industry`).
 *
 * A preset only decides words: menu labels and section names. It can never
 * change which features a plan includes, who may do what, or any stored record
 * (TBU-PDR-04). Every term is an English sentence used as a dictionary key, so
 * the preset stays language-neutral and the dictionary owns the wording.
 *
 * @see \docs\implementation\tenant-backend-generalisasi.md §5.4
 */
final class IndustryPreset
{
    public const FALLBACK = 'general';

    /**
     * The product default preset.
     */
    public static function default(): string
    {
        $configured = config('tenancy.defaults.industry');

        return self::isValid($configured) ? (string) $configured : self::FALLBACK;
    }

    /**
     * The preset a tenant uses. Unknown or missing values fall back to the default.
     */
    public static function key(?Team $team): string
    {
        $configured = $team?->setting('industry');

        return self::isValid($configured) ? (string) $configured : self::default();
    }

    /**
     * Whether the given value names a configured preset.
     */
    public static function isValid(mixed $preset): bool
    {
        return is_string($preset) && array_key_exists($preset, self::presets());
    }

    /**
     * Terms of the tenant's preset: slot → English sentence (dictionary key).
     *
     * Only configured slots with a non-empty value are returned; an unknown
     * slot in a preset is ignored instead of being passed to the UI.
     *
     * @return array<string, string>
     */
    public static function terms(?Team $team): array
    {
        $terms = self::presets()[self::key($team)]['terms'] ?? [];
        $resolved = [];

        foreach (self::slots() as $slot) {
            $term = $terms[$slot] ?? null;

            if (is_string($term) && $term !== '') {
                $resolved[$slot] = $term;
            }
        }

        return $resolved;
    }

    /**
     * The tenant's word for a slot, already translated.
     *
     * Server-side messages and generated records use this so the wording
     * matches the menu label the tenant sees. The fallback is the English
     * dictionary key used when the preset has no value for the slot.
     */
    public static function label(?Team $team, string $slot, string $fallback = ''): string
    {
        $term = self::terms($team)[$slot] ?? $fallback;

        return $term === '' ? '' : __($term);
    }

    /**
     * Every slot a preset may fill.
     *
     * @return array<int, string>
     */
    public static function slots(): array
    {
        $configured = config('industry_presets.slots', []);

        if (! is_array($configured)) {
            return [];
        }

        $slots = [];

        foreach ($configured as $slot) {
            if (is_string($slot) && $slot !== '') {
                $slots[] = $slot;
            }
        }

        return $slots;
    }

    /**
     * Preset keys, for validation.
     *
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(self::presets());
    }

    /**
     * Options for a preset picker: value + English label (dictionary key).
     *
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::presets() as $key => $preset) {
            $options[] = ['value' => $key, 'label' => $preset['label']];
        }

        return $options;
    }

    /**
     * Normalised preset definitions.
     *
     * @return array<string, array{label: string, terms: array<string, string>}>
     */
    public static function presets(): array
    {
        $configured = config('industry_presets.presets', []);

        if (! is_array($configured)) {
            return [];
        }

        $presets = [];

        foreach ($configured as $key => $preset) {
            if (! is_string($key) || ! is_array($preset)) {
                continue;
            }

            $label = $preset['label'] ?? null;
            $terms = $preset['terms'] ?? [];

            $presets[$key] = [
                'label' => is_string($label) ? $label : ucfirst($key),
                'terms' => is_array($terms)
                    ? array_map(static fn ($term): string => (string) $term, $terms)
                    : [],
            ];
        }

        return $presets;
    }
}
