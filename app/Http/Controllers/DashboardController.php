<?php

namespace App\Http\Controllers;

use App\Services\FefoService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, FefoService $fefo): View
    {
        $user = $request->user();
        $merchant = $user->merchant;

        $batches = collect();
        $urgentBatches = collect();

        if ($merchant) {
            $merchant->load('products');

            // Urutan FEFO satu sumber: FefoService (PBI-02), sama dengan halaman inventaris.
            $batches = $fefo->orderedBatchesForMerchant($merchant);
            $urgentBatches = $batches->take(5);
        }

        return view('dashboard', [
            'user' => $user,
            'merchant' => $merchant,
            'batches' => $batches,
            'urgentBatches' => $urgentBatches,
        ]);
    }
}
