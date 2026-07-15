<?php

namespace App\Http\Resources;

use App\Services\PointsService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'points' => $this->points,
            'current_badge' => $this->current_badge,
            // Resolved via the container rather than injected: JsonResource
            // collections are instantiated by Laravel internally (via
            // ::collection()), not through the service container.
            'next_badge' => app(PointsService::class)->nextBadge($this->resource),
        ];
    }
}
