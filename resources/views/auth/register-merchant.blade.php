<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PanganKita — Daftar Merchant</title>
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <style>
        :root { color-scheme: light; }
        body { font-family: "Inter", ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; }
        :focus-visible { outline: 2px solid #047857; outline-offset: 2px; border-radius: 0.25rem; }
        .skip-link { position: absolute; left: -9999px; top: 0; z-index: 50; }
        .skip-link:focus-visible { left: 1rem; top: 1rem; padding: 0.5rem 1rem; border-radius: 0.5rem; background-color: #047857; color: #fff; font-size: 0.875rem; font-weight: 600; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800">
    <a href="#main" class="skip-link">Lewati ke konten utama</a>
    @php
        $input = 'mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500';
    @endphp
    <main id="main" tabindex="-1" class="mx-auto max-w-3xl px-4 py-10">
        <div class="flex items-center gap-2">
            <span class="flex size-10 items-center justify-center rounded-lg bg-emerald-700 text-sm font-bold text-white">PK</span>
            <span class="text-lg font-semibold text-slate-900">PanganKita</span>
        </div>

        <div class="mt-6">
            <h1 class="text-2xl font-bold text-slate-900">Daftar sebagai merchant</h1>
            <p class="mt-1 text-sm text-slate-600">Akun bisa dipakai berjualan setelah dokumen legalitas diverifikasi Admin.</p>
        </div>

        @if ($errors->any())
            <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                Ada {{ $errors->count() }} isian yang perlu diperbaiki. Periksa kolom bertanda merah di bawah.
            </div>
        @endif

        <form method="POST" action="{{ route('merchant.register') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
            @csrf

            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-slate-900">Data akun</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="text-sm font-medium text-slate-700" for="name">Nama penanggung jawab</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required class="{{ $input }}">
                        @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="email">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required class="{{ $input }}">
                        @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="phone">Nomor WhatsApp</label>
                        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx" required class="{{ $input }}">
                        @error('phone') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="password">Kata sandi</label>
                        <input id="password" name="password" type="password" placeholder="Minimal 8 karakter" required class="{{ $input }}">
                        @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="password_confirmation">Ulangi kata sandi</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required class="{{ $input }}">
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-slate-900">Profil toko</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="text-sm font-medium text-slate-700" for="store_name">Nama usaha</label>
                        <input id="store_name" name="store_name" type="text" value="{{ old('store_name') }}" required class="{{ $input }}">
                        @error('store_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-sm font-medium text-slate-700" for="address">Alamat lengkap</label>
                        <textarea id="address" name="address" rows="2" required class="{{ $input }}">{{ old('address') }}</textarea>
                        @error('address') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="city">Kota / kabupaten</label>
                        <input id="city" name="city" type="text" value="{{ old('city') }}" required class="{{ $input }}">
                        @error('city') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="district">Kecamatan</label>
                        <input id="district" name="district" type="text" value="{{ old('district') }}" required class="{{ $input }}">
                        @error('district') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="business_category">Kategori usaha</label>
                        <select id="business_category" name="business_category" required class="{{ $input }}">
                            @foreach ($categories as $category)
                                <option value="{{ $category }}" @selected(old('business_category') === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                        @error('business_category') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="operating_hours">Jam operasional</label>
                        <input id="operating_hours" name="operating_hours" type="text" value="{{ old('operating_hours') }}" placeholder="08.00 – 21.00" class="{{ $input }}">
                        @error('operating_hours') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <span class="text-sm font-medium text-slate-700">Koordinat lokasi toko</span>
                        <div class="mt-1 grid gap-2 sm:grid-cols-2">
                            <div>
                                <label class="sr-only" for="latitude">Latitude</label>
                                <input id="latitude" name="latitude" type="text" inputmode="decimal" value="{{ old('latitude') }}" placeholder="Latitude, mis. -6.8915" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                                @error('latitude') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="sr-only" for="longitude">Longitude</label>
                                <input id="longitude" name="longitude" type="text" inputmode="decimal" value="{{ old('longitude') }}" placeholder="Longitude, mis. 107.6107" required class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                                @error('longitude') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Diisi manual. Dipakai untuk filter "toko terdekat" pembeli dan diperiksa Admin.</p>
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <h2 class="text-sm font-semibold text-slate-900">Dokumen legalitas</h2>
                <div class="mt-4 space-y-4">
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="legal_doc">NIB / SIUP / izin usaha</label>
                        <input id="legal_doc" name="legal_doc" type="file" accept=".pdf,.jpg,.jpeg,application/pdf,image/jpeg" required class="mt-1 block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border file:border-slate-300 file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-700">
                        <p class="mt-1 text-xs text-slate-500">PDF atau JPG, maksimal 5 MB.</p>
                        @error('legal_doc') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-700" for="store_photo">Foto toko tampak depan <span class="font-normal text-slate-500">(opsional)</span></label>
                        <input id="store_photo" name="store_photo" type="file" accept=".jpg,.jpeg,image/jpeg" class="mt-1 block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border file:border-slate-300 file:bg-white file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-slate-700">
                        <p class="mt-1 text-xs text-slate-500">JPG, maksimal 5 MB.</p>
                        @error('store_photo') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="mt-3 text-xs text-slate-500">Merchant belum dapat menjual sampai status berubah menjadi <span class="font-semibold text-slate-700">verified</span>.</p>
            </section>

            <div class="flex flex-wrap gap-2">
                <button type="submit" class="rounded-md bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">Daftar &amp; Ajukan Verifikasi</button>
                <a href="{{ route('login') }}" class="rounded-md border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            </div>
        </form>
    </main>
</body>
</html>
