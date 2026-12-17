@extends('layouts.app')

@section('title', 'Moderasi Dispute | PanganKita')
@section('page-title', 'Moderasi Dispute')
@section('page-subtitle', $counts['open'] . ' pengajuan komplain menunggu keputusan · PBI-12')

@section('content')
    @php
        $statusChip = [
            \App\Models\Dispute::STATUS_OPEN => ['bg-amber-100 text-amber-800', 'Menunggu Peninjauan'],
            \App\Models\Dispute::STATUS_RESOLVED => ['bg-emerald-100 text-emerald-700', 'Disetujui · Resolved'],
            \App\Models\Dispute::STATUS_REJECTED => ['bg-rose-100 text-rose-700', 'Ditolak · Rejected'],
        ];
        $tabs = [
            \App\Models\Dispute::STATUS_OPEN => 'Menunggu Peninjauan',
            \App\Models\Dispute::STATUS_RESOLVED => 'Disetujui (Resolved)',
            \App\Models\Dispute::STATUS_REJECTED => 'Ditolak (Rejected)',
            'all' => 'Semua',
        ];
    @endphp

    <nav aria-label="Filter status dispute" class="tab-strip">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.disputes.index', ['status' => $key]) }}" @if ($status === $key) aria-current="page" @endif>
                {{ $label }}
                <span class="status-chip {{ $status === $key ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $counts[$key] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="layout-dispute mt-6 grid gap-6">
        {{-- Antrean Dispute --}}
        <section class="h-fit rounded-xl border border-slate-200 bg-white" aria-labelledby="judul-antrean-dispute">
            <h2 id="judul-antrean-dispute" class="sr-only">Daftar dispute {{ strtolower($tabs[$status]) }}</h2>
            <form method="GET" action="{{ route('admin.disputes.index') }}" class="flex gap-2 border-b border-slate-200 p-4" role="search">
                <input type="hidden" name="status" value="{{ $status }}">
                <label for="q" class="sr-only">Cari nomor order, alasan, pembeli, atau toko</label>
                <input
                    id="q"
                    type="search"
                    name="q"
                    value="{{ $keyword }}"
                    placeholder="Cari no. order, alasan, pembeli, toko"
                    class="min-w-0 flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-700"
                >
                <button type="submit" class="shrink-0 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    Cari
                </button>
            </form>

            <ul class="divide-y divide-slate-200">
                @forelse ($disputes as $item)
                    @php
                        $isSelected = $selected && $selected->id === $item->id;
                        [$itemChipClass, $itemChipLabel] = $statusChip[$item->status] ?? ['bg-slate-100 text-slate-700', ucfirst($item->status)];
                    @endphp
                    <li>
                        <a
                            href="{{ route('admin.disputes.index', ['status' => $status, 'q' => $keyword ?: null, 'dispute' => $item->id]) }}"
                            @if ($isSelected) aria-current="true" @endif
                            @class(['block px-4 py-3 hover:bg-slate-50', 'bg-slate-50 shadow-[inset_3px_0_0_#047857]' => $isSelected])
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-bold text-slate-900">
                                    {{ $item->order?->formattedOrderNumber() ?? ('#'.$item->order_id) }}
                                </span>
                                <span class="text-xs text-slate-500">
                                    {{ $item->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y') }}
                                </span>
                            </div>
                            <p class="mt-1 truncate text-sm font-medium text-slate-900">{{ $item->reason }}</p>
                            <p class="mt-0.5 truncate text-xs text-slate-600">
                                {{ $item->user?->name ?? 'Pembeli' }} · {{ $item->merchant?->store_name ?? 'Toko Mitra' }}
                            </p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                <span class="status-chip {{ $itemChipClass }}">{{ $itemChipLabel }}</span>
                                @if ($item->evidence_path)
                                    <span class="status-chip bg-slate-100 text-slate-700">Ada bukti foto</span>
                                @endif
                            </div>
                        </a>
                    </li>
                @empty
                    <li class="px-4 py-10 text-center text-sm text-slate-600">
                        @if ($keyword !== '')
                            <p class="font-medium text-slate-800">Tidak ada dispute yang cocok.</p>
                            <a href="{{ route('admin.disputes.index', ['status' => $status]) }}" class="mt-2 inline-flex font-medium text-emerald-700 hover:underline">
                                Hapus pencarian
                            </a>
                        @else
                            <p class="font-medium text-slate-800">Tidak ada pengajuan dispute di status ini.</p>
                        @endif
                    </li>
                @endforelse
            </ul>
        </section>

        {{-- Detail & Keputusan Moderasi --}}
        <section class="min-w-0 space-y-4" aria-label="Detail dispute">
            @if ($selected)
                @php
                    [$chipClass, $chipLabel] = $statusChip[$selected->status] ?? ['bg-slate-100 text-slate-700', ucfirst($selected->status)];
                    $orderNumber = $selected->order?->formattedOrderNumber() ?? ('#'.$selected->order_id);
                    $orderReview = $selected->order?->review;
                @endphp

                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-semibold text-slate-600">{{ $orderNumber }}</span>
                                @if ($selected->order)
                                    <a
                                        href="{{ route('orders.show', $selected->order) }}"
                                        class="text-xs font-semibold text-emerald-700 hover:underline"
                                    >
                                        Lihat rincian pesanan ›
                                    </a>
                                @endif
                            </div>
                            <h2 class="title-display mt-1 text-2xl">{{ $selected->reason }}</h2>
                            <p class="mt-1 break-words text-sm text-slate-600">
                                Pembeli: <strong class="text-slate-800">{{ $selected->user?->name ?? '-' }}</strong>
                                @if ($selected->user?->email)
                                    · {{ $selected->user->email }}
                                @endif
                                @if ($selected->user?->phone)
                                    · {{ $selected->user->phone }}
                                @endif
                            </p>
                        </div>
                        <span class="status-chip {{ $chipClass }}">{{ $chipLabel }}</span>
                    </div>

                    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-slate-600">Mitra Penjual</dt>
                            <dd class="font-medium text-slate-900">{{ $selected->merchant?->store_name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-600">Diajukan Pada</dt>
                            <dd class="text-slate-900">{{ $selected->created_at?->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB</dd>
                        </div>
                        <div>
                            <dt class="text-slate-600">Status Pesanan</dt>
                            <dd class="font-medium text-slate-900">{{ ucfirst(str_replace('_', ' ', $selected->order?->status ?? '-')) }}</dd>
                        </div>
                        <div>
                            <dt class="text-slate-600">Total Pesanan</dt>
                            <dd class="font-semibold tabular-nums text-emerald-800">
                                Rp{{ number_format($selected->order?->totalAmount() ?? 0, 0, ',', '.') }}
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-4 border-t border-slate-100 pt-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Deskripsi Detail Pembeli</h3>
                        @if ($selected->description)
                            <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $selected->description }}</p>
                        @else
                            <p class="mt-1.5 text-sm italic text-slate-500">Pembeli tidak menyertakan deskripsi tambahan.</p>
                        @endif
                    </div>

                    @if ($orderReview)
                        <div class="mt-4 border-t border-slate-100 pt-4">
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ulasan Pembeli pada Pesanan Ini</h3>
                            <div class="mt-1.5 rounded-lg border border-slate-100 bg-slate-50 px-3.5 py-2.5 text-sm">
                                <p class="font-semibold text-slate-900">
                                    <span class="text-amber-500" aria-hidden="true">{{ str_repeat('★', $orderReview->rating) }}</span>
                                    <span class="ml-1 tabular-nums">{{ $orderReview->rating }}/{{ \App\Models\Review::MAX_RATING }}</span>
                                </p>
                                @if ($orderReview->comment)
                                    <p class="mt-1 text-slate-700">{{ $orderReview->comment }}</p>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if ($selected->order && $selected->order->items->isNotEmpty())
                        <div class="mt-4 border-t border-slate-100 pt-4">
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ringkasan Item Pesanan</h3>
                            <ul class="mt-2 divide-y divide-slate-100 text-sm">
                                @foreach ($selected->order->items as $orderItem)
                                    <li class="flex items-center justify-between gap-3 py-1.5">
                                        <span class="truncate text-slate-800">
                                            {{ $orderItem->batch?->product?->name ?? 'Produk Pangan' }}
                                            <span class="text-xs text-slate-500">
                                                ({{ rtrim(rtrim((string) $orderItem->qty, '0'), '.') }} × Rp{{ number_format($orderItem->unit_price, 0, ',', '.') }})
                                            </span>
                                        </span>
                                        <span class="shrink-0 font-semibold tabular-nums text-slate-900">
                                            Rp{{ number_format((float) $orderItem->qty * (float) $orderItem->unit_price, 0, ',', '.') }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                {{-- Lampiran & Pratinjau Bukti Foto --}}
                @php
                    $hasAvailableEvidence = $selected->hasAvailableEvidence();
                    $hasEvidenceRecord = $selected->hasEvidenceRecord();
                @endphp
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold text-slate-900">Bukti Foto Pembeli</h3>
                        @if ($hasAvailableEvidence)
                            <div class="flex flex-wrap items-center gap-3">
                                <button
                                    type="button"
                                    data-dialog-open="#dispute-evidence-dialog"
                                    class="text-xs font-semibold text-slate-700 hover:text-slate-900 hover:underline"
                                >
                                    Perbesar pratinjau
                                </button>
                                <a
                                    href="{{ route('admin.disputes.evidence', $selected) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-xs font-semibold text-emerald-700 hover:underline"
                                >
                                    Buka di tab baru<span class="sr-only"> (tab baru)</span>
                                </a>
                            </div>
                        @endif
                    </div>

                    <div class="mt-3">
                        @if ($hasAvailableEvidence)
                            @php
                                $evidenceUrl = route('admin.disputes.evidence', $selected);
                                $ext = strtoupper(pathinfo((string) $selected->evidence_path, PATHINFO_EXTENSION));
                            @endphp
                            <div class="overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                                <img
                                    src="{{ $evidenceUrl }}"
                                    alt="Bukti foto dispute untuk pesanan {{ $orderNumber }}"
                                    class="pbi12-evidence-img"
                                >
                                <div class="flex items-center justify-between gap-3 border-t border-slate-200 bg-white px-4 py-2.5 text-xs text-slate-600">
                                    <span>Format berkas: <strong class="font-mono text-slate-800">{{ $ext ?: 'GAMBAR' }}</strong> · tersimpan di disk privat</span>
                                    <a
                                        href="{{ $evidenceUrl }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="font-semibold text-emerald-700 hover:underline"
                                    >
                                        Buka bukti
                                    </a>
                                </div>
                            </div>

                            <dialog id="dispute-evidence-dialog" class="app-dialog pbi12-evidence-dialog" aria-labelledby="judul-dialog-bukti">
                                <div class="p-4">
                                    <div class="flex items-center justify-between gap-3 border-b border-slate-200 pb-3">
                                        <h4 id="judul-dialog-bukti" class="text-sm font-semibold text-slate-900">
                                            Bukti Foto · {{ $orderNumber }}
                                        </h4>
                                        <button
                                            type="button"
                                            data-dialog-close
                                            class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                        >
                                            Tutup
                                        </button>
                                    </div>
                                    <div class="mt-3 overflow-hidden rounded-md bg-slate-100">
                                        <img
                                            src="{{ $evidenceUrl }}"
                                            alt="Pratinjau penuh bukti foto dispute pesanan {{ $orderNumber }}"
                                            class="max-h-[70vh] w-full object-contain"
                                        >
                                    </div>
                                </div>
                            </dialog>
                        @elseif ($hasEvidenceRecord)
                            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                                <p class="font-semibold">Berkas bukti tercatat, namun file tidak ditemukan di penyimpanan.</p>
                                <p class="mt-0.5 text-amber-800">Admin tetap dapat memoderasi dispute berdasarkan keterangan alasan, deskripsi, dan data pesanan.</p>
                            </div>
                        @else
                            <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-4 py-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span aria-hidden="true" class="flex size-10 shrink-0 items-center justify-center rounded bg-slate-100 text-xs font-bold text-slate-600">
                                        NA
                                    </span>
                                    <p class="truncate text-sm font-medium text-slate-700">
                                        Tidak ada bukti foto yang diunggah oleh pembeli.
                                    </p>
                                </div>
                                <span class="shrink-0 text-xs text-slate-500">Opsional</span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Panel Keputusan Moderasi --}}
                <div class="rounded-xl border {{ $errors->hasAny(['status', 'admin_note']) ? 'border-rose-300' : 'border-slate-200' }} bg-white p-5">
                    <h3 class="text-sm font-semibold text-slate-900">Keputusan Moderasi Admin</h3>

                    @if ($selected->isOpen())
                        @if ($errors->hasAny(['status', 'admin_note']))
                            <div class="mt-3 rounded-lg border border-rose-300 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800" role="alert">
                                <p class="font-semibold">Keputusan belum dapat disimpan. Periksa kembali isian berikut:</p>
                                <ul class="mt-1 list-disc pl-4 space-y-0.5">
                                    @foreach ($errors->all() as $errorMessage)
                                        <li>{{ $errorMessage }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('admin.disputes.update', $selected) }}" class="mt-3 space-y-4">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label class="block text-sm font-medium text-slate-700" for="admin_note">
                                    Catatan keputusan <span class="font-normal text-slate-600">(wajib, minimal {{ \App\Http\Requests\ModerateDisputeRequest::MIN_ADMIN_NOTE_LENGTH }} karakter)</span>
                                </label>
                                <textarea
                                    id="admin_note"
                                    name="admin_note"
                                    rows="3"
                                    required
                                    maxlength="{{ \App\Http\Requests\ModerateDisputeRequest::MAX_ADMIN_NOTE_LENGTH }}"
                                    @error('admin_note') aria-invalid="true" aria-describedby="admin_note-error" @enderror
                                    placeholder="Tuliskan dasar keputusan dan tindak lanjut penanganan untuk pembeli serta toko mitra."
                                    class="mt-1 w-full rounded-md border px-3 py-2 text-sm focus:border-emerald-700 {{ $errors->has('admin_note') ? 'border-rose-500' : 'border-slate-300' }}"
                                >{{ old('admin_note') }}</textarea>
                                @error('admin_note')
                                    <p id="admin_note-error" class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="submit"
                                    name="status"
                                    value="{{ \App\Models\Dispute::STATUS_RESOLVED }}"
                                    data-require="#admin_note"
                                    data-require-min="{{ \App\Http\Requests\ModerateDisputeRequest::MIN_ADMIN_NOTE_LENGTH }}"
                                    data-require-message="Tulis catatan keputusan minimal {{ \App\Http\Requests\ModerateDisputeRequest::MIN_ADMIN_NOTE_LENGTH }} karakter."
                                    data-confirm="Setujui dispute untuk {{ $orderNumber }}?"
                                    data-confirm-body="Status dispute akan berubah menjadi resolved, pesanan ditandai disputed, dan pembeli menerima notifikasi beserta catatan keputusan."
                                    data-confirm-label="Setujui (Resolved)"
                                    class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800"
                                >
                                    Setujui (Resolved)
                                </button>

                                <button
                                    type="submit"
                                    name="status"
                                    value="{{ \App\Models\Dispute::STATUS_REJECTED }}"
                                    data-require="#admin_note"
                                    data-require-min="{{ \App\Http\Requests\ModerateDisputeRequest::MIN_ADMIN_NOTE_LENGTH }}"
                                    data-require-message="Tulis catatan keputusan minimal {{ \App\Http\Requests\ModerateDisputeRequest::MIN_ADMIN_NOTE_LENGTH }} karakter."
                                    data-confirm="Tolak dispute untuk {{ $orderNumber }}?"
                                    data-confirm-body="Status dispute akan berubah menjadi rejected dan pembeli menerima notifikasi beserta alasan penolakan."
                                    data-confirm-label="Tolak (Rejected)"
                                    data-confirm-tone="danger"
                                    class="rounded-md border border-rose-300 bg-white px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50"
                                >
                                    Tolak (Rejected)
                                </button>
                            </div>

                            <p class="text-xs text-slate-600">
                                Keputusan bersifat final dan akan langsung dikirimkan sebagai notifikasi kepada pembeli.
                            </p>
                        </form>
                    @else
                        <dl class="mt-3 space-y-3 text-sm">
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-600">Status Akhir</dt>
                                <dd><span class="status-chip {{ $chipClass }}">{{ $chipLabel }}</span></dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-600">Diputuskan Oleh</dt>
                                <dd class="font-medium text-slate-900">{{ $selected->resolver?->name ?? 'Tidak tercatat' }}</dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-slate-600">Waktu Keputusan</dt>
                                <dd class="text-slate-900">
                                    {{ $selected->resolved_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') ?? 'Tidak tercatat' }} WIB
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-600">Catatan Keputusan Admin</dt>
                                <dd class="mt-1.5 border-l-4 {{ $selected->isResolved() ? 'border-emerald-700' : 'border-rose-600' }} bg-slate-50 px-3.5 py-2.5 text-slate-800 whitespace-pre-line leading-relaxed">
                                    {{ $selected->admin_note ?: 'Tidak ada catatan tambahan.' }}
                                </dd>
                            </div>
                        </dl>
                    @endif
                </div>
            @else
                <div class="rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-600">
                    <p class="font-medium text-slate-800">Tidak ada pengajuan dispute untuk ditampilkan.</p>
                    <p class="mt-1">Pilih tab status lain di atas untuk melihat riwayat moderasi.</p>
                </div>
            @endif
        </section>
    </div>
@endsection
