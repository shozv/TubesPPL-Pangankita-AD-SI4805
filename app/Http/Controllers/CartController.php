<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class CartController extends Controller
{
    /**
     * Menampilkan isi keranjang belanja pembeli (PBI-08).
     * Item dikelompokkan berdasarkan merchant toko sesuai skenario pemisahan pesanan.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $cart = Cart::with(['items.batch.product.merchant', 'items.batch.product.category'])
            ->firstOrCreate(['user_id' => $user->id]);

        $items = $cart->items;

        // Kelompokkan item berdasarkan merchant_id toko
        $groupedItems = $items->groupBy(fn ($item) => $item->batch->product->merchant_id);

        $totalItems = $items->sum('qty');
        $totalNormal = $items->sum(fn ($i) => (float) $i->batch->normal_price * (float) $i->qty);
        $totalClearance = $items->sum(fn ($i) => (float) ($i->batch->clearance_price ?? $i->batch->normal_price) * (float) $i->qty);
        $totalHemat = max(0, $totalNormal - $totalClearance);

        return view('cart.index', [
            'cart'           => $cart,
            'groupedItems'   => $groupedItems,
            'totalItems'     => $totalItems,
            'totalNormal'    => $totalNormal,
            'totalClearance' => $totalClearance,
            'totalHemat'     => $totalHemat,
        ]);
    }

    /**
     * Menambahkan batch produk ke keranjang belanja pembeli.
     * Menerapkan Zero-Tolerance Expired Delisting (PBI-06, SKNF-07):
     * Batch kedaluwarsa atau ditarik dari clearance sama sekali tidak boleh
     * ditambahkan ke keranjang, meskipun pembeli mengetahui ID atau URL batch tersebut.
     */
    public function add(Request $request, Batch $batch): RedirectResponse
    {
        $user = $request->user();

        // PBI-06: Validasi ketat keamanan pangan (Zero-Tolerance)
        if ($batch->isExpired() || Carbon::today('Asia/Jakarta')->gt($batch->expiry_date) || $batch->status === Batch::STATUS_EXPIRED) {
            return redirect()->back()->with('error', 'Produk ini telah melampaui tanggal kedaluwarsa dan ditarik demi kepatuhan keamanan pangan (SKNF-07). Tidak dapat ditambahkan ke keranjang.');
        }

        if ($batch->status !== Batch::STATUS_CLEARANCE || empty($batch->clearance_price)) {
            return redirect()->back()->with('error', 'Produk ini sedang tidak tersedia dalam program Pangan Clearance.');
        }

        if ((float) $batch->qty_available <= 0) {
            return redirect()->back()->with('error', 'Stok untuk batch produk ini telah habis.');
        }

        $request->validate([
            'qty' => ['nullable', 'numeric', 'min:1', 'max:' . $batch->qty_available],
        ]);

        $qtyToAdd = (float) ($request->input('qty') ?? 1);

        // Ambil atau buat keranjang pengguna
        $cart = Cart::firstOrCreate(['user_id' => $user->id]);

        $item = $cart->items()->where('batch_id', $batch->id)->first();

        if ($item) {
            $newQty = (float) $item->qty + $qtyToAdd;
            if ($newQty > (float) $batch->qty_available) {
                return redirect()->back()->with('error', 'Jumlah melebihi stok yang tersedia (' . (int) $batch->qty_available . ' ' . $batch->product->unit . ').');
            }
            $item->update(['qty' => $newQty]);
        } else {
            $cart->items()->create([
                'batch_id' => $batch->id,
                'qty' => $qtyToAdd,
            ]);
        }

        return redirect()->back()->with('status', $batch->product->name . ' (Lot: ' . $batch->lot_number . ') berhasil ditambahkan ke keranjang belanja.');
    }

    /**
     * Mengubah kuantitas item dalam keranjang belanja.
     */
    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        $user = $request->user();
        abort_unless($cartItem->cart->user_id === $user->id, 403, 'Akses ditolak.');

        $batch = $cartItem->batch;

        // Zero-tolerance check
        if ($batch->isExpired() || Carbon::today('Asia/Jakarta')->gt($batch->expiry_date) || $batch->status === Batch::STATUS_EXPIRED) {
            return redirect()->back()->with('error', "Produk '{$batch->product->name}' telah kedaluwarsa dan tidak dapat diperbarui.");
        }

        $request->validate([
            'qty' => ['required', 'numeric', 'min:1', 'max:' . $batch->qty_available],
        ]);

        $newQty = (float) $request->input('qty');

        $cartItem->update(['qty' => $newQty]);

        return redirect()->back()->with('status', 'Jumlah item berhasil diperbarui.');
    }

    /**
     * Menghapus item dari keranjang belanja.
     */
    public function destroy(Request $request, CartItem $cartItem): RedirectResponse
    {
        $user = $request->user();
        abort_unless($cartItem->cart->user_id === $user->id, 403, 'Akses ditolak.');

        $productName = $cartItem->batch->product->name;
        $cartItem->delete();

        return redirect()->back()->with('status', "Produk '{$productName}' berhasil dihapus dari keranjang belanja.");
    }
}
