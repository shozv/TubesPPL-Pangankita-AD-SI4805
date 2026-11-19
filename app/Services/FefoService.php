<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Merchant;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * PBI-02 — pusat logika FEFO (First Expired, First Out).
 *
 * Semua tempat yang butuh "batch mana yang harus keluar dulu" memakai kelas ini:
 * halaman inventaris, dashboard, dan nanti proses checkout (PBI-08). Tujuannya satu:
 * urutan stok hanya ditentukan di satu tempat, jadi tidak ada halaman yang urutannya
 * berbeda dari halaman lain.
 */
class FefoService
{
    /**
     * Batch milik satu produk, urut kedaluwarsa terdekat.
     *
     * @param  bool  $onlyAllocatable  true = hanya batch yang boleh dialokasikan
     *                                 (qty > 0 dan belum kedaluwarsa)
     */
    public function orderedBatchesForProduct(Product $product, bool $onlyAllocatable = true): Collection
    {
        $query = Batch::query()
            ->where('product_id', $product->id)
            ->orderBy('expiry_date')
            ->orderBy('id');

        if ($onlyAllocatable) {
            $this->applyAllocatable($query);
        }

        return $query->get();
    }

    /**
     * Syarat batch layak dialokasikan: ada stok, status bukan final (expired/wasted/sold),
     * dan tanggal kedaluwarsa dicek langsung sehingga batch yang sudah lewat tanggal tidak
     * teralokasi walau kolom status belum diperbarui scheduler.
     */
    private function applyAllocatable($query): void
    {
        $query->where('qty_available', '>', 0)
            ->whereDate('expiry_date', '>=', Carbon::today('Asia/Jakarta'))
            ->whereNotIn('status', [Batch::STATUS_EXPIRED, Batch::STATUS_WASTED, Batch::STATUS_SOLD]);
    }

    /**
     * Seluruh batch milik satu merchant, urut FEFO. Dipakai halaman inventaris dan dashboard.
     * Default menampilkan semua batch (termasuk yang kedaluwarsa) supaya merchant tetap bisa
     * melihat stok mati; urutannya saja yang FEFO.
     */
    public function orderedBatchesForMerchant(Merchant $merchant, bool $onlyAllocatable = false): Collection
    {
        $productIds = $merchant->products()->pluck('id');

        $query = Batch::query()
            ->with('product.category')
            ->whereIn('product_id', $productIds)
            ->orderBy('expiry_date')
            ->orderBy('id');

        if ($onlyAllocatable) {
            $this->applyAllocatable($query);
        }

        return $query->get();
    }

    /**
     * Alokasi qty yang diminta ke batch-batch produk, mulai dari yang paling dekat kedaluwarsa.
     *
     * Hasilnya rencana pengambilan, bukan pengurangan stok. Pengurangan stok terjadi saat
     * pesanan disimpan (PBI-08), supaya satu alokasi bisa dibatalkan tanpa menyentuh data batch.
     *
     * @return array{requested: float, allocated: float, shortfall: float, complete: bool, lines: array<int, array<string, mixed>>}
     */
    public function allocate(Product $product, float $qtyRequested): array
    {
        $lines = [];
        $remaining = max(0, $qtyRequested);

        if ($remaining > 0) {
            foreach ($this->orderedBatchesForProduct($product) as $batch) {
                if ($remaining <= 0) {
                    break;
                }

                $available = (float) $batch->qty_available;
                $take = min($available, $remaining);

                if ($take <= 0) {
                    continue;
                }

                $lines[] = [
                    'batch_id' => $batch->id,
                    'lot_number' => $batch->lot_number,
                    'qty' => $take,
                    // Harga yang dipakai sekarang: clearance_price kalau sudah ditetapkan PBI-04,
                    // kalau belum pakai harga normal.
                    'unit_price' => (float) ($batch->clearance_price ?? $batch->normal_price),
                    'unit_cost' => (float) $batch->cost_price,
                    'expiry_date' => $batch->expiry_date->toDateString(),
                ];

                $remaining -= $take;
            }
        }

        $allocated = (float) $qtyRequested - $remaining;

        return [
            'requested' => (float) $qtyRequested,
            'allocated' => round($allocated, 2),
            'shortfall' => round($remaining, 2),
            'complete' => $remaining <= 0.00001,
            'lines' => $lines,
        ];
    }
}
