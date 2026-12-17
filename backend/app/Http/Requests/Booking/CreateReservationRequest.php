<?php

namespace App\Http\Requests\Booking;

use Illuminate\Foundation\Http\FormRequest;

class CreateReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', \App\Models\Reservation::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'facility_id' => ['required', 'integer', 'exists:facilities,id'],
            'sport_id' => ['required', 'integer', 'exists:sports,id'],
            'facility_slot_id' => ['required', 'integer', 'exists:facility_slots,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
