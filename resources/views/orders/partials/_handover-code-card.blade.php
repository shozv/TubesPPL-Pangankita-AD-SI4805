{{-- Kartu tampilan & pengelolaan kode serah terima QR/OTP pembeli (PBI-10). --}}
@php
    $isPaid = $order->isPaid();
    $isCompleted = $order->isCompleted();
    $hasCode = $order->hasPickupCode();
    $isCodeExpired = $order->isPickupCodeExpired();
    $isCodeValid = $order->hasValidPickupCode();
    $codeType = $order->code_type ?? \App\Models\Order::CODE_TYPE_QR;
    $isOtp = $codeType === \App\Models\Order::CODE_TYPE_OTP;
@endphp

@if ($isPaid)
    <section class="rounded-xl border border-emerald-200 bg-white p-5 sm:p-6" aria-labelledby="judul-kode-serah-terima">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Serah Terima Pesanan · PBI-10</p>
                <h3 id="judul-kode-serah-terima" class="mt-0.5 text-base font-bold text-slate-900">
                    Kode Verifikasi Pengambilan ({{ $isOtp ? 'OTP' : 'QR Code' }})
                </h3>
                <p class="mt-1 text-xs text-slate-600">
                    Tunjukkan kode ini kepada penjual di <strong>{{ $order->merchant?->store_name ?? 'toko mitra' }}</strong> saat mengambil pesanan.
                </p>
            </div>
            <div>
                @if (! $hasCode)
                    <span class="status-chip bg-amber-100 text-amber-800">Belum diterbitkan</span>
                @elseif ($isCodeExpired)
                    <span class="status-chip bg-rose-100 text-rose-700">Kode kedaluwarsa</span>
                @else
                    <span class="status-chip bg-emerald-100 text-emerald-800">Aktif · Siap dipindai</span>
                @endif
            </div>
        </div>

        @if ($hasCode)
            <div class="mt-5 grid gap-6 md:grid-cols-[auto_1fr] md:items-center">
                {{-- Visual QR atau Kotak OTP --}}
                <div class="flex flex-col items-center justify-center rounded-xl border border-slate-200 bg-slate-50 p-4">
                    @if ($isOtp)
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Kode OTP 6 Digit</p>
                        <div class="mt-2 flex items-center gap-1.5" aria-label="Kode OTP {{ $order->pickup_code }}">
                            @foreach (str_split((string) $order->pickup_code) as $digit)
                                <span class="flex h-12 w-10 items-center justify-center rounded-md border border-slate-300 bg-white font-mono text-2xl font-bold text-slate-900">
                                    {{ $digit }}
                                </span>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-lg border border-slate-200 bg-white p-2 {{ $isCodeExpired ? 'opacity-45' : '' }}">
                            {!! \App\Support\PickupQrSvg::render((string) $order->pickup_code, 176) !!}
                        </div>
                    @endif
                </div>

                {{-- Detail & Masa Berlaku Kode --}}
                <div class="space-y-4">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">
                                    Kode {{ $isOtp ? 'OTP' : 'QR' }} ({{ strtoupper($codeType) }})
                                </p>
                                <p class="mt-0.5 font-mono text-base font-bold tracking-wider text-slate-900 break-all" data-pickup-code-value>
                                    {{ $order->pickup_code }}
                                </p>
                            </div>
                            <button
                                type="button"
                                data-copy-text="{{ $order->pickup_code }}"
                                class="rounded-md border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                            >
                                Salin kode
                            </button>
                        </div>
                    </div>

                    <dl class="grid gap-3 text-xs sm:grid-cols-2">
                        <div class="rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2">
                            <dt class="text-slate-500">Jenis kode</dt>
                            <dd class="mt-0.5 font-semibold text-slate-900">{{ $isOtp ? 'OTP (One-Time PIN)' : 'QR Code' }}</dd>
                        </div>
                        <div class="rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2">
                            <dt class="text-slate-500">Status masa berlaku</dt>
                            <dd class="mt-0.5 font-semibold {{ $isCodeExpired ? 'text-rose-700' : 'text-emerald-700' }}">
                                {{ $isCodeValid ? 'Masih berlaku' : 'Sudah kedaluwarsa' }}
                            </dd>
                        </div>
                        <div class="rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2">
                            <dt class="text-slate-500">Diterbitkan pada</dt>
                            <dd class="mt-0.5 font-medium text-slate-800">
                                {{ $order->pickup_code_issued_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') ?? '-' }} WIB
                            </dd>
                        </div>
                        <div class="rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2">
                            <dt class="text-slate-500">Berlaku hingga</dt>
                            <dd class="mt-0.5 font-medium {{ $isCodeExpired ? 'text-rose-700' : 'text-slate-800' }}">
                                {{ $order->pickup_code_expires_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') ?? '-' }} WIB
                            </dd>
                        </div>
                    </dl>

                    @if ($isCodeExpired)
                        <div class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800" role="alert">
                            Masa berlaku kode serah terima telah habis. Terbitkan kode baru sebelum mengambil pesanan di toko.
                        </div>
                    @else
                        <p class="text-xs text-slate-500">
                            Kode ini bersifat unik dan hanya berlaku satu kali hingga serah terima divalidasi oleh penjual.
                        </p>
                    @endif

                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        @if ($isCodeExpired)
                            <form method="POST" action="{{ route('orders.handover.issue', $order) }}">
                                @csrf
                                <input type="hidden" name="code_type" value="{{ $codeType }}">
                                <input type="hidden" name="regenerate" value="1">
                                <button type="submit" class="rounded-md bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                                    Terbitkan Kode Baru
                                </button>
                            </form>
                        @endif

                        @php $altType = $isOtp ? \App\Models\Order::CODE_TYPE_QR : \App\Models\Order::CODE_TYPE_OTP; @endphp
                        <form method="POST" action="{{ route('orders.handover.issue', $order) }}">
                            @csrf
                            <input type="hidden" name="code_type" value="{{ $altType }}">
                            <input type="hidden" name="regenerate" value="1">
                            <button type="submit" class="rounded-md border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Ganti ke {{ $altType === 'otp' ? 'Kode OTP' : 'QR Code' }}
                            </button>
                        </form>

                        @if (! request()->routeIs('orders.handover.show'))
                            <a href="{{ route('orders.handover.show', $order) }}" class="rounded-md border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                                Buka Halaman QR/OTP
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @else
            <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                <p class="font-semibold">Kode serah terima belum diterbitkan.</p>
                <p class="mt-1 text-xs text-amber-800">
                    Pilih jenis kode yang ingin Anda tunjukkan kepada penjual saat pengambilan pesanan di toko.
                </p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('orders.handover.issue', $order) }}">
                        @csrf
                        <input type="hidden" name="code_type" value="{{ \App\Models\Order::CODE_TYPE_QR }}">
                        <button type="submit" class="rounded-md bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">
                            Buat QR Code
                        </button>
                    </form>
                    <form method="POST" action="{{ route('orders.handover.issue', $order) }}">
                        @csrf
                        <input type="hidden" name="code_type" value="{{ \App\Models\Order::CODE_TYPE_OTP }}">
                        <button type="submit" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Buat Kode OTP 6 Digit
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </section>
@elseif ($isCompleted)
    <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="judul-serah-terima-selesai">
        <div class="flex items-start gap-3">
            <span aria-hidden="true" class="flex size-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 font-bold text-emerald-800">✓</span>
            <div class="flex-1">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 id="judul-serah-terima-selesai" class="text-base font-bold text-slate-900">
                        Pesanan Selesai Diserahkan
                    </h3>
                    <span class="status-chip bg-emerald-100 text-emerald-800">Completed</span>
                </div>
                <p class="mt-1 text-xs text-slate-600">
                    Serah terima pesanan di toko mitra telah divalidasi menggunakan kode <strong>{{ strtoupper($order->code_type ?? 'qr') }}</strong>.
                </p>
                <dl class="mt-3 grid gap-3 text-xs sm:grid-cols-2">
                    <div class="rounded-lg border border-slate-100 bg-slate-50 px-3 py-2">
                        <dt class="text-slate-500">Waktu serah terima tercatat</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">
                            {{ $order->completed_at?->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i:s') ?? '-' }} WIB
                        </dd>
                    </div>
                    <div class="rounded-lg border border-slate-100 bg-slate-50 px-3 py-2">
                        <dt class="text-slate-500">Diverifikasi oleh</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">
                            {{ $order->pickupVerifier?->name ?? 'Staf Toko Mitra' }}
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </section>
@endif
