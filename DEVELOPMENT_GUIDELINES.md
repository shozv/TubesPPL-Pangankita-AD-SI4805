# Panduan Pengembangan

Standar yang dipakai kode saat ini. Alasan keputusan ada di [TECHNICAL_DECISIONS.md](TECHNICAL_DECISIONS.md) (disebut sebagai TD-xx); proses kontribusi di [CONTRIBUTION_GUIDELINES.md](CONTRIBUTION_GUIDELINES.md).

## Struktur kode
- **Controller tipis** → **FormRequest** (validasi) → **Service** (logika bisnis) → **Model** (relasi, scope, helper).
- Controller per peran di `app/Http/Controllers/Merchant/` dan `Admin/`; controller publik/buyer di root `Controllers/`.
- Logika yang dipakai lebih dari satu tempat masuk `app/Services` (contoh: urutan FEFO hanya di `FefoService`, TD-02). Jangan menduplikasi urutan/aturan di controller atau view.
- Blade: `layouts/`, `merchant/`, `admin/`, `catalog/`, `public/`. Tampilan tidak menghitung aturan bisnis; pakai helper model (mis. `Batch::shelfLifeLevel()`, TD-01).

## Penamaan
- Kelas dan berkas: Inggris, StudlyCase (`BatchController`, `StoreBatchRequest`, `FefoService`); model tunggal (`Batch`).
- URL, nama rute tampilan, dan pesan ke pengguna: Bahasa Indonesia (`/merchant/inventaris`); nama rute internal mengikuti pola `merchant.inventory.index`.
- Konstanta status di model (`Batch::STATUS_EXPIRED`), bukan string liar.
- Test: `test_` + kalimat snake_case deskriptif; berkas `NamaFiturTest.php` di `tests/Feature`.
- Migration: `YYYY_MM_DD_NNNNNN_deskripsi_singkat.php`.

## Validasi dan otorisasi
- Validasi input di FormRequest dengan pesan Indonesia; jangan mempercayai input klien untuk harga, status, atau kepemilikan.
- Otorisasi berlapis: `auth` → `role:<peran>` → `merchant.verified` untuk fitur penjualan (TD-03) → cek kepemilikan data (batch/produk milik merchant lain → 404).
- Fitur khusus merchant yang baru masuk grup rute berguard di `routes/web.php`.
- Waktu bisnis memakai zona Asia/Jakarta; sisa hari lewat `Batch::daysLeft()`.
- Operasi stok/pesanan memakai `DB::transaction` dengan `lockForUpdate()` (efektif di MySQL; SQLite mengabaikannya, jadi jangan mengandalkan test untuk membuktikan lock).

## Database migration
- Selalu buat migration baru; jangan mengubah migration yang sudah dijalankan siapa pun di tim.
- Setiap migration punya `down()` yang benar. Ikuti ERD di `docs/PRD.md` §8; perbedaan dari ERD dicatat di `docs/README.md` (catatan teknis).
- Riwayat transaksi dilindungi FK RESTRICT (TD-04); jangan memakai cascade pada data yang menjadi dasar laporan.
- Jangan menjalankan migration pada database bersama/produksi tanpa persetujuan PM. Tinjau SQL dengan `php artisan migrate --pretend`. Test memakai SQLite in-memory.
- Jangan `migrate:fresh` pada database yang dipakai bersama.

## Testing
- `RefreshDatabase`, factory/seeder minimal; satu test per kriteria penerimaan PBI dan per aturan penolakan penting.
- Test harus menguji perilaku dan data (assert database/status), bukan hanya kode respons.
- Jangan melemahkan atau menghapus test agar suite hijau. Bila perilaku sah berubah, perbarui test dan jelaskan di PR.
- Baseline merah yang diketahui dicatat di PROJECT_STATUS.md; perubahan tidak boleh menambah kegagalan.

## Dokumentasi perubahan
- Setelah tiap batch/PR: perbarui [PROJECT_STATUS.md](PROJECT_STATUS.md) (PBI, file, hasil test, bug tersisa, pekerjaan berikutnya) dan [TECHNICAL_DECISIONS.md](TECHNICAL_DECISIONS.md) bila ada keputusan baru; centang kriteria di `docs/backlog`.
- Jangan menyalin isi dokumen lain; tautkan. Bug di luar lingkup dicatat di PROJECT_STATUS.md, bukan diperbaiki diam-diam.
- Jangan mengubah business logic yang sudah disepakati (TD-06) tanpa evaluasi dan bukti test.
