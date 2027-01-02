<?php

namespace App\Enums;

/**
 * The kind of entity an activity log entry refers to.
 */
enum ActivityEntityType: string
{
    case Project = 'project';
    case Lead = 'lead';
    case Content = 'content';
    case Transaction = 'transaction';
    case Task = 'task';
    case Portfolio = 'portfolio';
    case CompanyProfile = 'company_profile';
    case Team = 'team';
    case CustomerInvoice = 'customer_invoice';

    /**
     * Get the display label for the entity type.
     */
    public function label(): string
    {
        return match ($this) {
            self::Project => __('Project'),
            self::Lead => __('Lead'),
            self::Content => __('Content'),
            self::Transaction => __('Transaction'),
            self::Task => __('Task'),
            self::Portfolio => __('Portfolio'),
            self::CompanyProfile => __('Company profile'),
            self::Team => __('Team'),
            self::CustomerInvoice => __('Invoice'),
        };
    }

    /**
     * Get all the entity type values.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
