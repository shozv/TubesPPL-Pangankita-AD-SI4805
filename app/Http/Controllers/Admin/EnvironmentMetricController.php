<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ImpactCalculator;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * PBI-15 — Metrik lingkungan global seluruh platform untuk Admin (SKF-13).
 * Rute dipasangi auth + role:admin.
 */
class EnvironmentMetricController extends Controller
{
    public function index(ImpactCalculator $calculator): View
    {
        $now = Carbon::now('Asia/Jakarta');

        return view('admin.impact.index', [
            'total' => $calculator->foodSaved(),
            'thisMonth' => $calculator->foodSaved(null, $now->copy()->startOfMonth(), $now->copy()->endOfMonth()),
            'monthly' => $calculator->monthlyFoodSaved(null, $now, 6),
            'ranking' => $calculator->merchantRanking(10),
            'factor' => (float) config('impact.co2e_per_kg_food'),
        ]);
    }
}
