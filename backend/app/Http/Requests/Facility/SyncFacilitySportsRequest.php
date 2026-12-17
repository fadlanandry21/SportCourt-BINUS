<?php

namespace App\Http\Requests\Facility;

use Illuminate\Foundation\Http\FormRequest;

class SyncFacilitySportsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isFacilitator() ?? false;
    }

    public function rules(): array
    {
        return [
            'sport_ids' => ['required', 'array', 'min:1'],
            'sport_ids.*' => ['integer', 'exists:sports,id'],
        ];
    }
}
