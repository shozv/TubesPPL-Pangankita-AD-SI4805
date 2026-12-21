<!DOCTYPE html>
<html lang="id" class="antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Pembeli | PanganKita</title>
    @include('partials.head-assets')
</head>
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'aria-invalid=true aria-describedby=' . $field . '-error' : '';
    $labelClass = 'block text-base text-redup';
    $inputClass = 'kolom mt-1 h-12 w-full px-4 text-base caret-brand-800';
    $errorClass = 'mt-1 empty:mt-0 text-sm text-rose-700';
@endphp
<body class="min-h-[100dvh] bg-white font-sans text-tinta md:grid md:grid-cols-[minmax(0,42fr)_minmax(0,58fr)]">
    <a href="#main" class="skip-link">Lewati ke konten utama</a>

    <div class="panel-gelap flex flex-col justify-between bg-brand-800 px-6 py-6 text-white md:sticky md:top-0 md:h-[100dvh] md:p-8 lg:p-10">
        <header>
            <a href="{{ route('login') }}" class="flex min-h-11 w-fit items-center gap-2.5 rounded hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white active:translate-y-px">
                <span aria-hidden="true" class="flex size-10 items-center justify-center rounded-lg bg-white text-base font-black text-brand-800">PK</span>
                <span class="text-xl font-extrabold">PanganKita</span>
            </a>
        </header>

        <div class="my-6 md:my-10">
            <p class="text-3xl font-black leading-[1.2] md:text-[40px]" style="text-wrap: balance;">
                Belanja pangan layak dengan harga hemat.
            </p>
            <p class="mt-3 hidden text-base leading-[1.55] text-brand-300 md:block" style="text-wrap: pretty;">
                Pesan produk mendekati tanggal kedaluwarsa dari toko terverifikasi, lalu ambil langsung di toko dengan kode QR atau OTP.
            </p>
        </div>

        <footer class="hidden text-sm text-brand-300 md:block">&copy; {{ now()->year }} PanganKita</footer>
    </div>

    <main id="main" tabindex="-1" class="flex flex-col justify-center px-6 py-8 sm:px-10 md:py-12">
        <div class="mx-auto w-full max-w-[440px]">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <a href="{{ route('login') }}" class="tautan inline-flex min-h-11 items-center rounded text-sm font-bold">Kembali ke halaman masuk</a>
                <span class="text-sm text-redup">Akun langsung aktif</span>
            </div>

            <h1 class="mt-2 text-[27px] font-extrabold leading-[1.22] text-tinta">Daftar sebagai pembeli</h1>
            <p class="mt-1 text-base text-redup">Setelah daftar, Anda bisa berbelanja produk clearance dari toko terverifikasi.</p>

            @if ($errors->any())
                <div class="mt-5 rounded-lg border border-rose-500 bg-rose-100 px-4 py-3 text-sm font-bold text-rose-800" role="alert">
                    Ada {{ $errors->count() }} isian yang perlu diperbaiki. Periksa kolom yang diberi pesan di bawah.
                </div>
            @endif

            <form method="POST" action="{{ route('buyer.register') }}" class="mt-6 space-y-4">
                @csrf

                <div>
                    <label for="name" class="{{ $labelClass }}">Nama lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="100" autocomplete="name" {!! $invalid('name') !!} class="{{ $inputClass }}">
                    <p id="name-error" class="{{ $errorClass }}" aria-live="polite">@error('name'){{ $message }}@enderror</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="email" class="{{ $labelClass }}">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" placeholder="nama@contoh.com" {!! $invalid('email') !!} class="{{ $inputClass }}">
                        <p id="email-error" class="{{ $errorClass }}" aria-live="polite">@error('email'){{ $message }}@enderror</p>
                    </div>
                    <div>
                        <label for="phone" class="{{ $labelClass }}">Nomor WhatsApp</label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required maxlength="20" autocomplete="tel" inputmode="tel" placeholder="08xxxxxxxxxx" {!! $invalid('phone') !!} class="{{ $inputClass }}">
                        <p id="phone-error" class="{{ $errorClass }}" aria-live="polite">@error('phone'){{ $message }}@enderror</p>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="{{ $labelClass }}">Kata sandi (min. 8)</label>
                        <div class="relative">
                            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" {!! $invalid('password') !!} class="kolom mt-1 h-12 w-full pl-4 pr-28 text-base caret-brand-800">
                            <button type="button" data-password-toggle="#password" aria-controls="password" class="absolute bottom-0 right-0 h-12 min-w-11 rounded-r px-3.5 text-sm font-bold text-redup hover:text-tinta hover:underline">Tampilkan</button>
                        </div>
                        <p id="password-error" class="{{ $errorClass }}" aria-live="polite">@error('password'){{ $message }}@enderror</p>
                    </div>
                    <div>
                        <label for="password_confirmation" class="{{ $labelClass }}">Ulangi kata sandi</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" {!! $invalid('password_confirmation') !!} class="{{ $inputClass }}">
                        <p id="password_confirmation-error" class="{{ $errorClass }}" aria-live="polite">@error('password_confirmation'){{ $message }}@enderror</p>
                    </div>
                </div>

                <div class="space-y-3 pt-2">
                    <button type="submit" class="tombol-utama h-11 w-full">Daftar dan masuk</button>
                </div>
            </form>

            <p class="mt-4 text-sm text-redup">
                Ingin menjual stok pangan toko?
                <a href="{{ route('merchant.register') }}" class="tautan inline-flex min-h-11 items-center rounded font-bold">Daftar sebagai merchant</a>
            </p>
        </div>
    </main>
</body>
</html>
