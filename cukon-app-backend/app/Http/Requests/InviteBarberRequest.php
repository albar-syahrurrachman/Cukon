<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InviteBarberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $phone = preg_replace('/[\s-]+/', '', (string) $this->input('phone', ''));

        if (str_starts_with($phone, '08')) {
            $phone = '628'.substr($phone, 2);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '628'.substr($phone, 1);
        }

        $email = $this->input('email');

        $this->merge([
            'phone' => $phone,
            'email' => $email === '' ? null : $email,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^628\d{8,12}$/', 'unique:users,phone'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:6'],
            'platform_fee_rate' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'must_change_password' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'phone.required' => 'Nomor HP wajib diisi.',
            'phone.regex' => 'Format nomor HP tidak valid. Gunakan format 628xxx.',
            'phone.unique' => 'Nomor HP sudah terdaftar. Silakan gunakan nomor lain.',
            'email.unique' => 'Email sudah terdaftar. Silakan gunakan email lain.',
            'password.min' => 'Password awal minimal 6 karakter.',
        ];
    }
}
