<?php

namespace Tests\Browser\Concerns;

use App\Models\Batch;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Data uji pembeli dan pesanan untuk test Dusk, dipakai bersama MembuatMerchantUji.
 * Hapus pembeli lebih dulu (pesanan, item, pembayaran, dan ulasan ikut terhapus lewat
 * cascade), baru merchant: item pesanan menahan penghapusan batch (FK RESTRICT, TD-04).
 */
trait MembuatPesananUji
{
    protected function buatPembeli(string $email): User
    {
        $this->hapusPembeli($email);

        return User::factory()->create(['email' => $email, 'role' => User::ROLE_BUYER]);
    }

    protected function buatBatchClearance(Product $product, string $lot, int $sisaHari, float $normal, float $clearance): Batch
    {
        return Batch::create([
            'product_id' => $product->id,
            'lot_number' => $lot,
            'qty_available' => 10,
            'cost_price' => round($normal * 0.6),
            'normal_price' => $normal,
            'clearance_price' => $clearance,
            'expiry_date' => Carbon::today('Asia/Jakarta')->addDays($sisaHari),
            'status' => Batch::STATUS_CLEARANCE,
        ]);
    }

    protected function buatPesanan(User $pembeli, Batch $batch, string $status, float $qty, float $hargaJual, float $hargaPokok, array $atribut = []): Order
    {
        $order = Order::create(array_merge([
            'user_id' => $pembeli->id,
            'merchant_id' => $batch->product->merchant_id,
            'status' => $status,
            'pickup_method' => 'pickup',
            'shipping_fee' => 0,
            'service_fee' => 1000,
        ], $atribut));

        OrderItem::create([
            'order_id' => $order->id,
            'batch_id' => $batch->id,
            'qty' => $qty,
            'unit_price' => $hargaJual,
            'unit_cost' => $hargaPokok,
        ]);

        return $order;
    }

    protected function hapusPembeli(string $email): void
    {
        User::where('email', $email)->delete();
    }
}
