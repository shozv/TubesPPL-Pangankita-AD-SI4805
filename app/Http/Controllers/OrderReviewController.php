<?php

namespace App\Http\Controllers;

use App\Exceptions\ReviewDisputeException;
use App\Http\Requests\StoreReviewRequest;
use App\Models\Order;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Controller sisi pembeli untuk menyimpan ulasan pesanan selesai (PBI-12 / SKF-15).
 */
class OrderReviewController extends Controller
{
    public function __construct(
        protected ReviewService $reviewService
    ) {}

    /**
     * Menyimpan ulasan pembeli untuk satu pesanan yang telah selesai.
     */
    public function store(StoreReviewRequest $request, Order $order): JsonResponse|RedirectResponse
    {
        try {
            $review = $this->reviewService->submitReview(
                $order,
                $request->user(),
                (int) $request->validated('rating'),
                $request->validated('comment')
            );
        } catch (ReviewDisputeException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'error_code' => $e->errorCode(),
                ], $e->statusCode());
            }

            return redirect()->route('orders.show', $order)
                ->withInput()
                ->with('error', $e->getMessage())
                ->withErrors(['order' => $e->getMessage()]);
        }

        $successMessage = sprintf(
            'Terima kasih! Ulasan Anda untuk pesanan %s berhasil disimpan.',
            $order->formattedOrderNumber()
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $successMessage,
                'review' => [
                    'id' => $review->id,
                    'order_id' => $review->order_id,
                    'user_id' => $review->user_id,
                    'merchant_id' => $review->merchant_id,
                    'rating' => $review->rating,
                    'comment' => $review->comment,
                    'created_at' => $review->created_at?->toIso8601String(),
                ],
            ], 201);
        }

        return redirect()->route('orders.show', $order)
            ->with('status', $successMessage);
    }
}
