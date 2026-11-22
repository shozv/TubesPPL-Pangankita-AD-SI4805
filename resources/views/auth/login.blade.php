<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | PanganKita</title>
    @include('partials.head-assets')
</head>
<body class="bg-white text-slate-800">
    <a href="#main" class="skip-link">Lewati ke konten utama</a>
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Panel merek. Angka diskon = aturan default aplikasi (25/50/70%); produk dan harga adalah ilustrasi. --}}
        <aside class="login-panel hidden flex-col justify-between gap-8 px-12 py-10 text-white lg:flex 2xl:px-16" aria-label="Tentang PanganKita">
            <div class="flex items-center gap-2.5">
                <span aria-hidden="true" class="flex size-10 items-center justify-center rounded-lg bg-white text-sm font-bold text-emerald-800">PK</span>
                <span class="text-xl font-semibold">PanganKita</span>
            </div>

            <div class="max-w-xl">
                <p class="title-display text-4xl leading-tight text-white xl:text-[2.75rem] xl:leading-[1.1] 2xl:text-5xl">Selamatkan modal,<br> kurangi pangan terbuang.</p>
                <p class="mt-4 text-base leading-relaxed text-emerald-50 xl:text-lg">
                    Harga produk hampir kedaluwarsa turun sendiri mengikuti sisa hari. Tidak perlu ganti label satu per satu.
                </p>

                {{-- Garis waktu harga langsung di atas latar (tanpa kartu), dibaca kiri ke kanan seperti waktu berjalan. --}}
                <figure class="mt-10 border-t border-white/20 pt-6">
                    <figcaption class="text-sm text-emerald-100">Contoh harga roti tawar gandum</figcaption>
                    <ol class="relative mt-6 grid grid-cols-4">
                        <span class="absolute left-1.5 right-1/4 top-1.5 h-px bg-white/35" aria-hidden="true"></span>
                        @foreach ([
                            ['Normal', 'bg-white/60', 'Rp20.000', 'harga awal'],
                            ['H-7', 'bg-white', 'Rp15.000', 'diskon 25%'],
                            ['H-3', 'bg-amber-400', 'Rp10.000', 'diskon 50%'],
                            ['H-1', 'bg-rose-400', 'Rp6.000', 'diskon 70%'],
                        ] as [$tier, $dot, $price, $note])
                            <li class="relative pr-3">
                                <span class="block size-3 rounded-full {{ $dot }}" aria-hidden="true"></span>
                                <p class="mt-4 text-xs font-semibold uppercase tracking-wider text-emerald-100">{{ $tier }}</p>
                                <p class="mt-1 text-lg font-semibold tabular-nums text-white xl:text-2xl">{{ $price }}</p>
                                <p class="mt-0.5 text-sm text-emerald-100">{{ $note }}</p>
                            </li>
                        @endforeach
                    </ol>
                    <p class="mt-6 text-sm leading-relaxed text-emerald-50">Penjual mendapat notifikasi di setiap tingkat. Lewat tanggal, produk otomatis ditarik dari katalog.</p>
                </figure>
            </div>

            <div class="max-w-xl">
                <div class="login-extra mb-6">
                <div class="flex items-center gap-4">
                    <p class="shrink-0 text-xs font-semibold uppercase tracking-wider text-emerald-100">Diurus sistem</p>
                    <span class="h-px flex-1 bg-white/25" aria-hidden="true"></span>
                </div>
                <dl class="mt-5 grid grid-cols-3 gap-6 text-sm">
                    <div>
                        <dt class="font-semibold text-white">Urutan FEFO</dt>
                        <dd class="mt-1 text-emerald-50">Stok terdekat kedaluwarsa dijual lebih dulu.</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-white">Peringatan dini</dt>
                        <dd class="mt-1 text-emerald-50">Notifikasi <span class="whitespace-nowrap">H-7, H-3, dan H-1</span>.</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-white">Toko terverifikasi</dt>
                        <dd class="mt-1 text-emerald-50">Legalitas diperiksa Admin.</dd>
                    </div>
                </dl>
                </div>
                <p class="text-xs text-emerald-100">SDG 2 Zero Hunger · SDG 12.3 pengurangan food waste</p>
            </div>
        </aside>

        <div class="flex min-h-screen flex-col">
            <header class="flex items-center justify-between gap-4 px-4 py-4 sm:px-10 sm:py-6">
                <div class="flex items-center gap-2 lg:hidden">
                    <span aria-hidden="true" class="flex size-9 items-center justify-center rounded-lg bg-emerald-700 text-sm font-bold text-white">PK</span>
                    <span class="font-semibold text-slate-900">PanganKita</span>
                </div>
                <p class="ml-auto text-sm text-slate-600">
                    <span class="hidden sm:inline">Penjual baru?</span>
                    <a href="{{ route('merchant.register') }}" class="tap-target ml-1 inline-flex items-center rounded-md border border-slate-300 px-3 py-1.5 font-medium text-slate-800 hover:border-emerald-700 hover:text-emerald-800">Daftar sebagai merchant</a>
                </p>
            </header>

            <main id="main" tabindex="-1" class="flex flex-1 items-center justify-center px-4 pb-12 pt-4 sm:px-6">
                <div class="w-full max-w-md">
                    <h1 class="title-display text-3xl sm:text-4xl">Masuk ke PanganKita</h1>
                    <p class="mt-2 text-base text-slate-600">Satu halaman masuk untuk penjual, pembeli, dan admin.</p>

                    @if (session('status'))
                        <div class="mt-6 border-l-4 border-emerald-700 bg-slate-50 px-4 py-3 text-sm text-slate-800" role="status">{{ session('status') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="mt-6 border-l-4 border-rose-600 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <form method="POST" action="/login" class="mt-8 space-y-5">
                        @csrf
                        <div>
                            <label for="email" class="text-sm font-medium text-slate-800">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="nama@contoh.com"
                                   @if ($errors->has('email')) aria-invalid="true" @endif
                                   class="mt-1.5 w-full rounded-md border border-slate-300 px-3.5 py-2.5 text-base focus:border-emerald-700 sm:text-sm">
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-3">
                                <label for="password" class="text-sm font-medium text-slate-800">Kata sandi</label>
                                <button type="button" data-dialog-open="#dialog-lupa-sandi" class="text-sm font-medium text-emerald-700 hover:text-emerald-800 hover:underline">Lupa kata sandi?</button>
                            </div>
                            <div class="relative mt-1.5">
                                <input id="password" type="password" name="password" required autocomplete="current-password"
                                       class="w-full rounded-md border border-slate-300 py-2.5 pl-3.5 pr-28 text-base focus:border-emerald-700 sm:text-sm">
                                <button type="button" data-password-toggle="#password" aria-controls="password" class="absolute inset-y-0 right-0 px-3.5 text-sm font-medium text-slate-600 hover:text-slate-900">Tampilkan</button>
                            </div>
                        </div>

                        <label class="flex w-fit items-center gap-2.5 text-sm text-slate-700">
                            <input type="checkbox" name="remember" value="1" class="size-4 rounded border-slate-300 text-emerald-700"> Ingat saya di perangkat ini
                        </label>

                        <button type="submit" class="w-full rounded-md bg-emerald-700 px-4 py-3 text-base font-semibold text-white hover:bg-emerald-800 sm:text-sm">Masuk</button>
                    </form>

                    <p class="mt-8 border-t border-slate-200 pt-6 text-sm text-slate-600">
                        Mau belanja produk clearance?
                        <a href="{{ route('buyer.register') }}" class="font-medium text-emerald-700 hover:underline">Daftar sebagai pembeli</a>
                        atau
                        <a href="{{ route('catalog.clearance') }}" class="font-medium text-emerald-700 hover:underline">lihat katalog</a>
                    </p>
                </div>
            </main>

            @if (app()->environment('local'))
                {{-- Akun demo hanya tampil di lingkungan lokal (S-01). Tombol hanya mengisi form, tidak langsung masuk. --}}
                <footer class="border-t border-slate-200 bg-slate-50 px-4 py-4 sm:px-10">
                    <div class="flex flex-wrap items-center gap-x-1 gap-y-1 text-sm text-slate-600">
                        <span class="w-full sm:mr-1 sm:w-auto">Akun demo (lokal):</span>
                        @foreach ([['merchant@pangankita.test', 'Penjual verified'], ['pending@pangankita.test', 'Penjual pending'], ['buyer@pangankita.test', 'Pembeli'], ['admin@pangankita.test', 'Admin']] as [$demoEmail, $demoLabel])
                            <button type="button" data-demo-email="{{ $demoEmail }}" class="tap-target px-2 font-medium text-slate-800 hover:text-emerald-800 hover:underline">{{ $demoLabel }}</button>
                        @endforeach
                    </div>
                </footer>
            @endif
        </div>
    </div>

    <dialog id="dialog-lupa-sandi" class="app-dialog" aria-labelledby="dialog-lupa-sandi-judul">
        <div class="p-6">
            <h2 id="dialog-lupa-sandi-judul" class="text-lg font-semibold text-slate-900">Lupa kata sandi</h2>
            <p class="mt-2 text-sm text-slate-600">
                Atur ulang kata sandi mandiri belum tersedia. Untuk sementara, hubungi Admin PanganKita dari email yang terdaftar agar akun Anda diatur ulang.
            </p>
            <div class="mt-6 flex justify-end">
                <button type="button" data-dialog-close class="rounded-md bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Mengerti</button>
            </div>
        </div>
    </dialog>

    @if (app()->environment('local'))
        <script>
            document.querySelectorAll('[data-demo-email]').forEach(function (button) {
                button.addEventListener('click', function () {
                    document.getElementById('email').value = button.dataset.demoEmail;
                    document.getElementById('password').value = 'password';
                    document.getElementById('password').focus();
                });
            });
        </script>
    @endif
</body>
</html>
