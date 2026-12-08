<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReportPeriodRequest;
use App\Services\ImpactCalculator;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * PBI-14 — Laporan finansial & cost recovery (SKF-12, UC-13).
 * Rute dipasangi auth + role:merchant + merchant.verified; data selalu milik toko yang login.
 */
class ReportController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    public function index(ReportPeriodRequest $request, ImpactCalculator $calculator): View
    {
        $merchant = $request->user()->merchant;
        if (! $merchant) {
            abort(403, 'Akun ini belum memiliki data toko merchant.');
        }

        $now = Carbon::now(self::TZ);
        $month = $request->filled('bulan')
            ? Carbon::createFromFormat('!Y-m', $request->validated('bulan'), self::TZ)->startOfMonth()
            : $now->copy()->startOfMonth();

        $from = $month->copy()->startOfMonth();
        $to = $month->copy()->endOfMonth();

        $daily = $calculator->dailyHistory($merchant, $month);

        return view('merchant.reports.index', [
            'merchant' => $merchant,
            'month' => $month,
            'summary' => $calculator->summary($merchant, $from, $to),
            'turnover' => $calculator->stockTurnover($merchant, $from, $to),
            'daily' => $daily,
            'dailyMax' => (float) $daily->max('recovered_revenue'),
            'monthly' => $calculator->monthlyHistory($merchant, $month, 6),
            'monthOptions' => collect(range(0, 11))->map(fn ($i) => $now->copy()->startOfMonth()->subMonths($i)),
        ]);
    }
}
