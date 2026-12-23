<?php

namespace App\Http\Requests\Auth;

use App\Enums\UserType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('university_id') && trim((string) $this->input('university_id')) === '') {
            $this->merge(['university_id' => null]);
        }
        if ($this->has('phone') && trim((string) $this->input('phone')) === '') {
            $this->merge(['phone' => null]);
        }
    }

    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'university_id' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('users', 'university_id')->ignore($userId),
            ],
            'user_type' => ['nullable', Rule::in(UserType::values())],
            'phone' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'university_id.unique' => 'University ID sudah digunakan oleh akun lain.',
        ];
    }
}
