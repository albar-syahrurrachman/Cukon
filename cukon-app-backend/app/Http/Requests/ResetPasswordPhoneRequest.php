<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordPhoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('phone') && is_string($this->phone)) {
            $phone = preg_replace('/[\s\-\+\(\)]/', '', $this->phone);
            if (str_starts_with($phone, '08')) {
                $phone = '62'.substr($phone, 1);
            } elseif (str_starts_with($phone, '8')) {
                $phone = '62'.$phone;
            }
            $this->merge(['phone' => $phone]);
        }
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string'],
            'otp_code' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:8'],
            'password_confirmation' => ['required', 'same:password'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password_confirmation.same' => 'Konfirmasi kata sandi tidak cocok.',
            'otp_code.size' => 'Kode OTP harus 6 digit.',
        ];
    }
}