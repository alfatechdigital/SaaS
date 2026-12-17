<?php

namespace App\Http\Controllers;

use App\Concerns\AuthorizesTeamModule;
use App\Enums\Feature;
use App\Enums\TeamPermission;
use App\Exceptions\CustomerInvoiceNotPayable;
use App\Exceptions\InvalidCustomerInvoiceTransition;
use App\Exceptions\PaymentGatewayError;
use App\Http\Requests\CustomerInvoice\SaveCustomerInvoiceRequest;
use App\Http\Resources\CustomerInvoiceResource;
use App\Models\CustomerInvoice;
use App\Support\CurrentTeam;
use App\Support\Payment\CustomerInvoicePayment;
use App\Support\Payment\CustomerInvoiceService;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Invoices the tenant issues to its own customers (B-5 Lite, tugas 07 Des).
 *
 * CRUD is modal-based like the other domain modules. Drafts can be edited or
 * deleted; issued invoices are read-only and only move through explicit status
 * actions (issue, mark paid, void), all guarded by {@see CustomerInvoiceService}.
 * The module is a Plus feature (`payment_gateway`).
 */
class CustomerInvoiceController extends Controller
{
    use AuthorizesTeamModule;

    public function __construct(private readonly CustomerInvoiceService $invoices) {}

    /**
     * Display the tenant's customer invoices.
     */
    public function index(Request $request): Response
    {
        $team = CurrentTeam::from($request);

        $this->authorizeModule($request->user(), $team, TeamPermission::ManageInvoices);
        $this->authorizeFeature($team, Feature::PaymentGateway);

        $invoices = CustomerInvoice::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('admin/customer-invoices/Index', [
            'invoices' => CustomerInvoiceResource::collection($invoices),
            // The payment link button is hidden when no provider is configured,
            // the same rule as the tenant's "Paket saya" page.
            'paymentEnabled' => (string) config('billing.driver') !== 'none',
        ]);
    }

    /**
     * Store a newly created draft invoice.
     */
    public function store(SaveCustomerInvoiceRequest $request): RedirectResponse
    {
        $team = $request->team();

        $this->authorizeFeature($team, Feature::PaymentGateway);

        $invoice = $this->invoices->create($team, $request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Invoice :number dibuat sebagai draft.', ['number' => $invoice->number]),
        ]);

        return back();
    }

    /**
     * Update a draft invoice.
     */
    public function update(SaveCustomerInvoiceRequest $request): RedirectResponse
    {
        $this->authorizeFeature($request->team(), Feature::PaymentGateway);

        $invoice = CustomerInvoice::query()
            ->findOrFail((int) $request->route('customerInvoice'));

        abort_unless($invoice->isDraft(), 422, __('Hanya invoice berstatus draft yang dapat diubah.'));

        $data = $request->validated();

        $invoice->fill([
            ...$data,
            'due_at' => CarbonImmutable::parse((string) $data['due_at'])->startOfDay(),
        ]);
        $invoice->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Invoice diperbarui.'),
        ]);

        return back();
    }

    /**
     * Remove a draft invoice.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $team = CurrentTeam::from($request);

        $this->authorizeModule($request->user(), $team, TeamPermission::ManageInvoices);
        $this->authorizeFeature($team, Feature::PaymentGateway);

        $invoice = CustomerInvoice::query()
            ->findOrFail((int) $request->route('customerInvoice'));

        abort_unless($invoice->isDraft(), 422, __('Hanya invoice berstatus draft yang dapat dihapus.'));

        $invoice->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Invoice dihapus.'),
        ]);

        return back();
    }

    /**
     * Open the provider payment page for an issued invoice (B-5 Lite, tugas 08 Des).
     *
     * The link is created once and stored on the invoice ({@see CustomerInvoicePayment}),
     * so pressing the button twice returns the same Snap page instead of opening a
     * second transaction.
     */
    public function pay(Request $request): RedirectResponse|SymfonyResponse
    {
        $team = CurrentTeam::from($request);

        $this->authorizeModule($request->user(), $team, TeamPermission::ManageInvoices);
        $this->authorizeFeature($team, Feature::PaymentGateway);

        $invoice = CustomerInvoice::query()
            ->findOrFail((int) $request->route('customerInvoice'));

        try {
            $payable = app(CustomerInvoicePayment::class)->start($invoice);
        } catch (CustomerInvoiceNotPayable) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Hanya invoice yang sudah diterbitkan dan belum dibayar yang dapat dibuatkan link pembayaran.'),
            ]);

            return back();
        } catch (PaymentGatewayError $exception) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => $exception->getMessage(),
            ]);

            return back();
        }

        return Inertia::location((string) $payable->payment_url);
    }

    /**
     * Record a manual refund of a paid invoice (B-5 Lite, tugas 14 Des).
     *
     * The money is returned outside the provider; this records the decision,
     * moves the invoice to `refunded`, and logs who did it and why.
     */
    public function refund(Request $request): RedirectResponse
    {
        $team = CurrentTeam::from($request);

        $this->authorizeModule($request->user(), $team, TeamPermission::ManageInvoices);
        $this->authorizeFeature($team, Feature::PaymentGateway);

        /** @var array{reason: string} $data */
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $invoice = CustomerInvoice::query()
            ->findOrFail((int) $request->route('customerInvoice'));

        try {
            $this->invoices->markRefunded($invoice, $data['reason'], $request->user()?->id);
        } catch (InvalidCustomerInvoiceTransition) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Hanya invoice yang sudah lunas yang dapat dikembalikan dananya.'),
            ]);

            return back();
        }

        Log::info('Refund invoice pelanggan dicatat manual.', [
            'invoice' => $invoice->number,
            'team_id' => (int) $invoice->team_id,
            'refunded_by' => $request->user()?->id,
            'reason' => $data['reason'],
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Invoice :number ditandai dikembalikan.', ['number' => $invoice->number]),
        ]);

        return back();
    }

    /**
     * Publish a draft invoice so it can be paid.
     */
    public function issue(Request $request): RedirectResponse
    {
        return $this->transition(
            $request,
            fn (CustomerInvoice $invoice): CustomerInvoice => $this->invoices->issue($invoice),
            __('Invoice diterbitkan.'),
        );
    }

    /**
     * Mark an issued invoice as paid (manual record).
     */
    public function markPaid(Request $request): RedirectResponse
    {
        return $this->transition(
            $request,
            fn (CustomerInvoice $invoice): CustomerInvoice => $this->invoices->markPaid($invoice),
            __('Invoice ditandai lunas.'),
        );
    }

    /**
     * Cancel an invoice before it is paid.
     */
    public function cancel(Request $request): RedirectResponse
    {
        return $this->transition(
            $request,
            fn (CustomerInvoice $invoice): CustomerInvoice => $this->invoices->void($invoice),
            __('Invoice dibatalkan.'),
        );
    }

    /**
     * Run one status transition on the tenant's invoice.
     *
     * @param  Closure(CustomerInvoice): CustomerInvoice  $action
     */
    private function transition(Request $request, Closure $action, string $success): RedirectResponse
    {
        $team = CurrentTeam::from($request);

        $this->authorizeModule($request->user(), $team, TeamPermission::ManageInvoices);
        $this->authorizeFeature($team, Feature::PaymentGateway);

        $invoice = CustomerInvoice::query()
            ->findOrFail((int) $request->route('customerInvoice'));

        try {
            $action($invoice);
        } catch (InvalidCustomerInvoiceTransition) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Status invoice tidak mengizinkan aksi ini.'),
            ]);

            return back();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $success,
        ]);

        return back();
    }
}
