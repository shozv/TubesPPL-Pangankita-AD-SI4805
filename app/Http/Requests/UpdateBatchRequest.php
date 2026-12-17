<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isMerchant();
    }

    public function rules(): array
    {
        // Batch yang sudah kedaluwarsa: tanggal dikunci (koreksi hanya lewat persetujuan Admin),
        // supaya batch expired tidak bisa aktif kembali lewat form merchant.
        $batch = $this->route('batch');
        $expiryRules = ['required', 'date'];
        if ($batch !== null && $batch->isExpired()) {
            $expiryRules[] = Rule::in([$batch->expiry_date->toDateString()]);
        } else {
            $expiryRules[] = 'after_or_equal:today';
        }

        return [
            // Nomor batch tetap sejak dibuat (TD-09), jadi tidak termasuk isian form.
            'manufacturer_lot' => ['nullable', 'string', 'max:50'],
            'qty_available' => ['required', 'numeric', 'min:0'],
            // Stok saat form dibuka; dipakai untuk mendeteksi stok yang sudah berubah.
            'qty_awal' => ['nullable', 'numeric'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'normal_price' => ['required', 'numeric', 'min:0'],
            'expiry_date' => $expiryRules,
        ];
    }

    public function messages(): array
    {
        return [
            'manufacturer_lot.max' => 'LOT produsen maksimal 50 karakter.',
            'qty_available.required' => 'Kuantitas wajib diisi.',
            'qty_available.min' => 'Kuantitas tidak boleh negatif.',
            'cost_price.required' => 'Harga pokok wajib diisi.',
            'cost_price.min' => 'Harga pokok tidak boleh negatif.',
            'normal_price.required' => 'Harga jual normal wajib diisi.',
            'normal_price.min' => 'Harga jual normal tidak boleh negatif.',
            'expiry_date.required' => 'Tanggal kedaluwarsa wajib diisi.',
            'expiry_date.in' => 'Tanggal kedaluwarsa batch yang sudah expired tidak dapat diubah. Ajukan koreksi ke Admin.',
            'expiry_date.after_or_equal' => 'Tanggal kedaluwarsa tidak boleh tanggal yang sudah lewat.',
        ];
    }
}
