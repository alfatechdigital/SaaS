<?php

namespace App\Console\Commands;

use App\Models\CustomerInvoice;
use App\Models\Team;
use App\Support\Payment\CustomerInvoiceReminder;
use App\Support\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Daily clock for Payment Lite invoice reminders (B-5 Lite, tugas 14 Des).
 *
 * The query is cross-tenant on purpose and runs without a request tenant; each
 * invoice is then handled inside its own tenant's context, like
 * {@see CheckSubscriptionPeriod}. One broken invoice is logged and skipped so
 * the rest of the tenants still receive their reminders, and the command exits
 * non-zero so the scheduler sees that a retry is needed.
 */
class SendCustomerInvoiceReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'customer-invoices:remind';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim pengingat untuk invoice pelanggan tenant yang mendekati atau melewati jatuh tempo';

    /**
     * Execute the console command.
     */
    public function handle(CustomerInvoiceReminder $reminder): int
    {
        $now = CarbonImmutable::now();

        /** @var array<int, int> $schedule */
        $schedule = config('billing.customer_invoices.reminder_days');
        $lookahead = $schedule === [] ? 0 : max(0, -min($schedule));

        $invoices = CustomerInvoice::query()
            // Deliberately cross-tenant: the scheduler runs without a request
            // tenant, and each invoice is handled inside its own tenant context
            // below before any other tenant-scoped query runs.
            ->withoutTeamScope()
            ->where('status', 'open')
            ->where('due_at', '<=', $now->addDays($lookahead)->endOfDay())
            ->get();

        $failed = 0;

        foreach ($invoices as $invoice) {
            $team = Team::query()->find($invoice->team_id);

            if (! $team instanceof Team) {
                Log::warning('Skipping a customer invoice reminder because the tenant no longer exists.', [
                    'invoice_id' => (int) $invoice->getKey(),
                    'team_id' => (int) $invoice->team_id,
                ]);

                continue;
            }

            try {
                app(TenantContext::class)->runFor(
                    $team,
                    fn (): bool => $reminder->remindIfDue($invoice, $now),
                );
            } catch (Throwable $exception) {
                $failed++;

                Log::error('Gagal mengirim pengingat invoice pelanggan; akan dicoba lagi pada jadwal berikutnya.', [
                    'invoice_id' => (int) $invoice->getKey(),
                    'team_id' => (int) $invoice->team_id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        $this->components->info(sprintf('%d invoice pelanggan diperiksa.', $invoices->count()));

        if ($failed > 0) {
            $this->components->error(sprintf('%d invoice gagal diproses.', $failed));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
