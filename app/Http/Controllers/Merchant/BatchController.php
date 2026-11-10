<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Requests\StoreBatchRequest;
use App\Http\Requests\UpdateBatchRequest;
use App\Models\Batch;
use App\Models\Order;
use App\Models\Product;
use App\Services\DiscountEngine;
use App\Services\FefoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class BatchController extends MerchantController
{
    /** Status pesanan yang dianggap masih aktif, sehingga batch-nya tidak boleh dihapus. */
    private const ACTIVE_ORDER_STATUSES = [
        Order::STATUS_PENDING_PAYMENT,
        Order::STATUS_PAID,
        Order::STATUS_DISPUTED,
    ];

    public function index(Request $request): View
    {
        $merchant = $this->currentMerchant($request);

        // Urutan FEFO dipusatkan di FefoService (PBI-02), bukan diulang di controller.
        $batches = app(FefoService::class)->orderedBatchesForMerchant($merchant);

        return view('merchant.inventory.index', [
            'merchant' => $merchant,
            'batches'  => $batches,
            'products' => $merchant->products()->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $merchant   = $this->currentMerchant($request);
        $productIds = $merchant->products()->pluck('id');

        $recentBatches = Batch::query()
            ->with('product')
            ->whereIn('product_id', $productIds)
            ->orderByDesc('created_at')
            ->limit(3)
            ->get();

        return view('merchant.inventory.create', [
            'merchant'     => $merchant,
            'products'     => $merchant->products()->orderBy('name')->get(),
            'recentBatches'=> $recentBatches,
        ]);
    }

    /**
     * Simpan batch baru.
     *
     * PBI-05: Setelah batch disimpan, langsung evaluasi apakah masuk ambang clearance.
     * Ini memastikan batch yang diinput dengan expiry_date sudah di dalam rentang diskon
     * langsung tampil di katalog tanpa menunggu scheduler 00:01.
     * Cache katalog juga di-flush agar halaman katalog langsung menampilkannya.
     */
    public function store(StoreBatchRequest $request): RedirectResponse
    {
        $merchant = $this->currentMerchant($request);

        $product = Product::where('merchant_id', $merchant->id)
            ->findOrFail($request->integer('product_id'));

        $expiry   = Carbon::parse($request->string('expiry_date')->toString());
        $daysLeft = (int) Carbon::today()->diffInDays($expiry, false);

        $batch = $product->batches()->create([
            'lot_number'    => $request->string('lot_number')->toString(),
            'qty_available' => $request->input('qty_available'),
            'cost_price'    => $request->input('cost_price'),
            'normal_price'  => $request->input('normal_price'),
            'expiry_date'   => $expiry,
            'status'        => Batch::statusFromDaysLeft($daysLeft),
            'received_at'   => Carbon::now(),
        ]);

        // PBI-05: Evaluasi harga clearance langsung saat batch disimpan
        // agar tidak harus menunggu scheduler 00:01 untuk muncul di katalog.
        $engine = app(DiscountEngine::class);
        $outcome = $engine->evaluateBatch($batch->fresh(['product.merchant']));

        // Flush cache katalog jika batch baru masuk clearance
        if ($outcome === 'discounted') {
            $engine->flushCatalogCache();
        }

        $batch->refresh();
        $statusMsg = $outcome === 'discounted'
            ? "dan langsung masuk Katalog Pangan Clearance (diskon {$batch->discountPercentage()}%)"
            : "dengan status {$batch->status}";

        return redirect()
            ->route('merchant.inventory.index')
            ->with('status', "Batch {$batch->lot_number} tersimpan {$statusMsg}.");
    }

    public function edit(Request $request, Batch $batch): View
    {
        $merchant = $this->currentMerchant($request);
        $this->ensureOwnedBy($merchant->id, $batch);

        return view('merchant.inventory.edit', [
            'merchant' => $merchant,
            'batch'    => $batch->load('product'),
        ]);
    }

    /**
     * Perbarui batch.
     *
     * PBI-05: Sama seperti store(), setelah update langsung evaluasi kembali
     * sehingga perubahan harga/tanggal langsung tercermin di katalog clearance.
     */
    public function update(UpdateBatchRequest $request, Batch $batch): RedirectResponse
    {
        $merchant = $this->currentMerchant($request);
        $this->ensureOwnedBy($merchant->id, $batch);

        $expiry   = Carbon::parse($request->string('expiry_date')->toString());
        $daysLeft = (int) Carbon::today()->diffInDays($expiry, false);

        $batch->update([
            'lot_number'    => $request->string('lot_number')->toString(),
            'qty_available' => $request->input('qty_available'),
            'cost_price'    => $request->input('cost_price'),
            'normal_price'  => $request->input('normal_price'),
            'expiry_date'   => $expiry,
            // Status dihitung ulang sementara; evaluateBatch() akan menyempurnakannya.
            'status'        => Batch::statusFromDaysLeft($daysLeft),
        ]);

        // PBI-05: Re-evaluasi clearance price setelah data berubah
        $engine  = app(DiscountEngine::class);
        $outcome = $engine->evaluateBatch($batch->fresh(['product.merchant']));

        if (in_array($outcome, ['discounted', 'normalized'], true)) {
            $engine->flushCatalogCache();
        }

        $batch->refresh();

        return redirect()
            ->route('merchant.inventory.index')
            ->with('status', "Batch {$batch->lot_number} diperbarui, status sekarang {$batch->status}.");
    }

    public function destroy(Request $request, Batch $batch): RedirectResponse
    {
        $merchant = $this->currentMerchant($request);
        $this->ensureOwnedBy($merchant->id, $batch);

        $dipakaiPesananAktif = $batch->orderItems()
            ->whereHas('order', fn ($query) => $query->whereIn('status', self::ACTIVE_ORDER_STATUSES))
            ->exists();

        if ($dipakaiPesananAktif) {
            return redirect()
                ->route('merchant.inventory.index')
                ->with('error', "Batch {$batch->lot_number} tidak bisa dihapus karena masih terikat pesanan aktif.");
        }

        $lot = $batch->lot_number;
        $batch->delete();

        // Hapus cache katalog jika batch yang dihapus mungkin sedang terdaftar di sana
        app(DiscountEngine::class)->flushCatalogCache();

        return redirect()
            ->route('merchant.inventory.index')
            ->with('status', "Batch {$lot} dihapus.");
    }

    private function ensureOwnedBy(int $merchantId, Batch $batch): void
    {
        abort_unless($batch->product->merchant_id === $merchantId, 404);
    }
}
