@extends('layouts.app')

@section('title', 'Katalog Pangan Clearance — PanganKita')
@section('page-title', 'Katalog Pangan Clearance')
@section('page-subtitle', 'PBI-05 — Selamatkan pangan berkualitas dengan potongan harga dinamis')

@section('content')
<div class="space-y-6">

    {{-- SKNF-07: Banner Kepatuhan Keamanan Pangan & Kewajiban Konsumsi --}}
    <section class="rounded-xl border border-amber-300 bg-amber-50 p-4 shadow-sm" role="alert">
        <div class="flex items-start gap-3">
            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-amber-200 text-amber-900 font-bold text-sm">⚠️</span>
            <div>
                <h2 class="text-sm font-bold text-amber-950">Perhatian Keamanan Konsumsi Produk Pangan Clearance (SKNF-07)</h2>
                <p class="text-xs text-amber-900 mt-1 leading-relaxed">
                    Produk dalam katalog ini dijual dengan potongan harga dinamis karena mendekati masa simpan akhir.
                    <strong>Produk wajib segera dikonsumsi sebelum tanggal kedaluwarsa</strong> yang tertera pada label kemasan demi menjaga mutu dan keamanan pangan Anda.
                </p>
            </div>
        </div>
    </section>

    {{-- Filter Kategori --}}
    @if ($categories->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 mr-1">Kategori:</span>
            <a href="{{ route('catalog.clearance') }}"
               class="rounded-full px-3 py-1 text-xs font-medium transition-colors {{ empty($categoryId) ? 'bg-emerald-700 text-white' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' }}">
                Semua
            </a>
            @foreach($categories as $category)
                <a href="{{ route('catalog.clearance', ['category_id' => $category->id]) }}"
                   class="rounded-full px-3 py-1 text-xs font-medium transition-colors {{ $categoryId == $category->id ? 'bg-emerald-700 text-white' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' }}">
                    {{ $category->name }}
                </a>
            @endforeach
        </div>
    @endif

    {{-- Grid Produk Clearance --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @forelse ($batches as $batch)
            @php
                $daysLeft = $batch->daysLeft();
                $discountPct = $batch->discountPercentage();
            @endphp
            <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-sm hover:shadow-md transition-shadow">
                <div>
                    {{-- Header Kartu: Badge Diskon & Sisa Hari --}}
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="status-chip bg-rose-100 text-rose-700 font-bold">
                            Hemat {{ $discountPct }}%
                        </span>
                        <span class="status-chip {{ $daysLeft <= 1 ? 'bg-rose-600 text-white font-bold' : ($daysLeft <= 3 ? 'bg-amber-100 text-amber-900 font-semibold' : 'bg-slate-100 text-slate-700') }}">
                            ⏳ Sisa {{ $daysLeft }} Hari
                        </span>
                    </div>

                    {{-- Nama & Toko --}}
                    <h3 class="font-bold text-slate-900 text-base leading-snug line-clamp-2">
                        {{ $batch->product->name }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-1 flex items-center gap-1">
                        <span>🏬</span> {{ $batch->product->merchant->store_name }}
                        @if($batch->product->merchant->city)
                            <span class="text-slate-400">· {{ $batch->product->merchant->city }}</span>
                        @endif
                    </p>

                    {{-- Info Masa Simpan & Stok --}}
                    <div class="mt-3 rounded-lg bg-slate-50 p-2.5 text-xs text-slate-600 space-y-1">
                        <div class="flex justify-between">
                            <span class="text-slate-400">Kedaluwarsa:</span>
                            <span class="font-semibold text-slate-800">{{ $batch->expiry_date->format('d M Y') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Sisa Stok:</span>
                            <span class="font-medium text-slate-800">{{ number_format($batch->qty_available, 0) }} {{ $batch->product->unit }}</span>
                        </div>
                    </div>
                </div>

                {{-- Bagian Bawah: Harga & Aksi Beli --}}
                <div class="mt-4 pt-3 border-t border-slate-100">
                    <div class="mb-3">
                        <span class="text-xs text-slate-400 line-through">
                            Rp{{ number_format($batch->normal_price, 0, ',', '.') }}
                        </span>
                        <div class="text-xl font-extrabold text-emerald-700">
                            Rp{{ number_format($batch->clearance_price, 0, ',', '.') }}
                        </div>
                    </div>

                    <button type="button"
                        class="w-full rounded-md bg-emerald-700 py-2 text-center text-xs font-semibold text-white hover:bg-emerald-800 transition-colors">
                        + Tambah ke Keranjang
                    </button>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-xl border border-slate-200 bg-white py-16 text-center">
                <span class="text-4xl block mb-2">🌾</span>
                <p class="text-base font-semibold text-slate-700">Belum ada produk pangan clearance saat ini.</p>
                <p class="text-xs text-slate-400 mt-1">Produk clearance akan otomatis terbit setiap pergantian hari saat stok memasuki ambang batas masa simpan.</p>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    <div class="mt-6">
        {{ $batches->links() }}
    </div>

</div>
@endsection

