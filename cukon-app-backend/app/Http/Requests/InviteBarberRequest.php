<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InviteBarberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^628\d{8,12}$/', 'unique:users,phone'],
            'email' => ['nullable', 'email', 'unique:users,email'],
            'platform_fee_rate' => ['nullable', 'numeric', 'min:0', 'max:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Format nomor HP tidak valid. Gunakan format 628xxx.',
        ];
    }
}
