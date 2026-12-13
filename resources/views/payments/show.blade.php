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

        {{-- Pilihan Metode Pembayaran --}}
        @php
            $activeMethod = in_array($method, ['qris', 'ewallet', 'va'], true) ? $method : 'qris';
        @endphp
        <div id="payment-methods-container" class="mt-6" data-default-method="{{ $activeMethod }}">
            <div class="inline-flex rounded-lg bg-slate-100 p-1 border border-slate-200" role="tablist" aria-label="Metode pembayaran">
                <button
                    type="button"
                    role="tab"
                    data-payment-tab="qris"
                    aria-selected="{{ $activeMethod === 'qris' ? 'true' : 'false' }}"
                    class="rounded-md px-4 py-2 text-sm transition {{ $activeMethod === 'qris' ? 'bg-white font-bold text-slate-900 shadow-sm' : 'font-medium text-slate-600 hover:text-slate-900' }}"
                >
                    QRIS
                </button>
                <button
                    type="button"
                    role="tab"
                    data-payment-tab="ewallet"
                    aria-selected="{{ $activeMethod === 'ewallet' ? 'true' : 'false' }}"
                    class="rounded-md px-4 py-2 text-sm transition {{ $activeMethod === 'ewallet' ? 'bg-white font-bold text-slate-900 shadow-sm' : 'font-medium text-slate-600 hover:text-slate-900' }}"
                >
                    E-Wallet
                </button>
                <button
                    type="button"
                    role="tab"
                    data-payment-tab="va"
                    aria-selected="{{ $activeMethod === 'va' ? 'true' : 'false' }}"
                    class="rounded-md px-4 py-2 text-sm transition {{ $activeMethod === 'va' ? 'bg-white font-bold text-slate-900 shadow-sm' : 'font-medium text-slate-600 hover:text-slate-900' }}"
                >
                    Transfer Bank (VA)
                </button>
            </div>

            {{-- 1. Tab QRIS --}}
            <div data-payment-panel="qris" class="mt-5 {{ $activeMethod === 'qris' ? '' : 'hidden' }}">
                <div class="flex flex-col items-center gap-3 rounded-xl border border-slate-200 bg-white p-8 text-center shadow-sm">
                    <div class="flex size-56 flex-col items-center justify-center rounded-2xl border-2 border-slate-300 bg-slate-50 p-4 shadow-inner">
                        <svg class="size-40 text-slate-800" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M2 2h8v8H2V2zm2 2v4h4V4H4zm10-2h8v8h-8V2zm2 2v4h4V4h-4zM2 14h8v8H2v-8zm2 2v4h4v-4H4zm14-2h4v2h-4v-2zm-4 0h2v2h-2v-2zm2 2h2v2h-2v-2zm-2 2h2v4h-2v-4zm4 2h2v2h-2v-2zm0-4h2v2h-2v-2zm2 4h2v2h-2v-2zM5 5h2v2H5V5zm12 0h2v2h-2V5zM5 17h2v2H5v-2z"/>
                        </svg>
                        <span class="mt-1 font-mono text-[10px] font-bold uppercase tracking-wider text-emerald-800">QRIS MIDTRANS</span>
                    </div>

                    <p class="text-sm font-medium text-slate-800">Pindai dengan aplikasi Mobile Banking atau E-Wallet apa pun</p>
                    <p class="text-xs text-slate-500 max-w-md">
                        Mendukung BCA, Mandiri, BRI, BNI, GoPay, OVO, ShopeePay, DANA, dan LinkAja. Status pesanan akan terverifikasi otomatis via server-to-server webhook.
                    </p>
                </div>
            </div>

            {{-- 2. Tab E-Wallet --}}
            <div data-payment-panel="ewallet" class="mt-5 {{ $activeMethod === 'ewallet' ? '' : 'hidden' }}">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 hover:border-emerald-600 transition shadow-sm">
                        <div class="flex size-10 items-center justify-center rounded-lg bg-sky-100 font-bold text-sky-800 text-xs">GOPAY</div>
                        <p class="font-bold text-slate-900 mt-3">GoPay</p>
                        <p class="text-xs text-slate-500 mt-1">Pembayaran via saldo akun GoPay atau QR code.</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 hover:border-emerald-600 transition shadow-sm">
                        <div class="flex size-10 items-center justify-center rounded-lg bg-purple-100 font-bold text-purple-800 text-xs">OVO</div>
                        <p class="font-bold text-slate-900 mt-3">OVO</p>
                        <p class="text-xs text-slate-500 mt-1">Konfirmasi push notification langsung di ponsel Anda.</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5 hover:border-emerald-600 transition shadow-sm">
                        <div class="flex size-10 items-center justify-center rounded-lg bg-blue-100 font-bold text-blue-800 text-xs">DANA</div>
                        <p class="font-bold text-slate-900 mt-3">DANA</p>
                        <p class="text-xs text-slate-500 mt-1">Deeplink dan pembayaran instan dompet digital DANA.</p>
                    </div>
                </div>
            </div>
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

        const tabButtons = document.querySelectorAll('[data-payment-tab]');
        const tabPanels = document.querySelectorAll('[data-payment-panel]');

        tabButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const target = btn.getAttribute('data-payment-tab');

                tabButtons.forEach(function (otherBtn) {
                    const isActive = otherBtn.getAttribute('data-payment-tab') === target;
                    otherBtn.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    otherBtn.className = isActive
                        ? 'rounded-md px-4 py-2 text-sm transition bg-white font-bold text-slate-900 shadow-sm'
                        : 'rounded-md px-4 py-2 text-sm transition font-medium text-slate-600 hover:text-slate-900';
                });

                tabPanels.forEach(function (panel) {
                    const isVisible = panel.getAttribute('data-payment-panel') === target;
                    panel.classList.toggle('hidden', !isVisible);
                });
            });
        });
    });
</script>
@endsection
