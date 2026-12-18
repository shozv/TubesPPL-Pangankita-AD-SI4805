@extends('layouts.app')

@section('title', 'Pembayaran ' . $order->formattedOrderNumber() . ' | PanganKita')
@section('page-title', 'Pembayaran Pesanan')
@section('page-subtitle', 'Order ' . $order->formattedOrderNumber())

@section('content')
@php
    $remSeconds = $order->remainingSeconds();
    $isSandbox = ! config('services.midtrans.is_production');
@endphp
<div class="mx-auto max-w-4xl space-y-4">
    <div>
        <a href="{{ route('orders.show', $order) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700 hover:underline">
            ← Kembali ke rincian pesanan
        </a>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-slate-900">Selesaikan pembayaran</h2>
                <p class="mt-1 text-sm text-slate-600">Pesanan akan dibatalkan otomatis bila melewati batas waktu.</p>
                @if (! empty($instruction['payment']?->gateway_ref))
                    <p class="mt-1 font-mono text-xs text-slate-500">Ref transaksi: {{ $instruction['payment']->gateway_ref }}</p>
                @endif
            </div>
            <div class="rounded-lg bg-amber-50 px-4 py-3 text-center">
                <p id="label-sisa" class="text-xs font-medium text-amber-800">Sisa waktu</p>
                <p id="countdown-timer" aria-labelledby="label-sisa" class="text-2xl font-bold tabular-nums text-amber-800">{{ sprintf('%02d:%02d', intdiv($remSeconds, 60), $remSeconds % 60) }}</p>
            </div>
        </div>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-slate-50 px-4 py-3">
            <div>
                <p class="text-sm text-slate-600">Total tagihan</p>
                <p class="text-xs text-slate-600">{{ $order->items->count() }} item, ambil di {{ $order->merchant?->store_name ?? 'toko mitra' }}</p>
            </div>
            <p class="text-xl font-bold tabular-nums text-slate-900">Rp{{ number_format($instruction['gross_amount'], 0, ',', '.') }}</p>
        </div>

        @if ($instruction['redirect_url'])
            <p class="mt-5 text-sm text-slate-600">Pilih QRIS, e-wallet, atau transfer bank di halaman Midtrans.@if ($isSandbox) Ini mode uji coba, tidak ada uang yang dipotong.@endif</p>
        @else
            <div class="mt-5 border-l-4 border-rose-600 bg-rose-50 px-4 py-3 text-sm text-rose-900" role="alert">
                Halaman pembayaran belum bisa dibuka. Pesanan Anda tidak berubah.
                <a href="{{ route('payments.show', $order) }}" class="font-semibold underline">Coba lagi</a>
            </div>
        @endif

        <div class="mt-4 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
            @if ($instruction['redirect_url'])
                <a href="{{ $instruction['redirect_url'] }}" class="inline-flex min-h-11 items-center justify-center rounded-md bg-emerald-700 px-5 text-sm font-semibold text-white hover:bg-emerald-800">Bayar sekarang</a>
            @endif
            <form method="POST" action="{{ route('payments.status', $order) }}" data-submit-once>
                @csrf
                <button type="submit" class="min-h-11 w-full rounded-md border border-slate-300 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-60">Cek status pesanan</button>
            </form>
            @if ($isSandbox)
                <form method="POST" action="{{ route('payments.simulate', $order) }}" data-submit-once>
                    @csrf
                    <button type="submit" class="min-h-11 w-full rounded-md bg-slate-900 px-4 text-sm font-semibold text-white hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-60">Simulasi webhook: pembayaran sukses</button>
                </form>
            @endif
        </div>
    </div>
</div>

<script>
    (function () {
        let remaining = {{ $remSeconds }};
        const timer = document.getElementById('countdown-timer');

        if (timer && remaining > 0) {
            const interval = setInterval(function () {
                remaining--;
                timer.textContent = String(Math.floor(remaining / 60)).padStart(2, '0') + ':' + String(remaining % 60).padStart(2, '0');
                if (remaining <= 0) {
                    clearInterval(interval);
                    window.location.reload();
                }
            }, 1000);
        }

        document.querySelectorAll('[data-submit-once]').forEach(function (form) {
            form.addEventListener('submit', function () {
                const button = form.querySelector('button');
                button.disabled = true;
                button.textContent = 'Memproses…';
            });
        });
    })();
</script>
@endsection
