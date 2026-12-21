@extends('layouts.app')

@php
    $daysLeft = $batch->daysLeft();
    $discountPct = $batch->discountPercentage();
    $expiryShort = $batch->expiry_date->locale('id')->translatedFormat('d M Y');
    $expiryLong = $batch->expiry_date->locale('id')->translatedFormat('d F Y');
    $merchant = $batch->product->merchant;
    $unit = $batch->product->unit;
    $remainingLabel = match (true) {
        $daysLeft <= 0 => 'Berakhir hari ini, ' . $expiryShort,
        $daysLeft === 1 => 'Berakhir besok, ' . $expiryShort,
        default => 'Berakhir ' . $expiryShort,
    };
    $dayChip = $daysLeft <= 1 ? 'chip-kritis' : ($daysLeft <= 3 ? 'chip-peringatan-padat' : 'chip-netral');
    $maxQty = (int) $batch->qty_available;
@endphp

@section('title', $batch->product->name . ' · Pangan Clearance · PanganKita')
@section('page-title', 'Detail produk')
@section('page-subtitle', 'Konsumsi sebelum ' . $expiryShort)

@section('content')
<div class="mx-auto max-w-5xl">
    <a href="{{ route('catalog.clearance') }}" class="tautan inline-flex min-h-11 items-center text-sm font-bold">
        Kembali ke Katalog Clearance
    </a>

    <div class="mt-3 space-y-6">
        <section aria-label="Peringatan batas konsumsi" class="rounded-xl border border-[#F59E0B] bg-[#FEF3C7] p-4 text-sm text-[#92400E]">
            <h2 class="font-extrabold">Konsumsi sebelum batas tanggal kedaluwarsa</h2>
            <p class="mt-1 leading-relaxed">
                Batch ini mendekati akhir masa simpan. Wajib diambil dan dikonsumsi sebelum <strong class="angka font-extrabold">{{ $expiryLong }}</strong> untuk menjaga keamanan pangan.
            </p>
        </section>

        <div class="overflow-hidden rounded-2xl border border-[#D5DFDF] bg-white">
            <div class="grid md:grid-cols-[280px_minmax(0,1fr)]">
                <div class="panel-gelap flex flex-col justify-between bg-brand-800 p-6 text-white">
                    <div>
                        @if ($batch->product->category)
                            <span class="chip bg-white text-brand-900">{{ $batch->product->category->name }}</span>
                        @endif
                        <p class="mt-6 text-sm font-bold text-brand-300">Sisa masa simpan</p>
                        <p class="angka mt-1 text-5xl font-black tracking-tight">H-{{ max(0, $daysLeft) }}</p>
                        <p class="angka mt-1 text-sm text-brand-300">{{ $remainingLabel }}</p>
                    </div>
                    <div class="mt-8 border-t border-white/20 pt-4">
                        <p class="text-xs font-bold uppercase tracking-wider text-brand-300">Potongan aktif</p>
                        <p class="angka mt-0.5 text-2xl font-black">Hemat {{ $discountPct }}%</p>
                        <p class="mt-1 text-xs text-brand-300">Pengambilan mandiri di toko</p>
                    </div>
                </div>

                <div class="flex flex-col justify-between p-6 sm:p-8">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="chip chip-kritis-padat angka">Diskon {{ $discountPct }}%</span>
                            <span class="chip {{ $dayChip }} angka">{{ $daysLeft <= 0 ? 'Hari terakhir' : 'Sisa ' . $daysLeft . ' hari' }}</span>
                            <span class="chip chip-brand">Toko terverifikasi</span>
                        </div>

                        <h2 class="mt-3 break-words text-2xl font-extrabold leading-tight text-tinta sm:text-3xl">
                            {{ $batch->product->name }}
                        </h2>
                        <p class="mt-1.5 text-sm text-redup">
                            Mitra penjual: <strong class="font-extrabold text-tinta">{{ $merchant->store_name }}</strong>
                            @if ($merchant->city)
                                · {{ $merchant->city }}
                            @endif
                        </p>
                        @if (filled($batch->product->description))
                            <p class="mt-3 text-sm leading-relaxed text-redup">{{ $batch->product->description }}</p>
                        @endif

                        <dl class="mt-5 grid gap-3 rounded-xl border border-[#D5DFDF] bg-[#F7FAFA] p-4 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-bold text-redup">Nomor batch</dt>
                                <dd class="mt-0.5 break-all font-mono font-bold text-tinta">{{ $batch->lot_number }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold text-redup">Batas kedaluwarsa</dt>
                                <dd class="angka mt-0.5 font-extrabold text-[#9F1239]">{{ $expiryShort }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-bold text-redup">Stok tersedia</dt>
                                <dd class="angka mt-0.5 font-extrabold text-tinta">{{ number_format($batch->qty_available, 0, ',', '.') }} {{ $unit }}</dd>
                            </div>
                            @if ($batch->product->weight_kg_per_unit)
                                <div>
                                    <dt class="text-xs font-bold text-redup">Berat bersih per unit</dt>
                                    <dd class="angka mt-0.5 font-bold text-tinta">{{ number_format($batch->product->weight_kg_per_unit, 2, ',', '.') }} kg</dd>
                                </div>
                            @endif
                        </dl>

                        <div class="mt-6">
                            <div class="flex flex-wrap items-baseline gap-2.5">
                                <span class="angka text-3xl font-black text-brand-800">Rp{{ number_format($batch->clearance_price, 0, ',', '.') }}</span>
                                <span class="angka text-base text-redup line-through">Rp{{ number_format($batch->normal_price, 0, ',', '.') }}</span>
                            </div>
                            <p class="angka mt-1 text-sm font-semibold text-redup">
                                Anda menghemat Rp{{ number_format($batch->normal_price - $batch->clearance_price, 0, ',', '.') }} per {{ $unit }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 border-t border-[#D5DFDF] pt-5">
                        @if (auth()->user()?->role === 'buyer')
                            <form method="POST" action="{{ route('cart.add', $batch) }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                                @csrf
                                <div>
                                    <label for="qty" class="block text-sm font-bold text-redup">Jumlah (maks. <span class="angka">{{ $maxQty }}</span>)</label>
                                    <input
                                        type="number"
                                        id="qty"
                                        name="qty"
                                        min="1"
                                        max="{{ $maxQty }}"
                                        value="1"
                                        required
                                        class="kolom angka mt-1 h-11 w-28 px-3 text-center text-base font-extrabold"
                                    >
                                </div>
                                <button type="submit" class="tombol-utama flex-1 px-6 text-sm">
                                    Tambah ke Keranjang Belanja
                                </button>
                            </form>
                        @elseif (auth()->guest())
                            <div class="flex flex-wrap items-center gap-3">
                                <a href="{{ route('login') }}" class="tombol-utama flex-1 px-6 text-sm">Masuk untuk Membeli</a>
                                <a href="{{ route('buyer.register') }}" class="tombol-garis px-6 text-sm">Daftar pembeli</a>
                            </div>
                        @else
                            <p class="text-sm text-redup">Pembelian hanya tersedia untuk akun pembeli.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <p class="rounded-xl border border-[#D5DFDF] bg-white px-4 py-3 text-xs leading-relaxed text-redup">
            <strong class="font-extrabold text-tinta">Ketentuan penarikan otomatis:</strong> produk yang melewati tanggal kedaluwarsa langsung ditarik dari katalog publik dan tidak dapat dipesan. Data batch tetap tersimpan untuk audit dan riwayat inventaris.
        </p>
    </div>
</div>
@endsection
