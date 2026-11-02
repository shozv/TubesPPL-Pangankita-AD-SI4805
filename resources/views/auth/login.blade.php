<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PanganKita — Masuk</title>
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
    <main id="main" tabindex="-1" class="grid min-h-screen lg:grid-cols-2">
        {{-- Branding panel (kiri) --}}
        <section class="relative hidden flex-col justify-between bg-emerald-700 p-10 text-white lg:flex">
            <div class="flex items-center gap-2">
                <span class="flex size-10 items-center justify-center rounded-lg bg-white text-emerald-700 text-sm font-bold">PK</span>
                <span class="text-lg font-semibold">PanganKita</span>
            </div>
            <div class="max-w-md">
                <h1 class="text-3xl font-bold leading-tight">Selamatkan modal, kurangi pangan terbuang.</h1>
                <p class="mt-4 text-sm text-emerald-50">
                    Kelola stok per batch, biarkan sistem menurunkan harga otomatis, dan jual bahan hampir basi lewat katalog clearance.
                </p>
                <ul class="mt-6 space-y-2 text-sm text-emerald-50">
                    <li>· Urutan FEFO otomatis</li>
                    <li>· Notifikasi H-7, H-3, H-1</li>
                    <li>· Diskon bertingkat tanpa ganti label manual</li>
                </ul>
            </div>
            <p class="text-xs text-emerald-50">SDG 2 Zero Hunger · SDG 12.3 Food Waste Reduction</p>
        </section>

        {{-- Form panel (kanan) --}}
        <section class="flex items-center justify-center px-4 py-12">
            <div class="w-full max-w-sm">
                <div class="mb-8 lg:hidden">
                    <span class="flex size-10 items-center justify-center rounded-lg bg-emerald-700 text-sm font-bold text-white">PK</span>
                </div>

                <h2 class="text-2xl font-bold text-slate-900">Masuk ke akun</h2>
                <p class="mt-1 text-sm text-slate-600">Gunakan akun penjual, pembeli, atau admin.</p>

                @if (session('status'))
                    <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="/login" class="mt-6 space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="text-sm font-medium text-slate-700">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                    </div>
                    <div>
                        <div class="flex items-center justify-between">
                            <label for="password" class="text-sm font-medium text-slate-700">Kata sandi</label>
                            <a href="#" class="text-xs font-medium text-emerald-700 hover:underline">Lupa sandi?</a>
                        </div>
                        <input id="password" type="password" name="password" required class="mt-1 w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500">
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-emerald-700"> Ingat saya
                    </label>
                    <button type="submit" class="w-full rounded-md bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 transition-colors">Masuk</button>
                </form>

                {{-- Demo helper box matching mockup --}}
                <div class="mt-6 rounded-lg border border-slate-200 bg-white p-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Masuk sebagai demo</p>
                    <div class="mt-3 grid gap-2">
                        <button type="button" onclick="fillDemo('merchant@pangankita.test', 'password')" class="flex w-full items-center justify-between rounded-md border border-slate-200 px-3 py-2 text-sm transition-colors hover:border-emerald-400 hover:bg-emerald-50/50 text-left">
                            <span class="font-medium text-slate-800">Penjual</span>
                            <span class="text-xs text-slate-500">Toko Berkah Jaya</span>
                        </button>
                        <button type="button" onclick="fillDemo('buyer@pangankita.test', 'password')" class="flex w-full items-center justify-between rounded-md border border-slate-200 px-3 py-2 text-sm transition-colors hover:border-emerald-400 hover:bg-emerald-50/50 text-left">
                            <span class="font-medium text-slate-800">Pembeli</span>
                            <span class="text-xs text-slate-500">Farha Q.</span>
                        </button>
                        <button type="button" onclick="fillDemo('admin@pangankita.test', 'password')" class="flex w-full items-center justify-between rounded-md border border-slate-200 px-3 py-2 text-sm transition-colors hover:border-emerald-400 hover:bg-emerald-50/50 text-left">
                            <span class="font-medium text-slate-800">Admin</span>
                            <span class="text-xs text-slate-500">Pengelola platform</span>
                        </button>
                    </div>
                </div>

                <p class="mt-6 text-center text-sm text-slate-600">
                    Belum punya akun?
                    <a href="{{ route('merchant.register') }}" class="font-medium text-emerald-700 hover:underline">Daftar sebagai merchant</a>
                </p>
            </div>
        </section>
    </main>

    <script>
        function fillDemo(email, pass) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = pass;
        }
    </script>
</body>
</html>
