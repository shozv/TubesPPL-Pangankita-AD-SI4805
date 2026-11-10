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

## Status per 2 November 2026

| PBI | Sprint | Pemilik | Status | Bukti |
|---|---|---|---|---|
| PBI-01 Pengelolaan batch & masa simpan | 1 | Ahmad | Selesai | commit 615bc30, 12 test lulus, halaman bisa didemokan |
| PBI-02 Alokasi stok FEFO | 1 | Ahmad | Selesai (layanan) | `App\Services\FefoService`, 9 test, dipakai halaman inventaris & dashboard; pemakaian di checkout menyusul di PBI-08 |
| PBI-03 Notifikasi kedaluwarsa | 2 | Ahmad | Selesai | job `RefreshBatchStatuses` + command `batches:refresh-status` (jadwal 00:05 WIB), notifikasi H-7/H-3/H-1 idempoten, halaman blade `merchant.notifications.index` sesuai mockup, endpoint tandai dibaca; 15 test lulus |
| PBI-04 Aturan diskon bertingkat | 2 | Andhika | Selesai | Controller, Request, UI Blade, DiscountEngine, dan 10 test di Feature/DiscountRuleTest |
| PBI-05 Publikasi katalog clearance | 2 | Andhika | Selesai | `DiscountEngine`, command `clearance:process` (jadwal 00:01 WIB), controller katalog publik, blade dengan banner SKNF-07 & cache |
| PBI-06 Auto-delisting | 2 | Andhika | Selesai | Auto-delisting di `DiscountEngine`, scope `Batch::clearance()`, status `expired`, proteksi 404 produk expired, test lulus |
| PBI-07 Cari & filter toko terdekat | 2 | Aqil | Belum mulai | butuh katalog dari PBI-05 |
| PBI-08 Keranjang & checkout | 3 | Aqil | Belum mulai | — |
| PBI-09 Payment gateway & webhook | 3 | Aqil | Belum mulai | — |
| PBI-10 Serah terima QR/OTP | 3 | Arvi | Belum mulai | — |
| PBI-11 Auto-cancel timeout | 3 | Arvi | Belum mulai | — |
| PBI-12 Ulasan & dispute | 4 | Arvi | Belum mulai | — |
| PBI-13 Verifikasi merchant | 1 | Farha | Selesai | merge ddbd72e, 21 test baru, dokumen legal di disk privat dan dibuka lewat route admin |
| PBI-14 Laporan finansial | 4 | Farha | Belum mulai | — |
| PBI-15 Metrik penyelamatan pangan | 4 | Farha | Belum mulai | — |

Status hanya boleh naik ke "Selesai" kalau memenuhi empat syarat: sudah merge ke `main`, bisa
didemokan di browser, semua kriteria penerimaan di dokumen PBI tercentang, dan ada bukti
(commit hash, hasil test, atau tangkapan layar).

## Aturan kerja

- Satu PBI satu branch: `feat/pbi-XX-nama-singkat`
- Merge ke `main` hanya lewat pull request yang test-nya lulus
- Nomor kebutuhan fungsional (SKF) tidak mengikuti urutan PBI — lihat tabel di dokumen masing-masing,
  jangan diasumsikan salah ketik
- Laporan harian dikirim sebelum pukul 12.00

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
- PBI-03 memakai queue database. Supaya notifikasi benar-benar terkirim, jalankan `php artisan queue:work`
  di server, atau `php artisan batches:refresh-status --sync` kalau sedang demo tanpa worker.
- PBI-03 telah dilengkapi halaman notifikasi Blade (`resources/views/merchant/notifications/index.blade.php`) sesuai mockup serta badge counter di sidebar dan dashboard; belum mengirim notifikasi status pesanan untuk pembeli karena modul pesanan baru ada di PBI-08.
