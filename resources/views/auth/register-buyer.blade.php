<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Pembeli | PanganKita</title>
    @include('partials.head-assets')
</head>
<body class="bg-slate-50 text-slate-800">
    <a href="#main" class="skip-link">Lewati ke konten utama</a>
    @php
        $input = fn (string $field) => 'mt-1.5 w-full rounded-md border px-3.5 py-2.5 text-base focus:border-emerald-700 sm:text-sm '
            . ($errors->has($field) ? 'border-rose-500' : 'border-slate-300');
        $invalid = fn (string $field) => $errors->has($field) ? 'aria-invalid=true aria-describedby=' . $field . '-error' : '';
        $label = 'text-sm font-medium text-slate-800';
    @endphp

    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-xl items-center justify-between gap-4 px-4 py-4">
            <a href="{{ route('login') }}" class="flex items-center gap-2">
                <span aria-hidden="true" class="flex size-9 items-center justify-center rounded-lg bg-emerald-700 text-sm font-bold text-white">PK</span>
                <span class="font-semibold text-slate-900">PanganKita</span>
            </a>
            <p class="text-sm text-slate-600">
                <span class="hidden sm:inline">Sudah punya akun?</span>
                <a href="{{ route('login') }}" class="tap-target ml-1 inline-flex items-center rounded-md border border-slate-300 px-3 py-1.5 font-medium text-slate-800 hover:border-emerald-700 hover:text-emerald-800">Masuk</a>
            </p>
        </div>
    </header>

    <main id="main" tabindex="-1" class="mx-auto max-w-xl px-4 py-10">
        <h1 class="title-display text-3xl sm:text-4xl">Daftar sebagai pembeli</h1>
        <p class="mt-2 text-base text-slate-600">Akun langsung aktif. Setelah daftar, Anda bisa berbelanja produk clearance dari toko terverifikasi.</p>

        @if ($errors->any())
            <div class="mt-6 border-l-4 border-rose-600 bg-white px-4 py-3 text-sm text-rose-800" role="alert">
                Ada {{ $errors->count() }} isian yang perlu diperbaiki. Periksa kolom bertanda merah di bawah.
            </div>
        @endif

        <form method="POST" action="{{ route('buyer.register') }}" class="mt-6 space-y-6">
            @csrf

            <section class="rounded-xl border border-slate-200 bg-white p-6">
                <h2 class="text-base font-semibold text-slate-900">Data akun</h2>
                <div class="mt-4 grid gap-4">
                    <div>
                        <label class="{{ $label }}" for="name">Nama lengkap</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="100" autocomplete="name" {!! $invalid('name') !!} class="{{ $input('name') }}">
                        @error('name') <p id="name-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}" for="email">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" placeholder="nama@contoh.com" {!! $invalid('email') !!} class="{{ $input('email') }}">
                        @error('email') <p id="email-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}" for="phone">Nomor WhatsApp</label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required maxlength="20" autocomplete="tel" inputmode="tel" placeholder="08xxxxxxxxxx" {!! $invalid('phone') !!} class="{{ $input('phone') }}">
                        @error('phone') <p id="phone-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}" for="password">Kata sandi</label>
                        <div class="relative">
                            <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" {!! $invalid('password') !!} class="{{ $input('password') }} pr-28">
                            <button type="button" data-password-toggle="#password" aria-controls="password" class="absolute bottom-0 right-0 top-1.5 px-3.5 text-sm font-medium text-slate-600 hover:text-slate-900">Tampilkan</button>
                        </div>
                        @error('password') <p id="password-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}" for="password_confirmation">Ulangi kata sandi</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" placeholder="Ketik ulang kata sandi" class="{{ $input('password_confirmation') }}">
                    </div>
                </div>
            </section>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="rounded-md bg-emerald-700 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-800">Daftar dan masuk</button>
                <a href="{{ route('login') }}" class="tap-target rounded-md border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            </div>
            <p class="text-sm text-slate-600">
                Ingin berjualan? <a href="{{ route('merchant.register') }}" class="font-medium text-emerald-700 hover:underline">Daftar sebagai merchant</a>
            </p>
        </form>
    </main>
</body>
</html>
