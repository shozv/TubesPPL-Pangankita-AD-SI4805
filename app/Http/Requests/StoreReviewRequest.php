<?php

namespace App\Http\Requests;

use App\Exceptions\ReviewDisputeException;
use App\Models\Order;
use App\Models\Review;
use App\Services\ReviewDisputeEligibilityService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Validasi input dan kelayakan pembuatan ulasan pembeli (PBI-12 / SKF-15).
 */
class StoreReviewRequest extends FormRequest
{
    public const MAX_COMMENT_LENGTH = 1000;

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
        if ($this->has('comment') && is_string($this->input('comment'))) {
            $trimmed = trim($this->input('comment'));
            $this->merge([
                'comment' => $trimmed === '' ? null : $trimmed,
            ]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:'.Review::MIN_RATING.','.Review::MAX_RATING],
            'comment' => ['nullable', 'string', 'max:'.self::MAX_COMMENT_LENGTH],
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
                    app(ReviewDisputeEligibilityService::class)->ensureCanReview($order, $user);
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
            'rating' => 'rating',
            'comment' => 'komentar ulasan',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rating.required' => 'Rating wajib diisi.',
            'rating.integer' => 'Rating harus berupa bilangan bulat.',
            'rating.between' => 'Rating harus berada di antara :min sampai :max.',
            'comment.string' => 'Komentar ulasan harus berupa teks.',
            'comment.max' => 'Komentar ulasan maksimal :max karakter.',
        ];
    }
}
