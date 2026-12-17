<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Requests\StoreBatchRequest;
use App\Http\Requests\UpdateBatchRequest;
use App\Models\Batch;
use App\Models\Product;
use App\Services\BatchNumberService;
use App\Services\DiscountEngine;
use App\Services\ExpiryNotificationService;
use App\Services\FefoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BatchController extends MerchantController
{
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
            'products'     => $merchant->products()->with('category')->orderBy('name')->get(),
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

        $batch = app(BatchNumberService::class)->createBatch($product, [
            'manufacturer_lot' => $request->filled('manufacturer_lot') ? $request->string('manufacturer_lot')->trim()->toString() : null,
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

        // PBI-03: jadwal harian (00:05) sudah lewat saat batch diinput, jadi ambang H-7/H-3/H-1 dicek sekarang.
        app(ExpiryNotificationService::class)->notifyFor($batch);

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

        // Batch yang sudah dibuang (wasted) tidak boleh diedit agar tidak hidup kembali lewat evaluateBatch().
        if ($batch->status === Batch::STATUS_WASTED) {
            return redirect()
                ->route('merchant.inventory.index')
                ->with('error', "Batch {$batch->lot_number} sudah ditandai terbuang dan tidak dapat diubah.");
        }

        $expiry   = Carbon::parse($request->string('expiry_date')->toString());
        $daysLeft = (int) Carbon::today()->diffInDays($expiry, false);

        $tersimpan = DB::transaction(function () use ($request, $batch, $expiry, $daysLeft) {
            $stokSekarang = (float) Batch::whereKey($batch->id)->lockForUpdate()->value('qty_available');

            // Checkout bisa mengurangi stok setelah form dibuka; angka lama di form tidak boleh menimpanya.
            if ($request->filled('qty_awal') && (float) $request->input('qty_awal') !== $stokSekarang) {
                return false;
            }

            $batch->update([
                'manufacturer_lot' => $request->filled('manufacturer_lot') ? $request->string('manufacturer_lot')->trim()->toString() : null,
                'qty_available' => $request->input('qty_available'),
                'cost_price'    => $request->input('cost_price'),
                'normal_price'  => $request->input('normal_price'),
                'expiry_date'   => $expiry,
                // Status dihitung ulang sementara; evaluateBatch() akan menyempurnakannya.
                'status'        => Batch::statusFromDaysLeft($daysLeft),
            ]);

            return true;
        });

        if (! $tersimpan) {
            return back()
                ->withInput($request->except(['qty_available', 'qty_awal']))
                ->withErrors(['qty_available' => 'Stok batch ini berubah sejak halaman dibuka. Periksa stok terbaru di bawah, lalu simpan lagi.']);
        }

        // PBI-05: Re-evaluasi clearance price setelah data berubah
        $engine = app(DiscountEngine::class);
        $engine->evaluateBatch($batch->fresh(['product.merchant']));
        $engine->flushCatalogCache();

        $batch->refresh();
        app(ExpiryNotificationService::class)->notifyFor($batch);

        return redirect()
            ->route('merchant.inventory.index')
            ->with('status', "Batch {$batch->lot_number} diperbarui, status sekarang {$batch->status}.");
    }

    public function destroy(Request $request, Batch $batch): RedirectResponse
    {
        $merchant = $this->currentMerchant($request);
        $this->ensureOwnedBy($merchant->id, $batch);

        $pesanTolak = "Batch {$batch->lot_number} sudah memiliki riwayat transaksi sehingga tidak dapat dihapus. Ubah kuantitas menjadi 0 bila stok sudah tidak ada.";

        // Perlindungan utama: FK order_items.batch_id RESTRICT. Pengecekan + lock di bawah
        // hanya memberi pesan yang ramah dan menghindari race dengan checkout.
        try {
            $terhapus = DB::transaction(function () use ($batch) {
                $terkunci = Batch::whereKey($batch->id)->lockForUpdate()->first();

                if ($terkunci === null || $terkunci->orderItems()->exists()) {
                    return false;
                }

                $terkunci->delete();

                return true;
            });
        } catch (QueryException $e) {
            // SQLSTATE 23000 = pelanggaran integritas (FK RESTRICT); selain itu lempar ulang.
            if ((string) $e->getCode() !== '23000') {
                throw $e;
            }
            $terhapus = false;
        }

        if (! $terhapus) {
            return redirect()
                ->route('merchant.inventory.index')
                ->with('error', $pesanTolak);
        }

        $lot = $batch->lot_number;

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
