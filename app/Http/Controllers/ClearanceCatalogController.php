<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Category;
use App\Models\Merchant;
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
    private const DEFAULT_LAT = -6.8957;

    private const DEFAULT_LNG = 107.6191;

    /**
     * Katalog Pangan Clearance untuk tamu dan pembeli (satu halaman).
     * PBI-05/06: hanya batch terbit dari toko terverifikasi, tampilan utama di-cache 60 menit (SKNF-01).
     * PBI-07: pencarian produk/toko, filter kategori dan diskon, tab kritis, dan toko terdekat (Haversine).
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'lat'         => ['nullable', 'numeric', 'between:-90,90'],
            'lng'         => ['nullable', 'numeric', 'between:-180,180'],
            'radius'      => ['nullable', 'numeric', 'min:0.1', 'max:50'],
            'search'      => ['nullable', 'string', 'max:100'],
            'q'           => ['nullable', 'string', 'max:100'],
            'diskon'      => ['nullable', 'string', 'max:50'],
            'tab'         => ['nullable', 'string', 'max:50'],
            'sort'        => ['nullable', 'string', 'max:50'],
            'page'        => ['nullable', 'integer', 'min:1'],
            'category_id' => ['nullable', function (string $attribute, mixed $value, \Closure $fail): void {
                $items = is_array($value) ? $value : [$value];
                foreach ($items as $item) {
                    if (is_array($item) || filter_var($item, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
                        $fail('Kategori tidak valid.');

                        return;
                    }
                }
            }],
        ]);

        $today = Carbon::today('Asia/Jakarta')->toDateString();

        // 1. Ekstraksi Parameter Pencarian & Filter (terjamin aman dari input array/non-skalar)
        $search = trim((string) ($validated['search'] ?? $validated['q'] ?? ''));
        $categoryId = $validated['category_id'] ?? null;
        $discountRange = $validated['diskon'] ?? null;
        $tab = $validated['tab'] ?? 'semua';
        $radius = $validated['radius'] ?? 5; // default radius 5 km sesuai mockup
        $sort = $validated['sort'] ?? null;

        // Koordinat pembeli (default lokasi: Coblong, Bandung bila belum ada koordinat eksplisit / GPS)
        $hasExplicitLocation = isset($validated['lat'], $validated['lng']);
        $userLat = $hasExplicitLocation ? (float) $validated['lat'] : self::DEFAULT_LAT;
        $userLng = $hasExplicitLocation ? (float) $validated['lng'] : self::DEFAULT_LNG;
        $hasLocation = is_numeric($userLat) && is_numeric($userLng);

        // 2. Kueri Dasar: Pangan Clearance Aktif (SKNF-07 Zero-Tolerance Expired)
        $query = Batch::query()
            ->select('batches.*')
            ->join('products', 'batches.product_id', '=', 'products.id')
            ->join('merchants', 'products.merchant_id', '=', 'merchants.id')
            ->where('merchants.verification_status', Merchant::STATUS_VERIFIED)
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->where('batches.qty_available', '>', 0)
            ->whereDate('batches.expiry_date', '>=', $today)
            ->where('batches.status', Batch::STATUS_CLEARANCE)
            ->whereNotNull('batches.clearance_price');

        // 3. Formula Haversine (Jarak Toko dalam KM)
        if ($hasLocation) {
            $haversineSql = '(6371 * acos(
                cos(radians(?)) * cos(radians(merchants.latitude)) 
                * cos(radians(merchants.longitude) - radians(?)) 
                + sin(radians(?)) * sin(radians(merchants.latitude))
            ))';
            $query->selectRaw("{$haversineSql} AS distance_km", [$userLat, $userLng, $userLat]);

            // Filter Radius jika diaktifkan (pakai whereRaw agar kompatibel dengan SQLite maupun MySQL tanpa HAVING non-agregat)
            if ($tab === 'terdekat' && ! empty($radius) && is_numeric($radius)) {
                $query->whereNotNull('merchants.latitude')
                    ->whereNotNull('merchants.longitude')
                    ->whereRaw("{$haversineSql} <= (? + 0.0)", [$userLat, $userLng, $userLat, (float) $radius]);
            }
        } else {
            $query->selectRaw('NULL AS distance_km');
        }

        // 4. Pencarian Berdasarkan Nama Produk atau Nama Toko
        if (! empty($search)) {
            $keyword = '%'.$search.'%';
            $query->where(function ($q) use ($keyword) {
                $q->where('products.name', 'like', $keyword)
                    ->orWhere('merchants.store_name', 'like', $keyword);
            });
        }

        // 5. Filter Kategori Produk
        if (! empty($categoryId)) {
            if (is_array($categoryId)) {
                $query->whereIn('products.category_id', $categoryId);
            } else {
                $query->where('products.category_id', $categoryId);
            }
        }

        // 6. Filter Rentang Diskon
        // Rumus Diskon: ((normal_price - clearance_price) / normal_price) * 100
        $discountExpr = '(((batches.normal_price - COALESCE(batches.clearance_price, batches.normal_price)) / batches.normal_price) * 100)';
        if (! empty($discountRange)) {
            match ($discountRange) {
                '10_30' => $query->whereRaw("{$discountExpr} BETWEEN 10 AND 30"),
                '30_50' => $query->whereRaw("{$discountExpr} >= 30 AND {$discountExpr} <= 50"),
                'above_50' => $query->whereRaw("{$discountExpr} > 50"),
                default => null,
            };
        }

        // 7. Filter Tab Cepat: "kritis" (Masa simpan H-1 dan H-2)
        if ($tab === 'kritis') {
            $twoDaysAhead = Carbon::today('Asia/Jakarta')->addDays(2)->toDateString();
            $query->whereDate('batches.expiry_date', '<=', $twoDaysAhead);
        }

        // 8. Logika Pengurutan (Sorting)
        $effectiveSort = $sort ?? ($tab === 'terdekat' ? 'terdekat' : ($tab === 'kritis' ? 'expiry_asc' : 'expiry_asc'));

        switch ($effectiveSort) {
            case 'terdekat':
                if ($hasLocation) {
                    $query->orderByRaw('distance_km IS NULL')
                        ->orderBy('distance_km', 'asc');
                } else {
                    $query->orderBy('batches.expiry_date', 'asc');
                }
                break;
            case 'diskon_desc':
                $query->orderByRaw("{$discountExpr} DESC");
                break;
            case 'harga_asc':
                $query->orderByRaw('COALESCE(batches.clearance_price, batches.normal_price) ASC');
                break;
            case 'expiry_asc':
            default:
                $query->orderBy('batches.expiry_date', 'asc');
                break;
        }

        $page = max(1, (int) ($validated['page'] ?? 1));

        $filters = [
            'search'                => $search,
            'category_id'           => $categoryId ? (array) $categoryId : [],
            'discount_range'        => $discountRange,
            'tab'                   => $tab,
            'radius'                => $radius,
            'sort'                  => $effectiveSort,
            'latitude'              => $userLat,
            'longitude'             => $userLng,
            'has_explicit_location' => $hasExplicitLocation,
        ];

        $fetchData = function () use ($query, $page) {
            $paginator = $query->with(['product.category', 'product.merchant'])->paginate(12, ['*'], 'page', $page);

            return [
                'items'       => $paginator->items(),
                'total'       => $paginator->total(),
                'currentPage' => $paginator->currentPage(),
                'perPage'     => $paginator->perPage(),
            ];
        };

        // Hanya tampilan utama yang di-cache. Pencarian, filter, lokasi, dan nilai URL bebas langsung ke database,
        // supaya jumlah entri cache tetap kecil (satu per tab per hari).
        $isMainView = $search === ''
            && empty($categoryId)
            && empty($discountRange)
            && in_array($tab, ['semua', 'kritis'], true)
            && $effectiveSort === 'expiry_asc'
            && $page === 1
            && (float) $userLat === self::DEFAULT_LAT
            && (float) $userLng === self::DEFAULT_LNG;

        if (! $isMainView) {
            $cached = $fetchData();
        } else {
            // SKNF-01: Cache respons ≤ 2 detik (dukung Redis/tag dan fallback driver non-tag seperti database/file).
            // DiscountEngine membersihkannya saat stok/harga berubah.
            $cacheKey = DiscountEngine::CACHE_PREFIX . "{$today}_{$tab}";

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

        return view('catalog.clearance', compact('batches', 'categories', 'filters'));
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
        $batch->loadMissing(['product.merchant', 'product.category']);

        if (
            $batch->isExpired()
            || (float) $batch->qty_available <= 0
            || $batch->status !== Batch::STATUS_CLEARANCE
            || ! $batch->clearance_price
            || Carbon::today('Asia/Jakarta')->gt($batch->expiry_date)
            || $batch->product?->merchant?->verification_status !== Merchant::STATUS_VERIFIED
        ) {
            abort(404, 'Produk pangan ini telah kedaluwarsa atau ditarik dari katalog demi kepatuhan keamanan pangan (Zero-Tolerance Expired Delisting).');
        }

        return view('catalog.show', compact('batch'));
    }
}
