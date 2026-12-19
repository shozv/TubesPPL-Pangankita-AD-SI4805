<!DOCTYPE html>
<html lang="id" class="antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'PanganKita')</title>
    @include('partials.head-assets')
    @stack('styles')
</head>
@php
    // Halaman katalog publik juga memakai layout ini, jadi tamu (belum login) harus didukung.
    $isGuest = ! auth()->check();
    $authUser = auth()->user();
    $roleLabel = match ($authUser?->role) {
        'admin' => 'Admin',
        'merchant' => 'Penjual',
        default => 'Pembeli',
    };
    $navLabel = 'Navigasi panel ' . strtolower($roleLabel);

    // Tamu dan pembeli memakai navbar atas ala marketplace. Penjual dan admin memakai sidebar,
    // kecuali saat membuka katalog publik: mereka melihat navbar atas dengan tombol "Kembali ke Panel".
    $isCatalogPage = request()->routeIs('catalog.clearance*');
    $isBuyer = $authUser?->role === 'buyer';
    $isStaff = $authUser && ! $isBuyer;
    $useTopNav = $isGuest || $isBuyer || $isCatalogPage;

    $topInitials = $authUser ? mb_strtoupper(mb_substr($authUser->name, 0, 2)) : '';
    $unreadTopCount = 0;
    $cartTopCount = 0;
    if ($isBuyer) {
        $unreadTopCount = \App\Models\Notification::where('user_id', $authUser->id)->where('is_read', false)->count();
        $cartTopCount = \App\Models\Cart::where('user_id', $authUser->id)->first()?->items()->count() ?? 0;
    }
@endphp
<body class="min-h-screen bg-[#F4F7F7] font-sans text-tinta">
    <a href="#main" class="skip-link">Lewati ke konten utama</a>

    @if ($useTopNav)
        <div class="flex min-h-screen flex-col">
            {{-- Navbar atas: kiri merek dan halaman utama, kanan utilitas akun --}}
            <header class="sticky top-0 z-30 border-b border-[#D5DFDF] bg-white">
                <div class="mx-auto flex min-h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                    <div class="flex items-center gap-6">
                        <a href="{{ route('catalog.clearance') }}" class="flex min-h-11 items-center gap-2.5 rounded">
                            <span aria-hidden="true" class="flex size-9 items-center justify-center rounded-lg bg-brand-800 text-sm font-black text-white">PK</span>
                            <span class="text-lg font-extrabold text-tinta">PanganKita</span>
                        </a>

                        @if ($isGuest || $isBuyer)
                            <nav aria-label="Menu utama" class="hidden items-center gap-1 lg:flex">
                                <a href="{{ route('catalog.clearance') }}" @if (request()->is('katalog-clearance*')) aria-current="page" @endif class="nav-publik">Katalog Clearance</a>
                                @if ($isBuyer)
                                    <a href="{{ route('orders.index') }}" @if (request()->is('pesanan*')) aria-current="page" @endif class="nav-publik">Pesanan Saya</a>
                                @endif
                            </nav>
                        @endif
                    </div>

                    @if ($isBuyer)
                        <div class="hidden items-center gap-2.5 lg:flex">
                            <a href="{{ route('notifications.index') }}" class="tombol-netral px-3.5 text-sm">
                                <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                    <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                                </svg>
                                <span>Notifikasi</span>
                                @if ($unreadTopCount > 0)
                                    <span class="chip chip-kritis-padat angka" aria-label="{{ $unreadTopCount }} belum dibaca">{{ $unreadTopCount }}</span>
                                @endif
                            </a>
                            <a href="{{ route('cart.index') }}" class="tombol-garis px-4 text-sm">
                                <svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="9" cy="20" r="1.5"></circle>
                                    <circle cx="18" cy="20" r="1.5"></circle>
                                    <path d="M2.5 3h2.8l2.2 11.2a1.5 1.5 0 0 0 1.5 1.2h8.8a1.5 1.5 0 0 0 1.4-1.1L21 6.5H6.2"></path>
                                </svg>
                                <span>Keranjang</span>
                                @if ($cartTopCount > 0)
                                    <span class="chip chip-brand-padat angka" aria-label="{{ $cartTopCount }} item">{{ $cartTopCount }}</span>
                                @endif
                            </a>
                            <span aria-hidden="true" class="mx-1 h-6 w-px bg-[#D5DFDF]"></span>
                            <div class="flex items-center gap-2">
                                <span aria-hidden="true" class="flex size-8 items-center justify-center rounded-full bg-brand-50 text-xs font-extrabold text-brand-900">{{ $topInitials }}</span>
                                <span class="max-w-40 truncate text-sm font-bold text-tinta">{{ $authUser->name }}</span>
                            </div>
                            <form method="POST" action="/logout">
                                @csrf
                                <button type="submit" class="nav-publik text-sm">Keluar</button>
                            </form>
                        </div>
                    @elseif ($isStaff)
                        <div class="hidden items-center gap-2.5 lg:flex">
                            <a href="{{ route('dashboard') }}" class="tombol-utama px-5 text-sm">Kembali ke Panel</a>
                            <span aria-hidden="true" class="mx-1 h-6 w-px bg-[#D5DFDF]"></span>
                            <div class="flex items-center gap-2">
                                <span aria-hidden="true" class="flex size-8 items-center justify-center rounded-full bg-brand-50 text-xs font-extrabold text-brand-900">{{ $topInitials }}</span>
                                <span class="max-w-40 truncate text-sm font-bold text-tinta">{{ $authUser->name }}</span>
                            </div>
                            <form method="POST" action="/logout">
                                @csrf
                                <button type="submit" class="nav-publik text-sm">Keluar</button>
                            </form>
                        </div>
                    @else
                        <nav aria-label="Akun tamu" class="hidden items-center gap-2.5 lg:flex">
                            <a href="{{ route('merchant.register') }}" class="nav-publik">Daftarkan toko</a>
                            <a href="{{ route('buyer.register') }}" class="tombol-garis px-4 text-sm">Daftar pembeli</a>
                            <a href="{{ route('login') }}" class="tombol-utama px-5 text-sm">Masuk</a>
                        </nav>
                    @endif

                    <button type="button" data-drawer-toggle="#panel-drawer" aria-controls="panel-drawer" aria-expanded="false" class="tombol-netral px-4 text-sm lg:hidden">Menu</button>
                </div>
            </header>

            <div class="mx-auto w-full max-w-6xl flex-1">
                <div class="flex flex-wrap items-start justify-between gap-3 px-4 pt-6 sm:px-6">
                    <div class="min-w-0">
                        <h1 class="text-2xl font-extrabold leading-tight text-tinta">@yield('page-title')</h1>
                        <p class="text-sm text-redup">@yield('page-subtitle')</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @stack('header-actions')
                    </div>
                </div>
                <main id="main" tabindex="-1" class="px-4 py-6 sm:px-6">
                    @include('layouts.partials.flash')
                    @yield('content')
                </main>
            </div>
        </div>

        {{-- Laci navigasi ponsel dan tablet (navbar atas) --}}
        <div id="panel-drawer" class="app-drawer no-print" hidden>
            <div data-drawer-close class="absolute inset-0 bg-[#252D2D]/50"></div>
            <div role="dialog" aria-modal="true" aria-label="Menu utama" class="absolute inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col bg-white">
                <div class="flex h-16 items-center justify-between border-b border-[#D5DFDF] px-4">
                    <div class="flex items-center gap-2">
                        <span aria-hidden="true" class="flex size-9 items-center justify-center rounded-lg bg-brand-800 text-sm font-black text-white">PK</span>
                        <span class="text-base font-extrabold text-tinta">PanganKita</span>
                    </div>
                    <button type="button" data-drawer-close class="tombol-netral px-4 text-sm">Tutup</button>
                </div>
                <nav aria-label="Menu utama" class="flex-1 space-y-1 overflow-y-auto px-3 py-5">
                    <a href="{{ route('catalog.clearance') }}" @if (request()->is('katalog-clearance*')) aria-current="page" @endif class="nav-item">Katalog Clearance</a>
                    @if ($isBuyer)
                        <a href="{{ route('orders.index') }}" @if (request()->is('pesanan*')) aria-current="page" @endif class="nav-item">Pesanan Saya</a>
                        <a href="{{ route('cart.index') }}" @if (request()->is('keranjang*')) aria-current="page" @endif class="nav-item">
                            <span>Keranjang Belanja</span>
                            @if ($cartTopCount > 0)
                                <span class="chip chip-brand angka" aria-label="{{ $cartTopCount }} item">{{ $cartTopCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('notifications.index') }}" @if (request()->is('notifikasi*')) aria-current="page" @endif class="nav-item">
                            <span>Notifikasi</span>
                            @if ($unreadTopCount > 0)
                                <span class="chip chip-kritis-padat angka" aria-label="{{ $unreadTopCount }} belum dibaca">{{ $unreadTopCount }}</span>
                            @endif
                        </a>
                    @elseif ($isStaff)
                        <a href="{{ route('dashboard') }}" class="nav-item">Kembali ke Panel</a>
                    @else
                        <a href="{{ route('merchant.register') }}" class="nav-item">Daftarkan toko</a>
                        <a href="{{ route('buyer.register') }}" class="nav-item">Daftar pembeli</a>
                        <a href="{{ route('login') }}" class="nav-item">Masuk</a>
                    @endif
                </nav>
                @if ($authUser)
                    <div class="border-t border-[#D5DFDF] p-3">
                        <div class="flex items-center gap-3 px-3 py-2">
                            <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-extrabold text-brand-900">{{ $topInitials }}</span>
                            <div class="min-w-0 leading-tight">
                                <p class="truncate text-sm font-extrabold text-tinta">{{ $authUser->name }}</p>
                                <p class="truncate text-xs text-redup">{{ $roleLabel }}</p>
                            </div>
                        </div>
                        <form method="POST" action="/logout" class="mt-1">
                            @csrf
                            <button type="submit" class="nav-item w-full text-left text-sm">Keluar</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    @else
        <div class="flex min-h-screen">
            {{-- Sidebar desktop --}}
            <aside class="hidden w-64 shrink-0 flex-col border-r border-[#D5DFDF] bg-white lg:flex">
                <div class="flex h-16 items-center gap-2.5 border-b border-[#D5DFDF] px-5">
                    <span aria-hidden="true" class="flex size-9 items-center justify-center rounded-lg bg-brand-800 text-sm font-black text-white">PK</span>
                    <div class="leading-tight">
                        <div class="text-base font-extrabold text-tinta">PanganKita</div>
                        <div class="text-xs font-bold text-redup">Panel {{ $roleLabel }}</div>
                    </div>
                </div>
                @include('layouts.partials.nav')
            </aside>

            <div class="flex min-w-0 flex-1 flex-col">
                <header class="flex min-h-16 flex-wrap items-center gap-3 border-b border-[#D5DFDF] bg-white px-4 py-2.5 lg:px-6">
                    <button type="button" data-drawer-toggle="#panel-drawer" aria-controls="panel-drawer" aria-expanded="false" class="tombol-netral px-4 text-sm lg:hidden">Menu</button>
                    <div class="min-w-40 flex-1">
                        <h1 class="truncate text-xl font-extrabold leading-tight text-tinta">@yield('page-title')</h1>
                        <p class="truncate text-xs text-redup">@yield('page-subtitle')</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @stack('header-actions')
                    </div>
                </header>

                <main id="main" tabindex="-1" class="flex-1 px-4 py-6 lg:px-6">
                    @include('layouts.partials.flash')
                    @yield('content')
                </main>
            </div>
        </div>

        {{-- Laci navigasi ponsel dan tablet (sidebar) --}}
        <div id="panel-drawer" class="app-drawer no-print" hidden>
            <div data-drawer-close class="absolute inset-0 bg-[#252D2D]/50"></div>
            <div role="dialog" aria-modal="true" aria-label="{{ $navLabel }}" class="absolute inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col bg-white">
                <div class="flex h-16 items-center justify-between border-b border-[#D5DFDF] px-4">
                    <div class="flex items-center gap-2">
                        <span aria-hidden="true" class="flex size-9 items-center justify-center rounded-lg bg-brand-800 text-sm font-black text-white">PK</span>
                        <span class="text-base font-extrabold text-tinta">PanganKita</span>
                    </div>
                    <button type="button" data-drawer-close class="tombol-netral px-4 text-sm">Tutup</button>
                </div>
                @include('layouts.partials.nav')
            </div>
        </div>
    @endif
</body>
</html>
