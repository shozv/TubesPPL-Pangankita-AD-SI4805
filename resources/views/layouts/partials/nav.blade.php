{{-- Navigasi panel. Dipakai di sidebar desktop dan di laci ponsel/tablet. --}}
@php
    $user = auth()->user();
    $link = 'nav-link flex items-center justify-between gap-2 rounded-md px-3 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900';
    $isActive = fn (string $pattern) => request()->is($pattern);
    $sellerLocked = $user->isMerchant() && ! $user->merchant?->isVerified();
    $unreadNavCount = $user->isAdmin() ? 0 : \App\Models\Notification::where('user_id', $user->id)->where('is_read', false)->count();
@endphp
<nav aria-label="{{ $navLabel }}" class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
    @if ($user->isMerchant())
        <div>
            <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wide text-slate-600">Penjual</p>
            <div class="space-y-1">
                <a href="{{ url('/dashboard') }}" @class([$link, 'active' => $isActive('dashboard')]) @if ($isActive('dashboard')) aria-current="page" @endif>Dashboard</a>
                @if ($sellerLocked)
                    @foreach (['Inventaris FEFO', 'Produk', 'Aturan Diskon', 'Serah Terima QR/OTP', 'Laporan', 'Dampak Pangan'] as $lockedLabel)
                        <span class="flex items-center justify-between gap-2 rounded-md px-3 py-2 text-sm font-medium text-slate-500" aria-disabled="true">
                            {{ $lockedLabel }}
                            <span class="status-chip bg-slate-100 text-slate-600">Terkunci</span>
                        </span>
                    @endforeach
                @else
                    <a href="{{ route('merchant.inventory.index') }}" @class([$link, 'active' => $isActive('merchant/inventaris*')]) @if ($isActive('merchant/inventaris*')) aria-current="page" @endif>Inventaris FEFO</a>
                    <a href="{{ route('merchant.products.index') }}" @class([$link, 'active' => $isActive('merchant/produk*')]) @if ($isActive('merchant/produk*')) aria-current="page" @endif>Produk</a>
                    <a href="{{ route('merchant.discount-rules.index') }}" @class([$link, 'active' => $isActive('merchant/aturan-diskon*')]) @if ($isActive('merchant/aturan-diskon*')) aria-current="page" @endif>Aturan Diskon</a>
                    <a href="{{ route('merchant.handover.index') }}" @class([$link, 'active' => $isActive('merchant/serah-terima*')]) @if ($isActive('merchant/serah-terima*')) aria-current="page" @endif>Serah Terima QR/OTP</a>
                    <a href="{{ route('merchant.reports.index') }}" @class([$link, 'active' => $isActive('merchant/laporan*')]) @if ($isActive('merchant/laporan*')) aria-current="page" @endif>Laporan</a>
                    <a href="{{ route('merchant.impact.index') }}" @class([$link, 'active' => $isActive('merchant/dampak*')]) @if ($isActive('merchant/dampak*')) aria-current="page" @endif>Dampak Pangan</a>
                @endif
                @include('layouts.partials.nav-notifications')
            </div>
        </div>
    @endif

    @if ($user->role === 'admin')
        <div>
            <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wide text-slate-600">Admin</p>
            <div class="space-y-1">
                <a href="{{ url('/dashboard') }}" @class([$link, 'active' => $isActive('dashboard')]) @if ($isActive('dashboard')) aria-current="page" @endif>Dashboard</a>
                @php
                    $pendingNavCount = \App\Models\Merchant::where('verification_status', \App\Models\Merchant::STATUS_PENDING)->count();
                    $openDisputeNavCount = \App\Models\Dispute::open()->count();
                @endphp
                <a href="{{ route('admin.merchants.index') }}" @class([$link, 'active' => $isActive('admin/verifikasi-merchant*')]) @if ($isActive('admin/verifikasi-merchant*')) aria-current="page" @endif>
                    <span>Verifikasi Merchant</span>
                    @if ($pendingNavCount > 0)
                        <span class="status-chip bg-amber-100 text-amber-800" aria-label="{{ $pendingNavCount }} menunggu">{{ $pendingNavCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.disputes.index') }}" @class([$link, 'active' => $isActive('admin/dispute*')]) @if ($isActive('admin/dispute*')) aria-current="page" @endif>
                    <span>Moderasi Dispute</span>
                    @if ($openDisputeNavCount > 0)
                        <span class="status-chip bg-rose-100 text-rose-700" aria-label="{{ $openDisputeNavCount }} dispute terbuka">{{ $openDisputeNavCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.impact.index') }}" @class([$link, 'active' => $isActive('admin/metrik-lingkungan*')]) @if ($isActive('admin/metrik-lingkungan*')) aria-current="page" @endif>Metrik Lingkungan</a>
            </div>
        </div>
    @endif

    @if ($user->role === 'buyer')
        <div>
            <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wide text-slate-600">Pembeli</p>
            <div class="space-y-1">
                <a href="{{ route('catalog.clearance') }}" @class([$link, 'active' => $isActive('katalog-clearance*')]) @if ($isActive('katalog-clearance*')) aria-current="page" @endif>Pangan Clearance</a>
                <a href="{{ route('cart.index') }}" @class([$link, 'active' => $isActive('keranjang*')]) @if ($isActive('keranjang*')) aria-current="page" @endif>
                    <span>Keranjang Belanja</span>
                    @php
                        $cartCount = \App\Models\Cart::where('user_id', $user->id)->first()?->items()->count() ?? 0;
                    @endphp
                    @if ($cartCount > 0)
                        <span class="status-chip bg-emerald-100 text-emerald-800" aria-label="{{ $cartCount }} item">{{ $cartCount }}</span>
                    @endif
                </a>
                <a href="{{ route('orders.index') }}" @class([$link, 'active' => $isActive('pesanan*')]) @if ($isActive('pesanan*')) aria-current="page" @endif>Pesanan Saya</a>
                @include('layouts.partials.nav-notifications')
            </div>
        </div>
    @endif

    @if ($user->role !== 'buyer')
    <div>
        <p class="px-3 pb-2 text-xs font-semibold uppercase tracking-wide text-slate-600">Katalog publik</p>
        <div class="space-y-1">
            <a href="{{ route('catalog.clearance') }}" @class([$link, 'active' => $isActive('katalog-clearance*')]) @if ($isActive('katalog-clearance*')) aria-current="page" @endif>Pangan Clearance</a>
        </div>
    </div>
    @endif
</nav>

<div class="border-t border-slate-200 p-3">
    <div class="flex items-center gap-3 px-3 py-2">
        <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-full bg-slate-200 text-xs font-semibold text-slate-700">
            {{ mb_strtoupper(mb_substr($user->name, 0, 2)) }}
        </span>
        <div class="min-w-0 leading-tight">
            <div class="truncate text-sm font-medium text-slate-800">{{ $user->name }}</div>
            <div class="truncate text-xs text-slate-600">{{ $roleLabel }}</div>
        </div>
    </div>
    <form method="POST" action="/logout" class="mt-1">
        @csrf
        <button type="submit" class="w-full rounded-md px-3 py-2 text-left text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900">Keluar</button>
    </form>
</div>
