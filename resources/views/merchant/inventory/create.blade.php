@extends('layouts.app')

@section('title', 'Tambah Batch — PanganKita')
@section('page-title', 'Tambah Batch')
@section('page-subtitle', 'Catat barang masuk lengkap dengan nomor lot dan tanggal kedaluwarsa')

@push('header-actions')
    <a href="{{ route('merchant.inventory.index') }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">Kembali ke Inventaris</a>
@endpush

@section('content')
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            {!! implode('<br>', $errors->all()) !!}
        </div>
    @endif

    @if ($products->isEmpty())
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-sm text-slate-600">
                Belum ada produk. <a href="{{ route('merchant.products.index') }}" class="font-medium text-emerald-700 hover:underline">Buat produk dulu</a>,
                karena batch harus menempel ke produk.
            </p>
        </div>
    @else
        <div class="grid gap-6 xl:grid-cols-[1.5fr_1fr]">
            {{-- Form --}}
            <form method="POST" action="{{ route('merchant.inventory.store') }}" class="space-y-6">
                @csrf

                {{-- Informasi produk --}}
                <section class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold text-slate-900">Informasi produk</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="text-sm font-medium text-slate-700" for="product_id">Produk</label>
                            <div class="mt-1 flex gap-2">
                                <select id="product_id" name="product_id" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                                    <option value="">— pilih produk —</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>
                                            {{ $product->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <a href="{{ route('merchant.products.index') }}" class="shrink-0 rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">+ Produk Baru</a>
                            </div>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-slate-700" for="lot_number">Nomor lot / batch</label>
                            <input id="lot_number" type="text" name="lot_number" value="{{ old('lot_number') }}"
                                   placeholder="misal LOT-2026-11-01"
                                   required
                                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 font-mono text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                        </div>
                    </div>
                </section>

                {{-- Jumlah & harga --}}
                <section class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold text-slate-900">Jumlah &amp; harga</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label class="text-sm font-medium text-slate-700" for="qty_available">Kuantitas</label>
                            <input id="qty_available" type="number" name="qty_available" step="0.01" min="0.01"
                                   value="{{ old('qty_available') }}" required
                                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="text-sm font-medium text-slate-700" for="cost_price">Harga pokok / unit</label>
                            <input id="cost_price" type="number" name="cost_price" step="1" min="0"
                                   value="{{ old('cost_price') }}" required
                                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="text-sm font-medium text-slate-700" for="normal_price">Harga jual normal</label>
                            <input id="normal_price" type="number" name="normal_price" step="1" min="0"
                                   value="{{ old('normal_price') }}" required
                                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">Harga clearance dihitung otomatis oleh sistem berdasarkan aturan diskon.</p>
                </section>

                {{-- Tanggal --}}
                <section class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold text-slate-900">Tanggal</h2>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-medium text-slate-700" for="expiry_date">Tanggal kedaluwarsa</label>
                            <input id="expiry_date" type="date" name="expiry_date"
                                   value="{{ old('expiry_date') }}" min="{{ now()->toDateString() }}" required
                                   class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                        </div>
                    </div>
                </section>

                {{-- Actions --}}
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="rounded-md bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 transition-colors">Simpan Batch</button>
                    <a href="{{ route('merchant.inventory.index') }}" class="rounded-md border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition-colors">Batal</a>
                </div>
            </form>

            {{-- Aside panels --}}
            <aside class="space-y-4">
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <p class="text-sm font-semibold text-slate-900">Aturan validasi</p>
                    <ul class="mt-2 space-y-1.5 text-xs text-slate-600">
                        <li>· Tanggal kedaluwarsa tidak boleh lewat</li>
                        <li>· Kuantitas harus lebih dari 0</li>
                        <li>· Nomor lot wajib unik per produk</li>
                        <li>· Batch dengan pesanan aktif tidak dapat dihapus</li>
                    </ul>
                </div>

                @if($recentBatches->isNotEmpty())
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <p class="text-sm font-semibold text-slate-900">Riwayat {{ $recentBatches->count() }} entri terakhir</p>
                    <ul class="mt-2 space-y-2 text-xs text-slate-600">
                        @foreach($recentBatches as $recent)
                        <li class="flex justify-between">
                            <span class="font-mono">{{ $recent->lot_number }}</span>
                            <span>{{ rtrim(rtrim($recent->qty_available, '0'), '.') }} {{ $recent->product->unit }} · {{ $recent->created_at->format('d M') }}</span>
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif
            </aside>
        </div>
    @endif
@endsection
