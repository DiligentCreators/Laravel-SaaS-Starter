<?php

namespace App\Models;

use App\Concerns\GeneratesUniqueTeamSlugs;
use App\Enums\TeamRole;
use App\Enums\TenantStatus;
use App\Enums\ThemeMode;
use App\Routing\ReservedSlugs;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Laravel\Cashier\Billable;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property bool $is_personal
 * @property bool $is_demo
 * @property TenantStatus $status
 * @property int|null $plan_id
 * @property string $timezone
 * @property string $locale
 * @property ThemeMode $theme_mode
 * @property array<string, mixed>|null $theme
 * @property string|null $logo_path
 * @property-read Plan|null $plan
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Collection<int, TeamInvitation> $invitations
 * @property-read Collection<int, Membership> $memberships
 * @property-read Collection<int, User> $members
 * @property-read int|null $members_count
 * @property-read Collection<int, TenantDomain> $domains
 * @property-read Collection<int, SupportRequest> $supportRequests
 */
#[Fillable(['name', 'slug', 'is_personal'])]
#[Hidden(['is_demo'])]
class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use Billable, GeneratesUniqueTeamSlugs, HasFactory, SoftDeletes;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
        'timezone' => 'UTC',
        'locale' => 'en',
        'is_demo' => false,
        'theme_mode' => 'inherit',
    ];

    /**
     * Bootstrap the model and its traits.
     */
    protected static function boot(): void
    {
        parent::boot();

        static::creating(function (Team $team) {
            if (empty($team->slug)) {
                $team->slug = static::generateUniqueTeamSlug($team->name);
            } elseif (app(ReservedSlugs::class)->isReservedForTenant((string) $team->slug)) {
                $team->slug = static::generateUniqueTeamSlug($team->slug);
            }
        });

        static::updating(function (Team $team) {
            if ($team->isDirty('name') && ! $team->isDirty('slug')) {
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
            ->withPivot(['role', 'status'])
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
     * Get all branches for this team.
     *
     * @return HasMany<Branch, $this>
     */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /**
     * Get the default branch for this team.
     */
    public function defaultBranch(): ?Branch
    {
        return $this->branches()->where('is_default', true)->first();
    }

    /**
     * Get the local plan assigned to this team.
     *
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Get the domains assigned to this team.
     *
     * @return HasMany<TenantDomain, $this>
     */
    public function domains(): HasMany
    {
        return $this->hasMany(TenantDomain::class);
    }

    /**
     * Get the support requests submitted for this team.
     *
     * @return HasMany<SupportRequest, $this>
     */
    public function supportRequests(): HasMany
    {
        return $this->hasMany(SupportRequest::class);
    }

    /**
     * Get the workspace mail settings for this team.
     *
     * @return HasMany<TeamMailSetting, $this>
     */
    public function mailSettings(): HasMany
    {
        return $this->hasMany(TeamMailSetting::class);
    }

    /**
     * Get the webhook endpoints for this team.
     *
     * @return HasMany<WorkspaceWebhook, $this>
     */
    public function webhooks(): HasMany
    {
        return $this->hasMany(WorkspaceWebhook::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_personal' => 'boolean',
            'is_demo' => 'boolean',
            'status' => TenantStatus::class,
            'theme_mode' => ThemeMode::class,
            'theme' => 'array',
        ];
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Determine whether members may use this team's application routes.
     */
    public function isActive(): bool
    {
        return $this->status->allowsTenantAccess();
    }
}
