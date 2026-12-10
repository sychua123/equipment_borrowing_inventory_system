<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => User::formatMalaysianPhone($this->input('phone')),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:13', 'regex:' . User::PHONE_REGEX],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Phone number must start with 01 and follow the format 011-2345 2698 or 016-247 1782.',
        ];
    }
}