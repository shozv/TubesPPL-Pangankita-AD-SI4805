<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    /**
     * Menampilkan halaman instruksi pembayaran pesanan (PBI-09 / mockup pembayaran.html).
     */
    public function show(Request $request, Order $order): View|RedirectResponse
    {
        $user = $request->user();

        // Otorisasi: hanya pemilik pesanan atau admin yang dapat mengakses
        abort_unless(
            $order->user_id === $user->id || $user->isAdmin(),
            403,
            'Anda tidak memiliki akses ke halaman pembayaran pesanan ini.'
        );

        if ($order->isPaid()) {
            return redirect()->route('orders.show', $order)
                ->with('status', 'Pesanan ini sudah lunas. Kode serah terima telah terbit.');
        }

        if ($order->isCancelled()) {
            return redirect()->route('orders.show', $order)
                ->with('error', 'Pesanan ini telah dibatalkan karena batas waktu pembayaran habis.');
        }

        $order->loadMissing(['items.batch.product.merchant', 'payment']);

        $method = $request->query('method', 'qris');
        $instruction = $this->paymentService->createPaymentInstruction($order, $method);

        return view('payments.show', [
            'order'       => $order,
            'instruction' => $instruction,
            'method'      => $method,
        ]);
    }

    /**
     * Endpoint Webhook Server-to-Server dari Payment Gateway (Midtrans/Xendit).
     * Dikecualikan dari CSRF token (SKF-09).
     */
    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->all();

        Log::info('PBI-09: Incoming webhook notification', [
            'payload' => $payload,
        ]);

        try {
            $result = $this->paymentService->handleWebhookNotification($payload);

            return response()->json([
                'success' => true,
                'message' => $result['message'] ?? 'Webhook processed successfully.',
                'status'  => $result['status'] ?? 'ok',
            ], 200);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        } catch (\RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        } catch (\Throwable $e) {
            Log::error('PBI-09: Unhandled webhook exception: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Internal server error processing webhook.',
            ], 500);
        }
    }

    /**
     * Simulasi pembayaran sukses lokal untuk demonstrasi & pengujian (mockup pembayaran.html).
     */
    public function simulateSuccess(Request $request, Order $order): RedirectResponse
    {
        $user = $request->user();
        abort_unless($order->user_id === $user->id || $user->isAdmin(), 403);

        if ($order->isPaid()) {
            return redirect()->route('orders.show', $order)->with('status', 'Pesanan sudah lunas.');
        }

        if ($order->isCancelled()) {
            return redirect()->route('orders.show', $order)
                ->with('error', 'Pesanan sudah dibatalkan sehingga tidak dapat disimulasikan lunas.');
        }

        $grossAmount = (string) (int) round($order->totalAmount());
        $statusCode = '200';
        $orderId = (string) $order->id;

        $signature = $this->paymentService->generateSignature($orderId, $statusCode, $grossAmount);

        $payload = [
            'order_id'           => $orderId,
            'status_code'        => $statusCode,
            'gross_amount'       => $grossAmount,
            'signature_key'      => $signature,
            'transaction_status' => 'settlement',
            'payment_type'       => $request->input('method', 'qris'),
            'transaction_id'     => 'SIM-' . strtoupper(bin2hex(random_bytes(4))),
        ];

        $this->paymentService->handleWebhookNotification($payload);

        return redirect()->route('orders.show', $order)
            ->with('status', 'Simulasi pembayaran sukses! Status pesanan kini lunas dan kode serah terima telah terbit.');
    }
}
