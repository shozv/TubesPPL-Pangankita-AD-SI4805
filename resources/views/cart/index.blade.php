@extends('layouts.app')

@section('title', 'Keranjang Belanja | PanganKita')
@section('page-title', 'Keranjang Belanja')
@section('page-subtitle', 'Produk dari toko yang berbeda dipisahkan otomatis menjadi pesanan tersendiri saat checkout.')

@section('content')
<div class="mx-auto max-w-6xl">
    @if ($cart->items->isEmpty())
        <section class="rounded-xl border border-[#D5DFDF] bg-white p-10 text-center">
            <h2 class="text-lg font-extrabold text-tinta">Keranjang belanja Anda masih kosong</h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-redup">Pilih bahan pangan layak konsumsi dari toko terverifikasi di katalog clearance.</p>
            <a href="{{ route('catalog.clearance') }}" class="tombol-utama mt-5 px-6 text-sm">Buka Katalog Clearance</a>
        </section>
    @else
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1.8fr)_minmax(0,1fr)]">
            <div class="space-y-5">
                @foreach ($groupedItems as $merchantId => $items)
                    @php
                        $merchant = $items->first()->batch->product->merchant;
                        $merchantSubtotal = $items->sum(fn ($i) => (float) ($i->batch->clearance_price ?? $i->batch->normal_price) * (float) $i->qty);
                        $merchantAddress = collect([$merchant->address, $merchant->city])->filter()->implode(', ');
                    @endphp
                    <section class="overflow-hidden rounded-xl border border-[#D5DFDF] bg-white">
                        <header class="flex flex-wrap items-center justify-between gap-2 border-b border-[#D5DFDF] bg-[#F7FAFA] px-5 py-3.5">
                            <div class="min-w-0">
                                <h2 class="break-words text-base font-extrabold text-tinta">{{ $merchant->store_name }}</h2>
                                @if ($merchantAddress !== '')
                                    <p class="text-xs text-redup">{{ $merchantAddress }}</p>
                                @endif
                            </div>
                            <span class="chip chip-brand">Ambil mandiri di toko</span>
                        </header>

                        <div class="divide-y divide-[#D5DFDF]">
                            @foreach ($items as $item)
                                @php
                                    $batch = $item->batch;
                                    $product = $batch->product;
                                    $effectivePrice = $batch->clearance_price ?? $batch->normal_price;
                                    $itemSubtotal = $effectivePrice * $item->qty;
                                    $daysLeft = $batch->daysLeft();
                                    $isExpired = $batch->isExpired();
                                    [$dayChip, $expiryTone] = match (true) {
                                        $isExpired => ['chip-gelap', 'text-[#9F1239]'],
                                        $daysLeft <= 1 => ['chip-kritis', 'text-[#9F1239]'],
                                        $daysLeft <= 3 => ['chip-peringatan', 'text-[#92400E]'],
                                        default => ['chip-netral', 'text-tinta'],
                                    };
                                    $canIncrease = $item->qty < $batch->qty_available && ! $isExpired;
                                @endphp
                                <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4 {{ $isExpired ? 'bg-[#FFF5F7]' : '' }}">
                                    <div class="min-w-[200px] flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="chip {{ $dayChip }} angka">{{ $isExpired ? 'Kedaluwarsa' : 'H-' . max(0, $daysLeft) }}</span>
                                            <span class="break-words font-extrabold text-tinta">{{ $product->name }}</span>
                                        </div>
                                        <p class="mt-1 text-xs text-redup">
                                            Batch <span class="font-mono text-tinta">{{ $batch->lot_number }}</span> · Kedaluwarsa <span class="angka font-bold {{ $expiryTone }}">{{ $batch->expiry_date->locale('id')->translatedFormat('d M Y') }}</span>
                                        </p>
                                        <div class="mt-1.5 flex items-baseline gap-2">
                                            <span class="angka text-sm font-extrabold text-brand-800">Rp{{ number_format($effectivePrice, 0, ',', '.') }}</span>
                                            @if ($batch->clearance_price && $batch->clearance_price < $batch->normal_price)
                                                <span class="angka text-xs text-redup line-through">Rp{{ number_format($batch->normal_price, 0, ',', '.') }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-3">
                                        <div class="flex items-center rounded-full border border-garis bg-white p-0.5">
                                            <form method="POST" action="{{ route('cart.update', $item) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="qty" value="{{ $item->qty - 1 }}">
                                                <button type="submit" @disabled($item->qty <= 1) aria-label="Kurangi jumlah {{ $product->name }}" class="flex size-11 items-center justify-center rounded-full text-base font-extrabold text-tinta hover:bg-[#F7FAFA] disabled:cursor-not-allowed disabled:opacity-40">-</button>
                                            </form>
                                            <span class="angka w-9 text-center text-sm font-extrabold text-tinta">{{ (int) $item->qty }}</span>
                                            <form method="POST" action="{{ route('cart.update', $item) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="qty" value="{{ $item->qty + 1 }}">
                                                <button type="submit" @disabled(! $canIncrease) aria-label="Tambah jumlah {{ $product->name }}" @unless ($canIncrease) title="Mencapai batas stok" @endunless class="flex size-11 items-center justify-center rounded-full text-base font-extrabold text-tinta hover:bg-[#F7FAFA] disabled:cursor-not-allowed disabled:opacity-40">+</button>
                                            </form>
                                        </div>

                                        <div class="w-24 text-right">
                                            <p class="angka text-sm font-extrabold text-tinta">Rp{{ number_format($itemSubtotal, 0, ',', '.') }}</p>
                                        </div>

                                        <form method="POST" action="{{ route('cart.destroy', $item) }}"
                                              data-confirm="Hapus {{ $product->name }} dari keranjang?"
                                              data-confirm-body="Item ini akan dikeluarkan dari daftar belanja Anda."
                                              data-confirm-label="Hapus item"
                                              data-confirm-tone="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="min-h-11 rounded px-2 text-xs font-extrabold text-[#BE123C] underline hover:text-[#9F1239]">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <footer class="flex items-center justify-between border-t border-[#D5DFDF] bg-[#F7FAFA] px-5 py-3 text-sm">
                            <span class="font-bold text-redup">Subtotal toko ini</span>
                            <span class="angka font-extrabold text-tinta">Rp{{ number_format($merchantSubtotal, 0, ',', '.') }}</span>
                        </footer>
                    </section>
                @endforeach
            </div>

            <aside class="space-y-4">
                <section aria-labelledby="judul-ringkasan" class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                    <h2 id="judul-ringkasan" class="text-base font-extrabold text-tinta">Ringkasan belanja</h2>
                    <dl class="mt-4 space-y-2.5 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-redup">Total item</dt>
                            <dd class="angka font-bold text-tinta">{{ (int) $totalItems }} item</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-redup">Harga normal</dt>
                            <dd class="angka text-redup line-through">Rp{{ number_format($totalNormal, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-redup">Total penghematan</dt>
                            <dd class="angka font-extrabold text-brand-800">-Rp{{ number_format($totalHemat, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between border-t border-[#D5DFDF] pt-3 text-base">
                            <dt class="font-extrabold text-tinta">Total bayar</dt>
                            <dd class="angka text-xl font-black text-tinta">Rp{{ number_format($totalClearance, 0, ',', '.') }}</dd>
                        </div>
                    </dl>

                    <div class="mt-5 space-y-2.5">
                        <a href="{{ route('checkout.index') }}" class="tombol-utama w-full text-sm">Lanjut ke checkout</a>
                        <a href="{{ route('catalog.clearance') }}" class="tombol-garis w-full text-sm">Tambah produk lain</a>
                    </div>
                </section>

                <p class="rounded-xl border border-[#D5DFDF] bg-white p-4 text-xs leading-relaxed text-redup">
                    <strong class="font-extrabold text-tinta">Penguncian stok:</strong> stok baru dikunci saat Anda membuat pesanan di halaman checkout, dengan waktu pembayaran 15 menit.
                </p>
            </aside>
        </div>
    @endif
</div>
@endsection
