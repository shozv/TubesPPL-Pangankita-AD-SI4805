{{-- Bagian Ulasan & Pengajuan Dispute sisi pembeli pada halaman Rincian Pesanan (PBI-12). --}}
@php
    $currentUser = auth()->user();
    $canReview = $currentUser ? $order->canBeReviewedBy($currentUser) : false;
    $canDispute = $currentUser ? $order->canBeDisputedBy($currentUser) : false;
    $hasReview = $order->hasReview();
    $hasDispute = $order->hasDispute();

    $showReviewCard = $hasReview || $canReview;
    $showDisputeCard = $hasDispute || $canDispute;

    $ratingLabels = [
        1 => 'Sangat Kurang',
        2 => 'Kurang',
        3 => 'Cukup',
        4 => 'Baik',
        5 => 'Sangat Baik',
    ];
@endphp

@if ($showReviewCard || $showDisputeCard)
    <div class="space-y-4">
        @error('order')
            <div class="rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                {{ $message }}
            </div>
        @enderror

        <div class="grid gap-6 {{ $showReviewCard && $showDisputeCard ? 'lg:grid-cols-2' : '' }}">
            {{-- Kartu Ulasan Pembeli --}}
            @if ($showReviewCard)
                <section
                    id="ulasan-pesanan"
                    aria-labelledby="judul-ulasan-pesanan"
                    class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6"
                >
                    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Penilaian Mutu · PBI-12</p>
                            <h3 id="judul-ulasan-pesanan" class="mt-0.5 text-base font-bold text-slate-900">
                                {{ $hasReview ? 'Ulasan Pesanan' : 'Beri Ulasan' }}
                            </h3>
                        </div>
                        @if ($hasReview)
                            <span class="status-chip bg-emerald-100 text-emerald-700">Sudah Diulas</span>
                        @else
                            <span class="status-chip bg-amber-100 text-amber-800">Belum Diulas</span>
                        @endif
                    </div>

                    @if ($hasReview)
                        @php $review = $order->review; @endphp
                        <div class="mt-4 space-y-3">
                            <div class="flex items-center gap-2">
                                <span
                                    class="text-lg tracking-wide text-amber-500"
                                    aria-label="Rating {{ $review->rating }} dari {{ \App\Models\Review::MAX_RATING }} bintang"
                                >
                                    {{ str_repeat('★', $review->rating) }}<span class="text-slate-300">{{ str_repeat('☆', \App\Models\Review::MAX_RATING - $review->rating) }}</span>
                                </span>
                                <span class="text-sm font-bold text-slate-900 tabular-nums">
                                    {{ $review->rating }}/{{ \App\Models\Review::MAX_RATING }}
                                </span>
                                @if (isset($ratingLabels[$review->rating]))
                                    <span class="text-xs text-slate-600">· {{ $ratingLabels[$review->rating] }}</span>
                                @endif
                            </div>

                            <div class="rounded-lg border border-slate-100 bg-slate-50 p-3.5 text-sm text-slate-800">
                                @if ($review->comment)
                                    <p class="whitespace-pre-line leading-relaxed">{{ $review->comment }}</p>
                                @else
                                    <p class="italic text-slate-500">Pembeli tidak menambahkan komentar tertulis.</p>
                                @endif
                            </div>

                            <p class="text-xs text-slate-500">
                                Diulas pada
                                <time datetime="{{ $review->created_at?->toIso8601String() }}">
                                    {{ $review->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                </time>
                            </p>
                        </div>
                    @elseif ($canReview)
                        <p class="mt-3 text-xs text-slate-600 leading-relaxed">
                            Bagikan penilaian Anda mengenai kualitas pangan dan layanan dari <strong>{{ $order->merchant?->store_name ?? 'toko mitra' }}</strong>. Setiap pesanan hanya dapat diulas satu kali.
                        </p>

                        <form
                            method="POST"
                            action="{{ route('orders.review.store', $order) }}"
                            class="mt-4 space-y-4"
                        >
                            @csrf

                            <fieldset>
                                <legend class="block text-sm font-medium text-slate-800">
                                    Rating Kondisi Pangan <span class="text-rose-600">*</span>
                                </legend>
                                <div class="mt-2 grid grid-cols-5 gap-2">
                                    @for ($star = \App\Models\Review::MIN_RATING; $star <= \App\Models\Review::MAX_RATING; $star++)
                                        @php $isSelected = (string) old('rating') === (string) $star; @endphp
                                        <label class="cursor-pointer">
                                            <input
                                                type="radio"
                                                name="rating"
                                                value="{{ $star }}"
                                                class="peer sr-only"
                                                @checked($isSelected)
                                                required
                                            >
                                            <span class="flex flex-col items-center justify-center rounded-md border border-slate-300 bg-white px-2 py-2 text-center transition-colors peer-checked:border-emerald-700 peer-checked:bg-emerald-50 peer-checked:text-emerald-900 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-700 hover:border-emerald-500">
                                                <span class="text-sm font-bold text-amber-500" aria-hidden="true">{{ $star }} ★</span>
                                                <span class="mt-0.5 text-[11px] text-slate-600">{{ $ratingLabels[$star] }}</span>
                                            </span>
                                        </label>
                                    @endfor
                                </div>
                                @error('rating')
                                    <p id="review-rating-error" class="mt-1.5 text-xs text-rose-700" role="alert">{{ $message }}</p>
                                @enderror
                            </fieldset>

                            <div>
                                <label for="review-comment" class="block text-sm font-medium text-slate-800">
                                    Komentar Ulasan <span class="text-xs font-normal text-slate-500">(opsional)</span>
                                </label>
                                <textarea
                                    id="review-comment"
                                    name="comment"
                                    rows="3"
                                    maxlength="{{ \App\Http\Requests\StoreReviewRequest::MAX_COMMENT_LENGTH }}"
                                    placeholder="Contoh: Kemasan rapi, produk masih segar, dan pengambilan cepat."
                                    @error('comment') aria-invalid="true" aria-describedby="review-comment-error" @enderror
                                    class="mt-1.5 block w-full rounded-md border {{ $errors->has('comment') ? 'border-rose-400' : 'border-slate-300' }} px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none"
                                >{{ old('comment') }}</textarea>
                                @error('comment')
                                    <p id="review-comment-error" class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex justify-end">
                                <button
                                    type="submit"
                                    class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800"
                                >
                                    Kirim Ulasan
                                </button>
                            </div>
                        </form>
                    @endif
                </section>
            @endif

            {{-- Kartu Pengajuan & Status Dispute --}}
            @if ($showDisputeCard)
                <section
                    id="dispute-pesanan"
                    aria-labelledby="judul-dispute-pesanan"
                    class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6"
                >
                    @php
                        $dispute = $hasDispute ? $order->dispute : null;
                        $disputeBadge = match ($dispute?->status) {
                            \App\Models\Dispute::STATUS_RESOLVED => ['class' => 'bg-emerald-100 text-emerald-700', 'label' => 'Disetujui · Resolved'],
                            \App\Models\Dispute::STATUS_REJECTED => ['class' => 'bg-rose-100 text-rose-700', 'label' => 'Ditolak · Rejected'],
                            \App\Models\Dispute::STATUS_OPEN => ['class' => 'bg-amber-100 text-amber-800', 'label' => 'Menunggu Peninjauan · Open'],
                            default => ['class' => 'bg-slate-100 text-slate-700', 'label' => 'Komplain'],
                        };
                    @endphp

                    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-rose-700">Komplain / Dispute · PBI-12</p>
                            <h3 id="judul-dispute-pesanan" class="mt-0.5 text-base font-bold text-slate-900">
                                {{ $hasDispute ? 'Status Dispute Pesanan' : 'Ajukan Dispute / Komplain' }}
                            </h3>
                        </div>
                        @if ($hasDispute)
                            <span class="status-chip {{ $disputeBadge['class'] }}">{{ $disputeBadge['label'] }}</span>
                        @else
                            <span class="status-chip bg-slate-100 text-slate-700">Belum Diajukan</span>
                        @endif
                    </div>

                    @if ($hasDispute && $dispute)
                        <div class="mt-4 space-y-3.5 text-sm">
                            <dl class="space-y-2.5">
                                <div class="rounded-lg border border-slate-100 bg-slate-50 px-3.5 py-2.5">
                                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Alasan Masalah</dt>
                                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $dispute->reason }}</dd>
                                </div>

                                @if ($dispute->description)
                                    <div class="rounded-lg border border-slate-100 bg-slate-50 px-3.5 py-2.5">
                                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Deskripsi Detail</dt>
                                        <dd class="mt-0.5 whitespace-pre-line text-slate-800 leading-relaxed">{{ $dispute->description }}</dd>
                                    </div>
                                @endif

                                <div class="grid gap-2.5 sm:grid-cols-2">
                                    <div class="rounded-lg border border-slate-100 bg-slate-50 px-3 py-2 text-xs">
                                        <dt class="text-slate-500">Bukti Foto</dt>
                                        <dd class="mt-0.5 font-semibold text-slate-800">
                                            {{ $dispute->evidence_path ? 'Terlampir (disimpan aman)' : 'Tidak dilampirkan' }}
                                        </dd>
                                    </div>
                                    <div class="rounded-lg border border-slate-100 bg-slate-50 px-3 py-2 text-xs">
                                        <dt class="text-slate-500">Diajukan Pada</dt>
                                        <dd class="mt-0.5 font-medium text-slate-800">
                                            {{ $dispute->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                        </dd>
                                    </div>
                                </div>
                            </dl>

                            @if ($dispute->isFinalized() || $dispute->admin_note)
                                @php
                                    $decisionTone = $dispute->isResolved()
                                        ? 'border-emerald-200 border-l-4 border-l-emerald-700 bg-emerald-50 text-emerald-950'
                                        : ($dispute->isRejected()
                                            ? 'border-rose-200 border-l-4 border-l-rose-600 bg-rose-50 text-rose-950'
                                            : 'border-slate-200 border-l-4 border-l-slate-500 bg-slate-50 text-slate-900');
                                    $followUpHeading = $dispute->isResolved()
                                        ? 'Dispute Disetujui · Tindak Lanjut Selesai'
                                        : ($dispute->isRejected()
                                            ? 'Dispute Ditolak oleh Admin'
                                            : 'Catatan Penanganan Admin');
                                @endphp
                                <div class="rounded-lg border {{ $decisionTone }} p-3.5 text-xs space-y-1.5">
                                    <p class="font-bold">{{ $followUpHeading }}</p>
                                    <p class="font-semibold uppercase tracking-wide opacity-80">Catatan Keputusan Admin</p>
                                    <p class="text-sm whitespace-pre-line leading-relaxed">
                                        {{ $dispute->admin_note ?: 'Keputusan telah dicatat oleh Admin tanpa catatan tambahan.' }}
                                    </p>
                                    @if ($dispute->resolved_at)
                                        <p class="pt-1 opacity-80">
                                            Diputuskan oleh <strong>{{ $dispute->resolver?->name ?? 'Admin PanganKita' }}</strong>
                                            pada {{ $dispute->resolved_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                        </p>
                                    @endif
                                </div>
                            @else
                                <div class="rounded-lg border border-amber-200 border-l-4 border-l-amber-600 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900">
                                    <p class="font-semibold">Menunggu Tindak Lanjut Admin</p>
                                    <p class="mt-0.5">Pengajuan dispute Anda sedang ditinjau oleh Admin PanganKita. Status akhir dan catatan keputusan akan muncul di sini setelah diproses.</p>
                                </div>
                            @endif
                        </div>
                    @elseif ($canDispute)
                        <p class="mt-3 text-xs text-slate-600 leading-relaxed">
                            Barang diterima dalam kondisi rusak atau tidak sesuai pesanan? Ajukan komplain beserta bukti foto agar dapat ditinjau oleh Admin.
                        </p>

                        <form
                            method="POST"
                            action="{{ route('orders.dispute.store', $order) }}"
                            enctype="multipart/form-data"
                            class="mt-4 space-y-4"
                        >
                            @csrf

                            <div>
                                <label for="dispute-reason" class="block text-sm font-medium text-slate-800">
                                    Alasan Masalah <span class="text-rose-600">*</span>
                                </label>
                                <input
                                    id="dispute-reason"
                                    name="reason"
                                    type="text"
                                    required
                                    maxlength="{{ \App\Http\Requests\StoreDisputeRequest::MAX_REASON_LENGTH }}"
                                    value="{{ old('reason') }}"
                                    placeholder="Contoh: Kemasan rusak / produk tidak sesuai"
                                    @error('reason') aria-invalid="true" aria-describedby="dispute-reason-error" @enderror
                                    class="mt-1.5 block w-full rounded-md border {{ $errors->has('reason') ? 'border-rose-400' : 'border-slate-300' }} px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none"
                                >
                                @error('reason')
                                    <p id="dispute-reason-error" class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="dispute-description" class="block text-sm font-medium text-slate-800">
                                    Deskripsi Detail <span class="text-xs font-normal text-slate-500">(opsional)</span>
                                </label>
                                <textarea
                                    id="dispute-description"
                                    name="description"
                                    rows="3"
                                    maxlength="{{ \App\Http\Requests\StoreDisputeRequest::MAX_DESCRIPTION_LENGTH }}"
                                    placeholder="Jelaskan kronologi atau kondisi produk saat diterima."
                                    @error('description') aria-invalid="true" aria-describedby="dispute-description-error" @enderror
                                    class="mt-1.5 block w-full rounded-md border {{ $errors->has('description') ? 'border-rose-400' : 'border-slate-300' }} px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-700 focus:outline-none"
                                >{{ old('description') }}</textarea>
                                @error('description')
                                    <p id="dispute-description-error" class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="dispute-evidence" class="block text-sm font-medium text-slate-800">
                                    Unggah Bukti Foto <span class="text-xs font-normal text-slate-500">(opsional)</span>
                                </label>
                                <input
                                    id="dispute-evidence"
                                    name="evidence"
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                    @error('evidence') aria-invalid="true" aria-describedby="dispute-evidence-error" @enderror
                                    class="mt-1.5 block w-full rounded-md border {{ $errors->has('evidence') ? 'border-rose-400' : 'border-slate-300' }} bg-white px-3 py-1.5 text-xs text-slate-700 file:mr-3 file:rounded file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200"
                                >
                                <p class="mt-1 text-xs text-slate-500">Format JPG, JPEG, PNG, atau WEBP · ukuran maksimal 5 MB.</p>
                                @error('evidence')
                                    <p id="dispute-evidence-error" class="mt-1 text-xs text-rose-700" role="alert">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex justify-end">
                                <button
                                    type="submit"
                                    class="rounded-md bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700"
                                >
                                    Ajukan Dispute
                                </button>
                            </div>
                        </form>
                    @endif
                </section>
            @endif
        </div>
    </div>
@endif
