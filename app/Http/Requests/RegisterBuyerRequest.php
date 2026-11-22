<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Autentikasi multi-peran (UC-01) — pendaftaran pembeli.
 * Peran tidak diterima dari form; controller selalu menetapkan buyer.
 */
class RegisterBuyerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nama lengkap',
            'phone' => 'nomor WhatsApp',
            'password' => 'kata sandi',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'email' => 'Format email belum benar, contoh: nama@contoh.com.',
            'email.unique' => 'Email ini sudah terdaftar. Masuk dengan email tersebut atau pakai email lain.',
            'password.confirmed' => 'Ulangi kata sandi belum sama.',
            'password.min' => 'Kata sandi minimal :min karakter.',
            'max.string' => 'Kolom :attribute maksimal :max karakter.',
        ];
    }
}
