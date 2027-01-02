<?php

namespace App\Http\Resources;

use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Trip */
class TripResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'origin' => $this->origin,
            'destination' => $this->destination,
            'departs_at' => $this->departs_at->toIso8601String(),
            'arrives_at' => $this->arrives_at->toIso8601String(),
            'price_cents' => $this->price_cents,
            // Only included when the query has counted the seats.
            'available_seats' => $this->whenCounted('available_seats', fn ($count) => (int) $count),
        ];
    }
}
