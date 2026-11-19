@extends('layouts.app')

@section('title', 'Verifikasi Merchant | PanganKita')
@section('page-title', 'Verifikasi Merchant')
@section('page-subtitle', $counts['pending'] . ' pengajuan menunggu tinjauan')

@section('content')
    @php
        $statusChip = [
            'pending' => ['bg-amber-100 text-amber-800', 'Menunggu verifikasi'],
            'verified' => ['bg-emerald-100 text-emerald-800', 'Terverifikasi'],
            'rejected' => ['bg-rose-100 text-rose-700', 'Ditolak'],
        ];
        $tabs = [
            'pending' => 'Menunggu verifikasi',
            'verified' => 'Terverifikasi',
            'rejected' => 'Ditolak',
        ];
    @endphp

    <nav aria-label="Filter status pengajuan" class="tab-strip">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.merchants.index', ['status' => $key]) }}" @if ($status === $key) aria-current="page" @endif>
                {{ $label }}
                <span class="status-chip {{ $status === $key ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="layout-verify mt-6 grid gap-6">
        <section class="h-fit rounded-xl border border-slate-200 bg-white" aria-labelledby="judul-antrean">
            <h2 id="judul-antrean" class="sr-only">Daftar pengajuan {{ strtolower($tabs[$status]) }}</h2>
            <form method="GET" action="{{ route('admin.merchants.index') }}" class="flex gap-2 border-b border-slate-200 p-4" role="search">
                <input type="hidden" name="status" value="{{ $status }}">
                <label for="q" class="sr-only">Cari nama toko atau kota</label>
                <input id="q" type="search" name="q" value="{{ $keyword }}" placeholder="Cari nama toko atau kota"
                       class="min-w-0 flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-700">
                <button type="submit" class="shrink-0 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Cari</button>
            </form>

            <ul class="divide-y divide-slate-200">
                @forelse ($merchants as $merchant)
                    @php $isSelected = $selected && $selected->id === $merchant->id; @endphp
                    <li>
                        <a href="{{ route('admin.merchants.index', ['status' => $status, 'q' => $keyword ?: null, 'merchant' => $merchant->id]) }}"
                           @if ($isSelected) aria-current="true" @endif
                           @class(['block px-4 py-3 hover:bg-slate-50', 'bg-slate-50 shadow-[inset_3px_0_0_#047857]' => $isSelected])>
                            <p class="font-medium text-slate-900">{{ $merchant->store_name }}</p>
                            <p class="text-xs text-slate-600">{{ $merchant->city }} · diajukan {{ $merchant->created_at->translatedFormat('d M Y') }}</p>
                            <span class="status-chip mt-1 {{ $statusChip[$merchant->verification_status][0] }}">{{ $statusChip[$merchant->verification_status][1] }}</span>
                        </a>
                    </li>
                @empty
                    <li class="px-4 py-10 text-center text-sm text-slate-600">
                        @if ($keyword !== '')
                            <p class="font-medium text-slate-800">Tidak ada merchant yang cocok.</p>
                            <a href="{{ route('admin.merchants.index', ['status' => $status]) }}" class="mt-2 inline-flex font-medium text-emerald-700 hover:underline">Hapus pencarian</a>
                        @else
                            <p class="font-medium text-slate-800">Tidak ada pengajuan di status ini.</p>
                        @endif
                    </li>
                @endforelse
            </ul>
        </section>

        <section class="min-w-0 space-y-4" aria-label="Detail pengajuan">
            @if ($selected)
                @php [$chipClass, $chipLabel] = $statusChip[$selected->verification_status]; @endphp

                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="title-display text-2xl">{{ $selected->store_name }}</h2>
                            <p class="mt-1 break-words text-sm text-slate-600">{{ collect([$selected->user->name, $selected->user->email, $selected->phone ?? $selected->user->phone])->filter()->implode(' · ') }}</p>
                        </div>
                        <span class="status-chip {{ $chipClass }}">{{ $chipLabel }}</span>
                    </div>

                    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-slate-600">Alamat</dt>
                            <dd class="text-slate-900">{{ $selected->address }}, {{ $selected->district }}, {{ $selected->city }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-600">Kategori usaha</dt>
                            <dd class="text-slate-900">{{ $selected->business_category ?? 'Tidak diisi' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-600">Koordinat</dt>
                            <dd class="text-slate-900">
                                @if ($selected->latitude !== null && $selected->longitude !== null)
                                    <span class="font-mono text-xs">{{ $selected->latitude }}, {{ $selected->longitude }}</span>
                                    <a href="https://www.openstreetmap.org/?mlat={{ $selected->latitude }}&amp;mlon={{ $selected->longitude }}#map=17/{{ $selected->latitude }}/{{ $selected->longitude }}"
                                       target="_blank" rel="noopener noreferrer"
                                       class="ml-2 text-sm font-medium text-emerald-700 hover:underline">Lihat di peta<span class="sr-only"> (tab baru)</span></a>
                                @else
                                    <span class="text-amber-800">Belum diisi</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-slate-600">Jam operasional</dt>
                            <dd class="text-slate-900">{{ $selected->operating_hours ?? 'Tidak diisi' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-600">Diajukan</dt>
                            <dd class="text-slate-900">{{ $selected->created_at->translatedFormat('d F Y, H:i') }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h3 class="text-sm font-semibold text-slate-900">Dokumen legalitas</h3>
                    <div class="mt-3 space-y-2">
                        @foreach ([['legal', 'Dokumen legalitas (NIB/SIUP/izin)', $selected->legal_doc_path], ['photo', 'Foto toko tampak depan', $selected->store_photo_path]] as [$type, $label, $path])
                            @php $ext = $path ? strtoupper(pathinfo($path, PATHINFO_EXTENSION)) : null; @endphp
                            <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span aria-hidden="true" class="flex size-10 shrink-0 items-center justify-center rounded text-xs font-bold {{ $ext === 'PDF' ? 'bg-rose-100 text-rose-700' : ($ext ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-600') }}">{{ $ext ?? 'NA' }}</span>
                                    <p class="truncate text-sm font-medium text-slate-900">{{ $label }}</p>
                                </div>
                                @if ($path)
                                    <a href="{{ route('admin.merchants.document', [$selected, $type]) }}" target="_blank" rel="noopener noreferrer"
                                       class="tap-target shrink-0 text-sm font-semibold text-emerald-700 hover:underline">Buka<span class="sr-only"> {{ $label }} (tab baru)</span></a>
                                @else
                                    <span class="shrink-0 text-sm text-slate-600">Belum diunggah</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h3 class="text-sm font-semibold text-slate-900">Keputusan</h3>

                    @if ($selected->isPending())
                        <form method="POST" action="{{ route('admin.merchants.approve', $selected) }}">
                            @csrf
                            <label class="mt-3 block text-sm font-medium text-slate-700" for="rejection_reason">Catatan penolakan <span class="font-normal text-slate-600">(wajib bila menolak, minimal 10 karakter)</span></label>
                            <textarea id="rejection_reason" name="rejection_reason" rows="3" maxlength="500"
                                      @error('rejection_reason') aria-invalid="true" aria-describedby="rejection_reason-error" @enderror
                                      class="mt-1 w-full rounded-md border px-3 py-2 text-sm focus:border-emerald-700 {{ $errors->has('rejection_reason') ? 'border-rose-500' : 'border-slate-300' }}"
                                      placeholder="mis. dokumen NIB tidak terbaca jelas">{{ old('rejection_reason') }}</textarea>
                            @error('rejection_reason') <p id="rejection_reason-error" class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p> @enderror

                            <div class="mt-4 flex flex-wrap gap-2">
                                <button type="submit"
                                        data-confirm="Setujui {{ $selected->store_name }}?"
                                        data-confirm-body="Status berubah menjadi verified dan merchant dapat mulai menjual. Merchant menerima notifikasi."
                                        data-confirm-label="Setujui"
                                        class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Setujui dan verifikasi</button>
                                <button type="submit" formaction="{{ route('admin.merchants.reject', $selected) }}"
                                        data-require="#rejection_reason" data-require-min="10"
                                        data-require-message="Tulis alasan penolakan minimal 10 karakter."
                                        data-confirm="Tolak pengajuan {{ $selected->store_name }}?"
                                        data-confirm-body="Status berubah menjadi rejected. Alasan dikirim ke merchant sebagai notifikasi."
                                        data-confirm-label="Tolak pengajuan" data-confirm-tone="danger"
                                        class="rounded-md border border-rose-300 bg-white px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Tolak pengajuan</button>
                            </div>
                            <p class="mt-3 text-xs text-slate-600">Merchant hanya dapat menjual setelah status menjadi <span class="font-semibold text-slate-800">verified</span>.</p>
                        </form>
                    @else
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="flex justify-between gap-4"><dt class="text-slate-600">Keputusan oleh</dt><dd class="text-slate-900">{{ $selected->verifier?->name ?? 'Tidak tercatat' }}</dd></div>
                            @if ($selected->isVerified())
                                <div class="flex justify-between gap-4"><dt class="text-slate-600">Diverifikasi pada</dt><dd class="text-slate-900">{{ $selected->verified_at?->translatedFormat('d M Y, H:i') ?? 'Tidak tercatat' }}</dd></div>
                            @else
                                <div><dt class="text-slate-600">Alasan penolakan</dt><dd class="mt-1 border-l-4 border-rose-600 bg-white px-3 py-2 text-slate-800">{{ $selected->rejection_reason }}</dd></div>
                            @endif
                        </dl>
                    @endif
                </div>
            @else
                <div class="rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-600">
                    <p class="font-medium text-slate-800">Tidak ada pengajuan untuk ditampilkan.</p>
                    <p class="mt-1">Pilih status lain di atas.</p>
                </div>
            @endif
        </section>
    </div>
@endsection
