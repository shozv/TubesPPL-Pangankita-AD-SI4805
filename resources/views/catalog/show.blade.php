@extends('layouts.app')

@section('title', $batch->product->name . ' — Pangan Clearance · PanganKita')
@section('page-title', $batch->product->name)
@section('page-subtitle', 'Detail produk pangan clearance · Wajib dikonsumsi sebelum ' . $batch->expiry_date->format('d M Y'))

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    {{-- ═══════════════════════════════════════════════════════════════════════
         Navigasi balik ke katalog
         ════════════════════════════════════════════════════════════════════ --}}
    <div>
        <a href="{{ route('catalog.clearance') }}"
           class="inline-flex items-center gap-1 text-xs font-medium text-slate-500 hover:text-emerald-700 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 rounded"
        >
            <span aria-hidden="true">←</span> Kembali ke Katalog Pangan Clearance
        </a>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         SKNF-07 — Banner disclaimer keamanan konsumsi (wajib tampil di detail)
         ════════════════════════════════════════════════════════════════════ --}}
    <section
        class="rounded-xl border border-amber-300 bg-amber-50 p-4 shadow-sm"
        role="alert"
        aria-label="Peringatan keamanan konsumsi"
    >
        <div class="flex items-start gap-3">
            <span
                aria-hidden="true"
                class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-amber-200 text-amber-900 text-base font-bold"
            >⚠️</span>
            <div>
                <h2 class="text-sm font-bold text-amber-950">
                    Peringatan Keamanan Konsumsi (SKNF-07)
                </h2>
                <p class="mt-1 text-xs leading-relaxed text-amber-900">
                    Produk ini mendekati masa simpan akhir.
                    <strong>Wajib segera dikonsumsi sebelum tanggal
                    {{ $batch->expiry_date->format('d M Y') }}</strong>
                    demi menjaga keamanan dan mutu pangan Anda.
                    Tanggal kedaluwarsa yang tertera adalah batas akhir konsumsi yang aman.
                </p>
            </div>
        </div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════════════
         Kartu Detail Produk
         ════════════════════════════════════════════════════════════════════ --}}
    <div class="rounded-xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-0">

            {{-- Gambar produk (placeholder) --}}
            <div class="flex items-center justify-center bg-emerald-50 border-b md:border-b-0 md:border-r border-slate-100 min-h-56 p-8">
                <span class="text-7xl" aria-hidden="true">🌾</span>
            </div>

            {{-- Informasi produk --}}
            <div class="p-6 flex flex-col justify-between">
                <div>
                    {{-- Badge diskon & urgensi --}}
                    @php
                        $daysLeft    = $batch->daysLeft();
                        $discountPct = $batch->discountPercentage();
                        $urgencyClass = $daysLeft <= 1
                            ? 'bg-rose-600 text-white font-bold'
                            : 'bg-amber-100 text-amber-900 font-semibold';
                        $urgencyLabel = $daysLeft === 0 ? 'Hari Ini!' : "Sisa {$daysLeft} Hari";
                    @endphp

                    <div class="flex items-center gap-2 mb-3 flex-wrap">
                        <span class="status-chip bg-rose-100 text-rose-700 font-bold">
                            🏷 Hemat {{ $discountPct }}%
                        </span>
                        <span class="status-chip {{ $urgencyClass }}">
                            ⏳ {{ $urgencyLabel }}
                        </span>
                        @if($batch->product->category)
                            <span class="status-chip bg-slate-100 text-slate-600">
                                {{ $batch->product->category->name }}
                            </span>
                        @endif
                    </div>

                    {{-- Nama & toko --}}
                    <h1 class="text-2xl font-bold text-slate-900 leading-tight">
                        {{ $batch->product->name }}
                    </h1>
                    <p class="text-xs text-slate-500 mt-1 flex items-center gap-1">
                        <span aria-hidden="true">🏬</span>
                        Toko:
                        <span class="font-semibold text-slate-700">
                            {{ $batch->product->merchant->store_name }}
                        </span>
                        @if($batch->product->merchant->city)
                            <span class="text-slate-400">· {{ $batch->product->merchant->city }}</span>
                        @endif
                    </p>

                    {{-- Tabel info batch --}}
                    <div class="mt-4 rounded-lg bg-slate-50 px-3 py-2.5 text-xs text-slate-600 space-y-1.5">
                        <div class="flex justify-between">
                            <span class="text-slate-400">Nomor Lot</span>
                            <span class="font-mono font-medium text-slate-800">{{ $batch->lot_number }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Batas Kedaluwarsa</span>
                            <span class="font-bold text-rose-700">{{ $batch->expiry_date->format('d M Y') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400">Stok Tersedia</span>
                            <span class="font-semibold text-slate-800">
                                {{ number_format($batch->qty_available, 0) }}
                                {{ $batch->product->unit }}
                            </span>
                        </div>
                        @if($batch->product->weight_kg_per_unit)
                            <div class="flex justify-between">
                                <span class="text-slate-400">Berat per Unit</span>
                                <span class="font-medium text-slate-800">
                                    {{ number_format($batch->product->weight_kg_per_unit, 2) }} kg
                                </span>
                            </div>
                        @endif
                    </div>

                    {{-- Blok harga --}}
                    <div class="mt-5">
                        <div class="flex items-baseline gap-2">
                            <span class="text-xs text-slate-400 line-through">
                                Rp{{ number_format($batch->normal_price, 0, ',', '.') }}
                            </span>
                            <span class="text-xs text-rose-600 font-semibold">
                                Diskon {{ $discountPct }}%
                            </span>
                        </div>
                        <div class="text-3xl font-extrabold text-emerald-700 mt-0.5">
                            Rp{{ number_format($batch->clearance_price, 0, ',', '.') }}
                        </div>
                        <p class="mt-1 text-xs text-slate-400">
                            Hemat Rp{{ number_format($batch->normal_price - $batch->clearance_price, 0, ',', '.') }}
                            per {{ $batch->product->unit }}
                        </p>
                    </div>
                </div>

                {{-- Form Tambah ke Keranjang --}}
                <div class="mt-6 pt-4 border-t border-slate-100">
                    @if (auth()->user()?->role === 'buyer')
                        <form method="POST" action="{{ route('cart.add', $batch) }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                            @csrf
                            <div class="flex items-center gap-2">
                                <label for="qty" class="text-xs font-semibold text-slate-600">Jumlah:</label>
                                <input
                                    type="number"
                                    id="qty"
                                    name="qty"
                                    min="1"
                                    max="{{ (int) $batch->qty_available }}"
                                    value="1"
                                    class="w-20 rounded-md border border-slate-300 px-2.5 py-1.5 text-xs text-center font-semibold text-slate-800 focus:border-emerald-600 focus:outline-none focus:ring-1 focus:ring-emerald-600"
                                >
                            </div>

                            <button
                                type="submit"
                                class="flex-1 rounded-md bg-emerald-700 py-2.5 px-4 text-center text-xs font-semibold text-white hover:bg-emerald-800 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-1"
                            >
                                🛒 Tambah ke Keranjang Belanja
                            </button>
                        </form>
                    @elseif (auth()->guest())
                        <div class="flex flex-col sm:flex-row gap-3">
                            <a href="{{ route('login') }}" class="flex-1 rounded-md bg-emerald-700 py-2.5 text-center text-xs font-semibold text-white hover:bg-emerald-800 transition-colors">
                                Masuk untuk Membeli
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         Catatan kebijakan keamanan pangan (SKNF-07)
         ════════════════════════════════════════════════════════════════════ --}}
    <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-500 leading-relaxed">
        <strong class="text-slate-700">📋 Kebijakan Keamanan Pangan PanganKita (SKNF-07):</strong>
        Produk yang telah melampaui tanggal kedaluwarsa secara otomatis ditarik dari katalog
        dan tidak dapat dibeli (<em>zero-tolerance expired delisting</em>).
        Data batch tetap tersimpan di dalam sistem untuk keperluan audit dan pelaporan riwayat inventaris.
    </div>

</div>
@endsection
