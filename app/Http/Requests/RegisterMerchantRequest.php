<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * PBI-13 — pendaftaran merchant. Dokumen: PDF/JPG maksimal 5 MB (sesuai mockup).
 */
class RegisterMerchantRequest extends FormRequest
{
    public const BUSINESS_CATEGORIES = [
        'Toko kelontong',
        'Minimarket lokal',
        'UMKM olahan pangan',
        'Bakery',
    ];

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

            'store_name' => ['required', 'string', 'max:255'],
            'business_category' => ['required', 'string', 'in:'.implode(',', self::BUSINESS_CATEGORIES)],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:255'],
            'operating_hours' => ['nullable', 'string', 'max:100'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],

            'legal_doc' => ['required', 'file', 'mimes:pdf,jpg,jpeg', 'max:5120'],
            'store_photo' => ['nullable', 'file', 'mimes:jpg,jpeg', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nama penanggung jawab',
            'phone' => 'nomor WhatsApp',
            'password' => 'kata sandi',
            'store_name' => 'nama usaha',
            'business_category' => 'kategori usaha',
            'address' => 'alamat lengkap',
            'city' => 'kota/kabupaten',
            'district' => 'kecamatan',
            'operating_hours' => 'jam operasional',
            'legal_doc' => 'dokumen legalitas',
            'store_photo' => 'foto toko',
        ];
    }

    /**
     * Pesan validasi berbahasa Indonesia (APP_LOCALE masih 'en' dan belum ada berkas lang/id).
     * Hanya teks pesan; aturan di rules() tidak berubah.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'email' => 'Format email belum benar, contoh: nama@contoh.com.',
            'email.unique' => 'Email ini sudah terdaftar. Masuk dengan email tersebut atau pakai email lain.',
            'password.confirmed' => 'Ulangi kata sandi belum sama.',
            'password.min' => 'Kata sandi minimal :min karakter.',
            'numeric' => 'Kolom :attribute harus berupa angka.',
            'between.numeric' => 'Kolom :attribute harus di antara :min dan :max.',
            'in' => 'Pilihan :attribute tidak valid.',
            'max.string' => 'Kolom :attribute maksimal :max karakter.',
            'legal_doc.mimes' => 'Dokumen legalitas harus PDF atau JPG.',
            'store_photo.mimes' => 'Foto toko harus JPG.',
            'legal_doc.max' => 'Dokumen legalitas maksimal 5 MB.',
            'store_photo.max' => 'Foto toko maksimal 5 MB.',
            'file' => 'Kolom :attribute harus berupa berkas.',
            'uploaded' => 'Berkas :attribute gagal diunggah. Coba lagi dengan ukuran di bawah 5 MB.',
        ];
    }
}
