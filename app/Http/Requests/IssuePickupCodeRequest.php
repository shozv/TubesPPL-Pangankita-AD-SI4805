<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class IssuePickupCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code_type') && is_string($this->input('code_type'))) {
            $normalized = strtolower(trim($this->input('code_type')));
            $this->merge([
                'code_type' => $normalized === '' ? null : $normalized,
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'code_type'  => ['nullable', 'string', 'in:' . Order::CODE_TYPE_QR . ',' . Order::CODE_TYPE_OTP],
            'regenerate' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code_type.in' => 'Tipe kode serah terima harus berupa qr atau otp.',
        ];
    }
}
