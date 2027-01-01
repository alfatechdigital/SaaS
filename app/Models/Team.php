<?php

namespace App\Models;

use App\Concerns\GeneratesUniqueTeamSlugs;
use App\Data\WhatsAppCredentials;
use App\Enums\Feature;
use App\Enums\PublicTemplate;
use App\Enums\TeamRole;
use App\Support\Entitlements;
use App\Support\GoogleAnalytics;
use Carbon\CarbonImmutable;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property bool $public_page_enabled
 * @property Carbon|null $suspended_at
 * @property array<string, mixed>|null $settings
 * @property string|null $whatsapp_phone_number_id
 * @property string|null $whatsapp_business_account_id
 * @property string|null $whatsapp_access_token
 * @property CarbonImmutable|null $whatsapp_connected_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, TeamInvitation> $invitations
 * @property-read Collection<int, Membership> $memberships
 * @property-read Collection<int, User> $members
 * @property-read CompanyProfile|null $companyProfile
 * @property-read Collection<int, Project> $projects
 * @property-read Collection<int, Task> $tasks
 * @property-read Collection<int, Lead> $leads
 * @property-read Collection<int, ContentItem> $contentItems
 * @property-read Collection<int, Transaction> $transactions
 * @property-read Collection<int, PortfolioItem> $portfolioItems
 * @property-read Collection<int, ActivityLog> $activityLogs
 * @property-read Collection<int, CustomerInvoice> $customerInvoices
 * @property-read Collection<int, WhatsAppMessage> $whatsappMessages
 * @property-read Collection<int, WhatsAppConversation> $whatsappConversations
 * @property-read Collection<int, UsageCounter> $usageCounters
 * @property-read Collection<int, Subscription> $subscriptions
 * @property-read Subscription|null $currentSubscription
 */
#[Fillable(['name', 'slug', 'public_page_enabled', 'suspended_at', 'settings'])]
#[Hidden(['whatsapp_access_token'])]
class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use GeneratesUniqueTeamSlugs, HasFactory, SoftDeletes;

    /**
     * Bootstrap the model and its traits.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Team $team) {
            if (empty($team->slug)) {
                $team->slug = static::generateUniqueTeamSlug($team->name);
            }
        });

        static::updating(function (Team $team) {
            if ($team->isDirty('name')) {
                $team->slug = static::generateUniqueTeamSlug($team->name, $team->id);
            }
        });
    }

    /**
     * Get the team owner.
     */
    public function owner(): ?Model
    {
        return $this->members()
            ->wherePivot('role', TeamRole::Owner->value)
            ->first();
    }

    /**
     * Get all members of this team.
     *
     * @return BelongsToMany<User, $this, Membership, 'pivot'>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_members', 'team_id', 'user_id')
            ->using(Membership::class)
            ->withPivot(['role'])
            ->withTimestamps();
    }

    /**
     * Get all memberships for this team.
     *
     * @return HasMany<Membership, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * Get all invitations for this team.
     *
     * @return HasMany<TeamInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(TeamInvitation::class);
    }

    /**
     * Get the company profile of this team.
     *
     * @return HasOne<CompanyProfile, $this>
     */
    public function companyProfile(): HasOne
    {
        return $this->hasOne(CompanyProfile::class);
    }

    /**
     * Get all projects for this team.
     *
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * Get all tasks for this team.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Get all leads for this team.
     *
     * @return HasMany<Lead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    /**
     * Get all content items for this team.
     *
     * @return HasMany<ContentItem, $this>
     */
    public function contentItems(): HasMany
    {
        return $this->hasMany(ContentItem::class);
    }

    /**
     * Get all transactions for this team.
     *
     * @return HasMany<Transaction, $this>
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Get all portfolio items for this team.
     *
     * @return HasMany<PortfolioItem, $this>
     */
    public function portfolioItems(): HasMany
    {
        return $this->hasMany(PortfolioItem::class);
    }

    /**
     * Get all activity logs for this team.
     *
     * @return HasMany<ActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Invoices this tenant issues to its own customers (B-5 Lite, tugas 07 Des).
     *
     * @return HasMany<CustomerInvoice, $this>
     */
    public function customerInvoices(): HasMany
    {
        return $this->hasMany(CustomerInvoice::class);
    }

    /**
     * Whether this tenant may use the given feature.
     *
     * The single entry point for entitlement checks (Fase 4, tugas 4.3.2). It
     * asks {@see Entitlements}, which unions the plan with active add-ons — never
     * compare plan names at a callsite, because moving a feature between plans
     * must not require a code change.
     *
     * Entitlement is a *capability* question, not a *permission* one: "does this
     * plan include lead management?" vs "may this member manage leads?" (the
     * latter is {@see User::hasTeamPermission()}). Backend callsites need both.
     */
    public function can(Feature $feature): bool
    {
        return app(Entitlements::class)->can($this, $feature);
    }

    /**
     * Every feature this tenant may use, as enum values (`lead_management`, …).
     *
     * Shape is ready for the Inertia `features` prop (Fase 4, tugas 4.4.1).
     *
     * @return array<int, string>
     */
    public function features(): array
    {
        return app(Entitlements::class)->features($this);
    }

    /**
     * Store the credentials of the tenant's own WhatsApp Business number.
     *
     * Deliberately a method rather than mass assignment: the columns are not
     * fillable, so no request payload can point a tenant at someone else's number
     * or token. The token is encrypted by the model cast.
     */
    public function connectWhatsApp(string $phoneNumberId, string $accessToken, ?string $businessAccountId = null): void
    {
        $this->whatsapp_phone_number_id = $phoneNumberId;
        $this->whatsapp_access_token = $accessToken;
        $this->whatsapp_business_account_id = $businessAccountId;
        $this->whatsapp_connected_at = now();

        $this->save();
    }

    /**
     * Forget the tenant's WhatsApp credentials.
     *
     * The token is wiped, not merely flagged unused: leaving a live secret in the
     * row after a tenant disconnects would be a leak waiting for a backup.
     */
    public function disconnectWhatsApp(): void
    {
        $this->whatsapp_phone_number_id = null;
        $this->whatsapp_access_token = null;
        $this->whatsapp_business_account_id = null;
        $this->whatsapp_connected_at = null;

        $this->save();
    }

    /**
     * Whether this tenant may send messages through its own WhatsApp number.
     */
    public function isWhatsAppConnected(): bool
    {
        return $this->whatsappCredentials() !== null;
    }

    /**
     * The credentials to send with, or `null` when no number is connected.
     *
     * Never hand the raw columns to a driver: this is the one place that decides
     * what "connected" means.
     */
    public function whatsappCredentials(): ?WhatsAppCredentials
    {
        $phoneNumberId = $this->whatsapp_phone_number_id;
        $accessToken = $this->whatsapp_access_token;

        if ($phoneNumberId === null || $phoneNumberId === '' || $accessToken === null || $accessToken === '') {
            return null;
        }

        return new WhatsAppCredentials(
            phoneNumberId: $phoneNumberId,
            accessToken: $accessToken,
            businessAccountId: $this->whatsapp_business_account_id,
        );
    }

    /**
     * Get all WhatsApp messages of this team.
     *
     * @return HasMany<WhatsAppMessage, $this>
     */
    public function whatsappMessages(): HasMany
    {
        return $this->hasMany(WhatsAppMessage::class);
    }

    /**
     * Get all WhatsApp conversations of this team.
     *
     * @return HasMany<WhatsAppConversation, $this>
     */
    public function whatsappConversations(): HasMany
    {
        return $this->hasMany(WhatsAppConversation::class);
    }

    /**
     * A numeric limit of this tenant's current plan, or `null` when the metric is
     * not defined for it.
     *
     * For quota checks that must read the plan's number without enforcing it —
     * see {@see Entitlements::limit()}.
     */
    public function planLimit(string $metric): ?int
    {
        return app(Entitlements::class)->limit($this, $metric);
    }

    /**
     * The usage counters of this team, one row per metric per period.
     *
     * @return HasMany<UsageCounter, $this>
     */
    public function usageCounters(): HasMany
    {
        return $this->hasMany(UsageCounter::class);
    }

    /**
     * The features this tenant bought separately from its plan (PDR-06).
     *
     * Read through {@see Entitlements}; the relation exists so a row
     * can be created without making `team_id` mass-assignable.
     *
     * @return HasMany<TenantAddon, $this>
     */
    public function tenantAddons(): HasMany
    {
        return $this->hasMany(TenantAddon::class);
    }

    /**
     * Every subscription this tenant has had (B-2).
     *
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * The subscription currently in force, or `null` when the tenant has none.
     *
     * "Current" is `ended_at IS NULL`, not a status: a subscription canceled to
     * end at period close is still current (B.4.3). The database allows at most
     * one such row, so this never has to choose between two.
     *
     * @return HasOne<Subscription, $this>
     */
    public function currentSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->whereNull('ended_at');
    }

    /**
     * The visual template chosen for the public page, defaulting to Klasik.
     *
     * Stored in `teams.settings` (no migration): a template is a preference, not a
     * domain record, and an unknown or stale value must never break the page.
     */
    public function publicTemplate(): PublicTemplate
    {
        $value = $this->setting('public_template');

        return is_string($value)
            ? (PublicTemplate::tryFrom($value) ?? PublicTemplate::Klasik)
            : PublicTemplate::Klasik;
    }

    /**
     * The tenant's own GA4 measurement ID, or `null` when there is none to use.
     *
     * The plan gate is re-checked here rather than at the call site: an ID stored
     * while the tenant's plan included `google_analytics` must stop being
     * rendered the moment the tenant loses the feature, without anyone having to
     * remember to clear the setting.
     */
    public function googleAnalyticsId(): ?string
    {
        if (! $this->can(Feature::GoogleAnalytics)) {
            return null;
        }

        $value = $this->setting('google_analytics_id');

        return GoogleAnalytics::isValidMeasurementId($value) ? $value : null;
    }

    /**
     * Whether the platform operator has suspended this tenant.
     *
     * Suspension blocks the tenant shell and the public page, but deletes
     * nothing (Fase 2, tugas 2.3).
     */
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /**
     * Whether the tenant's public page may be served — and therefore indexed.
     *
     * Two different mechanisms hide a tenant's public page: platform moderation
     * (`public_page_enabled`) and suspension (tugas 2.3). Search engines must see
     * the same answer for both, so the page, its `robots.txt` and its
     * `sitemap.xml` all ask this one question instead of re-deriving it.
     */
    public function isPublicPageVisible(): bool
    {
        return $this->public_page_enabled && ! $this->isSuspended();
    }

    /**
     * Read one of the tenant's preferences.
     *
     * Callers never touch the raw `settings` JSON, so a tenant without any stored
     * preference looks the same as one that stored the default value. Resolution
     * order: the stored value, then the given default, then
     * `config('tenancy.defaults.{key}')`.
     *
     * @see \docs\implementation\phase-02-tenant-context.md tugas 2.5.2, 2.5.3
     */
    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings, $key) ?? $default ?? config("tenancy.defaults.{$key}");
    }

    /**
     * Store one preference and persist it immediately.
     *
     * The write side of {@see setting()}, for the same reason: no caller should
     * have to know that preferences happen to live in one JSON column.
     */
    public function setSetting(string $key, mixed $value): void
    {
        $this->settings = [...($this->settings ?? []), $key => $value];

        $this->save();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'public_page_enabled' => 'boolean',
            'suspended_at' => 'datetime',
            'settings' => 'array',
            'whatsapp_access_token' => 'encrypted',
            'whatsapp_connected_at' => 'datetime',
        ];
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
