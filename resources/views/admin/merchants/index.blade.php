@extends('layouts.app')

@section('title', 'Verifikasi Merchant — PanganKita')
@section('page-title', 'Verifikasi Merchant')
@section('page-subtitle', $counts['pending'].' pengajuan menunggu tinjauan')

@section('content')
    @php
        $statusChip = [
            'pending' => ['bg-amber-100 text-amber-800', 'Pending'],
            'verified' => ['bg-emerald-100 text-emerald-700', 'Terverifikasi'],
            'rejected' => ['bg-rose-100 text-rose-700', 'Ditolak'],
        ];
        $tabs = [
            'pending' => ['Menunggu verifikasi', 'border-amber-200', 'text-amber-700'],
            'verified' => ['Terverifikasi', 'border-emerald-200', 'text-emerald-700'],
            'rejected' => ['Ditolak', 'border-rose-200', 'text-rose-600'],
        ];
    @endphp

    <section class="grid gap-4 sm:grid-cols-3">
        @foreach ($tabs as $key => [$label, $border, $text])
            <a href="{{ route('admin.merchants.index', ['status' => $key]) }}"
               @if ($status === $key) aria-current="true" @endif
               class="rounded-xl border bg-white p-5 transition hover:shadow-sm {{ $border }} {{ $status === $key ? 'ring-2 ring-emerald-600' : '' }}">
                <p class="text-xs uppercase tracking-wide {{ $text }}">{{ $label }}</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $counts[$key] }}</p>
            </a>
        @endforeach
    </section>

    <div class="mt-6 grid gap-6 xl:grid-cols-[340px_1fr]">
        {{-- Daftar merchant --}}
        <section class="rounded-xl border border-slate-200 bg-white">
            <form method="GET" action="{{ route('admin.merchants.index') }}" class="border-b border-slate-100 p-4">
                <input type="hidden" name="status" value="{{ $status }}">
                <label for="q" class="sr-only">Cari nama toko atau kota</label>
                <input id="q" type="search" name="q" value="{{ $keyword }}" placeholder="Cari nama toko atau kota"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
            </form>

            <ul class="divide-y divide-slate-100">
                @forelse ($merchants as $merchant)
                    @php $isSelected = $selected && $selected->id === $merchant->id; @endphp
                    <li class="{{ $isSelected ? 'border-l-4 border-emerald-600 bg-emerald-50/50' : '' }}">
                        <a href="{{ route('admin.merchants.index', ['status' => $status, 'q' => $keyword ?: null, 'merchant' => $merchant->id]) }}"
                           @if ($isSelected) aria-current="true" @endif
                           class="block px-4 py-3 hover:bg-slate-50">
                            <p class="font-medium text-slate-900">{{ $merchant->store_name }}</p>
                            <p class="text-xs text-slate-500">{{ $merchant->city }} · diajukan {{ $merchant->created_at->format('d M Y') }}</p>
                            <span class="status-chip mt-1 {{ $statusChip[$merchant->verification_status][0] }}">{{ $statusChip[$merchant->verification_status][1] }}</span>
                        </a>
                    </li>
                @empty
                    <li class="px-4 py-8 text-center text-sm text-slate-500">
                        {{ $keyword !== '' ? 'Tidak ada merchant yang cocok.' : 'Tidak ada pengajuan di status ini.' }}
                    </li>
                @endforelse
            </ul>
        </section>

        {{-- Detail + keputusan --}}
        <section class="space-y-4">
            @if ($selected)
                @php [$chipClass, $chipLabel] = $statusChip[$selected->verification_status]; @endphp

                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">{{ $selected->store_name }}</h2>
                            <p class="text-sm text-slate-600">{{ $selected->user->name }} · {{ $selected->user->email }} · {{ $selected->phone ?? $selected->user->phone }}</p>
                        </div>
                        <span class="status-chip {{ $chipClass }}">{{ $chipLabel }}</span>
                    </div>

                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-slate-500">Alamat</dt>
                            <dd class="text-slate-900">{{ $selected->address }}, {{ $selected->district }}, {{ $selected->city }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Kategori usaha</dt>
                            <dd class="text-slate-900">{{ $selected->business_category ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Koordinat</dt>
                            <dd class="text-slate-900">
                                @if ($selected->latitude !== null && $selected->longitude !== null)
                                    <span class="font-mono text-xs">{{ $selected->latitude }}, {{ $selected->longitude }}</span>
                                    <a href="https://www.openstreetmap.org/?mlat={{ $selected->latitude }}&amp;mlon={{ $selected->longitude }}#map=17/{{ $selected->latitude }}/{{ $selected->longitude }}"
                                       target="_blank" rel="noopener noreferrer"
                                       class="ml-2 text-xs font-semibold text-emerald-700 hover:underline">Lihat di peta</a>
                                @else
                                    <span class="text-amber-800">Belum diisi</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-slate-500">Jam operasional</dt>
                            <dd class="text-slate-900">{{ $selected->operating_hours ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h3 class="text-sm font-semibold text-slate-900">Dokumen legalitas</h3>
                    <div class="mt-3 space-y-2">
                        @foreach ([['legal', 'Dokumen legalitas (NIB/SIUP/izin)', $selected->legal_doc_path], ['photo', 'Foto toko', $selected->store_photo_path]] as [$type, $label, $path])
                            <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded text-xs font-bold {{ $path && str_ends_with(strtolower($path), '.pdf') ? 'bg-rose-100 text-rose-700' : 'bg-sky-100 text-sky-700' }}">
                                        {{ $path ? strtoupper(pathinfo($path, PATHINFO_EXTENSION)) : '—' }}
                                    </span>
                                    <p class="truncate text-sm font-medium text-slate-900">{{ $label }}</p>
                                </div>
                                @if ($path)
                                    <a href="{{ route('admin.merchants.document', [$selected, $type]) }}" target="_blank" rel="noopener noreferrer"
                                       class="shrink-0 text-xs font-semibold text-emerald-700 hover:underline">Buka</a>
                                @else
                                    <span class="shrink-0 text-xs text-slate-500">Belum diunggah</span>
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
                            <label class="mt-3 block text-xs font-medium text-slate-500" for="rejection_reason">Catatan (wajib bila menolak, minimal 10 karakter)</label>
                            <textarea id="rejection_reason" name="rejection_reason" rows="3"
                                      class="mt-1 w-full rounded-md border px-3 py-2 text-sm {{ $errors->has('rejection_reason') ? 'border-rose-400' : 'border-slate-300' }}"
                                      placeholder="mis. dokumen NIB tidak terbaca jelas">{{ old('rejection_reason') }}</textarea>
                            @error('rejection_reason') <p class="mt-1 text-xs text-rose-600" role="alert">{{ $message }}</p> @enderror

                            <div class="mt-3 flex flex-wrap gap-2">
                                <button type="submit" class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Setujui &amp; Verifikasi</button>
                                <button type="submit" formaction="{{ route('admin.merchants.reject', $selected) }}"
                                        class="rounded-md border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-50">Tolak Pengajuan</button>
                            </div>
                            <p class="mt-2 text-xs text-slate-500">Merchant hanya dapat menjual setelah status menjadi <span class="font-semibold">verified</span>.</p>
                        </form>
                    @else
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="flex justify-between gap-4"><dt class="text-slate-500">Keputusan oleh</dt><dd class="text-slate-900">{{ $selected->verifier?->name ?? '—' }}</dd></div>
                            @if ($selected->isVerified())
                                <div class="flex justify-between gap-4"><dt class="text-slate-500">Diverifikasi pada</dt><dd class="text-slate-900">{{ $selected->verified_at?->format('d M Y, H:i') }}</dd></div>
                            @else
                                <div><dt class="text-slate-500">Alasan penolakan</dt><dd class="mt-1 rounded-md bg-rose-50 px-3 py-2 text-rose-800">{{ $selected->rejection_reason }}</dd></div>
                            @endif
                        </dl>
                    @endif
                </div>
            @else
                <div class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                    Tidak ada merchant untuk ditampilkan.
                </div>
            @endif
        </section>
    </div>
@endsection
