@extends('layouts.app')

@section('title', 'Keranjang Belanja | PanganKita')
@section('page-title', 'Keranjang Belanja')
@section('page-subtitle', 'Barang dari merchant berbeda dipisah menjadi pesanan sendiri.')

@section('content')
<div class="mx-auto max-w-6xl">
    @if ($cart->items->isEmpty())
        <div class="rounded-xl border border-slate-200 bg-white p-12 text-center shadow-sm">
            <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                <svg class="size-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                </svg>
            </div>
            <h2 class="mt-4 text-lg font-bold text-slate-900">Keranjang belanja Anda masih kosong</h2>
            <p class="mt-1 text-sm text-slate-600">Pilih bahan pangan berkualitas dengan diskon clearance di katalog kami.</p>
            <div class="mt-6 flex justify-center gap-3">
                <a href="{{ route('catalog.clearance') }}" class="rounded-md bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800">
                    Buka Katalog Clearance
                </a>
            </div>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Kolom Kiri: Daftar Item per Toko --}}
            <div class="space-y-6 lg:col-span-2">
                @foreach ($groupedItems as $merchantId => $items)
                    @php
                        $merchant = $items->first()->batch->product->merchant;
                        $merchantSubtotal = $items->sum(fn ($i) => (float) ($i->batch->clearance_price ?? $i->batch->normal_price) * (float) $i->qty);
                    @endphp
                    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                        <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50/50 px-5 py-3">
                            <div>
                                <p class="font-semibold text-slate-900">{{ $merchant->store_name }}</p>
                                <p class="text-xs text-slate-500">{{ $merchant->address }}, {{ $merchant->city }}</p>
                            </div>
                            <span class="status-chip bg-emerald-100 text-emerald-700 font-medium text-xs">Self pick-up</span>
                        </header>

                        <div class="divide-y divide-slate-100">
                            @foreach ($items as $item)
                                @php
                                    $batch = $item->batch;
                                    $product = $batch->product;
                                    $effectivePrice = $batch->clearance_price ?? $batch->normal_price;
                                    $itemSubtotal = $effectivePrice * $item->qty;
                                    $daysLeft = $batch->daysLeft();
                                    $isExpired = $batch->isExpired();
                                @endphp
                                <div class="flex flex-wrap items-center gap-4 px-5 py-4 {{ $isExpired ? 'bg-rose-50/40' : '' }}">
                                    {{-- Thumbnail Icon --}}
                                    <div class="flex size-14 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-100 to-lime-50 text-emerald-800 font-bold text-xs">
                                        {{ mb_substr($product->name, 0, 3) }}
                                    </div>

                                    {{-- Info Produk & Batch --}}
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2">
                                            <p class="font-semibold text-slate-900 truncate">{{ $product->name }}</p>
                                            @if ($isExpired)
                                                <span class="rounded bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold text-white">Kedaluwarsa</span>
                                            @endif
                                        </div>
                                        <p class="text-xs text-slate-500 mt-0.5">
                                            Lot: {{ $batch->lot_number }} · Exp: {{ $batch->expiry_date->format('d M Y') }}
                                            <span class="font-semibold {{ $daysLeft <= 1 ? 'text-rose-600' : ($daysLeft <= 3 ? 'text-amber-600' : 'text-slate-600') }}">
                                                (H-{{ max(0, $daysLeft) }})
                                            </span>
                                        </p>
                                        <div class="mt-1 flex items-baseline gap-2">
                                            <span class="text-sm font-bold text-emerald-700">Rp{{ number_format($effectivePrice, 0, ',', '.') }}</span>
                                            @if ($batch->clearance_price && $batch->clearance_price < $batch->normal_price)
                                                <span class="text-xs text-slate-400 line-through">Rp{{ number_format($batch->normal_price, 0, ',', '.') }}</span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Pengubah Kuantitas --}}
                                    <div class="flex items-center gap-1.5">
                                        {{-- Tombol Kurangi --}}
                                        @if ($item->qty > 1)
                                            <form method="POST" action="{{ route('cart.update', $item) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="qty" value="{{ $item->qty - 1 }}">
                                                <button type="submit" aria-label="Kurangi jumlah" class="flex size-8 items-center justify-center rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50">
                                                    −
                                                </button>
                                            </form>
                                        @else
                                            <button disabled class="flex size-8 items-center justify-center rounded-md border border-slate-200 text-slate-300 cursor-not-allowed">
                                                −
                                            </button>
                                        @endif

                                        <span class="w-8 text-center text-sm font-bold text-slate-800">{{ (int) $item->qty }}</span>

                                        {{-- Tombol Tambah --}}
                                        @if ($item->qty < $batch->qty_available && ! $isExpired)
                                            <form method="POST" action="{{ route('cart.update', $item) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="qty" value="{{ $item->qty + 1 }}">
                                                <button type="submit" aria-label="Tambah jumlah" class="flex size-8 items-center justify-center rounded-md border border-slate-300 text-slate-700 hover:bg-slate-50">
                                                    +
                                                </button>
                                            </form>
                                        @else
                                            <button disabled class="flex size-8 items-center justify-center rounded-md border border-slate-200 text-slate-300 cursor-not-allowed" title="Mencapai batas stok">
                                                +
                                            </button>
                                        @endif
                                    </div>

                                    {{-- Subtotal & Hapus --}}
                                    <div class="w-24 text-right">
                                        <p class="text-sm font-bold text-slate-900">Rp{{ number_format($itemSubtotal, 0, ',', '.') }}</p>
                                    </div>

                                    <form method="POST" action="{{ route('cart.destroy', $item) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" onclick="return confirm('Hapus item ini dari keranjang?')" class="text-xs font-semibold text-rose-600 hover:text-rose-800 hover:underline">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>

                        <footer class="flex items-center justify-between border-t border-slate-100 bg-slate-50 px-5 py-3">
                            <span class="text-xs font-medium text-slate-600">Subtotal toko ini</span>
                            <span class="font-bold text-slate-900">Rp{{ number_format($merchantSubtotal, 0, ',', '.') }}</span>
                        </footer>
                    </section>
                @endforeach
            </div>

            {{-- Kolom Kanan: Ringkasan Belanja --}}
            <aside class="space-y-4 lg:col-span-1">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-bold uppercase tracking-wide text-slate-900">Ringkasan Belanja</h2>
                    <dl class="mt-4 space-y-2.5 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-slate-600">Total item</dt>
                            <dd class="font-medium text-slate-900">{{ (int) $totalItems }} item</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-600">Harga normal</dt>
                            <dd class="text-slate-500 line-through">Rp{{ number_format($totalNormal, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-600">Total hemat</dt>
                            <dd class="font-semibold text-emerald-700">−Rp{{ number_format($totalHemat, 0, ',', '.') }}</dd>
                        </div>
                        <div class="flex justify-between border-t border-slate-100 pt-3 text-base">
                            <dt class="font-bold text-slate-900">Total bayar</dt>
                            <dd class="text-lg font-bold text-slate-900">Rp{{ number_format($totalClearance, 0, ',', '.') }}</dd>
                        </div>
                    </dl>

                    <div class="mt-5 space-y-2">
                        <a href="{{ route('checkout.index') }}" class="block w-full rounded-md bg-emerald-700 px-4 py-2.5 text-center text-sm font-semibold text-white shadow-sm hover:bg-emerald-800 transition">
                            Lanjut Checkout
                        </a>
                        <a href="{{ route('catalog.clearance') }}" class="block w-full rounded-md border border-slate-300 px-4 py-2 text-center text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                            Lanjut Belanja
                        </a>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-4 text-xs text-slate-500 leading-relaxed">
                    <span class="font-semibold text-slate-700">Catatan Pangan Clearance:</span>
                    Stok dikunci saat checkout dan hanya dilepas kembali jika pembayaran melewati batas waktu timeout (15 menit).
                </div>
            </aside>
        </div>
    @endif
</div>
@endsection
