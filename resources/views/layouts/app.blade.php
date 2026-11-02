<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'PanganKita')</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Inter, sans-serif; background: #f8fafc; color: #0f172a; }
        header { background: #047857; color: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; }
        header strong { font-size: 18px; letter-spacing: .3px; }
        main { max-width: 760px; margin: 32px auto; padding: 0 20px; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 24px; }
        label { display: block; font-size: 14px; font-weight: 600; margin: 14px 0 6px; }
        input[type=email], input[type=password] { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 15px; }
        button { margin-top: 18px; background: #047857; color: #fff; border: 0; border-radius: 8px; padding: 11px 18px; font-size: 15px; font-weight: 600; cursor: pointer; }
        button:hover { background: #065f46; }
        .error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 10px 12px; border-radius: 8px; font-size: 14px; margin-bottom: 8px; }
        .muted { color: #64748b; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 14px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #e2e8f0; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 700; }
        .badge-critical { background: #fee2e2; color: #991b1b; }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-normal { background: #d1fae5; color: #065f46; }
    </style>
</head>
<body>
    <header>
        <strong>PanganKita</strong>
        @auth
            <span class="muted" style="color:#d1fae5">{{ auth()->user()->name }} &middot; {{ auth()->user()->role }}</span>
        @endauth
    </header>
    <main>
        @yield('content')
    </main>
</body>
</html>
