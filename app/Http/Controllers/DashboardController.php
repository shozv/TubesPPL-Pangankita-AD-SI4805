<?php

namespace App\Http\Controllers;

use App\Models\Batch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $merchant = $user->merchant;

        $batches = collect();
        $urgentBatches = collect();

        if ($merchant) {
            $merchant->load('products');

            $batches = Batch::query()
                ->with('product.category')
                ->whereIn('product_id', $merchant->products->pluck('id'))
                ->orderBy('expiry_date')
                ->orderBy('id')
                ->get();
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
