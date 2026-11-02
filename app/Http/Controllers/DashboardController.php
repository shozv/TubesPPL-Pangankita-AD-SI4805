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
            $productIds = $merchant->products->pluck('id');

            $batches = Batch::query()
                ->whereIn('product_id', $productIds)
                ->with(['product.category'])
                ->orderBy('expiry_date')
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
