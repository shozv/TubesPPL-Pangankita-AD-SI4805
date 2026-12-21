@extends('layouts.app')

@section('title', 'Rincian Pesanan ' . $order->formattedOrderNumber() . ' — PanganKita')
@section('page-title', 'Rincian Pesanan ' . $order->formattedOrderNumber())
@section('page-subtitle', 'Informasi status transaksi, serah terima, ulasan, dan komplain')

@section('content')
<div class="max-w-4xl space-y-6">

    {{-- Tombol Kembali --}}
    <div>
        <a
            href="{{ route('orders.index') }}"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700 hover:underline"
        >
            ← Kembali ke Pesanan Saya
        </a>
    </div>

    {{-- Banner Status Khusus PBI-11: Dibatalkan Otomatis / Menunggu Pembayaran --}}
    @if ($order->isCancelled())
        <div class="rounded-xl border border-rose-300 bg-rose-50 p-5 shadow-sm" role="alert">
            <div class="flex items-start gap-3">
                <span aria-hidden="true" class="flex size-8 shrink-0 items-center justify-center rounded-full bg-rose-200 text-rose-800 font-bold">✕</span>
                <div>
                    <h3 class="text-base font-bold text-rose-950">Pesanan Dibatalkan</h3>
                    <p class="mt-1 text-sm font-semibold text-rose-900">
                        Alasan: {{ $order->cancellationReasonDisplay() }}
                    </p>
                    @if ($order->isCancelledByBuyer())
                        <p class="mt-1 text-xs text-rose-800 leading-relaxed">
                            Pesanan ini dibatalkan atas permintaan Anda sebelum pembayaran. Seluruh kuota persediaan stok yang sempat direservasi telah dikembalikan ke katalog clearance.
                        </p>
                    @else
                        <p class="mt-1 text-xs text-rose-800 leading-relaxed">
                            Sesuai mekanisme <strong>Auto-Cancel Timeout (SKF-11)</strong>, pesanan yang tidak diselesaikan dalam batas waktu pembayaran otomatis dibatalkan dan seluruh kuota persediaan stok yang sempat direservasi telah dikembalikan ke katalog clearance.
                        </p>
                    @endif
                    @if ($order->payment?->status === \App\Models\Payment::STATUS_SETTLEMENT)
                        <p class="mt-2 rounded-md border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-950">
                            Dana pembayaran Anda (Ref: <span class="font-mono">{{ $order->payment->gateway_ref }}</span>) diterima setelah pesanan dibatalkan dan telah tercatat untuk proses pengembalian dana (refund).
                        </p>
                    @endif
                </div>
            </div>
        </div>
    @elseif ($order->isPendingPayment())
        @php
            $remSeconds = $order->remainingSeconds();
            $remMinutes = ceil($remSeconds / 60);
        @endphp
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-5 shadow-sm" role="alert">
            <div class="flex items-start gap-3">
                <span aria-hidden="true" class="flex size-8 shrink-0 items-center justify-center rounded-full bg-amber-200 text-amber-900 font-bold">⏰</span>
                <div class="flex-1">
                    <h3 class="text-base font-bold text-amber-950">Menunggu Pembayaran</h3>
                    <p class="mt-1 text-sm text-amber-900">
                        Sisa batas waktu: <strong>~{{ $remMinutes }} menit</strong> (Batas akhir: {{ $order->expires_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB).
                    </p>
                    <p class="mt-1 text-xs text-amber-800">
                        Harap selesaikan pembayaran sebelum batas waktu berakhir. Sistem akan membatalkan pesanan ini secara otomatis dan mengembalikan stok ke katalog jika waktu habis (PBI-11).
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('payments.show', $order) }}" class="inline-flex min-h-11 items-center rounded-lg bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800">Bayar sekarang</a>
                    <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan pesanan ini?')">
                        @csrf
                        <button
                            type="submit"
                            class="rounded-lg border border-rose-300 bg-white px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50"
                        >
                            Batalkan Sekarang
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @elseif ($order->isPaid())
        @if ($order->isOwnedBy(auth()->user()))
            <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span aria-hidden="true" class="flex size-8 shrink-0 items-center justify-center rounded-full bg-emerald-200 text-emerald-900 font-bold">✓</span>
                        <div>
                            <h3 class="text-base font-bold text-emerald-950">Pembayaran Terverifikasi (Lunas)</h3>
                            <p class="mt-1 text-xs text-emerald-800 leading-relaxed">
                                Pesanan siap diambil di toko mitra. Tunjukkan kode serah terima QR/OTP kepada staf penjual di toko saat pengambilan (PBI-10).
                            </p>
                        </div>
                    </div>
                    <a
                        href="{{ route('orders.handover.show', $order) }}"
                        class="rounded-md bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800"
                    >
                        Lihat Halaman QR/OTP
                    </a>
                </div>
            </div>

            @include('orders.partials._handover-code-card', ['order' => $order])
        @else
            <div class="rounded-xl border border-emerald-300 bg-emerald-50 p-5 shadow-sm">
                <div class="flex items-start gap-3">
                    <span aria-hidden="true" class="flex size-8 shrink-0 items-center justify-center rounded-full bg-emerald-200 text-emerald-900 font-bold">✓</span>
                    <div>
                        <h3 class="text-base font-bold text-emerald-950">Pembayaran Terverifikasi (Lunas)</h3>
                        <p class="mt-1 text-xs text-emerald-800 leading-relaxed">
                            Pesanan siap diambil di toko mitra. Kode serah terima QR/OTP hanya ditampilkan kepada pembeli dan diverifikasi saat pengambilan (PBI-10).
                        </p>
                    </div>
                </div>
            </div>
        @endif
    @elseif ($order->isCompleted())
        @include('orders.partials._handover-code-card', ['order' => $order])
    @endif

    {{-- Kartu Detail Pesanan --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500 font-semibold">Nomor Transaksi</p>
                <p class="font-mono text-lg font-bold text-slate-900">{{ $order->formattedOrderNumber() }}</p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500 font-semibold">Waktu Pemesanan</p>
                <p class="text-sm font-medium text-slate-800">
                    {{ $order->created_at?->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i:s') }} WIB
                </p>
            </div>
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500 font-semibold">Status</p>
                <p class="text-sm font-bold {{ $order->isCancelled() || $order->isDisputed() ? 'text-rose-700' : ($order->isPaid() || $order->isCompleted() ? 'text-emerald-700' : 'text-amber-700') }}">
                    {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                </p>
            </div>
        </div>

        {{-- Info Merchant Toko --}}
        <div class="rounded-lg bg-slate-50 p-4">
            <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-600">Mitra Penjual</h4>
            <p class="mt-1 text-base font-bold text-slate-900">{{ $order->merchant?->store_name }}</p>
            <p class="text-xs text-slate-600">{{ $order->merchant?->address }}, {{ $order->merchant?->district }}, {{ $order->merchant?->city }}</p>
            <p class="mt-2 text-xs text-slate-500">Metode: <strong>{{ ucfirst($order->pickup_method) }} (Ambil Mandiri di Toko)</strong></p>
        </div>

        {{-- Tabel Rincian Item --}}
        <div>
            <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-600 mb-3">Produk Yang Dipesan</h4>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="py-2.5">Produk</th>
                            <th class="py-2.5">Nomor Lot</th>
                            <th class="py-2.5">Kedaluwarsa</th>
                            <th class="py-2.5 text-right">Harga Satuan</th>
                            <th class="py-2.5 text-center">Qty</th>
                            <th class="py-2.5 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="py-3 font-medium text-slate-900">
                                    {{ $item->batch?->product?->name ?? 'Produk' }}
                                    <span class="block text-xs text-slate-500">{{ $item->batch?->product?->category?->name ?? '' }}</span>
                                </td>
                                <td class="py-3 font-mono text-xs text-slate-600">
                                    {{ $item->batch?->lot_number ?? '-' }}
                                </td>
                                <td class="py-3 text-xs text-slate-600">
                                    {{ $item->batch?->expiry_date?->translatedFormat('d M Y') ?? '-' }}
                                </td>
                                <td class="py-3 text-right tabular-nums text-slate-700">
                                    Rp{{ number_format($item->unit_price, 0, ',', '.') }}
                                </td>
                                <td class="py-3 text-center tabular-nums text-slate-800 font-semibold">
                                    {{ rtrim(rtrim((string) $item->qty, '0'), '.') }}
                                </td>
                                <td class="py-3 text-right tabular-nums font-semibold text-slate-900">
                                    Rp{{ number_format((float) $item->unit_price * (float) $item->qty, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Rincian Biaya & Total --}}
        <div class="border-t border-slate-100 pt-4 space-y-2 text-sm">
            <div class="flex justify-between text-slate-600">
                <span>Subtotal Barang</span>
                <span class="tabular-nums">Rp{{ number_format($order->items->sum(fn ($i) => (float) $i->unit_price * (float) $i->qty), 0, ',', '.') }}</span>
            </div>
            @if ((float) $order->shipping_fee > 0)
                <div class="flex justify-between text-slate-600">
                    <span>Biaya Pengiriman</span>
                    <span class="tabular-nums">Rp{{ number_format($order->shipping_fee, 0, ',', '.') }}</span>
                </div>
            @endif
            @if ((float) $order->service_fee > 0)
                <div class="flex justify-between text-slate-600">
                    <span>Biaya Layanan</span>
                    <span class="tabular-nums">Rp{{ number_format($order->service_fee, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="flex justify-between border-t border-slate-200 pt-2 text-base font-bold text-slate-900">
                <span>Total Pembayaran</span>
                <span class="text-emerald-800 tabular-nums">Rp{{ number_format($order->totalAmount(), 0, ',', '.') }}</span>
            </div>
        </div>

        @if ($order->note)
            <div class="border-t border-slate-100 pt-3 text-xs text-slate-600">
                <span class="font-semibold text-slate-700">Catatan Pesanan:</span> {{ $order->note }}
            </div>
        @endif
    </div>

    {{-- Bagian Ulasan & Pengajuan Dispute Pembeli (PBI-12) --}}
    @include('orders.partials._review-and-dispute-section', ['order' => $order])

</div>
@endsection
