<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Requests\StoreBatchRequest;
use App\Http\Requests\UpdateBatchRequest;
use App\Models\Batch;
use App\Models\Order;
use App\Models\Product;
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

        $productIds = $merchant->products()->pluck('id');

        $batches = Batch::query()
            ->with('product')
            ->whereIn('product_id', $productIds)
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->get();

        return view('merchant.inventory.index', [
            'merchant' => $merchant,
            'batches' => $batches,
            'products' => $merchant->products()->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $merchant = $this->currentMerchant($request);
        $productIds = $merchant->products()->pluck('id');

        $recentBatches = Batch::query()
            ->with('product')
            ->whereIn('product_id', $productIds)
            ->orderByDesc('created_at')
            ->limit(3)
            ->get();

        return view('merchant.inventory.create', [
            'merchant' => $merchant,
            'products' => $merchant->products()->orderBy('name')->get(),
            'recentBatches' => $recentBatches,
        ]);
    }

    public function store(StoreBatchRequest $request): RedirectResponse
    {
        $merchant = $this->currentMerchant($request);

        $product = Product::where('merchant_id', $merchant->id)
            ->findOrFail($request->integer('product_id'));

        $expiry = Carbon::parse($request->string('expiry_date')->toString());

        $batch = $product->batches()->create([
            'lot_number' => $request->string('lot_number')->toString(),
            'qty_available' => $request->input('qty_available'),
            'cost_price' => $request->input('cost_price'),
            'normal_price' => $request->input('normal_price'),
            'expiry_date' => $expiry,
            'status' => Batch::statusFromDaysLeft((int) Carbon::today()->diffInDays($expiry, false)),
            'received_at' => Carbon::now(),
        ]);

        return redirect()
            ->route('merchant.inventory.index')
            ->with('status', 'Batch '.$batch->lot_number.' tersimpan dengan status '.$batch->status.'.');
    }

    public function edit(Request $request, Batch $batch): View
    {
        $merchant = $this->currentMerchant($request);
        $this->ensureOwnedBy($merchant->id, $batch);

        return view('merchant.inventory.edit', [
            'merchant' => $merchant,
            'batch' => $batch->load('product'),
        ]);
    }

    public function update(UpdateBatchRequest $request, Batch $batch): RedirectResponse
    {
        $merchant = $this->currentMerchant($request);
        $this->ensureOwnedBy($merchant->id, $batch);

        $expiry = Carbon::parse($request->string('expiry_date')->toString());

        $batch->update([
            'lot_number' => $request->string('lot_number')->toString(),
            'qty_available' => $request->input('qty_available'),
            'cost_price' => $request->input('cost_price'),
            'normal_price' => $request->input('normal_price'),
            'expiry_date' => $expiry,
            // Status dihitung ulang, tidak pernah diambil dari input form.
            'status' => Batch::statusFromDaysLeft((int) Carbon::today()->diffInDays($expiry, false)),
        ]);

        return redirect()
            ->route('merchant.inventory.index')
            ->with('status', 'Batch '.$batch->lot_number.' diperbarui, status sekarang '.$batch->status.'.');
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
                ->with('error', 'Batch '.$batch->lot_number.' tidak bisa dihapus karena masih terikat pesanan aktif.');
        }

        $lot = $batch->lot_number;
        $batch->delete();

        return redirect()
            ->route('merchant.inventory.index')
            ->with('status', 'Batch '.$lot.' dihapus.');
    }

    private function ensureOwnedBy(int $merchantId, Batch $batch): void
    {
        abort_unless($batch->product->merchant_id === $merchantId, 404);
    }
}
