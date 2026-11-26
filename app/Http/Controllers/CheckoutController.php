<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        protected CheckoutService $checkoutService
    ) {}

    /**
     * Menampilkan halaman ringkasan checkout (PBI-08 / mockup checkout.html).
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $cart = Cart::with(['items.batch.product.merchant', 'items.batch.product.category'])
            ->where('user_id', $user->id)
            ->first();

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang belanja Anda masih kosong.');
        }

        // Kelompokkan item per merchant untuk pembuatan pesanan terpisah
        $groupedItems = $cart->items->groupBy(fn ($item) => $item->batch->product->merchant_id);

        $subtotal = $cart->items->sum(fn ($i) => (float) ($i->batch->clearance_price ?? $i->batch->normal_price) * (float) $i->qty);
        $serviceFee = 1000; // Biaya layanan sesuai proposal dan mockup
        $shippingFee = 0;   // Self pick-up
        $total = $subtotal + $serviceFee + $shippingFee;

        return view('checkout.index', [
            'cart'         => $cart,
            'groupedItems' => $groupedItems,
            'subtotal'     => $subtotal,
            'serviceFee'   => $serviceFee,
            'shippingFee'  => $shippingFee,
            'total'        => $total,
        ]);
    }

    /**
     * Memproses pesanan checkout (PBI-08).
     */
    public function process(Request $request): RedirectResponse
    {
        $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $createdOrders = $this->checkoutService->processCheckout(
                $request->user(),
                $request->input('note')
            );

            if (count($createdOrders) === 1) {
                return redirect()->route('orders.show', $createdOrders[0])
                    ->with('status', 'Pesanan berhasil dibuat. Silakan selesaikan pembayaran sebelum batas waktu berakhir.');
            }

            return redirect()->route('orders.index', ['tab' => 'aktif'])
                ->with('status', count($createdOrders) . ' pesanan terpisah berhasil dibuat untuk masing-masing toko. Silakan selesaikan pembayaran.');
        } catch (\Throwable $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }
    }
}
