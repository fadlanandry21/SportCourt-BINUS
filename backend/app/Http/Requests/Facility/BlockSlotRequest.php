<?php

namespace App\Http\Requests\Facility;

use Illuminate\Foundation\Http\FormRequest;

class BlockSlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isFacilitator() ?? false;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }
}
