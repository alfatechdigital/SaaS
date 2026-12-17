<?php

namespace Tests\Feature\Payment;

use App\Enums\CustomerInvoiceStatus;
use App\Enums\TeamRole;
use App\Models\CustomerInvoice;
use App\Models\Team;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Domain\DomainTestCase;

/**
 * Manual refund for tenant customer invoices (B-5 Lite, tugas 14 Des).
 *
 * The refund itself happens outside the provider; the application records the
 * decision on the invoice (`refunded`, `refunded_at`, note, actor) and must
 * refuse it unless the invoice was actually paid. Public pages must show the
 * refund without exposing internal notes.
 */
class CustomerInvoiceRefundTest extends DomainTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 14, 10, 0));
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_owner_can_record_a_manual_refund_of_a_paid_invoice(): void
    {
        $invoice = CustomerInvoice::factory()->paid()->create([
            'team_id' => $this->team->id,
            'number' => 'INV-202612-0001',
        ]);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.refund', ['customerInvoice' => $invoice->id]), [
                'reason' => 'Dikembalikan via transfer BCA tanggal 14 Des.',
            ])
            ->assertRedirect();

        $fresh = $this->fresh($invoice);

        $this->assertSame(CustomerInvoiceStatus::Refunded, $fresh->status);
        $this->assertNotNull($fresh->refunded_at);
        $this->assertSame('Dikembalikan via transfer BCA tanggal 14 Des.', $fresh->refund_note);
        $this->assertSame($this->owner->id, $fresh->refunded_by_id);
    }

    public function test_a_refund_reason_is_required(): void
    {
        $invoice = CustomerInvoice::factory()->paid()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.refund', ['customerInvoice' => $invoice->id]), ['reason' => '   '])
            ->assertSessionHasErrors('reason');

        $this->assertSame(CustomerInvoiceStatus::Paid, $this->fresh($invoice)->status);
    }

    public function test_only_a_paid_invoice_can_be_refunded(): void
    {
        $cases = [
            CustomerInvoice::factory()->create(['team_id' => $this->team->id]),
            CustomerInvoice::factory()->open()->create(['team_id' => $this->team->id]),
            CustomerInvoice::factory()->void()->create(['team_id' => $this->team->id]),
        ];

        foreach ($cases as $invoice) {
            $before = $invoice->status;

            $this->actingAs($this->owner)
                ->post($this->teamRoute('customer-invoices.refund', ['customerInvoice' => $invoice->id]), [
                    'reason' => 'Coba refund.',
                ])
                ->assertRedirect();

            $fresh = $this->fresh($invoice);
            $this->assertSame($before, $fresh->status);
            $this->assertNull($fresh->refunded_at);
        }
    }

    public function test_refunding_twice_keeps_the_first_record(): void
    {
        $invoice = CustomerInvoice::factory()->paid()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.refund', ['customerInvoice' => $invoice->id]), [
                'reason' => 'Refund pertama.',
            ])
            ->assertRedirect();

        $first = $this->fresh($invoice);

        CarbonImmutable::setTestNow(CarbonImmutable::create(2026, 12, 15, 10, 0));

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.refund', ['customerInvoice' => $invoice->id]), [
                'reason' => 'Refund kedua.',
            ])
            ->assertRedirect();

        $second = $this->fresh($invoice);

        $this->assertSame(CustomerInvoiceStatus::Refunded, $second->status);
        $this->assertSame('Refund pertama.', $second->refund_note);
        $this->assertTrue($first->refunded_at?->equalTo($second->refunded_at));
    }

    public function test_member_cannot_refund_but_admin_can(): void
    {
        $invoice = CustomerInvoice::factory()->paid()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->member)
            ->post($this->teamRoute('customer-invoices.refund', ['customerInvoice' => $invoice->id]), [
                'reason' => 'Tidak boleh.',
            ])
            ->assertForbidden();

        $this->assertSame(CustomerInvoiceStatus::Paid, $this->fresh($invoice)->status);

        $admin = User::factory()->create();
        $this->team->members()->attach($admin, ['role' => TeamRole::Admin->value]);
        $admin->switchTeam($this->team);

        $this->actingAs($admin)
            ->post($this->teamRoute('customer-invoices.refund', ['customerInvoice' => $invoice->id]), [
                'reason' => 'Refund oleh admin.',
            ])
            ->assertRedirect();

        $fresh = $this->fresh($invoice);
        $this->assertSame(CustomerInvoiceStatus::Refunded, $fresh->status);
        $this->assertSame($admin->id, $fresh->refunded_by_id);
    }

    public function test_the_module_requires_the_payment_gateway_entitlement(): void
    {
        $this->usePlan('basic');

        $invoice = CustomerInvoice::factory()->paid()->create(['team_id' => $this->team->id]);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.refund', ['customerInvoice' => $invoice->id]), [
                'reason' => 'Tidak boleh.',
            ])
            ->assertForbidden();

        $this->assertSame(CustomerInvoiceStatus::Paid, $this->fresh($invoice)->status);
    }

    public function test_another_tenants_invoice_cannot_be_refunded(): void
    {
        $otherTeam = Team::factory()->create();
        $invoice = CustomerInvoice::factory()->paid()->create([
            'team_id' => $otherTeam->id,
            'number' => 'INV-202612-0777',
        ]);

        $this->actingAs($this->owner)
            ->post($this->teamRoute('customer-invoices.refund', ['customerInvoice' => $invoice->id]), [
                'reason' => 'Coba.',
            ])
            ->assertNotFound();

        $this->assertSame(CustomerInvoiceStatus::Paid, $this->fresh($invoice)->status);
    }

    public function test_admin_index_exposes_reminder_and_refund_fields(): void
    {
        $invoice = CustomerInvoice::factory()->refunded()->create([
            'team_id' => $this->team->id,
            'number' => 'INV-202612-0001',
            'reminders_sent' => 2,
            'reminded_at' => now()->subDay(),
        ]);

        $this->actingAs($this->owner)
            ->get($this->teamRoute('customer-invoices.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/customer-invoices/Index')
                ->where('invoices.0.status', 'refunded')
                ->where('invoices.0.remindersSent', 2)
                ->where('invoices.0.refundNote', 'Dikembalikan via transfer manual.')
                ->where('invoices.0.refundedAt', fn ($value) => is_string($value)));
    }

    public function test_public_pages_show_the_refund_without_exposing_the_internal_note(): void
    {
        $invoice = CustomerInvoice::factory()->refunded()->create([
            'team_id' => $this->team->id,
            'number' => 'INV-202612-0001',
            'refund_note' => 'Catatan internal sensitif.',
        ]);

        $this->get(route('public.invoice.show', ['invoiceToken' => $invoice->public_token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice')
                ->where('invoice.status', 'refunded')
                ->where('invoice.canPay', false)
                ->where('invoice.refundedAt', fn ($value) => is_string($value)));

        $this->get(route('public.invoice.status', ['invoiceToken' => $invoice->public_token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice-status')
                ->where('invoice.status', 'refunded')
                ->where('invoice.canPay', false));

        $this->get(route('public.invoice.receipt', ['invoiceToken' => $invoice->public_token]))
            ->assertRedirect(route('public.invoice.status', ['invoiceToken' => $invoice->public_token]));

        $props = null;

        $this->get(route('public.invoice.show', ['invoiceToken' => $invoice->public_token]))
            ->assertInertia(function (Assert $page) use (&$props): void {
                $props = $page->toArray()['props'];
            });

        $this->assertIsArray($props);
        $this->assertStringNotContainsString('Catatan internal sensitif', json_encode($props, JSON_THROW_ON_ERROR));
    }

    private function fresh(CustomerInvoice $invoice): CustomerInvoice
    {
        return CustomerInvoice::query()->withoutTeamScope()->whereKey($invoice->id)->sole();
    }
}
