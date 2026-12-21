@extends('layouts.app')

@section('title', 'Dampak Penyelamatan Pangan | PanganKita')
@section('page-title', 'Dampak penyelamatan pangan')
@section('page-subtitle', $merchant->store_name . ' · akumulasi sejak toko bergabung')

@php
    $kgFormat = fn ($value) => number_format((float) $value, 1, ',', '.');
    $qty = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',');
    $factorText = number_format($factor, 1, ',', '.');
    $th = 'px-5 py-3 font-extrabold';
@endphp

@section('content')
    <div class="space-y-6">
        <section aria-labelledby="judul-metrik-dampak" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <h2 id="judul-metrik-dampak" class="sr-only">Ringkasan dampak toko</h2>
            <article class="rounded-xl border border-brand-200 bg-white p-5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-brand-800">Pangan terselamatkan</p>
                <p class="angka mt-2 text-2xl font-black text-brand-800" data-testid="food-kg">{{ $kgFormat($total['kg']) }} kg</p>
                <p class="mt-1 text-xs text-redup">Total dari seluruh pesanan selesai</p>
            </article>
            <article class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Estimasi emisi dihindari</p>
                <p class="angka mt-2 text-2xl font-black text-tinta" data-testid="food-co2e">{{ $kgFormat($total['co2e_kg']) }} kg CO₂e</p>
                <p class="angka mt-1 text-xs text-redup">Perkiraan kasar ({{ $factorText }} kg CO₂e / kg)</p>
            </article>
            <article class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Bulan ini</p>
                <p class="angka mt-2 text-2xl font-black text-tinta" data-testid="food-kg-month">{{ $kgFormat($thisMonth['kg']) }} kg</p>
                <p class="angka mt-1 text-xs text-redup">Dari {{ $thisMonth['orders_count'] }} pesanan selesai</p>
            </article>
            <article class="rounded-xl border border-[#D5DFDF] bg-white p-5">
                <p class="text-xs font-extrabold uppercase tracking-wider text-redup">Pesanan selesai</p>
                <p class="angka mt-2 text-2xl font-black text-tinta" data-testid="food-orders">{{ $total['orders_count'] }}</p>
                <p class="angka mt-1 text-xs text-redup">{{ $qty($total['units']) }} unit pangan terjual</p>
            </article>
        </section>

        @if ($total['items_without_weight'] > 0)
            <div class="rounded-lg border border-amber-600 bg-amber-50 p-5 text-sm" role="status" data-testid="weight-warning">
                <p class="font-extrabold text-amber-900">{{ $total['items_without_weight'] }} item pesanan belum dihitung beratnya.</p>
                <p class="mt-1 text-tinta">Produk-produk itu belum punya berat per unit, jadi dianggap 0 kg. Angka di atas bisa lebih rendah dari kenyataan.</p>
            </div>
        @endif

        @if ($total['orders_count'] === 0)
            <section class="rounded-xl border border-[#D5DFDF] bg-white p-8 text-center" role="status">
                <h2 class="text-lg font-extrabold text-tinta">Belum ada pesanan selesai</h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-redup">Kilogram pangan terselamatkan mulai dihitung setelah ada pesanan pembeli yang selesai diserahkan.</p>
                <a href="{{ route('merchant.inventory.index') }}" class="tombol-utama mt-5 px-6 text-sm">Kelola inventaris FEFO</a>
            </section>
        @endif

        <div class="grid gap-6 xl:grid-cols-2">
            <section aria-labelledby="judul-tren-dampak" class="min-w-0 rounded-xl border border-[#D5DFDF] bg-white">
                <div class="border-b border-[#D5DFDF] px-5 py-4">
                    <h2 id="judul-tren-dampak" class="text-base font-extrabold text-tinta">Tren penyelamatan 6 bulan terakhir</h2>
                    <p class="text-xs text-redup">Berdasarkan berat produk pada pesanan selesai</p>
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
                        <tbody class="angka divide-y divide-[#D5DFDF]" data-testid="impact-monthly-rows">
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

            <section aria-labelledby="judul-top-produk" class="min-w-0 rounded-xl border border-[#D5DFDF] bg-white">
                <div class="border-b border-[#D5DFDF] px-5 py-4">
                    <h2 id="judul-top-produk" class="text-base font-extrabold text-tinta">Produk paling banyak terselamatkan</h2>
                    <p class="text-xs text-redup">5 produk teratas secara akumulatif</p>
                </div>
                <div class="table-scroll">
                    <table class="w-full min-w-[440px] text-left text-sm">
                        <thead class="border-b border-[#D5DFDF] bg-[#F7FAFA] text-xs uppercase tracking-wider text-redup">
                            <tr>
                                <th scope="col" class="{{ $th }}">Produk</th>
                                <th scope="col" class="{{ $th }} text-right">Terjual</th>
                                <th scope="col" class="{{ $th }} text-right">Pangan (kg)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#D5DFDF]" data-testid="impact-product-rows">
                            @forelse ($products as $row)
                                <tr>
                                    <td class="px-5 py-3 font-bold text-tinta">{{ $row['name'] }}</td>
                                    <td class="angka px-5 py-3 text-right text-tinta">{{ $qty($row['units']) }} {{ $row['unit'] }}</td>
                                    <td class="angka px-5 py-3 text-right font-extrabold text-brand-800">{{ $kgFormat($row['kg']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-5 py-6 text-center text-redup">Belum ada produk yang terjual.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <details class="rounded-xl border border-[#D5DFDF] bg-white p-4 text-sm">
            <summary class="flex min-h-11 cursor-pointer items-center font-extrabold text-tinta">Lihat catatan faktor konversi</summary>
            <ul class="mt-2 list-disc space-y-1.5 pl-5 text-xs leading-relaxed text-redup">
                <li><strong class="text-tinta">Pangan terselamatkan:</strong> jumlah (kuantitas × berat per unit produk) untuk pesanan yang sudah selesai, dalam kilogram. Berat per unit diisi pada data produk.</li>
                <li><strong class="text-tinta">Estimasi emisi dihindari:</strong> kg pangan × {{ $factorText }} kg CO₂e per kg. Faktor ini perkiraan kasar, bukan hasil audit karbon siklus hidup (LCA) penuh.</li>
                <li>Hanya pesanan berstatus selesai yang dihitung.</li>
            </ul>
        </details>
    </div>
@endsection
