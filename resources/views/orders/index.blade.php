@extends('layouts.app')

@section('title', 'Pesanan Saya — PanganKita')
@section('page-title', 'Pesanan Saya')
@section('page-subtitle', 'Riwayat pesanan dan status serah terima di satu tempat · PBI-11')

@section('content')
<div class="space-y-6">

    {{-- ═══════════════════════════════════════════════════════════════════════
         Tab Navigasi Status Pesanan (Mengacu Mockup Proposal Hal 44)
         ════════════════════════════════════════════════════════════════════ --}}
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
        <a
            href="{{ route('orders.index', ['tab' => 'aktif']) }}"
            class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition-colors {{ $tab === 'aktif' ? 'bg-emerald-700 text-white font-semibold' : 'text-slate-600 hover:bg-slate-100' }}"
        >
            <span>Aktif</span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $tab === 'aktif' ? 'bg-emerald-800 text-emerald-100' : 'bg-slate-200 text-slate-700' }}">
                {{ $aktifCount }}
            </span>
        </a>

        <a
            href="{{ route('orders.index', ['tab' => 'selesai']) }}"
            class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition-colors {{ $tab === 'selesai' ? 'bg-emerald-700 text-white font-semibold' : 'text-slate-600 hover:bg-slate-100' }}"
        >
            <span>Selesai</span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $tab === 'selesai' ? 'bg-emerald-800 text-emerald-100' : 'bg-slate-200 text-slate-700' }}">
                {{ $selesaiCount }}
            </span>
        </a>

        <a
            href="{{ route('orders.index', ['tab' => 'dibatalkan']) }}"
            class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition-colors {{ $tab === 'dibatalkan' ? 'bg-emerald-700 text-white font-semibold' : 'text-slate-600 hover:bg-slate-100' }}"
        >
            <span>Dibatalkan</span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $tab === 'dibatalkan' ? 'bg-rose-100 text-rose-800' : 'bg-slate-200 text-slate-700' }}">
                {{ $dibatalkanCount }}
            </span>
        </a>

        <a
            href="{{ route('orders.index', ['tab' => 'semua']) }}"
            class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition-colors {{ $tab === 'semua' ? 'bg-emerald-700 text-white font-semibold' : 'text-slate-600 hover:bg-slate-100' }}"
        >
            <span>Semua</span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $tab === 'semua' ? 'bg-emerald-800 text-emerald-100' : 'bg-slate-200 text-slate-700' }}">
                {{ $semuaCount }}
            </span>
        </a>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         Daftar Kartu Pesanan
         ════════════════════════════════════════════════════════════════════ --}}
    @if ($orders->isEmpty())
        <div class="rounded-xl border border-slate-200 bg-white p-12 text-center">
            <span aria-hidden="true" class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-2xl">📦</span>
            <h3 class="mt-4 text-base font-semibold text-slate-900">Belum ada pesanan pada tab ini</h3>
            <p class="mt-1 text-sm text-slate-600">
                Temukan berbagai bahan pangan berkualitas dengan diskon clearance di katalog kami.
            </p>
            <div class="mt-6">
                <a
                    href="{{ route('catalog.clearance') }}"
                    class="inline-flex items-center gap-2 rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-800"
                >
                    Lihat Katalog Clearance
                </a>
            </div>
        </div>
    @else
        <div class="space-y-5">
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

                    $remSeconds = $order->remainingSeconds();
                    $remMinutes = ceil($remSeconds / 60);
                @endphp

                <article class="overflow-hidden rounded-xl border {{ $isCancelled ? 'border-rose-200 bg-rose-50/20' : 'border-slate-200 bg-white' }} shadow-sm">
                    {{-- Header Kartu Pesanan --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/60 px-5 py-3">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="font-mono text-sm font-bold text-slate-900">{{ $order->formattedOrderNumber() }}</span>
                            <span class="text-xs text-slate-500">•</span>
                            <span class="text-xs font-medium text-slate-700">{{ $order->merchant?->store_name ?? 'Toko Pangan' }}</span>
                            <span class="text-xs text-slate-500">•</span>
                            <time class="text-xs text-slate-500" datetime="{{ $order->created_at?->toIso8601String() }}">
                                {{ $order->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                            </time>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            @if ($isPending)
                                <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                    <span class="size-1.5 rounded-full bg-amber-500"></span>
                                    Menunggu Pembayaran
                                </span>
                            @elseif ($isPaid)
                                <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                    <span class="size-1.5 rounded-full bg-emerald-600"></span>
                                    Lunas, siap diambil
                                </span>
                            @elseif ($isCompleted)
                                <span class="inline-flex items-center gap-1 rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-800">
                                    Selesai
                                </span>
                            @elseif ($isCancelled)
                                <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-800">
                                    Dibatalkan
                                </span>
                            @elseif ($isDisputed)
                                <span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-800">
                                    Dalam Sengketa
                                </span>
                            @endif

                            @if ($hasReview)
                                <span class="status-chip bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    ★ {{ $order->review->rating }}/{{ \App\Models\Review::MAX_RATING }} · Diulas
                                </span>
                            @endif

                            @if ($hasDispute)
                                @php
                                    $disputeChip = match ($order->dispute->status) {
                                        \App\Models\Dispute::STATUS_RESOLVED => ['class' => 'bg-emerald-100 text-emerald-700', 'label' => 'Dispute: Resolved'],
                                        \App\Models\Dispute::STATUS_REJECTED => ['class' => 'bg-rose-100 text-rose-700', 'label' => 'Dispute: Rejected'],
                                        default => ['class' => 'bg-amber-100 text-amber-800', 'label' => 'Dispute: Open'],
                                    };
                                @endphp
                                <span class="status-chip {{ $disputeChip['class'] }}">
                                    {{ $disputeChip['label'] }}
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Banner Peringatan / Status Khusus (SKF-11 Auto-Cancel & Alasan) --}}
                    @if ($isPending)
                        <div class="border-b border-amber-200 bg-amber-50 px-5 py-2.5 text-xs text-amber-900">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2">
                                    <span aria-hidden="true" class="font-bold">⏰</span>
                                    <span>
                                        Sisa waktu bayar: <strong>~{{ $remMinutes }} menit</strong> (batas: {{ $order->expires_at?->timezone('Asia/Jakarta')->format('H:i') }} WIB) · setelah lewat batas, pesanan dibatalkan otomatis dan stok dikembalikan.
                                    </span>
                                </div>
                                <span class="text-xs font-semibold text-amber-800">PBI-11 Timeout</span>
                            </div>
                        </div>
                    @elseif ($isCancelled)
                        <div class="border-b border-rose-200 bg-rose-50 px-5 py-2.5 text-xs text-rose-900">
                            <div class="flex items-start gap-2">
                                <span aria-hidden="true" class="mt-0.5 font-bold text-rose-600">✕</span>
                                <div>
                                    <p class="font-semibold text-rose-950">
                                        Alasan Pembatalan: {{ $order->cancellationReasonDisplay() }}
                                    </p>
                                    @if ($order->isCancelledByBuyer())
                                        <p class="mt-0.5 text-rose-800">
                                            Pesanan ini dibatalkan atas permintaan Anda. Stok dari batch produk yang sempat direservasi telah dikembalikan ke katalog clearance.
                                        </p>
                                    @else
                                        <p class="mt-0.5 text-rose-800">
                                            Stok dari batch produk yang sempat direservasi telah dikembalikan ke katalog clearance secara otomatis (SKF-11).
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($hasDispute)
                        @php
                            $disputeStripTone = match ($order->dispute->status) {
                                \App\Models\Dispute::STATUS_RESOLVED => 'border-emerald-200 bg-emerald-50 text-emerald-950',
                                \App\Models\Dispute::STATUS_REJECTED => 'border-rose-200 bg-rose-50 text-rose-950',
                                default => 'border-amber-200 bg-amber-50 text-amber-950',
                            };
                        @endphp
                        <div class="border-b {{ $disputeStripTone }} px-5 py-2.5 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="min-w-0 flex-1 truncate">
                                    @if ($order->dispute->isFinalized())
                                        <span class="font-semibold">
                                            Keputusan Admin ({{ $order->dispute->isResolved() ? 'Resolved' : 'Rejected' }}):
                                        </span>
                                        <span>{{ $order->dispute->admin_note ?: 'Dispute telah diputuskan.' }}</span>
                                    @else
                                        <span class="font-semibold">Dispute Sedang Ditinjau Admin:</span>
                                        <span>{{ $order->dispute->reason }}</span>
                                    @endif
                                </p>
                                <a
                                    href="{{ route('orders.show', $order) }}#dispute-pesanan"
                                    class="shrink-0 font-semibold underline-offset-2 hover:underline"
                                >
                                    Lihat detail ›
                                </a>
                            </div>
                        </div>
                    @endif

                    {{-- Daftar Rincian Item Pesanan --}}
                    <div class="divide-y divide-slate-100 px-5 py-3">
                        @foreach ($order->items as $item)
                            <div class="flex items-center justify-between gap-4 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-slate-900">
                                        {{ $item->batch?->product?->name ?? 'Produk Pangan' }}
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        Lot: <span class="font-mono text-slate-700">{{ $item->batch?->lot_number ?? '-' }}</span> ·
                                        {{ rtrim(rtrim((string) $item->qty, '0'), '.') }} {{ $item->batch?->product?->unit ?? 'unit' }} × Rp{{ number_format($item->unit_price, 0, ',', '.') }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <span class="text-sm font-semibold text-slate-900">
                                        Rp{{ number_format((float) $item->unit_price * (float) $item->qty, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Footer Kartu Pesanan: Total & Aksi --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/50 px-5 py-3.5">
                        <div class="text-xs text-slate-600">
                            Total Tagihan:
                            <span class="ml-1 text-base font-bold text-emerald-800">
                                Rp{{ number_format($order->totalAmount(), 0, ',', '.') }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a
                                href="{{ route('orders.show', $order) }}"
                                class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Lihat Rincian
                            </a>

                            @if ($isPaid)
                                <a
                                    href="{{ route('orders.handover.show', $order) }}"
                                    class="inline-flex items-center rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800"
                                >
                                    Kode QR/OTP
                                </a>
                            @endif

                            @if ($canReview)
                                <a
                                    href="{{ route('orders.show', $order) }}#ulasan-pesanan"
                                    class="inline-flex items-center rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800"
                                >
                                    Beri Ulasan
                                </a>
                            @endif

                            @if ($canDispute)
                                <a
                                    href="{{ route('orders.show', $order) }}#dispute-pesanan"
                                    class="inline-flex items-center rounded-lg border border-rose-300 bg-white px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50"
                                >
                                    Ajukan Dispute
                                </a>
                            @elseif ($hasDispute)
                                <a
                                    href="{{ route('orders.show', $order) }}#dispute-pesanan"
                                    class="inline-flex items-center rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100"
                                >
                                    Lihat Status Dispute
                                </a>
                            @endif

                            @if ($isPending)
                                <a
                                    href="{{ route('payments.show', $order) }}"
                                    class="inline-flex items-center rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800"
                                >
                                    Bayar sekarang
                                </a>

                                <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini? Stok akan dikembalikan ke katalog.')">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                                    >
                                        Batalkan
                                    </button>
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

</div>
@endsection
