<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeamEntitlementResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'plan' => $this->resource['plan'],
            'seats' => $this->resource['seats'],
            'seat_limit' => $this->resource['seat_limit'],
            'branches' => $this->resource['branches'],
            'branch_limit' => $this->resource['branch_limit'],
        ];
    }
}
