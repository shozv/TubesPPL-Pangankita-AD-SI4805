@extends('layouts.app')

@section('title', 'Laporan Finansial | PanganKita')
@section('page-title', 'Laporan finansial')
@section('page-subtitle', $merchant->store_name . ' · ' . $month->translatedFormat('F Y'))

@php
    $rupiah = fn ($value) => 'Rp' . number_format((float) $value, 0, ',', '.');
    $qty = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
    $hasSales = $summary['orders_count'] > 0;
    $th = 'px-5 py-3 font-extrabold';
@endphp

@push('header-actions')
    <form method="GET" action="{{ route('merchant.reports.index') }}" class="flex items-center gap-2">
        <label for="bulan" class="sr-only">Pilih bulan laporan</label>
        <select id="bulan" name="bulan" class="kolom h-11 px-3.5 text-sm font-bold">
            @foreach ($monthOptions as $option)
                <option value="{{ $option->format('Y-m') }}" @selected($option->format('Y-m') === $month->format('Y-m'))>{{ $option->translatedFormat('F Y') }}</option>
            @endforeach
        </select>
        <button type="submit" class="tombol-netral px-4 text-sm">Terapkan</button>
    </form>
@endpush

@section('content')
    @error('bulan')
        <div class="mb-4 rounded-lg border border-rose-500 bg-rose-100 px-4 py-3 text-sm font-bold text-rose-800" role="alert">{{ $message }}</div>
    @enderror

    <div class="space-y-6">
        <section aria-labelledby="judul-ringkasan-lap" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
            <h2 id="judul-ringkasan-lap" class="sr-only">Ringkasan periode {{ $month->translatedFormat('F Y') }}</h2>
            <article class="rounded-xl border border-brand-200 bg-white p-5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Modal terselamatkan</p>
                <p class="angka mt-2 text-2xl font-black text-brand-800" data-testid="recovered-revenue">{{ $rupiah($summary['recovered_revenue']) }}</p>
                <p class="mt-1 text-xs text-redup">Nilai harga pokok stok terjual</p>
            </article>
            <article class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Total penjualan</p>
                <p class="angka mt-2 text-2xl font-black text-tinta" data-testid="sales-total">{{ $rupiah($summary['sales_total']) }}</p>
                <p class="mt-1 text-xs text-redup">Dana diterima dari pembeli</p>
            </article>
            <article class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Unit terjual</p>
                <p class="angka mt-2 text-2xl font-black text-tinta" data-testid="units-sold">{{ $qty($summary['units_sold']) }}</p>
                <p class="mt-1 text-xs text-redup">Dari pesanan selesai</p>
            </article>
            <article class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Pesanan selesai</p>
                <p class="angka mt-2 text-2xl font-black text-tinta" data-testid="orders-count">{{ $summary['orders_count'] }}</p>
                <p class="mt-1 text-xs text-redup">Sudah diserahkan di toko</p>
            </article>
            <article class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Perputaran stok</p>
                <p class="angka mt-2 text-2xl font-black text-tinta" data-testid="turnover-rate">
                    {{ $turnover['rate'] === null ? 'Belum ada' : number_format($turnover['rate'], 1, ',', '.') . '%' }}
                </p>
                <p class="angka mt-1 text-xs text-redup">{{ $qty($turnover['units_sold']) }} terjual, {{ $qty($turnover['stock_on_hand']) }} masih di stok</p>
            </article>
        </section>

        @unless ($hasSales)
            <section class="rounded-xl border border-[#D5DFDF] bg-white p-8 text-center" role="status">
                <h2 class="text-lg font-extrabold text-tinta">Belum ada pesanan selesai pada {{ $month->translatedFormat('F Y') }}</h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-redup">Angka laporan bertambah setelah pembeli mengambil pesanan di toko dan serah terima divalidasi.</p>
                <a href="{{ route('merchant.handover.index') }}" class="tombol-utama mt-5 px-6 text-sm">Buka serah terima</a>
            </section>
        @endunless

        <section aria-labelledby="judul-grafik-harian" class="rounded-xl border border-[#D5DFDF] bg-white p-5">
            <h2 id="judul-grafik-harian" class="text-base font-extrabold text-tinta">Berapa modal harga pokok yang terselamatkan tiap hari?</h2>
            <p class="text-xs text-redup">{{ $month->translatedFormat('F Y') }}, dalam rupiah. Rincian per tanggal ada di tabel riwayat harian.</p>
            <div class="mt-5 grid grid-cols-[72px_minmax(0,1fr)] gap-3">
                <div class="angka flex h-44 flex-col justify-between text-right text-xs font-bold text-redup" aria-hidden="true">
                    <span>{{ $rupiah($dailyMax) }}</span>
                    <span>{{ $rupiah($dailyMax / 2) }}</span>
                    <span>Rp0</span>
                </div>
                <div class="flex h-44 items-end gap-1 border-b border-l border-garis px-2 pt-2" role="img"
                     aria-label="Grafik batang modal terselamatkan harian. Rincian angka ada di tabel riwayat penjualan harian.">
                    @foreach ($daily as $row)
                        @php $height = $dailyMax > 0 ? max(2, round($row['recovered_revenue'] / $dailyMax * 100)) : 2; @endphp
                        <div class="flex h-full flex-1 flex-col justify-end" title="{{ $row['date']->translatedFormat('d F') }}: {{ $rupiah($row['recovered_revenue']) }}">
                            <span class="w-full rounded-t {{ $row['recovered_revenue'] > 0 ? 'bg-brand-800' : 'border border-garis bg-[#EBF0F0]' }}" style="height: {{ $height }}%"></span>
                        </div>
                    @endforeach
                </div>
            </div>
            @if ($daily->isNotEmpty())
                <div class="angka mt-2 grid grid-cols-[72px_minmax(0,1fr)] gap-3 text-xs text-redup" aria-hidden="true">
                    <span></span>
                    <div class="flex justify-between px-2">
                        <span>{{ $daily->first()['date']->translatedFormat('d M') }}</span>
                        <span>{{ $daily->last()['date']->translatedFormat('d M') }}</span>
                    </div>
                </div>
            @endif
        </section>

        <div class="grid gap-6 2xl:grid-cols-2">
            <section aria-labelledby="judul-harian" class="min-w-0 rounded-xl border border-[#D5DFDF] bg-white">
                <div class="border-b border-[#D5DFDF] px-5 py-4">
                    <h2 id="judul-harian" class="text-base font-extrabold text-tinta">Riwayat penjualan harian</h2>
                    <p class="text-xs text-redup">Hanya menampilkan tanggal dengan pesanan selesai</p>
                </div>
                <div class="table-scroll">
                    <table class="w-full min-w-[520px] text-left text-sm">
                        <thead class="border-b border-[#D5DFDF] bg-[#F7FAFA] text-xs uppercase tracking-wider text-redup">
                            <tr>
                                <th scope="col" class="{{ $th }}">Tanggal</th>
                                <th scope="col" class="{{ $th }} text-right">Pesanan</th>
                                <th scope="col" class="{{ $th }} text-right">Unit</th>
                                <th scope="col" class="{{ $th }} text-right">Penjualan</th>
                                <th scope="col" class="{{ $th }} text-right">Modal pulih</th>
                            </tr>
                        </thead>
                        <tbody class="angka divide-y divide-[#D5DFDF]" data-testid="daily-rows">
                            @forelse ($daily->where('orders_count', '>', 0)->sortByDesc('date') as $row)
                                <tr>
                                    <td class="px-5 py-3 font-bold text-tinta">{{ $row['date']->translatedFormat('d F Y') }}</td>
                                    <td class="px-5 py-3 text-right">{{ $row['orders_count'] }}</td>
                                    <td class="px-5 py-3 text-right">{{ $qty($row['units_sold']) }}</td>
                                    <td class="px-5 py-3 text-right">{{ $rupiah($row['sales_total']) }}</td>
                                    <td class="px-5 py-3 text-right font-extrabold text-brand-800">{{ $rupiah($row['recovered_revenue']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-5 py-6 text-center font-sans text-redup">Belum ada penjualan pada bulan ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section aria-labelledby="judul-bulanan" class="min-w-0 rounded-xl border border-[#D5DFDF] bg-white">
                <div class="border-b border-[#D5DFDF] px-5 py-4">
                    <h2 id="judul-bulanan" class="text-base font-extrabold text-tinta">Riwayat 6 bulan terakhir</h2>
                    <p class="text-xs text-redup">Sampai {{ $month->translatedFormat('F Y') }}</p>
                </div>
                <div class="table-scroll">
                    <table class="w-full min-w-[520px] text-left text-sm">
                        <thead class="border-b border-[#D5DFDF] bg-[#F7FAFA] text-xs uppercase tracking-wider text-redup">
                            <tr>
                                <th scope="col" class="{{ $th }}">Bulan</th>
                                <th scope="col" class="{{ $th }} text-right">Pesanan</th>
                                <th scope="col" class="{{ $th }} text-right">Unit</th>
                                <th scope="col" class="{{ $th }} text-right">Penjualan</th>
                                <th scope="col" class="{{ $th }} text-right">Modal pulih</th>
                            </tr>
                        </thead>
                        <tbody class="angka divide-y divide-[#D5DFDF]" data-testid="monthly-rows">
                            @foreach ($monthly as $row)
                                <tr>
                                    <td class="px-5 py-3 font-bold text-tinta">{{ $row['month']->translatedFormat('F Y') }}</td>
                                    <td class="px-5 py-3 text-right">{{ $row['orders_count'] }}</td>
                                    <td class="px-5 py-3 text-right">{{ $qty($row['units_sold']) }}</td>
                                    <td class="px-5 py-3 text-right">{{ $rupiah($row['sales_total']) }}</td>
                                    <td class="px-5 py-3 text-right font-extrabold text-brand-800">{{ $rupiah($row['recovered_revenue']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <details class="rounded-xl border border-[#D5DFDF] bg-white p-4 text-sm">
            <summary class="flex min-h-11 cursor-pointer items-center font-extrabold text-tinta">Lihat cara perhitungan angka laporan</summary>
            <ul class="mt-2 list-disc space-y-1.5 pl-5 text-xs leading-relaxed text-redup">
                <li><strong class="text-tinta">Modal terselamatkan:</strong> jumlah (kuantitas × harga pokok saat pesanan dibuat) untuk pesanan yang sudah selesai. Ini nilai modal barang yang terselamatkan dari terbuang, bukan uang yang masuk. Harga pokok memakai catatan saat transaksi, jadi tidak ikut berubah bila harga batch berubah.</li>
                <li><strong class="text-tinta">Total penjualan:</strong> jumlah (kuantitas × harga jual saat pesanan dibuat) untuk pesanan yang sudah selesai. Bila diskon sangat dalam, angka ini bisa lebih kecil dari modal terselamatkan karena barang dijual di bawah harga pokok.</li>
                <li><strong class="text-tinta">Perputaran stok:</strong> unit terjual ÷ (unit terjual + stok aktif saat ini). Stok aktif tidak termasuk batch yang sudah kedaluwarsa, terjual habis, atau dicatat terbuang.</li>
                <li>Hanya pesanan berstatus selesai yang dihitung. Pesanan menunggu pembayaran, sudah dibayar tetapi belum diambil, dibatalkan, atau dalam sengketa tidak masuk.</li>
            </ul>
        </details>
    </div>
@endsection
