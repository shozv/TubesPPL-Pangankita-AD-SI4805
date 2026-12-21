<!DOCTYPE html>
<html lang="id" class="antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | PanganKita</title>
    @include('partials.head-assets')
</head>
<body class="min-h-screen bg-white font-sans text-tinta md:grid md:grid-cols-[42fr_58fr]">
    <a href="#main" class="skip-link">Lewati ke konten utama</a>

    <div class="panel-gelap flex flex-col justify-between bg-brand-800 p-8 text-white md:min-h-screen">
        <header>
            <a href="{{ route('catalog.clearance') }}" class="flex min-h-11 w-fit items-center gap-2.5 rounded hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white active:translate-y-px">
                <span aria-hidden="true" class="flex size-10 items-center justify-center rounded-lg bg-white text-base font-black text-brand-800">PK</span>
                <span class="text-xl font-extrabold">PanganKita</span>
            </a>
        </header>
        <p class="my-10 text-center text-4xl font-black leading-tight md:text-[50px] md:leading-[1.24]">Masuk ke<br>PanganKita</p>
        <footer class="hidden text-sm text-brand-300 md:block">&copy; {{ now()->year }} PanganKita</footer>
    </div>

    <main id="main" tabindex="-1" class="flex items-center justify-center px-6 py-12">
        <div class="w-full max-w-[400px]">
            <h1 class="text-[27px] font-extrabold">Masuk ke akunmu</h1>
            <p class="mt-1 text-base text-redup">Satu halaman masuk untuk penjual, pembeli, dan admin.</p>

            @if (session('status'))
                <div class="mt-6 rounded-lg border border-brand-200 bg-brand-50 px-4 py-3 text-sm font-bold text-brand-900" role="status">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="mt-6 rounded-lg border border-rose-500 bg-rose-100 px-4 py-3 text-sm font-bold text-rose-800" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="/login" class="mt-7 space-y-5">
                @csrf
                <div>
                    <label for="email" class="block text-base text-redup">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="nama@contoh.com"
                           @if ($errors->has('email')) aria-invalid="true" @endif
                           class="kolom mt-1 h-12 w-full px-4 text-base caret-brand-800">
                </div>

                <div>
                    <label for="password" class="block text-base text-redup">Kata sandi</label>
                    <div class="relative">
                        <input id="password" type="password" name="password" required autocomplete="current-password"
                               class="kolom mt-1 h-12 w-full pl-4 pr-32 text-base caret-brand-800">
                        <button type="button" data-password-toggle="#password" aria-controls="password" class="absolute bottom-0 right-0 h-12 min-w-11 rounded-r px-4 text-sm font-bold text-redup hover:text-tinta hover:underline">Tampilkan</button>
                    </div>
                    <button type="button" data-dialog-open="#dialog-lupa-sandi" class="tautan mt-2 min-h-11 rounded font-semibold">Lupa kata sandi?</button>
                </div>

                <label class="flex min-h-11 w-fit items-center gap-2.5 rounded hover:underline">
                    <input type="checkbox" name="remember" value="1" class="size-[18px] accent-brand-800"> Ingat saya
                </label>

                <div class="space-y-3.5 pt-2">
                    <button type="submit" class="tombol-utama h-11 w-full">Masuk</button>
                    <a href="{{ route('merchant.register') }}" class="tombol-garis h-11 w-full">Daftarkan toko pangan</a>
                </div>
            </form>

            <p class="mt-4 text-sm text-redup">
                Belanja sebagai pembeli?
                <a href="{{ route('buyer.register') }}" class="tautan inline-flex min-h-11 items-center rounded font-bold">Daftar akun pembeli</a>
                <span aria-hidden="true">&middot;</span>
                <a href="{{ route('catalog.clearance') }}" class="tautan inline-flex min-h-11 items-center rounded font-bold">Lihat katalog</a>
            </p>

            @if (app()->environment('local'))
                {{-- Akun demo hanya tampil di lingkungan lokal (S-01). Tombol hanya mengisi form, tidak langsung masuk. --}}
                <div class="mt-6 border-t border-[#D5DFDF] pt-4">
                    <p class="text-sm text-redup">Akun demo (lokal):</p>
                    <div class="mt-1 flex flex-wrap gap-x-1 gap-y-1 text-sm">
                        @foreach ([['merchant@pangankita.test', 'Penjual verified'], ['pending@pangankita.test', 'Penjual pending'], ['buyer@pangankita.test', 'Pembeli'], ['admin@pangankita.test', 'Admin']] as [$demoEmail, $demoLabel])
                            <button type="button" data-demo-email="{{ $demoEmail }}" class="tautan min-h-11 rounded px-2 font-bold">{{ $demoLabel }}</button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </main>

    <dialog id="dialog-lupa-sandi" class="app-dialog" aria-labelledby="dialog-lupa-sandi-judul">
        <div class="p-6">
            <h2 id="dialog-lupa-sandi-judul" class="text-lg font-extrabold text-tinta">Lupa kata sandi</h2>
            <p class="mt-2 text-sm text-redup">
                Atur ulang kata sandi mandiri belum tersedia. Untuk sementara, hubungi Admin PanganKita dari email yang terdaftar agar akun Anda diatur ulang.
            </p>
            <div class="mt-5 flex justify-end">
                <button type="button" data-dialog-close class="tombol-utama px-6 text-sm">Mengerti</button>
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
