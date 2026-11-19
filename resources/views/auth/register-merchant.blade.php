<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Merchant | PanganKita</title>
    @include('partials.head-assets')
</head>
<body class="bg-slate-50 text-slate-800">
    <a href="#main" class="skip-link">Lewati ke konten utama</a>
    @php
        $input = fn (string $field) => 'mt-1.5 w-full rounded-md border px-3.5 py-2.5 text-base focus:border-emerald-700 sm:text-sm '
            . ($errors->has($field) ? 'border-rose-500' : 'border-slate-300');
        $invalid = fn (string $field) => $errors->has($field) ? 'aria-invalid=true aria-describedby=' . $field . '-error' : '';
        $label = 'text-sm font-medium text-slate-800';
        $hint = 'mt-1 text-xs text-slate-600';
    @endphp

    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-3xl items-center justify-between gap-4 px-4 py-4">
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

    <main id="main" tabindex="-1" class="mx-auto max-w-3xl px-4 py-10">
        <h1 class="title-display text-3xl sm:text-4xl">Daftar sebagai merchant</h1>
        <p class="mt-2 text-base text-slate-600">Akun bisa dipakai berjualan setelah dokumen legalitas diverifikasi Admin.</p>

        <ol aria-label="Tahapan pendaftaran" class="mt-6 flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 text-sm">
            <li aria-current="step" class="flex items-center gap-2"><span aria-hidden="true" class="flex size-7 items-center justify-center rounded-full bg-emerald-700 text-xs font-bold text-white">1</span><span class="font-medium text-slate-900">Isi data dan dokumen</span></li>
            <li aria-hidden="true" class="hidden h-px flex-1 bg-slate-200 sm:block"></li>
            <li class="flex items-center gap-2"><span aria-hidden="true" class="flex size-7 items-center justify-center rounded-full bg-slate-200 text-xs font-bold text-slate-700">2</span><span class="text-slate-600">Ditinjau Admin</span></li>
            <li aria-hidden="true" class="hidden h-px flex-1 bg-slate-200 sm:block"></li>
            <li class="flex items-center gap-2"><span aria-hidden="true" class="flex size-7 items-center justify-center rounded-full bg-slate-200 text-xs font-bold text-slate-700">3</span><span class="text-slate-600">Mulai berjualan</span></li>
        </ol>

        @if ($errors->any())
            <div class="mt-6 border-l-4 border-rose-600 bg-white px-4 py-3 text-sm text-rose-800" role="alert">
                Ada {{ $errors->count() }} isian yang perlu diperbaiki. Periksa kolom bertanda merah di bawah.
            </div>
        @endif

        <form method="POST" action="{{ route('merchant.register') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
            @csrf

            <section class="rounded-xl border border-slate-200 bg-white p-6">
                <h2 class="text-base font-semibold text-slate-900">Data akun</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="{{ $label }}" for="name">Nama penanggung jawab</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="100" autocomplete="name" placeholder="Nama lengkap sesuai KTP" {!! $invalid('name') !!} class="{{ $input('name') }}">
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

            <section class="rounded-xl border border-slate-200 bg-white p-6">
                <h2 class="text-base font-semibold text-slate-900">Profil toko</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="{{ $label }}" for="store_name">Nama usaha</label>
                        <input id="store_name" name="store_name" type="text" value="{{ old('store_name') }}" required maxlength="255" autocomplete="organization" {!! $invalid('store_name') !!} class="{{ $input('store_name') }}">
                        @error('store_name') <p id="store_name-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="{{ $label }}" for="address">Alamat lengkap</label>
                        <textarea id="address" name="address" rows="2" required maxlength="255" autocomplete="street-address" {!! $invalid('address') !!} class="{{ $input('address') }}">{{ old('address') }}</textarea>
                        @error('address') <p id="address-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}" for="city">Kota / kabupaten</label>
                        <input id="city" name="city" type="text" value="{{ old('city') }}" required maxlength="255" {!! $invalid('city') !!} class="{{ $input('city') }}">
                        @error('city') <p id="city-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}" for="district">Kecamatan</label>
                        <input id="district" name="district" type="text" value="{{ old('district') }}" required maxlength="255" {!! $invalid('district') !!} class="{{ $input('district') }}">
                        @error('district') <p id="district-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}" for="business_category">Kategori usaha</label>
                        <select id="business_category" name="business_category" required {!! $invalid('business_category') !!} class="{{ $input('business_category') }} bg-white">
                            @foreach ($categories as $category)
                                <option value="{{ $category }}" @selected(old('business_category') === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                        @error('business_category') <p id="business_category-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="{{ $label }}" for="operating_hours">Jam operasional <span class="font-normal text-slate-600">(opsional)</span></label>
                        <input id="operating_hours" name="operating_hours" type="text" value="{{ old('operating_hours') }}" maxlength="100" placeholder="08.00 – 21.00" {!! $invalid('operating_hours') !!} class="{{ $input('operating_hours') }}">
                        @error('operating_hours') <p id="operating_hours-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <fieldset class="sm:col-span-2">
                        <legend class="{{ $label }}">Koordinat lokasi toko</legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="sr-only" for="latitude">Latitude</label>
                                <input id="latitude" name="latitude" type="text" inputmode="decimal" value="{{ old('latitude') }}" placeholder="Latitude, mis. -6.8915" required {!! $invalid('latitude') !!} class="{{ $input('latitude') }}">
                                @error('latitude') <p id="latitude-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="sr-only" for="longitude">Longitude</label>
                                <input id="longitude" name="longitude" type="text" inputmode="decimal" value="{{ old('longitude') }}" placeholder="Longitude, mis. 107.6107" required {!! $invalid('longitude') !!} class="{{ $input('longitude') }}">
                                @error('longitude') <p id="longitude-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <p class="{{ $hint }}">Diisi manual. Dipakai untuk filter "toko terdekat" pembeli dan diperiksa Admin.</p>
                    </fieldset>
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-6">
                <h2 class="text-base font-semibold text-slate-900">Dokumen legalitas</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl border-2 border-dashed {{ $errors->has('legal_doc') ? 'border-rose-400' : 'border-slate-300' }} px-4 py-6">
                        <label class="{{ $label }}" for="legal_doc">NIB / SIUP / izin usaha</label>
                        <p class="{{ $hint }}">PDF atau JPG, maksimal 5 MB.</p>
                        <input id="legal_doc" name="legal_doc" type="file" accept=".pdf,.jpg,.jpeg,application/pdf,image/jpeg" required {!! $invalid('legal_doc') !!} class="mt-3 block w-full text-sm text-slate-700 file:mr-3 file:rounded-md file:border file:border-slate-300 file:bg-white file:px-3 file:py-2 file:text-sm file:font-medium file:text-slate-800 hover:file:bg-slate-50">
                        @error('legal_doc') <p id="legal_doc-error" class="mt-2 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div class="rounded-xl border-2 border-dashed {{ $errors->has('store_photo') ? 'border-rose-400' : 'border-slate-300' }} px-4 py-6">
                        <label class="{{ $label }}" for="store_photo">Foto toko tampak depan <span class="font-normal text-slate-600">(opsional)</span></label>
                        <p class="{{ $hint }}">JPG, maksimal 5 MB.</p>
                        <input id="store_photo" name="store_photo" type="file" accept=".jpg,.jpeg,image/jpeg" {!! $invalid('store_photo') !!} class="mt-3 block w-full text-sm text-slate-700 file:mr-3 file:rounded-md file:border file:border-slate-300 file:bg-white file:px-3 file:py-2 file:text-sm file:font-medium file:text-slate-800 hover:file:bg-slate-50">
                        @error('store_photo') <p id="store_photo-error" class="mt-2 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="mt-4 text-sm text-slate-600">Berkas yang sudah dipilih perlu dipilih ulang bila ada isian lain yang ditolak. Toko belum dapat menjual sampai status berubah menjadi <span class="font-semibold text-slate-800">verified</span>.</p>
            </section>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="rounded-md bg-emerald-700 px-5 py-3 text-sm font-semibold text-white hover:bg-emerald-800">Daftar dan ajukan verifikasi</button>
                <a href="{{ route('login') }}" class="tap-target rounded-md border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            </div>
        </form>
    </main>
</body>
</html>
