@extends('layouts.app')

@section('title', 'Inventaris FEFO | PanganKita')
@section('page-title', 'Inventaris FEFO')
@section('page-subtitle', $batches->count() . ' batch tercatat · diurutkan dari kedaluwarsa terdekat')

@push('header-actions')
    <a href="{{ route('merchant.inventory.create') }}" class="rounded-md bg-emerald-700 px-3 py-1.5 text-sm font-semibold text-white hover:bg-emerald-800">Tambah batch</a>
@endpush

@section('content')
    @php
        $isClosed = fn ($b) => in_array($b->status, ['sold', 'wasted'], true);
        $activeBatches = $batches->reject($isClosed);
        $totalUnits = $activeBatches->sum('qty_available');
        $criticalCount = $batches->filter(fn ($b) => $b->shelfLifeLevel() === 'critical' && ! $isClosed($b))->count();
        $expiredCount = $batches->where('status', 'expired')->count();
        $capitalValue = $activeBatches->sum(fn ($b) => (float) $b->qty_available * (float) $b->cost_price);
        $categories = $batches->map(fn ($b) => $b->product->category?->name)->filter()->unique()->sort()->values();
        $levelLabel = ['normal' => 'Normal', 'warning' => 'Warning', 'critical' => 'Critical', 'expired' => 'Expired'];
        $levelChip = [
            'normal' => 'bg-slate-100 text-slate-700',
            'warning' => 'bg-amber-100 text-amber-800',
            'critical' => 'bg-rose-100 text-rose-700',
            'expired' => 'bg-slate-800 text-white',
        ];
    @endphp

    <h2 class="sr-only">Ringkasan inventaris</h2>
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-slate-600">Batch aktif</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-slate-900">{{ $activeBatches->count() }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-slate-600">Total unit</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-slate-900">{{ number_format($totalUnits, 0, ',', '.') }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-emerald-800">Nilai modal (harga pokok)</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-emerald-800">Rp{{ number_format($capitalValue, 0, ',', '.') }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-rose-700">Kritis / kedaluwarsa</p>
            <p class="mt-1 text-xl font-bold tabular-nums text-rose-700">{{ $criticalCount }} / {{ $expiredCount }}</p>
        </article>
    </section>

    <section class="mt-6 rounded-xl border border-slate-200 bg-white" data-filter-scope="#batch-table" aria-labelledby="judul-daftar-batch">
        <h2 id="judul-daftar-batch" class="sr-only">Daftar batch</h2>
        <div class="flex flex-wrap items-end gap-3 border-b border-slate-200 p-4">
            <div class="min-w-56 flex-1">
                <label class="text-xs font-medium text-slate-600" for="cari-batch">Cari produk atau nomor batch</label>
                <input id="cari-batch" type="search" data-filter-key="text" placeholder="mis. roti, BKY-20261119"
                       class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-700">
            </div>
            @if ($categories->isNotEmpty())
                <div>
                    <label class="text-xs font-medium text-slate-600" for="filter-kategori">Kategori</label>
                    <select id="filter-kategori" data-filter-key="category" class="mt-1 block rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ mb_strtolower($category) }}">{{ $category }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label class="text-xs font-medium text-slate-600" for="filter-status">Status</label>
                <select id="filter-status" data-filter-key="level" class="mt-1 block rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua status</option>
                    @foreach ($levelLabel as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" data-filter-reset class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset filter</button>
        </div>

        <div class="table-scroll">
            <table id="batch-table" class="w-full min-w-batch text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Produk</th>
                        <th scope="col" class="px-4 py-3 font-medium">No. batch</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Qty</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Harga pokok</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Harga normal</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Clearance</th>
                        <th scope="col" class="px-4 py-3 font-medium">Expired</th>
                        <th scope="col" class="px-4 py-3 font-medium">Sisa</th>
                        <th scope="col" class="px-4 py-3 font-medium">Status</th>
                        <th scope="col" class="px-4 py-3 font-medium"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($batches as $batch)
                        @php
                            $level = $batch->shelfLifeLevel();
                            $days = $batch->daysLeft();
                            $closed = $isClosed($batch);
                            $rowClass = $closed ? 'text-slate-500' : match ($level) {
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
                            $categoryName = $batch->product->category?->name;
                        @endphp
                        <tr class="{{ $rowClass }}"
                            data-filter-text="{{ mb_strtolower($batch->product->name . ' ' . $batch->lot_number . ' ' . $batch->manufacturer_lot . ' ' . ($categoryName ?? '')) }}"
                            data-category="{{ mb_strtolower($categoryName ?? '') }}"
                            data-level="{{ $level }}">
                            <td class="px-4 py-3">
                                <p class="whitespace-nowrap font-medium text-slate-900">{{ $batch->product->name }}</p>
                                <p class="text-xs text-slate-600">{{ $categoryName ?? 'Tanpa kategori' }} · {{ $batch->product->unit }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-slate-600">
                                {{ $batch->lot_number }}
                                @if ($batch->manufacturer_lot)
                                    <span class="block font-sans text-slate-600">LOT produsen {{ $batch->manufacturer_lot }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ rtrim(rtrim($batch->qty_available, '0'), '.') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-700">Rp{{ number_format((float) $batch->cost_price, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-700">Rp{{ number_format((float) $batch->normal_price, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">
                                @if ($batch->clearance_price)
                                    <span class="font-semibold text-emerald-800">Rp{{ number_format((float) $batch->clearance_price, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-slate-600">Belum didiskon</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $batch->expiry_date->translatedFormat('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="status-chip {{ $chipClass }}">{{ $days < 0 ? 'Lewat ' . abs($days) . ' hari' : 'H-' . $days }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <span class="status-chip {{ $levelChip[$level] }}">{{ $levelLabel[$level] }}</span>
                                    @if ($batch->status === 'clearance')
                                        <span class="status-chip bg-emerald-100 text-emerald-800">Clearance</span>
                                    @elseif ($closed)
                                        <span class="status-chip bg-slate-100 text-slate-700">{{ $batch->status === 'sold' ? 'Sold' : 'Wasted' }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('merchant.inventory.edit', $batch) }}" class="tap-target text-sm font-medium text-emerald-700 hover:underline" aria-label="Ubah batch {{ $batch->lot_number }}">Ubah</a>
                                    <form method="POST" action="{{ route('merchant.inventory.destroy', $batch) }}"
                                          data-confirm="Hapus batch {{ $batch->lot_number }}?"
                                          data-confirm-body="Penghapusan permanen. Batch yang sudah punya riwayat pesanan akan ditolak sistem."
                                          data-confirm-label="Hapus batch" data-confirm-tone="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-sm font-medium text-rose-700 hover:underline" aria-label="Hapus batch {{ $batch->lot_number }}">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-12 text-center text-sm text-slate-600">
                                <p class="font-medium text-slate-800">Belum ada batch tercatat.</p>
                                <p class="mt-1">Catat stok masuk beserta tanggal kedaluwarsa; nomor batch dibuat sistem.</p>
                                <a href="{{ route('merchant.inventory.create') }}" class="mt-3 inline-flex rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Tambah batch</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div data-filter-empty hidden class="px-4 py-10 text-center text-sm text-slate-600">
            <p class="font-medium text-slate-800">Tidak ada batch yang cocok dengan filter.</p>
            <p class="mt-1">Ubah kata kunci atau tekan Reset filter.</p>
        </div>

        @if ($batches->isNotEmpty())
            <footer class="border-t border-slate-200 px-4 py-3 text-sm text-slate-600">
                Menampilkan <span data-filter-count>{{ $batches->count() }}</span> dari {{ $batches->count() }} batch
            </footer>
        @endif
    </section>
@endsection
