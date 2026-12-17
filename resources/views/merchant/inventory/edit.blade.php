@extends('layouts.app')

@section('title', 'Ubah Batch | PanganKita')
@section('page-title', 'Ubah batch')
@section('page-subtitle', 'Batch ' . $batch->lot_number . ' · ' . $batch->product->name)
@use('App\Services\BatchNumberService')

@push('header-actions')
    <a href="{{ route('merchant.inventory.index') }}" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Kembali ke inventaris</a>
@endpush

@section('content')
    @php
        $input = fn (string $field) => 'mt-1 w-full rounded-md border bg-white px-3 py-2 text-sm focus:border-emerald-700 '
            . ($errors->has($field) ? 'border-rose-500' : 'border-slate-300');
        $invalid = fn (string $field) => $errors->has($field) ? 'aria-invalid=true aria-describedby=' . $field . '-error' : '';
        $level = $batch->shelfLifeLevel();
        $days = $batch->daysLeft();
        $levelChip = [
            'normal' => ['Normal', 'bg-slate-100 text-slate-700'],
            'warning' => ['Warning', 'bg-amber-100 text-amber-800'],
            'critical' => ['Critical', 'bg-rose-100 text-rose-700'],
            'expired' => ['Expired', 'bg-slate-800 text-white'],
        ][$level];
    @endphp

    @if ($errors->any())
        <div class="mb-4 border-l-4 border-rose-600 bg-white px-4 py-3 text-sm text-rose-800" role="alert">
            Perubahan belum tersimpan. Periksa {{ $errors->count() }} isian bertanda merah.
        </div>
    @endif

    <div class="layout-form-aside grid gap-6">
        <form method="POST" action="{{ route('merchant.inventory.update', $batch) }}" class="space-y-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="qty_awal" value="{{ old('qty_awal', $batch->qty_available) }}">

            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-slate-900">Informasi produk</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <p class="text-sm font-medium text-slate-700">Produk</p>
                        <p class="mt-1 rounded-md border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-800">{{ $batch->product->name }}</p>
                        <p class="mt-1 text-xs text-slate-600">Produk tidak bisa dipindah. Bila salah produk, hapus batch ini lalu buat yang baru.</p>
                    </div>
                    <div>
                        <span class="text-sm font-medium text-slate-700">Nomor batch</span>
                        <p class="mt-1 rounded-md border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-sm text-slate-800">{{ $batch->lot_number }}</p>
                        <p class="mt-1 text-xs text-slate-600">
                            {{ BatchNumberService::isSystemNumber($batch->lot_number) ? 'Dibuat sistem dan tidak dapat diubah.' : 'Dicatat manual sebelum penomoran otomatis; tetap dipakai dan tidak dapat diubah.' }}
                        </p>
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="manufacturer_lot">LOT produsen <span class="font-normal text-slate-600">(opsional)</span></label>
                        <input id="manufacturer_lot" type="text" name="manufacturer_lot" value="{{ old('manufacturer_lot', $batch->manufacturer_lot) }}" placeholder="Sesuai kemasan, mis. L-231" maxlength="50" autocomplete="off" {!! $invalid('manufacturer_lot') !!} class="{{ $input('manufacturer_lot') }} font-mono placeholder:font-sans">
                        @error('manufacturer_lot') <p id="manufacturer_lot-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-slate-900">Jumlah dan harga</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="qty_available">Kuantitas</label>
                        <input id="qty_available" type="number" name="qty_available" step="0.01" min="0" inputmode="decimal" value="{{ old('qty_available', rtrim(rtrim($batch->qty_available, '0'), '.')) }}" required aria-describedby="qty-hint" {!! $invalid('qty_available') !!} class="{{ $input('qty_available') }}">
                        <p id="qty-hint" class="mt-1 text-xs text-slate-600">Isi 0 bila stok habis terjual; status menjadi sold.</p>
                        @error('qty_available') <p id="qty_available-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="cost_price">Harga pokok / unit (Rp)</label>
                        <input id="cost_price" type="number" name="cost_price" step="1" min="0" inputmode="numeric" value="{{ old('cost_price', (int) $batch->cost_price) }}" required {!! $invalid('cost_price') !!} class="{{ $input('cost_price') }}">
                        @error('cost_price') <p id="cost_price-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="normal_price">Harga jual normal (Rp)</label>
                        <input id="normal_price" type="number" name="normal_price" step="1" min="0" inputmode="numeric" value="{{ old('normal_price', (int) $batch->normal_price) }}" required {!! $invalid('normal_price') !!} class="{{ $input('normal_price') }}">
                        @error('normal_price') <p id="normal_price-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-slate-900">Tanggal</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="expiry_date">Tanggal kedaluwarsa</label>
                        @if ($batch->isExpired())
                            <p class="mt-1 border-l-4 border-amber-600 bg-white px-3 py-2 text-xs text-amber-900">Batch sudah kedaluwarsa. Tanggal hanya dapat dikoreksi lewat persetujuan Admin.</p>
                        @endif
                        <input id="expiry_date" type="date" name="expiry_date"
                               value="{{ old('expiry_date', $batch->expiry_date->toDateString()) }}"
                               @if ($batch->isExpired()) readonly @else min="{{ now()->toDateString() }}" @endif required
                               {!! $invalid('expiry_date') !!} class="{{ $input('expiry_date') }}">
                        @error('expiry_date') <p id="expiry_date-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <div class="flex flex-wrap gap-2">
                <button type="submit" class="rounded-md bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">Simpan perubahan</button>
                <a href="{{ route('merchant.inventory.index') }}" class="tap-target rounded-md border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            </div>
        </form>

        <aside class="space-y-4">
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-slate-900">Status saat ini</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-600">Sisa hari</dt><dd class="font-medium tabular-nums text-slate-900">{{ $days < 0 ? 'Lewat ' . abs($days) . ' hari' : 'H-' . $days }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-600">Tingkat masa simpan</dt><dd><span class="status-chip {{ $levelChip[1] }}">{{ $levelChip[0] }}</span></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-600">Status batch</dt><dd class="font-medium text-slate-900">{{ ucfirst($batch->status) }}</dd></div>
                    @if ($batch->clearance_price)
                        <div class="flex justify-between gap-3"><dt class="text-slate-600">Harga clearance</dt><dd class="font-semibold tabular-nums text-emerald-800">Rp{{ number_format((float) $batch->clearance_price, 0, ',', '.') }}</dd></div>
                    @endif
                </dl>
            </div>

            @unless ($batch->isExpired())
                @include('merchant.inventory._shelf-preview')
            @endunless

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-rose-700">Hapus batch</h2>
                <p class="mt-1 text-sm text-slate-600">Penghapusan permanen. Batch yang sudah punya riwayat pesanan tidak dapat dihapus.</p>
                <form method="POST" action="{{ route('merchant.inventory.destroy', $batch) }}" class="mt-3"
                      data-confirm="Hapus batch {{ $batch->lot_number }}?"
                      data-confirm-body="Data batch dihapus permanen dari inventaris."
                      data-confirm-label="Hapus batch" data-confirm-tone="danger">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-md border border-rose-300 bg-white px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Hapus batch ini</button>
                </form>
            </div>
        </aside>
    </div>
@endsection
