@extends('layouts.app')

@section('title', 'Verifikasi Merchant | PanganKita')
@section('page-title', 'Verifikasi merchant')
@section('page-subtitle', $counts['pending'] . ' pengajuan menunggu pemeriksaan dokumen')

@section('content')
    @php
        $statusChip = [
            'pending' => ['chip-peringatan', 'Menunggu verifikasi'],
            'verified' => ['chip-brand', 'Terverifikasi'],
            'rejected' => ['chip-kritis', 'Ditolak'],
        ];
        $tabs = [
            'pending' => 'Menunggu verifikasi',
            'verified' => 'Terverifikasi',
            'rejected' => 'Ditolak',
        ];
        $dt = 'text-xs font-bold text-redup';
        $dd = 'mt-0.5 font-bold text-tinta';
    @endphp

    <nav aria-label="Filter status verifikasi" class="tab-bar">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.merchants.index', ['status' => $key]) }}" class="tab-item" @if ($status === $key) aria-current="page" @endif>
                <span>{{ $label }}</span>
                <span class="chip {{ $statusChip[$key][0] }} angka">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="grid-antrean-detail mt-6 grid gap-6">
        <section aria-labelledby="judul-antrean" class="h-fit rounded-xl border border-[#D5DFDF] bg-white">
            <h2 id="judul-antrean" class="sr-only">Daftar pengajuan {{ strtolower($tabs[$status]) }}</h2>
            <form method="GET" action="{{ route('admin.merchants.index') }}" role="search" class="flex gap-2 border-b border-[#D5DFDF] p-4">
                <input type="hidden" name="status" value="{{ $status }}">
                <label for="q" class="sr-only">Cari nama toko atau kota</label>
                <input id="q" type="search" name="q" value="{{ $keyword }}" placeholder="Cari nama toko atau kota" class="kolom h-11 min-w-0 flex-1 px-3 text-sm">
                <button type="submit" class="tombol-netral shrink-0 px-4 text-sm">Cari</button>
            </form>

            <ul class="divide-y divide-[#D5DFDF]">
                @forelse ($merchants as $merchant)
                    @php $isSelected = $selected && $selected->id === $merchant->id; @endphp
                    <li>
                        <a href="{{ route('admin.merchants.index', ['status' => $status, 'q' => $keyword ?: null, 'merchant' => $merchant->id]) }}"
                           @if ($isSelected) aria-current="true" @endif
                           @class(['block px-4 py-3.5', 'bg-brand-50 shadow-[inset_3px_0_0_#00615F]' => $isSelected, 'hover:bg-[#F7FAFA]' => ! $isSelected])>
                            <p class="break-words font-extrabold text-tinta">{{ $merchant->store_name }}</p>
                            <p class="angka text-xs text-redup">{{ $merchant->city }} · diajukan {{ $merchant->created_at->translatedFormat('d M Y') }}</p>
                            <span class="chip {{ $statusChip[$merchant->verification_status][0] }} mt-1.5">{{ $statusChip[$merchant->verification_status][1] }}</span>
                        </a>
                    </li>
                @empty
                    <li class="px-4 py-10 text-center text-sm text-redup">
                        @if ($keyword !== '')
                            <p class="font-extrabold text-tinta">Tidak ada merchant yang cocok</p>
                            <a href="{{ route('admin.merchants.index', ['status' => $status]) }}" class="tautan mt-2 inline-flex min-h-11 items-center font-bold">Hapus pencarian</a>
                        @else
                            <p class="font-extrabold text-tinta">Tidak ada pengajuan di status ini</p>
                        @endif
                    </li>
                @endforelse
            </ul>
        </section>

        <section id="detail-pengajuan" aria-label="Detail pengajuan terpilih" class="min-w-0 space-y-4">
            @if ($selected)
                @php [$chipClass, $chipLabel] = $statusChip[$selected->verification_status]; @endphp

                <div class="rounded-xl border border-[#D5DFDF] bg-white p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="break-words text-2xl font-extrabold text-tinta">{{ $selected->store_name }}</h2>
                            <p class="mt-1 break-words text-sm text-redup">{{ collect([$selected->user->name, $selected->user->email, $selected->phone ?? $selected->user->phone])->filter()->implode(' · ') }}</p>
                        </div>
                        <span class="chip {{ $chipClass }}">{{ $chipLabel }}</span>
                    </div>

                    <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="{{ $dt }}">Alamat lengkap</dt>
                            <dd class="{{ $dd }}">{{ $selected->address }}, {{ $selected->district }}, {{ $selected->city }}</dd>
                        </div>
                        <div>
                            <dt class="{{ $dt }}">Kategori usaha</dt>
                            <dd class="{{ $dd }}">{{ $selected->business_category ?? 'Tidak diisi' }}</dd>
                        </div>
                        <div>
                            <dt class="{{ $dt }}">Koordinat toko</dt>
                            <dd class="mt-0.5 flex flex-wrap items-center gap-2">
                                @if ($selected->latitude !== null && $selected->longitude !== null)
                                    <span class="font-mono text-xs font-bold text-tinta">{{ $selected->latitude }}, {{ $selected->longitude }}</span>
                                    <a href="https://www.openstreetmap.org/?mlat={{ $selected->latitude }}&amp;mlon={{ $selected->longitude }}#map=17/{{ $selected->latitude }}/{{ $selected->longitude }}"
                                       target="_blank" rel="noopener noreferrer"
                                       class="tautan inline-flex min-h-11 items-center text-xs font-bold">Lihat di peta<span class="sr-only"> (tab baru)</span></a>
                                @else
                                    <span class="font-bold text-amber-800">Belum diisi</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="{{ $dt }}">Jam operasional</dt>
                            <dd class="angka {{ $dd }}">{{ $selected->operating_hours ?? 'Tidak diisi' }}</dd>
                        </div>
                        <div>
                            <dt class="{{ $dt }}">Diajukan</dt>
                            <dd class="angka {{ $dd }}">{{ $selected->created_at->translatedFormat('d F Y, H:i') }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-xl border border-[#D5DFDF] bg-white p-6">
                    <h3 class="text-base font-extrabold text-tinta">Dokumen verifikasi usaha</h3>
                    <div class="mt-3 space-y-2.5">
                        @foreach ([['legal', 'NIB / SIUP / izin usaha', 'Buka dokumen', $selected->legal_doc_path], ['photo', 'Foto tampak depan toko', 'Buka foto', $selected->store_photo_path]] as [$type, $label, $action, $path])
                            @php $ext = $path ? strtoupper(pathinfo($path, PATHINFO_EXTENSION)) : null; @endphp
                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-[#D5DFDF] bg-[#F7FAFA] px-4 py-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    @if ($ext)
                                        <span class="chip {{ $ext === 'PDF' ? 'chip-kritis' : 'chip-brand' }}">{{ $ext }}</span>
                                    @endif
                                    <p class="text-sm font-bold text-tinta">{{ $label }}</p>
                                </div>
                                @if ($path)
                                    <a href="{{ route('admin.merchants.document', [$selected, $type]) }}" target="_blank" rel="noopener noreferrer"
                                       class="tombol-netral shrink-0 px-4 text-xs">{{ $action }}<span class="sr-only"> {{ $label }} (tab baru)</span></a>
                                @else
                                    <span class="shrink-0 text-sm text-redup">Belum diunggah</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-xl border border-[#D5DFDF] bg-white p-6">
                    <h3 class="text-base font-extrabold text-tinta">Keputusan verifikasi</h3>

                    @if ($selected->isPending())
                        <form method="POST" action="{{ route('admin.merchants.approve', $selected) }}" class="mt-3">
                            @csrf
                            <label for="rejection_reason" class="block text-sm font-bold text-redup">Alasan penolakan (wajib diisi minimal 10 karakter bila menolak)</label>
                            <textarea id="rejection_reason" name="rejection_reason" rows="3" maxlength="500"
                                      @error('rejection_reason') aria-invalid="true" aria-describedby="rejection_reason-error" @enderror
                                      placeholder="Contoh: dokumen NIB tidak terbaca jelas"
                                      class="kolom mt-1.5 w-full p-3 text-sm">{{ old('rejection_reason') }}</textarea>
                            @error('rejection_reason') <p id="rejection_reason-error" class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p> @enderror

                            <div class="mt-4 flex flex-wrap gap-3">
                                <button type="submit"
                                        data-confirm="Setujui {{ $selected->store_name }}?"
                                        data-confirm-body="Status toko berubah menjadi Terverifikasi. Pemilik toko menerima notifikasi dan dapat mulai menayangkan stok."
                                        data-confirm-label="Ya, setujui toko"
                                        class="tombol-utama px-6 text-sm">Setujui &amp; verifikasi</button>
                                <button type="submit" formaction="{{ route('admin.merchants.reject', $selected) }}"
                                        data-require="#rejection_reason" data-require-min="10"
                                        data-require-message="Tuliskan alasan penolakan minimal 10 karakter agar pemilik toko tahu apa yang harus diperbaiki."
                                        data-confirm="Tolak pengajuan {{ $selected->store_name }}?"
                                        data-confirm-body="Status toko berubah menjadi Ditolak dan alasan penolakan dikirim sebagai notifikasi."
                                        data-confirm-label="Tolak pengajuan" data-confirm-tone="danger"
                                        class="tombol-bahaya px-6 text-sm">Tolak pengajuan</button>
                            </div>
                            <p class="mt-3 text-xs text-redup">Merchant hanya dapat menjual setelah status menjadi <span class="font-bold text-tinta">Terverifikasi</span>.</p>
                        </form>
                    @else
                        <dl class="mt-3 space-y-2.5 text-sm">
                            <div class="flex flex-wrap justify-between gap-x-4 gap-y-1"><dt class="text-redup">Keputusan oleh</dt><dd class="font-bold text-tinta">{{ $selected->verifier?->name ?? 'Tidak tercatat' }}</dd></div>
                            @if ($selected->isVerified())
                                <div class="flex flex-wrap justify-between gap-x-4 gap-y-1"><dt class="text-redup">Diverifikasi pada</dt><dd class="angka font-bold text-tinta">{{ $selected->verified_at?->translatedFormat('d M Y, H:i') ?? 'Tidak tercatat' }}</dd></div>
                            @else
                                <div>
                                    <dt class="text-redup">Alasan penolakan</dt>
                                    <dd class="mt-1.5 rounded-lg border border-[#FDA4AF] bg-[#FFF5F7] p-3.5 text-[#9F1239]">{{ $selected->rejection_reason }}</dd>
                                </div>
                            @endif
                        </dl>
                    @endif
                </div>
            @else
                <div class="rounded-xl border border-[#D5DFDF] bg-white p-10 text-center">
                    <h2 class="text-lg font-extrabold text-tinta">Tidak ada pengajuan toko pada status ini</h2>
                    <p class="mx-auto mt-1 max-w-md text-sm text-redup">Pilih tab status lain untuk melihat daftar mitra yang sudah terverifikasi atau ditolak.</p>
                </div>
            @endif
        </section>
    </div>
@endsection
