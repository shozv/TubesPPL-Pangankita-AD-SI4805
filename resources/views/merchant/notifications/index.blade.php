@extends('layouts.app')

{{-- Dipakai penjual (peringatan H-7/H-3/H-1) dan pembeli (kabar pesanan). --}}
@php $isBuyer = auth()->user()->isBuyer(); @endphp

@section('title', ($isBuyer ? 'Notifikasi pesanan' : 'Notifikasi Kedaluwarsa') . ' | PanganKita')
@section('page-title', $isBuyer ? 'Notifikasi pesanan' : 'Notifikasi Kedaluwarsa')
@section('page-subtitle', $isBuyer ? $kritisCount . ' belum dibaca · kabar tentang pesanan Anda' : $kritisCount . ' batch belum ditangani · dikirim otomatis pada H-7, H-3, H-1')

@push('header-actions')
    @if ($unreadCount > 0)
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="tombol-netral px-5 text-sm">Tandai semua dibaca</button>
        </form>
    @endif
@endpush

@section('content')
    @php
        $tabs = [
            'kritis' => [$isBuyer ? 'Belum dibaca' : 'Masa kritis', $kritisCount],
            'semua' => ['Semua notifikasi', $semuaCount],
            'riwayat' => ['Sudah dibaca', $riwayatCount],
        ];
        $waktu = fn ($date) => $date->copy()->timezone('Asia/Jakarta')->locale('id');
    @endphp

    <p class="rounded-xl border border-[#D5DFDF] bg-white px-4 py-3 text-sm text-redup">
        @if ($isBuyer)
            Kabar tentang pesanan Anda, misalnya pembayaran yang terverifikasi atau pesanan yang dibatalkan otomatis karena batas waktu pembayaran habis, muncul di sini.
        @else
            Notifikasi dikirim otomatis pada <strong class="text-tinta">H-7</strong>, <strong class="text-tinta">H-3</strong>, dan <strong class="text-tinta">H-1</strong> sebelum tanggal kedaluwarsa batch.
        @endif
    </p>

    <nav aria-label="{{ $isBuyer ? 'Filter notifikasi' : 'Filter notifikasi penjual' }}" class="tab-bar mt-6">
        @foreach ($tabs as $key => [$label, $count])
            <a href="{{ route('notifications.index', ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif class="tab-item angka">
                {{ $label }} ({{ $count }})
            </a>
        @endforeach
    </nav>

    <div class="mt-5 space-y-3.5">
        @forelse ($notifications as $notification)
            @php
                $type = $notification->type;
                $isExpiry = in_array($type, ['expiry_h1', 'expiry_h3', 'expiry_h7'], true);
                $isCancelled = str_starts_with($type, 'order_cancelled');

                [$chipClass, $chipLabel] = match (true) {
                    $type === 'expiry_h1' => ['chip-kritis-padat', 'H-1'],
                    $type === 'expiry_h3' => ['chip-peringatan-padat', 'H-3'],
                    $type === 'expiry_h7' => ['chip-peringatan', 'H-7'],
                    $isCancelled => ['chip-kritis', 'Pesanan dibatalkan'],
                    $type === 'merchant_verified' => ['chip-brand', 'Toko terverifikasi'],
                    $type === 'merchant_rejected' => ['chip-kritis', 'Pengajuan ditolak'],
                    default => ['chip-netral', 'Info'],
                };

                $unreadLabel = $isExpiry ? 'Belum ditangani' : 'Baru';
                $unreadClass = match ($type) {
                    'expiry_h1' => 'chip-kritis',
                    'expiry_h3' => 'chip-peringatan',
                    default => 'chip-brand',
                };
                $createdAt = $waktu($notification->created_at);
            @endphp

            <article class="rounded-xl border {{ $type === 'expiry_h1' && ! $notification->is_read ? 'border-[#FDA4AF]' : 'border-[#D5DFDF]' }} bg-white p-5 {{ $notification->is_read ? 'opacity-80' : '' }}">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="chip {{ $chipClass }} angka">{{ $chipLabel }}</span>
                            @if ($notification->is_read)
                                <span class="chip chip-netral">Sudah dibaca</span>
                            @else
                                <span class="chip {{ $unreadClass }}">{{ $unreadLabel }}</span>
                            @endif
                            <time datetime="{{ $notification->created_at->toIso8601String() }}" class="angka text-xs text-redup">
                                {{ $createdAt->diffForHumans() }} ({{ $createdAt->translatedFormat('d M Y, H:i') }} WIB)
                            </time>
                        </div>
                        <h2 class="mt-2.5 text-base font-extrabold text-tinta">{{ $notification->title }}</h2>
                        @if ($notification->body)
                            <p class="mt-1 text-sm text-redup">{{ $notification->body }}</p>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($isBuyer)
                            <a href="{{ route('orders.index') }}" class="tombol-utama px-4 text-xs">Lihat pesanan</a>
                        @elseif ($notification->batch_id)
                            <a href="{{ route('merchant.inventory.index') }}" class="tombol-utama px-4 text-xs">Cek di Inventaris</a>
                        @endif

                        @if (! $notification->is_read)
                            <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                @csrf
                                <button type="submit" class="tombol-netral px-4 text-xs">{{ $isBuyer ? 'Tandai dibaca' : 'Tandai ditangani' }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <section class="rounded-xl border border-[#D5DFDF] bg-white p-10 text-center">
                <h2 class="text-lg font-extrabold text-tinta">
                    @if ($tab === 'riwayat')
                        Belum ada notifikasi yang ditandai sudah dibaca
                    @elseif ($isBuyer)
                        Belum ada notifikasi baru
                    @elseif ($tab === 'kritis')
                        Tidak ada peringatan kedaluwarsa yang belum ditangani
                    @else
                        Belum ada notifikasi masuk
                    @endif
                </h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-redup">
                    @if ($isBuyer)
                        Pemberitahuan otomatis akan muncul saat status pembayaran atau pesanan Anda berubah.
                    @else
                        Sistem memeriksa masa simpan seluruh batch aktif setiap hari pukul 00:05 WIB.
                    @endif
                </p>
                @if ($isBuyer && $tab !== 'riwayat')
                    <a href="{{ route('catalog.clearance') }}" class="tombol-utama mt-5 px-6 text-sm">Buka katalog clearance</a>
                @endif
            </section>
        @endforelse
    </div>

    @if ($notifications->hasPages())
        <div class="mt-6">
            {{ $notifications->links() }}
        </div>
    @endif
@endsection
