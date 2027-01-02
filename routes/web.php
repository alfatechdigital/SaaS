<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\CompanyProfileController;
use App\Http\Controllers\ContentItemController;
use App\Http\Controllers\CustomerInvoiceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Platform\LandingController as PlatformLandingController;
use App\Http\Controllers\Platform\PlanController;
use App\Http\Controllers\Platform\TenantBillingController as PlatformTenantBillingController;
use App\Http\Controllers\PlatformLoginController;
use App\Http\Controllers\PlatformTenantController;
use App\Http\Controllers\PortfolioItemController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\PublicCompanyProfileController;
use App\Http\Controllers\PublicContactController;
use App\Http\Controllers\PublicCustomerInvoiceController;
use App\Http\Controllers\PublicRobotsController;
use App\Http\Controllers\PublicSitemapController;
use App\Http\Controllers\PublicTenantMediaController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\Teams\TeamInvitationController;
use App\Http\Controllers\TenantBillingController;
use App\Http\Controllers\TenantTeamController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WhatsAppSettingsController;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureTeamMembership;
use Illuminate\Support\Facades\Route;

// Public landing page (tugas 04 Des). Copy and prices are data-driven, so a
// marketing change never needs a deployment.
Route::get('/', HomeController::class)->name('home');

// Guest language switch: stores a cookie, nothing else (ADR-18, TBU §5.12).
Route::post('locale', [LocaleController::class, 'update'])
    ->middleware('throttle:30,1')
    ->name('locale.update');

// The operator's login screen. It only marks the session; Fortify still performs
// the authentication, so two-factor and passkey flows stay in one place.
Route::get('platform/login', [PlatformLoginController::class, 'show'])
    ->middleware('guest')
    ->name('platform.login');

// Public, unauthenticated company profile. Rate limited because the consultation
// form writes a lead. See docs/IMPLEMENTATION_PLAN.md §6 Fase 4.3.
Route::get('p/{team}', PublicCompanyProfileController::class)->name('public.company-profile');

// Per-tenant SEO files (Fase 3, tugas 3.5.7 & 3.5.8). Registered on the tenant
// path because tenancy is path-based; a crawler only reads `/robots.txt` at the
// host root, so these become the authoritative files once domains exist.
Route::get('p/{team}/robots.txt', PublicRobotsController::class)->name('public.robots');
Route::get('p/{team}/sitemap.xml', PublicSitemapController::class)->name('public.sitemap');

// General contact form (F-7): always emails the owner, and only files a lead
// when the tenant's plan includes `lead_management`. Rate limited because it is
// the only unauthenticated write endpoint.
Route::post('p/{team}/contact', [PublicContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('public.contact.store');

// Uploaded portfolio images live on the private tenant disk. This narrow route
// exposes only the `portfolio` category of a visible tenant and only image MIME
// types, so one tenant's files never become a generic file proxy.
Route::get('media/tenants/{teamId}/portfolio/{file}', PublicTenantMediaController::class)
    ->whereNumber('teamId')
    ->where('file', '[A-Za-z0-9._-]+')
    ->name('public.tenant-media');

// Public payment, status, and receipt pages for a tenant's customer invoice
// (B-5 Lite, tugas 10 Des). The opaque token in the URL replaces login and
// tenant slug; drafts are not public.
Route::get('pay/{invoiceToken}', [PublicCustomerInvoiceController::class, 'show'])
    ->name('public.invoice.show');
Route::get('pay/{invoiceToken}/status', [PublicCustomerInvoiceController::class, 'status'])
    ->name('public.invoice.status');
Route::get('pay/{invoiceToken}/receipt', [PublicCustomerInvoiceController::class, 'receipt'])
    ->name('public.invoice.receipt');
Route::post('pay/{invoiceToken}/pay', [PublicCustomerInvoiceController::class, 'pay'])
    ->middleware('throttle:10,1')
    ->name('public.invoice.pay');

Route::prefix('{current_team}')
    ->middleware(['auth', 'verified', EnsureTeamMembership::class])
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        // Account & system preferences overview in the Alfatech shell.
        Route::get('settings', SettingsController::class)->name('settings.index');
        Route::put('settings/public-template', [SettingsController::class, 'updateTemplate'])->name('settings.public-template');
        Route::put('settings/google-analytics', [SettingsController::class, 'updateGoogleAnalytics'])->name('settings.google-analytics');
        // Tenant default language; members may still override it for themselves.
        Route::put('settings/locale', [SettingsController::class, 'updateLocale'])->name('settings.locale');
        // Industry preset: wording only (TBU C3).
        Route::put('settings/industry', [SettingsController::class, 'updateIndustry'])->name('settings.industry');

        // The tenant's own WhatsApp Business number (B-3). Configuration only;
        // sending is still gated by the `whatsapp_bot` entitlement.
        Route::get('settings/whatsapp', [WhatsAppSettingsController::class, 'edit'])->name('whatsapp.edit');
        Route::put('settings/whatsapp', [WhatsAppSettingsController::class, 'update'])->name('whatsapp.update');
        Route::delete('settings/whatsapp', [WhatsAppSettingsController::class, 'destroy'])->name('whatsapp.destroy');

        // "Paket saya" (B-2, tugas 26 Nov): what the tenant is on, what it gets, and
        // what it still owes. Reading is open to every member; paying is owner-only.
        Route::get('settings/billing', [TenantBillingController::class, 'show'])->name('billing.show');
        Route::post('settings/billing/invoices/{invoice}/pay', [TenantBillingController::class, 'pay'])->name('billing.pay');

        // The tenant's own team management, inside the tenant shell (PDR-04, PDR-07).
        Route::get('team', [TenantTeamController::class, 'index'])->name('team.index');
        Route::patch('team', [TenantTeamController::class, 'update'])->name('team.update');
        Route::patch('team/members/{user}', [TenantTeamController::class, 'updateMember'])->name('team.members.update');
        Route::delete('team/members/{user}', [TenantTeamController::class, 'destroyMember'])->name('team.members.destroy');
        Route::post('team/invitations', [TenantTeamController::class, 'storeInvitation'])->name('team.invitations.store');
        Route::delete('team/invitations/{invitation}', [TenantTeamController::class, 'destroyInvitation'])->name('team.invitations.destroy');

        Route::get('company-profile', [CompanyProfileController::class, 'edit'])->name('company-profile.edit');
        Route::put('company-profile', [CompanyProfileController::class, 'update'])->name('company-profile.update');

        // CRUD is modal-based, so no create/show/edit pages are needed. See ADR-12.
        Route::resource('projects', ProjectController::class)->except(['create', 'show', 'edit']);
        Route::resource('tasks', TaskController::class)->except(['create', 'show', 'edit']);
        Route::resource('leads', LeadController::class)->except(['create', 'show', 'edit']);
        Route::post('leads/{lead}/convert', [LeadController::class, 'convert'])->name('leads.convert');
        Route::resource('contents', ContentItemController::class)->except(['create', 'show', 'edit']);
        Route::resource('transactions', TransactionController::class)->except(['create', 'show', 'edit']);

        Route::resource('portfolio', PortfolioItemController::class)
            ->except(['create', 'show', 'edit'])
            ->parameters(['portfolio' => 'portfolioItem']);

        // Invoices the tenant issues to its own customers (B-5 Lite, tugas 07 Des).
        // Status changes are explicit actions; drafts alone can be edited or deleted.
        Route::resource('customer-invoices', CustomerInvoiceController::class)
            ->except(['create', 'show', 'edit'])
            ->parameters(['customer-invoices' => 'customerInvoice']);
        Route::post('customer-invoices/{customerInvoice}/issue', [CustomerInvoiceController::class, 'issue'])
            ->name('customer-invoices.issue');
        Route::post('customer-invoices/{customerInvoice}/pay', [CustomerInvoiceController::class, 'pay'])
            ->name('customer-invoices.pay');
        Route::post('customer-invoices/{customerInvoice}/mark-paid', [CustomerInvoiceController::class, 'markPaid'])
            ->name('customer-invoices.mark-paid');
        Route::post('customer-invoices/{customerInvoice}/cancel', [CustomerInvoiceController::class, 'cancel'])
            ->name('customer-invoices.cancel');
        Route::post('customer-invoices/{customerInvoice}/refund', [CustomerInvoiceController::class, 'refund'])
            ->name('customer-invoices.refund');

        Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
    });

Route::middleware(['auth'])->group(function () {
    Route::post('invitations/{invitation}/accept', [TeamInvitationController::class, 'accept'])->name('invitations.accept');
    Route::delete('invitations/{invitation}', [TeamInvitationController::class, 'decline'])->name('invitations.decline');
});

// Platform layer: cross-tenant administration, deliberately outside the tenant
// shell so it can never be confused with a tenant's own screens (PDR-03, PDR-04).
Route::prefix('platform')
    ->middleware(['auth', 'verified', EnsurePlatformAdmin::class])
    ->name('platform.')
    ->group(function () {
        Route::get('tenants', [PlatformTenantController::class, 'index'])->name('tenants.index');
        Route::post('tenants', [PlatformTenantController::class, 'store'])->name('tenants.store');
        Route::delete('tenants/{team}', [PlatformTenantController::class, 'destroy'])->name('tenants.destroy');
        Route::patch('tenants/{team}/public-page', [PlatformTenantController::class, 'updatePublicPage'])->name('tenants.public-page');
        Route::patch('tenants/{team}/suspension', [PlatformTenantController::class, 'updateSuspension'])->name('tenants.suspension');

        // Public landing page content. Prices stay in the plan catalogue below.
        Route::get('landing', [PlatformLandingController::class, 'edit'])->name('landing.edit');
        Route::put('landing', [PlatformLandingController::class, 'update'])->name('landing.update');

        // Plan catalogue (F-8). Commercial terms are editable; features and quotas
        // stay in config and are shown read-only (ADR-14, D-06).
        Route::get('plans', [PlanController::class, 'index'])->name('plans.index');
        Route::patch('plans/{plan}', [PlanController::class, 'update'])->name('plans.update');

        // One tenant's billing view and its add-ons (PDR-06).
        Route::get('tenants/{team}/billing', [PlatformTenantBillingController::class, 'show'])->name('tenants.billing');
        Route::post('tenants/{team}/addons', [PlatformTenantBillingController::class, 'storeAddon'])->name('tenants.addons.store');
        Route::delete('tenants/{team}/addons/{feature}', [PlatformTenantBillingController::class, 'destroyAddon'])->name('tenants.addons.destroy');
    });

require __DIR__.'/settings.php';
