<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Category;
use App\Services\DiscountEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Mengelola tampilan publik Katalog Pangan Clearance (PBI-05)
 * dan pemblokiran akses batch kedaluwarsa (PBI-06).
 */
class ClearanceCatalogController extends Controller
{
    /**
     * Menampilkan halaman daftar katalog publik Pangan Clearance.
     *
     * Cache Redis (SKNF-01): halaman di-cache selama 60 menit agar
     * respons ≤ 2 detik bahkan saat trafik tinggi. Cache di-flush
     * oleh DiscountEngine setiap kali batch dievaluasi ulang.
     *
     * Filter yang diterapkan oleh scope Batch::clearance():
     *   - status = 'clearance'
     *   - qty_available > 0
     *   - expiry_date >= hari ini   (zero-tolerance PBI-06)
     *   - clearance_price IS NOT NULL
     */
    public function index(Request $request): View
    {
        $page       = max(1, $request->integer('page', 1));
        $categoryId = $request->input('category_id');
        $perPage    = 12;

        $cacheKey = DiscountEngine::CACHE_PREFIX . "p{$page}_cat_" . ($categoryId ?? 'all');

        // SKNF-01: Cache respons ≤ 2 detik — simpan data mentah (bukan paginator)
        // agar bisa di-serialize dengan aman oleh semua cache driver.
        $cached = Cache::tags(['clearance_catalog'])
            ->remember($cacheKey, DiscountEngine::CACHE_TTL, function () use ($categoryId, $perPage) {
                $query = Batch::query()
                    ->clearance()
                    ->with(['product.merchant', 'product.category'])
                    ->sortedByExpiry();

                if (! empty($categoryId)) {
                    $query->whereHas('product', function ($q) use ($categoryId) {
                        $q->where('category_id', $categoryId);
                    });
                }

                // Simpan sebagai array biasa agar tidak ada masalah serialisasi Paginator
                $paginator = $query->paginate($perPage);

                return [
                    'items'       => $paginator->items(),
                    'total'       => $paginator->total(),
                    'currentPage' => $paginator->currentPage(),
                    'lastPage'    => $paginator->lastPage(),
                    'perPage'     => $paginator->perPage(),
                ];
            });

        // Rekonstruksi LengthAwarePaginator dari data cache
        $batches = new \Illuminate\Pagination\LengthAwarePaginator(
            $cached['items'],
            $cached['total'],
            $cached['perPage'],
            $cached['currentPage'],
            ['path' => route('catalog.clearance'), 'query' => $request->query()]
        );

        // Kategori tidak di-cache karena jarang berubah dan datanya kecil
        $categories = Category::orderBy('name')->get();

        return view('catalog.clearance', compact('batches', 'categories', 'categoryId'));
    }

    /**
     * Menampilkan halaman detail satu produk clearance.
     *
     * PBI-06 Zero-Tolerance: tolak akses (404) jika batch:
     *   - sudah kedaluwarsa (isExpired())
     *   - stok habis
     *   - bukan berstatus clearance
     * Ini berlaku bahkan jika pembeli mengetahui URL-nya secara langsung.
     */
    public function show(Batch $batch): View
    {
        // Guard PBI-06: blokir akses ke batch yang tidak valid untuk dijual
        if (
            $batch->isExpired()
            || (float) $batch->qty_available <= 0
            || $batch->status !== Batch::STATUS_CLEARANCE
            || ! $batch->clearance_price
            || Carbon::today()->gt($batch->expiry_date)
        ) {
            abort(404, 'Produk pangan ini telah kedaluwarsa atau ditarik dari katalog demi kepatuhan keamanan pangan (Zero-Tolerance Expired Delisting).');
        }

        $batch->loadMissing(['product.merchant', 'product.category']);

        return view('catalog.show', compact('batch'));
    }
}
