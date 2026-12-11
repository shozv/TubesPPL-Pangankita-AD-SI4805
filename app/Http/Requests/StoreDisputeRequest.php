<?php

namespace App\Http\Requests;

use App\Exceptions\ReviewDisputeException;
use App\Models\Order;
use App\Services\ReviewDisputeEligibilityService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validasi input dan kelayakan pengajuan dispute/komplain pembeli (PBI-12 / SKF-15).
 */
class StoreDisputeRequest extends FormRequest
{
    public const MAX_REASON_LENGTH = 255;

    public const MAX_DESCRIPTION_LENGTH = 2000;

    public const MAX_EVIDENCE_KB = 5120;

    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        $order = $this->route('order');
        if ($order instanceof Order) {
            return $order->isOwnedBy($user);
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('reason') && is_string($this->input('reason'))) {
            $this->merge([
                'reason' => trim($this->input('reason')),
            ]);
        }

        if ($this->has('description') && is_string($this->input('description'))) {
            $trimmed = trim($this->input('description'));
            $this->merge([
                'description' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:'.self::MAX_REASON_LENGTH],
            'description' => ['nullable', 'string', 'max:'.self::MAX_DESCRIPTION_LENGTH],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_EVIDENCE_KB],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $order = $this->route('order');
                $user = $this->user();

                if (! $order instanceof Order || $user === null) {
                    return;
                }

                try {
                    app(ReviewDisputeEligibilityService::class)->ensureCanDispute($order, $user);
                } catch (ReviewDisputeException $e) {
                    $validator->errors()->add('order', $e->getMessage());
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'reason' => 'alasan dispute',
            'description' => 'deskripsi masalah',
            'evidence' => 'bukti foto',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan pengajuan dispute wajib diisi.',
            'reason.string' => 'Alasan pengajuan dispute harus berupa teks.',
            'reason.max' => 'Alasan pengajuan dispute maksimal :max karakter.',
            'description.string' => 'Deskripsi masalah harus berupa teks.',
            'description.max' => 'Deskripsi masalah maksimal :max karakter.',
            'evidence.file' => 'Bukti foto harus berupa berkas.',
            'evidence.mimes' => 'Bukti foto harus berformat JPG, JPEG, PNG, atau WEBP.',
            'evidence.max' => 'Ukuran bukti foto maksimal 5 MB.',
            'evidence.uploaded' => 'Bukti foto gagal diunggah. Coba lagi dengan ukuran di bawah 5 MB.',
        ];
    }
}
