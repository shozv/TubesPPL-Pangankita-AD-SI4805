# Dokumentasi PanganKita

Folder ini berisi acuan kerja tim. Yang dinilai dosen tetap proposal (Bab 1–5), bukan folder ini.

## Isi

| Path | Isi |
|---|---|
| `backlog/PBI-01..15-*.md` | 15 dokumen PBI: sprint, pemilik, prioritas, kebutuhan fungsional, entitas, dependency, tujuan, ruang lingkup, kriteria penerimaan, di luar cakupan |
| `backlog/README.md` | Indeks dan aturan penulisan PBI |
| `PRD.md` | Dokumen internal acuan desain (aktor, alur, skema per tabel di bagian 8.3). Bukan dokumen yang dinilai |

Dokumen PBI adalah sumber kebenaran untuk batas kerja. Kalau kode dan dokumen berbeda, yang benar
dokumen — dan perbedaannya dicatat di issue/commit, bukan diam-diam.

## Status, aturan kerja, dan panduan

- Status per PBI/Sprint: [../PROJECT_STATUS.md](../PROJECT_STATUS.md). Tabel status per 2 November 2026 yang dulu ada di sini sudah usang (tidak sejalan dengan hasil audit dan test) dan digantikan berkas tersebut.
- Branch, commit, PR, review, syarat merge, dan ritme kerja (termasuk laporan harian sebelum 12.00 dan aturan "satu PBI satu branch"): [../CONTRIBUTION_GUIDELINES.md](../CONTRIBUTION_GUIDELINES.md).
- Standar kode, validasi, migration, testing: [../DEVELOPMENT_GUIDELINES.md](../DEVELOPMENT_GUIDELINES.md).
- Pembagian PBI: [../TEAM_RESPONSIBILITIES.md](../TEAM_RESPONSIBILITIES.md). Keputusan teknis: [../TECHNICAL_DECISIONS.md](../TECHNICAL_DECISIONS.md).

Nomor kebutuhan fungsional (SKF) tidak mengikuti urutan PBI; lihat tabel di dokumen masing-masing, jangan diasumsikan salah ketik.

## Catatan teknis yang menyimpang dari proposal

- Dokumen legalitas merchant (NIB/foto toko) disimpan di disk privat `storage/app/private` dan hanya
  bisa dibuka Admin lewat route terotorisasi. Karena itu `php artisan storage:link` tidak dibutuhkan
  untuk PBI-13. Menyimpang dari catatan awal yang menyebut storage:link; keputusan ini disengaja
  karena dokumen berisi data usaha.
- Tiga kolom baru di `merchants`: `store_photo_path`, `rejection_reason`, `verified_by`.
  ERD di proposal perlu diperbarui agar cocok dengan kode.
- Utang teknis yang diketahui, jangan diperbaiki diam-diam: `MerchantVerificationDemoSeeder` ikut
  dipanggil `DatabaseSeeder` (setiap `migrate:fresh --seed` membuat merchant demo), dan alur
  penolakan mengisi kolom `verified_at` (penamaan janggal).
- PBI-03 ditunda ke Sprint 2 (19 November 2026): jadwal harian `batches:refresh-status` dicabut, kode tetap ada.
  Detail dan cara melanjutkan: `docs/backlog/PBI-03-notifikasi-kedaluwarsa.md`.
- PBI-03 memakai queue database. Supaya notifikasi benar-benar terkirim, jalankan `php artisan queue:work`
  di server, atau `php artisan batches:refresh-status --sync` kalau sedang demo tanpa worker.
- PBI-03 telah dilengkapi halaman notifikasi Blade (`resources/views/merchant/notifications/index.blade.php`) sesuai mockup serta badge counter di sidebar dan dashboard; belum mengirim notifikasi status pesanan untuk pembeli karena modul pesanan baru ada di PBI-08.
