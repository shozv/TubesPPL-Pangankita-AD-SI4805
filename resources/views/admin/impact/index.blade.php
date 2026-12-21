@extends('layouts.app')

@section('title', 'Metrik Lingkungan | PanganKita')
@section('page-title', 'Metrik lingkungan global')
@section('page-subtitle', 'Akumulasi penyelamatan pangan dari seluruh toko')

@php
    $kgFormat = fn ($value) => number_format((float) $value, 1, ',', '.');
    $th = 'px-5 py-3 font-extrabold';
@endphp

@section('content')
    <div class="space-y-6">
        <section aria-labelledby="judul-metrik-global" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <h2 id="judul-metrik-global" class="sr-only">Ringkasan dampak seluruh platform</h2>
            <article class="rounded-xl border border-brand-200 bg-white p-5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Pangan terselamatkan</p>
                <p class="angka mt-2 text-2xl font-black text-brand-800" data-testid="global-kg">{{ $kgFormat($total['kg']) }} kg</p>
                <p class="mt-1 text-xs text-redup">Akumulasi dari semua toko</p>
            </article>
            <article class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Estimasi emisi dihindari</p>
                <p class="angka mt-2 text-2xl font-black text-tinta" data-testid="global-co2e">{{ $kgFormat($total['co2e_kg']) }} kg CO₂e</p>
                <p class="angka mt-1 text-xs text-redup">Perkiraan kasar ({{ number_format($factor, 1, ',', '.') }} kg CO₂e / kg)</p>
            </article>
            <article class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Bulan ini</p>
                <p class="angka mt-2 text-2xl font-black text-tinta" data-testid="global-kg-month">{{ $kgFormat($thisMonth['kg']) }} kg</p>
                <p class="angka mt-1 text-xs text-redup">Dari {{ $thisMonth['orders_count'] }} pesanan selesai</p>
            </article>
            <article class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Total pesanan selesai</p>
                <p class="angka mt-2 text-2xl font-black text-tinta" data-testid="global-orders">{{ $total['orders_count'] }}</p>
                <p class="mt-1 text-xs text-redup">Seluruh toko di PanganKita</p>
            </article>
        </section>

        @if ($total['items_without_weight'] > 0)
            <div class="rounded-lg border border-amber-600 bg-amber-50 p-5 text-sm" role="status">
                <p class="font-extrabold text-amber-900">{{ $total['items_without_weight'] }} item pesanan belum dihitung beratnya.</p>
                <p class="mt-1 text-tinta">Produk-produk itu belum punya berat per unit, jadi dianggap 0 kg.</p>
            </div>
        @endif

        @if ($total['orders_count'] === 0)
            <section class="rounded-xl border border-[#D5DFDF] bg-white p-8 text-center" role="status">
                <h2 class="text-lg font-extrabold text-tinta">Belum ada transaksi selesai di platform</h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-redup">Metrik penyelamatan pangan muncul otomatis setelah toko terverifikasi menyelesaikan pesanan pembeli.</p>
                <a href="{{ route('admin.merchants.index') }}" class="tombol-utama mt-5 px-6 text-sm">Tinjau pengajuan toko</a>
            </section>
        @endif

        <div class="grid gap-6 xl:grid-cols-2">
            <section aria-labelledby="judul-tren-global" class="min-w-0 rounded-xl border border-[#D5DFDF] bg-white">
                <div class="border-b border-[#D5DFDF] px-5 py-4">
                    <h2 id="judul-tren-global" class="text-base font-extrabold text-tinta">Tren penyelamatan 6 bulan terakhir</h2>
                    <p class="text-xs text-redup">Rekap bulanan seluruh platform</p>
                </div>
                <div class="table-scroll">
                    <table class="w-full min-w-[460px] text-left text-sm">
                        <thead class="border-b border-[#D5DFDF] bg-[#F7FAFA] text-xs uppercase tracking-wider text-redup">
                            <tr>
                                <th scope="col" class="{{ $th }}">Bulan</th>
                                <th scope="col" class="{{ $th }} text-right">Pesanan</th>
                                <th scope="col" class="{{ $th }} text-right">Pangan (kg)</th>
                                <th scope="col" class="{{ $th }} text-right">CO₂e (kg)</th>
                            </tr>
                        </thead>
                        <tbody class="angka divide-y divide-[#D5DFDF]">
                            @foreach ($monthly as $row)
                                <tr>
                                    <td class="px-5 py-3 font-bold text-tinta">{{ $row['month']->translatedFormat('F Y') }}</td>
                                    <td class="px-5 py-3 text-right">{{ $row['orders_count'] }}</td>
                                    <td class="px-5 py-3 text-right font-extrabold text-brand-800">{{ $kgFormat($row['kg']) }}</td>
                                    <td class="px-5 py-3 text-right">{{ $kgFormat($row['co2e_kg']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section aria-labelledby="judul-peringkat-toko" class="min-w-0 rounded-xl border border-[#D5DFDF] bg-white">
                <div class="border-b border-[#D5DFDF] px-5 py-4">
                    <h2 id="judul-peringkat-toko" class="text-base font-extrabold text-tinta">Toko dengan kontribusi terbesar</h2>
                    <p class="text-xs text-redup">10 mitra teratas berdasarkan berat pangan terselamatkan</p>
                </div>
                <div class="table-scroll">
                    <table class="w-full min-w-[440px] text-left text-sm">
                        <thead class="border-b border-[#D5DFDF] bg-[#F7FAFA] text-xs uppercase tracking-wider text-redup">
                            <tr>
                                <th scope="col" class="{{ $th }}">Nama toko</th>
                                <th scope="col" class="{{ $th }} text-right">Pesanan</th>
                                <th scope="col" class="{{ $th }} text-right">Pangan (kg)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#D5DFDF]" data-testid="global-ranking">
                            @forelse ($ranking as $row)
                                <tr>
                                    <td class="px-5 py-3 font-bold text-tinta">{{ $row['store_name'] }}</td>
                                    <td class="angka px-5 py-3 text-right text-tinta">{{ $row['orders_count'] }}</td>
                                    <td class="angka px-5 py-3 text-right font-extrabold text-brand-800">{{ $kgFormat($row['kg']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-5 py-6 text-center text-redup">Belum ada pesanan selesai.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
@endsection
