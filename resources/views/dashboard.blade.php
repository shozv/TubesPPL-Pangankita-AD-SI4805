@extends('layouts.app')

@section('title', 'Dashboard | PanganKita')
@section('page-title', 'Dashboard')
@section('page-subtitle', ($merchant ? $merchant->store_name . ' · ' : '') . now('Asia/Jakarta')->translatedFormat('d F Y'))

@php
    $canSell = $merchant && $merchant->isVerified();
@endphp

@push('header-actions')
    @if ($merchant)
        @php $unreadHeaderNotif = \App\Models\Notification::where('user_id', auth()->id())->where('is_read', false)->count(); @endphp
        <a href="{{ route('notifications.index') }}" class="relative rounded-md border border-slate-300 bg-white py-1.5 pl-3 pr-5 text-sm font-medium text-slate-700 hover:bg-slate-50">
            Notifikasi
            @if ($unreadHeaderNotif > 0)
                <span aria-hidden="true" class="absolute -right-1.5 -top-1.5 flex size-5 items-center justify-center rounded-full bg-rose-600 text-xs font-bold text-white">{{ $unreadHeaderNotif }}</span>
                <span class="sr-only">, {{ $unreadHeaderNotif }} belum dibaca</span>
            @endif
        </a>
        @if ($canSell)
            <a href="{{ route('merchant.inventory.create') }}" class="rounded-md bg-emerald-700 px-3 py-1.5 text-sm font-semibold text-white hover:bg-emerald-800">Tambah batch</a>
        @endif
    @endif
@endpush

@section('content')
    @if ($merchant)
        @if (! $merchant->isVerified())
            {{-- PBI-13: merchant pending/rejected tahu kenapa menu jual terkunci. --}}
            @if ($merchant->isRejected())
                <div class="mb-6 border-l-4 border-rose-600 bg-white p-5 text-sm text-slate-800" role="status">
                    <p class="font-semibold text-rose-800">Pengajuan toko ditolak Admin.</p>
                    <p class="mt-1">Alasan: {{ $merchant->rejection_reason }}</p>
                    <p class="mt-1 text-slate-600">Menu Inventaris, Produk, dan Aturan Diskon tetap terkunci. Hubungi Admin untuk mengajukan ulang.</p>
                </div>
            @else
                <div class="mb-6 border-l-4 border-amber-600 bg-white p-5 text-sm text-slate-800" role="status">
                    <p class="font-semibold text-amber-900">Toko sedang menunggu verifikasi Admin.</p>
                    <p class="mt-1 text-slate-600">Menu Inventaris, Produk, dan Aturan Diskon terbuka setelah dokumen legalitas disetujui.</p>
                </div>
            @endif
        @endif

        @php
            $activeBatches = $batches->reject(fn ($b) => in_array($b->status, ['sold', 'wasted'], true));
            $totalUnits = $activeBatches->sum('qty_available');
            $criticalCount = $batches->filter(fn ($b) => $b->shelfLifeLevel() === 'critical' && ! in_array($b->status, ['sold', 'wasted'], true))->count();
            $warningCount = $batches->filter(fn ($b) => $b->shelfLifeLevel() === 'warning' && ! in_array($b->status, ['sold', 'wasted'], true))->count();
            $expiredCount = $batches->where('status', 'expired')->count();
            [$statusLabel, $statusChip] = match ($merchant->verification_status) {
                'verified' => ['Terverifikasi', 'bg-emerald-100 text-emerald-800'],
                'rejected' => ['Ditolak', 'bg-rose-100 text-rose-700'],
                default => ['Menunggu verifikasi', 'bg-amber-100 text-amber-800'],
            };
        @endphp

        <h2 class="sr-only">Ringkasan stok</h2>
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-600">Stok aktif</p>
                <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ $activeBatches->count() }} batch</p>
                <p class="mt-1 text-xs text-slate-600">{{ number_format($totalUnits, 0, ',', '.') }} unit tersedia</p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-rose-700">Kritis (≤ H-3)</p>
                <p class="mt-2 text-2xl font-bold tabular-nums text-rose-700">{{ $criticalCount }} batch</p>
                <p class="mt-1 text-xs text-slate-600">{{ $expiredCount }} batch kedaluwarsa</p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-amber-800">Peringatan (H-4 s.d. H-7)</p>
                <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ $warningCount }} batch</p>
                <p class="mt-1 text-xs text-slate-600">{{ $merchant->products->count() }} produk terdaftar</p>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-600">Status toko</p>
                <p class="mt-3"><span class="status-chip {{ $statusChip }}">{{ $statusLabel }}</span></p>
                <p class="mt-2 truncate text-xs text-slate-600">{{ $merchant->store_name }}</p>
            </article>
        </section>

        <section class="layout-dashboard mt-6 grid gap-6">
            <div class="min-w-0 rounded-xl border border-slate-200 bg-white">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Batch paling mendesak (FEFO)</h2>
                        <p class="text-xs text-slate-600">Diurutkan dari kedaluwarsa terdekat</p>
                    </div>
                    @if ($canSell)
                        <a href="{{ route('merchant.inventory.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">Lihat semua ›</a>
                    @endif
                </div>
                <div class="table-scroll">
                    <table class="w-full min-w-mini text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                            <tr>
                                <th scope="col" class="px-5 py-2 font-medium">Produk</th>
                                <th scope="col" class="px-5 py-2 font-medium">No. batch</th>
                                <th scope="col" class="px-5 py-2 font-medium">Expired</th>
                                <th scope="col" class="px-5 py-2 font-medium">Sisa</th>
                                <th scope="col" class="px-5 py-2 text-right font-medium">Qty</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse ($urgentBatches as $batch)
                                @php
                                    $days = $batch->daysLeft();
                                    $rowClass = match ($batch->shelfLifeLevel()) {
                                        'critical' => 'row-critical',
                                        'warning' => 'row-warning',
                                        'expired' => 'bg-slate-50',
                                        default => '',
                                    };
                                    $chipClass = match (true) {
                                        $days < 0 => 'bg-rose-100 text-rose-700',
                                        $days <= 1 => 'bg-rose-600 text-white',
                                        $days <= 3 => 'bg-amber-700 text-white',
                                        default => 'bg-slate-100 text-slate-700',
                                    };
                                @endphp
                                <tr class="{{ $rowClass }}">
                                    <td class="px-5 py-3">
                                        <p class="whitespace-nowrap font-medium text-slate-900">{{ $batch->product->name }}</p>
                                        <p class="text-xs text-slate-600">{{ $batch->product->category?->name ?? 'Tanpa kategori' }} · {{ $batch->product->unit }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-slate-600">{{ $batch->lot_number }}</td>
                                    <td class="whitespace-nowrap px-5 py-3 text-slate-700">{{ $batch->expiry_date->translatedFormat('d M Y') }}</td>
                                    <td class="px-5 py-3">
                                        <span class="status-chip {{ $chipClass }}">{{ $days < 0 ? 'Lewat ' . abs($days) . ' hari' : 'H-' . $days }}</span>
                                    </td>
                                    <td class="px-5 py-3 text-right tabular-nums text-slate-700">{{ rtrim(rtrim($batch->qty_available, '0'), '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-600">
                                        <p class="font-medium text-slate-800">Belum ada batch tercatat.</p>
                                        @if ($canSell)
                                            <p class="mt-1">Catat stok masuk agar sistem bisa mengurutkan FEFO.</p>
                                            <a href="{{ route('merchant.inventory.create') }}" class="mt-3 inline-flex rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Tambah batch</a>
                                        @else
                                            <p class="mt-1">Batch bisa dicatat setelah toko diverifikasi Admin.</p>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="space-y-6">
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold text-slate-900">Perlu tindakan</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        @if ($criticalCount > 0)
                            <li class="flex items-center justify-between gap-3 border-l-4 border-rose-600 bg-white px-3 py-2">
                                <span class="text-slate-700">{{ $criticalCount }} batch kritis (≤ H-3)</span>
                                @if ($canSell)<a href="{{ route('merchant.inventory.index') }}" class="text-xs font-semibold text-rose-700 hover:underline">Tangani</a>@endif
                            </li>
                        @endif
                        @if ($expiredCount > 0)
                            <li class="flex items-center justify-between gap-3 border-l-4 border-slate-800 bg-white px-3 py-2">
                                <span class="text-slate-700">{{ $expiredCount }} batch kedaluwarsa</span>
                                @if ($canSell)<a href="{{ route('merchant.inventory.index') }}" class="text-xs font-semibold text-slate-800 hover:underline">Tangani</a>@endif
                            </li>
                        @endif
                        @if ($warningCount > 0)
                            <li class="flex items-center justify-between gap-3 border-l-4 border-amber-700 bg-white px-3 py-2">
                                <span class="text-slate-700">{{ $warningCount }} batch masuk masa peringatan</span>
                                @if ($canSell)<a href="{{ route('merchant.inventory.index') }}" class="text-xs font-semibold text-amber-800 hover:underline">Lihat</a>@endif
                            </li>
                        @endif
                        @if ($activeBatches->isEmpty() && $expiredCount === 0)
                            <li class="border-l-4 border-slate-300 bg-white px-3 py-2 text-slate-700">Belum ada batch aktif untuk dipantau.</li>
                        @elseif ($criticalCount === 0 && $expiredCount === 0 && $warningCount === 0)
                            <li class="border-l-4 border-emerald-700 bg-white px-3 py-2 text-slate-700">Semua batch dalam kondisi normal.</li>
                        @endif
                    </ul>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h2 class="text-sm font-semibold text-slate-900">Cara sistem membaca masa simpan</h2>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex items-center gap-3"><dt><span class="status-chip w-20 justify-center bg-slate-100 text-slate-700">Normal</span></dt><dd class="text-slate-600">sisa lebih dari 7 hari</dd></div>
                        <div class="flex items-center gap-3"><dt><span class="status-chip w-20 justify-center bg-amber-100 text-amber-800">Warning</span></dt><dd class="text-slate-600">sisa 4 sampai 7 hari</dd></div>
                        <div class="flex items-center gap-3"><dt><span class="status-chip w-20 justify-center bg-rose-100 text-rose-700">Critical</span></dt><dd class="text-slate-600">sisa 3 hari atau kurang</dd></div>
                        <div class="flex items-center gap-3"><dt><span class="status-chip w-20 justify-center bg-slate-800 text-white">Expired</span></dt><dd class="text-slate-600">lewat tanggal, tidak dijual</dd></div>
                    </dl>
                    <p class="mt-3 text-xs text-slate-600">FEFO: batch yang paling dekat kedaluwarsa dijual lebih dulu.</p>
                </div>

                @if ($canSell)
                    <a href="{{ route('merchant.inventory.index') }}" class="card-hover block rounded-xl border border-slate-200 bg-white p-5">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Inventaris</p>
                        <p class="title-display mt-1 text-xl">Kelola batch dan stok</p>
                        <p class="mt-1 text-sm text-slate-600">Lihat semua batch, catat stok baru, dan pantau tanggal kedaluwarsa.</p>
                        <p class="mt-3 text-sm font-medium text-emerald-700">Buka inventaris ›</p>
                    </a>
                @endif
            </div>
        </section>
    @elseif ($user->isAdmin())
        @php
            $verificationCounts = [
                'pending' => ['Menunggu verifikasi', \App\Models\Merchant::where('verification_status', \App\Models\Merchant::STATUS_PENDING)->count(), 'text-amber-800'],
                'verified' => ['Terverifikasi', \App\Models\Merchant::where('verification_status', 'verified')->count(), 'text-emerald-800'],
                'rejected' => ['Ditolak', \App\Models\Merchant::where('verification_status', 'rejected')->count(), 'text-rose-700'],
            ];
            $disputeCounts = [
                \App\Models\Dispute::STATUS_OPEN => ['Dispute terbuka (Open)', \App\Models\Dispute::status(\App\Models\Dispute::STATUS_OPEN)->count(), 'text-amber-800'],
                \App\Models\Dispute::STATUS_RESOLVED => ['Dispute disetujui (Resolved)', \App\Models\Dispute::status(\App\Models\Dispute::STATUS_RESOLVED)->count(), 'text-emerald-800'],
                \App\Models\Dispute::STATUS_REJECTED => ['Dispute ditolak (Rejected)', \App\Models\Dispute::status(\App\Models\Dispute::STATUS_REJECTED)->count(), 'text-rose-700'],
            ];
        @endphp
        <h2 class="sr-only">Ringkasan verifikasi merchant</h2>
        <section class="grid gap-4 sm:grid-cols-3">
            @foreach ($verificationCounts as $key => [$label, $total, $tone])
                <a href="{{ route('admin.merchants.index', ['status' => $key]) }}" class="card-hover block rounded-xl border border-slate-200 bg-white p-5">
                    <p class="text-xs font-medium uppercase tracking-wide {{ $tone }}">{{ $label }}</p>
                    <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ $total }} merchant</p>
                    <p class="mt-1 text-sm font-medium text-emerald-700">Lihat daftar ›</p>
                </a>
            @endforeach
        </section>

        <h2 class="sr-only">Ringkasan moderasi dispute</h2>
        <section class="mt-6 grid gap-4 sm:grid-cols-3">
            @foreach ($disputeCounts as $key => [$label, $total, $tone])
                <a href="{{ route('admin.disputes.index', ['status' => $key]) }}" class="card-hover block rounded-xl border border-slate-200 bg-white p-5">
                    <p class="text-xs font-medium uppercase tracking-wide {{ $tone }}">{{ $label }}</p>
                    <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ $total }} dispute</p>
                    <p class="mt-1 text-sm font-medium text-emerald-700">Kelola dispute ›</p>
                </a>
            @endforeach
        </section>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-white p-6">
                <h2 class="title-display text-xl">Verifikasi legalitas mitra toko</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Periksa dokumen NIB/SIUP dan koordinat toko sebelum merchant boleh berjualan. Penolakan wajib menyertakan alasan yang akan dibaca merchant.
                </p>
                <a href="{{ route('admin.merchants.index') }}" class="mt-4 inline-flex rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Tinjau pengajuan</a>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-6">
                <h2 class="title-display text-xl">Moderasi dispute &amp; komplain pembeli</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Tinjau pengajuan komplain pesanan selesai beserta bukti foto dari pembeli, lalu tetapkan keputusan <strong>resolved</strong> atau <strong>rejected</strong> dengan catatan.
                </p>
                <a href="{{ route('admin.disputes.index') }}" class="mt-4 inline-flex rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Buka moderasi dispute</a>
            </div>
        </div>
    @else
        <div class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="title-display text-2xl">Halo, {{ $user->name }}</h2>
            <p class="mt-1 max-w-2xl text-sm text-slate-600">
                Produk layak konsumsi dengan harga jauh lebih murah ada di katalog Pangan Clearance. Harga turun mengikuti sisa masa simpan.
            </p>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="{{ route('catalog.clearance') }}" class="inline-flex rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Buka katalog clearance</a>
                <a href="{{ route('cart.index') }}" class="inline-flex rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Keranjang Belanja</a>
                <a href="{{ route('orders.index') }}" class="inline-flex rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Pesanan Saya</a>
            </div>
        </div>
    @endif
@endsection
