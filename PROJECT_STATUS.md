# Status Proyek PanganKita

Sumber status bersama tim. Terakhir diperbarui: 18 November 2026, setelah Batch 1. Diperbarui setelah setiap batch (aturan: [CONTRIBUTION_GUIDELINES.md](CONTRIBUTION_GUIDELINES.md)). Pemilik PBI: [TEAM_RESPONSIBILITIES.md](TEAM_RESPONSIBILITIES.md).

Definisi: **Implementasi** = kode ada; **Test** = test otomatis lulus; **Visual** = diverifikasi di browser dan dibanding mockup (proposal asli dan mockup tidak ada di repo, jadi kesesuaian mockup belum dapat dinilai); **Selesai** = kriteria penerimaan terpenuhi berdasarkan test.

## Ringkasan Sprint
| Sprint | PBI | Status |
|---|---|---|
| 1 | 01, 02, 13 | Selesai secara fungsional (62 test Sprint 1 lulus, 0 gagal); tampilan belum diverifikasi |
| 2 | 03, 04, 05, 06, 07 | Belum diselesaikan: kode ada, ada test merah |
| 3 | 08, 09, 10, 11 | Belum dimulai (hanya `CartController::add`) |
| 4 | 12, 14, 15 | Belum dimulai (hanya model/migration review dan dispute) |

Suite penuh terakhir: **100 lulus, 9 gagal** (342 assertion). Kesembilan kegagalan di luar Sprint 1 dan menjadi **baseline** (lihat bug F-01, F-03).

## Status per PBI
| PBI | Sprint | Pemilik | Implementasi | Test | Visual | Status |
|---|---|---|---|---|---|---|
| 01 Batch & masa simpan | 1 | Arif | Ya | Lulus | Belum | Selesai (test) |
| 02 FEFO | 1 | Arif | Ya (layanan; dipakai inventaris/dashboard) | Lulus | Belum | Selesai (test); pemakaian checkout menunggu PBI-08 |
| 13 Verifikasi merchant | 1 | Farha | Ya | Lulus | Belum | Selesai (test) |
| 03 Notifikasi kedaluwarsa | 2 | Arif | Ya | Lulus (15 test menurut docs lama; ikut suite) | Belum | Belum ditutup |
| 04 Aturan diskon | 2 | Andhika | Ya | 2 test merah (F-03) | Belum | Belum ditutup |
| 05 Katalog clearance | 2 | Andhika | Ya | Test katalog merah (F-01) | Belum | Belum ditutup |
| 06 Auto-delisting | 2 | Andhika | Ya | Test katalog merah (F-01) | Belum | Belum ditutup |
| 07 Cari/filter/jarak | 2 | Aqil | Ya | 4 test merah (F-01) | Belum | Belum ditutup |
| 08 Keranjang & checkout | 3 | Aqil | Sebagian (tambah ke keranjang) | Tidak ada | — | Belum selesai |
| 09 Payment & webhook | 3 | Aqil | Tidak | — | — | Belum dimulai |
| 10 Serah terima QR/OTP | 3 | Arvi | Tidak | — | — | Belum dimulai |
| 11 Auto-cancel | 3 | Arvi | Tidak | — | — | Belum dimulai |
| 12 Ulasan & dispute | 4 | Arvi | Tidak (model/migration saja) | — | — | Belum dimulai |
| 14 Laporan finansial | 4 | Farha | Tidak | — | — | Belum dimulai |
| 15 Metrik penyelamatan pangan | 4 | Farha | Tidak | — | — | Belum dimulai |

## Riwayat Batch
**Batch 0 — Audit (selesai).** Audit menyeluruh terhadap PRD, backlog, dan kode; tidak perlu diulang. Hasilnya ada di bagian bug di bawah.

**Batch 1 — Sprint 1: PBI-01, 02, 13 (selesai, belum di-commit/PR).**
- PBI-01: update qty 0 (→ `sold`), batch expired (tanggal dikunci), hapus batch aman (FK RESTRICT), tingkat masa simpan di UI (TD-01, TD-04, TD-05).
- PBI-02: alokasi hanya batch layak, tanggal dicek langsung (TD-02).
- PBI-13: guard `merchant.verified` pada produk, inventaris, aturan diskon (TD-03).
- Test: 62 lulus (`BatchManagementTest`, `FefoServiceTest`, `MerchantVerificationTest`); suite penuh 100 lulus, 9 gagal (baseline).
- File berubah: `app/Http/Controllers/Merchant/BatchController.php`, `app/Http/Requests/UpdateBatchRequest.php`, `app/Models/Batch.php`, `app/Services/FefoService.php`, `app/Http/Middleware/EnsureMerchantVerified.php` (baru), `bootstrap/app.php`, `routes/web.php`, `resources/views/{dashboard,merchant/inventory/index,merchant/inventory/edit}.blade.php`, `database/migrations/2026_11_19_000001_restrict_order_items_batch_fk.php` (baru), tiga berkas test di `tests/Feature/`.
- Dokumentasi tim (README, CLAUDE, PROJECT_STATUS, TEAM_RESPONSIBILITIES, TECHNICAL_DECISIONS, CONTRIBUTION_GUIDELINES, DEVELOPMENT_GUIDELINES) ikut belum di-commit.

## Rencana Batch 2 — Sprint 2: PBI-03 sampai 07
Tujuan: menutup Sprint 2 dengan bukti test. Plan sekali, implementasi dan test kolektif. Pekerjaan teridentifikasi: F-01, F-03, F-02, F-09/F-10; PBI-03 periksa apakah halaman notifikasi perlu dihubungkan (rute `/notifikasi` mengembalikan JSON menurut komentar di `routes/web.php`, belum diverifikasi); cocokkan kriteria `docs/backlog/PBI-03..07` dengan kode dan test. Bukan lingkup Batch 2: PBI-08 ke atas.

## Bug dan temuan terbuka
| ID | Sev. | Ringkasan | Keterangan |
|---|---|---|---|
| S-01 | High (keamanan) | Kredensial demo tertanam di source | Kata sandi demo literal ada di `database/seeders/UserSeeder.php` (baris 27) dan tombol "Masuk sebagai demo" di `resources/views/auth/login.blade.php` (baris ~80–88). Bila seeder demo dijalankan di lingkungan bersama/produksi, akun dengan kata sandi yang dapat ditebak aktif dan tombolnya membocorkannya. Belum diperbaiki (di luar pekerjaan dokumentasi); perlu keputusan tim (mis. hanya aktif saat `APP_ENV=local`) |
| F-01 | Critical | `/katalog` dan `/katalog-clearance` crash 500 untuk tamu | `layouts/app.blade.php` memakai `auth()->user()` tanpa `@auth`. Diduga penyebab 7 test katalog merah (disimpulkan dari pesan error yang sama, belum dicek satu per satu) |
| F-03 | Medium | 2 test aturan diskon (update/hapus) 403 | Dugaan penyebab dari kode: `Route::resource('aturan-diskon')` menghasilkan parameter `aturan_diskon`, tidak cocok dengan `DiscountRule $discountRule`. Usul: `->parameters(['aturan-diskon' => 'discountRule'])`; belum diuji |
| F-02 | High | Katalog tidak memfilter merchant `verified` | `PublicCatalogController` |
| F-07 | High | `CheckoutService`, `PaymentService`, `ImpactCalculator`, rute webhook belum ada | Sprint 3/4 |
| F-08 | Medium | Stack berbeda dari PRD: cache/queue `database`, bukan Redis | Perubahan konfigurasi lewat keputusan tim |
| F-09 | Low | `ClearanceCatalogController::index` (cache) kode mati; jalur aktif `PublicCatalogController` tanpa cache | |
| F-10 | Low | Koordinat default Bandung hard-coded; `lat`/`lng`/`radius` tanpa validasi; radius hanya aktif di tab "terdekat" | |
| F-11 | Medium | `POST /keranjang/tambah/{batch}` tanpa `role:buyer`; tidak ada rute lihat/ubah keranjang | Sprint 3 |
| T-01 | Medium | Koreksi tanggal batch expired lewat persetujuan Admin belum dibangun | Butuh tabel, UI, dan notifikasi baru; belum ada di PRD; usul backlog terpisah |
| T-02 | Info | Validasi `UpdateBatchRequest` berjalan sebelum `ensureOwnedBy` | Dampak kecil |
| D-01 | Info | `docs/README.md` memuat catatan teknis; tabel status lamanya diganti tautan ke berkas ini | Selesai |

## Tertunda
- Menjalankan migration FK RESTRICT di MySQL: butuh persetujuan PM/tim (`php artisan migrate --pretend` dulu).
- Verifikasi visual di browser dan pencocokan mockup (inventaris, dashboard, edit batch expired, halaman verifikasi admin); butuh berkas mockup dari proposal.
- Commit/PR perubahan Batch 1 dan dokumentasi ini.
- Keputusan tim: koreksi tanggal Admin (T-01) dan penanganan kredensial demo (S-01).
