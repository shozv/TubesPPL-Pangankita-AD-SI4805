@extends('layouts.app')

@section('title', 'Dampak Penyelamatan Pangan | PanganKita')
@section('page-title', 'Dampak Penyelamatan Pangan')
@section('page-subtitle', $merchant->store_name . ' · akumulatif sejak awal')

@php
    $kgFormat = fn ($value) => number_format((float) $value, 1, ',', '.');
    $qty = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
@endphp

@section('content')
    <h2 class="sr-only">Ringkasan dampak</h2>
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-xl border border-emerald-200 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-emerald-800">Pangan terselamatkan</p>
            <p class="mt-2 text-2xl font-bold text-emerald-800" data-testid="food-kg">{{ $kgFormat($total['kg']) }} kg</p>
            <p class="mt-1 text-xs text-slate-600">Total dari pesanan selesai</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-600">Estimasi emisi dihindari</p>
            <p class="mt-2 text-2xl font-bold text-slate-900" data-testid="food-co2e">{{ $kgFormat($total['co2e_kg']) }} kg CO₂e</p>
            <p class="mt-1 text-xs text-slate-600">Perkiraan kasar, bukan hasil audit karbon</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-600">Bulan ini</p>
            <p class="mt-2 text-2xl font-bold text-slate-900" data-testid="food-kg-month">{{ $kgFormat($thisMonth['kg']) }} kg</p>
            <p class="mt-1 text-xs text-slate-600">{{ $thisMonth['orders_count'] }} pesanan selesai</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-600">Pesanan selesai</p>
            <p class="mt-2 text-2xl font-bold text-slate-900" data-testid="food-orders">{{ $total['orders_count'] }}</p>
            <p class="mt-1 text-xs text-slate-600">{{ $qty($total['units']) }} unit terjual</p>
        </article>
    </section>

    @if ($total['items_without_weight'] > 0)
        <div class="mt-6 border-l-4 border-amber-600 bg-white p-5 text-sm text-slate-800" role="status" data-testid="weight-warning">
            <p class="font-semibold text-amber-900">{{ $total['items_without_weight'] }} item pesanan belum dihitung beratnya.</p>
            <p class="mt-1 text-slate-600">Produk-produk itu belum punya berat per unit, jadi dianggap 0 kg. Angka di atas bisa lebih rendah dari kenyataan.</p>
        </div>
    @endif

    @if ($total['orders_count'] === 0)
        <div class="mt-6 border-l-4 border-amber-600 bg-white p-5 text-sm text-slate-800" role="status">
            <p class="font-semibold text-amber-900">Belum ada pesanan selesai.</p>
            <p class="mt-1 text-slate-600">Angka bertambah setelah pembeli mengambil pesanan dan penjual mengonfirmasi serah terima.</p>
        </div>
    @endif

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-100 px-5 py-3">
                <h2 class="text-sm font-semibold text-slate-900">Tren bulanan</h2>
                <p class="text-xs text-slate-600">6 bulan terakhir</p>
            </div>
            <div class="table-scroll">
                <table class="w-full min-w-mini text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-2 font-medium">Bulan</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">Pesanan</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">Pangan (kg)</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">CO₂e (kg)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" data-testid="impact-monthly-rows">
                        @foreach ($monthly as $row)
                            <tr>
                                <td class="px-5 py-2 text-slate-800">{{ $row['month']->translatedFormat('F Y') }}</td>
                                <td class="px-5 py-2 text-right">{{ $row['orders_count'] }}</td>
                                <td class="px-5 py-2 text-right font-semibold text-emerald-800">{{ $kgFormat($row['kg']) }}</td>
                                <td class="px-5 py-2 text-right">{{ $kgFormat($row['co2e_kg']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white">
            <div class="border-b border-slate-100 px-5 py-3">
                <h2 class="text-sm font-semibold text-slate-900">Produk paling banyak terselamatkan</h2>
                <p class="text-xs text-slate-600">5 teratas, akumulatif</p>
            </div>
            <div class="table-scroll">
                <table class="w-full min-w-mini text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-2 font-medium">Produk</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">Terjual</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">Pangan (kg)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" data-testid="impact-product-rows">
                        @forelse ($products as $row)
                            <tr>
                                <td class="px-5 py-2 text-slate-800">{{ $row['name'] }}</td>
                                <td class="px-5 py-2 text-right">{{ $qty($row['units']) }} {{ $row['unit'] }}</td>
                                <td class="px-5 py-2 text-right font-semibold text-emerald-800">{{ $kgFormat($row['kg']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-6 text-center text-slate-600">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="mt-6 rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-700">
        <h2 class="text-sm font-semibold text-slate-900">Cara membaca angka</h2>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            <li><strong>Pangan terselamatkan</strong> = jumlah (kuantitas × berat per unit produk) untuk pesanan yang sudah selesai, dalam kilogram. Berat per unit diisi pada data produk.</li>
            <li><strong>Estimasi emisi dihindari</strong> = kg pangan × {{ number_format($factor, 1, ',', '.') }} kg CO₂e per kg. Faktor ini perkiraan kasar, bukan perhitungan siklus hidup (LCA) penuh.</li>
            <li>Hanya pesanan berstatus <em>selesai</em> yang dihitung.</li>
        </ul>
    </section>
@endsection
