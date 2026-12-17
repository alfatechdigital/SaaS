<?php

namespace Tests\Feature\Payment;

use App\Models\CompanyProfile;
use App\Models\CustomerInvoice;
use App\Models\Team;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Feature\Domain\DomainTestCase;

/**
 * Public payment, status, and receipt pages for tenant customer invoices
 * (B-5 Lite, tugas 10 Des — CHECKPOINT-3).
 *
 * The pages are unauthenticated and addressed by an opaque token. Tests cover
 * what the customer can see, what stays private, paying through the same service
 * as the dashboard, and tenant isolation between two look-alike invoices.
 */
class PublicCustomerInvoiceTest extends DomainTestCase
{
    private const SERVER_KEY = 'SB-Mid-server-test';

    private const REDIRECT_URL = 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-1';

    public function test_guest_can_view_the_public_payment_page_with_public_fields_only(): void
    {
        $this->configureMidtrans();

        CompanyProfile::factory()->create([
            'team_id' => $this->team->id,
            'company_name' => 'PT Penerbit Invoice',
            'email' => 'tagihan@penerbit.example',
            'phone' => '021-555-0100',
        ]);

        $invoice = $this->invoice([
            'description' => 'Jasa pembuatan website - termin 1',
            'amount' => 2_500_000,
        ]);

        $props = null;

        $this->get($this->showUrl($invoice))
            ->assertOk()
            ->assertInertia(function (Assert $page) use (&$props): void {
                $props = $page->toArray()['props'];

                $page->component('public/invoice')
                    ->where('invoice.number', 'INV-202612-0001')
                    ->where('invoice.status', 'open')
                    ->where('invoice.canPay', true)
                    ->where('tenant.name', 'PT Penerbit Invoice')
                    ->has('urls.show')
                    ->has('urls.status')
                    ->has('urls.receipt')
                    ->has('urls.pay');
            });

        $this->assertIsArray($props);
        $this->assertArrayNotHasKey('notes', $props['invoice']);
        $this->assertArrayNotHasKey('paymentToken', $props['invoice']);
        $this->assertArrayNotHasKey('id', $props['invoice']);
    }

    public function test_tenant_name_falls_back_to_the_team_name_without_a_profile(): void
    {
        $invoice = $this->invoice();

        $this->get($this->showUrl($invoice))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice')
                ->where('tenant.name', $this->team->name));
    }

    public function test_draft_invoice_and_unknown_token_are_not_public(): void
    {
        $draft = CustomerInvoice::factory()->create([
            'team_id' => $this->team->id,
            'status' => 'draft',
        ]);

        $this->get($this->showUrl($draft))->assertNotFound();
        $this->get(route('public.invoice.status', ['invoiceToken' => $draft->public_token]))->assertNotFound();
        $this->get(route('public.invoice.receipt', ['invoiceToken' => $draft->public_token]))->assertNotFound();
        $this->post(route('public.invoice.pay', ['invoiceToken' => $draft->public_token]))->assertNotFound();

        $this->get(route('public.invoice.show', ['invoiceToken' => 'token-tidak-ada']))->assertNotFound();
    }

    public function test_paid_and_void_invoices_are_visible_with_their_status(): void
    {
        $paid = CustomerInvoice::factory()->paid()->create(['team_id' => $this->team->id]);
        $void = CustomerInvoice::factory()->void()->create(['team_id' => $this->team->id]);

        $this->get($this->showUrl($paid))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice')
                ->where('invoice.status', 'paid')
                ->where('invoice.canPay', false));

        $this->get($this->showUrl($void))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice')
                ->where('invoice.status', 'void')
                ->where('invoice.canPay', false));
    }

    public function test_guest_can_start_payment_and_the_second_click_reuses_the_link(): void
    {
        $this->configureMidtrans();
        $this->fakeSnap();

        $invoice = $this->invoice();

        $this->post(route('public.invoice.pay', ['invoiceToken' => $invoice->public_token]))
            ->assertRedirect(self::REDIRECT_URL);

        $fresh = $this->freshInvoice($invoice);
        $this->assertSame(self::REDIRECT_URL, $fresh->payment_url);
        $this->assertSame('midtrans', $fresh->provider);

        $this->post(route('public.invoice.pay', ['invoiceToken' => $invoice->public_token]))
            ->assertRedirect(self::REDIRECT_URL);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/snap/v1/transactions'));
    }

    public function test_paid_and_void_invoices_redirect_to_status_without_calling_the_provider(): void
    {
        $this->configureMidtrans();
        Http::fake();

        foreach ([CustomerInvoice::factory()->paid(), CustomerInvoice::factory()->void()] as $factory) {
            $invoice = $factory->create(['team_id' => $this->team->id]);

            $this->post(route('public.invoice.pay', ['invoiceToken' => $invoice->public_token]))
                ->assertRedirect(route('public.invoice.status', ['invoiceToken' => $invoice->public_token]));
        }

        Http::assertNothingSent();
    }

    public function test_when_no_provider_is_configured_the_page_hides_pay_and_the_action_is_refused(): void
    {
        config(['billing.driver' => 'none']);
        Http::fake();

        $invoice = $this->invoice();

        $this->get($this->showUrl($invoice))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice')
                ->where('invoice.canPay', false));

        $this->post(route('public.invoice.pay', ['invoiceToken' => $invoice->public_token]))
            ->assertRedirect();

        // The Inertia SSR sidecar is also an HTTP client call; only assert that
        // Midtrans itself was never contacted.
        Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), 'midtrans'));
        $this->assertNull($this->freshInvoice($invoice)->payment_url);
    }

    public function test_a_gateway_error_on_public_pay_stores_no_link(): void
    {
        $this->configureMidtrans();
        config(['billing.midtrans.server_key' => '']);
        Http::fake();

        $invoice = $this->invoice();

        $this->post(route('public.invoice.pay', ['invoiceToken' => $invoice->public_token]))
            ->assertRedirect();

        Http::assertNothingSent();
        $this->assertNull($this->freshInvoice($invoice)->payment_url);
    }

    public function test_receipt_is_available_only_for_a_paid_invoice(): void
    {
        $paid = CustomerInvoice::factory()->paid()->create([
            'team_id' => $this->team->id,
            'provider_reference' => 'midtrans-tx-9',
        ]);

        $this->get(route('public.invoice.receipt', ['invoiceToken' => $paid->public_token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice-receipt')
                ->where('invoice.status', 'paid')
                ->where('invoice.transactionReference', 'midtrans-tx-9')
                ->where('invoice.canPay', false));

        $open = $this->invoice();

        $this->get(route('public.invoice.receipt', ['invoiceToken' => $open->public_token]))
            ->assertRedirect(route('public.invoice.status', ['invoiceToken' => $open->public_token]));
    }

    public function test_status_page_shows_the_current_status(): void
    {
        $invoice = $this->invoice();

        $this->get(route('public.invoice.status', ['invoiceToken' => $invoice->public_token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice-status')
                ->where('invoice.status', 'open')
                ->where('invoice.number', 'INV-202612-0001')
                ->has('urls.receipt'));

        $paid = CustomerInvoice::factory()->paid()->create(['team_id' => $this->team->id]);

        $this->get(route('public.invoice.status', ['invoiceToken' => $paid->public_token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice-status')
                ->where('invoice.status', 'paid')
                ->where('invoice.canPay', false));
    }

    public function test_two_tenants_with_the_same_invoice_number_keep_their_own_public_pages(): void
    {
        $otherTeam = Team::factory()->create();

        CompanyProfile::factory()->create(['team_id' => $this->team->id, 'company_name' => 'PT Pertama']);
        CompanyProfile::factory()->create(['team_id' => $otherTeam->id, 'company_name' => 'PT Kedua']);

        $mine = $this->invoice(['customer_name' => 'Pelanggan Pertama']);
        $theirs = CustomerInvoice::factory()->open()->create([
            'team_id' => $otherTeam->id,
            'number' => 'INV-202612-0001',
            'customer_name' => 'Pelanggan Kedua',
        ]);

        $this->assertNotSame($mine->public_token, $theirs->public_token);

        $this->get($this->showUrl($mine))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice')
                ->where('invoice.customerName', 'Pelanggan Pertama')
                ->where('tenant.name', 'PT Pertama'));

        $this->get($this->showUrl($theirs))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/invoice')
                ->where('invoice.customerName', 'Pelanggan Kedua')
                ->where('tenant.name', 'PT Kedua'));
    }

    public function test_new_invoices_get_unique_public_tokens_and_the_admin_resource_exposes_the_url(): void
    {
        $first = $this->invoice();
        $second = $this->invoice(['number' => 'INV-202612-0002']);

        $this->assertNotSame('', $first->public_token);
        $this->assertNotSame($first->public_token, $second->public_token);
        $this->assertGreaterThanOrEqual(40, strlen($first->public_token));

        $this->actingAs($this->owner)
            ->get($this->teamRoute('customer-invoices.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('invoices.0.publicUrl', route('public.invoice.show', ['invoiceToken' => $second->public_token]))
                ->where('invoices.1.publicUrl', route('public.invoice.show', ['invoiceToken' => $first->public_token])));
    }

    private function configureMidtrans(): void
    {
        config([
            'billing.driver' => 'midtrans',
            'billing.provider' => 'midtrans',
            'billing.midtrans.server_key' => self::SERVER_KEY,
            'billing.midtrans.is_production' => false,
            'billing.midtrans.timeout' => 5,
        ]);
    }

    private function fakeSnap(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-1',
                'redirect_url' => self::REDIRECT_URL,
            ], 201),
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function invoice(array $overrides = []): CustomerInvoice
    {
        return CustomerInvoice::factory()->open()->create([
            'team_id' => $this->team->id,
            'number' => 'INV-202612-0001',
            'customer_name' => 'PT Pelanggan',
            'description' => 'Jasa pembuatan website - termin 1',
            'amount' => 2_500_000,
            ...$overrides,
        ]);
    }

    private function freshInvoice(CustomerInvoice $invoice): CustomerInvoice
    {
        return CustomerInvoice::query()->withoutTeamScope()->whereKey($invoice->id)->sole();
    }

    private function showUrl(CustomerInvoice $invoice): string
    {
        return route('public.invoice.show', ['invoiceToken' => $invoice->public_token]);
    }
}
