@extends('layouts.app')

@section('title', 'Laporan Finansial | PanganKita')
@section('page-title', 'Laporan Finansial')
@section('page-subtitle', $merchant->store_name . ' · ' . $month->translatedFormat('F Y'))

@php
    $rupiah = fn ($value) => 'Rp' . number_format((float) $value, 0, ',', '.');
    $qty = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
    $hasSales = $summary['orders_count'] > 0;
@endphp

@push('header-actions')
    <form method="GET" action="{{ route('merchant.reports.index') }}" class="flex items-center gap-2">
        <label for="bulan" class="sr-only">Periode laporan</label>
        <select id="bulan" name="bulan" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm">
            @foreach ($monthOptions as $option)
                <option value="{{ $option->format('Y-m') }}" @selected($option->format('Y-m') === $month->format('Y-m'))>{{ $option->translatedFormat('F Y') }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Terapkan</button>
    </form>
@endpush

@section('content')
    @error('bulan')
        <div class="mb-4 border-l-4 border-rose-600 bg-white px-4 py-3 text-sm text-slate-800" role="alert">{{ $message }}</div>
    @enderror

    <h2 class="sr-only">Ringkasan periode</h2>
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <article class="rounded-xl border border-emerald-200 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-emerald-800">Recovered revenue</p>
            <p class="mt-2 text-2xl font-bold text-emerald-800" data-testid="recovered-revenue">{{ $rupiah($summary['recovered_revenue']) }}</p>
            <p class="mt-1 text-xs text-slate-600">Nilai harga pokok barang yang terjual sebelum kedaluwarsa</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-600">Total penjualan</p>
            <p class="mt-2 text-2xl font-bold text-slate-900" data-testid="sales-total">{{ $rupiah($summary['sales_total']) }}</p>
            <p class="mt-1 text-xs text-slate-600">Uang yang diterima dari pembeli</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-600">Unit terjual</p>
            <p class="mt-2 text-2xl font-bold text-slate-900" data-testid="units-sold">{{ $qty($summary['units_sold']) }}</p>
            <p class="mt-1 text-xs text-slate-600">Dari pesanan selesai</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-600">Pesanan selesai</p>
            <p class="mt-2 text-2xl font-bold text-slate-900" data-testid="orders-count">{{ $summary['orders_count'] }}</p>
            <p class="mt-1 text-xs text-slate-600">Sudah diambil pembeli</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-600">Perputaran stok</p>
            <p class="mt-2 text-2xl font-bold text-slate-900" data-testid="turnover-rate">
                {{ $turnover['rate'] === null ? '—' : number_format($turnover['rate'], 1, ',', '.') . '%' }}
            </p>
            <p class="mt-1 text-xs text-slate-600">{{ $qty($turnover['units_sold']) }} terjual, {{ $qty($turnover['stock_on_hand']) }} masih di stok</p>
        </article>
    </section>

    @unless ($hasSales)
        <div class="mt-6 border-l-4 border-amber-600 bg-white p-5 text-sm text-slate-800" role="status">
            <p class="font-semibold text-amber-900">Belum ada pesanan selesai pada {{ $month->translatedFormat('F Y') }}.</p>
            <p class="mt-1 text-slate-600">Angka laporan bertambah setelah pembeli mengambil pesanan dan penjual mengonfirmasi serah terima.</p>
        </div>
    @endunless

    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Tren recovered revenue harian</h2>
                <p class="text-xs text-slate-600">{{ $month->translatedFormat('F Y') }}, dalam rupiah</p>
            </div>
        </div>
        <div class="mt-6 flex h-48 items-end gap-1" role="img"
             aria-label="Grafik batang recovered revenue harian. Rincian angka ada di tabel riwayat harian di bawah.">
            @foreach ($daily as $row)
                @php $height = $dailyMax > 0 ? max(2, round($row['recovered_revenue'] / $dailyMax * 100)) : 2; @endphp
                <div class="flex h-full flex-1 flex-col justify-end" title="{{ $row['date']->translatedFormat('d F') }}: {{ $rupiah($row['recovered_revenue']) }}">
                    <div class="w-full rounded-t {{ $row['recovered_revenue'] > 0 ? 'bg-emerald-600' : 'bg-slate-200' }}" style="height: {{ $height }}%"></div>
                </div>
            @endforeach
        </div>
        @if ($daily->isNotEmpty())
            <div class="mt-2 flex justify-between text-xs text-slate-600">
                <span>{{ $daily->first()['date']->format('d') }}</span>
                <span>{{ $daily->last()['date']->format('d') }}</span>
            </div>
        @endif
    </section>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-100 px-5 py-3">
                <h2 class="text-sm font-semibold text-slate-900">Riwayat penjualan harian</h2>
                <p class="text-xs text-slate-600">Hanya hari yang ada pesanan selesai</p>
            </div>
            <div class="table-scroll">
                <table class="w-full min-w-mini text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-2 font-medium">Tanggal</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">Pesanan</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">Unit</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">Penjualan</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">Recovered</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" data-testid="daily-rows">
                        @forelse ($daily->where('orders_count', '>', 0)->sortByDesc('date') as $row)
                            <tr>
                                <td class="px-5 py-2 text-slate-800">{{ $row['date']->translatedFormat('d F Y') }}</td>
                                <td class="px-5 py-2 text-right">{{ $row['orders_count'] }}</td>
                                <td class="px-5 py-2 text-right">{{ $qty($row['units_sold']) }}</td>
                                <td class="px-5 py-2 text-right">{{ $rupiah($row['sales_total']) }}</td>
                                <td class="px-5 py-2 text-right font-semibold text-emerald-800">{{ $rupiah($row['recovered_revenue']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-6 text-center text-slate-600">Belum ada penjualan pada bulan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-100 px-5 py-3">
                <h2 class="text-sm font-semibold text-slate-900">Riwayat penjualan bulanan</h2>
                <p class="text-xs text-slate-600">6 bulan terakhir sampai {{ $month->translatedFormat('F Y') }}</p>
            </div>
            <div class="table-scroll">
                <table class="w-full min-w-mini text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-2 font-medium">Bulan</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">Pesanan</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">Unit</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">Penjualan</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">Recovered</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" data-testid="monthly-rows">
                        @foreach ($monthly as $row)
                            <tr>
                                <td class="px-5 py-2 text-slate-800">{{ $row['month']->translatedFormat('F Y') }}</td>
                                <td class="px-5 py-2 text-right">{{ $row['orders_count'] }}</td>
                                <td class="px-5 py-2 text-right">{{ $qty($row['units_sold']) }}</td>
                                <td class="px-5 py-2 text-right">{{ $rupiah($row['sales_total']) }}</td>
                                <td class="px-5 py-2 text-right font-semibold text-emerald-800">{{ $rupiah($row['recovered_revenue']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-700">
        <h2 class="text-sm font-semibold text-slate-900">Cara membaca angka</h2>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            <li><strong>Recovered revenue</strong> = jumlah (kuantitas × harga pokok saat pesanan dibuat) untuk pesanan yang sudah selesai. Ini nilai modal barang yang terselamatkan dari terbuang, bukan uang yang masuk. Harga pokok memakai catatan saat transaksi, jadi tidak ikut berubah bila harga batch berubah.</li>
            <li><strong>Total penjualan</strong> = jumlah (kuantitas × harga jual saat pesanan dibuat) untuk pesanan yang sudah selesai. Bila diskon sangat dalam, angka ini bisa lebih kecil dari recovered revenue karena barang dijual di bawah harga pokok.</li>
            <li><strong>Perputaran stok</strong> = unit terjual ÷ (unit terjual + stok aktif saat ini). Stok aktif tidak termasuk batch yang sudah kedaluwarsa, terjual habis, atau dicatat terbuang.</li>
            <li>Hanya pesanan berstatus <em>selesai</em> yang dihitung. Pesanan menunggu bayar, sudah dibayar tetapi belum diambil, dibatalkan, atau dalam sengketa tidak masuk.</li>
        </ul>
    </section>
@endsection
