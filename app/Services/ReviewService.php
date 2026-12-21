<?php

namespace App\Services;

use App\Exceptions\ReviewDisputeException;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service penyimpanan ulasan pembeli untuk pesanan selesai (PBI-12 / SKF-15).
 */
class ReviewService
{
    public function __construct(
        protected ReviewDisputeEligibilityService $eligibilityService
    ) {}

    /**
     * Menyimpan ulasan pembeli secara atomik dengan penguncian baris order untuk mencegah ulasan ganda.
     *
     * @throws ReviewDisputeException
     */
    public function submitReview(
        Order $order,
        User $buyer,
        int $rating,
        ?string $comment = null
    ): Review {
        if ($rating < Review::MIN_RATING || $rating > Review::MAX_RATING) {
            throw ReviewDisputeException::invalidRating();
        }

        $normalizedComment = $comment !== null ? trim($comment) : null;
        if ($normalizedComment === '') {
            $normalizedComment = null;
        }

        try {
            return DB::transaction(function () use ($order, $buyer, $rating, $normalizedComment): Review {
                /** @var Order $lockedOrder */
                $lockedOrder = Order::query()
                    ->whereKey($order->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $this->eligibilityService->ensureCanReview($lockedOrder, $buyer);

                $review = Review::create([
                    'order_id' => $lockedOrder->id,
                    'user_id' => $buyer->id,
                    'merchant_id' => $lockedOrder->merchant_id,
                    'rating' => $rating,
                    'comment' => $normalizedComment,
                ]);

                $review->load(['order', 'user', 'merchant']);

                Log::info(sprintf(
                    'PBI-12: Ulasan #%d (rating %d) disimpan oleh user #%d untuk pesanan #%d (merchant #%d).',
                    $review->id,
                    $review->rating,
                    $buyer->id,
                    $lockedOrder->id,
                    $lockedOrder->merchant_id
                ));

                return $review;
            }, 3);
        } catch (QueryException $e) {
            if ($this->isUniqueConstraintViolation($e)) {
                throw ReviewDisputeException::reviewAlreadyExists();
            }

            throw $e;
        }
    }

    private function isUniqueConstraintViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? $e->getCode();

        return (string) $sqlState === '23000';
    }
}
