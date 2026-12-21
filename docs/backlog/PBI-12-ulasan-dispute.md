# PBI-12 — Penilaian Mutu Pangan dan Komplain/Dispute

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 2 (23 November–20 Desember 2026) |
| Pemilik | Arvi Ahmad Nahid (102022400222) |
| Prioritas | Sedang |
| Kebutuhan fungsional | SKF-15 |
| Entitas terkait | `reviews`, `disputes`, `orders` |
| Bergantung pada | PBI-10 |
| Membuka jalan untuk | PBI-14 |

## Tujuan

Pembeli menilai kondisi pangan yang diterima serta mengajukan refund/dispute bila barang tidak sesuai atau rusak, dengan penyelesaian oleh Admin.

## Ruang Lingkup

- Ulasan rating dan komentar untuk pesanan `completed`.
- Pengajuan dispute dengan alasan dan bukti foto.
- Moderasi dispute oleh Admin dengan catatan keputusan.

## Kriteria Penerimaan

- [x] Pembeli dapat mengirim satu ulasan (rating + komentar) per pesanan yang selesai.
- [x] Ulasan tidak dapat dikirim untuk pesanan yang belum `completed`.
- [x] Pengajuan dispute menampilkan alasan dan mengunggah bukti foto.
- [x] Admin dapat memutuskan dispute menjadi `resolved` atau `rejected` beserta catatan.
- [x] Pembeli melihat status dan hasil penanganan disputenya.

## Di Luar Cakupan

- Refund otomatis melalui payment gateway.

---

## Ringkasan Implementasi Akhir

### 1. Struktur Data & Model
- **Migration tambahan:** `database/migrations/2026_12_10_000001_add_merchant_and_moderation_fields_to_reviews_and_disputes_tables.php`
  - Menambah `merchant_id` + indeks `(merchant_id, rating)` pada `reviews` (tanpa mengubah migration fondasi lama, lengkap dengan `down()` dan backfill otomatis dari `orders.merchant_id`).
  - Menambah indeks unik `order_id`, kolom `merchant_id`, `description`, `resolved_by` (`nullOnDelete`), dan indeks `(merchant_id, status)` pada `disputes`.
- **Model & Relasi:**
  - `App\Models\Review`: konstanta `MIN_RATING`/`MAX_RATING`, cast `rating => integer`, relasi `order()`, `user()`, `merchant()`, scope `forMerchant()`, `withRating()`.
  - `App\Models\Dispute`: konstanta `STATUS_OPEN`, `STATUS_RESOLVED`, `STATUS_REJECTED`, `STATUSES`, relasi `order()`, `user()`, `merchant()`, `resolver()`, helper status & bukti (`isOpen`, `isResolved`, `isRejected`, `isFinalized`, `hasEvidenceRecord`, `hasAvailableEvidence`), scope `open()`, `status()`, `forMerchant()`.
  - Relasi balik & helper ditambahkan pada `Order` (`isDisputed`, `isOwnedBy`, `hasReview`, `hasDispute`, `canBeReviewedBy`, `canBeDisputedBy`), `User` (`reviews`, `disputes`, `resolvedDisputes`), dan `Merchant` (`reviews`, `disputes`).

### 2. Service, Validasi, & Controller
- **Exception & Eligibility:** `App\Exceptions\ReviewDisputeException`, `App\Services\ReviewDisputeEligibilityService`.
- **Service Atomik:** `App\Services\ReviewService` (`submitReview`) dan `App\Services\DisputeService` (`submitDispute`, `resolveDispute`) dengan `DB::transaction` + `lockForUpdate()`, guard defensif input, pembersihan berkas otomatis bila transaksi gagal, serta notifikasi hasil moderasi ke pembeli.
- **FormRequest:** `StoreReviewRequest`, `StoreDisputeRequest`, `ModerateDisputeRequest`.
- **Controller:** `OrderReviewController`, `OrderDisputeController`, `Admin\DisputeModerationController` (mendukung respons Web/Blade dan JSON), serta eager loading `review` & `dispute` pada `OrderController` untuk mencegah N+1 query.

### 3. Tampilan UI & Aset
- **Pembeli:** `resources/views/orders/partials/_review-and-dispute-section.blade.php`, `resources/views/orders/show.blade.php`, dan `resources/views/orders/index.blade.php` (pemilih rating bintang responsif, ringkasan ulasan, form dispute dengan unggah bukti, pratinjau foto privat + dialog perbesar + fallback berkas hilang, serta strip/kartu status dan catatan keputusan Admin).
- **Admin:** `resources/views/admin/disputes/index.blade.php` (pola antrean + detail `.layout-dispute`, tab `open`/`resolved`/`rejected`/`all`, pencarian alasan/pembeli/toko/no. order, pratinjau bukti foto privat, konteks ulasan, form keputusan `PATCH`), `resources/views/dashboard.blade.php` (kartu ringkasan dispute), dan `resources/views/layouts/partials/nav.blade.php` (menu **Moderasi Dispute** + badge `open`).
- **CSS:** `public/css/pangankita.css` (`.layout-dispute`, `.pbi12-rating-grid`, `.pbi12-rating-tile`, `.pbi12-evidence-img`, `.pbi12-evidence-dialog`).

---

## Daftar Endpoint / Route Utama

| Method | URI | Route Name | Middleware | Keterangan |
|---|---|---|---|---|
| `POST` | `/pesanan/{order}/ulasan` | `orders.review.store` | `web`, `auth`, `role:buyer` | Menyimpan ulasan pembeli (1 ulasan per order `completed`). |
| `POST` | `/pesanan/{order}/dispute` | `orders.dispute.store` | `web`, `auth`, `role:buyer` | Mengajukan dispute pembeli beserta bukti foto opsional (1 dispute per order `completed`). |
| `GET` | `/pesanan/{order}/dispute/bukti` | `orders.dispute.evidence` | `web`, `auth` | Streaming bukti foto privat (hanya pembeli pemilik order, merchant terkait, atau Admin). |
| `GET` | `/admin/dispute` | `admin.disputes.index` | `web`, `auth`, `role:admin` | Halaman daftar antrean & detail moderasi dispute Admin (`?status=open\|resolved\|rejected\|all`, `?q=`, `?dispute=`). |
| `PATCH` | `/admin/dispute/{dispute}` | `admin.disputes.update` | `web`, `auth`, `role:admin` | Memutuskan dispute `open` menjadi `resolved` atau `rejected` beserta catatan Admin. |
| `GET` | `/admin/dispute/{dispute}/bukti` | `admin.disputes.evidence` | `web`, `auth`, `role:admin` | Streaming bukti foto privat khusus Admin. |

---

## Ketentuan Validasi, Status, & Keamanan

- **Syarat kelayakan order (pembeli):** order harus dimiliki oleh pembeli yang login (`403` jika bukan pemilik), berstatus `completed` (`422` untuk `pending_payment`, `paid`, `cancelled`, `disputed`), dan belum pernah memiliki ulasan/dispute (`422` jika duplikat).
- **Ulasan (`Review`):** `rating` wajib bilangan bulat `1–5`; `comment` opsional teks maks. `1000` karakter (spasi saja dinormalkan menjadi `null`). `user_id` dan `merchant_id` selalu ditentukan server dari akun login dan data `orders`.
- **Pengajuan Dispute (`Dispute`):** `reason` wajib teks maks. `255` karakter; `description` opsional teks maks. `2000` karakter; `evidence` opsional berkas `jpg`, `jpeg`, `png`, atau `webp` maks. `5 MB` (`5120 KB`). Status awal selalu `open` dari server.
- **Moderasi Admin:** hanya peran `admin` (`403` untuk `buyer`/`merchant`, redirect login/`401` untuk tamu). `status` wajib `resolved` atau `rejected`; `admin_note` wajib teks `5–1000` karakter. Transisi hanya sah dari `open → resolved|rejected`; dispute yang sudah final tidak dapat dimoderasi ulang (`DISPUTE_ALREADY_FINALIZED`, `422`).
- **Sinkronisasi Status Order & PBI-14:** jika diputuskan `resolved`, `orders.status` diubah menjadi `disputed` sehingga dikecualikan dari perhitungan `recovered_revenue` di `ImpactCalculator` (PBI-14) dan tidak dapat diulas lagi; jika `rejected`, `orders.status` tetap `completed`.
- **Keamanan Berkas Bukti:** disimpan di disk privat `local` (`storage/app/private/dispute-evidences`), tidak diekspos langsung ke direktori publik, dan disajikan melalui route terotorisasi dengan header `X-Content-Type-Options: nosniff` dan `Cache-Control: private, no-store`.

---

## Catatan Deployment ke `pangankita.my.id`

1. **Kompatibilitas Konfigurasi & Environment (`.env` produksi):**
   - Pastikan `APP_URL=https://pangankita.my.id`, `APP_ENV=production`, `APP_DEBUG=false`, dan `FILESYSTEM_DISK=local`.
   - Tidak ada URL lokal hardcode pada seluruh kode/view PBI-12 (seluruh tautan memakai helper `route(...)`).
   - Pastikan batas unggahan server mendukung bukti foto hingga 5 MB: `upload_max_filesize = 8M` & `post_max_size = 10M` di `php.ini`, serta `client_max_body_size 10M;` pada konfigurasi Nginx.
2. **Urutan Perintah Deployment di Server:**
   ```bash
   # 1. Pratinjau SQL migration terlebih dahulu
   php artisan migrate --pretend

   # 2. Jalankan migration (tanpa migrate:fresh pada database bersama/produksi)
   php artisan migrate --force

   # 3. Pastikan symlink public storage aktif (untuk kebutuhan umum aplikasi)
   php artisan storage:link

   # 4. Bersihkan dan bangun ulang cache produksi
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
3. **Izin Direktori Storage Privat:**
   - Bukti foto dispute PBI-12 disimpan di `storage/app/private/dispute-evidences` (bukan `storage/app/public`), sehingga walaupun `php artisan storage:link` dijalankan sebagai standar setup server, berkas bukti tetap aman dari akses publik langsung.
   - Pastikan folder `storage/app/private` dapat ditulis oleh user web server / PHP-FPM (mis. `www-data`) agar unggahan foto bukti tidak gagal.
4. **Kompatibilitas Merge ke `main`:**
   - Seluruh route PBI-12 menggunakan pola unik (`/pesanan/{order}/ulasan`, `/pesanan/{order}/dispute*`, `/admin/dispute*`) dan tidak bentrok dengan modul lain.
   - Migration bersifat aditif (hanya menambah kolom/indeks baru dan backfill `merchant_id`) sehingga aman dijalankan di atas data produksi yang sudah ada.

---

## Checklist UAT (`pangankita.my.id`)

### Alur Pembeli
- [ ] Buka `/pesanan` sebagai Pembeli: pesanan `pending_payment`, `paid`, dan `cancelled` **tidak** menampilkan tombol/form **Beri Ulasan** maupun **Ajukan Dispute**.
- [ ] Buka rincian pesanan berstatus `completed`: kartu **Beri Ulasan** dan **Ajukan Dispute / Komplain** tampil rapi (cek di desktop dan mobile).
- [ ] Uji validasi ulasan: kirim tanpa memilih rating → tampil pesan error validasi dan `old('comment')` tetap terjaga.
- [ ] Kirim ulasan valid (rating 1–5 + komentar) → flash sukses muncul, form ulasan digantikan ringkasan ulasan (`Sudah Diulas`, bintang, komentar, waktu WIB), dan badge `★ X/5 · Diulas` muncul di `/pesanan`.
- [ ] Uji validasi dispute: kirim dengan alasan kosong atau berkas non-gambar (`.pdf`) / > 5 MB → ditolak dengan pesan error dan `old('description')` terjaga.
- [ ] Kirim dispute valid dengan foto bukti (`.jpg`/`.png`/`.webp` ≤ 5 MB) → flash sukses muncul, status tampil `Menunggu Peninjauan · Open`, pratinjau gambar & tombol **Perbesar pratinjau** berfungsi.

### Alur Moderasi Admin & Tindak Lanjut
- [ ] Coba akses `/admin/dispute` menggunakan akun Pembeli atau Merchant → ditolak `403`.
- [ ] Masuk sebagai Admin → buka `/dashboard`, pastikan ringkasan jumlah dispute (`Open`, `Resolved`, `Rejected`) dan tombol **Buka moderasi dispute** muncul.
- [ ] Buka `/admin/dispute` → cek filter tab (`Menunggu Peninjauan`, `Disetujui`, `Ditolak`, `Semua`), pencarian no. order/alasan/toko, dan pratinjau bukti foto (inline, modal perbesar, dan tab baru).
- [ ] Uji validasi catatan Admin (< 5 karakter) → ditolak dengan pesan error.
- [ ] Putuskan satu dispute menjadi **Setujui (Resolved)** dengan catatan → flash sukses muncul, status menjadi final (form keputusan hilang), status order berubah ke `disputed`.
- [ ] Putuskan satu dispute lain menjadi **Tolak (Rejected)** dengan catatan → status dispute menjadi `rejected` dan status order tetap `completed`.
- [ ] Kembali login sebagai Pembeli → buka rincian pesanan & `/pesanan` → pastikan status akhir (`Resolved`/`Rejected`), **Catatan Keputusan Admin**, nama Admin pemutus, waktu keputusan WIB, serta notifikasi baru tampil dengan jelas.

---

## Verifikasi Otomatis

- **Test PBI-12 (7 berkas):** `ReviewAndDisputeSchemaTest`, `ReviewAndDisputeValidationTest`, `OrderReviewStoreTest`, `OrderDisputeStoreTest`, `OrderReviewAndDisputeViewTest`, `AdminDisputeModerationTest`, `ReviewAndDisputeEdgeCaseTest` — **67 passed (707 assertions)**.
- **Full Test Suite Proyek:** **298 passed (1690 assertions)**, 0 gagal.
- **Laravel Pint:** `passed` untuk seluruh berkas PHP PBI-12.
