@extends('layouts.app')

{{-- PBI-03: dipakai penjual (peringatan H-7/H-3/H-1) dan pembeli (kabar pesanan). --}}
@php $isBuyer = auth()->user()->isBuyer(); @endphp

@section('title', ($isBuyer ? 'Notifikasi' : 'Notifikasi Kedaluwarsa') . ' — PanganKita')
@section('page-title', $isBuyer ? 'Notifikasi' : 'Notifikasi Kedaluwarsa')
@section('page-subtitle', $isBuyer ? $kritisCount . ' belum dibaca · kabar tentang pesanan Anda' : $kritisCount . ' batch belum ditangani · dikirim otomatis pada H-7, H-3, H-1')

@push('header-actions')
    @if($unreadCount > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                Tandai semua dibaca
            </button>
        </form>
    @endif
@endpush

@section('content')
    {{-- Banner info --}}
    <div class="rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">
        @if ($isBuyer)
            Kabar tentang pesanan Anda, misalnya pesanan yang dibatalkan otomatis karena batas waktu pembayaran habis, muncul di sini.
        @else
            Notifikasi dikirim otomatis pada <span class="font-semibold text-slate-900">H-7</span>, <span class="font-semibold text-slate-900">H-3</span>, dan <span class="font-semibold text-slate-900">H-1</span> sebelum tanggal kedaluwarsa persediaan bahan pangan.
        @endif
    </div>

    {{-- Tabs --}}
    <div class="mt-6">
        <div class="inline-flex flex-wrap rounded-lg bg-slate-100 p-1">
            <a href="{{ route('notifications.index', ['tab' => 'kritis']) }}"
               class="rounded-md px-4 py-1.5 text-sm font-medium transition-colors {{ $tab === 'kritis' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                {{ $isBuyer ? 'Belum dibaca' : 'Masa kritis' }} ({{ $kritisCount }})
            </a>
            <a href="{{ route('notifications.index', ['tab' => 'semua']) }}"
               class="rounded-md px-4 py-1.5 text-sm font-medium transition-colors {{ $tab === 'semua' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                Semua notifikasi ({{ $semuaCount }})
            </a>
            <a href="{{ route('notifications.index', ['tab' => 'riwayat']) }}"
               class="rounded-md px-4 py-1.5 text-sm font-medium transition-colors {{ $tab === 'riwayat' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                Sudah dibaca ({{ $riwayatCount }})
            </a>
        </div>

        {{-- Notification List --}}
        <div class="mt-5 space-y-3">
            @forelse ($notifications as $notification)
                @php
                    $isH1 = $notification->type === 'expiry_h1';
                    $isH3 = $notification->type === 'expiry_h3';
                    $isH7 = $notification->type === 'expiry_h7';

                    $borderClass = match(true) {
                        $isH1 => 'border-rose-600',
                        $isH3 => 'border-amber-500',
                        $isH7 => 'border-slate-400',
                        default => 'border-emerald-600',
                    };

                    $isCancelled = str_starts_with($notification->type, 'order_cancelled');
                    $isRejected = $notification->type === 'merchant_rejected';

                    $chipClass = match(true) {
                        $isH1 => 'bg-rose-600 text-white',
                        $isH3 => 'bg-amber-700 text-white',
                        $isH7, $isCancelled, $isRejected => 'bg-slate-200 text-slate-800',
                        default => 'bg-emerald-100 text-emerald-800',
                    };

                    $chipLabel = match(true) {
                        $isH1 => 'H-1',
                        $isH3 => 'H-3',
                        $isH7 => 'H-7',
                        $isCancelled => 'Pesanan dibatalkan',
                        $notification->type === 'merchant_verified' => 'Toko terverifikasi',
                        $isRejected => 'Pengajuan ditolak',
                        default => 'Info',
                    };
                @endphp

                <article class="rounded-xl border-l-4 {{ $borderClass }} border-y border-r border-slate-200 bg-white p-5 transition {{ $notification->is_read ? 'opacity-80 bg-slate-50/50' : '' }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2">
                                <span class="status-chip {{ $chipClass }}">{{ $chipLabel }}</span>
                                <span class="text-xs text-slate-500">{{ $notification->created_at->diffForHumans() }} ({{ $notification->created_at->format('d M Y, H:i') }})</span>
                                @if($notification->is_read)
                                    <span class="status-chip bg-slate-100 text-slate-600 text-[11px]">Sudah dibaca</span>
                                @endif
                            </div>
                            <p class="mt-2 text-base font-semibold text-slate-900">{{ $notification->title }}</p>
                            @if($notification->body)
                                <p class="mt-1 text-sm text-slate-600">{{ $notification->body }}</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if($isBuyer)
                                <a href="{{ route('orders.index') }}"
                                   class="rounded-md bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800 transition-colors">
                                    Lihat pesanan
                                </a>
                            @elseif($notification->batch_id)
                                <a href="{{ route('merchant.inventory.index') }}"
                                   class="rounded-md bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800 transition-colors">
                                    Cek di Inventaris
                                </a>
                            @endif

                            @if(! $notification->is_read)
                                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                    @csrf
                                    <button type="submit"
                                            class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
                                        {{ $isBuyer ? 'Tandai dibaca' : 'Tandai ditangani' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-12 text-center">
                    <p class="text-base font-medium text-slate-700">
                        @if($isBuyer && $tab !== 'riwayat')
                            Belum ada notifikasi baru.
                        @elseif($tab === 'kritis')
                            Tidak ada notifikasi kedaluwarsa masa kritis yang belum dibaca.
                        @elseif($tab === 'riwayat')
                            Belum ada notifikasi yang ditandai sudah dibaca.
                        @else
                            Belum ada notifikasi masuk.
                        @endif
                    </p>
                    <p class="mt-1 text-sm text-slate-600">
                        @if ($isBuyer)
                            Notifikasi muncul saat status pesanan Anda berubah.
                        @else
                            Sistem memeriksa batch yang memasuki H-7, H-3, dan H-1 setiap hari pukul 00:05 WIB.
                        @endif
                    </p>
                </div>
            @endforelse
        </div>

        @if($notifications->hasPages())
            <div class="mt-6">
                {{ $notifications->links() }}
            </div>
        @endif
    </div>
@endsection

