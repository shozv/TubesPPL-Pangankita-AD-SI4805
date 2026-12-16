<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Services\ImpactCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * PBI-15 — Metrik penyelamatan pangan milik toko yang login (SKF-13).
 * Rute dipasangi auth + role:merchant + merchant.verified.
 */
class ImpactController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    public function index(Request $request, ImpactCalculator $calculator): View
    {
        $merchant = $request->user()->merchant;
        if (! $merchant) {
            abort(403, 'Akun ini belum memiliki data toko merchant.');
        }

        $now = Carbon::now(self::TZ);

        return view('merchant.impact.index', [
            'merchant' => $merchant,
            'total' => $calculator->foodSaved($merchant),
            'thisMonth' => $calculator->foodSaved($merchant, $now->copy()->startOfMonth(), $now->copy()->endOfMonth()),
            'monthly' => $calculator->monthlyFoodSaved($merchant, $now, 6),
            'products' => $calculator->topProducts($merchant, 5),
            'factor' => (float) config('impact.co2e_per_kg_food'),
        ]);
    }
}
