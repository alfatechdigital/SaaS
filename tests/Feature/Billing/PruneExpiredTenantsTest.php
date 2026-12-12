<?php

namespace Tests\Feature\Billing;

use App\Models\Subscription;
use App\Models\Team;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PruneExpiredTenantsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_permanently_deletes_expired_tenants_after_retention(): void
    {
        $team = Team::factory()->create();
        Subscription::factory()->for($team)->expired()->create([
            'ended_at' => now()->subDays((int) config('billing.retention_days') + 1),
        ]);

        $this->artisan('tenants:prune-expired')->assertSuccessful();

        $this->assertDatabaseMissing('teams', ['id' => $team->id]);
        $this->assertDatabaseMissing('subscriptions', ['team_id' => $team->id]);
    }

    public function test_it_keeps_expired_tenants_inside_the_retention_window(): void
    {
        $team = Team::factory()->create();
        Subscription::factory()->for($team)->expired()->create([
            'ended_at' => now()->subDays((int) config('billing.retention_days') - 1),
        ]);

        $this->artisan('tenants:prune-expired')->assertSuccessful();

        $this->assertDatabaseHas('teams', ['id' => $team->id]);
    }

    public function test_it_keeps_a_team_that_has_started_a_newer_subscription(): void
    {
        $team = Team::factory()->create();
        Subscription::factory()->for($team)->expired()->create([
            'ended_at' => now()->subDays((int) config('billing.retention_days') + 1),
        ]);
        Subscription::factory()->for($team)->active()->create();

        $this->artisan('tenants:prune-expired')->assertSuccessful();

        $this->assertDatabaseHas('teams', ['id' => $team->id]);
        $this->assertDatabaseHas('subscriptions', [
            'team_id' => $team->id,
            'status' => 'active',
        ]);
    }
}
