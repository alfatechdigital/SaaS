<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Guards the shared dictionary used by both the server and the UI (ADR-18).
 *
 * A missing key is not fatal at runtime — the key *is* the English sentence, so
 * a missing translation degrades to English. This test is what makes sure that
 * degradation never becomes the permanent state: every key that exists must
 * exist in both languages, and every literal `__(...)`/`t(...)` in the codebase
 * must be translated or explicitly listed as legacy.
 *
 * @see \docs\implementation\tenant-backend-generalisasi.md §5.1
 */
class DictionaryTest extends TestCase
{
    private const LEGACY_FIXTURE = 'tests/Fixtures/legacy-translation-keys.json';

    public function test_en_and_id_dictionaries_share_the_same_keys(): void
    {
        $english = $this->dictionary('en');
        $indonesian = $this->dictionary('id');

        $missingInIndonesian = array_diff(array_keys($english), array_keys($indonesian));
        $missingInEnglish = array_diff(array_keys($indonesian), array_keys($english));

        $this->assertSame([], array_values($missingInIndonesian), 'Key ada di en.json tapi belum ada di id.json.');
        $this->assertSame([], array_values($missingInEnglish), 'Key ada di id.json tapi tidak ada di en.json.');
    }

    public function test_no_translation_is_empty(): void
    {
        foreach (['en', 'id'] as $locale) {
            foreach ($this->dictionary($locale) as $key => $value) {
                $this->assertNotSame('', trim($value), "Terjemahan kosong di {$locale}.json untuk key: {$key}");
            }
        }
    }

    public function test_keys_are_not_namespace_style(): void
    {
        foreach ($this->dictionary('en') as $key => $value) {
            // `modules.project` is not our convention: the key is the sentence
            // itself, so it must not look like a nested namespace.
            $this->assertDoesNotMatchRegularExpression(
                '/^[a-z0-9_]+(\.[a-z0-9_]+)+$/',
                $key,
                "Key bergaya namespace tidak dipakai: {$key}",
            );
        }
    }

    public function test_plural_forms_are_balanced(): void
    {
        foreach (['en', 'id'] as $locale) {
            foreach ($this->dictionary($locale) as $key => $value) {
                if (! str_contains($value, '|')) {
                    continue;
                }

                $forms = explode('|', $value);

                $this->assertCount(2, $forms, "Bentuk jamak harus tepat dua (tunggal|jamak): {$locale} → {$key}");

                foreach ($forms as $form) {
                    $this->assertNotSame('', trim($form), "Bentuk jamak kosong: {$locale} → {$key}");
                }
            }
        }
    }

    public function test_every_literal_key_is_translated_or_listed_as_legacy(): void
    {
        $english = $this->dictionary('en');
        $legacy = $this->legacyKeys();

        $untranslated = [];

        foreach ($this->literalKeys() as $key => $locations) {
            if (isset($english[$key]) || in_array($key, $legacy, true)) {
                continue;
            }

            $untranslated[] = "{$key} (".implode(', ', array_slice($locations, 0, 3)).')';
        }

        $this->assertSame(
            [],
            $untranslated,
            'Key literal baru harus ditambahkan ke lang/en.json + lang/id.json (atau, selama migrasi, ke fixture legacy).',
        );
    }

    public function test_the_legacy_allowlist_has_no_stale_entries(): void
    {
        $english = $this->dictionary('en');

        $stale = array_values(array_filter(
            $this->legacyKeys(),
            static fn (string $key): bool => isset($english[$key]),
        ));

        $this->assertSame([], $stale, 'Key yang sudah diterjemahkan harus dihapus dari fixture legacy.');
    }

    /**
     * @return array<string, string>
     */
    private function dictionary(string $locale): array
    {
        $path = base_path("lang/{$locale}.json");

        $this->assertFileExists($path);

        $decoded = json_decode((string) file_get_contents($path), true);

        $this->assertIsArray($decoded, "lang/{$locale}.json harus berupa objek JSON.");

        $dictionary = [];

        foreach ($decoded as $key => $value) {
            $this->assertIsString($key);
            $this->assertIsString($value, "Nilai untuk key {$key} harus berupa teks.");

            $dictionary[$key] = $value;
        }

        return $dictionary;
    }

    /**
     * @return array<int, string>
     */
    private function legacyKeys(): array
    {
        $path = base_path(self::LEGACY_FIXTURE);

        $this->assertFileExists($path);

        $decoded = json_decode((string) file_get_contents($path), true);

        $this->assertIsArray($decoded);

        return array_values(array_map(static fn ($key): string => (string) $key, $decoded));
    }

    /**
     * Every literal key passed to `__(...)` in PHP and `t(...)` in the UI.
     *
     * @return array<string, array<int, string>> key => locations (`path:line`)
     */
    private function literalKeys(): array
    {
        $keys = [];

        $sources = [];

        foreach ([app_path(), resource_path('js')] as $directory) {
            foreach (File::allFiles($directory) as $file) {
                if (in_array($file->getExtension(), ['php', 'ts', 'vue'], true)) {
                    $sources[] = $file;
                }
            }
        }

        // Single-quoted PHP strings here: the regex is written once, literally.
        $phpPatterns = [
            '/\b__\(\s*\'((?:[^\'\\\\]|\\\\.)*)\'/s',
            '/\b__\(\s*"([^"]*)"/s',
        ];
        $jsPatterns = [
            '/\bt\(\s*\'((?:[^\'\\\\]|\\\\.)*)\'/s',
            '/\bt\(\s*"([^"]*)"/s',
        ];

        foreach ($sources as $file) {
            $contents = (string) file_get_contents($file->getPathname());
            $patterns = $file->getExtension() === 'php' ? $phpPatterns : $jsPatterns;

            foreach ($patterns as $pattern) {
                if (preg_match_all($pattern, $contents, $matches, PREG_OFFSET_CAPTURE) === false) {
                    continue;
                }

                foreach ($matches[1] as [$key, $offset]) {
                    $key = str_replace("\\'", "'", $key);
                    $line = substr_count(substr($contents, 0, (int) $offset), "\n") + 1;
                    $relative = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());

                    $keys[$key][] = "{$relative}:{$line}";
                }
            }
        }

        return $keys;
    }
}
