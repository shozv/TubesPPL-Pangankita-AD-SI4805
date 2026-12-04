@extends('layouts.app')

@section('title', 'Checkout | PanganKita')
@section('page-title', 'Checkout')
@section('page-subtitle', 'Pesanan dikunci setelah kamu menekan tombol buat pesanan. Selesaikan pembayaran dalam 15 menit.')

@section('content')
<div class="mx-auto max-w-5xl">
    <form method="POST" action="{{ route('checkout.process') }}">
        @csrf

        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Kolom Kiri: Rincian Pesanan per Merchant & Pilihan Ambil Mandiri --}}
            <div class="space-y-5 lg:col-span-2">
                {{-- 1. Metode Pengambilan Mandiri (Self Pick-Up) --}}
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-slate-900">Metode Pengambilan</h2>
                    <div class="mt-3 flex items-start gap-3 rounded-lg border-2 border-emerald-600 bg-emerald-50/60 p-4">
                        <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-emerald-700 text-white">
                            <svg class="size-3.5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-7.5 7.5a1 1 0 0 1-1.4 0L3.3 9.7a1 1 0 1 1 1.4-1.4l3.8 3.8 6.8-6.8a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/>
                            </svg>
                        </span>
                        <div class="text-sm">
                            <p class="font-bold text-slate-900">Self pick-up di toko (Ambil Mandiri)</p>
                            <p class="text-slate-600 text-xs mt-0.5">Tunjukkan kode QR / OTP ke kasir atau staf toko untuk serah terima pesanan.</p>
                        </div>
                    </div>
                </section>

                {{-- 2. Daftar Pesanan per Toko --}}
                @foreach ($groupedItems as $merchantId => $items)
                    @php
                        $merchant = $items->first()->batch->product->merchant;
                        $merchantSubtotal = $items->sum(fn ($i) => (float) ($i->batch->clearance_price ?? $i->batch->normal_price) * (float) $i->qty);
                    @endphp
                    <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Pesanan {{ $loop->iteration }} — {{ $merchant->store_name }}</h2>
                                <p class="text-xs text-slate-500 mt-0.5">{{ $merchant->address }}, {{ $merchant->city }}</p>
                            </div>
                            <span class="status-chip bg-slate-100 text-slate-700 font-medium text-xs">{{ count($items) }} jenis produk</span>
                        </div>

                        <ul class="mt-3 divide-y divide-slate-100 text-sm">
                            @foreach ($items as $item)
                                @php
                                    $batch = $item->batch;
                                    $product = $batch->product;
                                    $effectivePrice = $batch->clearance_price ?? $batch->normal_price;
                                    $itemSubtotal = $effectivePrice * $item->qty;
                                @endphp
                                <li class="flex justify-between py-2.5">
                                    <div class="min-w-0 pr-4">
                                        <p class="font-medium text-slate-800 truncate">{{ $product->name }}</p>
                                        <p class="text-xs text-slate-500">Lot: {{ $batch->lot_number }} · {{ (int) $item->qty }} {{ $product->unit }} × Rp{{ number_format($effectivePrice, 0, ',', '.') }}</p>
                                    </div>
                                    <span class="font-semibold text-slate-900 shrink-0">Rp{{ number_format($itemSubtotal, 0, ',', '.') }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-3 flex justify-between border-t border-slate-100 pt-3 text-sm">
                            <span class="text-xs font-medium text-slate-600">Subtotal toko ini</span>
                            <span class="font-bold text-slate-900">Rp{{ number_format($merchantSubtotal, 0, ',', '.') }}</span>
                        </div>
                    </section>
                @endforeach

                {{-- 3. Catatan untuk Penjual --}}
                <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <label for="checkout-note" class="block text-sm font-bold uppercase tracking-wide text-slate-900">Catatan untuk Penjual</label>
                    <textarea id="checkout-note" name="note" rows="3" class="mt-2.5 w-full rounded-md border border-slate-300 p-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600" placeholder="Opsional, mis. ambil setelah jam 17.00 WIB"></textarea>
                    <p class="mt-1 text-xs text-slate-500">Catatan ini akan diteruskan ke seluruh toko mitra dalam pesanan Anda.</p>
                </section>
            </div>

            {{-- Kolom Kanan: Ringkasan Pembayaran & Tombol Bayar --}}
            <aside class="space-y-4 lg:col-span-1">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-slate-900">Ringkasan Pembayaran</h2>
                    <dl class="mt-4 space-y-2.5 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-slate-600">Subtotal produk</dt>
                            <dd class="font-medium text-slate-900">Rp{{ number_format($subtotal, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-600">Biaya layanan</dt>
                            <dd class="font-medium text-slate-900">Rp{{ number_format($serviceFee, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-600">Biaya pengiriman</dt>
                            <dd class="font-medium text-emerald-700">Rp0 (Self pick-up)</dd>
                        </div>
                        <div class="flex justify-between border-t border-slate-100 pt-3 text-base">
                            <dt class="font-bold text-slate-900">Total Pembayaran</dt>
                            <dd class="text-lg font-bold text-slate-900">Rp{{ number_format($total, 0, ',', '.') }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 rounded-lg bg-amber-50 border border-amber-200 p-3 text-xs text-amber-800 leading-relaxed">
                        <span class="font-bold">Batas Waktu Pembayaran:</span> 15 menit sejak tombol ditekan. Setelah itu pesanan otomatis dibatalkan dan stok dikembalikan ke katalog.
                    </div>

                    <button type="submit" class="mt-5 block w-full rounded-md bg-emerald-700 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-sm hover:bg-emerald-800 transition">
                        Buat Pesanan & Bayar
                    </button>

                    <a href="{{ route('cart.index') }}" class="mt-2 block w-full rounded-md border border-slate-300 px-4 py-2 text-center text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                        Kembali ke Keranjang
                    </a>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-4 text-xs text-slate-500 leading-relaxed">
                    Dengan melanjutkan checkout, Anda menyetujui bahwa produk clearance wajib diambil dan dikonsumsi sebelum tanggal kedaluwarsa demi kepatuhan keamanan pangan (SKNF-07).
                </div>
            </aside>
        </div>
    </form>
</div>
@endsection
