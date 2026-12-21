{{-- Kartu kode serah terima QR/OTP pembeli: dipakai di halaman kode serah terima dan rincian pesanan. --}}
@php
    $isPaid = $order->isPaid();
    $isCompleted = $order->isCompleted();
    $hasCode = $order->hasPickupCode();
    $isCodeExpired = $order->isPickupCodeExpired();
    $codeType = $order->code_type ?? \App\Models\Order::CODE_TYPE_QR;
    $isOtp = $codeType === \App\Models\Order::CODE_TYPE_OTP;
    $altType = $isOtp ? \App\Models\Order::CODE_TYPE_QR : \App\Models\Order::CODE_TYPE_OTP;
    $waktu = fn ($date) => $date?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i');
@endphp

@if ($isPaid && $hasCode)
    <section aria-labelledby="judul-kode-serah-terima" class="rounded-2xl border border-[#D5DFDF] bg-white p-6">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[#D5DFDF] pb-4">
            <div>
                <h2 id="judul-kode-serah-terima" class="text-lg font-extrabold text-tinta">
                    Kode Verifikasi Pengambilan ({{ $isOtp ? 'OTP' : 'QR Code' }})
                </h2>
                <p class="mt-0.5 text-xs text-redup">
                    Tunjukkan kode ini kepada penjual di <strong class="text-tinta">{{ $order->merchant?->store_name ?? 'toko mitra' }}</strong>. Berlaku satu kali hingga penjual memvalidasi serah terima.
                </p>
            </div>
            @if ($isCodeExpired)
                <span class="chip chip-kritis">Kode kedaluwarsa</span>
            @else
                <span class="chip chip-brand">Aktif · Siap dipindai</span>
            @endif
        </div>

        <div class="mt-6 grid gap-6 md:grid-cols-[200px_minmax(0,1fr)] md:items-center">
            <div class="flex flex-col items-center justify-center rounded-xl border border-[#D5DFDF] bg-[#F7FAFA] p-4">
                @if ($isOtp)
                    <p class="text-xs font-bold uppercase tracking-wider text-redup">Kode OTP 6 Digit</p>
                    <div aria-label="Kode OTP {{ implode(' ', str_split((string) $order->pickup_code)) }}" class="mt-3 flex flex-wrap justify-center gap-1.5 {{ $isCodeExpired ? 'opacity-45' : '' }}">
                        @foreach (str_split((string) $order->pickup_code) as $digit)
                            <span aria-hidden="true" class="flex h-12 w-10 items-center justify-center rounded-lg border border-garis bg-white font-mono text-2xl font-black text-tinta">{{ $digit }}</span>
                        @endforeach
                    </div>
                @else
                    <div class="rounded bg-white p-2 {{ $isCodeExpired ? 'opacity-45' : '' }}">
                        {!! \App\Support\PickupQrSvg::render((string) $order->pickup_code, 168) !!}
                    </div>
                @endif
            </div>

            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#D5DFDF] bg-[#F7FAFA] p-3.5">
                    <div class="min-w-0">
                        <p class="text-xs font-bold uppercase tracking-wider text-redup">Kode teks {{ $isOtp ? 'OTP' : 'QR' }}</p>
                        <p class="mt-0.5 break-all font-mono text-base font-extrabold tracking-wider text-tinta" data-pickup-code-value>{{ $order->pickup_code }}</p>
                    </div>
                    <button type="button" data-copy-text="{{ $order->pickup_code }}" class="tombol-netral px-4 text-xs">Salin kode</button>
                </div>

                <dl class="grid gap-3 text-xs sm:grid-cols-2">
                    <div class="rounded-lg border border-[#D5DFDF] bg-[#F7FAFA] px-3 py-2.5">
                        <dt class="text-redup">Diterbitkan pada</dt>
                        <dd class="angka mt-0.5 font-extrabold text-tinta">{{ $waktu($order->pickup_code_issued_at) ?? '-' }} WIB</dd>
                    </div>
                    <div class="rounded-lg border border-[#D5DFDF] bg-[#F7FAFA] px-3 py-2.5">
                        <dt class="text-redup">Berlaku hingga</dt>
                        <dd class="angka mt-0.5 font-extrabold {{ $isCodeExpired ? 'text-[#9F1239]' : 'text-tinta' }}">{{ $waktu($order->pickup_code_expires_at) ?? '-' }} WIB</dd>
                    </div>
                </dl>

                @if ($isCodeExpired)
                    <p role="alert" class="rounded-lg border border-[#F43F5E] bg-[#FFE4E6] px-3.5 py-2.5 text-xs font-bold text-[#9F1239]">
                        Masa berlaku kode telah habis. Terbitkan kode baru sebelum datang ke toko.
                    </p>
                @endif

                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                    @if ($isCodeExpired)
                        <form method="POST" action="{{ route('orders.handover.issue', $order) }}">
                            @csrf
                            <input type="hidden" name="code_type" value="{{ $codeType }}">
                            <input type="hidden" name="regenerate" value="1">
                            <button type="submit" class="tombol-utama px-5 text-xs">Terbitkan Kode Baru</button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('orders.handover.issue', $order) }}">
                        @csrf
                        <input type="hidden" name="code_type" value="{{ $altType }}">
                        <input type="hidden" name="regenerate" value="1">
                        <button type="submit" class="tombol-garis px-5 text-xs">Ganti ke {{ $altType === 'otp' ? 'Kode OTP' : 'QR Code' }}</button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@elseif ($isPaid)
    <section class="rounded-2xl border border-[#F59E0B] bg-[#FEF3C7] p-6 text-[#92400E]">
        <h2 class="text-lg font-extrabold">Kode serah terima belum diterbitkan</h2>
        <p class="mt-1 text-sm">Pilih format kode verifikasi yang ingin Anda tunjukkan kepada penjual saat mengambil pesanan.</p>
        <div class="mt-4 flex flex-wrap gap-3">
            <form method="POST" action="{{ route('orders.handover.issue', $order) }}">
                @csrf
                <input type="hidden" name="code_type" value="{{ \App\Models\Order::CODE_TYPE_QR }}">
                <button type="submit" class="tombol-utama px-5 text-sm">Buat QR Code</button>
            </form>
            <form method="POST" action="{{ route('orders.handover.issue', $order) }}">
                @csrf
                <input type="hidden" name="code_type" value="{{ \App\Models\Order::CODE_TYPE_OTP }}">
                <button type="submit" class="tombol-netral px-5 text-sm">Buat Kode OTP 6 Digit</button>
            </form>
        </div>
    </section>
@elseif ($isCompleted)
    <section aria-labelledby="judul-serah-terima-selesai" class="rounded-2xl border border-[#D5DFDF] bg-white p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="judul-serah-terima-selesai" class="text-lg font-extrabold text-tinta">Pesanan Selesai Diserahkan</h2>
            <span class="chip chip-brand">Selesai</span>
        </div>
        <p class="mt-1 text-sm text-redup">Pengambilan pesanan telah divalidasi oleh penjual menggunakan {{ ($order->code_type ?? 'qr') === \App\Models\Order::CODE_TYPE_OTP ? 'kode OTP' : 'QR Code' }}.</p>
        <dl class="mt-4 grid gap-3 text-xs sm:grid-cols-2">
            <div class="rounded-lg border border-[#D5DFDF] bg-[#F7FAFA] px-3 py-2.5">
                <dt class="text-redup">Waktu serah terima tercatat</dt>
                <dd class="angka mt-0.5 font-extrabold text-tinta">{{ $order->completed_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i:s') ?? '-' }} WIB</dd>
            </div>
            <div class="rounded-lg border border-[#D5DFDF] bg-[#F7FAFA] px-3 py-2.5">
                <dt class="text-redup">Diverifikasi oleh</dt>
                <dd class="mt-0.5 font-extrabold text-tinta">{{ $order->pickupVerifier?->name ?? 'Staf toko mitra' }}</dd>
            </div>
        </dl>
    </section>
@endif
