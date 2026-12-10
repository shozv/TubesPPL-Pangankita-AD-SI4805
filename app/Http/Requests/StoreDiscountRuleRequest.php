<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreDiscountRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check() && auth()->user()->role === User::ROLE_MERCHANT;
    }

    public function rules(): array
    {
        return [
            'min_days' => ['required', 'integer', 'min:0'],
            'max_days' => ['required', 'integer', 'gte:min_days'],
            'discount_pct' => ['required', 'numeric', 'min:1', 'max:100'],
            'min_price_floor' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'min_days.required' => 'Batas hari minimal wajib diisi.',
            'min_days.integer' => 'Batas hari minimal harus berupa bilangan bulat.',
            'min_days.min' => 'Batas hari minimal tidak boleh kurang dari 0 hari.',
            'max_days.required' => 'Batas hari maksimal wajib diisi.',
            'max_days.integer' => 'Batas hari maksimal harus berupa bilangan bulat.',
            'max_days.gte' => 'Batas hari maksimal (max_days) harus lebih besar atau sama dengan batas hari minimal (min_days).',
            'discount_pct.required' => 'Persentase diskon wajib diisi.',
            'discount_pct.numeric' => 'Persentase diskon harus berupa angka.',
            'discount_pct.min' => 'Persentase diskon minimal 1%.',
            'discount_pct.max' => 'Persentase diskon maksimal 100%.',
            'min_price_floor.numeric' => 'Harga dasar terendah (floor) harus berupa angka.',
            'min_price_floor.min' => 'Harga dasar terendah (floor) tidak boleh bernilai negatif.',
        ];
    }
}

