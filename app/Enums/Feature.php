<?php

namespace App\Enums;

/**
 * Product features that a plan (or an add-on) can grant.
 *
 * Source of truth for the contents of each plan: docs/IMPLEMENTATION_PLAN.md
 * §B.4.1. The plan → feature mapping lives in `config/plans.php`.
 *
 * Adding a case here only registers the NAME of a feature. It does not mean the
 * feature exists, is usable, or may be advertised — implementation status is
 * tracked in §B.4.1 and in docs/implementation/phase-04-plan-dan-entitlement.md.
 * A case with no code behind it simply never blocks anything when checked.
 *
 * "SSL" and "prioritas support" from §B.4.1 are deliberately absent: both are
 * service commitments, not application capabilities, so nothing in the codebase
 * can (or should) gate them.
 */
enum Feature: string
{
    // Included in every plan (Basic and above).
    case CompanyProfile = 'company_profile';
    case TemplateSelection = 'template_selection';
    case Subdomain = 'subdomain';
    case SeoBasic = 'seo_basic';
    case GoogleAnalytics = 'google_analytics';
    case FileUpload = 'file_upload';
    case ContactForm = 'contact_form';

    // Plus and above.
    case CustomDomain = 'custom_domain';
    case WhatsAppBot = 'whatsapp_bot';
    case PaymentGateway = 'payment_gateway';
    case FormBuilder = 'form_builder';
    case EmailAutomation = 'email_automation';
    case GoogleSheetSync = 'google_sheet_sync';
    case LeadManagement = 'lead_management';

    // Pro only (also purchasable as add-ons — see §B.4.2).
    case ProjectManagement = 'project_management';
    case TaskManagement = 'task_management';
    case ContentPlanner = 'content_planner';
    case Finance = 'finance';
    case SeoAdvanced = 'seo_advanced';
    case ContentAi = 'content_ai';
    case AdvancedAutomation = 'advanced_automation';
    case RoleManagement = 'role_management';

    /**
     * Get the display label for the feature.
     */
    public function label(): string
    {
        return match ($this) {
            self::CompanyProfile => __('CMS (profile & showcase)'),
            self::TemplateSelection => __('Ready-made templates'),
            self::Subdomain => __('Subdomain (coming soon)'),
            self::SeoBasic => __('Basic SEO'),
            self::GoogleAnalytics => __('Google Analytics'),
            self::FileUpload => __('Image & file upload'),
            self::ContactForm => __('Public contact form'),
            self::CustomDomain => __('Custom domain'),
            self::WhatsAppBot => __('WhatsApp bot'),
            self::PaymentGateway => __('Payment gateway'),
            self::FormBuilder => __('Form builder'),
            self::EmailAutomation => __('Email automation'),
            self::GoogleSheetSync => __('Google Sheet sync'),
            self::LeadManagement => __('Lead management'),
            self::ProjectManagement => __('Project management'),
            self::TaskManagement => __('Task management'),
            self::ContentPlanner => __('Content planner'),
            self::Finance => __('Finance'),
            self::SeoAdvanced => __('Advanced SEO'),
            self::ContentAi => __('Content AI'),
            self::AdvancedAutomation => __('Advanced automation'),
            self::RoleManagement => __('Role management'),
        };
    }

    /**
     * Get all the feature values.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
