<?php

namespace App\Http\Controllers;

use App\Exceptions\HandoverException;
use App\Http\Requests\IssuePickupCodeRequest;
use App\Models\Order;
use App\Services\HandoverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller sisi pembeli untuk mengambil atau menerbitkan kode serah terima QR/OTP (PBI-10).
 * Sengaja dipisah dari OrderController (PBI-11) agar logika auto-cancel tidak berubah.
 */
class OrderHandoverController extends Controller
{
    public function __construct(
        protected HandoverService $handoverService
    ) {}

    /**
     * Menampilkan informasi kode serah terima QR/OTP milik pembeli untuk pesanan paid.
     */
    public function show(Request $request, Order $order): JsonResponse|RedirectResponse|View
    {
        $this->ensureBuyerOwnsOrder($request, $order);

        if ($request->wantsJson() || $request->expectsJson()) {
            if (! $order->isPaid()) {
                $exception = $order->isCompleted()
                    ? HandoverException::alreadyCompleted()
                    : HandoverException::orderNotPaid($order->status);

                return response()->json([
                    'message'    => $exception->getMessage(),
                    'error_code' => $exception->errorCode(),
                ], $exception->statusCode());
            }

            return response()->json([
                'order_id'               => $order->id,
                'order_number'           => $order->formattedOrderNumber(),
                'status'                 => $order->status,
                'pickup_code'            => $order->pickup_code,
                'code_type'              => $order->code_type,
                'pickup_code_issued_at'  => $order->pickup_code_issued_at?->toIso8601String(),
                'pickup_code_expires_at' => $order->pickup_code_expires_at?->toIso8601String(),
                'is_expired'             => $order->isPickupCodeExpired(),
                'is_valid'               => $order->hasValidPickupCode(),
            ]);
        }

        if (! $order->isPaid() && ! $order->isCompleted()) {
            return redirect()->route('orders.show', $order)
                ->with('error', HandoverException::orderNotPaid($order->status)->getMessage());
        }

        $order->loadMissing(['merchant', 'items.batch.product', 'pickupVerifier']);

        return view('orders.handover', [
            'order' => $order,
        ]);
    }

    /**
     * Menerbitkan (atau menerbitkan ulang) kode serah terima QR/OTP untuk pesanan paid.
     */
    public function issue(IssuePickupCodeRequest $request, Order $order): JsonResponse|RedirectResponse
    {
        $this->ensureBuyerOwnsOrder($request, $order);

        $codeType = $request->input('code_type') ?: ($order->code_type ?: Order::CODE_TYPE_QR);
        $regenerate = $request->boolean('regenerate', false);

        try {
            $updatedOrder = $this->handoverService->issuePickupCode(
                $order,
                $codeType,
                null,
                null,
                $regenerate
            );
        } catch (HandoverException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message'    => $e->getMessage(),
                    'error_code' => $e->errorCode(),
                ], $e->statusCode());
            }

            return redirect()->back()->with('error', $e->getMessage());
        }

        $typeLabel = $updatedOrder->code_type === Order::CODE_TYPE_OTP ? 'OTP' : 'QR Code';
        $expiresWib = $updatedOrder->pickup_code_expires_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') ?? '-';
        $statusMessage = "Kode serah terima ({$typeLabel}) berhasil diterbitkan dan berlaku hingga {$expiresWib} WIB.";

        if ($request->expectsJson()) {
            return response()->json([
                'message'                => $statusMessage,
                'order_id'               => $updatedOrder->id,
                'order_number'           => $updatedOrder->formattedOrderNumber(),
                'status'                 => $updatedOrder->status,
                'pickup_code'            => $updatedOrder->pickup_code,
                'code_type'              => $updatedOrder->code_type,
                'pickup_code_issued_at'  => $updatedOrder->pickup_code_issued_at?->toIso8601String(),
                'pickup_code_expires_at' => $updatedOrder->pickup_code_expires_at?->toIso8601String(),
            ]);
        }

        return redirect()->back()->with('status', $statusMessage);
    }

    private function ensureBuyerOwnsOrder(Request $request, Order $order): void
    {
        abort_unless(
            (int) $order->user_id === (int) $request->user()?->id,
            403,
            'Anda tidak memiliki hak akses untuk mengakses kode serah terima pesanan ini.'
        );
    }
}
