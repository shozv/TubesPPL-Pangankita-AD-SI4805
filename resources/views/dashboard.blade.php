@extends('layouts.app')

@section('title', 'Dashboard — PanganKita')
@section('page-title', 'Dashboard')
@section('page-subtitle', $merchant ? $merchant->store_name . ' · ' . now()->translatedFormat('d F Y') : now()->translatedFormat('d F Y'))

@push('header-actions')
    @if($merchant)
        @php $unreadHeaderNotif = \App\Models\Notification::where('user_id', auth()->id())->where('is_read', false)->count(); @endphp
        <a href="{{ route('notifications.index') }}" class="relative rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">
            Notifikasi
            @if($unreadHeaderNotif > 0)
                <span class="absolute -right-1.5 -top-1.5 flex size-5 items-center justify-center rounded-full bg-rose-600 text-xs font-bold text-white">{{ $unreadHeaderNotif }}</span>
            @endif
        </a>
        <a href="{{ route('merchant.inventory.create') }}" class="rounded-md bg-emerald-700 px-3 py-1.5 text-sm font-semibold text-white hover:bg-emerald-800 transition-colors">Tambah Batch</a>
    @endif
@endpush

@section('content')
    @if($merchant && ! $merchant->isVerified())
        {{-- PBI-13: merchant pending/rejected tahu kenapa menu jual terkunci. --}}
        @if($merchant->isRejected())
            <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-5 text-sm text-rose-800" role="status">
                <p class="font-semibold">Pengajuan toko ditolak Admin.</p>
                <p class="mt-1">Alasan: {{ $merchant->rejection_reason }}</p>
                <p class="mt-1 text-xs text-rose-700">Menu Inventaris tetap terkunci. Hubungi Admin untuk mengajukan ulang.</p>
            </div>
        @else
            <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800" role="status">
                <p class="font-semibold">Toko sedang menunggu verifikasi Admin.</p>
                <p class="mt-1 text-xs">Menu Inventaris terbuka setelah dokumen legalitas disetujui.</p>
            </div>
        @endif
    @endif

    @if($merchant)
        {{-- Summary cards --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @php
                $totalBatches = $batches->count();
                $totalUnits = $batches->sum('qty_available');
                $criticalCount = $batches->filter(fn ($b) => $b->shelfLifeLevel() === 'critical' && ! in_array($b->status, ['sold', 'wasted'], true))->count();
                $expiredCount = $batches->where('status', 'expired')->count();
            @endphp
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Nilai stok</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $totalBatches }} batch</p>
                <p class="mt-1 text-xs text-slate-500">{{ number_format($totalUnits, 0, ',', '.') }} unit tersedia</p>
            </article>
            <article class="rounded-xl border border-rose-200 bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-rose-600">Kritis (≤ H-3)</p>
                <p class="mt-2 text-2xl font-bold text-rose-700">{{ $criticalCount }} batch</p>
                <p class="mt-1 text-xs text-slate-500">{{ $expiredCount }} batch kedaluwarsa</p>
            </article>
            <article class="rounded-xl border border-emerald-200 bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-emerald-700">Status merchant</p>
                <p class="mt-2 text-2xl font-bold text-emerald-700">{{ ucfirst($merchant->verification_status) }}</p>
                <p class="mt-1 text-xs text-slate-500">{{ $merchant->store_name }}</p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total produk</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $merchant->products->count() }}</p>
                <p class="mt-1 text-xs text-slate-500">di {{ $totalBatches }} batch</p>
            </article>
        </section>

        {{-- Main grid: FEFO table + side panels --}}
        <section class="mt-6 grid gap-6 xl:grid-cols-[1.6fr_1fr]">
            {{-- Batch paling mendesak --}}
            <div class="rounded-xl border border-slate-200 bg-white">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Batch paling mendesak (FEFO)</h2>
                        <p class="text-xs text-slate-500">Diurutkan dari kedaluwarsa terdekat</p>
                    </div>
                    <a href="{{ route('merchant.inventory.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">Lihat semua</a>
                </div>
                <div class="table-scroll">
                    <table class="w-full min-w-mini text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-2 font-medium">Produk</th>
                                <th class="px-5 py-2 font-medium">Lot</th>
                                <th class="px-5 py-2 font-medium">Expired</th>
                                <th class="px-5 py-2 font-medium">Sisa</th>
                                <th class="px-5 py-2 font-medium">Qty</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($urgentBatches as $batch)
                                @php
                                    $rowClass = match($batch->shelfLifeLevel()) {
                                        'critical' => 'bg-rose-50/60',
                                        'warning' => 'bg-amber-50/60',
                                        'expired' => 'bg-slate-50',
                                        default => '',
                                    };
                                    $chipClass = match(true) {
                                        $batch->daysLeft() <= 1 => 'bg-rose-600 text-white',
                                        $batch->daysLeft() <= 3 => 'bg-amber-700 text-white',
                                        $batch->daysLeft() < 0 => 'bg-rose-100 text-rose-700',
                                        default => 'bg-slate-100 text-slate-600',
                                    };
                                @endphp
                                <tr class="{{ $rowClass }}">
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-slate-900">{{ $batch->product->name }}</p>
                                        <p class="text-xs text-slate-600">{{ $batch->product->category?->name ?? '' }} · {{ rtrim(rtrim($batch->qty_available, '0'), '.') }} {{ $batch->product->unit }}</p>
                                    </td>
                                    <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $batch->lot_number }}</td>
                                    <td class="px-5 py-3 text-slate-700">{{ $batch->expiry_date->format('d M Y') }}</td>
                                    <td class="px-5 py-3">
                                        <span class="status-chip {{ $chipClass }}">
                                            @if($batch->daysLeft() < 0)
                                                Lewat {{ abs($batch->daysLeft()) }} hari
                                            @else
                                                H-{{ $batch->daysLeft() }}
                                            @endif
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-slate-700">{{ rtrim(rtrim($batch->qty_available, '0'), '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada batch tercatat.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Side panels --}}
            <div class="space-y-6">
                {{-- Perlu tindakan --}}
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold text-slate-900">Perlu tindakan</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        @if($criticalCount > 0)
                        <li class="flex items-center justify-between rounded-md bg-rose-50 px-3 py-2">
                            <span class="text-slate-700">{{ $criticalCount }} batch kritis (≤ H-3)</span>
                            <a href="{{ route('merchant.inventory.index') }}" class="text-xs font-semibold text-rose-700 hover:underline">Tangani</a>
                        </li>
                        @endif
                        @if($expiredCount > 0)
                        <li class="flex items-center justify-between rounded-md bg-amber-50 px-3 py-2">
                            <span class="text-slate-700">{{ $expiredCount }} batch kedaluwarsa</span>
                            <a href="{{ route('merchant.inventory.index') }}" class="text-xs font-semibold text-amber-800 hover:underline">Tangani</a>
                        </li>
                        @endif
                        @if($criticalCount === 0 && $expiredCount === 0)
                        <li class="flex items-center justify-between rounded-md bg-emerald-50 px-3 py-2">
                            <span class="text-slate-700">Semua batch dalam kondisi normal</span>
                        </li>
                        @endif
                    </ul>
                </div>

                {{-- Info FEFO --}}
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold text-slate-900">Cara kerja FEFO</h2>
                    <ul class="mt-3 space-y-3 text-sm">
                        <li class="flex items-start gap-3">
                            <span class="mt-1 size-2 shrink-0 rounded-full bg-emerald-500"></span>
                            <div>
                                <p class="font-medium text-slate-800">Evaluasi diskon & katalog</p>
                                <p class="text-xs text-slate-500">Sistem mengevaluasi status batch secara otomatis</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="mt-1 size-2 shrink-0 rounded-full bg-emerald-500"></span>
                            <div>
                                <p class="font-medium text-slate-800">Notifikasi H-7 / H-3 / H-1</p>
                                <p class="text-xs text-slate-500">Peringatan otomatis mendekati kedaluwarsa</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="mt-1 size-2 shrink-0 rounded-full bg-amber-700"></span>
                            <div>
                                <p class="font-medium text-slate-800">First Expired, First Out</p>
                                <p class="text-xs text-slate-500">Stok terdekat kedaluwarsa dijual duluan</p>
                            </div>
                        </li>
                    </ul>
                </div>

                {{-- Quick links --}}
                <a href="{{ route('merchant.inventory.index') }}" class="block rounded-xl bg-emerald-700 p-5 text-white transition hover:bg-emerald-800">
                    <p class="text-xs font-semibold uppercase tracking-wide text-emerald-50">Inventaris</p>
                    <p class="mt-1 text-lg font-bold">Kelola batch & stok</p>
                    <p class="mt-1 text-sm text-emerald-50">Lihat semua batch, tambah stok baru, dan pantau kedaluwarsa.</p>
                </a>
            </div>
        </section>
    @else
        {{-- Non-merchant dashboard --}}
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-semibold text-slate-900">Dashboard</h2>
            <p class="mt-2 text-sm text-slate-600">
                Masuk sebagai <strong>{{ $user->name }}</strong> · peran <strong>{{ $user->role }}</strong>
            </p>
            <form method="POST" action="/logout" class="mt-4">
                @csrf
                <button type="submit" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800 transition-colors">Keluar</button>
            </form>
        </div>
    @endif
@endsection
