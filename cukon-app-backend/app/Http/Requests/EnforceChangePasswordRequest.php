<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EnforceChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['nullable', 'string'],
            'phone' => ['nullable', 'string'],
            'identifier' => ['nullable', 'string'],
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ];
    }
}
