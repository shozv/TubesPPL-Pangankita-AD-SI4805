@extends('layouts.app')

@section('title', 'Serah Terima QR/OTP | PanganKita')
@section('page-title', 'Serah Terima QR/OTP')
@section('page-subtitle', $merchant->store_name . ' · Validasi kode pengambilan pesanan pembeli')

@section('content')
    @php
        $today = now('Asia/Jakarta')->toDateString();
        $completedTodayCount ??= $completedOrders->filter(
            fn ($o) => $o->completed_at?->timezone('Asia/Jakarta')->toDateString() === $today
        )->count();
        $totalCompletedCount ??= $completedOrders->count();
    @endphp

    {{-- Ringkasan Status Serah Terima --}}
    <h2 class="sr-only">Ringkasan serah terima</h2>
    <section class="grid gap-4 sm:grid-cols-3">
        <article class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-slate-600">Siap diambil (Lunas)</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-emerald-800">{{ $readyOrders->count() }}</p>
            <p class="mt-1 text-xs text-slate-500">Pesanan berstatus paid dengan kode aktif</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-slate-600">Selesai hari ini</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-slate-900">{{ $completedTodayCount }}</p>
            <p class="mt-1 text-xs text-slate-500">Serah terima terverifikasi hari ini</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-slate-600">Total serah terima selesai</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-slate-900">{{ $totalCompletedCount }}</p>
            <p class="mt-1 text-xs text-slate-500">Menampilkan {{ $completedOrders->count() }} riwayat terbaru</p>
        </article>
    </section>

    {{-- Form Validasi Kode QR / OTP --}}
    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="judul-validasi-handover">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 id="judul-validasi-handover" class="text-base font-bold text-slate-900">
                    Validasi Kode Serah Terima
                </h2>
                <p class="mt-1 text-xs text-slate-600">
                    Pindai QR Code dari pembeli atau masukkan kode OTP 6 digit untuk menyelesaikan pesanan menjadi <span class="font-semibold text-slate-800">completed</span>.
                </p>
            </div>
            <button
                type="button"
                data-qr-scan-toggle="#handover-scanner-box"
                data-qr-target="#pickup_code"
                aria-expanded="false"
                class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
            >
                Pindai QR via Kamera
            </button>
        </div>

        {{-- Kotak Kamera Scanner (Opsional / Progressive Enhancement) --}}
        <div id="handover-scanner-box" class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-4" hidden>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs font-semibold text-slate-800">Pemindai Kamera QR Code</p>
                <button type="button" data-qr-scan-stop class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-100">
                    Tutup Kamera
                </button>
            </div>
            <p data-qr-status class="mt-2 text-xs text-slate-600">
                Menyiapkan kamera…
            </p>
            <video data-qr-video class="mt-3 max-h-64 w-full rounded-md border border-slate-300 bg-slate-900 object-cover" playsinline muted hidden></video>
        </div>

        <form method="POST" action="{{ route('merchant.handover.verify') }}" class="mt-5 space-y-4">
            @csrf

            <div>
                <label for="pickup_code" class="block text-sm font-medium text-slate-700">
                    Kode QR atau OTP Pembeli
                </label>
                <div class="mt-1.5 flex flex-col gap-3 sm:flex-row">
                    <input
                        id="pickup_code"
                        name="pickup_code"
                        type="text"
                        value="{{ old('pickup_code') }}"
                        maxlength="64"
                        required
                        autofocus
                        autocomplete="off"
                        placeholder="Contoh: PK-QR-... atau 482910"
                        @if ($errors->has('pickup_code')) aria-invalid="true" aria-describedby="pickup-code-error" @endif
                        class="flex-1 rounded-md border px-3.5 py-2.5 font-mono text-sm text-slate-900 focus:border-emerald-700 {{ $errors->has('pickup_code') ? 'border-rose-500 bg-rose-50/40' : 'border-slate-300 bg-white' }}"
                    >
                    <button
                        type="submit"
                        class="rounded-md bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800"
                    >
                        Validasi Serah Terima
                    </button>
                </div>
                @error('pickup_code')
                    <p id="pickup-code-error" class="mt-1.5 text-xs font-medium text-rose-700" role="alert">{{ $message }}</p>
                @enderror
                <p class="mt-1.5 text-xs text-slate-500">
                    Sistem memeriksa kecocokan kode (spasi/huruf kapital otomatis dinormalkan), kepemilikan toko Anda, status pembayaran lunas, serta masa berlaku kode.
                </p>
            </div>

            @if ($readyOrders->isNotEmpty())
                <div>
                    <label for="order_id" class="block text-xs font-medium text-slate-600">
                        Cocokkan dengan pesanan tertentu (opsional)
                    </label>
                    <select
                        id="order_id"
                        name="order_id"
                        class="mt-1 block w-full max-w-md rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800"
                    >
                        <option value="">Otomatis kenali dari kode QR/OTP</option>
                        @foreach ($readyOrders as $readyOrder)
                            <option value="{{ $readyOrder->id }}" @selected((string) old('order_id') === (string) $readyOrder->id)>
                                {{ $readyOrder->formattedOrderNumber() }} — {{ $readyOrder->user?->name ?? 'Pembeli' }} ({{ strtoupper($readyOrder->code_type ?? 'qr') }})
                            </option>
                        @endforeach
                    </select>
                    @error('order_id')
                        <p class="mt-1 text-xs font-medium text-rose-700" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            @endif
        </form>
    </section>

    {{-- Daftar Pesanan Siap Diambil --}}
    <section class="mt-6 rounded-xl border border-slate-200 bg-white" aria-labelledby="judul-pesanan-siap-ambil">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-3.5">
            <div>
                <h2 id="judul-pesanan-siap-ambil" class="text-sm font-semibold text-slate-900">
                    Pesanan Siap Diambil (Lunas)
                </h2>
                <p class="text-xs text-slate-600">Menunggu pembeli menunjukkan kode QR atau OTP di toko</p>
            </div>
            <span class="status-chip bg-emerald-100 text-emerald-800">{{ $readyOrders->count() }} pesanan</span>
        </div>

        <div class="table-scroll">
            <table class="w-full min-w-mini text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                    <tr>
                        <th scope="col" class="px-5 py-2.5 font-medium">No. Pesanan</th>
                        <th scope="col" class="px-5 py-2.5 font-medium">Pembeli</th>
                        <th scope="col" class="px-5 py-2.5 font-medium">Item</th>
                        <th scope="col" class="px-5 py-2.5 font-medium">Jenis Kode</th>
                        <th scope="col" class="px-5 py-2.5 font-medium">Berlaku Hingga</th>
                        <th scope="col" class="px-5 py-2.5 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($readyOrders as $order)
                        @php $isCodeExpired = $order->isPickupCodeExpired(); @endphp
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-xs font-bold text-slate-900">
                                {{ $order->formattedOrderNumber() }}
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-medium text-slate-900">{{ $order->user?->name ?? 'Pembeli' }}</p>
                                @if ($order->user?->phone)
                                    <p class="text-xs text-slate-500">{{ $order->user->phone }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-700">
                                {{ $order->items->count() }} item
                                @if ($order->items->first()?->batch?->product?->name)
                                    <span class="text-slate-500">({{ $order->items->first()->batch->product->name }}{{ $order->items->count() > 1 ? ', dll.' : '' }})</span>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <span class="status-chip bg-slate-100 text-slate-700">
                                    {{ strtoupper($order->code_type ?? 'qr') }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-700">
                                {{ $order->pickup_code_expires_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') ?? '-' }} WIB
                            </td>
                            <td class="px-5 py-3">
                                @if ($isCodeExpired)
                                    <span class="status-chip bg-rose-100 text-rose-700">Kode kedaluwarsa</span>
                                @else
                                    <span class="status-chip bg-emerald-100 text-emerald-800">Siap diambil</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-600">
                                Belum ada pesanan berstatus lunas yang menunggu pengambilan saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Riwayat Serah Terima Selesai --}}
    <section class="mt-6 rounded-xl border border-slate-200 bg-white" aria-labelledby="judul-riwayat-serah-terima">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-3.5">
            <div>
                <h2 id="judul-riwayat-serah-terima" class="text-sm font-semibold text-slate-900">
                    Riwayat Serah Terima Selesai
                </h2>
                <p class="text-xs text-slate-600">Pesanan berstatus completed beserta waktu serah terima tercatat</p>
            </div>
        </div>

        <div class="table-scroll">
            <table class="w-full min-w-mini text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                    <tr>
                        <th scope="col" class="px-5 py-2.5 font-medium">No. Pesanan</th>
                        <th scope="col" class="px-5 py-2.5 font-medium">Pembeli</th>
                        <th scope="col" class="px-5 py-2.5 font-medium">Metode</th>
                        <th scope="col" class="px-5 py-2.5 font-medium">Waktu Serah Terima</th>
                        <th scope="col" class="px-5 py-2.5 font-medium">Verifikator</th>
                        <th scope="col" class="px-5 py-2.5 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($completedOrders as $order)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-xs font-bold text-slate-900">
                                {{ $order->formattedOrderNumber() }}
                            </td>
                            <td class="px-5 py-3 font-medium text-slate-800">
                                {{ $order->user?->name ?? 'Pembeli' }}
                            </td>
                            <td class="px-5 py-3">
                                <span class="status-chip bg-slate-100 text-slate-700">{{ strtoupper($order->code_type ?? 'qr') }}</span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-700">
                                {{ $order->completed_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i:s') ?? '-' }} WIB
                            </td>
                            <td class="px-5 py-3 text-xs text-slate-700">
                                {{ $order->pickupVerifier?->name ?? '-' }}
                            </td>
                            <td class="px-5 py-3">
                                <span class="status-chip bg-emerald-100 text-emerald-800">Completed</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-600">
                                Belum ada serah terima yang diselesaikan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
