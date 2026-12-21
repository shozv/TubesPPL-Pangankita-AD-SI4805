<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\DiscountRule;
use Illuminate\Support\Facades\Cache;

/**
 * Service pusat perhitungan dynamic pricing (PBI-04, PBI-05)
 * dan auto-delisting pangan kedaluwarsa (PBI-06).
 *
 * Mengacu pada dokumen spesifikasi docs/DECISIONS-DISKON.md.
 */
class DiscountEngine
{
    /**
     * Aturan default sistem per docs/DECISIONS-DISKON.md bagian 2:
     *   - 4–7 hari : 25%
     *   - 2–3 hari : 50%
     *   - 0–1 hari : 70%
     *   - > 7 hari : tidak masuk katalog clearance
     */
    public const DEFAULT_RULES = [
        ['min_days' => 4, 'max_days' => 7, 'discount_pct' => 25.0, 'min_price_floor' => null],
        ['min_days' => 2, 'max_days' => 3, 'discount_pct' => 50.0, 'min_price_floor' => null],
        ['min_days' => 0, 'max_days' => 1, 'discount_pct' => 70.0, 'min_price_floor' => null],
    ];

    /**
     * Prefix cache key untuk semua entri katalog clearance.
     * Dipakai juga oleh ClearanceCatalogController saat membentuk key per halaman.
     */
    public const CACHE_PREFIX = 'clearance_catalog_';

    /**
     * TTL cache katalog dalam detik (60 menit).
     * Cukup panjang untuk performa, cukup pendek agar data tidak terlalu stale.
     */
    public const CACHE_TTL = 3600;

    /**
     * Memproses evaluasi dan penentuan harga clearance seluruh batch yang relevan.
     * Dijalankan oleh scheduler harian pukul 00:01 WIB (command clearance:process).
     *
     * Alur:
     *   1. Ambil semua batch yang bukan sold/wasted dalam chunk 200.
     *   2. Evaluasi tiap batch: expired → delist; stok 0 → sold; masuk ambang → clearance price.
     *   3. Flush seluruh cache katalog agar pembeli langsung melihat data terbaru.
     *
     * @return array{delisted: int, discounted: int, normalized: int, skipped: int}
     */
    public function processAllBatches(bool $dryRun = false): array
    {
        $stats = [
            'delisted'   => 0,
            'discounted' => 0,
            'normalized' => 0,
            'skipped'    => 0,
        ];

        Batch::query()
            ->with('product.merchant.discountRules')
            ->whereNotIn('status', [Batch::STATUS_SOLD, Batch::STATUS_WASTED])
            ->chunkById(200, function ($batches) use (&$stats, $dryRun) {
                foreach ($batches as $batch) {
                    $outcome = $this->evaluateBatch($batch, $dryRun);
                    if (isset($stats[$outcome])) {
                        $stats[$outcome]++;
                    }
                }
            });

        // Flush semua cache katalog clearance (SKNF-01 & PBI-05) hanya jika bukan dry-run
        if (! $dryRun) {
            $this->flushCatalogCache();
        }

        return $stats;
    }

    /**
     * Flush semua entri cache katalog clearance.
     *
     * Strategi:
     *   - Driver Redis/Memcached dengan dukungan tag → flush via tag 'clearance_catalog'.
     *   - Driver lain (database/file) → hapus key satu per satu dari daftar meta-key.
     */
    public function flushCatalogCache(): void
    {
        try {
            // Redis atau Memcached dengan tag support
            Cache::tags(['clearance_catalog'])->flush();
        } catch (\BadMethodCallException|\Exception) {
            // Fallback untuk driver yang tidak mendukung tag
            $knownKeys = Cache::get(self::CACHE_PREFIX . '_known_keys', []);
            foreach ($knownKeys as $key) {
                Cache::forget($key);
            }
            Cache::forget(self::CACHE_PREFIX . '_known_keys');
        }
    }

    /**
     * Evaluasi satu batch dan perbarui status serta harga di database.
     *
     * Urutan prioritas (docs/DECISIONS-DISKON.md #6):
     *   1. daysLeft < 0  → STATUS_EXPIRED,   clearance_price = null  [PBI-06]
     *   2. qty_available <= 0 → STATUS_SOLD,  clearance_price = null
     *   3. masuk rentang diskon → STATUS_CLEARANCE, clearance_price dihitung [PBI-05]
     *   4. di luar rentang     → status dari statusFromDaysLeft(), clearance_price = null
     *
     * @return 'delisted'|'discounted'|'normalized'|'skipped'
     */
    public function evaluateBatch(Batch $batch, bool $dryRun = false): string
    {
        $daysLeft = $batch->daysLeft();

        // ── 1. PBI-06 Zero-Tolerance Auto-Delisting ──────────────────────────────
        if ($daysLeft < 0) {
            if (! $dryRun) {
                $batch->update([
                    'status'          => Batch::STATUS_EXPIRED,
                    'clearance_price' => null,
                ]);
            }

            return 'delisted';
        }

        // ── 2. Stok habis ────────────────────────────────────────────────────────
        if ((float) $batch->qty_available <= 0) {
            if (! $dryRun) {
                $batch->update([
                    'status'          => Batch::STATUS_SOLD,
                    'clearance_price' => null,
                ]);
            }

            return 'skipped';
        }

        // ── 3. Cari aturan diskon yang berlaku (PBI-04 & PBI-05) ─────────────────
        $applicableRule = $this->resolveApplicableRule($batch, $daysLeft);

        if ($applicableRule !== null && $applicableRule['discount_pct'] > 0) {
            $clearancePrice = $this->calculatePrice(
                (float) $batch->normal_price,
                (float) $applicableRule['discount_pct'],
                $applicableRule['min_price_floor'] !== null
                    ? (float) $applicableRule['min_price_floor']
                    : null
            );

            if (! $dryRun) {
                $batch->update([
                    'clearance_price' => $clearancePrice,
                    'status'          => Batch::STATUS_CLEARANCE,
                ]);
            }

            return 'discounted';
        }

        // ── 4. Di luar rentang diskon (> 7 hari) — kembalikan ke status normal ───
        if (! $dryRun) {
            $batch->update([
                'clearance_price' => null,
                'status'          => Batch::statusFromDaysLeft($daysLeft),
            ]);
        }

        return 'normalized';
    }

    /**
     * Menentukan aturan diskon yang paling cocok untuk satu batch.
     *
     * Algoritma (docs/DECISIONS-DISKON.md #2, #4):
     *   • Jika merchant punya ≥1 aturan aktif → pakai aturan merchant.
     *     – Filter: hanya aturan yang min_days ≤ daysLeft ≤ max_days.
     *     – Jika > 1 cocok → pilih discount_pct terbesar.
     *     – Jika sama → pilih min_days terkecil (paling mendesak).
     *     – Jika punya aturan tapi tidak ada yang cocok → null (tidak masuk clearance).
     *   • Jika merchant tidak punya aturan aktif → pakai DEFAULT_RULES sebagai fallback.
     *
     * @return array{discount_pct: float, min_price_floor: float|null}|null
     */
    public function resolveApplicableRule(Batch $batch, int $daysLeft): ?array
    {
        $batch->loadMissing('product.merchant');
        $merchant = $batch->product?->merchant;

        $merchantRules = $merchant
            ? $merchant->discountRules()->active()->get()
            : collect();

        // ── Gunakan aturan merchant jika ada ─────────────────────────────────────
        if ($merchantRules->isNotEmpty()) {
            $matched = $merchantRules->filter(
                fn (DiscountRule $rule) => $daysLeft >= $rule->min_days && $daysLeft <= $rule->max_days
            );

            if ($matched->isEmpty()) {
                // Punya aturan aktif, tapi sisa hari tidak masuk rentang manapun
                return null;
            }

            // Pilih aturan dengan diskon terbesar; seri pecahkan dengan min_days terkecil
            $bestRule = $matched
                ->sortBy([
                    ['discount_pct', 'desc'],
                    ['min_days',     'asc'],
                ])
                ->first();

            return [
                'discount_pct'    => (float) $bestRule->discount_pct,
                'min_price_floor' => $bestRule->min_price_floor !== null
                    ? (float) $bestRule->min_price_floor
                    : null,
            ];
        }

        // ── Fallback: aturan bawaan sistem ───────────────────────────────────────
        foreach (self::DEFAULT_RULES as $default) {
            if ($daysLeft >= $default['min_days'] && $daysLeft <= $default['max_days']) {
                return [
                    'discount_pct'    => (float) $default['discount_pct'],
                    'min_price_floor' => null,
                ];
            }
        }

        return null;
    }

    /**
     * Menghitung clearance_price berdasarkan rumus (docs/DECISIONS-DISKON.md #5):
     *
     *   clearance_price = max(round(normal_price × (1 − discount_pct/100)), min_price_floor ?? 0)
     *
     * Pembulatan ke bilangan bulat rupiah (tidak ada sen).
     *
     * @param  float      $normalPrice  Harga normal sebelum diskon
     * @param  float      $discountPct  Persentase diskon (0–100)
     * @param  float|null $floor        Batas harga terendah; null = tidak ada batas bawah
     * @return float                    Harga clearance dalam rupiah (integer)
     */
    public function calculatePrice(float $normalPrice, float $discountPct, ?float $floor): float
    {
        $discounted = (float) round($normalPrice * (1.0 - ($discountPct / 100.0)));

        if ($floor !== null && $discounted < $floor) {
            // Floor di atas harga normal tidak boleh menaikkan harga clearance melebihi harga normal.
            return round(min($floor, $normalPrice));
        }

        return max(0.0, round($discounted));
    }
}
