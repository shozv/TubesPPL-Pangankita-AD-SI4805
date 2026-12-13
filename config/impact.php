<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Faktor emisi pangan terbuang (PBI-15)
    |--------------------------------------------------------------------------
    | Perkiraan kg CO2e yang dihindari per 1 kg pangan yang berhasil dijual
    | sebelum kedaluwarsa. Angka 2,5 mengikuti mockup `laporan.html` dan masih
    | PERKIRAAN KASAR: belum punya sumber resmi (lihat PROJECT_STATUS.md, bagian
    | "Bug dan temuan terbuka"). Ganti lewat IMPACT_CO2E_PER_KG di .env setelah
    | tim menyepakati rujukannya. Perhitungan LCA penuh di luar cakupan PBI-15.
    */
    'co2e_per_kg_food' => (float) env('IMPACT_CO2E_PER_KG', 2.5),

];
