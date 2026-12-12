<?php

namespace App\Console\Commands;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\Team;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Permanently delete tenants whose expired subscription has passed retention.
 *
 * This command deliberately queries subscriptions across all tenants because
 * the retention policy is platform-wide. A team with a newer running
 * subscription is never deleted, even if it has an older expired row.
 */
class PruneExpiredTenants extends Command
{
    protected $signature = 'tenants:prune-expired';

    protected $description = 'Hapus permanen tenant yang sudah melewati masa retensi';

    public function handle(): int
    {
        $cutoff = CarbonImmutable::now()
            ->subDays((int) config('billing.retention_days'));

        $expiredTeamIds = Subscription::query()
            ->withoutTeamScope()
            ->where('status', SubscriptionStatus::Expired->value)
            ->whereNotNull('ended_at')
            ->where('ended_at', '<=', $cutoff)
            ->distinct()
            ->pluck('team_id');

        $runningTeamIds = Subscription::query()
            ->withoutTeamScope()
            ->current()
            ->whereIn('team_id', $expiredTeamIds)
            ->distinct()
            ->pluck('team_id');

        $teamIds = $expiredTeamIds->diff($runningTeamIds)->values();
        $teams = Team::withTrashed()->whereIn('id', $teamIds)->get();

        foreach ($teams as $team) {
            $team->forceDelete();

            Log::info('Permanently deleted an expired tenant after retention.', [
                'team_id' => $team->id,
                'team_name' => $team->name,
            ]);
        }

        $this->components->info(sprintf('%d tenant kedaluwarsa dihapus permanen.', $teams->count()));

        return self::SUCCESS;
    }
}
