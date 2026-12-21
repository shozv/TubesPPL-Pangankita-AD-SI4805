@extends('layouts.app')

@section('title', 'Katalog Pangan Clearance | PanganKita')
@section('page-title', 'Katalog Pangan Clearance')
@section('page-subtitle', 'Produk mendekati kedaluwarsa dari toko terverifikasi')

@section('content')
<div class="mx-auto max-w-6xl">
    @php
        $hasActiveFilter = filled($filters['search'] ?? null)
            || ! empty($filters['category_id'])
            || filled($filters['discount_range'] ?? null)
            || ($filters['tab'] ?? 'semua') !== 'semua';
        $tabs = [
            'semua' => ['Semua stok', ['tab' => 'semua', 'sort' => null]],
            'kritis' => ['Segera berakhir (H-0 s.d. H-2)', ['tab' => 'kritis', 'sort' => 'expiry_asc']],
            'terdekat' => ['Toko Terdekat', ['tab' => 'terdekat', 'sort' => 'terdekat']],
        ];
    @endphp

    <section class="panel-gelap rounded-2xl bg-brand-800 p-6 text-white sm:p-8">
        <div class="grid gap-6 lg:grid-cols-[1.2fr_1fr] lg:items-end">
            <div>
                <h2 class="text-2xl font-black leading-tight sm:text-3xl">Pangan layak konsumsi dengan harga hemat</h2>
                <p class="mt-2 text-sm leading-relaxed text-brand-300 sm:text-base">
                    Stok mendekati tanggal kedaluwarsa dari toko pangan terverifikasi. Potongan harga naik otomatis saat sisa hari makin dekat, dan produk lewat tanggal langsung ditarik dari katalog.
                </p>
            </div>

            <form method="GET" action="{{ route('catalog.clearance') }}" class="flex flex-col gap-2 sm:flex-row">
                <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                <input type="hidden" name="diskon" value="{{ $filters['discount_range'] }}">
                <input type="hidden" name="radius" value="{{ $filters['radius'] }}">
                <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                <input type="hidden" name="lat" id="user-lat" value="{{ $filters['latitude'] }}">
                <input type="hidden" name="lng" id="user-lng" value="{{ $filters['longitude'] }}">

                <label for="cari-pangan" class="sr-only">Cari bahan pangan atau nama toko</label>
                <input
                    id="cari-pangan"
                    type="search"
                    name="search"
                    value="{{ $filters['search'] }}"
                    placeholder="Cari roti, susu, sayur, atau toko..."
                    class="kolom h-12 flex-1 px-4 text-base text-tinta"
                />
                <button type="submit" class="tombol-netral h-12 shrink-0 border-0 bg-white px-6 text-sm font-extrabold text-brand-900 hover:bg-brand-50">
                    Cari
                </button>
            </form>
        </div>
    </section>

    <div role="note" class="mt-4 rounded-xl border border-[#F59E0B] bg-[#FEF3C7] px-4 py-3 text-sm text-[#92400E]">
        <p class="font-extrabold">Perhatian Keamanan Konsumsi Produk Pangan Clearance (SKNF-07)</p>
        <p class="mt-1">Periksa tanggal kedaluwarsa pada setiap batch dan konsumsi produk sebelum batas tanggal yang tertera. Produk lewat tanggal otomatis ditarik dari katalog.</p>
    </div>

    <nav aria-label="Filter cepat katalog" class="tab-bar mt-6">
        @foreach ($tabs as $key => [$label, $params])
            <a href="{{ route('catalog.clearance', array_merge(request()->except(['page', 'tab', 'sort']), $params)) }}"
               data-catalog-tab="{{ $key }}"
               @if ($filters['tab'] === $key) aria-current="page" @endif
               class="tab-item">{{ $label }}</a>
        @endforeach
    </nav>

    <div class="mt-6 grid gap-6 lg:grid-cols-[250px_minmax(0,1fr)]">
        <aside aria-label="Filter pencarian">
            <form method="GET" action="{{ route('catalog.clearance') }}" id="sidebar-filter-form" class="space-y-4">
                <input type="hidden" name="search" value="{{ $filters['search'] }}">
                <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                <input type="hidden" name="lat" value="{{ $filters['latitude'] }}">
                <input type="hidden" name="lng" value="{{ $filters['longitude'] }}">

                <fieldset class="rounded-xl border border-[#D5DFDF] bg-white p-4">
                    <legend class="sr-only">Kategori pangan</legend>
                    <p aria-hidden="true" class="text-sm font-extrabold text-tinta">Kategori pangan</p>
                    <div class="mt-3 space-y-1 text-sm text-tinta">
                        <label class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded px-1 hover:bg-[#F7FAFA]">
                            <input type="checkbox"
                                   {{ empty($filters['category_id']) ? 'checked' : '' }}
                                   onclick="window.location='{{ route('catalog.clearance', array_merge(request()->except(['category_id', 'page']))) }}'"
                                   class="size-4 accent-brand-800" />
                            <span>Semua kategori</span>
                        </label>
                        @foreach($categories as $category)
                            @php
                                $isChecked = in_array($category->id, (array)($filters['category_id'] ?? []));
                            @endphp
                            <label class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded px-1 hover:bg-[#F7FAFA]">
                                <input type="checkbox" name="category_id[]" value="{{ $category->id }}"
                                       {{ $isChecked ? 'checked' : '' }}
                                       onchange="document.getElementById('sidebar-filter-form').submit()"
                                       class="size-4 accent-brand-800" />
                                <span>{{ $category->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset class="rounded-xl border border-[#D5DFDF] bg-white p-4">
                    <legend class="sr-only">Rentang Diskon</legend>
                    <p aria-hidden="true" class="text-sm font-extrabold text-tinta">Rentang Diskon</p>
                    <div class="mt-3 space-y-1 text-sm text-tinta">
                        @foreach (['' => 'Semua diskon', '10_30' => '10% sampai 30%', '30_50' => '30% sampai 50%', 'above_50' => 'Di atas 50%'] as $value => $label)
                            <label class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded px-1 hover:bg-[#F7FAFA]">
                                <input type="radio" name="diskon" value="{{ $value }}"
                                       {{ (string) ($filters['discount_range'] ?? '') === (string) $value ? 'checked' : '' }}
                                       onchange="document.getElementById('sidebar-filter-form').submit()"
                                       class="size-4 accent-brand-800" />
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="rounded-xl border border-[#D5DFDF] bg-white p-4">
                    <div class="flex items-center justify-between">
                        <label for="radius-slider" class="text-sm font-extrabold text-tinta">Jarak maksimum</label>
                        <span id="radius-val" class="angka text-sm font-extrabold text-brand-800">{{ $filters['radius'] }} km</span>
                    </div>
                    <input type="range" name="radius" min="1" max="25" value="{{ $filters['radius'] }}"
                           id="radius-slider"
                           oninput="document.getElementById('radius-val').innerText = this.value + ' km'"
                           onchange="document.getElementById('sidebar-filter-form').submit()"
                           class="mt-3 h-11 w-full cursor-pointer accent-brand-800" />
                    <p id="location-status-text" class="angka text-xs text-redup">
                        @if (! empty($filters['has_explicit_location']))
                            Lokasi aktif: {{ number_format((float) $filters['latitude'], 4) }}, {{ number_format((float) $filters['longitude'], 4) }}
                        @else
                            Lokasi bawaan: Coblong, Bandung
                        @endif
                    </p>
                    <button type="button" id="btn-use-my-location" class="tombol-garis mt-3 w-full px-4 text-sm">
                        Gunakan lokasi saya (GPS)
                    </button>
                </div>

                <a href="{{ route('catalog.clearance') }}" class="tombol-netral w-full text-sm">Atur ulang filter</a>
            </form>
        </aside>

        <section aria-label="Daftar batch clearance" class="min-w-0">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-redup">
                    Menampilkan <strong class="angka font-extrabold text-tinta">{{ $batches->total() }}</strong> batch tersedia
                </p>

                <form method="GET" action="{{ route('catalog.clearance') }}" class="flex items-center gap-2">
                    <input type="hidden" name="search" value="{{ $filters['search'] }}">
                    <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
                    <input type="hidden" name="diskon" value="{{ $filters['discount_range'] }}">
                    <input type="hidden" name="radius" value="{{ $filters['radius'] }}">
                    <input type="hidden" name="lat" value="{{ $filters['latitude'] }}">
                    <input type="hidden" name="lng" value="{{ $filters['longitude'] }}">

                    <label for="urutkan-katalog" class="text-sm font-bold text-redup">Urutkan:</label>
                    <select id="urutkan-katalog" name="sort" onchange="this.form.submit()" class="kolom min-h-11 px-3 text-sm font-bold">
                        <option value="expiry_asc" {{ ($filters['sort'] ?? '') === 'expiry_asc' ? 'selected' : '' }}>Kedaluwarsa terdekat</option>
                        <option value="terdekat" {{ ($filters['sort'] ?? '') === 'terdekat' ? 'selected' : '' }}>Jarak toko terdekat</option>
                        <option value="diskon_desc" {{ ($filters['sort'] ?? '') === 'diskon_desc' ? 'selected' : '' }}>Diskon terbesar</option>
                        <option value="harga_asc" {{ ($filters['sort'] ?? '') === 'harga_asc' ? 'selected' : '' }}>Harga termurah</option>
                    </select>
                </form>
            </div>

            @if($batches->isEmpty())
                <div class="rounded-xl border border-[#D5DFDF] bg-white p-10 text-center">
                    @if ($hasActiveFilter)
                        <p class="text-lg font-extrabold text-tinta">Tidak ada produk yang cocok dengan filter</p>
                        <p class="mx-auto mt-1 max-w-md text-sm text-redup">Ubah kata kunci pencarian, perluas jarak maksimum, atau atur ulang filter kategori dan diskon.</p>
                        <a href="{{ route('catalog.clearance') }}" class="tombol-utama mt-5 px-6 text-sm">Atur ulang semua filter</a>
                    @else
                        <p class="text-lg font-extrabold text-tinta">Belum ada stok clearance yang aktif saat ini</p>
                        <p class="mx-auto mt-1 max-w-md text-sm text-redup">Batch dari toko terverifikasi akan muncul otomatis di sini saat memasuki masa potongan harga sebelum tanggal kedaluwarsa.</p>
                    @endif
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach($batches as $batch)
                        @php
                            $daysLeft = $batch->daysLeft();
                            $discountPct = $batch->discountPercentage();
                            $effectivePrice = $batch->clearance_price ?? $batch->normal_price;
                            $merchantCity = $batch->product->merchant->city;
                            [$dayChip, $expiryTone] = match (true) {
                                $daysLeft <= 1 => ['chip-kritis', 'text-[#9F1239]'],
                                $daysLeft <= 3 => ['chip-peringatan-padat', 'text-[#92400E]'],
                                default => ['chip-netral', 'text-tinta'],
                            };
                        @endphp
                        <article class="flex flex-col justify-between rounded-xl border border-[#D5DFDF] bg-white p-5 transition-colors hover:border-brand-800">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="chip chip-netral min-w-0 truncate">{{ $batch->product->category->name ?? 'Pangan' }}</span>
                                    <div class="flex shrink-0 items-center gap-1.5">
                                        @if($discountPct > 0)
                                            <span class="chip chip-kritis-padat angka">-{{ (int)$discountPct }}%</span>
                                        @endif
                                        <span class="chip {{ $dayChip }} angka">H-{{ max(0, $daysLeft) }}</span>
                                    </div>
                                </div>

                                <h3 class="mt-3 text-lg font-extrabold leading-snug text-tinta">
                                    <a href="{{ route('catalog.clearance.show', $batch) }}" class="break-words hover:text-brand-800 hover:underline">{{ $batch->product->name }}</a>
                                </h3>
                                <p class="mt-1 text-sm text-redup">
                                    <span class="font-bold text-tinta">{{ $batch->product->merchant->store_name }}</span>
                                    @if(isset($batch->distance_km))
                                        · <span class="angka font-bold text-brand-800">{{ number_format($batch->distance_km, 1, ',', '.') }} km</span>
                                    @endif
                                    @if (filled($merchantCity))
                                        · {{ $merchantCity }}
                                    @endif
                                </p>

                                <dl class="mt-4 rounded-lg bg-[#F7FAFA] px-3 py-2.5 text-xs text-redup">
                                    <div class="flex justify-between gap-2">
                                        <dt>Kedaluwarsa</dt>
                                        <dd class="angka font-extrabold {{ $expiryTone }}">{{ $batch->expiry_date->locale('id')->translatedFormat('d M Y') }}</dd>
                                    </div>
                                    <div class="mt-1 flex justify-between gap-2">
                                        <dt>Stok tersedia</dt>
                                        <dd class="angka font-bold text-tinta">
                                            {{ (int)$batch->qty_available }} {{ $batch->product->unit }}
                                            @if((int)$batch->qty_available <= 5)
                                                <span class="chip chip-peringatan ml-1">Stok terbatas</span>
                                            @endif
                                        </dd>
                                    </div>
                                </dl>

                                <div class="mt-4 flex flex-wrap items-baseline gap-2">
                                    <span class="angka text-xl font-black text-brand-800">Rp{{ number_format($effectivePrice, 0, ',', '.') }}</span>
                                    @if($batch->clearance_price && $batch->clearance_price < $batch->normal_price)
                                        <span class="angka text-sm text-redup line-through">Rp{{ number_format($batch->normal_price, 0, ',', '.') }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-4 flex items-center gap-2 border-t border-[#D5DFDF] pt-3">
                                @if (auth()->user()?->role === 'buyer')
                                    <form method="POST" action="{{ route('cart.add', $batch->id) }}" class="flex-1">
                                        @csrf
                                        <input type="hidden" name="qty" value="1">
                                        <button type="submit" class="tombol-utama w-full px-4 text-sm">+ Keranjang</button>
                                    </form>
                                @elseif (auth()->guest())
                                    <a href="{{ route('login') }}" class="tombol-utama flex-1 px-4 text-sm">Masuk untuk Membeli</a>
                                @endif
                                <a href="{{ route('catalog.clearance.show', $batch) }}" aria-label="Detail {{ $batch->product->name }}" class="tombol-netral px-4 text-sm {{ auth()->check() && auth()->user()->role !== 'buyer' ? 'flex-1' : '' }}">Detail</a>
                            </div>
                        </article>
                    @endforeach
                </div>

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
                    useLocationBtn.textContent = 'Gunakan lokasi saya (GPS)';
                }, { timeout: 5000 });
            });
        }
    });
</script>
@endsection

