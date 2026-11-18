@extends('layouts.app')

@section('title', 'Ubah Batch — PanganKita')
@section('page-title', 'Ubah Batch')
@section('page-subtitle', 'Lot ' . $batch->lot_number . ' — ' . $batch->product->name)

@push('header-actions')
    <a href="{{ route('merchant.inventory.index') }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">Kembali ke Inventaris</a>
@endpush

@section('content')
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            {!! implode('<br>', $errors->all()) !!}
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-[1.5fr_1fr]">
        {{-- Form --}}
        <form method="POST" action="{{ route('merchant.inventory.update', $batch) }}" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Informasi produk --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-slate-900">Informasi produk</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="text-sm font-medium text-slate-700">Produk</label>
                        <p class="mt-1 rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">{{ $batch->product->name }}</p>
                        <p class="mt-1 text-xs text-slate-500">Produk tidak bisa dipindah; hapus batch lalu buat yang baru jika salah produk.</p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="lot_number">Nomor lot / batch</label>
                        <input id="lot_number" type="text" name="lot_number"
                               value="{{ old('lot_number', $batch->lot_number) }}" required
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
                        <input id="qty_available" type="number" name="qty_available" step="0.01" min="0"
                               value="{{ old('qty_available', rtrim(rtrim($batch->qty_available, '0'), '.')) }}" required
                               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="cost_price">Harga pokok / unit</label>
                        <input id="cost_price" type="number" name="cost_price" step="1" min="0"
                               value="{{ old('cost_price', (int) $batch->cost_price) }}" required
                               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="normal_price">Harga jual normal</label>
                        <input id="normal_price" type="number" name="normal_price" step="1" min="0"
                               value="{{ old('normal_price', (int) $batch->normal_price) }}" required
                               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                    </div>
                </div>
            </section>

            {{-- Tanggal --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-slate-900">Tanggal</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="expiry_date">Tanggal kedaluwarsa</label>
                        @if($batch->isExpired())
                            <p class="mt-1 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">Batch sudah kedaluwarsa. Tanggal hanya dapat dikoreksi lewat persetujuan Admin.</p>
                        @endif
                        <input id="expiry_date" type="date" name="expiry_date"
                               value="{{ old('expiry_date', $batch->expiry_date->toDateString()) }}"
                               @if($batch->isExpired()) readonly @else min="{{ now()->toDateString() }}" @endif required
                               class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                    </div>
                </div>
            </section>

            {{-- Actions --}}
            <div class="flex flex-wrap gap-2">
                <button type="submit" class="rounded-md bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 transition-colors">Simpan perubahan</button>
                <a href="{{ route('merchant.inventory.index') }}" class="rounded-md border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition-colors">Batal</a>
            </div>
        </form>

        {{-- Aside --}}
        <aside class="space-y-4">
            {{-- Current status --}}
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-sm font-semibold text-slate-900">Status saat ini</p>
                @php
                    $statusChipClass = match($batch->shelfLifeLevel()) {
                        'critical' => 'bg-rose-100 text-rose-700',
                        'warning' => 'bg-amber-100 text-amber-800',
                        'expired' => 'bg-slate-800 text-white',
                        default => 'bg-slate-100 text-slate-600',
                    };
                @endphp
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-slate-500">Sisa hari</dt><dd class="font-medium text-slate-900">
                        @if($batch->daysLeft() < 0) Lewat {{ abs($batch->daysLeft()) }} hari @else H-{{ $batch->daysLeft() }} @endif
                    </dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Status</dt><dd><span class="status-chip {{ $statusChipClass }}">{{ ucfirst($batch->shelfLifeLevel()) }}</span>@if($batch->status === 'clearance') <span class="status-chip bg-emerald-100 text-emerald-800">Clearance</span>@endif</dd></div>
                </dl>
            </div>

            {{-- Danger zone --}}
            <div class="rounded-xl border border-rose-200 bg-white p-5">
                <p class="text-sm font-semibold text-rose-700">Zona berbahaya</p>
                <p class="mt-1 text-xs text-slate-500">Menghapus batch bersifat permanen. Batch yang sudah memiliki riwayat transaksi tidak dapat dihapus.</p>
                <form method="POST" action="{{ route('merchant.inventory.destroy', $batch) }}"
                      onsubmit="return confirm('Hapus batch {{ $batch->lot_number }}?');" class="mt-3">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-md bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700 transition-colors">Hapus batch ini</button>
                </form>
            </div>
        </aside>
    </div>
@endsection
