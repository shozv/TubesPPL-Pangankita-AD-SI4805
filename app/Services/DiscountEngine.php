<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\DiscountRule;
use Illuminate\Support\Carbon;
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
     * - 4–7 hari: 25%
     * - 2–3 hari: 50%
     * - 0–1 hari: 70%
     */
    public const DEFAULT_RULES = [
        ['min_days' => 4, 'max_days' => 7, 'discount_pct' => 25.0, 'min_price_floor' => null],
        ['min_days' => 2, 'max_days' => 3, 'discount_pct' => 50.0, 'min_price_floor' => null],
        ['min_days' => 0, 'max_days' => 1, 'discount_pct' => 70.0, 'min_price_floor' => null],
    ];

    /**
     * Memproses evaluasi dan penentuan harga clearance seluruh batch yang relevan.
     * Dijalankan oleh scheduler harian pukul 00:01 WIB.
     *
     * @return array{delisted: int, discounted: int, normalized: int, skipped: int}
     */
    public function processAllBatches(): array
    {
        $stats = [
            'delisted' => 0,
            'discounted' => 0,
            'normalized' => 0,
            'skipped' => 0,
        ];

        // Ambil semua batch yang belum berstatus final (sold/wasted)
        $batches = Batch::query()
            ->with('product.merchant')
            ->whereNotIn('status', [Batch::STATUS_SOLD, Batch::STATUS_WASTED])
            ->get();

        foreach ($batches as $batch) {
            $outcome = $this->evaluateBatch($batch);
            if (isset($stats[$outcome])) {
                $stats[$outcome]++;
            }
        }

        // Hapus cache katalog clearance (SKNF-01 & PBI-05)
        try {
            Cache::forget('clearance_catalog_page_1');
            Cache::forget('clearance_catalog_all');
        } catch (\Throwable $e) {
            // Abaikan jika cache store tidak mendukung operasi tertentu
        }

        return $stats;
    }

    /**
     * Evaluasi satu batch:
     * 1. Periksa apakah sudah kedaluwarsa (PBI-06: Auto-delisting zero-tolerance).
     * 2. Periksa apakah stok habis (status: sold).
     * 3. Cocokkan sisa hari dengan aturan diskon merchant/default (PBI-04 & PBI-05).
     */
    public function evaluateBatch(Batch $batch): string
    {
        $daysLeft = $batch->daysLeft();

        // PBI-06: Zero-Tolerance Auto-Delisting
        // Jika sisa hari negatif (< 0), batch dinyatakan expired dan ditarik dari katalog
        if ($daysLeft < 0) {
            $batch->update([
                'status' => Batch::STATUS_EXPIRED,
                'clearance_price' => null,
            ]);
            return 'delisted';
        }

        // Jika kuantitas habis
        if ((float) $batch->qty_available <= 0) {
            $batch->update([
                'status' => Batch::STATUS_SOLD,
                'clearance_price' => null,
            ]);
            return 'skipped';
        }

        // PBI-04 & PBI-05: Cari aturan diskon yang berlaku
        $applicableRule = $this->resolveApplicableRule($batch, $daysLeft);

        if ($applicableRule !== null && $applicableRule['discount_pct'] > 0) {
            $clearancePrice = $this->calculatePrice(
                (float) $batch->normal_price,
                (float) $applicableRule['discount_pct'],
                $applicableRule['min_price_floor'] !== null ? (float) $applicableRule['min_price_floor'] : null
            );

            $batch->update([
                'clearance_price' => $clearancePrice,
                'status' => Batch::STATUS_CLEARANCE,
            ]);

            return 'discounted';
        }

        // Di luar rentang diskon (misal > 7 hari), kembalikan ke harga normal
        $batch->update([
            'clearance_price' => null,
            'status' => Batch::statusFromDaysLeft($daysLeft),
        ]);

        return 'normalized';
    }

    /**
     * Menentukan aturan diskon yang cocok:
     * - Jika merchant memiliki aturan aktif di `discount_rules`, gunakan aturan tersebut.
     * - Jika cocok dengan lebih dari satu aturan, pilih diskon terbesar (jika sama, min_days terkecil).
     * - Jika merchant belum memiliki satupun aturan aktif, gunakan aturan default sistem.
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

        // 1. Jika merchant memiliki aturan aktif
        if ($merchantRules->isNotEmpty()) {
            $matched = $merchantRules->filter(function (DiscountRule $rule) use ($daysLeft) {
                return $daysLeft >= $rule->min_days && $daysLeft <= $rule->max_days;
            });

            if ($matched->isNotEmpty()) {
                // Aturan DECISIONS-DISKON.md #4:
                // Pilih discount_pct terbesar. Jika sama, pilih min_days terkecil.
                $bestRule = $matched->sort(function (DiscountRule $a, DiscountRule $b) {
                    if ((float) $a->discount_pct === (float) $b->discount_pct) {
                        return $a->min_days <=> $b->min_days;
                    }
                    return (float) $b->discount_pct <=> (float) $a->discount_pct;
                })->first();

                return [
                    'discount_pct' => (float) $bestRule->discount_pct,
                    'min_price_floor' => $bestRule->min_price_floor !== null ? (float) $bestRule->min_price_floor : null,
                ];
            }

            // Jika punya aturan aktif tapi sisa hari tidak masuk ke rentang manapun
            return null;
        }

        // 2. Fallback: Gunakan aturan bawaan sistem (DECISIONS-DISKON.md #2)
        foreach (self::DEFAULT_RULES as $default) {
            if ($daysLeft >= $default['min_days'] && $daysLeft <= $default['max_days']) {
                return [
                    'discount_pct' => (float) $default['discount_pct'],
                    'min_price_floor' => null,
                ];
            }
        }

        return null;
    }

    /**
     * Menghitung clearance_price berdasarkan rumus:
     * clearance_price = max(round(normal_price * (1 - discount_pct/100)), min_price_floor ?? 0)
     *
     * Pembulatan ke bilangan bulat rupiah (integer/round).
     */
    public function calculatePrice(float $normalPrice, float $discountPct, ?float $floor): float
    {
        $discounted = (float) round($normalPrice * (1.0 - ($discountPct / 100.0)));

        if ($floor !== null && $discounted < $floor) {
            return round($floor);
        }

        return max(0.0, round($discounted));
    }
}

