@extends('layouts.app')

@section('title', 'Kode Serah Terima ' . $order->formattedOrderNumber() . ' — PanganKita')
@section('page-title', 'Kode Serah Terima ' . $order->formattedOrderNumber())
@section('page-subtitle', 'Tunjukkan QR Code atau OTP kepada penjual saat pengambilan pesanan · PBI-10')

@push('header-actions')
    <a href="{{ route('orders.show', $order) }}" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
        Rincian Pesanan
    </a>
@endpush

@section('content')
<div class="max-w-3xl space-y-6">
    <div>
        <a href="{{ route('orders.show', $order) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700 hover:underline">
            ← Kembali ke Rincian Pesanan
        </a>
    </div>

    {{-- Kartu Utama Kode QR/OTP atau Bukti Serah Terima Selesai --}}
    @include('orders.partials._handover-code-card', ['order' => $order])

    {{-- Ringkasan Toko & Barang yang Diambil --}}
    <section class="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Lokasi Pengambilan (Self Pick-Up)</p>
                <p class="mt-0.5 text-sm font-bold text-slate-900">{{ $order->merchant?->store_name ?? 'Toko Mitra' }}</p>
                <p class="text-xs text-slate-600">
                    {{ $order->merchant?->address }}@if($order->merchant?->district), {{ $order->merchant->district }}@endif @if($order->merchant?->city), {{ $order->merchant->city }}@endif
                </p>
            </div>
            <div class="text-right">
                <p class="text-xs text-slate-500">Nomor Pesanan</p>
                <p class="font-mono text-sm font-bold text-slate-900">{{ $order->formattedOrderNumber() }}</p>
            </div>
        </div>

        <div>
            <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">Ringkasan Item</h4>
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($order->items as $item)
                    <li class="flex items-center justify-between gap-3 py-2">
                        <span class="font-medium text-slate-800">{{ $item->batch?->product?->name ?? 'Produk Pangan' }}</span>
                        <span class="tabular-nums text-xs font-semibold text-slate-600">
                            {{ rtrim(rtrim((string) $item->qty, '0'), '.') }} {{ $item->batch?->product?->unit ?? 'unit' }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
</div>
@endsection
