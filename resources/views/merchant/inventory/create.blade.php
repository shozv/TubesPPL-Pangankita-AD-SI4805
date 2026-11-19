@extends('layouts.app')

@section('title', 'Tambah Batch | PanganKita')
@section('page-title', 'Tambah batch')
@section('page-subtitle', 'Catat barang masuk beserta tanggal kedaluwarsa; nomor batch dibuat sistem')
@use('App\Services\BatchNumberService')

@push('header-actions')
    <a href="{{ route('merchant.inventory.index') }}" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Kembali ke inventaris</a>
@endpush

@section('content')
    @php
        $input = fn (string $field) => 'mt-1 w-full rounded-md border bg-white px-3 py-2 text-sm focus:border-emerald-700 '
            . ($errors->has($field) ? 'border-rose-500' : 'border-slate-300');
        $invalid = fn (string $field) => $errors->has($field) ? 'aria-invalid=true aria-describedby=' . $field . '-error' : '';
    @endphp

    @if ($errors->any())
        <div class="mb-4 border-l-4 border-rose-600 bg-white px-4 py-3 text-sm text-rose-800" role="alert">
            Batch belum tersimpan. Periksa {{ $errors->count() }} isian bertanda merah.
        </div>
    @endif

    @if ($products->isEmpty())
        <div class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="title-display text-xl">Belum ada produk</h2>
            <p class="mt-1 text-sm text-slate-600">Batch selalu menempel ke produk. Buat produk dulu, lalu kembali ke halaman ini.</p>
            <a href="{{ route('merchant.products.index') }}#form-tambah" class="mt-4 inline-flex rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Buat produk</a>
        </div>
    @else
        <div class="layout-form-aside grid gap-6">
            <form method="POST" action="{{ route('merchant.inventory.store') }}" class="space-y-6">
                @csrf

                <section class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold text-slate-900">Informasi produk</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="text-sm font-medium text-slate-700" for="product_id">Produk</label>
                            <div class="flex flex-wrap gap-2 sm:flex-nowrap">
                                <select id="product_id" name="product_id" required {!! $invalid('product_id') !!} class="{{ $input('product_id') }}">
                                    <option value="">Pilih produk</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)
                                                data-batch-prefix="{{ BatchNumberService::prefix($product->category) }}"
                                                data-category="{{ $product->category?->name ?? 'Tanpa kategori' }}">{{ $product->name }} ({{ $product->unit }})</option>
                                    @endforeach
                                </select>
                                <a href="{{ route('merchant.products.index') }}#form-tambah" class="tap-target mt-1 shrink-0 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Produk baru</a>
                            </div>
                            @error('product_id') <p id="product_id-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                        </div>
                        @php $selectedProduct = $products->firstWhere('id', (int) old('product_id')); @endphp
                        <div data-batch-preview="#product_id">
                            <span class="text-sm font-medium text-slate-700" id="batch-number-label">Nomor batch</span>
                            <output for="product_id" class="mt-1 flex min-h-[38px] flex-wrap items-baseline gap-x-1 rounded-md border border-dashed border-slate-300 bg-slate-50 px-3 py-2 text-sm" aria-labelledby="batch-number-label" aria-describedby="batch-number-hint">
                                <span data-batch-empty class="text-slate-600" @if ($selectedProduct) hidden @endif>Pilih produk untuk melihat kode</span>
                                <span data-batch-code class="font-mono font-medium text-slate-900" @unless ($selectedProduct) hidden @endunless>{{ $selectedProduct ? BatchNumberService::prefix($selectedProduct->category) . '-' : '' }}</span>
                                <span data-batch-seq class="text-xs text-slate-600" @unless ($selectedProduct) hidden @endunless>+ nomor urut toko</span>
                            </output>
                            <p id="batch-number-hint" class="mt-1 text-xs text-slate-600">
                                <span data-batch-source>{{ $selectedProduct ? 'Kode dari kategori ' . ($selectedProduct->category?->name ?? 'Tanpa kategori') . '. ' : '' }}</span>Nomor batch akan dibuat otomatis oleh sistem saat data disimpan.
                            </p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-slate-700" for="manufacturer_lot">LOT produsen <span class="font-normal text-slate-600">(opsional)</span></label>
                            <input id="manufacturer_lot" type="text" name="manufacturer_lot" value="{{ old('manufacturer_lot') }}" placeholder="Sesuai kemasan, mis. L-231" maxlength="50" autocomplete="off" {!! $invalid('manufacturer_lot') !!} class="{{ $input('manufacturer_lot') }} font-mono placeholder:font-sans">
                            @error('manufacturer_lot') <p id="manufacturer_lot-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold text-slate-900">Jumlah dan harga</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="text-sm font-medium text-slate-700" for="qty_available">Kuantitas</label>
                            <input id="qty_available" type="number" name="qty_available" step="0.01" min="0.01" inputmode="decimal" value="{{ old('qty_available') }}" required {!! $invalid('qty_available') !!} class="{{ $input('qty_available') }}">
                            @error('qty_available') <p id="qty_available-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-medium text-slate-700" for="cost_price">Harga pokok / unit (Rp)</label>
                            <input id="cost_price" type="number" name="cost_price" step="1" min="0" inputmode="numeric" value="{{ old('cost_price') }}" required {!! $invalid('cost_price') !!} class="{{ $input('cost_price') }}">
                            @error('cost_price') <p id="cost_price-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="text-sm font-medium text-slate-700" for="normal_price">Harga jual normal (Rp)</label>
                            <input id="normal_price" type="number" name="normal_price" step="1" min="0" inputmode="numeric" value="{{ old('normal_price') }}" required {!! $invalid('normal_price') !!} class="{{ $input('normal_price') }}">
                            @error('normal_price') <p id="normal_price-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-slate-600">Harga clearance dihitung otomatis oleh sistem berdasarkan aturan diskon.</p>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold text-slate-900">Tanggal</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium text-slate-700" for="expiry_date">Tanggal kedaluwarsa</label>
                            <input id="expiry_date" type="date" name="expiry_date" value="{{ old('expiry_date') }}" min="{{ now()->toDateString() }}" required {!! $invalid('expiry_date') !!} class="{{ $input('expiry_date') }}">
                            @error('expiry_date') <p id="expiry_date-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </section>

                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="rounded-md bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">Simpan batch</button>
                    <a href="{{ route('merchant.inventory.index') }}" class="tap-target rounded-md border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
                </div>
            </form>

            <aside class="space-y-4">
                @include('merchant.inventory._shelf-preview')

                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold text-slate-900">Aturan validasi</h2>
                    <ul class="mt-2 list-disc space-y-1.5 pl-5 text-sm text-slate-600">
                        <li>Tanggal kedaluwarsa tidak boleh lewat</li>
                        <li>Kuantitas harus lebih dari 0</li>
                        <li>Nomor batch dibuat sistem, unik dalam satu toko, dan tetap setelah diubah</li>
                        <li>Batch dengan riwayat pesanan tidak dapat dihapus</li>
                    </ul>
                </div>

                @if ($recentBatches->isNotEmpty())
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <h2 class="text-sm font-semibold text-slate-900">{{ $recentBatches->count() }} entri terakhir</h2>
                        <ul class="mt-2 divide-y divide-slate-200 text-sm text-slate-600">
                            @foreach ($recentBatches as $recent)
                                <li class="flex justify-between gap-3 py-2">
                                    <span class="font-mono text-xs text-slate-800">{{ $recent->lot_number }}</span>
                                    <span class="tabular-nums">{{ rtrim(rtrim($recent->qty_available, '0'), '.') }} {{ $recent->product->unit }} · {{ $recent->created_at->translatedFormat('d M') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>
        </div>
    @endif
@endsection
