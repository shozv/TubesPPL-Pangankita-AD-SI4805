{{-- Navigasi sidebar penjual dan admin. Dipakai di sidebar desktop dan di laci ponsel/tablet. --}}
@php
    $user = auth()->user();
    $link = 'nav-item';
    $groupTitle = 'px-3 pb-1.5 text-xs font-extrabold uppercase tracking-wider text-redup';
    $isActive = fn (string $pattern) => request()->is($pattern);
    $sellerLocked = $user->isMerchant() && ! $user->merchant?->isVerified();
    $unreadNavCount = $user->isAdmin() ? 0 : \App\Models\Notification::where('user_id', $user->id)->where('is_read', false)->count();
@endphp
<nav aria-label="{{ $navLabel }}" class="flex-1 space-y-5 overflow-y-auto px-3 py-5">
    @if ($user->isMerchant())
        <div>
            <p class="{{ $groupTitle }}">Operasional stok</p>
            <div class="space-y-1">
                <a href="{{ url('/dashboard') }}" @if ($isActive('dashboard')) aria-current="page" @endif class="{{ $link }}">Dashboard</a>
                @if ($sellerLocked)
                    @foreach (['Inventaris FEFO', 'Produk', 'Aturan Diskon'] as $lockedLabel)
                        <span class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm font-bold text-redup" aria-disabled="true">
                            {{ $lockedLabel }}
                            <span class="chip chip-netral">Terkunci</span>
                        </span>
                    @endforeach
                @else
                    <a href="{{ route('merchant.inventory.index') }}" @if ($isActive('merchant/inventaris*')) aria-current="page" @endif class="{{ $link }}">Inventaris FEFO</a>
                    <a href="{{ route('merchant.products.index') }}" @if ($isActive('merchant/produk*')) aria-current="page" @endif class="{{ $link }}">Produk</a>
                    <a href="{{ route('merchant.discount-rules.index') }}" @if ($isActive('merchant/aturan-diskon*')) aria-current="page" @endif class="{{ $link }}">Aturan Diskon</a>
                @endif
            </div>
        </div>
        <div>
            <p class="{{ $groupTitle }}">Pesanan dan laporan</p>
            <div class="space-y-1">
                @if ($sellerLocked)
                    @foreach (['Serah Terima QR/OTP', 'Laporan', 'Dampak Pangan'] as $lockedLabel)
                        <span class="flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm font-bold text-redup" aria-disabled="true">
                            {{ $lockedLabel }}
                            <span class="chip chip-netral">Terkunci</span>
                        </span>
                    @endforeach
                @else
                    <a href="{{ route('merchant.handover.index') }}" @if ($isActive('merchant/serah-terima*')) aria-current="page" @endif class="{{ $link }}">Serah Terima QR/OTP</a>
                @endif
                @include('layouts.partials.nav-notifications')
                @unless ($sellerLocked)
                    <a href="{{ route('merchant.reports.index') }}" @if ($isActive('merchant/laporan*')) aria-current="page" @endif class="{{ $link }}">Laporan</a>
                    <a href="{{ route('merchant.impact.index') }}" @if ($isActive('merchant/dampak*')) aria-current="page" @endif class="{{ $link }}">Dampak Pangan</a>
                @endunless
            </div>
        </div>
    @endif

    @if ($user->role === 'admin')
        <div>
            <p class="{{ $groupTitle }}">Moderasi dan laporan</p>
            <div class="space-y-1">
                <a href="{{ url('/dashboard') }}" @if ($isActive('dashboard')) aria-current="page" @endif class="{{ $link }}">Dashboard</a>
                @php
                    $pendingNavCount = \App\Models\Merchant::where('verification_status', \App\Models\Merchant::STATUS_PENDING)->count();
                    $openDisputeNavCount = \App\Models\Dispute::open()->count();
                @endphp
                <a href="{{ route('admin.merchants.index') }}" @if ($isActive('admin/verifikasi-merchant*')) aria-current="page" @endif class="{{ $link }}">
                    <span>Verifikasi Merchant</span>
                    @if ($pendingNavCount > 0)
                        <span class="chip chip-peringatan-padat angka" aria-label="{{ $pendingNavCount }} menunggu">{{ $pendingNavCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.disputes.index') }}" @if ($isActive('admin/dispute*')) aria-current="page" @endif class="{{ $link }}">
                    <span>Moderasi Dispute</span>
                    @if ($openDisputeNavCount > 0)
                        <span class="chip chip-kritis-padat angka" aria-label="{{ $openDisputeNavCount }} dispute terbuka">{{ $openDisputeNavCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.impact.index') }}" @if ($isActive('admin/metrik-lingkungan*')) aria-current="page" @endif class="{{ $link }}">Metrik Lingkungan</a>
            </div>
        </div>
    @endif

    <div>
        <p class="{{ $groupTitle }}">Katalog publik</p>
        <div class="space-y-1">
            <a href="{{ route('catalog.clearance') }}" @if ($isActive('katalog-clearance*')) aria-current="page" @endif class="{{ $link }}">Lihat Katalog</a>
        </div>
    </div>
</nav>

<div class="border-t border-[#D5DFDF] p-3">
    <div class="flex items-center gap-3 px-3 py-2">
        <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-50 text-xs font-extrabold text-brand-900">
            {{ mb_strtoupper(mb_substr($user->name, 0, 2)) }}
        </span>
        <div class="min-w-0 leading-tight">
            <div class="truncate text-sm font-extrabold text-tinta">{{ $user->name }}</div>
            <div class="truncate text-xs text-redup">{{ $roleLabel }}</div>
        </div>
    </div>
    <form method="POST" action="/logout" class="mt-1">
        @csrf
        <button type="submit" class="nav-item w-full text-left text-sm">Keluar</button>
    </form>
</div>
