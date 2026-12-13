<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Merchant;
use App\Models\Order;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Perhitungan laporan finansial (PBI-14, SKF-12) dan dampak penyelamatan pangan (PBI-15, SKF-13).
 *
 * Aturan dasar (docs/PRD.md §9):
 * - Hanya pesanan berstatus `completed` yang dihitung.
 * - Angka uang memakai snapshot `order_items.unit_cost` / `unit_price`, bukan harga batch terkini
 *   (harga batch berubah tiap hari oleh DiscountEngine).
 * - Semua data dibatasi per merchant; pemanggil wajib memberi merchant yang sedang login.
 * - Waktu bisnis memakai Asia/Jakarta.
 */
class ImpactCalculator
{
    private const TZ = 'Asia/Jakarta';

    /**
     * Baris item pesanan `completed` milik satu merchant dalam rentang waktu.
     * Waktu selesai = `completed_at`, atau `updated_at` bila `completed_at` belum terisi.
     *
     * @return Collection<int, object{order_id:int, batch_id:int, qty:float, unit_price:float, unit_cost:float, sold_at:Carbon}>
     */
    public function completedItems(Merchant $merchant, CarbonInterface $from, CarbonInterface $to): Collection
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.merchant_id', $merchant->id)
            ->where('orders.status', Order::STATUS_COMPLETED)
            ->whereRaw('COALESCE(orders.completed_at, orders.updated_at) >= ?', [$from->toDateTimeString()])
            ->whereRaw('COALESCE(orders.completed_at, orders.updated_at) <= ?', [$to->toDateTimeString()])
            ->get([
                'order_items.order_id',
                'order_items.batch_id',
                'order_items.qty',
                'order_items.unit_price',
                'order_items.unit_cost',
                DB::raw('COALESCE(orders.completed_at, orders.updated_at) as sold_at'),
            ])
            ->map(function ($row) {
                $row->qty = (float) $row->qty;
                $row->unit_price = (float) $row->unit_price;
                $row->unit_cost = (float) $row->unit_cost;
                $row->sold_at = Carbon::parse($row->sold_at, self::TZ);

                return $row;
            });
    }

    /**
     * Ringkasan satu periode: recovered revenue, total penjualan, unit, jumlah pesanan.
     *
     * - recovered_revenue = Σ(qty × unit_cost)  → modal yang kembali dari barang hampir kedaluwarsa
     * - sales_total       = Σ(qty × unit_price) → uang yang diterima dari pembeli
     *
     * @return array{recovered_revenue: float, sales_total: float, units_sold: float, orders_count: int}
     */
    public function summary(Merchant $merchant, CarbonInterface $from, CarbonInterface $to): array
    {
        return $this->summarize($this->completedItems($merchant, $from, $to));
    }

    /**
     * Riwayat harian satu bulan: satu baris per hari (hari tanpa penjualan bernilai 0).
     * Bulan berjalan berhenti di hari ini; bulan lalu penuh.
     *
     * @return Collection<int, array{date: Carbon, orders_count: int, units_sold: float, sales_total: float, recovered_revenue: float}>
     */
    public function dailyHistory(Merchant $merchant, CarbonInterface $month): Collection
    {
        $start = Carbon::instance($month)->setTimezone(self::TZ)->startOfMonth();
        $end = $start->copy()->endOfMonth();
        $lastDay = $end->min(Carbon::now(self::TZ)->endOfDay());

        $byDay = $this->completedItems($merchant, $start, $end)
            ->groupBy(fn ($item) => $item->sold_at->toDateString());

        $rows = collect();
        for ($day = $start->copy(); $day->lte($lastDay); $day->addDay()) {
            $rows->push(['date' => $day->copy()] + $this->summarize($byDay->get($day->toDateString(), collect())));
        }

        return $rows;
    }

    /**
     * Riwayat bulanan: `$months` bulan terakhir sampai `$endMonth`, urut dari bulan terbaru.
     *
     * @return Collection<int, array{month: Carbon, orders_count: int, units_sold: float, sales_total: float, recovered_revenue: float}>
     */
    public function monthlyHistory(Merchant $merchant, CarbonInterface $endMonth, int $months = 6): Collection
    {
        $last = Carbon::instance($endMonth)->setTimezone(self::TZ)->startOfMonth();
        $first = $last->copy()->subMonths($months - 1);

        $byMonth = $this->completedItems($merchant, $first, $last->copy()->endOfMonth())
            ->groupBy(fn ($item) => $item->sold_at->format('Y-m'));

        $rows = collect();
        for ($i = 0; $i < $months; $i++) {
            $month = $last->copy()->subMonths($i);
            $rows->push(['month' => $month] + $this->summarize($byMonth->get($month->format('Y-m'), collect())));
        }

        return $rows;
    }

    /**
     * Perputaran stok = unit terjual ÷ (unit terjual + stok aktif saat ini), dalam persen.
     * Stok aktif = sisa `qty_available` pada batch yang belum kedaluwarsa/terjual/terbuang.
     * Null bila tidak ada stok maupun penjualan (tidak ada yang bisa diukur). Lihat TD-10.
     *
     * @return array{units_sold: float, stock_on_hand: float, rate: float|null}
     */
    public function stockTurnover(Merchant $merchant, CarbonInterface $from, CarbonInterface $to): array
    {
        $unitsSold = $this->completedItems($merchant, $from, $to)->sum('qty');

        $stockOnHand = (float) Batch::query()
            ->join('products', 'products.id', '=', 'batches.product_id')
            ->where('products.merchant_id', $merchant->id)
            ->whereNotIn('batches.status', [Batch::STATUS_EXPIRED, Batch::STATUS_SOLD, Batch::STATUS_WASTED])
            ->sum('batches.qty_available');

        $total = $unitsSold + $stockOnHand;

        return [
            'units_sold' => (float) $unitsSold,
            'stock_on_hand' => $stockOnHand,
            'rate' => $total > 0 ? round($unitsSold / $total * 100, 1) : null,
        ];
    }

    // ── PBI-15: metrik penyelamatan pangan (SKF-13) ──────────────────────────

    /**
     * Berat pangan terselamatkan = Σ(qty × products.weight_kg_per_unit) pesanan `completed`,
     * beserta estimasi CO2e yang dihindari. `$merchant = null` berarti seluruh platform (Admin).
     * Tanpa `$from`/`$to` = akumulatif sejak awal.
     *
     * `items_without_weight` menghitung item yang berat per unit produknya 0 atau kosong;
     * item itu menyumbang 0 kg sehingga angka total bisa lebih rendah dari kenyataan.
     *
     * @return array{kg: float, co2e_kg: float, units: float, orders_count: int, items_without_weight: int}
     */
    public function foodSaved(?Merchant $merchant = null, ?CarbonInterface $from = null, ?CarbonInterface $to = null): array
    {
        $rows = $this->foodRows($merchant, $from, $to);

        $kg = round((float) $rows->sum(fn ($r) => $r->qty * $r->weight_kg_per_unit), 3);

        return [
            'kg' => $kg,
            'co2e_kg' => $this->carbonAvoided($kg),
            'units' => round((float) $rows->sum('qty'), 2),
            'orders_count' => $rows->pluck('order_id')->unique()->count(),
            'items_without_weight' => $rows->filter(fn ($r) => $r->weight_kg_per_unit <= 0)->count(),
        ];
    }

    /**
     * Estimasi CO2e yang dihindari (kg) = kg pangan × faktor di config/impact.php.
     */
    public function carbonAvoided(float $kg): float
    {
        return round($kg * (float) config('impact.co2e_per_kg_food'), 1);
    }

    /**
     * Tren bulanan berat terselamatkan: `$months` bulan terakhir sampai `$endMonth`, terbaru dulu.
     *
     * @return Collection<int, array{month: Carbon, kg: float, co2e_kg: float, orders_count: int}>
     */
    public function monthlyFoodSaved(?Merchant $merchant, CarbonInterface $endMonth, int $months = 6): Collection
    {
        $last = Carbon::instance($endMonth)->setTimezone(self::TZ)->startOfMonth();
        $first = $last->copy()->subMonths($months - 1);

        $byMonth = $this->foodRows($merchant, $first, $last->copy()->endOfMonth())
            ->groupBy(fn ($r) => $r->sold_at->format('Y-m'));

        $rows = collect();
        for ($i = 0; $i < $months; $i++) {
            $month = $last->copy()->subMonths($i);
            $items = $byMonth->get($month->format('Y-m'), collect());
            $kg = round((float) $items->sum(fn ($r) => $r->qty * $r->weight_kg_per_unit), 3);

            $rows->push([
                'month' => $month,
                'kg' => $kg,
                'co2e_kg' => $this->carbonAvoided($kg),
                'orders_count' => $items->pluck('order_id')->unique()->count(),
            ]);
        }

        return $rows;
    }

    /**
     * Produk dengan berat terselamatkan terbesar milik satu merchant (akumulatif).
     *
     * @return Collection<int, array{name: string, unit: string, units: float, kg: float}>
     */
    public function topProducts(Merchant $merchant, int $limit = 5): Collection
    {
        return $this->foodRows($merchant)
            ->groupBy('product_id')
            ->map(fn ($items) => [
                'name' => $items->first()->product_name,
                'unit' => $items->first()->unit,
                'units' => round((float) $items->sum('qty'), 2),
                'kg' => round((float) $items->sum(fn ($r) => $r->qty * $r->weight_kg_per_unit), 3),
            ])
            ->sortByDesc('kg')
            ->take($limit)
            ->values();
    }

    /**
     * Peringkat toko menurut berat terselamatkan (akumulatif), untuk metrik global Admin.
     *
     * @return Collection<int, array{merchant_id: int, store_name: string, kg: float, co2e_kg: float, orders_count: int}>
     */
    public function merchantRanking(int $limit = 10): Collection
    {
        return $this->foodRows(null)
            ->groupBy('merchant_id')
            ->map(function ($items) {
                $kg = round((float) $items->sum(fn ($r) => $r->qty * $r->weight_kg_per_unit), 3);

                return [
                    'merchant_id' => (int) $items->first()->merchant_id,
                    'store_name' => $items->first()->store_name,
                    'kg' => $kg,
                    'co2e_kg' => $this->carbonAvoided($kg),
                    'orders_count' => $items->pluck('order_id')->unique()->count(),
                ];
            })
            ->sortByDesc('kg')
            ->take($limit)
            ->values();
    }

    /**
     * Item pesanan `completed` beserta berat per unit produk. Nilai berat memakai data produk
     * saat ini (berat tidak disimpan sebagai snapshot di order_items).
     *
     * @return Collection<int, object>
     */
    private function foodRows(?Merchant $merchant, ?CarbonInterface $from = null, ?CarbonInterface $to = null): Collection
    {
        $soldAt = 'COALESCE(orders.completed_at, orders.updated_at)';

        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('batches', 'batches.id', '=', 'order_items.batch_id')
            ->join('products', 'products.id', '=', 'batches.product_id')
            ->join('merchants', 'merchants.id', '=', 'orders.merchant_id')
            ->where('orders.status', Order::STATUS_COMPLETED)
            ->when($merchant, fn ($q) => $q->where('orders.merchant_id', $merchant->id))
            ->when($from, fn ($q) => $q->whereRaw("{$soldAt} >= ?", [$from->toDateTimeString()]))
            ->when($to, fn ($q) => $q->whereRaw("{$soldAt} <= ?", [$to->toDateTimeString()]))
            ->get([
                'order_items.order_id',
                'order_items.qty',
                'orders.merchant_id',
                'merchants.store_name',
                'products.id as product_id',
                'products.name as product_name',
                'products.unit',
                'products.weight_kg_per_unit',
                DB::raw("{$soldAt} as sold_at"),
            ])
            ->map(function ($row) {
                $row->qty = (float) $row->qty;
                $row->weight_kg_per_unit = (float) $row->weight_kg_per_unit;
                $row->sold_at = Carbon::parse($row->sold_at, self::TZ);

                return $row;
            });
    }

    /**
     * @param  Collection<int, object>  $items
     * @return array{recovered_revenue: float, sales_total: float, units_sold: float, orders_count: int}
     */
    private function summarize(Collection $items): array
    {
        return [
            'orders_count' => $items->pluck('order_id')->unique()->count(),
            'units_sold' => round((float) $items->sum('qty'), 2),
            'sales_total' => round((float) $items->sum(fn ($i) => $i->qty * $i->unit_price), 2),
            'recovered_revenue' => round((float) $items->sum(fn ($i) => $i->qty * $i->unit_cost), 2),
        ];
    }
}
