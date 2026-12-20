# Status Proyek PanganKita

Sumber status bersama tim. Terakhir diperbarui: 20 Desember 2026, akhir Sprint 2, setelah merge PR #35, #36, dan #38 ke `main` (`6630aac`). Diperbarui setelah setiap batch (aturan: [CONTRIBUTION_GUIDELINES.md](CONTRIBUTION_GUIDELINES.md)). Pemilik PBI: [TEAM_RESPONSIBILITIES.md](TEAM_RESPONSIBILITIES.md).

Definisi: **Implementasi** = kode ada; **Test** = test otomatis lulus; **Visual** = diverifikasi di browser dan dibanding mockup (proposal asli dan mockup tidak ada di repo, jadi kesesuaian mockup belum dapat dinilai); **Selesai** = kriteria penerimaan terpenuhi berdasarkan test.

## Ringkasan Sprint
Jadwal mengikuti Jira: dua sprint. Rencana awal empat sprint ada di [docs/PRD.md](docs/PRD.md).

| Sprint | Periode | PBI | Status |
|---|---|---|---|
| 1 | 1–22 November 2026 | 01, 02, 04, 05, 07, 11, 13 | Selesai secara fungsional; semua test lulus |
| 2 | 23 November–20 Desember 2026 | 03, 06, 08, 09, 10, 12, 14, 15 | Berakhir 20 Desember 2026. Semua PBI sudah di `main` dan test lulus. Sisa: bug PBI-06 (lihat B-06) dan uji browser PBI-12 |

Suite penuh terakhir (20 Des 2026, `main` `6630aac`): **363 lulus, 0 gagal** (2089 assertion). Sebelumnya 346 lulus (18 Des, branch `aqil`) dan 312 lulus (`main` setelah PR #23 PBI-12).

Capaian testing (Modul 3): **15 dari 15 PBI (100%)** sudah punya test otomatis yang lulus. Verifikasi tampilan di browser baru sebagian (Sprint 1 dan PBI-03); E2E Laravel Dusk belum dipasang.

## Status per PBI
| PBI | Sprint | Pemilik | Implementasi | Test | Visual | Status |
|---|---|---|---|---|---|---|
| 01 Batch & masa simpan | 1 | Arif | Ya | Lulus | Ya (headless Chrome) | Selesai (test) |
| 02 FEFO | 1 | Arif | Ya (layanan; dipakai inventaris/dashboard) | Lulus | Ya (headless Chrome) | Selesai (test); kriteria checkout diubah 20 Des 2026 (pembeli memilih batch sendiri, lihat `docs/backlog/PBI-02-alokasi-fefo.md`) |
| 13 Verifikasi merchant | 1 | Farha | Ya | Lulus | Ya (headless Chrome) | Selesai (test) |
| 03 Notifikasi kedaluwarsa | 2 | Arif | Ya; jadwal harian aktif lagi (30 Nov), menu notifikasi pembeli | Lulus (16 test) | Ya (Chrome, 4 Des 2026: halaman notifikasi merchant dan pembeli di 1440/390 px, tanpa overflow dan error console; "Tandai semua dibaca" mengubah 4/4 notifikasi) | Selesai (test); PR #14 sudah di-merge (PANGANKITA-5) |
| 04 Aturan diskon | 1 | Andhika | Ya | Lulus (10 test) | Belum | Belum ditutup |
| 05 Katalog clearance | 1 | Andhika | Ya | Lulus (`ClearanceCatalogAndAutoDelistingTest` 18 test, bersama PBI-06) | Belum | Belum ditutup |
| 06 Auto-delisting | 2 | Andhika | Ya | Lulus | Belum | Belum ditutup; bug B-06 belum diperbaiki |
| 07 Cari/filter/jarak | 1 | Aqil | Ya | Lulus (`PublicCatalogProximityTest` 8 test) | Belum | Selesai (test); validasi filter dan jarak diperbaiki di PR #36; kriteria pencarian disesuaikan dengan SKF-07 di proposal |
| 08 Keranjang & checkout | 2 | Aqil | Ya (CartController, CheckoutController, CheckoutService, views/cart, views/checkout) | Lulus (15 test, 66 assertions) | Belum | Selesai (test) |
| 09 Payment & webhook | 2 | Aqil | Ya (`PaymentService`, `PaymentController`, Midtrans Snap & webhook, views/payments, tombol bayar di orders) | Lulus (`PaymentWebhookTest` 11 test, `PaymentGatewayTest` 15 test) | Belum | Selesai (test), tampilan belum diverifikasi; pembayaran setelah pesanan batal dan pesan cek status diperbaiki di PR #36 |
| 10 Serah terima QR/OTP | 2 | Arvi | Ya (`HandoverService`, `HandoverController`, `OrderHandoverController`, migration kolom serah terima, view `merchant/handover` dan `orders/handover`); PR #17 masuk `main` 9 Des 2026 | Lulus (3 berkas `OrderHandover*Test`, termasuk batas percobaan validasi) | Belum | Selesai (test); kebocoran `pickup_code` di JSON diperbaiki di PR #35; pemindaian kamera belum dicoba di perangkat; migration belum dijalankan di MySQL bersama |
| 11 Auto-cancel timeout | 1 | Arvi | Ya (CheckoutService, Command, Controller, views) | Lulus (15 test, 50 assertions) | Ya (views/orders) | Selesai (test); pembatalan oleh pembeli dibedakan (PR #35) dan cache katalog dibersihkan (PR #38) |
| 12 Ulasan & dispute | 2 | Arvi | Ya (`ReviewService`, `DisputeService`, `ReviewDisputeEligibilityService`, `OrderReviewController`, `OrderDisputeController`, `Admin\DisputeModerationController`, migration tambahan `reviews`/`disputes`, view pembeli & admin); PR #23 (branch `Arvi`) | Lulus (7 berkas test PBI-12: 68 test, 727 assertions) | Belum | Selesai (test), tampilan belum diverifikasi; migration belum dijalankan di MySQL bersama |
| 14 Laporan finansial | 2 | Farha | Ya (`ImpactCalculator`, `Merchant\ReportController`, view `merchant/reports`) | Lulus (19 test) | Belum | Selesai (test), tampilan belum diverifikasi |
| 15 Metrik penyelamatan pangan | 2 | Farha | Ya (`ImpactCalculator`, `Merchant\ImpactController`, `Admin\EnvironmentMetricController`, `config/impact.php`) | Lulus (13 test) | Belum | Selesai (test), tampilan belum diverifikasi; faktor CO₂e menunggu konfirmasi |

## Riwayat Batch

**Perbaikan akhir Sprint 2 (19–20 Desember 2026).**
- PR #35 (Arvi): `pickup_code` tidak lagi ikut di respons JSON pesanan (PBI-10); pembatalan oleh pembeli punya alasan dan notifikasi sendiri (PBI-11).
- PR #36 (Aqil): validasi filter dan sortir jarak katalog (PBI-07); pembayaran yang masuk setelah pesanan batal dicatat untuk refund (PBI-09). Arif membantu menyelesaikan konflik dengan `main` dan mengubah pesan "pembayaran belum diterima" agar tidak tampil sebagai berhasil, karena Aqil berhalangan (keputusan PM, Aqil perlu diinformasikan).
- PR #38 (Arvi): cache katalog dibersihkan saat pembeli membatalkan pesanan (PBI-11).
- Dokumen: kriteria PBI-07 dan PBI-10 dicentang setelah dicocokkan dengan kode; kriteria pencarian PBI-07 dan checkout PBI-02 disesuaikan; jadwal sprint disamakan dengan Jira.
- Test: suite penuh di `main` `6630aac` **363 lulus, 0 gagal (2089 assertion)**.

**Batch PBI-09 — Payment gateway dan webhook (Aqil Demisiva Aghdaq, branch `aqil`; dibantu Arif pada 13-14 Desember 2026, keputusan PM; diselesaikan 16 Desember 2026).**
- Aqil: konfigurasi Midtrans & pengecualian CSRF webhook, `PaymentService`, `PaymentController`, endpoint webhook, integrasi tombol "Bayar sekarang" di daftar pesanan (`orders/index.blade.php`), tautan kembali & tampilan referensi transaksi di `payments/show.blade.php`, 2 test tambahan UI bayar, serta centang kriteria di `docs/backlog/PBI-09-payment-gateway-webhook.md`.
- Arif: perketat verifikasi webhook dan simulasi bayar; transaksi dan cek status lewat Midtrans Snap (sandbox); tombol "Bayar sekarang" di halaman bayar (menggantikan tab metode, pemilihan metode kini di halaman Midtrans) dan di rincian pesanan.
- Test: `PaymentWebhookTest` 11 dan `PaymentGatewayTest` 15 lulus; suite penuh pasca-merge `origin/main` **346 lulus, 0 gagal (1914 assertion)**.
- Belum: verifikasi tampilan di browser dan uji bayar penuh di website (perlu kunci di server dan URL notifikasi Midtrans).

**Batch PBI-12 — Penilaian Mutu Pangan dan Komplain/Dispute (Arvi Ahmad Nahid, branch `Arvi`, PR #23).**
- Implementasi penuh PBI-12 (SKF-15): ulasan rating 1–5 + komentar untuk pesanan `completed`, pengajuan dispute beserta bukti foto privat, dan moderasi Admin (`resolved` / `rejected`) beserta catatan keputusan serta notifikasi ke pembeli.
- Logika & data: migration tambahan `2026_12_10_000001_add_merchant_and_moderation_fields_to_reviews_and_disputes_tables.php`, `ReviewService`, `DisputeService`, `ReviewDisputeEligibilityService`, `ReviewDisputeException`, `StoreReviewRequest`, `StoreDisputeRequest`, `ModerateDisputeRequest`, `OrderReviewController`, `OrderDisputeController`, `Admin\DisputeModerationController`, serta penyesuaian filter status `disputed` pada `OrderController` (tab Selesai pembeli) dan `Merchant\HandoverController` (riwayat serah terima penjual) tanpa mengubah pengecualian `disputed` dari laporan `ImpactCalculator`.
- Tampilan: `orders/partials/_review-and-dispute-section.blade.php`, `orders/show.blade.php`, `orders/index.blade.php`, `admin/disputes/index.blade.php`, ringkasan dashboard admin, menu **Moderasi Dispute** di `nav.blade.php`, dan gaya di `public/css/pangankita.css`.
- Test: 7 berkas test PBI-12 (`ReviewAndDisputeSchemaTest`, `ReviewAndDisputeValidationTest`, `OrderReviewStoreTest`, `OrderDisputeStoreTest`, `OrderReviewAndDisputeViewTest`, `AdminDisputeModerationTest`, `ReviewAndDisputeEdgeCaseTest`) **68 lulus (727 assertions)**; suite penuh **312 lulus, 0 gagal (1754 assertions)**.
- Catatan: migration belum dijalankan di MySQL bersama; verifikasi visual di browser belum dilakukan.

**Integrasi Jira–GitHub dan pembersihan riwayat (8–9 Desember 2026, PM).**
- Jira `pangankita.atlassian.net` (project `PANGANKITA`, team-managed) terhubung ke repo `shozv/TubesPPL-Pangankita-AD-SI4805`. Key Jira = nomor PBI + 2 (PBI-03 = PANGANKITA-5). Judul PR Sprint 1 sudah diberi key; aturan judul PR (key di judul) sudah dikirim ke tim.
- Dua flow otomasi aktif: PR dibuat → **In Progress**; PR di-merge → **Done**. Verifikasi lewat Automation → Audit log setelah PR berkey di judul di-merge: belum dilakukan.
- Sprint 1 sengaja dibiarkan terbuka (Reopen) untuk ditunjukkan ke dosen; jangan di-Complete tanpa persetujuan PM.
- Riwayat `main` dibersihkan dari trailer otomatis pada commit; hash di dokumen ini sudah disesuaikan. Setelah itu PR #17 (PBI-10) dan #18 (PBI-15) di-merge ke `main`; suite penuh 244 lulus.

**Batch PBI-15 — Analitik Metrik Penyelamatan Pangan (Farha Qotrinnada, branch `feat/pbi-15-metrik-penyelamatan-pangan`, di atas PBI-14).**
- Halaman penjual `/merchant/dampak` (grup rute berguard TD-03) dan halaman Admin `/admin/metrik-lingkungan` (`role:admin`): total kg terselamatkan, estimasi kg CO₂e dihindari, bulan ini, jumlah pesanan, tren 6 bulan, produk teratas (penjual) dan peringkat toko (Admin).
- Rumus: Σ(`qty` × `products.weight_kg_per_unit`) pesanan `completed`; CO₂e = kg × `config('impact.co2e_per_kg_food')` (bawaan 2,5, bisa diganti lewat `IMPACT_CO2E_PER_KG` di `.env`). Item dengan berat per unit 0 dihitung 0 kg dan diberi peringatan di halaman. Berat memakai data produk saat ini (tidak ada snapshot berat di `order_items`).
- File: tambahan di `ImpactCalculator`, `Merchant/ImpactController`, `Admin/EnvironmentMetricController`, `config/impact.php`, view `merchant/impact/index` dan `admin/impact/index`, menu "Dampak Pangan" (penjual) dan "Metrik Lingkungan" (Admin) di `nav.blade.php`, rute di `routes/web.php`, `tests/Feature/FoodImpactTest.php`. Tanpa migration.
- Test: `FoodImpactTest` 13 lulus; suite penuh 199 lulus (167 + 19 PBI-14 + 13 PBI-15), 0 gagal.
- Catatan: faktor 2,5 kg CO₂e per kg masih perkiraan dari mockup dan belum punya sumber resmi (lihat Bug dan temuan terbuka); "reduksi emisi metana" di proposal ditampilkan sebagai kg CO₂e karena kriteria PBI-15 meminta satuan jejak karbon yang jelas.

**Batch PBI-14 — Laporan Finansial dan Cost Recovery (Farha Qotrinnada, branch `feat/pbi-14-laporan-finansial`).**
- Halaman `/merchant/laporan` (grup rute `auth` + `role:merchant` + `merchant.verified`, TD-03): recovered revenue, total penjualan, unit terjual, jumlah pesanan selesai, perputaran stok, tren harian, riwayat harian dan bulanan 6 bulan, filter periode per bulan (`?bulan=YYYY-MM`).
- Logika di `app/Services/ImpactCalculator.php` (nama sesuai class diagram proposal). Hanya order `completed`; uang dihitung dari snapshot `order_items.unit_cost`/`unit_price`; data dibatasi per merchant. Rumus dan definisi perputaran stok: TD-10 (diusulkan).
- File: `ImpactCalculator`, `Merchant/ReportController`, `ReportPeriodRequest`, `merchant/reports/index.blade.php`, menu "Laporan" di `layouts/partials/nav.blade.php`, rute di `routes/web.php`, `database/seeders/ReportDemoSeeder.php` (data demo; dijalankan manual), `tests/Feature/FinancialReportTest.php`. Tanpa migration.
- Test: `FinancialReportTest` 19 lulus; suite penuh 186 lulus (167 sebelumnya + 19), 0 gagal.
- Catatan: pesanan `completed` baru dibuat oleh PBI-10 (belum ada), jadi uji tampilan memakai `php artisan db:seed --class=ReportDemoSeeder`. Ekspor CSV/PDF di mockup di luar cakupan PBI-14 (lihat backlog). Tombol Laporan di dashboard dan kartu "modal terbuang" di mockup belum dibuat.

**Satu Katalog Pangan Clearance untuk tamu dan pembeli (26 November 2026, keputusan PM, menyentuh PBI-05/06 milik Andhika dan PBI-07 milik Aqil).** `/katalog` dan `PublicCatalogController` dihapus. `/katalog-clearance` (`ClearanceCatalogController`) kini berisi pencarian, filter diskon, tab kritis, dan toko terdekat, dengan cache PBI-05 tetap dipakai. Cache hanya untuk tampilan utama (tab Semua dan Paling Kritis tanpa filter, lokasi bawaan, halaman 1); pencarian, filter, lokasi khusus, dan halaman lanjutan langsung ke database supaya entri cache tidak bertambah tanpa batas (sebelumnya kategori dan pencarian juga di-cache). Daftar hanya menampilkan batch berstatus clearance dari toko terverifikasi. Pembeli diarahkan ke halaman ini setelah login/daftar dan dari `/dashboard`; menu pembeli: Pangan Clearance, Pesanan Saya. Tombol keranjang hanya untuk pembeli, tamu melihat "Masuk untuk Membeli". Label kartu menjadi "-50%" dan "H-2" (test PBI-05 disesuaikan). Belum: pencarian saat diketik (kriteria 1 PBI-07), radius di semua tab. Semua halaman web mengirim `Cache-Control: no-store` agar halaman akun tidak tampil lagi lewat tombol Back setelah keluar (`BackAfterLogoutTest`). Andhika dan Aqil perlu diinformasikan; PR #12 mengubah `routes/web.php`, `nav.blade.php`, dan `dashboard.blade.php`.
**Batch 0 — Audit (selesai).** Audit menyeluruh terhadap PRD, backlog, dan kode; tidak perlu diulang. Hasilnya ada di bagian bug di bawah.

**Batch 1 — Sprint 1: PBI-01, 02, 13 (selesai, belum di-commit/PR).**
- PBI-01: update qty 0 (→ `sold`), batch expired (tanggal dikunci), hapus batch aman (FK RESTRICT), tingkat masa simpan di UI (TD-01, TD-04, TD-05).
- PBI-02: alokasi hanya batch layak, tanggal dicek langsung (TD-02).
- PBI-13: guard `merchant.verified` pada produk, inventaris, aturan diskon (TD-03).
- Test: 62 lulus (`BatchManagementTest`, `FefoServiceTest`, `MerchantVerificationTest`); suite penuh 100 lulus, 9 gagal (baseline).
- File berubah: `app/Http/Controllers/Merchant/BatchController.php`, `app/Http/Requests/UpdateBatchRequest.php`, `app/Models/Batch.php`, `app/Services/FefoService.php`, `app/Http/Middleware/EnsureMerchantVerified.php` (baru), `bootstrap/app.php`, `routes/web.php`, `resources/views/{dashboard,merchant/inventory/index,merchant/inventory/edit}.blade.php`, `database/migrations/2026_11_19_000001_restrict_order_items_batch_fk.php` (baru), tiga berkas test di `tests/Feature/`.
- Dokumentasi tim (README, PROJECT_STATUS, TEAM_RESPONSIBILITIES, TECHNICAL_DECISIONS, CONTRIBUTION_GUIDELINES, DEVELOPMENT_GUIDELINES) ikut belum di-commit.

**Persiapan uji manual Sprint 1 (19 November 2026, lingkungan lokal).** Diagnosis tiga error awal: (1) peringatan `Module "openssl" is already loaded` karena `php.ini` XAMPP memuat OpenSSL dua kali (`extension=openssl` dan `extension=php_openssl.dll`); (2) `Unknown database 'pangankita'` karena database belum dibuat; (3) `Migration table not found` dan `Table 'pangankita.sessions' doesn't exist` karena migration belum pernah dijalankan padahal `SESSION_DRIVER=database`. Perbaikan: duplikat OpenSSL dinonaktifkan di `php.ini` lokal (di luar repo, dengan cadangan); `php artisan migrate` dijalankan pada database kosong. Hasil: 18 migration Ran, 22 tabel, `/login` dan `/daftar-merchant` HTTP 200, test Sprint 1 tetap 62 lulus, suite penuh tetap 100 lulus / 9 gagal. Data demo (`php artisan db:seed`) belum dijalankan. Catatan: `php artisan migrate --pretend` tetap membuat tabel `migrations` kosong pada database yang belum dimigrasi.

**Mockup UI — perbaikan antislop (selesai 19 November 2026).** Mockup **selesai dan siap menjadi acuan implementasi UI**; ini bukan status PBI aplikasi (kolom Visual di tabel PBI tetap "Belum" sampai halaman Laravel diverifikasi di browser).
- Lokasi: `../mockup/` (di luar repo Git): 18 halaman HTML, `assets/mock.css`, `assets/mock.js`, laporan `anti-slop/audit-001-2026-11-19.md` dan `audit-002-2026-11-19.md`. Arah desain: [DESIGN.md](DESIGN.md) (Desktop-First, tablet dan mobile tetap didukung).
- Hasil audit-002: 13/13 temuan PASS; R-40 (Tailwind Play CDN) BLOCKED sebagai pengecualian prototipe. Verifikasi otomatis: pemeriksa struktur 0 masalah, tata letak 54/54 PASS (1440/820/390 px), 0 error console, 32/32 alur klik terskrip PASS.
- Kode aplikasi Laravel tidak berubah (diperiksa lewat `git status`/`git diff`: hanya berkas dokumentasi).

**Panduan desain project-level (19 November 2026).** `web-design-guidelines` (Vercel, aturan dipatok lokal + `pangankita-overrides.md`) dan `frontend-design` (tidak diubah) dipasang di folder panduan proyek; Stageshow dan Kubai Icons tidak dipasang. Keputusan dan urutan prioritas: TD-07. Catatan: folder panduan desain tidak jadi masuk repo. Bukan pekerjaan PBI; kode aplikasi tidak berubah.

**Eksperimen gaya mockup ala Zoho Inventory (19 November 2026, mockup saja).** Bahasa visual referensi (sudut hampir siku, tanpa bayangan, border kebiruan, tab bergaris bawah, hero peach → putih, sub-navigasi sticky) diterapkan ke 18 halaman lewat token `assets/tailwind-theme.js`, `mock.css`, `mock.js`, serta edit tertarget di katalog, index, dan dashboard. Identitas PanganKita tetap. Verifikasi: pemeriksa struktur 0 masalah, tata letak 54/54 PASS, 0 error console, 32/32 klik-uji PASS, screenshot diperiksa (1440/820/390). Cadangan sebelum eksperimen ada di scratchpad sesi (sementara). **Menunggu keputusan tim** sebelum diterapkan ke UI Laravel; detail di [DESIGN.md](DESIGN.md) "Eksperimen gaya referensi". Lanjutan: `login.html` ditata ulang ke pola halaman masuk umum (panel merek dengan contoh harga H-7/H-3/H-1, tombol tampilkan kata sandi, dialog "Lupa kata sandi?" yang menjelaskan reset belum masuk lingkup proposal, tautan daftar di kanan atas, pintasan mockup dipindah ke bawah); verifikasi ulang: 0 masalah struktur, 54/54 tata letak, 0 error console, 33/33 klik-uji, screenshot 1440/820/390 diperiksa. Bila diterapkan ke `auth/login.blade.php`, perhatikan S-01.

**Batch UI Sprint 1 — penerapan gaya mockup ke Laravel (19 November 2026).** Atas permintaan PM untuk presentasi progres. Cakupan: autentikasi (login, daftar merchant; di luar hitungan PBI tetapi wajib ada), PBI-01 (dashboard, inventaris, tambah/ubah batch, produk), PBI-02 (urutan FEFO di dashboard/inventaris), PBI-13 (verifikasi merchant admin, menu terkunci untuk merchant pending/rejected). PBI-13 milik Farha: yang diubah hanya view dan teks pesan validasi, logika tidak berubah; perlu diinformasikan ke Farha.
- Aset bersama baru (TD-08): `resources/views/partials/head-assets.blade.php` (Tailwind CDN + token tema), `public/css/pangankita.css`, `public/js/pangankita.js` (laci menu ponsel/tablet, dialog konfirmasi, tampilkan kata sandi, filter tabel, pratinjau masa simpan).
- View berubah: `layouts/app.blade.php` (+ `layouts/partials/nav.blade.php` baru), `auth/login`, `auth/register-merchant`, `dashboard`, `merchant/inventory/{index,create,edit}` (+ `_shelf-preview` baru), `merchant/products/index`, `admin/merchants/index`. Backend: hanya `RegisterMerchantRequest::messages()` (pesan Indonesia).
- Bug ikut diperbaiki: konfirmasi hapus batch bisa terlewati bila nomor lot berisi tanda kutip (sekarang dialog lewat `data-confirm`, teks di-escape Blade); tidak ada navigasi di layar < 1024 px (sekarang tombol Menu + laci); merchant pending mendapat 403 saat membuka menu jual (sekarang menu tampil terkunci); "Lupa sandi?" tautan mati (sekarang dialog penjelasan); chip "Lewat n hari" salah warna di dashboard; "Nilai modal" dihitung dari harga jual (sekarang harga pokok, batch sold/wasted tidak dihitung); pesan validasi daftar merchant berbahasa Inggris; panel/role "Panel Penjual" tampil untuk pembeli; dashboard admin/pembeli kosong (sekarang ringkasan verifikasi dan tautan katalog).
- Test: Sprint 1 62 lulus; suite penuh 106 lulus / 3 gagal (sebelumnya 100/9). F-01 ikut terselesaikan karena layout dibuat aman untuk tamu; katalog tamu kini HTTP 200 (dicek dengan curl).
- Verifikasi browser (headless Chrome, server lokal dengan database SQLite sementara di luar repo; MySQL tidak disentuh): 57/57 cek lulus, 0 error console. Meliputi tata letak tanpa overflow di 1440/820/390 px untuk 13 halaman, login benar/salah, tampilkan sandi, dialog lupa sandi, laci menu + Escape, filter inventaris, hapus batch (batal dan konfirmasi, termasuk lot bertanda kutip), simpan batch, pratinjau H-n, menu terkunci merchant pending, tolak tanpa alasan (diblokir), tolak dan setujui dengan konfirmasi, error validasi daftar merchant. Screenshot diperiksa manual. Belum diuji: perangkat fisik, pembaca layar, unggah berkas sukses lewat browser (dicakup feature test).
- Lanjutan (19 Nov 2026): panel kiri login ditata ulang mengacu referensi gaya halaman masuk (latar hijau tua dengan satu cahaya lembut, judul besar, garis waktu harga Normal → H-7 → H-3 → H-1 langsung di atas latar, menggantikan kartu putih dengan grafik batang yang terasa seperti widget tempelan, strip "Diurus sistem"). Testimoni dan logo pelanggan dari referensi tidak ditiru karena tidak ada data nyata. Angka diskon disamakan dengan aturan default aplikasi (25/50/70%). Kontras teks terendah 4,81:1. Screenshot diperiksa di 1024×768, 1280×800, 1366×768, 1440×900, 1920×1080; test Sprint 1 tetap 62 lulus, suite penuh 106/3.
- Catatan demo: database MySQL lokal sudah berisi akun seeder tetapi belum ada produk/batch; data contoh bisa diisi lewat form atau `php artisan db:seed --class=DemoSeeder` (perlu persetujuan sesuai aturan tim).

**Nomor batch otomatis PBI-01 (19 November 2026, di-commit di branch `Arif`, menunggu PR ke `main`).** Atas permintaan pengguna sesi (akun git `ariffadhil`, pemilik PBI-01) untuk presentasi. Keputusan dan mekanisme: TD-09.
- Baru: `app/Services/BatchNumberService.php`, migration `2026_11_19_000002_add_batch_numbering.php` (tabel registri `batch_numbers` dengan indeks unik per toko, kolom `batches.manufacturer_lot`; hanya menambah struktur), `tests/Feature/BatchNumberingTest.php` (24 test).
- Berubah: `BatchController` (store/update/create), `StoreBatchRequest`, `UpdateBatchRequest`, `Batch` (fillable, guard nomor tetap), view `merchant/inventory/{create,edit,index}` dan header kolom `dashboard`, `public/js/pangankita.js` (pratinjau kode), `BatchManagementTest` (payload tanpa nomor lot; test duplikat lot diganti test penomoran).
- File anggota lain: **tidak diubah di branch `Arif`.** `tests/Feature/ClearanceCatalogAndAutoDelistingTest.php` (PBI-05, Andhika) baris 238 mencari `Batch::where('lot_number', 'LOT-DIRECT-01')`, padahal nomor dari request kini diabaikan, sehingga test itu gagal (`ModelNotFoundException`). Usulan perbaikan satu baris (cari lewat `product_id`, logika test tetap) tersimpan di branch lokal `backup/stash-batch-numbering`; diterapkan hanya setelah Andhika setuju, dan PR tidak di-merge sebelum itu.
- Test (branch `Arif`): suite penuh 125 lulus / 3 gagal (F-03 ×2 baseline + test PBI-05 di atas). Migration diuji up → rollback → up di SQLite sementara; data batch DemoSeeder identik sebelum/sesudah migrate; SQL MySQL dirender offline (`pretend`) dan hanya berisi CREATE TABLE baru + ADD COLUMN nullable.
- Pemeriksaan akhir (19 Nov 2026): tabel penghitung diganti registri `batch_numbers` agar keunikan per toko dijamin indeks unik database dan perebutan baris penghitung pertama hilang (TD-09). Uji paralel 8–12 proses PHP pada SQLite: 0 nomor ganda, urutan tanpa celah, registri cocok; sebagian percobaan ditolak `database is locked` khas SQLite (kunci seluruh file, `lockForUpdate` tidak berlaku) dan di-rollback penuh. Perilaku antre kunci baris MySQL belum diuji paralel karena tidak boleh menjalankan migration di MySQL.
- Verifikasi browser (headless Chrome, SQLite sementara + DemoSeeder di luar repo; MySQL tidak disentuh): 23/23 cek lulus, 0 error console. Meliputi pratinjau kode berubah saat produk diganti (BKY → DAI), simpan dengan nomor palsu disisipkan (diabaikan, tersimpan `DAI-20261119-000001`), nomor tetap setelah ubah, batch lama `L-231` tetap tampil dan bisa dibuka, filter nomor batch, tanpa overflow 1440/820/390 px.
- MySQL lokal: `php artisan migrate` (bukan `fresh`) **sudah dijalankan 19 November 2026** atas persetujuan pengguna sesi, setelah tambah batch error 500 karena tabel `batch_numbers` belum ada. Tabel `batch_numbers` dan kolom `batches.manufacturer_lot` kini ada, 5 batch lama utuh; simpan batch di MySQL diuji lewat transaksi yang di-rollback (`DAI-20261119-000001`, tanpa sisa data). Database bersama/produksi tetap butuh persetujuan PM/tim.
- Sisa: mockup `form-batch.html` dan `inventaris-fefo.html` masih menampilkan nomor lot manual; proposal/backlog PBI-01 menyebut "nomor lot" sebagai isian merchant, sehingga perubahan perlu disetujui tim (lihat TD-09).

**Pengulangan alur integrasi PBI-01, 02, 03 (19 November 2026).** PBI-01 (`615bc30`), PBI-02 (`a50214b`), dan PBI-03 (`33ffa5b`) dulu masuk `main` lewat push langsung. Atas keputusan PM, ketiganya dikeluarkan dari `main` lalu diajukan ulang lewat branch `Arif`, dalam tiga PR berurutan:
- Hash di bawah memakai riwayat `main` setelah dibersihkan dari trailer otomatis (8 Desember 2026); hash lama tidak lagi cocok. Cadangan sebelum pembersihan disimpan PM di luar repo.
- **PR 1 (keluarkan):** `db66224` revert PBI-02, `cccc8ac` tunda jadwal PBI-03, `1627f72` revert selektif PBI-01. Model `Batch`, migration, seeder, guard PBI-13, rute aturan diskon, ringkasan dashboard, dan inbox notifikasi tetap ada. Test: 61 lulus / 6 gagal (F-03 ×2; PBI-05 `test_batch_controller_calculates_clearance_price_on_store_and_update`; PBI-13 `test_merchant_pending_tidak_bisa_membuka_menu_jual`, `test_setelah_disetujui_merchant_bisa_membuka_inventaris`, `test_merchant_rejected_tetap_tidak_bisa_membuka_menu_jual`). Kegagalan PBI-05 dan PBI-13 sengaja dan sementara: rute inventaris belum ada sampai PR 2. Merge dengan "Create a merge commit" agar hash di atas tetap berlaku. **Sudah masuk `main` 19 November 2026 sebagai PR #5 (merge commit `8953194`).**
- **PR 2 (kembalikan PBI-01 dan PBI-02):** `git revert 1627f72` lalu `git revert db66224`, ditambah perbaikan test PBI-05 setelah Andhika setuju. Disiapkan lokal sebelum PR 1 di-merge agar jeda `main` tanpa inventaris sesingkat mungkin. Hasil di branch `Arif`: `32a31eb` (PBI-01, termasuk nomor batch otomatis) dan `0bd01b3` (PBI-02); kode identik dengan sebelum dikeluarkan. Test: 125 lulus / 3 gagal (F-03 ×2; test PBI-05 yang masih mencari nomor lot ketikan). **Sudah masuk `main` 19 November 2026 sebagai PR #6 (merge commit `0772e63`).** Perbaikan satu baris test PBI-05 dikerjakan Andhika sendiri dan masuk lewat PR #8 (21 November 2026).
- **PR 3 (Sprint 2, setelah 22 November 2026):** `git revert cccc8ac` untuk mengaktifkan kembali jadwal PBI-03.

**Pendaftaran pembeli — fondasi autentikasi multi-peran Sprint 1 (22 November 2026, branch `Arif`).** UC-01 di proposal dan PRD (Autentikasi multi-peran) mewajibkan registrasi untuk merchant, pembeli, dan admin; sebelumnya hanya merchant yang bisa mendaftar, sehingga akun pembeli hanya bisa dibuat lewat seeder.
- Baru: `BuyerRegistrationController`, `RegisterBuyerRequest`, view `auth/register-buyer.blade.php` (gaya sama dengan daftar merchant), rute `GET/POST /daftar` (`buyer.register`, hanya tamu, POST dibatasi `throttle:10,1`). Peran selalu `buyer` dari server; isian `role` di request diabaikan. Setelah daftar, pembeli langsung masuk (sesi diganti) dan diarahkan ke dashboard. Tidak ada migration baru (kolom `role` default `buyer` dan `phone` sudah ada).
- Berubah: `auth/login.blade.php` (tautan "Daftar sebagai pembeli"), `routes/web.php`.
- Test: `tests/Feature/BuyerRegistrationTest.php` (7 test). PBI-02: test baru `test_urutan_ikut_berubah_setelah_tanggal_kedaluwarsa_diubah` melengkapi kriteria 2; kriteria 1–3 PBI-02 dicentang di backlog.
- Akun admin tetap dibuat lewat seeder (tidak ada pendaftaran admin publik).

**Batch PBI-11 — Auto-Cancel Timeout Pesanan (Arvi Ahmad Nahid, 19 November 2026).**
- Implementasi penuh PBI-11 sesuai Proposal Bab III (SKF-11), Bab IV (UC-11, Class Diagram `CheckoutService`), dan backlog.
- Logika bisnis: `app/Services/CheckoutService.php` (`cancelExpiredOrders`, `cancelOrder` dengan DB transaction dan row locking `lockForUpdate` sesuai SKNF-04, pemulihan kuota stok batch, evaluasi ulang status batch via `DiscountEngine`, flush cache katalog clearance, serta notifikasi ke pembeli). Bagian checkout diserahkan ke PBI-08 (Aqil).
- Scheduled Task / Artisan Command: `app/Console/Commands/CancelExpiredOrdersCommand.php` (`orders:cancel-expired`, opsi `--dry-run`), didaftarkan pada scheduler `routes/console.php` (`everyMinute()`).
- Controller & Web UI: `app/Http/Controllers/OrderController.php`, rute `/pesanan` & `/pesanan/{order}`, view `resources/views/orders/index.blade.php` (tab Aktif, Selesai, Dibatalkan, rincian item, alasan pembatalan) dan `resources/views/orders/show.blade.php` mengacu mockup proposal hal 44.
- Navigasi: Tautan "Pesanan Saya" ditambahkan pada navigasi pembeli (`layouts/partials/nav.blade.php`) dan dashboard pembeli (`dashboard.blade.php`).
- Database: Migration `2026_11_19_000002_add_cancellation_reason_to_orders_table.php`, update model `Order.php`.
- Test: 15/15 test di `tests/Feature/OrderAutoCancelTest.php` lulus (50 assertion). Zero regression.

**Batch PBI-08 — Keranjang Multi-Item dan Checkout (Aqil Demisiva Aghdaq, 26 November 2026).**
- Implementasi penuh PBI-08 sesuai Proposal Bab III (SKF-08, SKNF-04, SKNF-07) dan mockup `keranjang.html` serta `checkout.html`.
- Logika bisnis: `app/Services/CheckoutService.php` (`processCheckout` dengan pemisahan dokumen pesanan per merchant, DB transaction atomik dan pessimistic locking `lockForUpdate` pada baris batch untuk mencegah overselling, snapshot `unit_price` dan `unit_cost` pada `order_items`, reservasi stok kuota, validasi zero-tolerance expired batch, pembersihan item keranjang, dan pembersihan cache etalase).
- Controller & Routing: `CartController.php` (`index`, `add`, `update`, `destroy`), `CheckoutController.php` (`index`, `process`), rute terproteksi `auth` di `routes/web.php`.
- UI & Blade View: `resources/views/cart/index.blade.php` (pengelompokan item per toko mitra, kontrol jumlah +/-, subtotal per toko, ringkasan belanja, disclaimer batas waktu) dan `resources/views/checkout/index.blade.php` (metode pengambilan self pick-up, rincian pesanan per merchant, input catatan untuk penjual, rincian biaya layanan & pengiriman, timer batas 15 menit).
- Navigasi: Tautan "Keranjang Belanja" dengan counter badge ditambahkan pada menu navigasi pembeli (`layouts/partials/nav.blade.php`) dan dashboard pembeli (`dashboard.blade.php`).
- Test: 10/10 test di `tests/Feature/CartAndCheckoutTest.php` lulus (48 assertions). Suite penuh 159 lulus, 1 gagal (pre-existing lot number Andhika). Zero regression.

**Perbaikan hasil review PR #12, PBI-08 (Arif, 4 Desember 2026; keputusan PM, Aqil perlu diinformasikan).**
- Biaya layanan dikenakan per pesanan (satu pesanan per toko), tetapi halaman checkout hanya menampilkan Rp1.000 sekali. Sekarang halaman menampilkan Rp1.000 × jumlah toko, sama dengan tagihan. Angkanya disatukan di `CheckoutService::SERVICE_FEE`.
- Klik ganda "Buat pesanan" bisa membuat pesanan dan reservasi stok ganda. Sekarang keranjang dikunci dan dibaca di dalam transaksi, dan semua batch dikunci sekaligus dalam urutan id untuk mencegah deadlock antar-checkout.
- Error database tampil mentah ke pembeli dan tidak tercatat di log. Sekarang hanya `App\Exceptions\CheckoutException` (keranjang kosong, stok kurang, kedaluwarsa, tidak lagi clearance) yang pesannya ditampilkan; error lain di-`report()` dan diganti pesan umum.
- Rute keranjang dan checkout memakai `role:buyer` (F-11), dan checkout mengecek ulang status clearance seperti `CartController::add`.
- File: `app/Exceptions/CheckoutException.php` (baru), `app/Services/CheckoutService.php`, `app/Http/Controllers/CheckoutController.php`, `routes/web.php`, `tests/Feature/CartAndCheckoutTest.php` (+5 test; 4 di antaranya gagal pada kode sebelum perbaikan).
- Test: `CartAndCheckoutTest` 15/15 lulus; suite penuh 182 lulus, 0 gagal.
- Belum: tombol "Buat pesanan" belum dinonaktifkan setelah diklik (perubahan UI); penguncian belum diuji paralel di MySQL (SQLite mengabaikan `lockForUpdate`); perlu konfirmasi tim apakah biaya layanan memang per pesanan (mockup `checkout.html` hanya memuat satu toko) dan apakah kriteria 6 ("item dibatalkan") cukup dipenuhi dengan menolak seluruh checkout.

## Rencana Batch 2 — Sprint 2: PBI-03 sampai 07
Tujuan: menutup Sprint 2 dengan bukti test. Plan sekali, implementasi dan test kolektif. Pekerjaan teridentifikasi: F-01, F-03, F-02, F-09/F-10; PBI-03 periksa apakah halaman notifikasi perlu dihubungkan (rute `/notifikasi` mengembalikan JSON menurut komentar di `routes/web.php`, belum diverifikasi); cocokkan kriteria `docs/backlog/PBI-03..07` dengan kode dan test. Bukan lingkup Batch 2: PBI-08 ke atas.

## Bug dan temuan terbuka
| ID | Sev. | Ringkasan | Keterangan |
|---|---|---|---|
| S-01 | High (keamanan) | Kredensial demo tertanam di source | Kata sandi demo literal ada di `database/seeders/UserSeeder.php` (baris 27) dan tombol "Masuk sebagai demo" di `resources/views/auth/login.blade.php` (baris ~80–88). Bila seeder demo dijalankan di lingkungan bersama/produksi, akun dengan kata sandi yang dapat ditebak aktif dan tombolnya membocorkannya. Sebagian ditangani 19 Nov 2026: kotak akun demo di halaman login kini hanya tampil saat `APP_ENV=local` dan hanya mengisi form. Kata sandi seeder tetap literal; perlu keputusan tim untuk seeder produksi |
| F-01 | Critical → diperbaiki 19 Nov 2026 | `/katalog` dan `/katalog-clearance` crash 500 untuk tamu | Layout kini mendukung tamu (header publik tanpa sidebar). Tamu mendapat HTTP 200; 6 dari 7 test katalog kini lulus. Sisa 1 test gagal karena label "Hemat 50%" tidak ada di view katalog publik (milik PBI-05/07), bukan crash |
| F-03 | Medium → diperbaiki | 2 test aturan diskon (update/hapus) 403 | `routes/web.php` kini memakai `->parameters(['aturan-diskon' => 'discountRule'])`; `DiscountRuleTest` lulus 10/10 |
| F-02 | High → diperbaiki (PR #3) | Katalog tidak memfilter merchant `verified` | `PublicCatalogController` kini menyaring `merchants.verification_status = verified`; ada test-nya |
| F-07 | High → selesai | Checkout, `PaymentService`, `ImpactCalculator`, rute webhook belum ada | Semua sudah ada di `main` (PBI-08, 09, 14) |
| B-06 | Medium | Auto-delisting mengubah batch `sold`/`wasted` menjadi `expired` | `DelistExpiredBatchesCommand` hanya memeriksa status bukan `expired` atau `clearance_price` terisi, sehingga status akhir lain ikut tertimpa. Milik PBI-06 (Andhika); belum ada PR per 20 Des 2026 |
| F-08 | Medium | Stack berbeda dari PRD: cache/queue `database`, bukan Redis | Perubahan konfigurasi lewat keputusan tim |
| F-09 | Low → selesai (PR #3) | `ClearanceCatalogController::index` (cache) kode mati | Rute `/katalog-clearance` kembali memakai `ClearanceCatalogController`; `/katalog` memakai `PublicCatalogController` |
| F-10 | Low → sebagian | Koordinat default Bandung hard-coded; `lat`/`lng`/`radius` tanpa validasi; radius hanya aktif di tab "terdekat" | Validasi `lat`/`lng`/`radius` sudah ada (PR #3); koordinat default Bandung masih tertulis di kode |
| F-11 | Medium → diperbaiki (PR #12, 4 Des 2026) | `POST /keranjang/tambah/{batch}` tanpa `role:buyer`; tidak ada rute lihat/ubah keranjang | Rute keranjang dan checkout kini `auth` + `role:buyer`; ada test-nya |
| T-01 | Medium | Koreksi tanggal batch expired lewat persetujuan Admin belum dibangun | Butuh tabel, UI, dan notifikasi baru; belum ada di PRD; usul backlog terpisah |
| T-02 | Info | Validasi `UpdateBatchRequest` berjalan sebelum `ensureOwnedBy` | Dampak kecil |
| D-01 | Info | `docs/README.md` memuat catatan teknis; tabel status lamanya diganti tautan ke berkas ini | Selesai |
| F-12 | Low | Waktu notifikasi PBI-03 tampil berbahasa Inggris ("1 minute ago", "04 Dec 2026") di UI berbahasa Indonesia | Ditemukan saat verifikasi browser 4 Des 2026. Perlu locale Carbon `id`; ini perubahan teks UI, jadi tentukan mode antislop dulu. Catatan data demo: `DemoSeeder` membuat notifikasi H-7 untuk batch H-6, sehingga badge "H-7" berdampingan dengan judul "tersisa H-6" |

## Tertunda
- Keputusan tim: PR #37 (tema UI tahap 1) mengganti font Inter ke Nunito dan warna emerald ke hijau petrol mengikuti `mockupFinal`, berbeda dengan [DESIGN.md](DESIGN.md) dan TD-07. Bila diterima, DESIGN.md dan TD-07 diperbarui.
- Uji browser PBI-12 (13 langkah di `docs/backlog/PBI-12-ulasan-dispute.md`).
- ~~Menjalankan migration FK RESTRICT di MySQL~~: **selesai pada 19 November 2026** di database lokal `pangankita` (MariaDB 10.4.32, XAMPP). Seluruh 18 migration berjalan (`php artisan migrate`, bukan `fresh`); `order_items.batch_id` terverifikasi `RESTRICT`. Berlaku untuk lokal saja; database bersama/produksi tetap butuh persetujuan PM/tim.
- Verifikasi visual di browser dan pencocokan mockup (inventaris, dashboard, edit batch expired, halaman verifikasi admin); butuh berkas mockup dari proposal.
- Commit/PR perubahan Batch 1 dan dokumentasi ini.
- Keputusan tim: koreksi tanggal Admin (T-01) dan penanganan kredensial demo (S-01).
- Keputusan tim: SKNF-06 di proposal menyebut Mobile-First, sedangkan arahan produk dan mockup kini Desktop-First (lihat [DESIGN.md](DESIGN.md) §14). Bunyi proposal belum diubah.
- Keputusan tim: mockup masih di luar Git (`../mockup/`), sehingga anggota lain belum bisa mengaksesnya lewat repo. Pilihan: salin ke repo (mis. `docs/mockup/`) atau simpan di lokasi bersama lain.
- Proposal §4.5 baru mencantumkan 14 dari 18 halaman mockup; `register-merchant`, `detail-produk`, `keranjang`, dan `index` perlu ditambahkan (perubahan proposal lewat keputusan tim).
- Logo final belum ada; logo "PK" di mockup berstatus Rekomendasi (DESIGN.md).
- Faktor CO₂e PBI-15 (2,5 kg CO₂e per kg di mockup) belum punya sumber resmi; wajib dikonfirmasi sebelum dipakai di aplikasi. Kode sudah memakainya sebagai nilai bawaan di `config/impact.php` (bisa diganti lewat `IMPACT_CO2E_PER_KG`); halaman menandainya sebagai perkiraan kasar.
- Tailwind Play CDN (R-40) hanya untuk prototipe; aplikasi Laravel direkomendasikan memakai build Vite.
- Pengujian manual mockup oleh manusia: uji keyboard penuh, pembaca layar, dan perangkat fisik (belum dilakukan; status BLOCKED di audit-002).
- Integrasi backend: semua aksi mockup masih simulasi; validasi harus diterapkan ulang di FormRequest Laravel per PBI.
