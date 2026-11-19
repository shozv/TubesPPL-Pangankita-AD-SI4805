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
        $batchId = $this->route('batch')?->id;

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
            'lot_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('batches', 'lot_number')
                    ->where(fn ($query) => $query->where('product_id', $this->route('batch')?->product_id))
                    ->ignore($batchId),
            ],
            'qty_available' => ['required', 'numeric', 'min:0'],
            'cost_price' => ['required', 'numeric', 'min:0'],
            'normal_price' => ['required', 'numeric', 'min:0'],
            'expiry_date' => $expiryRules,
        ];
    }

    public function messages(): array
    {
        return [
            'lot_number.required' => 'Nomor lot wajib diisi.',
            'lot_number.unique' => 'Nomor lot itu sudah dipakai untuk produk yang sama.',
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
