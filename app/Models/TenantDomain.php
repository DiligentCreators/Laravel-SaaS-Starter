<?php

namespace App\Models;

use App\Concerns\BelongsToTenant;
use App\Enums\TenantDomainType;
use Database\Factories\TenantDomainFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $team_id
 * @property string $hostname
 * @property TenantDomainType $type
 * @property string $verification_token
 * @property Carbon|null $verified_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Team $team
 */
#[Fillable(['team_id', 'hostname', 'type', 'verification_token', 'verified_at'])]
#[Hidden(['verification_token'])]
class TenantDomain extends Model
{
    /** @use HasFactory<TenantDomainFactory> */
    use BelongsToTenant, HasFactory;

    /**
     * Get the team that owns the domain.
     *
     * @return BelongsTo<Team, $this>
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Determine whether the domain has been verified.
     */
    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }

    /**
     * Get the DNS TXT host that must contain the verification value.
     */
    public function verificationHost(): string
    {
        return config('product.domains.verification_prefix').'.'.$this->hostname;
    }

    /**
     * Get the DNS TXT value that proves ownership.
     */
    public function verificationValue(): string
    {
        return 'dc-verify='.$this->verification_token;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TenantDomainType::class,
            'verified_at' => 'datetime',
        ];
    }
}
