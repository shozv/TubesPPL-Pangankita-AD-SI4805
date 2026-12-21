@extends('layouts.app')

@section('title', 'Katalog Pangan Clearance | PanganKita')
@section('page-title', 'Katalog Pangan Clearance')
@section('page-subtitle', 'Produk mendekati kedaluwarsa dari toko terverifikasi')

@section('content')
<div class="mx-auto max-w-6xl">

    {{-- ═══════════════════════════════════════════════════════════════════════
         1. Banner Utama Marketplace Clearance (Sesuai Mockup)
         ════════════════════════════════════════════════════════════════════ --}}
    <div class="rounded-xl bg-gradient-to-r from-emerald-800 to-emerald-700 px-6 py-8 text-white shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-100">Marketplace Clearance</p>
        <h2 class="mt-2 text-2xl font-bold sm:text-3xl">Pangan layak konsumsi, harga jauh lebih murah</h2>
        <p class="mt-2 max-w-2xl text-sm text-emerald-100">
            Semua produk di sini memiliki label kedaluwarsa jelas. Diskon naik otomatis saat sisa hari makin pendek.
        </p>
        
        {{-- Form Pencarian Terintegrasi --}}
        <form method="GET" action="{{ route('catalog.clearance') }}" class="mt-5 flex max-w-xl items-center gap-2 rounded-lg bg-white p-2">
            <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
            <input type="hidden" name="diskon" value="{{ $filters['discount_range'] }}">
            <input type="hidden" name="radius" value="{{ $filters['radius'] }}">
            <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
            <input type="hidden" name="lat" id="user-lat" value="{{ $filters['latitude'] }}">
            <input type="hidden" name="lng" id="user-lng" value="{{ $filters['longitude'] }}">

            <input
                type="search"
                name="search"
                value="{{ $filters['search'] }}"
                aria-label="Cari bahan pangan"
                placeholder="Cari bahan pangan, mis. roti, susu, sayur…"
                class="w-full rounded-md border-0 px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-0"
            />
            <button type="submit" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-800">
                Cari
            </button>
        </form>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         2. Banner Kepatuhan Regulasi Pangan (SKNF-07 Disclaimer Banner)
         ════════════════════════════════════════════════════════════════════ --}}
    <div role="note" class="mt-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        <p class="font-semibold">Perhatian Keamanan Konsumsi Produk Pangan Clearance (SKNF-07)</p>
        <p class="mt-1">Konsumsi produk sebelum tanggal kedaluwarsa yang tertera. Produk lewat tanggal otomatis ditarik dari katalog.</p>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         3. Quick Filter Tabs (Semua, Paling Kritis, Toko Terdekat)
         ════════════════════════════════════════════════════════════════════ --}}
    <div class="mt-6 flex flex-wrap items-center gap-2">
        <a href="{{ route('catalog.clearance', array_merge(request()->except(['page', 'tab', 'sort']), ['tab' => 'semua', 'sort' => null])) }}"
           data-catalog-tab="semua"
           class="rounded-md px-3 py-1.5 text-sm font-medium transition {{ $filters['tab'] === 'semua' ? 'bg-white font-semibold text-slate-900 shadow-sm' : 'text-slate-500 hover:bg-white' }}">
            Semua
        </a>
        <a href="{{ route('catalog.clearance', array_merge(request()->except(['page', 'tab', 'sort']), ['tab' => 'kritis', 'sort' => 'expiry_asc'])) }}"
           data-catalog-tab="kritis"
           class="rounded-md px-3 py-1.5 text-sm font-medium transition {{ $filters['tab'] === 'kritis' ? 'bg-white font-semibold text-slate-900 shadow-sm' : 'text-slate-500 hover:bg-white' }}">
            Paling Kritis
        </a>
        <a href="{{ route('catalog.clearance', array_merge(request()->except(['page', 'tab', 'sort']), ['tab' => 'terdekat', 'sort' => 'terdekat'])) }}"
           data-catalog-tab="terdekat"
           class="rounded-md px-3 py-1.5 text-sm font-medium transition {{ $filters['tab'] === 'terdekat' ? 'bg-white font-semibold text-slate-900 shadow-sm' : 'text-slate-500 hover:bg-white' }}">
            Toko Terdekat
        </a>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         4. Layout Filter Sidebar & Product Grid
         ════════════════════════════════════════════════════════════════════ --}}
    <div class="mt-4 grid gap-6 lg:grid-cols-4">
        
        {{-- Sidebar Filter --}}
        <aside class="space-y-4 lg:col-span-1">
            <form method="GET" action="{{ route('catalog.clearance') }}" id="sidebar-filter-form">
                <input type="hidden" name="search" value="{{ $filters['search'] }}">
                <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                <input type="hidden" name="lat" value="{{ $filters['latitude'] }}">
                <input type="hidden" name="lng" value="{{ $filters['longitude'] }}">

                {{-- Filter Kategori --}}
                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-sm font-semibold text-slate-900">Kategori</p>
                    <div class="mt-3 space-y-2 text-sm text-slate-600">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox"
                                   {{ empty($filters['category_id']) ? 'checked' : '' }}
                                   onclick="window.location='{{ route('catalog.clearance', array_merge(request()->except(['category_id', 'page']))) }}'"
                                   class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-500" />
                            <span>Semua Kategori</span>
                        </label>
                        @foreach($categories as $category)
                            @php
                                $isChecked = in_array($category->id, (array)($filters['category_id'] ?? []));
                            @endphp
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="category_id[]" value="{{ $category->id }}"
                                       {{ $isChecked ? 'checked' : '' }}
                                       onchange="document.getElementById('sidebar-filter-form').submit()"
                                       class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-500" />
                                <span>{{ $category->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Filter Rentang Diskon --}}
                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-sm font-semibold text-slate-900">Rentang Diskon</p>
                    <div class="mt-3 space-y-2 text-sm text-slate-600">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="diskon" value=""
                                   {{ empty($filters['discount_range']) ? 'checked' : '' }}
                                   onchange="document.getElementById('sidebar-filter-form').submit()"
                                   class="border-slate-300 text-emerald-700 focus:ring-emerald-500" />
                            <span>Semua Diskon</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="diskon" value="10_30"
                                   {{ ($filters['discount_range'] ?? '') === '10_30' ? 'checked' : '' }}
                                   onchange="document.getElementById('sidebar-filter-form').submit()"
                                   class="border-slate-300 text-emerald-700 focus:ring-emerald-500" />
                            <span>10% – 30%</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="diskon" value="30_50"
                                   {{ ($filters['discount_range'] ?? '') === '30_50' ? 'checked' : '' }}
                                   onchange="document.getElementById('sidebar-filter-form').submit()"
                                   class="border-slate-300 text-emerald-700 focus:ring-emerald-500" />
                            <span>30% – 50%</span>
                        </label>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="radio" name="diskon" value="above_50"
                                   {{ ($filters['discount_range'] ?? '') === 'above_50' ? 'checked' : '' }}
                                   onchange="document.getElementById('sidebar-filter-form').submit()"
                                   class="border-slate-300 text-emerald-700 focus:ring-emerald-500" />
                            <span>&gt; 50%</span>
                        </label>
                    </div>
                </div>

                {{-- Filter Jarak Toko (Proximity Filter) --}}
                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold text-slate-900">Jarak Toko</p>
                        <span id="radius-val" class="text-xs font-semibold text-emerald-700">{{ $filters['radius'] }} km</span>
                    </div>
                    <input type="range" name="radius" min="1" max="25" value="{{ $filters['radius'] }}"
                           id="radius-slider"
                           oninput="document.getElementById('radius-val').innerText = this.value + ' km'"
                           onchange="document.getElementById('sidebar-filter-form').submit()"
                           class="mt-3 w-full accent-emerald-600 cursor-pointer" />
                    <p id="location-status-text" class="mt-1 text-xs text-slate-500">
                        @if (! empty($filters['has_explicit_location']))
                            Lokasi aktif: {{ number_format((float) $filters['latitude'], 4) }}, {{ number_format((float) $filters['longitude'], 4) }}
                        @else
                            Lokasi bawaan: Coblong, Bandung
                        @endif
                    </p>
                    <button
                        type="button"
                        id="btn-use-my-location"
                        class="mt-2.5 inline-flex w-full items-center justify-center rounded-md border border-emerald-700 px-3 py-1.5 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-50"
                    >
                        Gunakan Lokasi Saya (GPS)
                    </button>
                </div>
            </form>
        </aside>

        {{-- Section Produk --}}
        <section class="lg:col-span-3">
            {{-- Header Hasil & Pengurutan --}}
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-slate-600">
                    <span class="font-bold text-slate-900">{{ $batches->total() }}</span> produk ditemukan
                </p>

                <form method="GET" action="{{ route('catalog.clearance') }}" class="flex items-center gap-2">
                    <input type="hidden" name="search" value="{{ $filters['search'] }}">
                    <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                    <input type="hidden" name="diskon" value="{{ $filters['discount_range'] }}">
                    <input type="hidden" name="radius" value="{{ $filters['radius'] }}">
                    <input type="hidden" name="lat" value="{{ $filters['latitude'] }}">
                    <input type="hidden" name="lng" value="{{ $filters['longitude'] }}">

                    <select name="sort" onchange="this.form.submit()"
                            class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-emerald-600 focus:outline-none focus:ring-1 focus:ring-emerald-600">
                        <option value="expiry_asc" {{ ($filters['sort'] ?? '') === 'expiry_asc' ? 'selected' : '' }}>Urutkan: Kedaluwarsa Terdekat</option>
                        <option value="terdekat" {{ ($filters['sort'] ?? '') === 'terdekat' ? 'selected' : '' }}>Urutkan: Jarak Terdekat</option>
                        <option value="diskon_desc" {{ ($filters['sort'] ?? '') === 'diskon_desc' ? 'selected' : '' }}>Urutkan: Diskon Terbesar</option>
                        <option value="harga_asc" {{ ($filters['sort'] ?? '') === 'harga_asc' ? 'selected' : '' }}>Urutkan: Harga Termurah</option>
                    </select>
                </form>
            </div>

            {{-- Grid Kartu Produk --}}
            @if($batches->isEmpty())
                <div class="rounded-xl border border-slate-200 bg-white p-12 text-center shadow-sm">
                    <div class="mx-auto flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-500 mb-3">
                        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <p class="text-base font-semibold text-slate-800">Tidak ada produk yang cocok dengan pencarian.</p>
                    <p class="mt-1 text-sm text-slate-500">Silakan ubah kata kunci atau longgarkan filter kategori & jarak Anda.</p>
                    <a href="{{ route('catalog.clearance') }}" class="mt-4 inline-block rounded-md bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800 transition">
                        Kosongkan Pencarian & Filter
                    </a>
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach($batches as $batch)
                        @php
                            $daysLeft = $batch->daysLeft();
                            $discountPct = $batch->discountPercentage();
                            $effectivePrice = $batch->clearance_price ?? $batch->normal_price;
                        @endphp
                        <article class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md">
                            {{-- Area Thumbnail Produk dengan Chip Diskon & Hari Kritis --}}
                            <div class="relative h-32 bg-gradient-to-br from-emerald-100 to-lime-50 flex items-center justify-center">
                                @if($discountPct > 0)
                                    <span class="absolute left-3 top-3 rounded-full bg-rose-600 px-2.5 py-0.5 text-xs font-bold text-white shadow-sm">
                                        -{{ (int)$discountPct }}%
                                    </span>
                                @endif
                                <span class="absolute right-3 top-3 rounded bg-white/95 px-2 py-0.5 text-xs font-bold shadow-sm {{ $daysLeft <= 1 ? 'text-rose-700' : ($daysLeft <= 3 ? 'text-amber-700' : 'text-slate-700') }}">
                                    H-{{ max(0, $daysLeft) }}
                                </span>
                                <span class="text-xs font-bold text-emerald-800 tracking-wider uppercase opacity-40">Pangan Clearance</span>
                            </div>

                            {{-- Informasi Produk --}}
                            <div class="flex flex-1 flex-col p-4">
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    {{ $batch->product->category->name ?? 'Pangan' }}
                                </p>
                                <h3 class="mt-1 font-semibold text-slate-900 line-clamp-1" title="{{ $batch->product->name }}">
                                    {{ $batch->product->name }}
                                </h3>
                                
                                {{-- Nama Toko & Estimasi Jarak Haversine --}}
                                <p class="mt-1 text-xs text-slate-500">
                                    <span class="font-medium text-slate-700">{{ $batch->product->merchant->store_name }}</span>
                                    @if(isset($batch->distance_km))
                                        · <span class="text-emerald-700 font-semibold">{{ number_format($batch->distance_km, 1, ',', '.') }} km</span>
                                    @else
                                        · <span>Bandung</span>
                                    @endif
                                </p>

                                {{-- Harga Normal (Coret), Harga Clearance, & Nominal Hemat --}}
                                <div class="mt-3 flex items-baseline gap-2 flex-wrap">
                                    <span class="text-lg font-bold text-emerald-700">
                                        Rp{{ number_format($effectivePrice, 0, ',', '.') }}
                                    </span>
                                    @if($batch->clearance_price && $batch->clearance_price < $batch->normal_price)
                                        <span class="text-xs text-slate-500 line-through">
                                            Rp{{ number_format($batch->normal_price, 0, ',', '.') }}
                                        </span>
                                        <span class="text-[11px] font-semibold text-emerald-700">
                                            (Hemat Rp{{ number_format($batch->normal_price - $batch->clearance_price, 0, ',', '.') }})
                                        </span>
                                    @endif
                                </div>

                                <div class="mt-1 flex items-center justify-between gap-2 text-xs text-slate-500">
                                    <span>Sisa {{ (int)$batch->qty_available }} {{ $batch->product->unit }} · Exp: {{ $batch->expiry_date->format('d M Y') }}</span>
                                    @if((int)$batch->qty_available <= 5)
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800 shrink-0">
                                            Stok terbatas
                                        </span>
                                    @endif
                                </div>

                                {{-- Aksi Beli / Tambah ke Keranjang --}}
                                <div class="mt-4 pt-3 border-t border-slate-100">
                                    @if (auth()->user()?->role === 'buyer')
                                        <form method="POST" action="{{ route('cart.add', $batch->id) }}" class="w-full">
                                            @csrf
                                            <input type="hidden" name="qty" value="1">
                                            <button type="submit" class="w-full rounded-md bg-emerald-700 px-3 py-2 text-center text-xs font-semibold text-white transition hover:bg-emerald-800">
                                                + Keranjang
                                            </button>
                                        </form>
                                    @elseif (auth()->guest())
                                        <a href="{{ route('login') }}" class="block w-full rounded-md bg-emerald-700 px-3 py-2 text-center text-xs font-semibold text-white transition hover:bg-emerald-800">
                                            Masuk untuk Membeli
                                        </a>
                                    @endif
                                    <a href="{{ route('catalog.clearance.show', $batch) }}" aria-label="Detail {{ $batch->product->name }}" class="mt-2 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-center text-xs font-semibold text-slate-800 transition hover:bg-slate-50">
                                        Detail
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                {{-- Pagination --}}
                <div class="mt-6">
                    {{ $batches->links() }}
                </div>
            @endif
        </section>
    </div>
</div>

{{-- Skrip Otomatisasi Geolocation Browser untuk Tab Toko Terdekat & Form Filter --}}
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const hasExplicitLocation = @json((bool) ($filters['has_explicit_location'] ?? false));
        const activeTab = @json($filters['tab'] ?? 'semua');

        function applyCoordinates(lat, lng) {
            document.querySelectorAll('input[name="lat"]').forEach(function (i) { i.value = lat; });
            document.querySelectorAll('input[name="lng"]').forEach(function (i) { i.value = lng; });

            document.querySelectorAll('[data-catalog-tab]').forEach(function (link) {
                const url = new URL(link.href, window.location.origin);
                url.searchParams.set('lat', lat);
                url.searchParams.set('lng', lng);
                link.href = url.toString();
            });

            const statusEl = document.getElementById('location-status-text');
            if (statusEl) {
                statusEl.textContent = 'Lokasi aktif (GPS): ' + Number(lat).toFixed(4) + ', ' + Number(lng).toFixed(4);
            }
        }

        function buildLocationUrl(baseHref, lat, lng) {
            const url = new URL(baseHref, window.location.origin);
            url.searchParams.set('lat', lat);
            url.searchParams.set('lng', lng);
            return url.toString();
        }

        if ("geolocation" in navigator && !hasExplicitLocation) {
            navigator.geolocation.getCurrentPosition(function (position) {
                const lat = position.coords.latitude.toFixed(7);
                const lng = position.coords.longitude.toFixed(7);
                applyCoordinates(lat, lng);

                // Jika pengguna membuka tab Toko Terdekat tanpa parameter lat/lng eksplisit,
                // muat ulang sekali memakai koordinat GPS agar tidak terkunci ke lokasi bawaan Bandung.
                if (activeTab === 'terdekat') {
                    window.location.replace(buildLocationUrl(window.location.href, lat, lng));
                }
            }, function () {
                // Fallback graceful ke koordinat bawaan Bandung jika izin lokasi ditolak.
            }, { timeout: 5000 });
        }

        const nearestTab = document.querySelector('[data-catalog-tab="terdekat"]');
        if (nearestTab && "geolocation" in navigator && !hasExplicitLocation) {
            nearestTab.addEventListener('click', function (event) {
                const targetUrl = new URL(nearestTab.href, window.location.origin);
                if (targetUrl.searchParams.has('lat') && targetUrl.searchParams.has('lng')) {
                    return;
                }

                event.preventDefault();
                navigator.geolocation.getCurrentPosition(function (position) {
                    const lat = position.coords.latitude.toFixed(7);
                    const lng = position.coords.longitude.toFixed(7);
                    window.location.href = buildLocationUrl(nearestTab.href, lat, lng);
                }, function () {
                    window.location.href = nearestTab.href;
                }, { timeout: 4000 });
            });
        }

        const useLocationBtn = document.getElementById('btn-use-my-location');
        if (useLocationBtn) {
            useLocationBtn.addEventListener('click', function () {
                if (!("geolocation" in navigator)) {
                    return;
                }
                useLocationBtn.disabled = true;
                useLocationBtn.textContent = 'Mencari lokasi…';
                navigator.geolocation.getCurrentPosition(function (position) {
                    const lat = position.coords.latitude.toFixed(7);
                    const lng = position.coords.longitude.toFixed(7);
                    const url = new URL(window.location.href, window.location.origin);
                    url.searchParams.set('lat', lat);
                    url.searchParams.set('lng', lng);
                    url.searchParams.set('tab', 'terdekat');
                    url.searchParams.set('sort', 'terdekat');
                    url.searchParams.delete('page');
                    window.location.href = url.toString();
                }, function () {
                    useLocationBtn.disabled = false;
                    useLocationBtn.textContent = 'Gunakan Lokasi Saya (GPS)';
                }, { timeout: 5000 });
            });
        }
    });
</script>
@endsection

