<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
}
