@extends('layouts.app')

@section('title', 'Checkout | PanganKita')
@section('page-title', 'Checkout pesanan')
@section('page-subtitle', 'Stok dikunci setelah Anda mengonfirmasi pembuatan pesanan. Selesaikan pembayaran dalam waktu 15 menit.')

@section('content')
<div class="mx-auto max-w-5xl">
    @php $storeCount = count($groupedItems); @endphp
    <form method="POST" action="{{ route('checkout.process') }}"
          data-confirm="Buat pesanan dan kunci stok sekarang?"
          data-confirm-body="Stok di {{ $storeCount }} toko mitra akan dikunci selama 15 menit menunggu pembayaran Anda."
          data-confirm-label="Ya, buat pesanan">
        @csrf

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1.75fr)_minmax(0,1fr)]">
            <div class="space-y-5">
                <section class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-extrabold text-tinta">Metode pengambilan</h2>
                        <span class="chip chip-brand">Ambil mandiri di toko</span>
                    </div>
                    <p class="mt-2 text-sm text-redup">
                        Seluruh pesanan diambil langsung oleh pembeli di alamat masing-masing toko dengan menunjukkan kode QR atau OTP yang terbit setelah pembayaran lunas.
                    </p>
                </section>

                @foreach ($groupedItems as $merchantId => $items)
                    @php
                        $merchant = $items->first()->batch->product->merchant;
                        $merchantSubtotal = $items->sum(fn ($i) => (float) ($i->batch->clearance_price ?? $i->batch->normal_price) * (float) $i->qty);
                        $merchantAddress = collect([$merchant->address, $merchant->city])->filter()->implode(', ');
                    @endphp
                    <section class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#D5DFDF] pb-3">
                            <div class="min-w-0">
                                <h2 class="break-words text-base font-extrabold text-tinta">Pesanan {{ $loop->iteration }}: {{ $merchant->store_name }}</h2>
                                @if ($merchantAddress !== '')
                                    <p class="text-xs text-redup">{{ $merchantAddress }}</p>
                                @endif
                            </div>
                            <span class="chip chip-netral angka">{{ count($items) }} jenis produk</span>
                        </div>

                        <ul class="mt-3 divide-y divide-[#D5DFDF] text-sm">
                            @foreach ($items as $item)
                                @php
                                    $batch = $item->batch;
                                    $product = $batch->product;
                                    $effectivePrice = $batch->clearance_price ?? $batch->normal_price;
                                    $itemSubtotal = $effectivePrice * $item->qty;
                                @endphp
                                <li class="flex items-center justify-between gap-4 py-2.5">
                                    <div class="min-w-0">
                                        <p class="break-words font-bold text-tinta">{{ $product->name }}</p>
                                        <p class="text-xs text-redup">Batch <span class="font-mono text-tinta">{{ $batch->lot_number }}</span> · <span class="angka">{{ (int) $item->qty }} {{ $product->unit }} x Rp{{ number_format($effectivePrice, 0, ',', '.') }}</span></p>
                                    </div>
                                    <span class="angka shrink-0 font-extrabold text-tinta">Rp{{ number_format($itemSubtotal, 0, ',', '.') }}</span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-3 flex justify-between border-t border-[#D5DFDF] pt-3 text-sm">
                            <span class="font-bold text-redup">Subtotal toko ini</span>
                            <span class="angka font-extrabold text-tinta">Rp{{ number_format($merchantSubtotal, 0, ',', '.') }}</span>
                        </div>
                    </section>
                @endforeach

                <section class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                    <label for="checkout-note" class="block text-base font-extrabold text-tinta">Catatan untuk penjual (opsional)</label>
                    <textarea id="checkout-note" name="note" rows="3" aria-describedby="checkout-note-hint" class="kolom mt-2 w-full p-3 text-sm" placeholder="Contoh: diambil sore sekitar pukul 17.00 WIB">{{ old('note') }}</textarea>
                    <p id="checkout-note-hint" class="mt-1.5 text-xs text-redup">Catatan ini diteruskan ke seluruh toko mitra dalam transaksi Anda.</p>
                    @error('note')
                        <p class="mt-1 text-xs font-bold text-[#BE123C]">{{ $message }}</p>
                    @enderror
                </section>
            </div>

            <aside class="space-y-4">
                <section aria-labelledby="judul-bayar" class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                    <h2 id="judul-bayar" class="text-base font-extrabold text-tinta">Ringkasan pembayaran</h2>
                    <dl class="mt-4 space-y-2.5 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-redup">Subtotal produk</dt>
                            <dd class="angka font-bold text-tinta">Rp{{ number_format($subtotal, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-redup">Biaya layanan</dt>
                            <dd class="angka font-bold text-tinta">Rp{{ number_format($serviceFee, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-redup">Biaya pengiriman</dt>
                            <dd class="angka font-bold text-brand-800">Rp0 (Ambil mandiri)</dd>
                        </div>
                        <div class="flex justify-between border-t border-[#D5DFDF] pt-3 text-base">
                            <dt class="font-extrabold text-tinta">Total pembayaran</dt>
                            <dd class="angka text-xl font-black text-tinta">Rp{{ number_format($total, 0, ',', '.') }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 rounded-lg border border-[#F59E0B] bg-[#FEF3C7] p-3 text-xs leading-relaxed text-[#92400E]">
                        <strong class="font-extrabold">Batas waktu 15 menit:</strong> pesanan yang belum dibayar hingga batas waktu berakhir akan dibatalkan otomatis dan stok dikembalikan ke katalog.
                    </div>

                    <div class="mt-5 space-y-2.5">
                        <button type="submit" class="tombol-utama w-full text-sm">Buat pesanan &amp; bayar</button>
                        <a href="{{ route('cart.index') }}" class="tombol-garis w-full text-sm">Kembali ke keranjang</a>
                    </div>
                </section>

                <p class="rounded-xl border border-[#D5DFDF] bg-white p-4 text-xs leading-relaxed text-redup">
                    Dengan membuat pesanan, Anda memahami bahwa produk clearance harus diambil dan dikonsumsi sebelum tanggal kedaluwarsa yang tertera pada setiap item.
                </p>
            </aside>
        </div>
    </form>
</div>
@endsection
