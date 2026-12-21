@extends('layouts.app')

@section('title', 'Dashboard | PanganKita')
@section('page-title', 'Dashboard')
@section('page-subtitle', ($merchant ? $merchant->store_name . ' · ' : '') . now('Asia/Jakarta')->locale('id')->translatedFormat('d F Y'))

@php
    $canSell = $merchant && $merchant->isVerified();
@endphp

@push('header-actions')
    @if ($merchant)
        @php $unreadHeaderNotif = \App\Models\Notification::where('user_id', auth()->id())->where('is_read', false)->count(); @endphp
        <a href="{{ route('notifications.index') }}" class="tombol-netral gap-2 px-4 text-sm">
            <span>Notifikasi</span>
            @if ($unreadHeaderNotif > 0)
                <span aria-hidden="true" class="chip chip-kritis-padat angka">{{ $unreadHeaderNotif }}</span>
                <span class="sr-only">, {{ $unreadHeaderNotif }} belum dibaca</span>
            @endif
        </a>
        @if ($canSell)
            <a href="{{ route('merchant.inventory.create') }}" class="tombol-utama px-5 text-sm">Tambah batch</a>
        @endif
    @endif
@endpush

@section('content')
    @if ($merchant)
        @if (! $merchant->isVerified())
            {{-- PBI-13: merchant pending/rejected tahu kenapa menu jual terkunci. --}}
            @if ($merchant->isRejected())
                <section role="alert" class="mb-6 rounded-xl border border-[#F43F5E] bg-[#FFE4E6] p-5 text-sm text-[#9F1239]">
                    <h2 class="font-extrabold">Pengajuan toko ditolak Admin</h2>
                    <p class="mt-1 font-bold">Alasan: {{ $merchant->rejection_reason }}</p>
                    <p class="mt-1">Menu Inventaris, Produk, dan Aturan Diskon tetap terkunci. Hubungi Admin untuk mengajukan ulang dokumen.</p>
                </section>
            @else
                <section role="status" class="mb-6 rounded-xl border border-[#F59E0B] bg-[#FEF3C7] p-5 text-sm text-[#92400E]">
                    <h2 class="font-extrabold">Toko sedang menunggu verifikasi Admin</h2>
                    <p class="mt-1">Menu Inventaris, Produk, Aturan Diskon, dan Serah Terima terbuka setelah dokumen legalitas disetujui Admin.</p>
                </section>
            @endif
        @endif

        @php
            $activeBatches = $batches->reject(fn ($b) => in_array($b->status, ['sold', 'wasted'], true));
            $totalUnits = $activeBatches->sum('qty_available');
            $criticalCount = $batches->filter(fn ($b) => $b->shelfLifeLevel() === 'critical' && ! in_array($b->status, ['sold', 'wasted'], true))->count();
            $warningCount = $batches->filter(fn ($b) => $b->shelfLifeLevel() === 'warning' && ! in_array($b->status, ['sold', 'wasted'], true))->count();
            $expiredCount = $batches->where('status', 'expired')->count();
            $readyPickupCount = $canSell ? $merchant->orders()->readyForPickup()->count() : 0;
            [$statusLabel, $statusChip] = match ($merchant->verification_status) {
                'verified' => ['Terverifikasi', 'chip-brand'],
                'rejected' => ['Ditolak', 'chip-kritis'],
                default => ['Menunggu verifikasi', 'chip-peringatan'],
            };
        @endphp

        @if ($batches->isEmpty())
            <section class="rounded-xl border border-[#D5DFDF] bg-white p-10 text-center">
                <h2 class="text-lg font-extrabold text-tinta">Belum ada batch tercatat di toko Anda</h2>
                @if ($canSell)
                    <p class="mx-auto mt-1 max-w-md text-sm text-redup">Tambahkan produk dan catat batch stok masuk agar sistem dapat mengurutkan FEFO serta menerapkan diskon otomatis.</p>
                    <div class="mt-5 flex flex-wrap justify-center gap-3">
                        <a href="{{ route('merchant.products.index') }}" class="tombol-garis px-5 text-sm">1. Buat produk</a>
                        <a href="{{ route('merchant.inventory.create') }}" class="tombol-utama px-5 text-sm">2. Tambah batch pertama</a>
                    </div>
                @else
                    <p class="mx-auto mt-1 max-w-md text-sm text-redup">Batch bisa dicatat setelah toko diverifikasi Admin.</p>
                @endif
            </section>
        @else
            <div class="space-y-6">
                <section aria-labelledby="judul-ringkasan-stok" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <h2 id="judul-ringkasan-stok" class="sr-only">Ringkasan stok toko</h2>
                    <article class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Batch aktif</p>
                        <p class="angka mt-2 text-2xl font-black text-tinta">{{ $activeBatches->count() }} batch</p>
                        <p class="angka mt-1 text-xs text-redup">{{ number_format($totalUnits, 0, ',', '.') }} unit tersedia di stok</p>
                    </article>
                    <article class="rounded-xl border border-[#FDA4AF] bg-white p-5">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-[#9F1239]">Kritis (≤ H-3)</p>
                        <p class="angka mt-2 text-2xl font-black text-[#BE123C]">{{ $criticalCount }} batch</p>
                        <p class="angka mt-1 text-xs text-redup">{{ $expiredCount }} batch sudah kedaluwarsa</p>
                    </article>
                    <article class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-[#92400E]">Peringatan (H-4 s.d. H-7)</p>
                        <p class="angka mt-2 text-2xl font-black text-tinta">{{ $warningCount }} batch</p>
                        <p class="angka mt-1 text-xs text-redup">{{ $merchant->products->count() }} produk terdaftar</p>
                    </article>
                    <article class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Status toko</p>
                        <p class="mt-2.5"><span class="chip {{ $statusChip }}">{{ $statusLabel }}</span></p>
                        <p class="mt-2 truncate text-xs text-redup">{{ $merchant->store_name }}{{ $merchant->city ? ' · ' . $merchant->city : '' }}</p>
                    </article>
                </section>

                <div class="grid-panel-utama grid gap-6">
                    <section aria-labelledby="judul-fefo-mendesak" class="min-w-0 rounded-xl border border-[#D5DFDF] bg-white">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#D5DFDF] px-5 py-4">
                            <div>
                                <h2 id="judul-fefo-mendesak" class="text-base font-extrabold text-tinta">Prioritas jual berdasarkan FEFO</h2>
                                <p class="text-xs text-redup">Diurutkan dari tanggal kedaluwarsa terdekat</p>
                            </div>
                            @if ($canSell)
                                <a href="{{ route('merchant.inventory.index') }}" class="tautan text-sm font-bold">Buka semua inventaris</a>
                            @endif
                        </div>

                        <div class="table-scroll">
                            <table class="w-full min-w-[560px] text-left text-sm">
                                <thead class="border-b border-[#D5DFDF] bg-[#F7FAFA] text-xs uppercase tracking-wider text-redup">
                                    <tr>
                                        <th scope="col" class="px-5 py-3 font-extrabold">Produk</th>
                                        <th scope="col" class="px-5 py-3 font-extrabold">No. batch</th>
                                        <th scope="col" class="px-5 py-3 font-extrabold">Kedaluwarsa</th>
                                        <th scope="col" class="px-5 py-3 font-extrabold">Sisa</th>
                                        <th scope="col" class="px-5 py-3 text-right font-extrabold">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[#D5DFDF]">
                                    @forelse ($urgentBatches as $batch)
                                        @php
                                            $days = $batch->daysLeft();
                                            $rowClass = match ($batch->shelfLifeLevel()) {
                                                'critical', 'expired' => 'baris-kritis',
                                                'warning' => 'baris-peringatan',
                                                default => '',
                                            };
                                            $chipClass = match (true) {
                                                $days < 0 => 'chip-gelap',
                                                $days <= 1 => 'chip-kritis-padat',
                                                $days <= 3 => 'chip-peringatan-padat',
                                                $days <= 7 => 'chip-peringatan',
                                                default => 'chip-netral',
                                            };
                                        @endphp
                                        <tr class="{{ $rowClass }}">
                                            <td class="px-5 py-3.5">
                                                <p class="font-extrabold text-tinta">{{ $batch->product->name }}</p>
                                                <p class="text-xs text-redup">{{ $batch->product->category?->name ?? 'Tanpa kategori' }} · {{ $batch->product->unit }}</p>
                                            </td>
                                            <td class="whitespace-nowrap px-5 py-3.5 font-mono text-xs text-tinta">{{ $batch->lot_number }}</td>
                                            <td class="angka whitespace-nowrap px-5 py-3.5 text-tinta">{{ $batch->expiry_date->locale('id')->translatedFormat('d M Y') }}</td>
                                            <td class="px-5 py-3.5">
                                                <span class="chip {{ $chipClass }} angka">{{ $days < 0 ? 'Lewat ' . abs($days) . ' hari' : 'H-' . $days }}</span>
                                            </td>
                                            <td class="angka px-5 py-3.5 text-right font-extrabold text-tinta">{{ rtrim(rtrim($batch->qty_available, '0'), '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-5 py-10 text-center text-sm text-redup">Tidak ada batch aktif yang perlu diprioritaskan.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section aria-labelledby="judul-tindakan" class="h-fit rounded-xl border border-[#D5DFDF] bg-white p-5">
                        <h2 id="judul-tindakan" class="text-base font-extrabold text-tinta">Perlu tindakan hari ini</h2>
                        <ul class="mt-4 space-y-3 text-sm">
                            @if ($expiredCount > 0)
                                <li class="flex items-center justify-between gap-3 rounded-xl border border-[#FDA4AF] bg-[#FFF5F7] p-3.5">
                                    <div>
                                        <p class="angka font-extrabold text-[#9F1239]">{{ $expiredCount }} batch sudah kedaluwarsa</p>
                                        <p class="text-xs text-redup">Otomatis ditarik dari katalog, periksa fisik stok</p>
                                    </div>
                                    @if ($canSell)<a href="{{ route('merchant.inventory.index') }}" class="tombol-bahaya shrink-0 px-4 text-xs">Periksa</a>@endif
                                </li>
                            @endif
                            @if ($readyPickupCount > 0)
                                <li class="flex items-center justify-between gap-3 rounded-xl border border-[#D5DFDF] bg-[#F7FAFA] p-3.5">
                                    <div>
                                        <p class="angka font-extrabold text-tinta">{{ $readyPickupCount }} pesanan lunas siap diambil</p>
                                        <p class="text-xs text-redup">Pembeli menunggu validasi kode QR/OTP di toko</p>
                                    </div>
                                    <a href="{{ route('merchant.handover.index') }}" class="tombol-utama shrink-0 px-4 text-xs">Validasi</a>
                                </li>
                            @endif
                            @if ($criticalCount > 0)
                                <li class="flex items-center justify-between gap-3 rounded-xl border border-[#D5DFDF] bg-[#F7FAFA] p-3.5">
                                    <div>
                                        <p class="angka font-extrabold text-tinta">{{ $criticalCount }} batch kritis (≤ H-3)</p>
                                        <p class="text-xs text-redup">Jual lebih dulu sebelum kedaluwarsa</p>
                                    </div>
                                    @if ($canSell)<a href="{{ route('merchant.discount-rules.index') }}" class="tombol-netral shrink-0 px-4 text-xs">Aturan</a>@endif
                                </li>
                            @endif
                            @if ($warningCount > 0)
                                <li class="flex items-center justify-between gap-3 rounded-xl border border-[#D5DFDF] bg-[#F7FAFA] p-3.5">
                                    <div>
                                        <p class="angka font-extrabold text-tinta">{{ $warningCount }} batch masuk masa peringatan</p>
                                        <p class="text-xs text-redup">Sisa 4 sampai 7 hari</p>
                                    </div>
                                    @if ($canSell)<a href="{{ route('merchant.inventory.index') }}" class="tombol-netral shrink-0 px-4 text-xs">Lihat</a>@endif
                                </li>
                            @endif
                            @if ($activeBatches->isEmpty() && $expiredCount === 0)
                                <li class="rounded-xl border border-[#D5DFDF] bg-[#F7FAFA] p-3.5 text-redup">Belum ada batch aktif untuk dipantau.</li>
                            @elseif ($criticalCount === 0 && $expiredCount === 0 && $warningCount === 0 && $readyPickupCount === 0)
                                <li class="rounded-xl border border-[#D5DFDF] bg-[#F7FAFA] p-3.5 text-redup">Semua batch dalam kondisi normal.</li>
                            @endif
                        </ul>
                    </section>
                </div>
            </div>
        @endif
    @elseif ($user->isAdmin())
        @php
            $verificationCounts = [
                'pending' => ['Menunggu verifikasi', \App\Models\Merchant::where('verification_status', \App\Models\Merchant::STATUS_PENDING)->count(), 'text-[#92400E]', 'border-[#F59E0B]', 'Periksa dokumen sekarang'],
                'verified' => ['Terverifikasi aktif', \App\Models\Merchant::where('verification_status', 'verified')->count(), 'text-brand-800', 'border-[#D5DFDF]', 'Lihat daftar mitra'],
                'rejected' => ['Pengajuan ditolak', \App\Models\Merchant::where('verification_status', 'rejected')->count(), 'text-[#9F1239]', 'border-[#D5DFDF]', 'Lihat catatan penolakan'],
            ];
            $disputeCounts = [
                \App\Models\Dispute::STATUS_OPEN => ['Dispute terbuka (Open)', \App\Models\Dispute::status(\App\Models\Dispute::STATUS_OPEN)->count(), 'text-[#92400E]'],
                \App\Models\Dispute::STATUS_RESOLVED => ['Dispute disetujui (Resolved)', \App\Models\Dispute::status(\App\Models\Dispute::STATUS_RESOLVED)->count(), 'text-brand-800'],
                \App\Models\Dispute::STATUS_REJECTED => ['Dispute ditolak (Rejected)', \App\Models\Dispute::status(\App\Models\Dispute::STATUS_REJECTED)->count(), 'text-[#9F1239]'],
            ];
        @endphp
        <div class="space-y-6">
            <section aria-labelledby="judul-antrean-admin" class="grid gap-4 sm:grid-cols-3">
                <h2 id="judul-antrean-admin" class="sr-only">Ringkasan status verifikasi toko</h2>
                @foreach ($verificationCounts as $key => [$label, $total, $tone, $border, $cta])
                    <a href="{{ route('admin.merchants.index', ['status' => $key]) }}" class="block rounded-xl border {{ $border }} bg-white p-5 transition-colors hover:border-brand-800">
                        <p class="text-xs font-extrabold uppercase tracking-wider {{ $tone }}">{{ $label }}</p>
                        <p class="angka mt-2 text-3xl font-black text-tinta">{{ $total }} toko</p>
                        <p class="mt-2 text-sm font-bold text-brand-800 underline">{{ $cta }}</p>
                    </a>
                @endforeach
            </section>

            <section aria-labelledby="judul-ringkasan-dispute" class="grid gap-4 sm:grid-cols-3">
                <h2 id="judul-ringkasan-dispute" class="sr-only">Ringkasan moderasi dispute</h2>
                @foreach ($disputeCounts as $key => [$label, $total, $tone])
                    <a href="{{ route('admin.disputes.index', ['status' => $key]) }}" class="block rounded-xl border border-[#D5DFDF] bg-white p-5 transition-colors hover:border-brand-800">
                        <p class="text-xs font-extrabold uppercase tracking-wider {{ $tone }}">{{ $label }}</p>
                        <p class="angka mt-2 text-3xl font-black text-tinta">{{ $total }} dispute</p>
                        <p class="mt-2 text-sm font-bold text-brand-800 underline">Kelola dispute</p>
                    </a>
                @endforeach
            </section>

            <div class="grid gap-6 lg:grid-cols-3">
                <section aria-labelledby="judul-tugas-verifikasi" class="rounded-xl border border-[#D5DFDF] bg-white p-6">
                    <h2 id="judul-tugas-verifikasi" class="text-lg font-extrabold text-tinta">Verifikasi legalitas mitra toko</h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-redup">
                        Periksa dokumen NIB atau SIUP beserta titik koordinat toko sebelum mengizinkan mitra menayangkan stok ke katalog publik. Setiap penolakan wajib menyertakan alasan yang akan dibaca merchant.
                    </p>
                    <a href="{{ route('admin.merchants.index') }}" class="tombol-utama mt-5 px-6 text-sm">Buka antrean verifikasi</a>
                </section>

                <section aria-labelledby="judul-tugas-dispute" class="rounded-xl border border-[#D5DFDF] bg-white p-6">
                    <h2 id="judul-tugas-dispute" class="text-lg font-extrabold text-tinta">Moderasi dispute dan komplain pembeli</h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-redup">
                        Tinjau komplain pesanan selesai beserta bukti foto dari pembeli, lalu tetapkan keputusan disetujui atau ditolak dengan catatan.
                    </p>
                    <a href="{{ route('admin.disputes.index') }}" class="tombol-utama mt-5 px-6 text-sm">Buka moderasi dispute</a>
                </section>

                <section aria-labelledby="judul-pintasan-dampak" class="rounded-xl border border-[#D5DFDF] bg-white p-6">
                    <h2 id="judul-pintasan-dampak" class="text-lg font-extrabold text-tinta">Metrik penyelamatan pangan platform</h2>
                    <p class="mt-1.5 text-sm leading-relaxed text-redup">
                        Pantau total kilogram pangan yang terselamatkan dan kontribusi terbesar dari seluruh toko terverifikasi di PanganKita.
                    </p>
                    <a href="{{ route('admin.impact.index') }}" class="tombol-garis mt-5 px-6 text-sm">Lihat metrik lingkungan</a>
                </section>
            </div>
        </div>
    @else
        <section class="rounded-xl border border-[#D5DFDF] bg-white p-6">
            <h2 class="text-2xl font-extrabold text-tinta">Halo, {{ $user->name }}</h2>
            <p class="mt-1 max-w-2xl text-sm text-redup">
                Produk layak konsumsi dengan harga jauh lebih murah ada di katalog Pangan Clearance. Harga turun mengikuti sisa masa simpan.
            </p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('catalog.clearance') }}" class="tombol-utama px-5 text-sm">Buka katalog clearance</a>
                <a href="{{ route('cart.index') }}" class="tombol-netral px-5 text-sm">Keranjang Belanja</a>
                <a href="{{ route('orders.index') }}" class="tombol-netral px-5 text-sm">Pesanan Saya</a>
            </div>
        </section>
    @endif
@endsection
