@extends('layouts.app')

@section('title', 'Pembayaran ' . $order->formattedOrderNumber() . ' | PanganKita')
@section('page-title', 'Pembayaran Pesanan')
@section('page-subtitle', 'Selesaikan pembayaran sebelum batas waktu berakhir · PBI-09')

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        {{-- Header Status & Sisa Waktu Countdown --}}
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-5">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Order {{ $order->formattedOrderNumber() }}</p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">Selesaikan Pembayaran</h1>
                <p class="mt-1 text-sm text-slate-600">Pesanan akan dibatalkan otomatis bila melewati batas waktu pembayaran.</p>
                @if (! empty($instruction['payment']?->gateway_ref))
                    <p class="mt-1.5 font-mono text-xs text-slate-500">
                        Ref Gateway: <span class="font-semibold text-slate-700">{{ $instruction['payment']->gateway_ref }}</span>
                    </p>
                @endif
            </div>
            @php
                $remSeconds = $order->remainingSeconds();
            @endphp
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-5 py-3 text-center">
                <p class="text-xs font-semibold text-amber-800">Sisa waktu pembayaran</p>
                <p id="countdown-timer" class="text-3xl font-bold tabular-nums text-amber-900 mt-0.5">
                    {{ sprintf('%02d:%02d', floor($remSeconds / 60), $remSeconds % 60) }}
                </p>
            </div>
        </div>

        {{-- Total Tagihan --}}
        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-slate-50 px-5 py-4 border border-slate-200">
            <div>
                <span class="text-xs font-semibold uppercase text-slate-500 tracking-wide">Total Tagihan</span>
                <p class="text-xs text-slate-500 mt-0.5">{{ count($order->items) }} item pesanan · Self pick-up di {{ $order->merchant?->store_name ?? 'toko mitra' }}</p>
            </div>
            <span class="text-2xl font-bold tabular-nums text-slate-900">Rp{{ number_format($instruction['gross_amount'], 0, ',', '.') }}</span>
        </div>

        {{-- Area Metode Pembayaran (diisi bertahap pada Tahap 10–12) --}}
        <div id="payment-methods-container" class="mt-6" data-default-method="{{ $method }}">
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        let remainingSeconds = {{ $remSeconds }};
        const timerElement = document.getElementById('countdown-timer');

        if (timerElement && remainingSeconds > 0) {
            const interval = setInterval(function () {
                remainingSeconds--;
                if (remainingSeconds <= 0) {
                    clearInterval(interval);
                    timerElement.textContent = '00:00';
                    window.location.reload();
                } else {
                    const minutes = Math.floor(remainingSeconds / 60);
                    const seconds = remainingSeconds % 60;
                    timerElement.textContent =
                        String(minutes).padStart(2, '0') + ':' +
                        String(seconds).padStart(2, '0');
                }
            }, 1000);
        }
    });
</script>
@endsection
