<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Requests\StoreProductRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends MerchantController
{
    public function index(Request $request): View
    {
        $merchant = $this->currentMerchant($request);

        return view('merchant.products.index', [
            'merchant' => $merchant,
            'products' => $merchant->products()->with('category')->withCount('batches')->orderBy('name')->get(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $merchant = $this->currentMerchant($request);

        $merchant->products()->create($request->validated());

        return redirect()
            ->route('merchant.products.index')
            ->with('status', 'Produk "'.$request->string('name').'" berhasil ditambahkan.');
    }
}
