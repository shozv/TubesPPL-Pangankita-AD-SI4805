<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\FefoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, FefoService $fefo): View|RedirectResponse
    {
        $user = $request->user();

        // Halaman utama pembeli adalah Katalog Pangan Clearance.
        if ($user->role === User::ROLE_BUYER) {
            $request->session()->reflash();

            return redirect()->route('catalog.clearance');
        }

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
