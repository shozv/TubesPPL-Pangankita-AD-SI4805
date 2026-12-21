@extends('layouts.app')

@section('title', 'Rincian Pesanan ' . $order->formattedOrderNumber() . ' | PanganKita')
@section('page-title', 'Rincian Pesanan ' . $order->formattedOrderNumber())
@section('page-subtitle', 'Status transaksi, serah terima, ulasan, dan komplain')

@section('content')
@php
    $rupiah = fn ($value) => 'Rp' . number_format((float) $value, 0, ',', '.');
    [$statusClass, $statusLabel] = match (true) {
        $order->isPendingPayment() => ['chip-peringatan', 'Menunggu pembayaran'],
        $order->isPaid() => ['chip-brand', 'Lunas, siap diambil'],
        $order->isCompleted() => ['chip-netral', 'Selesai'],
        $order->isCancelled() => ['chip-kritis', 'Dibatalkan'],
        $order->isDisputed() => ['chip-kritis', 'Dalam sengketa'],
        default => ['chip-netral', ucfirst(str_replace('_', ' ', $order->status))],
    };
    $subtotal = $order->items->sum(fn ($i) => (float) $i->unit_price * (float) $i->qty);
@endphp

<div class="max-w-4xl space-y-6">
    <a href="{{ route('orders.index') }}" class="tautan inline-flex min-h-11 items-center text-sm font-bold">Kembali ke Pesanan Saya</a>

    @if ($order->isCancelled())
        <section role="alert" class="rounded-xl border border-[#F43F5E] bg-[#FFE4E6] p-5 text-[#9F1239]">
            <h2 class="text-base font-extrabold">Pesanan dibatalkan</h2>
            <p class="mt-1 text-sm font-bold">Alasan: {{ $order->cancellationReasonDisplay() }}</p>
            @if ($order->isCancelledByBuyer())
                <p class="mt-1 text-xs leading-relaxed">Pesanan ini dibatalkan atas permintaan Anda sebelum pembayaran. Seluruh stok yang sempat direservasi telah dikembalikan ke katalog clearance.</p>
            @else
                <p class="mt-1 text-xs font-bold">Dibatalkan otomatis karena batas waktu bayar habis.</p>
                <p class="mt-1 text-xs leading-relaxed">Pesanan yang tidak dibayar sampai batas waktu otomatis dibatalkan, dan seluruh stok yang sempat direservasi telah dikembalikan ke katalog clearance.</p>
            @endif
            @if ($order->payment?->status === \App\Models\Payment::STATUS_SETTLEMENT)
                <p class="mt-3 rounded-lg border border-[#F59E0B] bg-[#FEF3C7] px-3 py-2 text-xs font-bold text-[#92400E]">
                    Dana pembayaran Anda (Ref: <span class="font-mono">{{ $order->payment->gateway_ref }}</span>) diterima setelah pesanan dibatalkan dan sudah dicatat untuk pengembalian dana (refund).
                </p>
            @endif
        </section>
    @elseif ($order->isPendingPayment())
        <section role="alert" class="rounded-xl border border-[#F59E0B] bg-[#FEF3C7] p-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="max-w-xl text-[#92400E]">
                    <h2 class="text-base font-extrabold">Menunggu pembayaran</h2>
                    <p class="mt-1 text-sm">
                        Sisa waktu pembayaran: <strong class="angka font-extrabold">{{ (int) ceil($order->remainingSeconds() / 60) }} menit</strong>
                        (batas akhir <span class="angka font-bold">{{ $order->expires_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</span>).
                    </p>
                    <p class="mt-1 text-xs">Apabila melewati batas waktu, pesanan dibatalkan otomatis oleh sistem dan stok dikembalikan ke katalog.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('payments.show', $order) }}" class="tombol-utama px-5 text-sm">Bayar sekarang</a>
                    <form method="POST" action="{{ route('orders.cancel', $order) }}"
                          data-confirm="Batalkan pesanan ini sekarang?"
                          data-confirm-body="Stok yang sedang direservasi akan langsung dikembalikan ke katalog clearance."
                          data-confirm-label="Ya, batalkan" data-confirm-tone="danger">
                        @csrf
                        <button type="submit" class="tombol-bahaya px-5 text-xs">Batalkan pesanan</button>
                    </form>
                </div>
            </div>
        </section>
    @elseif ($order->isPaid())
        <section class="rounded-xl border border-brand-200 bg-brand-50 p-5">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="max-w-xl">
                    <h2 class="text-base font-extrabold text-brand-900">Pembayaran lunas, pesanan siap diambil</h2>
                    @if ($order->isOwnedBy(auth()->user()))
                        <p class="mt-1 text-sm text-brand-900">Tunjukkan kode QR atau OTP 6 digit kepada staf di <strong>{{ $order->merchant?->store_name ?? 'toko mitra' }}</strong> saat pengambilan barang.</p>
                    @else
                        <p class="mt-1 text-sm text-brand-900">Kode serah terima QR/OTP hanya ditampilkan kepada pembeli dan diverifikasi saat pengambilan.</p>
                    @endif
                </div>
                @if ($order->isOwnedBy(auth()->user()))
                    <a href="{{ route('orders.handover.show', $order) }}" class="tombol-utama px-6 text-sm">Buka kode QR / OTP</a>
                @endif
            </div>
        </section>

        @if ($order->isOwnedBy(auth()->user()))
            @include('orders.partials._handover-code-card', ['order' => $order])
        @endif
    @elseif ($order->isCompleted())
        @include('orders.partials._handover-code-card', ['order' => $order])
    @endif

    <section aria-labelledby="judul-detail-transaksi" class="space-y-6 rounded-xl border border-[#D5DFDF] bg-white p-6">
        <h2 id="judul-detail-transaksi" class="sr-only">Informasi transaksi</h2>
        <div class="grid gap-4 border-b border-[#D5DFDF] pb-5 sm:grid-cols-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-redup">Nomor transaksi</p>
                <p class="mt-1 font-mono text-base font-extrabold text-tinta">{{ $order->formattedOrderNumber() }}</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-redup">Waktu pemesanan</p>
                <p class="angka mt-1 text-sm font-bold text-tinta">{{ $order->created_at?->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</p>
            </div>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-redup">Status transaksi</p>
                <p class="mt-1"><span class="chip {{ $statusClass }}">{{ $statusLabel }}</span></p>
            </div>
        </div>

        <div class="rounded-xl border border-[#D5DFDF] bg-[#F7FAFA] p-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-redup">Lokasi pengambilan</h3>
            <p class="mt-1 text-base font-extrabold text-tinta">{{ $order->merchant?->store_name }}</p>
            <p class="text-sm text-redup">{{ collect([$order->merchant?->address, $order->merchant?->district, $order->merchant?->city])->filter()->implode(', ') }}</p>
            <p class="mt-2 text-xs text-redup">Metode pengambilan: <strong class="font-extrabold text-tinta">Ambil mandiri di toko</strong></p>
        </div>

        <div>
            <h3 class="mb-3 text-sm font-extrabold text-tinta">Produk yang dipesan</h3>
            <div class="overflow-x-auto rounded-xl border border-[#D5DFDF]">
                <table class="w-full min-w-[540px] text-left text-sm">
                    <thead class="border-b border-[#D5DFDF] bg-[#F7FAFA] text-xs uppercase tracking-wider text-redup">
                        <tr>
                            <th scope="col" class="px-4 py-3 font-extrabold">Produk</th>
                            <th scope="col" class="px-4 py-3 font-extrabold">Nomor batch</th>
                            <th scope="col" class="px-4 py-3 font-extrabold">Kedaluwarsa</th>
                            <th scope="col" class="px-4 py-3 text-right font-extrabold">Harga satuan</th>
                            <th scope="col" class="px-4 py-3 text-center font-extrabold">Jumlah</th>
                            <th scope="col" class="px-4 py-3 text-right font-extrabold">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#D5DFDF]">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="px-4 py-3">
                                    <p class="font-extrabold text-tinta">{{ $item->batch?->product?->name ?? 'Produk' }}</p>
                                    <p class="text-xs text-redup">{{ collect([$item->batch?->product?->category?->name, $item->batch?->product?->unit])->filter()->implode(' · ') }}</p>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs text-tinta">{{ $item->batch?->lot_number ?? '-' }}</td>
                                <td class="angka px-4 py-3 text-xs font-bold text-tinta">{{ $item->batch?->expiry_date?->translatedFormat('d M Y') ?? '-' }}</td>
                                <td class="angka px-4 py-3 text-right text-tinta">{{ $rupiah($item->unit_price) }}</td>
                                <td class="angka px-4 py-3 text-center font-extrabold text-tinta">{{ rtrim(rtrim((string) $item->qty, '0'), '.') }}</td>
                                <td class="angka px-4 py-3 text-right font-extrabold text-tinta">{{ $rupiah((float) $item->unit_price * (float) $item->qty) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <dl class="space-y-2 border-t border-[#D5DFDF] pt-4 text-sm">
            <div class="flex justify-between text-redup">
                <dt>Subtotal produk</dt>
                <dd class="angka font-bold text-tinta">{{ $rupiah($subtotal) }}</dd>
            </div>
            @if ((float) $order->shipping_fee > 0)
                <div class="flex justify-between text-redup">
                    <dt>Biaya pengiriman</dt>
                    <dd class="angka font-bold text-tinta">{{ $rupiah($order->shipping_fee) }}</dd>
                </div>
            @endif
            @if ((float) $order->service_fee > 0)
                <div class="flex justify-between text-redup">
                    <dt>Biaya layanan</dt>
                    <dd class="angka font-bold text-tinta">{{ $rupiah($order->service_fee) }}</dd>
                </div>
            @endif
            <div class="flex justify-between border-t border-[#D5DFDF] pt-3 text-base font-extrabold text-tinta">
                <dt>Total pembayaran</dt>
                <dd class="angka text-xl font-black text-brand-800">{{ $rupiah($order->totalAmount()) }}</dd>
            </div>
        </dl>

        @if ($order->note)
            <p class="border-t border-[#D5DFDF] pt-3 text-xs text-redup">
                <strong class="font-extrabold text-tinta">Catatan pembeli:</strong> {{ $order->note }}
            </p>
        @endif
    </section>

    @include('orders.partials._review-and-dispute-section', ['order' => $order])
</div>
@endsection
