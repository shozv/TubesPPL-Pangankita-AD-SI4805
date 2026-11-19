<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PublicCatalogController extends Controller
{
    /**
     * Menampilkan katalog publik Pangan Clearance dengan:
     * - Pencarian keyword nama produk / toko
     * - Filter kategori
     * - Filter produk paling kritis (H-1 & H-2)
     * - Filter rentang diskon
     * - Filter radius & Sortir jarak terdekat (Proximity Filter) menggunakan rumus Haversine
     */
    public function index(Request $request): View
    {
        $request->validate([
            'lat'    => ['nullable', 'numeric', 'between:-90,90'],
            'lng'    => ['nullable', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'numeric', 'min:0.1', 'max:50'],
        ]);

        $today = Carbon::today('Asia/Jakarta')->toDateString();

        // 1. Ekstraksi Parameter Pencarian & Filter
        $search = trim((string) $request->input('search', $request->input('q', '')));
        $categoryId = $request->input('category_id');
        $discountRange = $request->input('diskon');
        $tab = $request->input('tab', 'semua');
        $radius = $request->input('radius', 5); // default radius 5 km sesuai mockup
        $sort = $request->input('sort');

        // Koordinat pembeli (default lokasi: Coblong, Bandung)
        $userLat = $request->input('lat', -6.8957000);
        $userLng = $request->input('lng', 107.6191000);
        $hasLocation = ! is_null($userLat) && ! is_null($userLng) && is_numeric($userLat) && is_numeric($userLng);

        // 2. Kueri Dasar: Pangan Clearance Aktif (SKNF-07 Zero-Tolerance Expired)
        $query = Batch::query()
            ->select('batches.*')
            ->join('products', 'batches.product_id', '=', 'products.id')
            ->join('merchants', 'products.merchant_id', '=', 'merchants.id')
            ->where('merchants.verification_status', \App\Models\Merchant::STATUS_VERIFIED)
            ->join('categories', 'products.category_id', '=', 'categories.id')
            ->where('batches.qty_available', '>', 0)
            ->whereDate('batches.expiry_date', '>=', $today)
            ->whereNotIn('batches.status', [
                Batch::STATUS_EXPIRED,
                Batch::STATUS_SOLD,
                Batch::STATUS_WASTED,
            ])
            ->where(function ($q) {
                $q->where('batches.status', Batch::STATUS_CLEARANCE)
                    ->orWhereNotNull('batches.clearance_price');
            });

        // 3. Formula Haversine (Jarak Toko dalam KM)
        if ($hasLocation) {
            $haversineSql = '(6371 * acos(
                cos(radians(?)) * cos(radians(merchants.latitude)) 
                * cos(radians(merchants.longitude) - radians(?)) 
                + sin(radians(?)) * sin(radians(merchants.latitude))
            ))';
            $query->selectRaw("{$haversineSql} AS distance_km", [$userLat, $userLng, $userLat]);

            // Filter Radius jika diaktifkan (mis. tab terdekat atau slider radius)
            if ($tab === 'terdekat' && ! empty($radius) && is_numeric($radius)) {
                $query->having('distance_km', '<=', (float) $radius);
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

        // 9. Eksekusi Pagination
        $batches = $query->with(['product.category', 'product.merchant'])->paginate(12)->withQueryString();
        $categories = Category::orderBy('name')->get();

        $filters = [
            'search' => $search,
            'category_id' => (array) $categoryId,
            'discount_range' => $discountRange,
            'tab' => $tab,
            'radius' => $radius,
            'sort' => $effectiveSort,
            'latitude' => $userLat,
            'longitude' => $userLng,
        ];

        return view('public.catalog', compact('batches', 'categories', 'filters'));
    }
}

