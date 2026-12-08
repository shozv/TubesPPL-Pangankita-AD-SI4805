<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Filter periode laporan (PBI-14): satu bulan, format YYYY-MM. Kosong = bulan berjalan.
 */
class ReportPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'bulan' => ['nullable', 'date_format:Y-m'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'bulan.date_format' => 'Periode harus berformat tahun-bulan, misalnya 2026-11.',
        ];
    }
}
