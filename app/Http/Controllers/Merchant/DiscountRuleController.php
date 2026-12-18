<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDiscountRuleRequest;
use App\Models\Batch;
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
    public function store(StoreDiscountRuleRequest $request, DiscountEngine $engine): RedirectResponse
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

        $this->recalculateMerchantBatches($merchant->id, $engine);

        return redirect()->route('merchant.discount-rules.index')
            ->with('success', 'Aturan dynamic pricing bertingkat berhasil disimpan dan harga batch diperbarui.');
    }

    /**
     * Memperbarui aturan diskon yang sudah ada.
     */
    public function update(StoreDiscountRuleRequest $request, DiscountRule $discountRule, DiscountEngine $engine): RedirectResponse
    {
        $this->authorizeOwner($request, $discountRule);

        $discountRule->update([
            'min_days' => $request->integer('min_days'),
            'max_days' => $request->integer('max_days'),
            'discount_pct' => $request->input('discount_pct'),
            'min_price_floor' => $request->input('min_price_floor'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->recalculateMerchantBatches($discountRule->merchant_id, $engine);

        return redirect()->route('merchant.discount-rules.index')
            ->with('success', 'Aturan diskon berhasil diperbarui dan harga batch disesuaikan.');
    }

    /**
     * Menghapus aturan diskon.
     */
    public function destroy(Request $request, DiscountRule $discountRule, DiscountEngine $engine): RedirectResponse
    {
        $this->authorizeOwner($request, $discountRule);
        $merchantId = $discountRule->merchant_id;
        $discountRule->delete();

        $this->recalculateMerchantBatches($merchantId, $engine);

        return redirect()->route('merchant.discount-rules.index')
            ->with('success', 'Aturan diskon berhasil dihapus dan harga batch dievaluasi ulang.');
    }

    /**
     * Evaluasi ulang batch aktif milik merchant dan bersihkan cache katalog saat aturan berubah.
     */
    private function recalculateMerchantBatches(int $merchantId, DiscountEngine $engine): void
    {
        Batch::query()
            ->with('product.merchant.discountRules')
            ->whereHas('product', fn ($q) => $q->where('merchant_id', $merchantId))
            ->whereNotIn('status', [Batch::STATUS_EXPIRED, Batch::STATUS_SOLD, Batch::STATUS_WASTED])
            ->chunkById(100, function ($batches) use ($engine) {
                foreach ($batches as $batch) {
                    $engine->evaluateBatch($batch);
                }
            });

        $engine->flushCatalogCache();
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

