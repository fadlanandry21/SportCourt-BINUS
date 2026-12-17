<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FacilityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'location' => $this->location,
            'description' => $this->description,
            'is_active' => $this->is_active,
            'sports' => SportResource::collection($this->whenLoaded('sports')),
            'operating_hours' => OperatingHourResource::collection($this->whenLoaded('operatingHours')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
