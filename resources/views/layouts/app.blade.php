<!DOCTYPE html>
<html lang="id">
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
    $roleLabel = match (auth()->user()?->role) {
        'admin' => 'Admin',
        'merchant' => 'Penjual',
        default => 'Pembeli',
    };
    $navLabel = 'Navigasi panel ' . strtolower($roleLabel);
@endphp
<body class="min-h-screen bg-slate-50 text-slate-800">
    <a href="#main" class="skip-link">Lewati ke konten utama</a>
    @if ($isGuest)
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4">
                <a href="{{ route('catalog.clearance') }}" class="flex items-center gap-2">
                    <span aria-hidden="true" class="flex size-9 items-center justify-center rounded-lg bg-emerald-700 text-sm font-bold text-white">PK</span>
                    <span class="text-lg font-semibold text-slate-900">PanganKita</span>
                </a>
                <nav aria-label="Akun" class="flex items-center gap-2">
                    <a href="{{ route('merchant.register') }}" class="hidden rounded-md px-3 py-2 text-sm font-medium text-slate-700 hover:text-slate-900 sm:inline-flex">Daftar merchant</a>
                    <a href="{{ route('login') }}" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Masuk</a>
                </nav>
            </div>
        </header>
        <div class="mx-auto max-w-6xl">
            <div class="px-4 pt-6">
                <h1 class="title-display text-2xl leading-tight">@yield('page-title')</h1>
                <p class="text-sm text-slate-600">@yield('page-subtitle')</p>
            </div>
            <main id="main" tabindex="-1" class="px-4 py-6">
                @if (session('status'))
                    <div class="mb-4 border-l-4 border-emerald-700 bg-white px-4 py-3 text-sm text-slate-800" role="status">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div class="mb-4 border-l-4 border-rose-600 bg-white px-4 py-3 text-sm text-slate-800" role="alert">{{ session('error') }}</div>
                @endif
                @yield('content')
            </main>
        </div>
    @else
    <div class="flex min-h-screen">
        {{-- Sidebar desktop --}}
        <aside class="hidden w-64 shrink-0 flex-col border-r border-slate-200 bg-white lg:flex">
            <div class="flex h-16 items-center gap-2 border-b border-slate-200 px-5">
                <span aria-hidden="true" class="flex size-9 items-center justify-center rounded-lg bg-emerald-700 text-sm font-bold text-white">PK</span>
                <div class="leading-tight">
                    <div class="text-base font-semibold text-slate-900">PanganKita</div>
                    <div class="text-xs text-slate-600">Panel {{ $roleLabel }}</div>
                </div>
            </div>
            @include('layouts.partials.nav')
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex min-h-16 flex-wrap items-center gap-3 border-b border-slate-200 bg-white px-4 py-2 lg:px-6">
                <button type="button" data-drawer-toggle="#panel-drawer" aria-controls="panel-drawer" aria-expanded="false"
                        class="rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 lg:hidden">Menu</button>
                <div class="min-w-40 flex-1">
                    <h1 class="title-display truncate text-xl leading-tight">@yield('page-title')</h1>
                    <p class="truncate text-xs text-slate-600">@yield('page-subtitle')</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @stack('header-actions')
                </div>
            </header>

            <main id="main" tabindex="-1" class="flex-1 px-4 py-6 lg:px-6">
                @if (session('status'))
                    <div class="mb-4 flex items-start gap-3 border-l-4 border-emerald-700 bg-white px-4 py-3 text-sm text-slate-800" role="status">
                        <span class="font-semibold text-emerald-800">Berhasil.</span>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif
                @if (session('error'))
                    <div class="mb-4 flex items-start gap-3 border-l-4 border-rose-600 bg-white px-4 py-3 text-sm text-slate-800" role="alert">
                        <span class="font-semibold text-rose-700">Gagal.</span>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Laci navigasi ponsel dan tablet --}}
    <div id="panel-drawer" class="app-drawer no-print" hidden>
        <div data-drawer-close class="absolute inset-0 bg-slate-900/40"></div>
        <div role="dialog" aria-modal="true" aria-label="{{ $navLabel }}" class="absolute inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col bg-white">
            <div class="flex h-16 items-center justify-between border-b border-slate-200 px-4">
                <div class="flex items-center gap-2">
                    <span aria-hidden="true" class="flex size-9 items-center justify-center rounded-lg bg-emerald-700 text-sm font-bold text-white">PK</span>
                    <span class="text-base font-semibold text-slate-900">PanganKita</span>
                </div>
                <button type="button" data-drawer-close class="rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Tutup</button>
            </div>
            @include('layouts.partials.nav')
        </div>
    </div>
    @endif
</body>
</html>
