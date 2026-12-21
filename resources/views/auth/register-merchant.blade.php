<!DOCTYPE html>
<html lang="id" class="antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Merchant | PanganKita</title>
    @include('partials.head-assets')
</head>
@php
    $invalid = fn (string $field) => $errors->has($field) ? 'aria-invalid=true aria-describedby=' . $field . '-error' : '';
    $labelClass = 'block text-base text-redup';
    $inputClass = 'kolom mt-1 h-12 w-full px-4 text-base caret-brand-800';
    $errorClass = 'mt-1 text-sm text-rose-700';
    $steps = [
        ['name', 'email', 'phone', 'password', 'password_confirmation'],
        ['store_name', 'address', 'city', 'district', 'business_category', 'operating_hours', 'latitude', 'longitude'],
        ['legal_doc', 'store_photo'],
    ];
    // Bila server menolak isian, form dibuka langsung di langkah pertama yang berisi field bermasalah.
    $startStep = collect($steps)->search(fn ($fields) => $errors->hasAny($fields));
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

        <div class="my-4 md:my-10">
            <p class="text-2xl font-black leading-[1.2] md:text-[32px] lg:text-[36px]" style="text-wrap: balance;">
                Jual stok pangan layak sebelum kedaluwarsa.
            </p>
            <p class="mt-3 hidden text-[15px] leading-[1.55] text-brand-300 md:block" style="text-wrap: pretty;">
                Atur diskon otomatis berdasarkan sisa hari dan kelola pengambilan pesanan langsung dari toko.
            </p>
        </div>

        <footer class="hidden text-sm text-brand-300 md:block">&copy; {{ now()->year }} PanganKita</footer>
    </div>

    <main id="main" tabindex="-1" class="flex flex-col justify-center px-6 py-8 sm:px-10 md:py-12">
        <div class="mx-auto w-full max-w-[500px]">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <a href="{{ route('login') }}" class="tautan inline-flex min-h-11 items-center rounded text-sm font-bold">Kembali ke halaman masuk</a>
                <span class="text-sm text-redup">Khusus pemilik usaha pangan</span>
            </div>

            <h1 class="mt-3 text-[27px] font-extrabold leading-[1.22] text-tinta" style="text-wrap: balance;">Daftar sebagai merchant</h1>
            <p class="mt-1 text-base text-redup">Toko bisa mulai berjualan setelah dokumen legalitas diverifikasi Admin.</p>

            @if ($errors->any())
                <div class="mt-5 rounded-lg border border-rose-500 bg-rose-100 px-4 py-3 text-sm font-bold text-rose-800" role="alert">
                    Ada {{ $errors->count() }} isian yang perlu diperbaiki. Periksa kolom bertanda merah.
                </div>
            @endif

            <form id="form-daftar-merchant" method="POST" action="{{ route('merchant.register') }}" enctype="multipart/form-data"
                  data-start-step="{{ $startStep === false ? 0 : $startStep }}" @if ($startStep !== false) data-has-errors @endif class="mt-5">
                @csrf

                <div data-step-progress hidden>
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <p data-step-info class="shrink-0 font-extrabold text-brand-800" aria-live="polite">Langkah 1 dari 3</p>
                        <p class="text-right text-redup">Ditinjau Admin sebelum toko aktif</p>
                    </div>
                    <div class="mb-7 mt-2.5 flex gap-2" aria-hidden="true">
                        <span data-bar class="h-1.5 flex-1 rounded-full bg-brand-800"></span>
                        <span data-bar class="h-1.5 flex-1 rounded-full bg-slate-200"></span>
                        <span data-bar class="h-1.5 flex-1 rounded-full bg-slate-200"></span>
                    </div>
                </div>

                <section data-step class="space-y-4">
                    <h2 tabindex="-1" class="text-lg font-extrabold text-tinta focus:outline-none">1. Data penanggung jawab &amp; akun</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="name" class="{{ $labelClass }}">Nama penanggung jawab</label>
                            <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="100" autocomplete="name" placeholder="Nama lengkap sesuai KTP" {!! $invalid('name') !!} class="{{ $inputClass }}">
                            @error('name') <p id="name-error" class="{{ $errorClass }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="email" class="{{ $labelClass }}">Email</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" placeholder="nama@contoh.com" {!! $invalid('email') !!} class="{{ $inputClass }}">
                            @error('email') <p id="email-error" class="{{ $errorClass }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="phone" class="{{ $labelClass }}">Nomor WhatsApp</label>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required maxlength="20" autocomplete="tel" inputmode="tel" placeholder="08xxxxxxxxxx" {!! $invalid('phone') !!} class="{{ $inputClass }}">
                            @error('phone') <p id="phone-error" class="{{ $errorClass }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="password" class="{{ $labelClass }}">Kata sandi (min. 8)</label>
                            <div class="relative">
                                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" {!! $invalid('password') !!} class="kolom mt-1 h-12 w-full pl-4 pr-28 text-base caret-brand-800">
                                <button type="button" data-password-toggle="#password" aria-controls="password" class="absolute bottom-0 right-0 h-12 min-w-11 rounded-r px-3.5 text-sm font-bold text-redup hover:text-tinta hover:underline">Tampilkan</button>
                            </div>
                            @error('password') <p id="password-error" class="{{ $errorClass }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="password_confirmation" class="{{ $labelClass }}">Ulangi kata sandi</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" class="{{ $inputClass }}">
                        </div>
                    </div>
                </section>

                <section data-step class="mt-8 space-y-4">
                    <h2 tabindex="-1" class="text-lg font-extrabold text-tinta focus:outline-none">2. Profil &amp; lokasi toko</h2>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="store_name" class="{{ $labelClass }}">Nama usaha</label>
                            <input id="store_name" name="store_name" type="text" value="{{ old('store_name') }}" required maxlength="255" autocomplete="organization" {!! $invalid('store_name') !!} class="{{ $inputClass }}">
                            @error('store_name') <p id="store_name-error" class="{{ $errorClass }}">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address" class="{{ $labelClass }}">Alamat lengkap</label>
                            <textarea id="address" name="address" rows="2" required maxlength="255" autocomplete="street-address" {!! $invalid('address') !!} class="kolom mt-1 w-full px-4 py-3 text-base caret-brand-800">{{ old('address') }}</textarea>
                            @error('address') <p id="address-error" class="{{ $errorClass }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="city" class="{{ $labelClass }}">Kota / kabupaten</label>
                            <input id="city" name="city" type="text" value="{{ old('city') }}" required maxlength="255" {!! $invalid('city') !!} class="{{ $inputClass }}">
                            @error('city') <p id="city-error" class="{{ $errorClass }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="district" class="{{ $labelClass }}">Kecamatan</label>
                            <input id="district" name="district" type="text" value="{{ old('district') }}" required maxlength="255" {!! $invalid('district') !!} class="{{ $inputClass }}">
                            @error('district') <p id="district-error" class="{{ $errorClass }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="business_category" class="{{ $labelClass }}">Kategori usaha</label>
                            <select id="business_category" name="business_category" required {!! $invalid('business_category') !!} class="kolom mt-1 h-12 w-full px-3.5 text-base">
                                <option value="">Pilih kategori</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category }}" @selected(old('business_category') === $category)>{{ $category }}</option>
                                @endforeach
                            </select>
                            @error('business_category') <p id="business_category-error" class="{{ $errorClass }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="operating_hours" class="{{ $labelClass }}">Jam operasional (opsional)</label>
                            <input id="operating_hours" name="operating_hours" type="text" value="{{ old('operating_hours') }}" maxlength="100" placeholder="08.00 - 21.00" {!! $invalid('operating_hours') !!} class="{{ $inputClass }}">
                            @error('operating_hours') <p id="operating_hours-error" class="{{ $errorClass }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="latitude" class="{{ $labelClass }}">Latitude</label>
                            <input id="latitude" name="latitude" type="text" inputmode="decimal" value="{{ old('latitude') }}" placeholder="Contoh: -6.8915" required aria-describedby="koordinat-hint" {!! $invalid('latitude') !!} class="{{ $inputClass }} angka">
                            @error('latitude') <p id="latitude-error" class="{{ $errorClass }}">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="longitude" class="{{ $labelClass }}">Longitude</label>
                            <input id="longitude" name="longitude" type="text" inputmode="decimal" value="{{ old('longitude') }}" placeholder="Contoh: 107.6107" required aria-describedby="koordinat-hint" {!! $invalid('longitude') !!} class="{{ $inputClass }} angka">
                            @error('longitude') <p id="longitude-error" class="{{ $errorClass }}">{{ $message }}</p> @enderror
                        </div>
                        <p id="koordinat-hint" class="text-sm text-redup sm:col-span-2">Diisi manual. Dipakai untuk filter toko terdekat di katalog pembeli dan diperiksa Admin.</p>
                    </div>
                </section>

                <section data-step class="mt-8 space-y-4">
                    <h2 tabindex="-1" class="text-lg font-extrabold text-tinta focus:outline-none">3. Dokumen verifikasi usaha</h2>
                    @foreach ([
                        ['legal_doc', 'NIB / SIUP / izin usaha', 'Format PDF atau JPG, maksimal 5 MB (wajib).', '.pdf,.jpg,.jpeg,application/pdf,image/jpeg', true],
                        ['store_photo', 'Foto tampak depan toko (opsional)', 'Format JPG, maksimal 5 MB.', '.jpg,.jpeg,image/jpeg', false],
                    ] as [$field, $title, $hint, $accept, $required])
                        <div class="kotak-unggah rounded-lg border border-dashed {{ $errors->has($field) ? 'border-rose-500 bg-[#FFF5F7]' : 'border-garis bg-[#F7FAFA]' }} p-5 transition-colors duration-150">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-base font-extrabold text-tinta">{{ $title }}</p>
                                    <p class="mt-0.5 text-sm text-redup">{{ $hint }}</p>
                                </div>
                                <div>
                                    <input id="{{ $field }}" name="{{ $field }}" type="file" accept="{{ $accept }}" @if ($required) required @endif aria-label="{{ $title }}" {!! $invalid($field) !!} class="peer sr-only">
                                    <label for="{{ $field }}" class="tombol-garis cursor-pointer px-5 text-sm peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-800">Pilih berkas</label>
                                </div>
                            </div>
                            <p id="{{ $field }}-nama" class="mt-3 break-all text-sm font-semibold text-redup">Belum ada berkas dipilih</p>
                            @error($field) <p id="{{ $field }}-error" class="{{ $errorClass }}">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                    <p class="text-sm text-redup">Berkas perlu dipilih ulang bila ada isian lain yang ditolak. Toko belum dapat menjual sampai status berubah menjadi <span class="font-bold text-tinta">Terverifikasi</span>.</p>
                </section>

                <div class="mt-7 flex flex-wrap items-center justify-between gap-3">
                    <button type="button" data-back hidden class="tombol-garis px-6">Kembali</button>
                    <button type="button" data-next hidden class="tombol-utama ml-auto min-w-[160px] px-8">Lanjut</button>
                    <button type="submit" data-submit class="tombol-utama ml-auto min-w-[160px] px-8">Daftar dan ajukan verifikasi</button>
                </div>
            </form>
        </div>
    </main>

    <script>
        // Form tetap satu <form>; langkah hanya menyembunyikan bagian. Tanpa JavaScript semua bagian tampil.
        (() => {
            const form = document.getElementById('form-daftar-merchant');
            const steps = [...form.querySelectorAll('[data-step]')];
            const bars = form.querySelectorAll('[data-bar]');
            const back = form.querySelector('[data-back]');
            const next = form.querySelector('[data-next]');
            const submit = form.querySelector('[data-submit]');
            const fieldsOf = (step) => [...step.querySelectorAll('input, select, textarea')];
            let at = 0;

            const show = (n, focus) => {
                at = n;
                steps.forEach((step, i) => {
                    step.hidden = i !== n;
                    step.classList.remove('mt-8');
                });
                bars.forEach((bar, i) => {
                    bar.classList.toggle('bg-brand-800', i <= n);
                    bar.classList.toggle('bg-slate-200', i > n);
                });
                form.querySelector('[data-step-info]').textContent = 'Langkah ' + (n + 1) + ' dari ' + steps.length;
                back.hidden = n === 0;
                next.hidden = n === steps.length - 1;
                submit.hidden = n !== steps.length - 1;
                if (focus) steps[n].querySelector('h2').focus();
            };

            next.addEventListener('click', () => {
                const invalid = fieldsOf(steps[at]).find((field) => !field.checkValidity());
                if (invalid) {
                    invalid.reportValidity();
                    return;
                }
                show(at + 1, true);
            });
            back.addEventListener('click', () => show(at - 1, true));

            // Field kosong di langkah tersembunyi (mis. kata sandi setelah ditolak server) dibuka dulu agar pesannya terlihat.
            submit.addEventListener('click', (event) => {
                const invalid = steps.flatMap(fieldsOf).find((field) => !field.checkValidity());
                if (!invalid) return;
                event.preventDefault();
                show(steps.findIndex((step) => step.contains(invalid)));
                invalid.reportValidity();
            });

            form.querySelector('[data-step-progress]').hidden = false;
            show(Number(form.dataset.startStep) || 0, form.hasAttribute('data-has-errors'));
        })();
    </script>
</body>
</html>
