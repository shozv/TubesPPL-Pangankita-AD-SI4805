@extends('layouts.app')

@section('title', 'Kode serah terima ' . $order->formattedOrderNumber() . ' | PanganKita')
@section('page-title', 'Kode serah terima pesanan')
@section('page-subtitle', 'Tunjukkan QR Code atau OTP kepada penjual saat mengambil pesanan.')

@section('content')
<div class="max-w-3xl space-y-6">
    <a href="{{ route('orders.show', $order) }}" class="tautan inline-flex min-h-11 items-center text-sm font-bold">Kembali ke rincian pesanan</a>

    @include('orders.partials._handover-code-card', ['order' => $order])

    <section aria-labelledby="judul-ringkasan-ambil" class="space-y-4 rounded-2xl border border-[#D5DFDF] bg-white p-6">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[#D5DFDF] pb-4">
            <div>
                <h2 id="judul-ringkasan-ambil" class="text-xs font-bold uppercase tracking-wider text-redup">Lokasi pengambilan mandiri</h2>
                <p class="mt-1 text-base font-extrabold text-tinta">{{ $order->merchant?->store_name ?? 'Toko mitra' }}</p>
                <p class="text-sm text-redup">{{ collect([$order->merchant?->address, $order->merchant?->district, $order->merchant?->city])->filter()->implode(', ') }}</p>
            </div>
            <div class="text-left sm:text-right">
                <p class="text-xs font-bold text-redup">Nomor pesanan</p>
                <p class="font-mono text-sm font-extrabold text-tinta">{{ $order->formattedOrderNumber() }}</p>
            </div>
        </div>

        <div>
            <h3 class="text-xs font-bold uppercase tracking-wider text-redup">Item yang diambil</h3>
            <ul class="mt-2 divide-y divide-[#D5DFDF] text-sm">
                @foreach ($order->items as $item)
                    <li class="flex items-center justify-between gap-3 py-2.5">
                        <span class="font-bold text-tinta">{{ $item->batch?->product?->name ?? 'Produk pangan' }}</span>
                        <span class="angka shrink-0 font-extrabold text-redup">{{ rtrim(rtrim((string) $item->qty, '0'), '.') }} {{ $item->batch?->product?->unit ?? 'unit' }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
</div>
@endsection
