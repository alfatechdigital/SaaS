<?php

namespace App\Console\Commands;

use App\Models\Team;
use App\Support\IndustryPreset;
use App\Support\Locale;
use Illuminate\Console\Command;

/**
 * Freezes the language and vocabulary of every existing tenant (TBU Tahap F4,
 * spec 13).
 *
 * A tenant created before the generalisation has no `teams.settings.locale` and
 * no `teams.settings.industry`, so it would silently start following the product
 * defaults (English, `general`) the moment the release switch opens. The backfill
 * records what it was already using instead: Indonesian and the software-house
 * vocabulary. Tenants created afterwards keep whatever they stored.
 *
 * Idempotent and non-destructive: a value that is already present is never
 * overwritten, so running it twice (or after the switch opened) changes nothing.
 * Users are left alone on purpose — a member without `users.locale` follows the
 * tenant, which is exactly the desired behaviour after the backfill.
 */
class BackfillTenantLocalization extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenancy:backfill-localization {--dry-run : Tampilkan rencana tanpa menulis apa pun}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Isi bahasa (id) dan kosakata (software_house) untuk tenant yang belum punya pilihan';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $locale = self::LEGACY_LOCALE;
        $industry = self::LEGACY_INDUSTRY;
        $updated = 0;
        $skipped = 0;

        /** @var Team $team */
        foreach (Team::query()->orderBy('id')->cursor() as $team) {
            $settings = $team->settings ?? [];
            $changes = [];

            if (! Locale::isAllowed($settings['locale'] ?? null)) {
                $changes['locale'] = $locale;
            }

            if (! IndustryPreset::isValid($settings['industry'] ?? null)) {
                $changes['industry'] = $industry;
            }

            if ($changes === []) {
                $skipped++;

                continue;
            }

            $updated++;

            if ($dryRun) {
                $this->line("Tenant [{$team->slug}] akan diisi: ".implode(', ', array_keys($changes)));

                continue;
            }

            $team->settings = [...$settings, ...$changes];
            $team->save();
        }

        $this->info(sprintf(
            '%d tenant diperbarui, %d dilewati%s.',
            $updated,
            $skipped,
            $dryRun ? ' (dry run, tidak ada yang ditulis)' : '',
        ));

        return self::SUCCESS;
    }

    /**
     * The language every tenant used before the generalisation.
     */
    private const LEGACY_LOCALE = 'id';

    /**
     * The vocabulary that matches the copy every tenant had before the generalisation.
     */
    private const LEGACY_INDUSTRY = 'software_house';
}
