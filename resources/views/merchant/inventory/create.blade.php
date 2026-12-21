@extends('layouts.app')

@section('title', 'Tambah Batch | PanganKita')
@section('page-title', 'Tambah batch stok')
@section('page-subtitle', 'Catat barang masuk beserta tanggal kedaluwarsa; kode batch dibuat otomatis')
@use('App\Services\BatchNumberService')

@push('header-actions')
    <a href="{{ route('merchant.inventory.index') }}" class="tombol-netral px-4 text-sm">Kembali ke inventaris</a>
@endpush

@section('content')
    @php
        $input = 'kolom mt-1 h-11 w-full px-3.5 text-sm';
        $label = 'block text-sm font-bold text-redup';
        $error = 'mt-1 text-xs text-rose-700';
        $invalid = fn (string $field) => $errors->has($field) ? 'aria-invalid=true aria-describedby=' . $field . '-error' : '';
    @endphp

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-500 bg-rose-100 px-4 py-3 text-sm font-bold text-rose-800" role="alert">
            Batch belum tersimpan. Periksa {{ $errors->count() }} isian bertanda merah.
        </div>
    @endif

    @if ($products->isEmpty())
        <section class="rounded-xl border border-[#D5DFDF] bg-white p-10 text-center">
            <h2 class="text-lg font-extrabold text-tinta">Belum ada produk terdaftar</h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-redup">Setiap batch stok harus terhubung ke produk. Daftarkan produk toko Anda lebih dulu, lalu kembali ke halaman ini.</p>
            <a href="{{ route('merchant.products.index') }}#form-tambah" class="tombol-utama mt-5 px-6 text-sm">+ Buat produk baru</a>
        </section>
    @else
        <div class="grid-form-samping grid gap-6">
            <form method="POST" action="{{ route('merchant.inventory.store') }}" class="space-y-5">
                @csrf

                <section class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                    <h2 class="text-base font-extrabold text-tinta">Informasi produk</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="{{ $label }}" for="product_id">Produk</label>
                            <div class="mt-1 flex flex-wrap gap-2 sm:flex-nowrap">
                                <select id="product_id" name="product_id" required {!! $invalid('product_id') !!} class="kolom h-11 min-w-0 flex-1 px-3.5 text-sm font-semibold">
                                    <option value="">Pilih produk</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)
                                                data-batch-prefix="{{ BatchNumberService::prefix($product->category) }}"
                                                data-category="{{ $product->category?->name ?? 'Tanpa kategori' }}">{{ $product->name }} ({{ $product->unit }})</option>
                                    @endforeach
                                </select>
                                <a href="{{ route('merchant.products.index') }}#form-tambah" class="tombol-garis shrink-0 px-4 text-xs">+ Produk baru</a>
                            </div>
                            @error('product_id') <p id="product_id-error" class="{{ $error }}">{{ $message }}</p> @enderror
                        </div>
                        @php $selectedProduct = $products->firstWhere('id', (int) old('product_id')); @endphp
                        <div data-batch-preview="#product_id">
                            <span id="batch-number-label" class="{{ $label }}">Nomor batch</span>
                            <output for="product_id" aria-labelledby="batch-number-label" aria-describedby="batch-number-hint" class="mt-1 flex min-h-11 flex-wrap items-center gap-1 rounded border border-dashed border-garis bg-[#F7FAFA] px-3.5 text-sm">
                                <span data-batch-empty class="text-redup" @if ($selectedProduct) hidden @endif>Pilih produk dulu</span>
                                <span data-batch-code class="font-mono font-extrabold text-tinta" @unless ($selectedProduct) hidden @endunless>{{ $selectedProduct ? BatchNumberService::prefix($selectedProduct->category) . '-' : '' }}</span>
                                <span data-batch-seq class="text-xs text-redup" @unless ($selectedProduct) hidden @endunless>+ nomor urut toko</span>
                            </output>
                            <p id="batch-number-hint" class="mt-1 text-xs text-redup">
                                <span data-batch-source>{{ $selectedProduct ? 'Kode dari kategori ' . ($selectedProduct->category?->name ?? 'Tanpa kategori') . '. ' : '' }}</span>Nomor batch akan dibuat otomatis oleh sistem saat data disimpan.
                            </p>
                        </div>
                        <div>
                            <label class="{{ $label }}" for="manufacturer_lot">LOT produsen (opsional)</label>
                            <input id="manufacturer_lot" type="text" name="manufacturer_lot" value="{{ old('manufacturer_lot') }}" placeholder="Sesuai kemasan, contoh: L-231" maxlength="50" autocomplete="off" {!! $invalid('manufacturer_lot') !!} class="{{ $input }} font-mono placeholder:font-sans">
                            @error('manufacturer_lot') <p id="manufacturer_lot-error" class="{{ $error }}">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </section>

                <section class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                    <h2 class="text-base font-extrabold text-tinta">Jumlah, harga, &amp; tanggal kedaluwarsa</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="{{ $label }}" for="qty_available">Kuantitas masuk</label>
                            <input id="qty_available" type="number" name="qty_available" step="0.01" min="0.01" inputmode="decimal" value="{{ old('qty_available') }}" required placeholder="Contoh: 10" {!! $invalid('qty_available') !!} class="{{ $input }} angka">
                            @error('qty_available') <p id="qty_available-error" class="{{ $error }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}" for="cost_price">Harga pokok / unit (Rp)</label>
                            <input id="cost_price" type="number" name="cost_price" step="1" min="0" inputmode="numeric" value="{{ old('cost_price') }}" required placeholder="Contoh: 12000" {!! $invalid('cost_price') !!} class="{{ $input }} angka">
                            @error('cost_price') <p id="cost_price-error" class="{{ $error }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="{{ $label }}" for="normal_price">Harga jual normal (Rp)</label>
                            <input id="normal_price" type="number" name="normal_price" step="1" min="0" inputmode="numeric" value="{{ old('normal_price') }}" required placeholder="Contoh: 20000" {!! $invalid('normal_price') !!} class="{{ $input }} angka">
                            @error('normal_price') <p id="normal_price-error" class="{{ $error }}">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label class="{{ $label }}" for="expiry_date">Tanggal kedaluwarsa</label>
                            <input id="expiry_date" type="date" name="expiry_date" value="{{ old('expiry_date') }}" min="{{ now()->toDateString() }}" required {!! $invalid('expiry_date') !!} class="{{ $input }} angka">
                            @error('expiry_date') <p id="expiry_date-error" class="{{ $error }}">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-redup">Harga clearance dihitung otomatis dari harga jual normal mengikuti aturan diskon toko Anda.</p>
                </section>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="tombol-utama px-7 text-sm">Simpan batch</button>
                    <a href="{{ route('merchant.inventory.index') }}" class="tombol-netral px-6 text-sm">Batal</a>
                </div>
            </form>

            <aside class="space-y-4">
                @include('merchant.inventory._shelf-preview')

                @if ($recentBatches->isNotEmpty())
                    <section aria-labelledby="judul-entri-terakhir" class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                        <h2 id="judul-entri-terakhir" class="text-base font-extrabold text-tinta">{{ $recentBatches->count() }} entri terakhir toko</h2>
                        <ul class="mt-3 divide-y divide-[#D5DFDF] text-sm">
                            @foreach ($recentBatches as $recent)
                                <li class="flex items-center justify-between gap-3 py-2.5">
                                    <span class="font-mono text-xs font-bold text-tinta">{{ $recent->lot_number }}</span>
                                    <span class="angka text-xs text-redup">{{ rtrim(rtrim($recent->qty_available, '0'), '.') }} {{ $recent->product->unit }} · {{ $recent->created_at->translatedFormat('d M') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </aside>
        </div>
    @endif
@endsection
