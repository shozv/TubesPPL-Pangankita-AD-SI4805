{{-- Aset UI bersama: font Nunito, Tailwind CDN, token tema hijau petrol, dan CSS PanganKita. Acuan gaya: mockupFinal. --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap">
<script src="https://cdn.tailwindcss.com/3.4.16"></script>
<script>
    tailwind.config = { theme: { extend: {
        fontFamily: { sans: ['Nunito', 'ui-sans-serif', 'system-ui', 'Segoe UI', 'sans-serif'] },
        boxShadow: { sm: 'none', DEFAULT: 'none' },
        colors: {
            brand: { 50: '#E6F2F2', 200: '#B5D6D5', 300: '#CAE4E3', 800: '#00615F', 900: '#004A48' },
            tinta: '#252D2D',
            redup: '#5F6D6D',
            garis: '#7E8C8C',
        },
    } } };
</script>
<link rel="stylesheet" href="{{ asset('css/pangankita.css') }}">
<script src="{{ asset('js/pangankita.js') }}" defer></script>
