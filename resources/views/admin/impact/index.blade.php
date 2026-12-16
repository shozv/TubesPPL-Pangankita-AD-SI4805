@extends('layouts.app')

@section('title', 'Metrik Lingkungan | PanganKita')
@section('page-title', 'Metrik Lingkungan')
@section('page-subtitle', 'Seluruh toko di platform · akumulatif sejak awal')

@php
    $kgFormat = fn ($value) => number_format((float) $value, 1, ',', '.');
@endphp

@section('content')
    <h2 class="sr-only">Ringkasan global</h2>
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-xl border border-emerald-200 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-emerald-800">Pangan terselamatkan</p>
            <p class="mt-2 text-2xl font-bold text-emerald-800" data-testid="global-kg">{{ $kgFormat($total['kg']) }} kg</p>
            <p class="mt-1 text-xs text-slate-600">Dari semua toko</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-600">Estimasi emisi dihindari</p>
            <p class="mt-2 text-2xl font-bold text-slate-900" data-testid="global-co2e">{{ $kgFormat($total['co2e_kg']) }} kg CO₂e</p>
            <p class="mt-1 text-xs text-slate-600">Perkiraan kasar ({{ number_format($factor, 1, ',', '.') }} kg CO₂e per kg)</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-600">Bulan ini</p>
            <p class="mt-2 text-2xl font-bold text-slate-900" data-testid="global-kg-month">{{ $kgFormat($thisMonth['kg']) }} kg</p>
            <p class="mt-1 text-xs text-slate-600">{{ $thisMonth['orders_count'] }} pesanan selesai</p>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-slate-600">Pesanan selesai</p>
            <p class="mt-2 text-2xl font-bold text-slate-900" data-testid="global-orders">{{ $total['orders_count'] }}</p>
            <p class="mt-1 text-xs text-slate-600">Seluruh platform</p>
        </article>
    </section>

    @if ($total['items_without_weight'] > 0)
        <div class="mt-6 border-l-4 border-amber-600 bg-white p-5 text-sm text-slate-800" role="status">
            <p class="font-semibold text-amber-900">{{ $total['items_without_weight'] }} item pesanan belum dihitung beratnya.</p>
            <p class="mt-1 text-slate-600">Produk-produk itu belum punya berat per unit, jadi dianggap 0 kg.</p>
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
                    <tbody class="divide-y divide-slate-100">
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
                <h2 class="text-sm font-semibold text-slate-900">Toko dengan dampak terbesar</h2>
                <p class="text-xs text-slate-600">10 teratas, akumulatif</p>
            </div>
            <div class="table-scroll">
                <table class="w-full min-w-mini text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                        <tr>
                            <th scope="col" class="px-5 py-2 font-medium">Toko</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">Pesanan</th>
                            <th scope="col" class="px-5 py-2 text-right font-medium">Pangan (kg)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" data-testid="global-ranking">
                        @forelse ($ranking as $row)
                            <tr>
                                <td class="px-5 py-2 text-slate-800">{{ $row['store_name'] }}</td>
                                <td class="px-5 py-2 text-right">{{ $row['orders_count'] }}</td>
                                <td class="px-5 py-2 text-right font-semibold text-emerald-800">{{ $kgFormat($row['kg']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-6 text-center text-slate-600">Belum ada pesanan selesai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
