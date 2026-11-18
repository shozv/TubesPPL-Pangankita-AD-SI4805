@extends('layouts.app')

@section('title', 'Inventaris FEFO — PanganKita')
@section('page-title', 'Inventaris FEFO')
@section('page-subtitle', $batches->count() . ' batch aktif · diurutkan dari kedaluwarsa terdekat')

@push('header-actions')
    <a href="{{ route('merchant.inventory.create') }}" class="rounded-md bg-emerald-700 px-3 py-1.5 text-sm font-semibold text-white hover:bg-emerald-800 transition-colors">Tambah batch</a>
@endpush

@section('content')
    {{-- Summary cards --}}
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @php
            $totalUnits = $batches->sum('qty_available');
            $criticalCount = $batches->filter(fn ($b) => $b->shelfLifeLevel() === 'critical' && ! in_array($b->status, ['sold', 'wasted'], true))->count();
            $expiredCount = $batches->where('status', 'expired')->count();
            $totalValue = $batches->sum(fn($b) => $b->qty_available * $b->normal_price);
        @endphp
        <article class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-slate-500">Total batch</p>
            <p class="mt-1 text-xl font-bold text-slate-900">{{ $batches->count() }}</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-slate-500">Total unit</p>
            <p class="mt-1 text-xl font-bold text-slate-900">{{ number_format($totalUnits, 0, ',', '.') }}</p>
        </article>
        <article class="rounded-xl border border-emerald-200 bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-emerald-700">Nilai modal</p>
            <p class="mt-1 text-xl font-bold text-emerald-700">Rp{{ number_format($totalValue, 0, ',', '.') }}</p>
        </article>
        <article class="rounded-xl border border-rose-200 bg-white p-4">
            <p class="text-xs uppercase tracking-wide text-rose-600">Kritis / kedaluwarsa</p>
            <p class="mt-1 text-xl font-bold text-rose-700">{{ $criticalCount }} / {{ $expiredCount }}</p>
        </article>
    </section>

    {{-- Filter & table --}}
    <section class="mt-6 rounded-xl border border-slate-200 bg-white">
        <div class="flex flex-wrap items-end gap-3 border-b border-slate-100 p-4">
            <div class="min-w-56 flex-1">
                <label class="text-xs font-medium text-slate-500" for="cari-batch">Cari produk atau lot</label>
                <input id="cari-batch"
                    type="search"
                    placeholder="mis. roti, LOT-SUS-1102"
                    class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500"
                    oninput="filterBatch(this.value)"
                >
            </div>
            <a href="{{ route('merchant.inventory.index') }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors">Reset filter</a>
        </div>

        <div class="table-scroll">
            <table id="batch-table" class="w-full min-w-batch text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Produk</th>
                        <th class="px-4 py-3 font-medium">Lot</th>
                        <th class="px-4 py-3 font-medium">Qty</th>
                        <th class="px-4 py-3 font-medium">Harga pokok</th>
                        <th class="px-4 py-3 font-medium">Harga normal</th>
                        <th class="px-4 py-3 font-medium">Expired</th>
                        <th class="px-4 py-3 font-medium">Sisa</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($batches as $batch)
                        @php
                            $level = $batch->shelfLifeLevel();
                            $rowClass = match($level) {
                                'critical' => 'bg-rose-50/60',
                                'warning' => 'bg-amber-50/60',
                                'expired' => 'bg-slate-50',
                                default => '',
                            };
                            $chipClass = match(true) {
                                $batch->daysLeft() < 0 => 'bg-rose-100 text-rose-700',
                                $batch->daysLeft() <= 1 => 'bg-rose-600 text-white',
                                $batch->daysLeft() <= 3 => 'bg-amber-700 text-white',
                                default => 'bg-slate-100 text-slate-600',
                            };
                            $statusChipClass = match($level) {
                                'critical' => 'bg-rose-100 text-rose-700',
                                'warning' => 'bg-amber-100 text-amber-800',
                                'expired' => 'bg-slate-800 text-white',
                                default => 'bg-slate-100 text-slate-600',
                            };
                        @endphp
                        <tr class="{{ $rowClass }}" data-filter-text="{{ strtolower($batch->product->name . ' ' . $batch->lot_number . ' ' . ($batch->product->category?->name ?? '')) }}">
                            <td class="px-4 py-3">
                                <p class="font-medium text-slate-900">{{ $batch->product->name }}</p>
                                <p class="text-xs text-slate-600">{{ $batch->product->category?->name ?? '' }} · {{ $batch->product->unit }}</p>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $batch->lot_number }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ rtrim(rtrim($batch->qty_available, '0'), '.') }}</td>
                            <td class="px-4 py-3 text-slate-700">Rp{{ number_format((float) $batch->cost_price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-slate-700">Rp{{ number_format((float) $batch->normal_price, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $batch->expiry_date->format('d M Y') }}</td>
                            <td class="px-4 py-3">
                                <span class="status-chip {{ $chipClass }}">
                                    @if($batch->daysLeft() < 0)
                                        Lewat {{ abs($batch->daysLeft()) }} hari
                                    @else
                                        H-{{ $batch->daysLeft() }}
                                    @endif
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="status-chip {{ $statusChipClass }}">{{ ucfirst($level) }}</span>
                                @if($batch->status === 'clearance')
                                    <span class="status-chip bg-emerald-100 text-emerald-800">Clearance</span>
                                @elseif(in_array($batch->status, ['sold', 'wasted'], true))
                                    <span class="status-chip bg-slate-100 text-slate-600">{{ ucfirst($batch->status) }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center gap-2 justify-end">
                                    <a href="{{ route('merchant.inventory.edit', $batch) }}" class="text-xs font-medium text-emerald-700 hover:underline">Ubah</a>
                                    <form method="POST" action="{{ route('merchant.inventory.destroy', $batch) }}"
                                          onsubmit="return confirm('Hapus batch {{ $batch->lot_number }}?');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-10 text-center text-sm text-slate-500">Belum ada batch tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p id="filter-empty" class="hidden px-4 py-10 text-center text-sm text-slate-500">Tidak ada batch yang cocok dengan pencarian.</p>
    </section>

    <script>
        function filterBatch(query) {
            const q = query.trim().toLowerCase();
            const rows = document.querySelectorAll('#batch-table tbody tr[data-filter-text]');
            let visible = 0;
            rows.forEach(row => {
                const match = row.dataset.filterText.includes(q);
                row.classList.toggle('hidden', !match);
                if (match) visible++;
            });
            const empty = document.getElementById('filter-empty');
            if (empty) {
                empty.classList.toggle('hidden', visible > 0 || !q);
            }
        }
    </script>
@endsection
