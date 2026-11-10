<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ClearanceCatalogController extends Controller
{
    /**
     * Menampilkan katalog publik produk pangan clearance (PBI-05).
     * Menerapkan cache Redis (SKNF-01) dan filter zero-tolerance produk expired (PBI-06).
     */
    public function index(Request $request): View
    {
        $page = $request->integer('page', 1);
        $categoryId = $request->input('category_id');
        $cacheKey = "clearance_catalog_page_{$page}_cat_" . ($categoryId ?? 'all');

        // SKNF-01: Cache respon <= 2 detik
        $batches = Cache::remember($cacheKey, 60, function () use ($categoryId) {
            $query = Batch::query()
                ->clearance()
                ->with(['product.merchant', 'product.category'])
                ->sortedByExpiry();

            if (! empty($categoryId)) {
                $query->whereHas('product', function ($q) use ($categoryId) {
                    $q->where('category_id', $categoryId);
                });
            }

            return $query->paginate(12);
        });

        $categories = Category::all();

        return view('catalog.clearance', compact('batches', 'categories', 'categoryId'));
    }

    /**
     * Menampilkan detail produk clearance jika masih valid.
     * PBI-06: Menolak akses produk kedaluwarsa (Zero-tolerance).
     */
    public function show(Batch $batch): View
    {
        // PBI-06: Batasi akses jika sudah kedaluwarsa atau berstatus expired
        if ($batch->isExpired() || (float) $batch->qty_available <= 0 || $batch->status !== Batch::STATUS_CLEARANCE) {
            abort(404, 'Produk pangan ini telah kedaluwarsa atau ditarik dari katalog demi kepatuhan keamanan pangan (Zero-Tolerance Expired Delisting).');
        }

        $batch->loadMissing(['product.merchant', 'product.category']);

        return view('catalog.show', compact('batch'));
    }
}

