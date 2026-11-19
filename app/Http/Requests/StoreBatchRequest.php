<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isMerchant();
    }

    public function rules(): array
    {
        $merchantId = $this->user()->merchant?->id;

        return [
            'product_id' => [
                'required',
                'integer',
                // Produk harus milik merchant yang sedang login, bukan produk toko lain.
                Rule::exists('products', 'id')->where('merchant_id', $merchantId),
            ],
            // Nomor batch dibuat BatchNumberService; lot_number dari request tidak divalidasi maupun dipakai.
            'manufacturer_lot' => ['nullable', 'string', 'max:50'],
            'qty_available' => ['required', 'numeric', 'gt:0'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'normal_price' => ['required', 'numeric', 'min:0'],
            'expiry_date' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => 'Produk wajib dipilih.',
            'product_id.exists' => 'Produk yang dipilih bukan milik toko ini.',
            'manufacturer_lot.max' => 'LOT produsen maksimal 50 karakter.',
            'qty_available.required' => 'Kuantitas wajib diisi.',
            'qty_available.gt' => 'Kuantitas harus lebih besar dari 0.',
            'cost_price.required' => 'Harga pokok wajib diisi.',
            'cost_price.min' => 'Harga pokok tidak boleh negatif.',
            'normal_price.required' => 'Harga jual normal wajib diisi.',
            'normal_price.min' => 'Harga jual normal tidak boleh negatif.',
            'expiry_date.required' => 'Tanggal kedaluwarsa wajib diisi.',
            'expiry_date.after_or_equal' => 'Tanggal kedaluwarsa tidak boleh tanggal yang sudah lewat.',
        ];
    }
}
