<?php

namespace App\Http\Requests;

use App\Services\HandoverService;
use Illuminate\Foundation\Http\FormRequest;

class VerifyHandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMerchant() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('pickup_code') && is_string($this->input('pickup_code'))) {
            $this->merge([
                'pickup_code' => HandoverService::normalizePickupCode($this->input('pickup_code')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'pickup_code' => ['required', 'string', 'max:64'],
            'order_id'    => ['nullable', 'integer', 'exists:orders,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'pickup_code.required' => 'Kode QR atau OTP wajib diisi untuk memvalidasi serah terima.',
            'pickup_code.max'      => 'Kode serah terima maksimal 64 karakter.',
            'order_id.exists'      => 'Pesanan yang dipilih tidak ditemukan.',
        ];
    }
}
