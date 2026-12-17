<?php

namespace Tests\Feature\Domain;

use App\Enums\CustomerInvoiceStatus;
use App\Enums\TeamRole;
use App\Models\CustomerInvoice;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

class CustomerInvoiceTest extends DomainTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 7, 10, 0, 0));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_owner_can_create_a_draft_invoice_with_a_generated_number(): void
    {
        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.store'), $this->payload())
            ->assertRedirect();

        $invoice = CustomerInvoice::query()->sole();

        $this->assertSame($this->team->id, $invoice->team_id);
        $this->assertSame('INV-202612-0001', $invoice->number);
        $this->assertSame(CustomerInvoiceStatus::Draft, $invoice->status);
        $this->assertNull($invoice->issued_at);
        $this->assertSame('PT Pelanggan', $invoice->customer_name);
        $this->assertSame(2_500_000, $invoice->amount);
        $this->assertSame('2026-12-21', $invoice->due_at->toDateString());
    }

    public function test_numbering_increments_per_tenant_and_month(): void
    {
        $otherTeam = Team::factory()->create();
        $otherOwner = User::factory()->create();
        $otherTeam->members()->attach($otherOwner, ['role' => TeamRole::Owner->value]);
        $otherOwner->switchTeam($otherTeam);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.store'), $this->payload())
            ->assertRedirect();

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.store'), $this->payload())
            ->assertRedirect();

        $this->actingAs($otherOwner)
            ->post(route('customer-invoices.store', ['current_team' => $otherTeam->slug]), $this->payload())
            ->assertRedirect();

        $numbers = CustomerInvoice::withoutTeamScope()
            ->orderBy('id')
            ->pluck('number')
            ->all();

        $this->assertSame(['INV-202612-0001', 'INV-202612-0002', 'INV-202612-0001'], $numbers);
    }

    public function test_invoice_validation_rejects_invalid_payloads(): void
    {
        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.store'), $this->payload([
                'customer_name' => '',
                'customer_email' => 'bukan-email',
                'description' => '',
                'amount' => 0,
                'due_at' => 'bukan-tanggal',
            ]))
            ->assertSessionHasErrors(['customer_name', 'customer_email', 'description', 'amount', 'due_at']);

        $this->assertDatabaseCount('customer_invoices', 0);
    }

    public function test_owner_can_update_a_draft_invoice(): void
    {
        $invoice = CustomerInvoice::factory()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->owner)
            ->put($this->teamRoute('customer-invoices.update', ['customerInvoice' => $invoice->id]), $this->payload([
                'customer_name' => 'PT Diubah',
                'amount' => 3_000_000,
            ]))
            ->assertRedirect();

        $invoice->refresh();

        $this->assertSame('PT Diubah', $invoice->customer_name);
        $this->assertSame(3_000_000, $invoice->amount);
    }

    public function test_an_issued_invoice_cannot_be_updated(): void
    {
        $invoice = CustomerInvoice::factory()->open()->create([
            'team_id' => $this->team->id,
            'customer_name' => 'PT Asli',
        ]);

        $this->actingAs($this->owner)
            ->put($this->teamRoute('customer-invoices.update', ['customerInvoice' => $invoice->id]), $this->payload([
                'customer_name' => 'PT Diubah',
            ]))
            ->assertStatus(422);

        $this->assertSame('PT Asli', $invoice->fresh()?->customer_name);
    }

    public function test_owner_can_delete_a_draft_invoice(): void
    {
        $invoice = CustomerInvoice::factory()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->owner)
            ->delete($this->teamRoute('customer-invoices.destroy', ['customerInvoice' => $invoice->id]))
            ->assertRedirect();

        $this->assertDatabaseMissing('customer_invoices', ['id' => $invoice->id]);
    }

    public function test_an_issued_invoice_cannot_be_deleted(): void
    {
        $invoice = CustomerInvoice::factory()->open()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->owner)
            ->delete($this->teamRoute('customer-invoices.destroy', ['customerInvoice' => $invoice->id]))
            ->assertStatus(422);

        $this->assertDatabaseHas('customer_invoices', ['id' => $invoice->id]);
    }

    public function test_issuing_a_draft_sets_status_open_and_issued_at(): void
    {
        $invoice = CustomerInvoice::factory()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.issue', ['customerInvoice' => $invoice->id]))
            ->assertRedirect();

        $invoice->refresh();

        $this->assertSame(CustomerInvoiceStatus::Open, $invoice->status);
        $this->assertNotNull($invoice->issued_at);
    }

    public function test_issuing_twice_is_idempotent(): void
    {
        $invoice = CustomerInvoice::factory()->open()->create(['team_id' => $this->team->id]);
        $issuedAt = $invoice->issued_at;

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.issue', ['customerInvoice' => $invoice->id]))
            ->assertRedirect();

        $this->assertTrue($issuedAt?->equalTo($invoice->fresh()?->issued_at));
    }

    public function test_a_paid_invoice_cannot_be_issued_again(): void
    {
        $invoice = CustomerInvoice::factory()->paid()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.issue', ['customerInvoice' => $invoice->id]))
            ->assertRedirect();

        $this->assertSame(CustomerInvoiceStatus::Paid, $invoice->fresh()?->status);
    }

    public function test_marking_an_open_invoice_paid_sets_paid_at(): void
    {
        $invoice = CustomerInvoice::factory()->open()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.mark-paid', ['customerInvoice' => $invoice->id]))
            ->assertRedirect();

        $invoice->refresh();

        $this->assertSame(CustomerInvoiceStatus::Paid, $invoice->status);
        $this->assertNotNull($invoice->paid_at);
    }

    public function test_a_draft_invoice_cannot_be_marked_paid(): void
    {
        $invoice = CustomerInvoice::factory()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.mark-paid', ['customerInvoice' => $invoice->id]))
            ->assertRedirect();

        $this->assertSame(CustomerInvoiceStatus::Draft, $invoice->fresh()?->status);
    }

    public function test_a_paid_invoice_cannot_be_voided(): void
    {
        $invoice = CustomerInvoice::factory()->paid()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.cancel', ['customerInvoice' => $invoice->id]))
            ->assertRedirect();

        $this->assertSame(CustomerInvoiceStatus::Paid, $invoice->fresh()?->status);
    }

    public function test_a_draft_or_open_invoice_can_be_voided(): void
    {
        $draft = CustomerInvoice::factory()->create(['team_id' => $this->team->id]);
        $open = CustomerInvoice::factory()->open()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.cancel', ['customerInvoice' => $draft->id]))
            ->assertRedirect();

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.cancel', ['customerInvoice' => $open->id]))
            ->assertRedirect();

        $this->assertSame(CustomerInvoiceStatus::Void, $draft->fresh()?->status);
        $this->assertSame(CustomerInvoiceStatus::Void, $open->fresh()?->status);
    }

    public function test_index_flags_overdue_open_invoices(): void
    {
        CustomerInvoice::factory()->open()->create([
            'team_id' => $this->team->id,
            'due_at' => now()->subDay(),
        ]);

        $this->actingAs($this->owner)
            ->get($this->teamRoute('customer-invoices.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/customer-invoices/Index')
                ->where('invoices.0.isOverdue', true));
    }

    public function test_admin_can_manage_invoices_but_member_cannot(): void
    {
        $admin = User::factory()->create();
        $this->team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
        $admin->switchTeam($this->team);

        $this->actingAs($admin)
            ->get($this->teamRoute('customer-invoices.index'))
            ->assertOk();

        $this->actingAs($admin)
            ->post($this->teamRoute('customer-invoices.store'), $this->payload())
            ->assertRedirect();

        $this->actingAs($this->member)
            ->get($this->teamRoute('customer-invoices.index'))
            ->assertForbidden();

        $this->actingAs($this->member)
            ->post($this->teamRoute('customer-invoices.store'), $this->payload())
            ->assertForbidden();
    }

    public function test_the_module_requires_the_payment_gateway_entitlement(): void
    {
        $this->usePlan('basic');

        $invoice = CustomerInvoice::factory()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->owner)
            ->get($this->teamRoute('customer-invoices.index'))
            ->assertForbidden();

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.store'), $this->payload())
            ->assertForbidden();

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.issue', ['customerInvoice' => $invoice->id]))
            ->assertForbidden();

        $this->usePlan('plus');

        $this->actingAs($this->owner)
            ->get($this->teamRoute('customer-invoices.index'))
            ->assertOk();
    }

    public function test_an_invoice_of_another_tenant_cannot_be_changed_or_seen(): void
    {
        $otherTeam = Team::factory()->create();
        $invoice = CustomerInvoice::factory()->create([
            'team_id' => $otherTeam->id,
            'customer_name' => 'PT Tenant Lain',
        ]);

        $this->actingAs($this->owner)
            ->get($this->teamRoute('customer-invoices.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('invoices', 0));

        $this->actingAs($this->owner)
            ->put($this->teamRoute('customer-invoices.update', ['customerInvoice' => $invoice->id]), $this->payload())
            ->assertNotFound();

        $this->actingAs($this->owner)
            ->delete($this->teamRoute('customer-invoices.destroy', ['customerInvoice' => $invoice->id]))
            ->assertNotFound();

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.issue', ['customerInvoice' => $invoice->id]))
            ->assertNotFound();

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.mark-paid', ['customerInvoice' => $invoice->id]))
            ->assertNotFound();

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.cancel', ['customerInvoice' => $invoice->id]))
            ->assertNotFound();

        $this->assertDatabaseHas('customer_invoices', [
            'id' => $invoice->id,
            'customer_name' => 'PT Tenant Lain',
            'status' => CustomerInvoiceStatus::Draft->value,
        ]);
    }

    public function test_a_draft_invoice_can_be_marked_paid_only_after_being_issued(): void
    {
        $invoice = CustomerInvoice::factory()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.mark-paid', ['customerInvoice' => $invoice->id]))
            ->assertRedirect();

        $this->assertSame(CustomerInvoiceStatus::Draft, $invoice->fresh()?->status);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.issue', ['customerInvoice' => $invoice->id]))
            ->assertRedirect();

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.mark-paid', ['customerInvoice' => $invoice->id]))
            ->assertRedirect();

        $this->assertSame(CustomerInvoiceStatus::Paid, $invoice->fresh()?->status);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'customer_name' => 'PT Pelanggan',
            'customer_email' => 'tagihan@pelanggan.example',
            'customer_phone' => '0812-0000-0000',
            'description' => 'Jasa pembuatan website - termin 1',
            'amount' => 2_500_000,
            'due_at' => '2026-12-21',
            'notes' => 'Transfer ke rekening BCA',
            ...$overrides,
        ];
    }
}
