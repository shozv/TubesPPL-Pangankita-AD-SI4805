{{-- Pesan status dan galat dari session, dipakai semua mode layout. --}}
@if (session('status'))
    <div class="mb-4 flex items-start gap-3 rounded-lg border border-brand-800 bg-brand-50 px-4 py-3 text-sm text-tinta" role="status">
        <span class="font-extrabold text-brand-900">Berhasil.</span>
        <span>{{ session('status') }}</span>
    </div>
@endif
@if (session('error'))
    <div class="mb-4 flex items-start gap-3 rounded-lg border border-rose-500 bg-rose-100 px-4 py-3 text-sm text-tinta" role="alert">
        <span class="font-extrabold text-rose-800">Gagal.</span>
        <span>{{ session('error') }}</span>
    </div>
@endif
