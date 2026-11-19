<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Nomor batch internal PBI-01 dengan format KODEKATEGORI-YYYYMMDD-NNNNNN (TD-09).
 * Nomor urut berlaku per toko, lintas produk dan kategori, tidak pernah direset, dan dicatat di batch_numbers.
 */
class BatchNumberService
{
    public const CATEGORY_CODES = [
        'Bakery'        => 'BKY',
        'Dairy'         => 'DAI',
        'Minuman'       => 'MIN',
        'Bahan Kering'  => 'BKR',
        'Sayur & Segar' => 'SSG',
    ];

    // Untuk kategori yang belum ada di daftar di atas, agar penyimpanan batch tidak gagal.
    public const FALLBACK_CODE = 'UMM';

    public static function categoryCode(?Category $category): string
    {
        if ($category === null) {
            return self::FALLBACK_CODE;
        }

        return self::CATEGORY_CODES[$category->name] ?? self::FALLBACK_CODE;
    }

    /** Bagian nomor yang sudah pasti sebelum disimpan, mis. "BKY-20261119". */
    public static function prefix(?Category $category, ?Carbon $date = null): string
    {
        $date ??= Carbon::now('Asia/Jakarta');

        return self::categoryCode($category) . '-' . $date->format('Ymd');
    }

    /** Membedakan nomor buatan sistem dari nomor yang diketik manual sebelum TD-09. */
    public static function isSystemNumber(string $lotNumber): bool
    {
        return preg_match('/^[A-Z]{3}-\d{8}-\d{6,}$/', $lotNumber) === 1;
    }

    /**
     * Simpan batch baru beserta nomornya dalam satu transaksi.
     * lot_number di $attributes selalu ditimpa; nomor dari browser tidak dipercaya.
     */
    public function createBatch(Product $product, array $attributes): Batch
    {
        $merchantId = $product->merchant_id;
        $prefix     = self::prefix($product->loadMissing('category')->category);

        return DB::transaction(function () use ($product, $attributes, $merchantId, $prefix) {
            // Baris merchant selalu ada, jadi kuncinya menggilirkan penomoran satu toko
            // sejak batch pertama, tanpa perebutan baris baru.
            DB::table('merchants')->where('id', $merchantId)->lockForUpdate()->value('id');

            $sequence = (int) DB::table('batch_numbers')
                ->where('merchant_id', $merchantId)
                ->lockForUpdate()
                ->max('sequence');

            // Lewati nomor yang kebetulan sudah diketik manual pada data lama.
            do {
                $sequence++;
                $lotNumber = sprintf('%s-%06d', $prefix, $sequence);
            } while ($this->usedInStore($merchantId, $lotNumber));

            $batch = $product->batches()->create(array_merge($attributes, ['lot_number' => $lotNumber]));

            // Indeks unik registri adalah jaminan terakhir: duplikat membatalkan seluruh transaksi.
            DB::table('batch_numbers')->insert([
                'merchant_id' => $merchantId,
                'sequence'    => $sequence,
                'lot_number'  => $lotNumber,
                'batch_id'    => $batch->id,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            return $batch;
        }, 3);
    }

    private function usedInStore(int $merchantId, string $lotNumber): bool
    {
        return Batch::query()
            ->where('lot_number', $lotNumber)
            ->whereHas('product', fn ($query) => $query->where('merchant_id', $merchantId))
            ->exists();
    }
}
