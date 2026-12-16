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
 * dan pemblokiran akses serta pencarian batch kedaluwarsa (PBI-06).
 */
class ClearanceCatalogController extends Controller
{
    /**
     * Menampilkan halaman daftar katalog publik Pangan Clearance.
     * Mendukung filter kategori dan pencarian kata kunci (PBI-06 & PBI-07).
     *
     * Cache Redis (SKNF-01): halaman di-cache selama 60 menit agar
     * respons ≤ 2 detik.
     *
     * Filter yang diterapkan oleh scope Batch::clearance():
     *   - status = 'clearance'
     *   - qty_available > 0
     *   - expiry_date >= hari ini (zero-tolerance PBI-06)
     *   - clearance_price IS NOT NULL
     */
    public function index(Request $request): View
    {
        $page       = max(1, $request->integer('page', 1));
        $categoryId = $request->input('category_id');
        $search     = trim((string) $request->input('search', $request->input('q', '')));
        $sort       = in_array($request->input('sort'), ['expiry', 'discount', 'price'], true)
            ? $request->input('sort')
            : 'expiry';
        $perPage    = 12;

        $searchHash = ! empty($search) ? md5($search) : 'none';
        $cacheKey   = DiscountEngine::CACHE_PREFIX . "p{$page}_cat_" . ($categoryId ?? 'all') . "_s_{$searchHash}_sort_{$sort}";

        $fetchData = function () use ($categoryId, $search, $sort, $perPage) {
            $query = Batch::query()
                ->clearance()
                ->with(['product.merchant', 'product.category']);

            match ($sort) {
                'price'    => $query->orderBy('clearance_price', 'asc')->orderBy('expiry_date', 'asc'),
                'discount' => $query->orderByRaw('CASE WHEN normal_price > 0 THEN (normal_price - clearance_price) / normal_price ELSE 0 END DESC')->orderBy('expiry_date', 'asc'),
                default    => $query->sortedByExpiry(),
            };

            if (! empty($categoryId)) {
                $query->whereHas('product', function ($q) use ($categoryId) {
                    $q->where('category_id', $categoryId);
                });
            }

            if (! empty($search)) {
                $query->whereHas('product', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhereHas('merchant', function ($mq) use ($search) {
                            $mq->where('store_name', 'like', "%{$search}%");
                        });
                });
            }

            $paginator = $query->paginate($perPage);

            return [
                'items'       => $paginator->items(),
                'total'       => $paginator->total(),
                'currentPage' => $paginator->currentPage(),
                'lastPage'    => $paginator->lastPage(),
                'perPage'     => $paginator->perPage(),
            ];
        };

        // SKNF-01: Cache respons ≤ 2 detik (dukung Redis/tag dan fallback driver non-tag seperti database/file)
        try {
            $cached = Cache::tags(['clearance_catalog'])
                ->remember($cacheKey, DiscountEngine::CACHE_TTL, $fetchData);
        } catch (\BadMethodCallException) {
            $knownKeys = Cache::get(DiscountEngine::CACHE_PREFIX . '_known_keys', []);
            if (! in_array($cacheKey, $knownKeys, true)) {
                $knownKeys[] = $cacheKey;
                Cache::put(DiscountEngine::CACHE_PREFIX . '_known_keys', $knownKeys, DiscountEngine::CACHE_TTL);
            }
            $cached = Cache::remember($cacheKey, DiscountEngine::CACHE_TTL, $fetchData);
        }

        // Rekonstruksi LengthAwarePaginator dari data cache
        $batches = new \Illuminate\Pagination\LengthAwarePaginator(
            $cached['items'],
            $cached['total'],
            $cached['perPage'],
            $cached['currentPage'],
            ['path' => route('catalog.clearance'), 'query' => $request->query()]
        );

        $categories = Category::orderBy('name')->get();

        return view('catalog.clearance', compact('batches', 'categories', 'categoryId', 'search', 'sort'));
    }

    /**
     * Menampilkan halaman detail satu produk clearance.
     *
     * PBI-06 Zero-Tolerance: tolak akses (404) jika batch:
     *   - sudah kedaluwarsa (isExpired())
     *   - stok habis
     *   - status bukan clearance (misal 'expired', 'normal', 'warning', 'critical')
     *   - clearance_price kosong
     *   - expiry_date < hari ini
     * Ini berlaku meskipun pembeli mengetahui URL-nya secara langsung.
     */
    public function show(Batch $batch): View
    {
        if (
            $batch->isExpired()
            || (float) $batch->qty_available <= 0
            || $batch->status !== Batch::STATUS_CLEARANCE
            || ! $batch->clearance_price
            || Carbon::today('Asia/Jakarta')->gt($batch->expiry_date)
        ) {
            abort(404, 'Produk pangan ini telah kedaluwarsa atau ditarik dari katalog demi kepatuhan keamanan pangan (Zero-Tolerance Expired Delisting).');
        }

        $batch->loadMissing(['product.merchant', 'product.category']);

        return view('catalog.show', compact('batch'));
    }
}
