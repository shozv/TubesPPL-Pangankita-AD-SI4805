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
