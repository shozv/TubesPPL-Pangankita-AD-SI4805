@extends('layouts.app')

@section('title', 'Ubah Batch | PanganKita')
@section('page-title', 'Ubah batch')
@section('page-subtitle', 'Batch ' . $batch->lot_number . ' · ' . $batch->product->name)
@use('App\Services\BatchNumberService')

@push('header-actions')
    <a href="{{ route('merchant.inventory.index') }}" class="tombol-netral px-4 text-sm">Kembali ke inventaris</a>
@endpush

@section('content')
    @php
        $input = 'kolom mt-1 h-11 w-full px-3.5 text-sm';
        $label = 'block text-sm font-bold text-redup';
        // Tampilan nilai tetap; sengaja bukan input readonly agar readonly hanya muncul di tanggal batch kedaluwarsa.
        $fixed = 'mt-1 flex min-h-11 items-center break-all rounded border border-[#D5DFDF] bg-[#F7FAFA] px-3.5 text-sm text-tinta';
        $error = 'mt-1 text-xs text-rose-700';
        $invalid = fn (string $field) => $errors->has($field) ? 'aria-invalid=true aria-describedby=' . $field . '-error' : '';
        $level = $batch->shelfLifeLevel();
        $days = $batch->daysLeft();
        $levelChip = [
            'normal' => ['Normal', 'chip-netral'],
            'warning' => ['Warning', 'chip-peringatan'],
            'critical' => ['Critical', 'chip-kritis'],
            'expired' => ['Expired', 'chip-gelap'],
        ][$level];
        $statusChip = [
            'normal' => ['Stok biasa', 'chip-netral'],
            'warning' => ['Masa peringatan', 'chip-peringatan'],
            'critical' => ['Masa kritis', 'chip-kritis'],
            'clearance' => ['Tayang di clearance', 'chip-brand'],
            'expired' => ['Kedaluwarsa, tidak dijual', 'chip-gelap'],
            'sold' => ['Terjual habis', 'chip-netral'],
            'wasted' => ['Dibuang', 'chip-netral'],
        ][$batch->status] ?? [$batch->status, 'chip-netral'];
    @endphp

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-rose-500 bg-rose-100 px-4 py-3 text-sm font-bold text-rose-800" role="alert">
            Perubahan belum tersimpan. Periksa {{ $errors->count() }} isian bertanda merah.
        </div>
    @endif

    <div class="grid-form-samping grid gap-6">
        <form method="POST" action="{{ route('merchant.inventory.update', $batch) }}" class="space-y-5">
            @csrf
            @method('PUT')
            <input type="hidden" name="qty_awal" value="{{ old('qty_awal', $batch->qty_available) }}">

            <section class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                <h2 class="text-base font-extrabold text-tinta">Identitas batch</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <p class="{{ $label }}">Produk</p>
                        <p class="{{ $fixed }} font-bold">{{ $batch->product->name }} ({{ $batch->product->unit }})</p>
                        <p class="mt-1 text-xs text-redup">Produk tidak dapat dipindah. Bila salah memilih produk, hapus batch ini lalu buat batch baru.</p>
                    </div>
                    <div>
                        <p class="{{ $label }}">Nomor batch</p>
                        <p class="{{ $fixed }} font-mono font-bold">{{ $batch->lot_number }}</p>
                        <p class="mt-1 text-xs text-redup">
                            {{ BatchNumberService::isSystemNumber($batch->lot_number) ? 'Dibuat sistem dan tidak dapat diubah.' : 'Dicatat manual sebelum penomoran otomatis; tetap dipakai dan tidak dapat diubah.' }}
                        </p>
                    </div>
                    <div>
                        <label class="{{ $label }}" for="manufacturer_lot">LOT produsen (opsional)</label>
                        <input id="manufacturer_lot" type="text" name="manufacturer_lot" value="{{ old('manufacturer_lot', $batch->manufacturer_lot) }}" placeholder="Sesuai kemasan, contoh: L-231" maxlength="50" autocomplete="off" {!! $invalid('manufacturer_lot') !!} class="{{ $input }} font-mono placeholder:font-sans">
                        @error('manufacturer_lot') <p id="manufacturer_lot-error" class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                <h2 class="text-base font-extrabold text-tinta">Jumlah, harga, &amp; tanggal kedaluwarsa</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="{{ $label }}" for="qty_available">Kuantitas tersedia</label>
                        <input id="qty_available" type="number" name="qty_available" step="0.01" min="0" inputmode="decimal" value="{{ old('qty_available', rtrim(rtrim($batch->qty_available, '0'), '.')) }}" required aria-describedby="qty-hint" {!! $invalid('qty_available') !!} class="{{ $input }} angka">
                        <p id="qty-hint" class="mt-1 text-xs text-redup">Isi 0 bila stok habis terjual; batch ditandai terjual habis.</p>
                        @error('qty_available') <p id="qty_available-error" class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}" for="cost_price">Harga pokok / unit (Rp)</label>
                        <input id="cost_price" type="number" name="cost_price" step="1" min="0" inputmode="numeric" value="{{ old('cost_price', (int) $batch->cost_price) }}" required {!! $invalid('cost_price') !!} class="{{ $input }} angka">
                        @error('cost_price') <p id="cost_price-error" class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}" for="normal_price">Harga jual normal (Rp)</label>
                        <input id="normal_price" type="number" name="normal_price" step="1" min="0" inputmode="numeric" value="{{ old('normal_price', (int) $batch->normal_price) }}" required {!! $invalid('normal_price') !!} class="{{ $input }} angka">
                        @error('normal_price') <p id="normal_price-error" class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="{{ $label }}" for="expiry_date">Tanggal kedaluwarsa</label>
                        @if ($batch->isExpired())
                            <p class="mt-1 rounded-lg border border-amber-600 bg-amber-50 px-3 py-2 text-xs text-amber-900">Batch sudah kedaluwarsa. Tanggal hanya dapat dikoreksi lewat persetujuan Admin.</p>
                        @endif
                        <input id="expiry_date" type="date" name="expiry_date"
                               value="{{ old('expiry_date', $batch->expiry_date->toDateString()) }}"
                               @if ($batch->isExpired()) readonly @else min="{{ now()->toDateString() }}" @endif required
                               {!! $invalid('expiry_date') !!} class="{{ $input }} angka">
                        @error('expiry_date') <p id="expiry_date-error" class="{{ $error }}">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="tombol-utama px-7 text-sm">Simpan perubahan</button>
                <a href="{{ route('merchant.inventory.index') }}" class="tombol-netral px-6 text-sm">Batal</a>
            </div>
        </form>

        <aside class="space-y-4">
            <section aria-labelledby="judul-status-kini" class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                <h2 id="judul-status-kini" class="text-base font-extrabold text-tinta">Status batch saat ini</h2>
                <dl class="mt-3 space-y-2.5 text-sm">
                    <div class="flex items-center justify-between gap-3"><dt class="text-redup">Sisa hari</dt><dd class="angka font-extrabold text-tinta">{{ $days < 0 ? 'Lewat ' . abs($days) . ' hari' : 'H-' . $days }}</dd></div>
                    <div class="flex items-center justify-between gap-3"><dt class="text-redup">Tingkat masa simpan</dt><dd><span class="chip {{ $levelChip[1] }}">{{ $levelChip[0] }}</span></dd></div>
                    <div class="flex items-center justify-between gap-3"><dt class="text-redup">Status batch</dt><dd><span class="chip {{ $statusChip[1] }}">{{ $statusChip[0] }}</span></dd></div>
                    @if ($batch->clearance_price)
                        <div class="flex items-center justify-between gap-3"><dt class="text-redup">Harga clearance aktif</dt><dd class="angka font-extrabold text-brand-800">Rp{{ number_format((float) $batch->clearance_price, 0, ',', '.') }}</dd></div>
                    @endif
                </dl>
            </section>

            @unless ($batch->isExpired())
                @include('merchant.inventory._shelf-preview')
            @endunless

            <section aria-labelledby="judul-hapus-batch" class="rounded-xl border border-[#FDA4AF] bg-white p-5">
                <h2 id="judul-hapus-batch" class="text-base font-extrabold text-[#9F1239]">Hapus batch</h2>
                <p class="mt-1 text-sm text-redup">Penghapusan bersifat permanen. Batch yang sudah tercatat dalam pesanan pembeli tidak dapat dihapus.</p>
                <form method="POST" action="{{ route('merchant.inventory.destroy', $batch) }}" class="mt-4"
                      data-confirm="Hapus batch {{ $batch->lot_number }}?"
                      data-confirm-body="Data batch ini akan dihapus permanen dari inventaris toko Anda."
                      data-confirm-label="Ya, hapus batch" data-confirm-tone="danger">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="tombol-bahaya px-5 text-sm">Hapus batch ini</button>
                </form>
            </section>
        </aside>
    </div>
@endsection
