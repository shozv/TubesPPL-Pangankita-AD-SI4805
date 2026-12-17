<?php

namespace App\Http\Controllers\Merchant;

use App\Exceptions\HandoverException;
use App\Http\Requests\VerifyHandoverRequest;
use App\Models\Order;
use App\Services\HandoverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Controller sisi merchant untuk memantau pesanan siap ambil dan memvalidasi
 * kode serah terima QR/OTP (PBI-10 / SKF-10 & UC-12).
 */
class HandoverController extends MerchantController
{
    public function __construct(
        protected HandoverService $handoverService
    ) {}

    /**
     * Daftar pesanan siap serah terima (paid) dan riwayat serah terima (completed) milik merchant.
     */
    public function index(Request $request): JsonResponse|View
    {
        $merchant = $this->currentMerchant($request);

        $readyOrders = $merchant->orders()
            ->readyForPickup()
            ->with(['user:id,name,phone', 'items.batch.product'])
            ->latest('pickup_code_issued_at')
            ->get();

        $handoverCompletedStatuses = [Order::STATUS_COMPLETED, Order::STATUS_DISPUTED];

        $completedOrders = $merchant->orders()
            ->whereIn('status', $handoverCompletedStatuses)
            ->with(['user:id,name,phone', 'pickupVerifier:id,name', 'items.batch.product'])
            ->latest('completed_at')
            ->limit(20)
            ->get();

        $todayStart = Carbon::now('Asia/Jakarta')->startOfDay();
        $todayEnd = Carbon::now('Asia/Jakarta')->endOfDay();

        $completedTodayCount = $merchant->orders()
            ->whereIn('status', $handoverCompletedStatuses)
            ->whereBetween('completed_at', [$todayStart, $todayEnd])
            ->count();

        $totalCompletedCount = $merchant->orders()
            ->whereIn('status', $handoverCompletedStatuses)
            ->count();

        if (! $request->wantsJson() && view()->exists('merchant.handover.index')) {
            return view('merchant.handover.index', [
                'merchant'            => $merchant,
                'readyOrders'         => $readyOrders,
                'completedOrders'     => $completedOrders,
                'completedTodayCount' => $completedTodayCount,
                'totalCompletedCount' => $totalCompletedCount,
            ]);
        }

        // Jangan bocorkan pickup_code rahasia pembeli pada daftar JSON sisi merchant.
        $readyOrders->each->makeHidden('pickup_code');
        $completedOrders->each->makeHidden('pickup_code');

        return response()->json([
            'merchant_id'           => $merchant->id,
            'store_name'            => $merchant->store_name,
            'completed_today_count' => $completedTodayCount,
            'total_completed_count' => $totalCompletedCount,
            'ready_orders'          => $readyOrders,
            'completed_orders'      => $completedOrders,
        ]);
    }

    /**
     * Validasi kode QR/OTP dan selesaikan serah terima pesanan.
     */
    public function verify(VerifyHandoverRequest $request): JsonResponse|RedirectResponse
    {
        $merchant = $this->currentMerchant($request);
        $expectedOrder = $request->filled('order_id')
            ? Order::find($request->integer('order_id'))
            : null;

        try {
            if ($expectedOrder !== null && (int) $expectedOrder->merchant_id !== (int) $merchant->id) {
                throw HandoverException::merchantMismatch();
            }

            $order = $this->handoverService->verifyAndComplete(
                $request->validated('pickup_code'),
                $merchant,
                $request->user(),
                null,
                $expectedOrder
            );
        } catch (HandoverException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message'    => $e->getMessage(),
                    'error_code' => $e->errorCode(),
                ], $e->statusCode());
            }

            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage())
                ->withErrors(['pickup_code' => $e->getMessage()]);
        }

        $successMessage = sprintf(
            'Serah terima pesanan %s berhasil divalidasi dan diselesaikan.',
            $order->formattedOrderNumber()
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $successMessage,
                'order'   => [
                    'id'                 => $order->id,
                    'order_number'       => $order->formattedOrderNumber(),
                    'status'             => $order->status,
                    'code_type'          => $order->code_type,
                    'completed_at'       => $order->completed_at?->toIso8601String(),
                    'pickup_verified_by' => $order->pickup_verified_by,
                ],
            ]);
        }

        return redirect()->back()->with('status', $successMessage);
    }
}
