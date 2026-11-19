<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'PanganKita')</title>
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <style>
        :root { color-scheme: light; }
        html { -webkit-text-size-adjust: 100%; }
        body { font-family: "Inter", ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; }
        :focus-visible { outline: 2px solid #047857; outline-offset: 2px; border-radius: 0.25rem; }
        .skip-link { position: absolute; left: -9999px; top: 0; z-index: 50; }
        .skip-link:focus-visible { left: 1rem; top: 1rem; padding: 0.5rem 1rem; border-radius: 0.5rem; background-color: #047857; color: #fff; font-size: 0.875rem; font-weight: 600; }
        .status-chip { display: inline-flex; align-items: center; gap: 0.25rem; border-radius: 9999px; padding: 0.125rem 0.625rem; font-size: 0.75rem; font-weight: 600; line-height: 1.5; white-space: nowrap; }
        .table-scroll { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .min-w-batch { min-width: 900px; }
        .min-w-mini { min-width: 560px; }
        @media print { .no-print { display: none !important; } }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.01ms !important; animation-iteration-count: 1 !important; transition-duration: 0.01ms !important; scroll-behavior: auto !important; }
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <a href="#main" class="skip-link">Lewati ke konten utama</a>
    <div class="flex min-h-screen">
        {{-- Sidebar --}}
        <aside class="hidden w-64 shrink-0 flex-col border-r border-slate-200 bg-white lg:flex">
            {{-- Logo --}}
            <div class="flex h-16 items-center gap-2 border-b border-slate-200 px-5">
                <span aria-hidden="true" class="flex size-9 items-center justify-center rounded-lg bg-emerald-700 text-sm font-bold text-white">PK</span>
                <div class="leading-tight">
                    <div class="text-base font-semibold text-slate-900">PanganKita</div>
                    <div class="text-xs text-slate-500">
                        @auth
                            @if(auth()->user()->role === 'admin') Panel Admin
                            @elseif(auth()->user()->isMerchant()) Panel Penjual
                            @else Pengguna
                            @endif
                        @else
                            Tamu
                        @endauth
                    </div>
                </div>
            </div>

            {{-- Navigation --}}
            <nav aria-label="Navigasi panel" class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
                @auth
                    @if(auth()->user()->isMerchant())
                    <div>
                        <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Penjual</p>
                        <div class="space-y-1" role="group" aria-label="Menu Penjual">
                            <a href="{{ url('/dashboard') }}" class="block rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-slate-100 hover:text-slate-900 {{ request()->is('dashboard') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600' }}">Dashboard</a>
                            <a href="{{ route('merchant.inventory.index') }}" class="block rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-slate-100 hover:text-slate-900 {{ request()->is('merchant/inventaris*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600' }}">Inventaris FEFO</a>
                            <a href="{{ route('merchant.products.index') }}" class="block rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-slate-100 hover:text-slate-900 {{ request()->is('merchant/produk*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600' }}">Produk</a>
                            <a href="{{ route('merchant.discount-rules.index') }}" class="block rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-slate-100 hover:text-slate-900 {{ request()->is('merchant/aturan-diskon*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600' }}">Aturan Diskon</a>
                            @php $unreadSidebarCount = \App\Models\Notification::where('user_id', auth()->id())->where('is_read', false)->count(); @endphp
                            <a href="{{ route('notifications.index') }}" class="flex items-center justify-between rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-slate-100 hover:text-slate-900 {{ request()->is('notifikasi*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600' }}">
                                <span>Notifikasi</span>
                                @if($unreadSidebarCount > 0)
                                    <span class="status-chip bg-rose-600 text-white" aria-label="{{ $unreadSidebarCount }} belum dibaca">{{ $unreadSidebarCount }}</span>
                                @endif
                            </a>
                        </div>
                    </div>
                    @endif

                    @if(auth()->user()->role === 'admin')
                    <div>
                        <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Admin</p>
                        <div class="space-y-1" role="group" aria-label="Menu Admin">
                            <a href="{{ url('/dashboard') }}" class="block rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-slate-100 hover:text-slate-900 {{ request()->is('dashboard') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600' }}">Dashboard</a>
                            @php $pendingMerchants = \App\Models\Merchant::where('verification_status', \App\Models\Merchant::STATUS_PENDING)->count(); @endphp
                            <a href="{{ route('admin.merchants.index') }}" class="flex items-center justify-between rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-slate-100 hover:text-slate-900 {{ request()->is('admin/verifikasi-merchant*') ? 'bg-emerald-50 text-emerald-700' : 'text-slate-600' }}">
                                <span>Verifikasi Merchant</span>
                                @if($pendingMerchants > 0)
                                    <span class="status-chip bg-amber-100 text-amber-800" aria-label="{{ $pendingMerchants }} menunggu">{{ $pendingMerchants }}</span>
                                @endif
                            </a>
                        </div>
                    </div>
                    @endif
                @endauth

                {{-- PBI-05: Menu Akses Katalog Clearance Publik --}}
                <div>
                    <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Katalog Publik</p>
                    <div class="space-y-1" role="group" aria-label="Menu Belanja">
                        <a href="{{ route('catalog.clearance') }}" class="flex items-center justify-between rounded-md px-3 py-2 text-sm font-medium transition-colors hover:bg-slate-100 hover:text-slate-900 {{ request()->is('katalog-clearance*') ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600' }}">
                            <span>🌾 Pangan Clearance</span>
                            <span class="status-chip bg-rose-100 text-rose-700 text-[10px]">Diskon</span>
                        </a>
                    </div>
                </div>
            </nav>

            {{-- User info --}}
            <div class="border-t border-slate-200 p-3">
                @auth
                    <div class="flex items-center gap-3 rounded-lg px-3 py-2">
                        <span aria-hidden="true" class="flex size-9 items-center justify-center rounded-full bg-slate-200 text-xs font-semibold text-slate-700">
                            {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                        </span>
                        <div class="min-w-0 leading-tight">
                            <div class="truncate text-sm font-medium text-slate-800">{{ auth()->user()->name }}</div>
                            <div class="truncate text-xs text-slate-500">{{ auth()->user()->role }}</div>
                        </div>
                    </div>
                    <form method="POST" action="/logout" class="mt-1 px-3">
                        @csrf
                        <button type="submit" class="text-xs font-medium text-slate-500 hover:text-slate-700 hover:underline">Keluar</button>
                    </form>
                @else
                    <div class="px-3 py-2">
                        <a href="{{ route('login') }}" class="block w-full text-center rounded-md bg-emerald-700 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Masuk</a>
                    </div>
                @endauth
            </div>
        </aside>

        {{-- Main content area --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Top header bar --}}
            <header class="flex h-16 items-center gap-3 border-b border-slate-200 bg-white px-4 lg:px-6">
                <span class="flex size-9 items-center justify-center rounded-lg bg-emerald-700 text-sm font-bold text-white lg:hidden">PK</span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900">@yield('page-title')</p>
                    <p class="truncate text-xs text-slate-500">@yield('page-subtitle')</p>
                </div>
                <div class="ml-auto flex items-center gap-2">
                    @stack('header-actions')
                </div>
            </header>

            {{-- Page content --}}
            <main id="main" tabindex="-1" class="flex-1 px-4 py-6 lg:px-6">
                @if (session('status'))
                    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
                @endif
                @if (session('error'))
                    <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
