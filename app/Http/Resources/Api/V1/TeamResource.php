<?php

namespace App\Http\Resources\Api\V1;

use App\Enums\TeamRole;
use App\Models\Membership;
use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Team
 */
class TeamResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Membership|null $membership */
        $membership = $this->resource->relationLoaded('pivot')
            ? $this->resource->getRelation('pivot')
            : null;

        $role = $membership?->role;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'status' => $this->status->value,
            'role' => $role instanceof TeamRole ? $role->value : $role,
            'timezone' => $this->timezone,
            'locale' => $this->locale,
        ];
    }
}
