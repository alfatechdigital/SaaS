import { computed, type ComputedRef } from 'vue';
import { usePage } from '@inertiajs/vue3';
import en from '@lang/en.json';
import id from '@lang/id.json';

/**
 * UI dictionary lookup (ADR-18, TBU §5.3).
 *
 * The dictionaries are the same files the server reads (`lang/{locale}.json`),
 * imported at build time so a language switch needs no extra request. The
 * locale always comes from the server prop, never from `navigator`, so the SSR
 * render and the browser render pick the same string (ADR-19, nomor lama).
 */
type Dictionary = Record<string, string>;

type Replacements = Record<string, string | number>;

const dictionaries: Record<string, Dictionary> = { en, id };

/**
 * Translate one key outside a component (helpers, formatters).
 *
 * Unknown keys are returned as-is: the key *is* the English sentence, so a
 * missing translation degrades to English instead of an empty label.
 * A value with `|` is a singular/plural pair, same shape as Laravel's
 * `trans_choice`.
 */
export function translate(
    key: string,
    locale: string,
    replace: Replacements = {},
): string {
    const template = (dictionaries[locale] ?? dictionaries.en)[key] ?? key;

    const forms = template.split('|');
    const count = typeof replace.count === 'number' ? replace.count : null;

    const chosen =
        forms.length > 1 && count !== null
            ? count === 1
                ? forms[0]
                : (forms[1] ?? forms[0])
            : template;

    return chosen.replace(/:([a-z_]+)/gi, (match, name: string) =>
        Object.prototype.hasOwnProperty.call(replace, name)
            ? String(replace[name])
            : match,
    );
}

export function useTranslations(): {
    locale: ComputedRef<string>;
    t: (key: string, replace?: Replacements) => string;
} {
    const page = usePage();

    const locale = computed<string>(() => page.props.locale ?? 'en');

    const t = (key: string, replace: Replacements = {}): string =>
        translate(key, locale.value, replace);

    return { locale, t };
}
