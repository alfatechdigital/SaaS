<?php

namespace App\Enums;

use App\Models\PlatformAuditLog;

/**
 * The platform-layer actions recorded in `platform_audit_logs`.
 *
 * The stored values are stable strings rather than enum case names: an audit
 * trail is read years later, and operators filter the log by these values.
 *
 * @see PlatformAuditLog
 * @see \docs\implementation\phase-02-tenant-context.md tugas 2.4
 */
enum PlatformAuditAction: string
{
    case TenantCreated = 'tenant.created';
    case TenantDeleted = 'tenant.deleted';
    case TenantSuspended = 'tenant.suspended';
    case TenantActivated = 'tenant.activated';
    case PublicPageEnabled = 'tenant.public_page.enabled';
    case PublicPageDisabled = 'tenant.public_page.disabled';
    case PlanUpdated = 'plan.updated';
    case AddonGranted = 'tenant.addon.granted';
    case AddonRevoked = 'tenant.addon.revoked';
    case LandingUpdated = 'landing.updated';

    /**
     * Get the display label for the action.
     */
    public function label(): string
    {
        return match ($this) {
            self::TenantCreated => __('Tenant created'),
            self::TenantDeleted => __('Tenant deleted'),
            self::TenantSuspended => __('Tenant suspended'),
            self::TenantActivated => __('Tenant reactivated'),
            self::PublicPageEnabled => __('Public page enabled'),
            self::PublicPageDisabled => __('Public page disabled'),
            self::PlanUpdated => __('Plan updated'),
            self::AddonGranted => __('Add-on granted'),
            self::AddonRevoked => __('Add-on revoked'),
            self::LandingUpdated => __('Landing page updated'),
        };
    }
}
