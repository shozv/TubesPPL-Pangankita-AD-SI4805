<?php

namespace App\Http\Requests;

use App\Models\Dispute;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi keputusan moderasi dispute oleh Admin (PBI-12 / SKF-15).
 */
class ModerateDisputeRequest extends FormRequest
{
    public const DECISION_STATUSES = [
        Dispute::STATUS_RESOLVED,
        Dispute::STATUS_REJECTED,
    ];

    public const MIN_ADMIN_NOTE_LENGTH = 5;

    public const MAX_ADMIN_NOTE_LENGTH = 1000;

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('status') && is_string($this->input('status'))) {
            $this->merge([
                'status' => strtolower(trim($this->input('status'))),
            ]);
        }

        if ($this->has('admin_note') && is_string($this->input('admin_note'))) {
            $this->merge([
                'admin_note' => trim($this->input('admin_note')),
            ]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', 'in:'.implode(',', self::DECISION_STATUSES)],
            'admin_note' => [
                'required',
                'string',
                'min:'.self::MIN_ADMIN_NOTE_LENGTH,
                'max:'.self::MAX_ADMIN_NOTE_LENGTH,
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'status' => 'keputusan status dispute',
            'admin_note' => 'catatan keputusan admin',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'status.required' => 'Keputusan status dispute wajib dipilih.',
            'status.in' => 'Status keputusan dispute harus berupa resolved atau rejected.',
            'admin_note.required' => 'Catatan keputusan admin wajib diisi.',
            'admin_note.string' => 'Catatan keputusan admin harus berupa teks.',
            'admin_note.min' => 'Catatan keputusan admin minimal :min karakter.',
            'admin_note.max' => 'Catatan keputusan admin maksimal :max karakter.',
        ];
    }
}
