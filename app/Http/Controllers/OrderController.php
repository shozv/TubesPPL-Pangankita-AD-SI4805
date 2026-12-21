<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Controller untuk mengelola riwayat dan status pesanan pembeli (PBI-11).
 * Mengakomodasi mockup "pesanan-saya", tampilan status dibatalkan beserta alasannya,
 * dan pembatalan otomatis secara on-the-fly saat pesanan kedaluwarsa dilihat.
 */
class OrderController extends Controller
{
    public function __construct(
        protected CheckoutService $checkoutService
    ) {}

    /**
     * Menampilkan daftar pesanan milik pengguna yang sedang login.
     */
    public function index(Request $request): View|JsonResponse
    {
        $user = $request->user();
        $tab = $request->query('tab', 'aktif');
        $now = Carbon::now('Asia/Jakarta');

        // Pemeriksaan oportunistik: batalkan pesanan pending pengguna yang telah kedaluwarsa
        $userExpiredOrders = Order::query()
            ->where('user_id', $user->id)
            ->expiredPendingPayment($now)
            ->get();

        foreach ($userExpiredOrders as $expiredOrder) {
            $this->checkoutService->cancelOrder(
                $expiredOrder,
                Order::REASON_AUTO_CANCEL_TIMEOUT,
                true
            );
        }

        $query = Order::query()
            ->where('user_id', $user->id)
            ->with(['items.batch.product.category', 'merchant', 'review', 'dispute'])
            ->latest();

        // Filter tab berdasarkan status pesanan
        if ($tab === 'aktif') {
            $query->where('status', Order::STATUS_PENDING_PAYMENT);
        } elseif ($tab === 'selesai') {
            $query->whereIn('status', [Order::STATUS_PAID, Order::STATUS_COMPLETED, Order::STATUS_DISPUTED]);
        } elseif ($tab === 'dibatalkan') {
            $query->where('status', Order::STATUS_CANCELLED);
        }

        $orders = $query->paginate(10)->withQueryString();

        // Hitung rekap tab
        $aktifCount = Order::where('user_id', $user->id)->where('status', Order::STATUS_PENDING_PAYMENT)->count();
        $selesaiCount = Order::where('user_id', $user->id)
            ->whereIn('status', [Order::STATUS_PAID, Order::STATUS_COMPLETED, Order::STATUS_DISPUTED])
            ->count();
        $dibatalkanCount = Order::where('user_id', $user->id)->where('status', Order::STATUS_CANCELLED)->count();
        $semuaCount = Order::where('user_id', $user->id)->count();

        if ($request->wantsJson()) {
            $orders->getCollection()->each(fn (Order $order) => $this->hideInternalFields($order));

            return response()->json([
                'orders'          => $orders,
                'counts'          => [
                    'aktif'      => $aktifCount,
                    'selesai'    => $selesaiCount,
                    'dibatalkan' => $dibatalkanCount,
                    'semua'      => $semuaCount,
                ],
            ]);
        }

        return view('orders.index', [
            'orders'          => $orders,
            'tab'             => $tab,
            'aktifCount'      => $aktifCount,
            'selesaiCount'    => $selesaiCount,
            'dibatalkanCount' => $dibatalkanCount,
            'semuaCount'      => $semuaCount,
        ]);
    }

    /**
     * Menampilkan detail satu pesanan.
     */
    public function show(Request $request, Order $order): View|JsonResponse
    {
        $user = $request->user();

        // Otorisasi: hanya pemilik pesanan, merchant terkait, atau admin yang boleh melihat
        $isOwner = $order->user_id === $user->id;
        $isMerchantOwner = $user->isMerchant() && $user->merchant?->id === $order->merchant_id;
        $isAdmin = $user->isAdmin();

        abort_unless($isOwner || $isMerchantOwner || $isAdmin, 403, 'Anda tidak memiliki hak akses untuk melihat rincian pesanan ini.');

        // Jika pesanan berstatus pending dan sudah melewati batas waktu, batalkan sekarang juga (PBI-11)
        if ($order->isPendingPayment() && $order->isExpired()) {
            $this->checkoutService->cancelOrder(
                $order,
                Order::REASON_AUTO_CANCEL_TIMEOUT,
                true
            );
            $order->refresh();
        }

        $order->loadMissing([
            'items.batch.product.category',
            'merchant',
            'user',
            'payment',
            'pickupVerifier',
            'review',
            'dispute.resolver',
        ]);

        if ($request->wantsJson()) {
            // Cegah kebocoran pickup_code rahasia pembeli pada respons JSON untuk penjual/admin (PBI-10)
            if (! $isOwner) {
                $order->makeHidden('pickup_code');
            }
            $this->hideInternalFields($order);

            return response()->json([
                'order' => $order,
            ]);
        }

        return view('orders.show', [
            'order' => $order,
        ]);
    }

    /**
     * Pembatalan manual pesanan pending oleh pembeli sebelum pembayaran.
     */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $user = $request->user();
        abort_unless($order->user_id === $user->id, 403);

        if (! $order->isPendingPayment()) {
            return redirect()->back()->with('error', 'Pesanan ini tidak dapat dibatalkan karena tidak berstatus menunggu pembayaran.');
        }

        $this->checkoutService->cancelOrder($order, Order::REASON_BUYER_CANCELLED, false);

        return redirect()->route('orders.index', ['tab' => 'dibatalkan'])
            ->with('status', 'Pesanan berhasil dibatalkan. Kuota stok telah dikembalikan ke katalog.');
    }

    /**
     * Respons JSON hanya memuat data yang juga tampil di halaman pesanan:
     * harga pokok, dokumen legal toko, dan kontak akun pihak lain disembunyikan.
     */
    private function hideInternalFields(Order $order): void
    {
        foreach ($order->items as $item) {
            $item->makeHidden('unit_cost');
            $item->batch?->makeHidden('cost_price');
        }

        $order->merchant?->makeHidden(['legal_doc_path', 'store_photo_path']);

        $accounts = [
            $order->relationLoaded('user') ? $order->user : null,
            $order->relationLoaded('pickupVerifier') ? $order->pickupVerifier : null,
            $order->dispute?->relationLoaded('resolver') ? $order->dispute->resolver : null,
        ];

        foreach (array_filter($accounts) as $account) {
            $account->makeHidden(['email', 'phone']);
        }
    }
}
