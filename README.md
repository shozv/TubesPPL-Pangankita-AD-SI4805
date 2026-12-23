# PanganKita

PanganKita adalah platform web untuk mengelola inventaris pangan berdasarkan prinsip FEFO (*First Expired, First Out*) sekaligus menjual stok yang mendekati kedaluwarsa melalui katalog clearance. Platform ini membantu merchant mengurangi kerugian modal dan menekan food waste, sejalan dengan SDG 2 (Zero Hunger) dan SDG 12.3 (Food Waste Reduction).

Proyek ini merupakan tugas besar mata kuliah Pengembangan Perangkat Lunak (PPL), Telkom University, dan dikembangkan oleh Kelompok A-D kelas SI4805 yang beranggotakan lima orang.

Aplikasi dijalankan di local environment mengikuti langkah [Installation](#installation). Versi online juga tersedia di https://pangankita.my.id dengan akun yang sama seperti di [Demo Accounts](#demo-accounts). Data versi online dikembalikan ke kondisi awal setiap hari pukul 00.15 WIB, dan pembayarannya memakai mode sandbox Midtrans.

## Table of Contents

- [Features](#features)
- [Access Control](#access-control)
- [Tech Stack](#tech-stack)
- [Prerequisites](#prerequisites)
- [Installation](#installation)
- [Scheduled Tasks](#scheduled-tasks)
- [Demo Accounts](#demo-accounts)
- [Testing](#testing)
- [Security](#security)
- [Project Structure](#project-structure)
- [Documentation](#documentation)
- [Git Workflow](#git-workflow)
- [Team](#team)

## Features

### Merchant
- Pencatatan produk dan batch beserta tanggal kedaluwarsa, dengan daftar stok berurutan FEFO (PBI-01, PBI-02).
- Notifikasi batch yang mendekati kedaluwarsa pada H-7, H-3, dan H-1 (PBI-03).
- Aturan diskon bertingkat yang memublikasikan batch ke katalog clearance secara otomatis dan menarik batch yang telah kedaluwarsa (PBI-04, PBI-05, PBI-06).
- Serah terima pesanan menggunakan kode QR atau OTP (PBI-10).
- Laporan finansial serta metrik pangan yang terselamatkan (PBI-14, PBI-15).

### Buyer
- Katalog clearance dengan pencarian, filter kategori dan rentang diskon, serta pengurutan berdasarkan jarak toko (PBI-07).
- Keranjang, checkout, dan pembayaran melalui QRIS, e-wallet, atau virtual account (PBI-08, PBI-09).
- Pembatalan otomatis pesanan yang melewati batas waktu pembayaran, disertai pengembalian stok (PBI-11).
- Ulasan dan pengajuan dispute atas pesanan yang telah diterima (PBI-12).

### Admin
- Verifikasi dokumen pendaftaran merchant (PBI-13).
- Moderasi dispute (PBI-12) dan ringkasan metrik lingkungan tingkat platform (PBI-15).

## Access Control

| Role | Accessible Pages | Authorization |
|---|---|---|
| Guest | Katalog clearance dan detail batch, login, registrasi buyer, registrasi merchant | `guest` untuk halaman login dan registrasi |
| Buyer | Keranjang, checkout, pembayaran, pesanan dan kode serah terima, ulasan dan dispute, notifikasi | `role:buyer` (keranjang, checkout, ulasan, dispute); `auth` + ownership check di controller (pesanan, pembayaran, serah terima, notifikasi) |
| Merchant terverifikasi | Produk, inventaris FEFO, aturan diskon, serah terima, laporan finansial, dampak pangan, notifikasi | `role:merchant` dan `merchant.verified`; notifikasi memakai `auth` + ownership check di controller |
| Merchant menunggu atau ditolak | Dashboard status pendaftaran; halaman merchant lain ditolak (403) | `merchant.verified` |
| Admin | Verifikasi merchant, moderasi dispute, metrik lingkungan | `role:admin` |

Pesanan, batch, produk, dan file privat juga melalui ownership check, sehingga akun hanya bisa membuka datanya sendiri.

## Tech Stack

| Layer | Teknologi |
|---|---|
| Backend | Laravel 12, PHP 8.2+ |
| Frontend | Blade, Tailwind CSS |
| Database | MySQL / MariaDB |
| Queue dan scheduling | Laravel Queue (driver `database`), Laravel Scheduler |
| Pembayaran | Midtrans (sandbox), dengan verifikasi signature webhook |
| Testing | PHPUnit (SQLite in-memory), Laravel Dusk |

Aplikasi menggunakan arsitektur monolit berlapis: Controller → Service → Model.

## Prerequisites

- PHP 8.2 atau lebih baru, dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `bcmath`, dan `curl`
- Composer 2
- MySQL 8.0 atau MariaDB dengan charset `utf8mb4`
- Node.js bersifat opsional. Tailwind saat ini dimuat melalui CDN, sehingga `npm` tidak diperlukan untuk menjalankan aplikasi.

## Installation

1. Clone repository dan install dependency.

   ```bash
   git clone https://github.com/shozv/TubesPPL-Pangankita-AD-SI4805.git
   cd TubesPPL-Pangankita-AD-SI4805
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

2. Buat database kosong bernama `pangankita`, lalu sesuaikan konfigurasi `.env`.

   ```env
   APP_TIMEZONE=Asia/Jakarta
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=pangankita
   DB_USERNAME=<username>
   DB_PASSWORD=<password>

   # Opsional: key sandbox dari dashboard Midtrans (Settings > Access Keys)
   MIDTRANS_SERVER_KEY=
   MIDTRANS_SIGNATURE_KEY=
   MIDTRANS_CLIENT_KEY=
   MIDTRANS_IS_PRODUCTION=false
   ```

   Tanpa key Midtrans, webhook pembayaran akan ditolak. Alur pembayaran tetap dapat diuji melalui tombol simulasi selama `MIDTRANS_IS_PRODUCTION=false`. Bila memakai key Midtrans, isi Payment Notification URL di dashboard Midtrans dengan `<APP_URL>/webhooks/payment`.

3. Jalankan migration beserta seeder, lalu nyalakan development server.

   ```bash
   php artisan migrate:fresh --seed
   php artisan serve
   ```

   Aplikasi dapat diakses di http://localhost:8000.

> **Penting:** `migrate:fresh` menghapus seluruh tabel. Jalankan hanya pada database lokal milik sendiri. File `.env` tidak boleh di-commit; lihat [CONTRIBUTION_GUIDELINES.md](CONTRIBUTION_GUIDELINES.md).

## Scheduled Tasks

Notifikasi dan scheduled task memerlukan queue worker dan scheduler yang berjalan terpisah:

```bash
php artisan queue:work       # memproses job di queue
php artisan schedule:work    # menjalankan seluruh jadwal secara lokal
```

| Jadwal (WIB) | Command | Fungsi | PBI |
|---|---|---|---|
| 00:01 | `clearance:process` | Menghitung diskon bertingkat dan memperbarui katalog clearance | 04, 05, 06 |
| 00:05 | `batches:delist-expired` | Menarik batch kedaluwarsa dari katalog | 06 |
| 00:05 | `batches:refresh-status` | Memperbarui status batch dan mengirim notifikasi H-7/H-3/H-1 | 03 |
| Setiap menit | `orders:cancel-expired` | Membatalkan pesanan yang melewati batas waktu pembayaran | 11 |

Setiap command juga dapat dijalankan manual. Untuk keperluan demo, `php artisan batches:refresh-status --sync` berjalan langsung tanpa queue worker. Definisi jadwal terdapat di `routes/console.php`.

## Demo Accounts

`php artisan migrate:fresh --seed` membuat akun berikut. Semua akun memakai password `password`. Di local environment (`APP_ENV=local`), halaman login menampilkan tombol yang mengisi email akun demo secara otomatis.

| Role | Email | Keterangan |
|---|---|---|
| Merchant | `merchant@pangankita.test` | Toko terverifikasi |
| Merchant | `pending@pangankita.test` | Toko menunggu verifikasi |
| Merchant | `pasar@pangankita.test` | Pendaftaran menunggu verifikasi admin |
| Merchant | `sembako@pangankita.test` | Pendaftaran ditolak admin |
| Buyer | `buyer@pangankita.test` | |
| Admin | `admin@pangankita.test` | Pengelola platform |

Untuk mengisi contoh produk, batch, dan riwayat pesanan (dipakai laporan finansial dan katalog clearance), jalankan:

```bash
php artisan db:seed --class=ReportDemoSeeder
php artisan clearance:process
```

Akun dan data ini hanya untuk pengembangan dan demo. Jangan menjalankan seeder demo pada database yang berisi data asli.

## Testing

```bash
php artisan test                      # seluruh test (SQLite in-memory, tidak menyentuh MySQL)
php artisan test --filter=NamaTest    # test tertentu
./vendor/bin/pint --test              # pemeriksaan gaya kode
```

Hasil testing terakhir dan daftar bug yang masih terbuka tercatat di [PROJECT_STATUS.md](PROJECT_STATUS.md).

### Test browser (Laravel Dusk)

Test end-to-end berada di `tests/Browser` dan tidak termasuk dalam `php artisan test`. Dusk menjalankan Google Chrome dan menulis ke database yang dikonfigurasi di `.env`, sehingga harus dijalankan pada database lokal.

```bash
php artisan dusk:chrome-driver --detect    # sekali, atau setiap kali Chrome diperbarui
php artisan serve                          # terminal 1; alamatnya harus sama dengan APP_URL
php artisan dusk                           # terminal 2
```

Cakupan saat ini:

| PBI | Alur yang diuji |
|---|---|
| - | Login dan registrasi buyer beserta penolakannya |
| 01 | Pencatatan batch beserta penolakan kuantitas 0 dan tanggal lampau |
| 02 | Urutan FEFO di inventaris |
| 03 | Notifikasi H-3 merchant dan penandaan ditangani |
| 04 | Merchant menyimpan aturan diskon dan aturan tampil di daftar |
| 05 | Batch yang masuk masa clearance tampil di katalog setelah `clearance:process` |
| 06 | Batch kedaluwarsa hilang dari katalog setelah `batches:delist-expired` |
| 07 | Pencarian nama produk menyaring katalog |
| 08 | Tambah ke keranjang lalu checkout membuat pesanan |
| 09 | Halaman pembayaran tampil untuk pesanan yang belum dibayar |
| 10 | Merchant memasukkan kode serah terima dan pesanan menjadi Selesai |
| 11 | Pesanan yang lewat batas bayar dibatalkan oleh `orders:cancel-expired` |
| 12 | Buyer memberi ulasan pada pesanan selesai |
| 13 | Admin menyetujui merchant yang menunggu verifikasi; batal di dialog tidak mengubah status |
| 14 | Laporan finansial menampilkan angka yang benar |
| 15 | Halaman dampak merchant menampilkan angka yang benar |

Data uji dibuat lewat trait `tests/Browser/Concerns/MembuatMerchantUji.php` dan `tests/Browser/Concerns/MembuatPesananUji.php`, lalu dihapus lagi setelah test selesai.

Screenshot dari test yang gagal disimpan di `tests/Browser/screenshots/`.

## Security

- Access control per role memakai middleware `role:` dan `merchant.verified`. Akses ke pesanan, produk, dan batch melalui ownership check.
- Semua form memakai token CSRF. Webhook pembayaran hanya diterima bila signature Midtrans valid.
- Dokumen pendaftaran merchant dan bukti dispute disimpan di disk privat dengan nama acak, dan tipe filenya divalidasi.
- Pemeriksaan dependency dengan `composer audit` dan `npm audit` tidak menemukan kerentanan (20 Desember 2026).

Temuan pemeriksaan keamanan dan perbaikannya tercatat di [PROJECT_STATUS.md](PROJECT_STATUS.md).

## Project Structure

```
PanganKita/
├── app/
│   ├── Console/
│   │   └── Commands/          # Command terjadwal (clearance, delisting, auto-cancel)
│   ├── Http/
│   │   ├── Controllers/       # Controller umum
│   │   │   ├── Admin/         # Verifikasi merchant, moderasi dispute, metrik
│   │   │   └── Merchant/      # Produk, batch, diskon, serah terima, laporan
│   │   ├── Middleware/        # role: (CheckRole) dan merchant.verified
│   │   └── Requests/          # Validasi input (FormRequest)
│   ├── Models/                # Model Eloquent dan relasinya
│   └── Services/              # Logika bisnis (FEFO, diskon, checkout, pembayaran)
├── database/
│   ├── factories/             # Factory untuk test
│   ├── migrations/            # Skema database
│   └── seeders/               # Data awal dan akun demo
├── docs/
│   ├── backlog/               # Kriteria penerimaan PBI-01 s.d. PBI-15
│   └── PRD.md                 # Kebutuhan produk, ERD, dan alur bisnis
├── public/                    # Aset statis (css/, js/)
├── resources/
│   └── views/                 # Template Blade per modul dan role
├── routes/
│   ├── console.php            # Definisi scheduled task
│   └── web.php                # Route aplikasi
└── tests/
    ├── Browser/               # Test end-to-end (Laravel Dusk)
    ├── Feature/               # Feature test per PBI
    └── Unit/                  # Unit test
```

## Documentation

| Dokumen | Isi |
|---|---|
| [PROJECT_STATUS.md](PROJECT_STATUS.md) | Status sprint, PBI, dan hasil testing |
| [TEAM_RESPONSIBILITIES.md](TEAM_RESPONSIBILITIES.md) | Pembagian PBI per anggota |
| [CONTRIBUTION_GUIDELINES.md](CONTRIBUTION_GUIDELINES.md) | Alur branch, commit, pull request, dan review |
| [DEVELOPMENT_GUIDELINES.md](DEVELOPMENT_GUIDELINES.md) | Standar kode, validasi, migration, dan testing |
| [TECHNICAL_DECISIONS.md](TECHNICAL_DECISIONS.md) | Catatan keputusan teknis |
| [docs/PRD.md](docs/PRD.md) | Kebutuhan produk, ERD, dan alur bisnis |
| [docs/backlog/](docs/backlog/README.md) | Kriteria penerimaan setiap PBI |

## Git Workflow

Aturan branch, commit, pull request, review, dan syarat merge ada di [CONTRIBUTION_GUIDELINES.md](CONTRIBUTION_GUIDELINES.md).

## Team

| Nama | Role | PBI |
|---|---|---|
| Ahmad Arif Fadhil | Project Manager / Scrum Master, Developer | 01, 02, 03 |
| Andhika Zacky Pradhana Hudaya | Developer | 04, 05, 06 |
| Aqil Demisiva Aghdaq | Developer | 07, 08, 09 |
| Arvi Ahmad Nahid | Developer | 10, 11, 12 |
| Farha Qotrinnada | Developer | 13, 14, 15 |

Rincian tanggung jawab tiap anggota tersedia di [TEAM_RESPONSIBILITIES.md](TEAM_RESPONSIBILITIES.md).
