<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $slot = $this->whenLoaded('slot');
        $canCancel = $viewer
            && $viewer->isUser()
            && $this->user_id === $viewer->id
            && $this->status->isActive()
            && $this->slot
            && now()->lt($this->slot->startDateTime());

        return [
            'id' => $this->id,
            'booking_code' => $this->booking_code,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'notes' => $this->notes,
            'rejection_reason' => $this->rejection_reason,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'can_cancel' => $canCancel,
            'user' => new UserResource($this->whenLoaded('user')),
            'facility' => new FacilityResource($this->whenLoaded('facility')),
            'sport' => new SportResource($this->whenLoaded('sport')),
            'slot' => $this->whenLoaded('slot', fn () => [
                'id' => $this->slot->id,
                'slot_date' => $this->slot->slot_date->format('Y-m-d'),
                'start_time' => substr((string) $this->slot->start_time, 0, 5),
                'end_time' => substr((string) $this->slot->end_time, 0, 5),
                'status' => $this->slot->status->value,
            ]),
            'reviewer' => $this->whenLoaded('reviewer', fn () => $this->reviewer ? [
                'id' => $this->reviewer->id,
                'name' => $this->reviewer->name,
                'university_id' => $this->reviewer->university_id,
            ] : null),
            'status_histories' => ReservationStatusHistoryResource::collection($this->whenLoaded('statusHistories')),
        ];
    }
}
