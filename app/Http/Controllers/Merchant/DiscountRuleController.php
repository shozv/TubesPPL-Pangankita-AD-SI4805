<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDiscountRuleRequest;
use App\Models\DiscountRule;
use App\Services\DiscountEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiscountRuleController extends Controller
{
    /**
     * Menampilkan daftar aturan diskon milik toko yang login (SKF-04).
     */
    public function index(Request $request): View
    {
        $merchant = $request->user()->merchant;
        if (! $merchant) {
            abort(403, 'Akun ini belum memiliki data toko merchant.');
        }

        $rules = $merchant->discountRules()
            ->orderBy('min_days', 'asc')
            ->get();

        $defaultRules = DiscountEngine::DEFAULT_RULES;

        return view('merchant.discount_rules.index', compact('rules', 'defaultRules', 'merchant'));
    }

    /**
     * Menyimpan aturan diskon baru untuk merchant.
     */
    public function store(StoreDiscountRuleRequest $request): RedirectResponse
    {
        $merchant = $request->user()->merchant;
        if (! $merchant) {
            abort(403, 'Akun ini belum memiliki data toko merchant.');
        }

        $merchant->discountRules()->create([
            'min_days' => $request->integer('min_days'),
            'max_days' => $request->integer('max_days'),
            'discount_pct' => $request->input('discount_pct'),
            'min_price_floor' => $request->input('min_price_floor'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('merchant.discount-rules.index')
            ->with('success', 'Aturan dynamic pricing bertingkat berhasil disimpan.');
    }

    /**
     * Memperbarui aturan diskon yang sudah ada.
     */
    public function update(StoreDiscountRuleRequest $request, DiscountRule $discountRule): RedirectResponse
    {
        $this->authorizeOwner($request, $discountRule);

        $discountRule->update([
            'min_days' => $request->integer('min_days'),
            'max_days' => $request->integer('max_days'),
            'discount_pct' => $request->input('discount_pct'),
            'min_price_floor' => $request->input('min_price_floor'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('merchant.discount-rules.index')
            ->with('success', 'Aturan diskon berhasil diperbarui.');
    }

    /**
     * Menghapus aturan diskon.
     */
    public function destroy(Request $request, DiscountRule $discountRule): RedirectResponse
    {
        $this->authorizeOwner($request, $discountRule);
        $discountRule->delete();

        return redirect()->route('merchant.discount-rules.index')
            ->with('success', 'Aturan diskon berhasil dihapus.');
    }

    /**
     * Validasi kepemilikan aturan diskon: penjual A tidak boleh mengutak-atik aturan penjual B.
     */
    private function authorizeOwner(Request $request, DiscountRule $rule): void
    {
        $merchant = $request->user()->merchant;
        if (! $merchant || $rule->merchant_id !== $merchant->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah aturan toko ini.');
        }
    }
}

