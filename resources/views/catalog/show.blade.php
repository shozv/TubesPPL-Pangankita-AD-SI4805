@extends('layouts.app')

@section('title', $batch->product->name . ' — Pangan Clearance')
@section('page-title', $batch->product->name)
@section('page-subtitle', 'Detail produk pangan clearance · Wajib dikonsumsi sebelum ' . $batch->expiry_date->format('d M Y'))

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    {{-- Banner SKNF-07 --}}
    <section class="rounded-xl border border-amber-300 bg-amber-50 p-4 shadow-sm" role="alert">
        <div class="flex items-start gap-3">
            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-amber-200 text-amber-900 font-bold text-sm">⚠️</span>
            <div>
                <h2 class="text-sm font-bold text-amber-950">Peringatan Keamanan Konsumsi</h2>
                <p class="text-xs text-amber-900 mt-1">
                    Produk ini mendekati masa simpan akhir. <strong>Wajib segera dikonsumsi sebelum tanggal {{ $batch->expiry_date->format('d M Y') }}</strong> demi keamanan konsumsi Anda.
                </p>
            </div>
        </div>
    </section>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <div class="h-64 rounded-lg bg-emerald-50 border border-emerald-100 flex items-center justify-center text-5xl">
                🌾
            </div>
        </div>

        <div class="flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <span class="status-chip bg-rose-100 text-rose-700 font-bold">
                        Hemat {{ $batch->discountPercentage() }}%
                    </span>
                    <span class="status-chip {{ $batch->daysLeft() <= 1 ? 'bg-rose-600 text-white font-bold' : 'bg-amber-100 text-amber-900 font-semibold' }}">
                        ⏳ Sisa {{ $batch->daysLeft() }} Hari
                    </span>
                </div>

                <h1 class="text-2xl font-bold text-slate-900">{{ $batch->product->name }}</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Toko: <span class="font-semibold text-slate-700">{{ $batch->product->merchant->store_name }}</span>
                    @if($batch->product->merchant->city) ({{ $batch->product->merchant->city }}) @endif
                </p>

                <div class="mt-4 rounded-lg bg-slate-50 p-3 text-xs text-slate-600 space-y-1.5">
                    <div class="flex justify-between">
                        <span class="text-slate-400">Nomor Lot:</span>
                        <span class="font-mono font-medium text-slate-800">{{ $batch->lot_number }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Batas Kedaluwarsa:</span>
                        <span class="font-bold text-slate-800">{{ $batch->expiry_date->format('d M Y') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400">Tersedia:</span>
                        <span class="font-semibold text-slate-800">{{ number_format($batch->qty_available, 0) }} {{ $batch->product->unit }}</span>
                    </div>
                </div>

                <div class="mt-6">
                    <span class="text-xs text-slate-400 line-through">
                        Rp{{ number_format($batch->normal_price, 0, ',', '.') }}
                    </span>
                    <div class="text-3xl font-extrabold text-emerald-700">
                        Rp{{ number_format($batch->clearance_price, 0, ',', '.') }}
                    </div>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-100 flex gap-3">
                <a href="{{ route('catalog.clearance') }}" class="rounded-md border border-slate-300 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                    ← Kembali ke Katalog
                </a>
                <button type="button" class="flex-1 rounded-md bg-emerald-700 py-2.5 text-center text-xs font-semibold text-white hover:bg-emerald-800 transition-colors">
                    + Tambah ke Keranjang Belanja
                </button>
            </div>
        </div>
    </div>

</div>
@endsection

