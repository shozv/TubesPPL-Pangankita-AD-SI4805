{{-- Aset UI bersama (Tailwind CDN + tema + CSS PanganKita). Sumber gaya: DESIGN.md dan mockup (TD-07). --}}
<script src="https://cdn.tailwindcss.com/3.4.16"></script>
<script>
    tailwind.config = { theme: { extend: {
        borderRadius: { md: '2px', lg: '3px', xl: '4px', '2xl': '4px' },
        boxShadow: { sm: 'none', DEFAULT: 'none' },
        colors: { slate: { 50: '#f8fafd', 100: '#edf2f8', 200: '#dde4ef', 300: '#c5cfdd' } },
    } } };
</script>
<link rel="stylesheet" href="{{ asset('css/pangankita.css') }}">
<script src="{{ asset('js/pangankita.js') }}" defer></script>
