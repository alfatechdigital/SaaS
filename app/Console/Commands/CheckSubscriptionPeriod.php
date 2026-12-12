<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Support\Billing\SubscriptionPeriodChecker;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The daily clock of the subscription lifecycle (B-2, tugas 19 Nov).
 *
 * Runs from `routes/console.php`. Only rows whose period has actually ended are
 * touched, so a quiet day costs one indexed query.
 *
 * Every row is processed through {@see SubscriptionPeriodChecker}, which opens its
 * own tenant context — the command itself must not run any tenant-scoped query
 * (Fase 2, tugas 2.6.4).
 *
 * One broken tenant must not stop the others: a failure is logged and counted,
 * the loop continues, and the command exits non-zero so the scheduler and the log
 * both show that a retry is needed (tugas 02 Des).
 */
class CheckSubscriptionPeriod extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscriptions:check-period';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tutup periode langganan yang berakhir, terbitkan invoice, dan kirim pengingat';

    /**
     * Execute the console command.
     */
    public function handle(SubscriptionPeriodChecker $checker): int
    {
        $now = CarbonImmutable::now();

        $due = Subscription::query()
            ->withoutTeamScope()
            ->current()
            ->with('team')
            ->where('current_period_end', '<=', $now)
            ->get();

        $failed = 0;

        foreach ($due as $subscription) {
            try {
                $checker->check($subscription, $now);
            } catch (Throwable $exception) {
                $failed++;

                Log::error('Gagal menutup periode langganan; akan dicoba lagi pada jadwal berikutnya.', [
                    'subscription_id' => (int) $subscription->getKey(),
                    'team_id' => (int) $subscription->team_id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $this->components->info(sprintf('%d langganan diperiksa.', $due->count()));

        if ($failed > 0) {
            $this->components->error(sprintf('%d langganan gagal diproses.', $failed));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
