@extends('layouts.app')

@section('title', 'Serah terima QR/OTP | PanganKita')
@section('page-title', 'Serah terima QR/OTP')
@section('page-subtitle', $merchant->store_name . ' · Validasi kode pengambilan pesanan pembeli')

@section('content')
    @php
        $today = now('Asia/Jakarta')->toDateString();
        $completedTodayCount ??= $completedOrders->filter(
            fn ($o) => $o->completed_at?->timezone('Asia/Jakarta')->toDateString() === $today
        )->count();
        $totalCompletedCount ??= $completedOrders->count();
        $waktu = fn ($date, $format = 'd M Y, H:i') => $date?->timezone('Asia/Jakarta')->translatedFormat($format);
        $qty = fn ($value) => rtrim(rtrim((string) $value, '0'), '.');
    @endphp

    <section aria-labelledby="judul-validasi-handover" class="mb-6 rounded-xl border border-[#D5DFDF] bg-white p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[#D5DFDF] pb-4">
            <div>
                <h2 id="judul-validasi-handover" class="text-base font-extrabold text-tinta">Validasi kode pengambilan pembeli</h2>
                <p class="mt-0.5 text-xs text-redup">Pindai QR Code atau ketik kode OTP 6 digit dari pembeli untuk menandai pesanan selesai diambil.</p>
            </div>
            <button type="button" data-qr-scan-toggle="#handover-scanner-box" data-qr-target="#pickup_code" aria-expanded="false" class="tombol-garis px-4 text-xs">
                Pindai QR via kamera
            </button>
        </div>

        <div id="handover-scanner-box" hidden class="mt-4 rounded-xl border border-[#D5DFDF] bg-[#F7FAFA] p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs font-extrabold text-tinta">Pemindai kamera QR Code</p>
                <button type="button" data-qr-scan-stop class="tombol-netral px-4 text-xs">Tutup kamera</button>
            </div>
            <p data-qr-status role="status" aria-live="polite" class="mt-2 text-xs text-redup">Menyiapkan kamera...</p>
            <video data-qr-video playsinline muted hidden class="mt-3 aspect-video max-h-56 w-full rounded-lg border border-garis bg-[#252D2D] object-cover"></video>
        </div>

        <form method="POST" action="{{ route('merchant.handover.verify') }}"
              data-confirm="Konfirmasi serah terima barang?"
              data-confirm-body="Pastikan barang sudah diserahkan kepada pembeli. Kode ini tidak dapat dipakai ulang setelah divalidasi."
              data-confirm-label="Ya, selesaikan pesanan"
              class="mt-5 space-y-4">
            @csrf
            <div>
                <label for="pickup_code" class="block text-sm font-bold text-redup">Kode QR atau OTP pembeli</label>
                <div class="mt-1.5 flex flex-col gap-3 sm:flex-row">
                    <input id="pickup_code" name="pickup_code" type="text" value="{{ old('pickup_code') }}" maxlength="64" required autofocus autocomplete="off"
                           placeholder="Contoh: PK-QR-... atau 482910"
                           @if ($errors->has('pickup_code')) aria-invalid="true" aria-describedby="pickup-code-error" @endif
                           class="kolom h-11 min-w-0 flex-1 px-4 font-mono text-sm {{ $errors->has('pickup_code') ? 'border-[#BE123C] bg-[#FFE4E6]/40' : '' }}">
                    <button type="submit" class="tombol-utama px-6 text-sm">Validasi serah terima</button>
                </div>
                @error('pickup_code')
                    <p id="pickup-code-error" role="alert" class="mt-1.5 text-xs font-bold text-[#BE123C]">{{ $message }}</p>
                @enderror
                <p class="mt-1.5 text-xs text-redup">Sistem memeriksa kecocokan kode (spasi dan huruf kapital dinormalkan otomatis), kepemilikan toko, status pembayaran lunas, dan masa berlaku kode.</p>
            </div>

            @if ($readyOrders->isNotEmpty())
                <div>
                    <label for="order_id" class="block text-xs font-bold text-redup">Cocokkan dengan pesanan tertentu (opsional)</label>
                    <select id="order_id" name="order_id" class="kolom mt-1 h-11 w-full max-w-md px-3.5 text-sm font-semibold">
                        <option value="">Kenali otomatis dari kode QR / OTP</option>
                        @foreach ($readyOrders as $readyOrder)
                            <option value="{{ $readyOrder->id }}" @selected((string) old('order_id') === (string) $readyOrder->id)>
                                {{ $readyOrder->formattedOrderNumber() }} · {{ $readyOrder->user?->name ?? 'Pembeli' }} ({{ strtoupper($readyOrder->code_type ?? 'qr') }})
                            </option>
                        @endforeach
                    </select>
                    @error('order_id')
                        <p role="alert" class="mt-1 text-xs font-bold text-[#BE123C]">{{ $message }}</p>
                    @enderror
                </div>
            @endif
        </form>
    </section>

    <div class="space-y-6">
        <section aria-labelledby="judul-ringkasan-st" class="grid gap-4 sm:grid-cols-3">
            <h2 id="judul-ringkasan-st" class="sr-only">Ringkasan serah terima</h2>
            <article class="rounded-xl border border-[#D5DFDF] bg-white p-4">
                <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Siap diambil (lunas)</p>
                <p class="angka mt-1 text-2xl font-black text-brand-800">{{ $readyOrders->count() }}</p>
                <p class="mt-0.5 text-xs text-redup">Menunggu kedatangan pembeli</p>
            </article>
            <article class="rounded-xl border border-[#D5DFDF] bg-white p-4">
                <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Selesai hari ini</p>
                <p class="angka mt-1 text-2xl font-black text-tinta">{{ $completedTodayCount }}</p>
                <p class="mt-0.5 text-xs text-redup">Tervalidasi pada {{ now('Asia/Jakarta')->translatedFormat('d M Y') }}</p>
            </article>
            <article class="rounded-xl border border-[#D5DFDF] bg-white p-4">
                <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Total selesai</p>
                <p class="angka mt-1 text-2xl font-black text-tinta">{{ $totalCompletedCount }}</p>
                <p class="mt-0.5 text-xs text-redup">Menampilkan {{ $completedOrders->count() }} riwayat terbaru</p>
            </article>
        </section>

        <section aria-labelledby="judul-pesanan-siap-ambil" class="rounded-xl border border-[#D5DFDF] bg-white">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#D5DFDF] px-5 py-4">
                <div>
                    <h2 id="judul-pesanan-siap-ambil" class="text-base font-extrabold text-tinta">Pesanan siap diambil</h2>
                    <p class="text-xs text-redup">Pesanan sudah lunas dan menunggu validasi kode di toko</p>
                </div>
                <span class="chip chip-brand angka">{{ $readyOrders->count() }} pesanan</span>
            </div>

            @if ($readyOrders->isEmpty())
                <div class="p-10 text-center">
                    <p class="text-lg font-extrabold text-tinta">Belum ada pesanan yang menunggu pengambilan</p>
                    <p class="mx-auto mt-1 max-w-md text-sm text-redup">Pesanan yang sudah dibayar lunas oleh pembeli otomatis masuk ke antrean ini.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[620px] text-left text-sm">
                        <thead class="border-b border-[#D5DFDF] bg-[#F7FAFA] text-xs uppercase tracking-wider text-redup">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-extrabold">No. pesanan</th>
                                <th scope="col" class="px-5 py-3 font-extrabold">Pembeli</th>
                                <th scope="col" class="px-5 py-3 font-extrabold">Item</th>
                                <th scope="col" class="px-5 py-3 font-extrabold">Jenis kode</th>
                                <th scope="col" class="px-5 py-3 font-extrabold">Berlaku hingga</th>
                                <th scope="col" class="px-5 py-3 font-extrabold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#D5DFDF]">
                            @foreach ($readyOrders as $order)
                                @php $firstItem = $order->items->first(); @endphp
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs font-extrabold text-tinta">{{ $order->formattedOrderNumber() }}</td>
                                    <td class="px-5 py-3.5">
                                        <p class="font-bold text-tinta">{{ $order->user?->name ?? 'Pembeli' }}</p>
                                        @if ($order->user?->phone)
                                            <p class="angka text-xs text-redup">{{ $order->user->phone }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-tinta">
                                        @if ($firstItem?->batch?->product?->name)
                                            <span class="angka">{{ $qty($firstItem->qty) }}×</span> {{ $firstItem->batch->product->name }}
                                            @if ($order->items->count() > 1)
                                                <span class="text-redup">dan {{ $order->items->count() - 1 }} item lain</span>
                                            @endif
                                        @else
                                            {{ $order->items->count() }} item
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5"><span class="chip chip-netral">{{ strtoupper($order->code_type ?? 'qr') }}</span></td>
                                    <td class="angka whitespace-nowrap px-5 py-3.5 text-xs text-tinta">{{ $waktu($order->pickup_code_expires_at) ?? '-' }} WIB</td>
                                    <td class="px-5 py-3.5">
                                        @if ($order->isPickupCodeExpired())
                                            <span class="chip chip-kritis">Kode kedaluwarsa</span>
                                        @else
                                            <span class="chip chip-brand">Siap diambil</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section aria-labelledby="judul-riwayat-serah-terima" class="rounded-xl border border-[#D5DFDF] bg-white">
            <div class="border-b border-[#D5DFDF] px-5 py-4">
                <h2 id="judul-riwayat-serah-terima" class="text-base font-extrabold text-tinta">Riwayat Serah Terima Selesai</h2>
                <p class="text-xs text-redup">Pesanan yang telah diambil beserta waktu validasinya</p>
            </div>

            @if ($completedOrders->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-redup">Belum ada serah terima yang diselesaikan.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[620px] text-left text-sm">
                        <thead class="border-b border-[#D5DFDF] bg-[#F7FAFA] text-xs uppercase tracking-wider text-redup">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-extrabold">No. pesanan</th>
                                <th scope="col" class="px-5 py-3 font-extrabold">Pembeli</th>
                                <th scope="col" class="px-5 py-3 font-extrabold">Metode</th>
                                <th scope="col" class="px-5 py-3 font-extrabold">Waktu selesai</th>
                                <th scope="col" class="px-5 py-3 font-extrabold">Petugas</th>
                                <th scope="col" class="px-5 py-3 font-extrabold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#D5DFDF]">
                            @foreach ($completedOrders as $order)
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs font-extrabold text-tinta">{{ $order->formattedOrderNumber() }}</td>
                                    <td class="px-5 py-3.5 font-bold text-tinta">{{ $order->user?->name ?? 'Pembeli' }}</td>
                                    <td class="px-5 py-3.5"><span class="chip chip-netral">{{ strtoupper($order->code_type ?? 'qr') }}</span></td>
                                    <td class="angka whitespace-nowrap px-5 py-3.5 text-xs text-tinta">{{ $waktu($order->completed_at, 'd M Y, H:i:s') ?? '-' }} WIB</td>
                                    <td class="px-5 py-3.5 text-xs text-tinta">{{ $order->pickupVerifier?->name ?? '-' }}</td>
                                    <td class="px-5 py-3.5">
                                        @if ($order->isDisputed())
                                            <span class="chip chip-kritis">Dalam sengketa</span>
                                        @else
                                            <span class="chip chip-brand">Selesai</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
