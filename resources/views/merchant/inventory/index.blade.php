@extends('layouts.app')

@section('title', 'Inventaris FEFO | PanganKita')
@section('page-title', 'Inventaris FEFO')
@section('page-subtitle', $batches->count() . ' batch tercatat · diurutkan dari kedaluwarsa terdekat')

@push('header-actions')
    <a href="{{ route('merchant.inventory.create') }}" class="tombol-utama px-5 text-sm">+ Tambah batch</a>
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
        $levelFilter = [
            'normal' => 'Normal (lebih dari H-7)',
            'warning' => 'Warning (H-4 sampai H-7)',
            'critical' => 'Critical (H-3 atau kurang)',
            'expired' => 'Expired',
        ];
        $levelChip = [
            'normal' => 'chip-netral',
            'warning' => 'chip-peringatan',
            'critical' => 'chip-kritis',
            'expired' => 'chip-gelap',
        ];
    @endphp

    <section aria-labelledby="judul-ringkasan-inv" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <h2 id="judul-ringkasan-inv" class="sr-only">Ringkasan inventaris</h2>
        <article class="rounded-xl border border-[#D5DFDF] bg-white p-4">
            <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Batch aktif</p>
            <p class="angka mt-1 text-2xl font-black text-tinta">{{ $activeBatches->count() }}</p>
        </article>
        <article class="rounded-xl border border-[#D5DFDF] bg-white p-4">
            <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Total unit tersedia</p>
            <p class="angka mt-1 text-2xl font-black text-tinta">{{ number_format($totalUnits, 0, ',', '.') }}</p>
        </article>
        <article class="rounded-xl border border-[#D5DFDF] bg-white p-4">
            <p class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Nilai modal (harga pokok)</p>
            <p class="angka mt-1 text-2xl font-black text-brand-800">Rp{{ number_format($capitalValue, 0, ',', '.') }}</p>
        </article>
        <article class="rounded-xl border border-[#D5DFDF] bg-white p-4">
            <p class="text-xs font-extrabold uppercase tracking-wider text-[#9F1239]">Kritis / kedaluwarsa</p>
            <p class="angka mt-1 text-2xl font-black text-[#BE123C]">{{ $criticalCount }} / {{ $expiredCount }}</p>
        </article>
    </section>

    <section aria-labelledby="judul-tabel-batch" data-filter-scope="#batch-table" class="mt-6 rounded-xl border border-[#D5DFDF] bg-white">
        <h2 id="judul-tabel-batch" class="sr-only">Daftar seluruh batch</h2>
        <div class="flex flex-wrap items-end gap-3 border-b border-[#D5DFDF] p-4">
            <div class="min-w-[220px] flex-1">
                <label for="cari-batch" class="block text-xs font-bold text-redup">Cari produk atau nomor batch</label>
                <input id="cari-batch" type="search" data-filter-key="text" placeholder="Contoh: roti, BKY-20261119" class="kolom mt-1 h-11 w-full px-3.5 text-sm">
            </div>
            @if ($categories->isNotEmpty())
                <div>
                    <label for="filter-kategori" class="block text-xs font-bold text-redup">Kategori</label>
                    <select id="filter-kategori" data-filter-key="category" class="kolom mt-1 h-11 px-3 text-sm font-bold">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ mb_strtolower($category) }}">{{ $category }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="filter-status" class="block text-xs font-bold text-redup">Tingkat masa simpan</label>
                <select id="filter-status" data-filter-key="level" class="kolom mt-1 h-11 px-3 text-sm font-bold">
                    <option value="">Semua tingkat</option>
                    @foreach ($levelFilter as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="button" data-filter-reset class="tombol-netral px-5 text-sm">Atur ulang</button>
        </div>

        <div class="table-scroll">
            <table id="batch-table" class="w-full min-w-[960px] text-left text-sm">
                <thead class="border-b border-[#D5DFDF] bg-[#F7FAFA] text-xs uppercase tracking-wider text-redup">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-extrabold">Produk</th>
                        <th scope="col" class="px-4 py-3 font-extrabold">No. batch</th>
                        <th scope="col" class="px-4 py-3 text-right font-extrabold">Jumlah</th>
                        <th scope="col" class="px-4 py-3 text-right font-extrabold">Harga pokok</th>
                        <th scope="col" class="px-4 py-3 text-right font-extrabold">Harga normal</th>
                        <th scope="col" class="px-4 py-3 text-right font-extrabold">Harga clearance</th>
                        <th scope="col" class="px-4 py-3 font-extrabold">Kedaluwarsa</th>
                        <th scope="col" class="px-4 py-3 font-extrabold">Sisa</th>
                        <th scope="col" class="px-4 py-3 font-extrabold">Status</th>
                        <th scope="col" class="px-4 py-3 text-right font-extrabold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#D5DFDF]">
                    @forelse ($batches as $batch)
                        @php
                            $level = $batch->shelfLifeLevel();
                            $days = $batch->daysLeft();
                            $closed = $isClosed($batch);
                            $rowClass = $closed ? 'text-redup' : match ($level) {
                                'critical' => 'baris-kritis',
                                'warning' => 'baris-peringatan',
                                'expired' => 'baris-kritis bg-[#F7FAFA]',
                                default => '',
                            };
                            $daysChip = match (true) {
                                $days < 0 => 'chip-gelap',
                                $days <= 1 => 'chip-kritis-padat',
                                $days <= 3 => 'chip-peringatan-padat',
                                $days <= 7 => 'chip-peringatan',
                                default => 'chip-netral',
                            };
                            $categoryName = $batch->product->category?->name;
                        @endphp
                        <tr class="{{ $rowClass }}"
                            data-filter-text="{{ mb_strtolower($batch->product->name . ' ' . $batch->lot_number . ' ' . $batch->manufacturer_lot . ' ' . ($categoryName ?? '')) }}"
                            data-category="{{ mb_strtolower($categoryName ?? '') }}"
                            data-level="{{ $level }}">
                            <td class="px-4 py-3.5">
                                <p class="whitespace-nowrap font-extrabold text-tinta">{{ $batch->product->name }}</p>
                                <p class="text-xs text-redup">{{ $categoryName ?? 'Tanpa kategori' }} · {{ $batch->product->unit }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs text-tinta">
                                {{ $batch->lot_number }}
                                @if ($batch->manufacturer_lot)
                                    <span class="block font-sans text-redup">LOT produsen {{ $batch->manufacturer_lot }}</span>
                                @endif
                            </td>
                            <td class="angka px-4 py-3.5 text-right font-bold text-tinta">{{ rtrim(rtrim($batch->qty_available, '0'), '.') }}</td>
                            <td class="angka whitespace-nowrap px-4 py-3.5 text-right text-redup">Rp{{ number_format((float) $batch->cost_price, 0, ',', '.') }}</td>
                            <td class="angka whitespace-nowrap px-4 py-3.5 text-right text-redup">Rp{{ number_format((float) $batch->normal_price, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                @if ($batch->clearance_price)
                                    <span class="angka font-extrabold text-brand-800">Rp{{ number_format((float) $batch->clearance_price, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-xs text-redup">Belum diskon</span>
                                @endif
                            </td>
                            <td class="angka whitespace-nowrap px-4 py-3.5 text-tinta">{{ $batch->expiry_date->translatedFormat('d M Y') }}</td>
                            <td class="px-4 py-3.5">
                                <span class="chip {{ $daysChip }} angka">{{ $days < 0 ? 'Lewat ' . abs($days) . ' hari' : 'H-' . $days }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap gap-1">
                                    <span class="chip {{ $levelChip[$level] }}">{{ $levelLabel[$level] }}</span>
                                    @if ($batch->status === 'clearance')
                                        <span class="chip chip-brand">Clearance</span>
                                    @elseif ($closed)
                                        <span class="chip chip-netral">{{ $batch->status === 'sold' ? 'Terjual' : 'Dibuang' }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="{{ route('merchant.inventory.edit', $batch) }}" class="tautan inline-flex min-h-11 items-center font-bold" aria-label="Ubah batch {{ $batch->lot_number }}">Ubah</a>
                                    <form method="POST" action="{{ route('merchant.inventory.destroy', $batch) }}"
                                          data-confirm="Hapus batch {{ $batch->lot_number }}?"
                                          data-confirm-body="Penghapusan bersifat permanen. Batch yang sudah memiliki riwayat pesanan tidak dapat dihapus."
                                          data-confirm-label="Hapus batch" data-confirm-tone="danger">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="min-h-11 font-bold text-[#BE123C] underline hover:text-[#9F1239]" aria-label="Hapus batch {{ $batch->lot_number }}">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-12 text-center">
                                <p class="text-lg font-extrabold text-tinta">Belum ada batch tercatat</p>
                                <p class="mx-auto mt-1 max-w-md text-sm text-redup">Catat stok masuk beserta tanggal kedaluwarsanya agar nomor batch dibuat otomatis oleh sistem.</p>
                                <a href="{{ route('merchant.inventory.create') }}" class="tombol-utama mt-5 px-6 text-sm">+ Tambah batch pertama</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div data-filter-empty hidden class="px-4 py-10 text-center text-sm text-redup">
            <p class="text-base font-extrabold text-tinta">Tidak ada batch yang cocok dengan filter</p>
            <p class="mt-1">Ubah kata kunci pencarian atau tekan tombol Atur ulang.</p>
        </div>

        @if ($batches->isNotEmpty())
            <footer class="border-t border-[#D5DFDF] px-4 py-3 text-sm text-redup">
                Menampilkan <strong data-filter-count class="angka text-tinta">{{ $batches->count() }}</strong> dari <strong class="angka text-tinta">{{ $batches->count() }}</strong> batch tercatat
            </footer>
        @endif
    </section>
@endsection
