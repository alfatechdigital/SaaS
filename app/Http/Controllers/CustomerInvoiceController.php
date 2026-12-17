<?php

namespace App\Http\Controllers;

use App\Concerns\AuthorizesTeamModule;
use App\Enums\Feature;
use App\Enums\TeamPermission;
use App\Exceptions\InvalidCustomerInvoiceTransition;
use App\Http\Requests\CustomerInvoice\SaveCustomerInvoiceRequest;
use App\Http\Resources\CustomerInvoiceResource;
use App\Models\CustomerInvoice;
use App\Support\CurrentTeam;
use App\Support\Payment\CustomerInvoiceService;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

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
