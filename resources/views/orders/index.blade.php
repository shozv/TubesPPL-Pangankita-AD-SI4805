@extends('layouts.app')

@section('title', 'Pesanan saya | PanganKita')
@section('page-title', 'Pesanan saya')
@section('page-subtitle', 'Pantau batas waktu pembayaran, status pengambilan, dan riwayat transaksi Anda.')

@section('content')
@php
    $tabs = [
        'aktif' => ['label' => 'Aktif', 'count' => $aktifCount],
        'selesai' => ['label' => 'Selesai', 'count' => $selesaiCount],
        'dibatalkan' => ['label' => 'Dibatalkan', 'count' => $dibatalkanCount],
        'semua' => ['label' => 'Semua', 'count' => $semuaCount],
    ];
    $rupiah = fn ($value) => 'Rp' . number_format((float) $value, 0, ',', '.');
@endphp

<nav aria-label="Status pesanan" class="tab-bar">
    @foreach ($tabs as $key => $item)
        <a href="{{ route('orders.index', ['tab' => $key]) }}"
           @if ($tab === $key) aria-current="page" @endif
           class="tab-item">
            <span>{{ $item['label'] }}</span>
            <span class="chip {{ $tab === $key ? 'chip-brand' : 'chip-netral' }} angka">{{ $item['count'] }}</span>
        </a>
    @endforeach
</nav>

@if ($orders->isEmpty())
    <section class="mt-6 rounded-xl border border-[#D5DFDF] bg-white p-10 text-center">
        @if ((int) $semuaCount === 0)
            <h2 class="text-lg font-extrabold text-tinta">Belum ada riwayat pesanan</h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-redup">Pesanan yang Anda buat dari katalog clearance akan muncul di halaman ini.</p>
        @else
            <h2 class="text-lg font-extrabold text-tinta">Tidak ada pesanan pada tab ini</h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-redup">Pilih tab status lain atau mulai belanja di katalog clearance.</p>
        @endif
        <a href="{{ route('catalog.clearance') }}" class="tombol-utama mt-5 px-6 text-sm">Lihat katalog clearance</a>
    </section>
@else
    <div class="mt-6 space-y-5">
        @foreach ($orders as $order)
            @php
                $currentUser = auth()->user();
                $isPending = $order->isPendingPayment();
                $isPaid = $order->isPaid();
                $isCompleted = $order->isCompleted();
                $isCancelled = $order->isCancelled();
                $isDisputed = $order->isDisputed();

                $hasReview = $order->hasReview();
                $hasDispute = $order->hasDispute();
                $canReview = $currentUser ? $order->canBeReviewedBy($currentUser) : false;
                $canDispute = $currentUser ? $order->canBeDisputedBy($currentUser) : false;

                $remMinutes = (int) ceil($order->remainingSeconds() / 60);

                [$statusClass, $statusLabel] = match (true) {
                    $isPending => ['chip-peringatan', 'Menunggu pembayaran'],
                    $isPaid => ['chip-brand', 'Lunas, siap diambil'],
                    $isCompleted => ['chip-netral', 'Selesai'],
                    $isCancelled => ['chip-kritis', 'Dibatalkan'],
                    $isDisputed => ['chip-kritis', 'Dalam sengketa'],
                    default => [null, null],
                };
                $totalTone = $isCancelled ? 'text-redup' : ($isCompleted ? 'text-tinta' : 'text-brand-800');
            @endphp

            <article class="overflow-hidden rounded-xl border {{ $isCancelled ? 'border-[#F43F5E]' : 'border-[#D5DFDF]' }} bg-white">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#D5DFDF] bg-[#F7FAFA] px-5 py-3.5">
                    <div class="flex min-w-0 flex-wrap items-center gap-2 text-sm">
                        <h2 class="font-mono font-extrabold text-tinta">{{ $order->formattedOrderNumber() }}</h2>
                        <span aria-hidden="true" class="text-redup">·</span>
                        <span class="font-bold text-tinta">{{ $order->merchant?->store_name ?? 'Toko pangan' }}</span>
                        <span aria-hidden="true" class="text-redup">·</span>
                        <time class="angka text-xs text-redup" datetime="{{ $order->created_at?->toIso8601String() }}">
                            {{ $order->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                        </time>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($statusLabel)
                            <span class="chip {{ $statusClass }}">{{ $statusLabel }}</span>
                        @endif

                        @if ($hasReview)
                            <span class="chip chip-brand">
                                <span aria-hidden="true">★</span> {{ $order->review->rating }}/{{ \App\Models\Review::MAX_RATING }} · Diulas
                            </span>
                        @endif

                        @if ($hasDispute)
                            @php
                                [$disputeClass, $disputeLabel] = match ($order->dispute->status) {
                                    \App\Models\Dispute::STATUS_RESOLVED => ['chip-brand', 'Dispute: Resolved'],
                                    \App\Models\Dispute::STATUS_REJECTED => ['chip-kritis', 'Dispute: Rejected'],
                                    default => ['chip-peringatan', 'Dispute: Open'],
                                };
                            @endphp
                            <span class="chip {{ $disputeClass }}">{{ $disputeLabel }}</span>
                        @endif
                    </div>
                </div>

                @if ($isPending)
                    <div class="border-b border-[#F59E0B] bg-[#FEF3C7] px-5 py-2.5 text-xs text-[#92400E]">
                        Sisa waktu pembayaran: <strong class="angka font-extrabold">{{ $remMinutes }} menit</strong>
                        (batas <span class="angka font-bold">{{ $order->expires_at?->timezone('Asia/Jakarta')->format('H:i') }} WIB</span>).
                        Lewat dari waktu tersebut, pesanan dibatalkan otomatis dan stok dikembalikan ke katalog.
                    </div>
                @elseif ($isCancelled)
                    <div class="border-b border-[#FDA4AF] bg-[#FFE4E6] px-5 py-2.5 text-xs text-[#9F1239]">
                        <p class="font-extrabold">Alasan pembatalan: {{ $order->cancellationReasonDisplay() }}</p>
                        @if ($order->isCancelledByBuyer())
                            <p class="mt-0.5">Pesanan ini dibatalkan atas permintaan Anda. Stok yang sempat direservasi telah dikembalikan ke katalog clearance.</p>
                        @else
                            <p class="mt-0.5">Stok yang sempat direservasi telah dikembalikan otomatis ke katalog clearance.</p>
                        @endif
                    </div>
                @endif

                @if ($hasDispute)
                    @php
                        $disputeStripTone = match ($order->dispute->status) {
                            \App\Models\Dispute::STATUS_RESOLVED => 'border-[#D5DFDF] bg-brand-50 text-tinta',
                            \App\Models\Dispute::STATUS_REJECTED => 'border-[#FDA4AF] bg-[#FFE4E6] text-[#9F1239]',
                            default => 'border-[#F59E0B] bg-[#FEF3C7] text-[#92400E]',
                        };
                    @endphp
                    <div class="border-b {{ $disputeStripTone }} px-5 py-2.5 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="min-w-0 flex-1">
                                @if ($order->dispute->isFinalized())
                                    <span class="font-extrabold">Keputusan Admin ({{ $order->dispute->isResolved() ? 'Resolved' : 'Rejected' }}):</span>
                                    <span>{{ $order->dispute->admin_note ?: 'Dispute telah diputuskan.' }}</span>
                                @else
                                    <span class="font-extrabold">Dispute Sedang Ditinjau Admin:</span>
                                    <span>{{ $order->dispute->reason }}</span>
                                @endif
                            </p>
                            <a href="{{ route('orders.show', $order) }}#dispute-pesanan" class="tautan shrink-0 font-bold">Lihat detail</a>
                        </div>
                    </div>
                @endif

                <div class="divide-y divide-[#D5DFDF] px-5 py-2">
                    @foreach ($order->items as $item)
                        <div class="flex items-center justify-between gap-4 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-extrabold text-tinta">{{ $item->batch?->product?->name ?? 'Produk pangan' }}</p>
                                <p class="text-xs text-redup">
                                    Batch <span class="font-mono text-tinta">{{ $item->batch?->lot_number ?? '-' }}</span> ·
                                    <span class="angka">{{ rtrim(rtrim((string) $item->qty, '0'), '.') }} {{ $item->batch?->product?->unit ?? 'unit' }} × {{ $rupiah($item->unit_price) }}</span>
                                </p>
                            </div>
                            <span class="angka shrink-0 text-sm font-extrabold text-tinta">{{ $rupiah((float) $item->unit_price * (float) $item->qty) }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[#D5DFDF] bg-[#F7FAFA] px-5 py-3.5">
                    <p class="text-sm text-redup">
                        Total tagihan: <strong class="angka ml-1 text-base font-black {{ $totalTone }}">{{ $rupiah($order->totalAmount()) }}</strong>
                    </p>

                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('orders.show', $order) }}" class="tombol-netral px-4 text-xs">Lihat rincian</a>

                        @if ($isPaid)
                            <a href="{{ route('orders.handover.show', $order) }}" class="tombol-utama px-4 text-xs">Kode QR/OTP</a>
                        @endif

                        @if ($canReview)
                            <a href="{{ route('orders.show', $order) }}#ulasan-pesanan" class="tombol-utama px-4 text-xs">Beri Ulasan</a>
                        @endif

                        @if ($canDispute)
                            <a href="{{ route('orders.show', $order) }}#dispute-pesanan" class="tombol-bahaya px-4 text-xs">Ajukan Dispute</a>
                        @elseif ($hasDispute)
                            <a href="{{ route('orders.show', $order) }}#dispute-pesanan" class="tombol-netral px-4 text-xs">Lihat Status Dispute</a>
                        @endif

                        @if ($isPending)
                            <a href="{{ route('payments.show', $order) }}" class="tombol-utama px-4 text-xs">Bayar sekarang</a>

                            <form method="POST" action="{{ route('orders.cancel', $order) }}"
                                  data-confirm="Batalkan pesanan {{ $order->formattedOrderNumber() }}?"
                                  data-confirm-body="Pesanan akan dibatalkan dan stok dikembalikan ke katalog clearance."
                                  data-confirm-label="Batalkan pesanan" data-confirm-tone="danger">
                                @csrf
                                <button type="submit" class="tombol-bahaya px-4 text-xs">Batalkan</button>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach

        <div class="pt-2">
            {{ $orders->links() }}
        </div>
    </div>
@endif
@endsection
