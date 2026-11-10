@extends('layouts.app')

@section('title', 'Katalog Pangan Clearance — PanganKita')
@section('page-title', '🌾 Katalog Pangan Clearance')
@section('page-subtitle', 'Produk berkualitas mendekati masa simpan akhir — hemat hingga 70%')

@section('content')
<div class="space-y-6">

    {{-- ═══════════════════════════════════════════════════════════════════════
         SKNF-07 — Banner Kepatuhan Keamanan Pangan (wajib tampil, PBI-05)
         ════════════════════════════════════════════════════════════════════ --}}
    <section
        class="rounded-xl border border-amber-300 bg-amber-50 p-4 shadow-sm"
        role="alert"
        aria-label="Peringatan keamanan konsumsi produk clearance"
    >
        <div class="flex items-start gap-3">
            <span
                aria-hidden="true"
                class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-amber-200 text-amber-900 text-base font-bold"
            >⚠️</span>
            <div>
                <h2 class="text-sm font-bold text-amber-950">
                    Perhatian Keamanan Konsumsi Produk Pangan Clearance (SKNF-07)
                </h2>
                <p class="mt-1 text-xs leading-relaxed text-amber-900">
                    Produk dalam katalog ini dijual dengan potongan harga dinamis karena mendekati masa simpan akhir.
                    <strong>Produk wajib segera dikonsumsi sebelum tanggal kedaluwarsa</strong>
                    yang tertera pada label kemasan demi menjaga mutu dan keamanan pangan Anda.
                    Tanggal kedaluwarsa yang tertera adalah batas akhir konsumsi yang aman.
                </p>
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════════════
         Filter Kategori
         ════════════════════════════════════════════════════════════════════ --}}
    @if ($categories->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2" role="navigation" aria-label="Filter kategori">
            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 mr-1">Kategori:</span>

            <a href="{{ route('catalog.clearance') }}"
               class="rounded-full px-3 py-1 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:outline-none
                      {{ empty($categoryId) ? 'bg-emerald-700 text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' }}"
               aria-current="{{ empty($categoryId) ? 'true' : 'false' }}">
                Semua
            </a>

            @foreach($categories as $category)
                <a href="{{ route('catalog.clearance', ['category_id' => $category->id]) }}"
                   class="rounded-full px-3 py-1 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:outline-none
                          {{ $categoryId == $category->id ? 'bg-emerald-700 text-white shadow-sm' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200' }}"
                   aria-current="{{ $categoryId == $category->id ? 'true' : 'false' }}">
                    {{ $category->name }}
                </a>
            @endforeach
        </div>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════════════
         Statistik ringkas
         ════════════════════════════════════════════════════════════════════ --}}
    @if ($batches->total() > 0)
        <p class="text-xs text-slate-500">
            Menampilkan <strong class="text-slate-700">{{ $batches->count() }}</strong>
            dari <strong class="text-slate-700">{{ $batches->total() }}</strong> produk clearance
            @if (!empty($categoryId))
                pada kategori yang dipilih
            @endif
            · Diurutkan berdasarkan tanggal kedaluwarsa terdekat
        </p>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════════════
         Grid Produk Clearance
         ════════════════════════════════════════════════════════════════════ --}}
    <div
        class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
        aria-label="Daftar produk pangan clearance"
    >
        @forelse ($batches as $batch)
            @php
                $daysLeft    = $batch->daysLeft();
                $discountPct = $batch->discountPercentage();

                // Warna urgensi berdasarkan sisa hari
                $urgencyChipClass = match(true) {
                    $daysLeft <= 1 => 'bg-rose-600 text-white font-bold animate-pulse',
                    $daysLeft <= 3 => 'bg-amber-100 text-amber-900 font-semibold',
                    default        => 'bg-slate-100 text-slate-700',
                };
                $urgencyLabel = $daysLeft === 0 ? 'Hari Ini!' : "Sisa {$daysLeft} Hari";
            @endphp

            <article
                class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all duration-200"
                aria-label="{{ $batch->product->name }}"
            >
                {{-- ── Header kartu: badge diskon & urgensi ── --}}
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="status-chip bg-rose-100 text-rose-700 font-bold text-xs">
                            🏷 Hemat {{ $discountPct }}%
                        </span>
                        <span class="status-chip text-xs {{ $urgencyChipClass }}">
                            ⏳ {{ $urgencyLabel }}
                        </span>
                    </div>

                    {{-- ── Nama produk & toko ── --}}
                    <h3 class="font-bold text-slate-900 text-sm leading-snug line-clamp-2 mb-1">
                        {{ $batch->product->name }}
                    </h3>
                    <p class="text-xs text-slate-500 flex items-center gap-1 leading-relaxed">
                        <span aria-hidden="true">🏬</span>
                        <span>{{ $batch->product->merchant->store_name }}</span>
                        @if($batch->product->merchant->city)
                            <span class="text-slate-300">·</span>
                            <span class="text-slate-400">{{ $batch->product->merchant->city }}</span>
                        @endif
                    </p>

                    {{-- ── Info kedaluwarsa & stok ── --}}
                    <div class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600 space-y-1">
                        <div class="flex justify-between">
                            <span class="text-slate-400">Kedaluwarsa</span>
                            <span class="font-semibold text-slate-800">
                                {{ $batch->expiry_date->format('d M Y') }}
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Tersedia</span>
                            <span class="font-medium text-slate-800">
                                {{ number_format($batch->qty_available, 0) }}
                                {{ $batch->product->unit }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- ── Harga & tombol beli ── --}}
                <div class="mt-4 pt-3 border-t border-slate-100">
                    <div class="mb-3">
                        <span class="text-xs text-slate-400 line-through">
                            Rp{{ number_format($batch->normal_price, 0, ',', '.') }}
                        </span>
                        <div class="text-xl font-extrabold text-emerald-700">
                            Rp{{ number_format($batch->clearance_price, 0, ',', '.') }}
                        </div>
                    </div>

                    <a href="{{ route('catalog.clearance.show', $batch) }}"
                       class="block w-full rounded-md bg-emerald-700 py-2 text-center text-xs font-semibold text-white hover:bg-emerald-800 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-1"
                    >
                        Lihat Detail →
                    </a>
                </div>
            </article>

        @empty
            {{-- Keadaan kosong —katalog belum ada isi --}}
            <div class="col-span-full rounded-xl border border-slate-200 bg-white py-20 text-center">
                <span class="text-5xl block mb-3" aria-hidden="true">🌾</span>
                <p class="text-base font-semibold text-slate-700">
                    Belum ada produk pangan clearance saat ini.
                </p>
                <p class="mt-1 text-xs text-slate-400 max-w-sm mx-auto leading-relaxed">
                    Produk clearance diterbitkan otomatis setiap pergantian hari (pukul 00:01 WIB)
                    saat batch memasuki ambang batas masa simpan (0–7 hari).
                </p>
            </div>
        @endforelse
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         Pagination
         ════════════════════════════════════════════════════════════════════ --}}
    @if ($batches->hasPages())
        <div class="mt-6 flex justify-center">
            {{ $batches->links() }}
        </div>
    @endif

</div>
@endsection
