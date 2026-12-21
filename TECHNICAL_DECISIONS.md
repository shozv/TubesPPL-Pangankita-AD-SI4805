# Keputusan Teknis

Referensi bersama tim. Setiap entri: **keputusan**, **alasan**, **dampak**, **lokasi kode**, **status**.

## Cara mengubah keputusan
Keputusan berstatus *Berlaku* tidak diubah sepihak. Usulkan perubahan (issue/PR) → evaluasi tim (PM memutuskan bila sengketa) → tambahkan entri baru yang menyebut "menggantikan TD-xx" dan ubah status entri lama menjadi *Digantikan*. Jangan menghapus entri lama. Bug di luar lingkup dicatat di [PROJECT_STATUS.md](PROJECT_STATUS.md).

## TD-01 — `shelfLifeLevel()` dipisah dari `status` clearance (PBI-01/05)
- **Keputusan:** tingkat masa simpan (normal/warning/critical/expired) dihitung dari sisa hari lewat `Batch::shelfLifeLevel()`; kolom `batches.status` tetap dipakai siklus clearance (`DiscountEngine`). UI inventaris, dashboard, dan edit memakai `shelfLifeLevel()` untuk hitungan "kritis", warna, dan chip, plus chip "Clearance" bila `status = clearance`.
- **Alasan:** aturan default mencakup 0–7 hari, jadi batch ≤ H-7 hampir selalu `clearance` dan tidak pernah `warning`/`critical`; kriteria PBI-01 menuntut tingkat itu tampil.
- **Dampak:** `DiscountEngine`/`RefreshBatchStatuses` tidak diubah; jangan membaca `status` untuk menentukan tingkat kritis.
- **Status:** Berlaku.

## TD-02 — Aturan FEFO (PBI-02)
- **Keputusan:** urutan satu sumber di `FefoService` (`expiry_date ASC`, lalu `id`). Batch layak alokasi: `qty_available > 0`, `expiry_date >= hari ini` (dicek langsung, zona Asia/Jakarta, tidak bergantung status), dan status bukan `expired`/`wasted`/`sold`. `allocate()` hanya merencanakan.
- **Alasan:** batch lewat tanggal tidak boleh teralokasi walau scheduler belum memperbarui status (zero-tolerance).
- **Dampak:** pengurangan stok dan row lock terjadi di checkout (PBI-08); checkout wajib memakai `FefoService`.
- **Status:** Berlaku.

## TD-03 — Middleware `merchant.verified` (PBI-13)
- **Keputusan:** `EnsureMerchantVerified` dipasang pada grup `merchant/*` di `routes/web.php` (produk, inventaris, aturan diskon). Sengaja tidak dipasang pada notifikasi, dashboard, login/logout. `MerchantController::currentMerchant()` tetap sebagai guard kedua.
- **Alasan:** merchant pending/rejected tidak boleh mengakses fitur penjualan tetapi harus bisa membaca alasan penolakan.
- **Dampak:** fitur penjualan baru khusus merchant (Sprint 3/4) wajib masuk grup berguard ini.
- **Status:** Berlaku.

## TD-04 — Perlindungan riwayat transaksi (PBI-01)
- **Keputusan:** FK `order_items.batch_id` diubah dari CASCADE ke **RESTRICT** (migration `2026_11_19_000001_restrict_order_items_batch_fk.php`). Pengecekan di `BatchController::destroy` (transaksi + `lockForUpdate()` + `orderItems()->exists()` untuk status order apa pun) hanya memberi pesan ramah dan menutup race; `QueryException` SQLSTATE 23000 ditangkap sebagai pengaman terakhir. Tanpa SoftDeletes.
- **Alasan:** snapshot `order_items` (qty, `unit_price`, `unit_cost`) adalah dasar laporan PBI-14/15; ERD tanpa `deleted_at` dan unique `(product_id, lot_number)` akan bentrok dengan soft delete.
- **Dampak:** batch yang pernah masuk order tidak bisa dihapus; merchant diarahkan mengubah qty menjadi 0. `lockForUpdate()` efektif di MySQL/InnoDB, SQLite mengabaikannya.
- **Status:** Berlaku. Migration sudah dijalankan dan terverifikasi (`RESTRICT`) di database lokal MariaDB pada 19 November 2026; database bersama/produksi menunggu persetujuan PM/tim.

## TD-05 — Edit batch (PBI-01)
- **Keputusan:** update boleh `qty_available >= 0` (0 → `sold` lewat `evaluateBatch`); store tetap `> 0`. Batch expired: field non-tanggal boleh dikoreksi, `expiry_date` dikunci (koreksi hanya lewat persetujuan Admin, fiturnya belum dibangun). Batch `wasted` tidak bisa diedit.
- **Alasan:** stok bisa habis lewat checkout sehingga qty 0 sah; batch expired tidak boleh hidup kembali lewat form merchant.
- **Dampak:** koreksi tanggal oleh Admin menjadi backlog terpisah (T-01 di PROJECT_STATUS.md).
- **Status:** Berlaku.

## TD-06 — Menjaga business logic yang sudah benar
- **Keputusan:** perbaikan harus minimal dan tertarget; tanpa refactor modul yang tidak berkaitan. Logika PBI-05 (`DiscountEngine`), PBI-06 (delisting zero-tolerance), dan PBI-03 (notifikasi idempoten) sudah terbukti test; diubah hanya dengan persetujuan dan bukti tanpa regresi.
- **Alasan:** mencegah regresi lintas anggota saat banyak orang mengubah repo yang sama.
- **Dampak:** perubahan pada logika milik PBI orang lain mengikuti aturan koordinasi di [TEAM_RESPONSIBILITIES.md](TEAM_RESPONSIBILITIES.md).
- **Status:** Berlaku.

## TD-07 — Panduan desain project-level (UI)
- **Keputusan:** dua panduan desain tambahan dipasang di folder panduan proyek (bukan global): Vercel `web-design-guidelines` (aturan dipatok lokal pada commit `434b7f9`, ditambah `pangankita-overrides.md`; tanpa fetch dari internet) dan `frontend-design` (berkas asli, tidak diubah). Stageshow dan Kubai Icons tidak dipasang. Urutan prioritas: Proposal/PRD → DESIGN.md → mockup → antislop → frontend-design → web-design-guidelines. Frontend-design hanya untuk layar/komponen baru tanpa mockup; web-design-guidelines untuk review kode UI sebelum merge. Pola titik tengah, sentence case, uppercase header tabel, dan font tetap sesuai DESIGN.md (Nunito sejak PR #37, 21 Desember 2026; sebelumnya Inter).
- **Alasan:** aturan Vercel yang diambil live tidak dipatok versinya (risiko perubahan diam-diam dan prompt injection) dan memuat aturan React/Next.js serta Title Case yang tidak cocok untuk Blade berbahasa Indonesia. Frontend-design mendorong "aesthetic risk" yang bisa bertentangan dengan identitas visual yang sudah disepakati. Stageshow berbasis React untuk ilustrasi pemasaran; lisensi Kubai Icons *source-available* dan gayanya (glow, gradasi, hover-morph) bertentangan dengan DESIGN.md.
- **Dampak:** lisensi asli dan `SOURCE.md` (repo, commit, hash) ada di tiap folder panduan. Memperbarui salinan aturan Vercel atau mengganti panduan mengikuti prosedur perubahan di atas. Tidak ada dependensi aplikasi yang ditambahkan.
- **Status:** Berlaku sejak 19 November 2026.

## TD-08 — Aset UI bersama tanpa build step
- **Keputusan:** gaya hasil mockup (DESIGN.md, eksperimen referensi Zoho) diterapkan ke Laravel lewat `resources/views/partials/head-assets.blade.php` (Tailwind CDN + token tema: radius kecil, tanpa bayangan, netral kebiruan), `public/css/pangankita.css`, dan `public/js/pangankita.js`. Perilaku UI dipasang lewat atribut `data-*` (`data-confirm`, `data-dialog-open`, `data-drawer-toggle`, `data-password-toggle`, `data-filter-scope`, `data-shelf-preview`), bukan skrip inline per view. Kotak akun demo di login hanya dirender saat `APP_ENV=local`.
- **Alasan:** presentasi progres Sprint 1 membutuhkan tampilan yang konsisten dengan mockup tanpa menambah pipeline Vite; Tailwind CDN sudah dipakai aplikasi (pengecualian prototipe di DESIGN.md).
- **Dampak:** view lain cukup memakai `@include('partials.head-assets')` atau `layouts.app`. Token tema mengubah warna `slate-50..300` dan radius untuk seluruh halaman yang memakai layout. Migrasi ke Vite untuk produksi tetap rekomendasi terbuka (DESIGN.md).
- **Status:** Berlaku sejak 19 November 2026.

## TD-09 — Nomor batch otomatis per toko (PBI-01)
- **Keputusan:** nomor batch dibuat backend dengan format `KODEKATEGORI-YYYYMMDD-NNNNNN` (Bakery BKY, Dairy DAI, Minuman MIN, Bahan Kering BKR, Sayur & Segar SSG, kategori lain UMM). Kode diambil dari relasi `product → category`, tanggal dari waktu simpan (Asia/Jakarta). Nomor urut berlaku per toko, lintas produk/kategori, dan tidak direset. Setiap nomor dicatat di registri `batch_numbers` dengan `unique(merchant_id, lot_number)` dan `unique(merchant_id, sequence)`; barisnya tetap ada saat batch dihapus (`batch_id` menjadi NULL). Penomoran satu toko digilirkan dengan `lockForUpdate` pada baris `merchants` (selalu sudah ada), lalu nomor berikutnya = `max(sequence) + 1`, semuanya dalam satu transaksi dengan insert batch. Nomor tetap disimpan di kolom `lot_number`; LOT asli produsen dicatat opsional di kolom baru `manufacturer_lot`.
- **Alasan:** `lot_number` sudah menjadi identitas batch di FEFO, notifikasi, katalog, keranjang, dan auto-delist (milik PBI lain); mengisinya dengan nomor internal membuat semua tampilan itu ikut benar tanpa mengubah kode PBI lain. Indeks unik registri menjamin di level database bahwa nomor tidak ganda dalam satu toko dan tidak dipakai ulang setelah batch dihapus; kunci baris merchant membuat penyimpanan paralel mengantre tanpa perebutan baris penghitung baru (versi awal memakai tabel penghitung `batch_number_sequences` + `insertOrIgnore`, diganti sebelum migration dijalankan di MySQL mana pun). Batch lama tidak masuk registri, sehingga indeks unik aman dibuat walau data lama memiliki nomor manual yang sama di produk berbeda.
- **Dampak:** `lot_number` dari request diabaikan pada simpan dan ubah; model `Batch` melempar `LogicException` bila `lot_number` diubah setelah dibuat. Batch lama (nomor ketikan manual) tidak diubah dan tetap bisa diedit/dihapus; nomor sistem yang kebetulan sama dengan nomor manual lama di toko yang sama dilewati. Validasi unik per produk di FormRequest dihapus (indeks unik `product_id, lot_number` di database tetap ada). Guard model tidak berlaku untuk update massal query builder; tidak ada kode yang melakukannya.
- **Lokasi kode:** `app/Services/BatchNumberService.php`, `database/migrations/2026_11_19_000002_add_batch_numbering.php`, `BatchController::store/update`, `Store/UpdateBatchRequest`, `Batch::booted()`, view `merchant/inventory/{create,edit,index}`, `public/js/pangankita.js` (`data-batch-preview`), test `tests/Feature/BatchNumberingTest.php`.
- **Status:** Berlaku sejak 19 November 2026; disetujui tim pada 22 November 2026 sebagai perbedaan yang sah dari proposal (UC-03 "nomor lot" diisi merchant). Menggantikan isian manual nomor lot di form batch (mockup `form-batch.html` masih menampilkan input manual).

## TD-10 — Rumus laporan finansial (PBI-14)
- **Keputusan:** (1) *Recovered revenue* = Σ(`qty` × `unit_cost`) pesanan `completed` (rumus PRD §9); ini nilai modal yang terselamatkan, bukan uang masuk. Uang masuk ditampilkan terpisah sebagai *total penjualan* = Σ(`qty` × `unit_price`). (2) *Perputaran stok* = unit terjual ÷ (unit terjual + stok aktif saat ini), stok aktif = `qty_available` batch yang bukan `expired`/`sold`/`wasted`. (3) Waktu pesanan = `completed_at`, atau `updated_at` bila kosong; periode laporan per bulan dalam Asia/Jakarta. (4) Logika di `ImpactCalculator` (class diagram proposal), bukan di controller/view.
- **Alasan:** PRD dan kriteria PBI-14 mewajibkan snapshot `unit_cost`; tanpa data stok awal per periode, perputaran stok klasik (HPP ÷ rata-rata persediaan) tidak bisa dihitung, sehingga dipakai ukuran *sell-through* yang bisa dijelaskan di halaman.
- **Dampak:** bila diskon sangat dalam, total penjualan bisa lebih kecil dari recovered revenue (barang dijual di bawah harga pokok); halaman menjelaskan hal ini. Perputaran memakai stok saat ini, jadi angka bulan lalu ikut berubah bila stok berubah.
- **Status:** Diusulkan; menunggu persetujuan tim/PM, terutama definisi perputaran stok.

## TD-11: Laravel Dusk untuk test E2E (Modul 3)
- **Keputusan:** `laravel/dusk` dipasang sebagai dependensi dev (`require-dev`). Test browser ada di `tests/Browser`, terpisah dari suite PHPUnit (`phpunit.xml` hanya memuat Unit dan Feature). Setiap kelas test menulis strategi partisi dan kondisi batas di komentar atas kelas. Test tidak mengosongkan database; tiap test hanya menghapus data yang dibuatnya sendiri.
- **Alasan:** Modul 3 praktikum meminta E2E testing dengan Laravel Dusk sebagai regression test berbasis browser.
- **Dampak:** `php artisan test` tidak berubah. Dusk hanya dijalankan dengan database lokal sendiri. Route login Dusk hanya aktif di luar environment `production`, jadi server deploy wajib memakai `APP_ENV=production`.
- **Lokasi kode:** `composer.json`, `tests/DuskTestCase.php`, `tests/Browser/`, cara menjalankan di [README.md](README.md#test-browser-laravel-dusk).
- **Status:** Diusulkan PM pada 20 Desember 2026; berlaku setelah PR disetujui tim.
