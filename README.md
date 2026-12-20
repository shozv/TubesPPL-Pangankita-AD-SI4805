# PanganKita 🌾

> **Platform Manajemen Inventaris FEFO (First Expired, First Out) & Penjualan Pangan Clearance.**
> Misi: menyelamatkan modal merchant dan menekan pemborosan pangan (*food waste*) untuk mendukung **SDG 2 (Zero Hunger)** dan **SDG 12.3 (Food Waste Reduction)**.

Proyek tugas besar PPL (Telkom University, Semester 5) yang dikerjakan tim lima orang. Status pengerjaan ada di [PROJECT_STATUS.md](PROJECT_STATUS.md), bukan di berkas ini.

## Mulai dari sini

| Kebutuhan | Dokumen |
|---|---|
| Status terkini per Sprint/PBI | [PROJECT_STATUS.md](PROJECT_STATUS.md) |
| Siapa memegang PBI apa | [TEAM_RESPONSIBILITIES.md](TEAM_RESPONSIBILITIES.md) |
| Cara berkontribusi (branch, commit, PR, review) | [CONTRIBUTION_GUIDELINES.md](CONTRIBUTION_GUIDELINES.md) |
| Standar kode, validasi, migration, testing | [DEVELOPMENT_GUIDELINES.md](DEVELOPMENT_GUIDELINES.md) |
| Alasan keputusan teknis | [TECHNICAL_DECISIONS.md](TECHNICAL_DECISIONS.md) |
| Kebutuhan, ERD, alur bisnis | [docs/PRD.md](docs/PRD.md) |
| Kriteria penerimaan tiap PBI | [docs/backlog/](docs/backlog/README.md) |

## Teknologi

Laravel 12 (PHP ≥ 8.2), Blade, Tailwind CSS, MySQL, Laravel Scheduler dan queue (driver `database`). Arsitektur monolit berlapis (Controller → Service → Model). Pembayaran (Midtrans/Xendit) dan Redis adalah rencana, belum terpasang.

## Prasyarat

- PHP ≥ 8.2 (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `bcmath`, `curl`)
- Composer ≥ 2
- MySQL/MariaDB ≥ 8.0 (charset `utf8mb4`)
- Node.js hanya bila ingin membangun aset Vite. Halaman aplikasi saat ini memuat Tailwind lewat CDN, sehingga `npm` tidak wajib untuk menjalankan aplikasi.

## Instalasi lokal

```bash
git clone https://github.com/shozv/TubesPPL-Pangankita-AD-SI4805.git
cd TubesPPL-Pangankita-AD-SI4805
composer install
cp .env.example .env
php artisan key:generate
```

Buat database kosong `pangankita` di MySQL, lalu sesuaikan bagian database di `.env` dengan mesin Anda:

```env
APP_TIMEZONE=Asia/Jakarta
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pangankita
DB_USERNAME=<pengguna-mysql-anda>
DB_PASSWORD=<kata-sandi-mysql-anda>
```

Lanjutkan:

```bash
php artisan migrate:fresh --seed   # hanya untuk database lokal Anda sendiri
php artisan serve                  # http://localhost:8000
```

> `.env` tidak boleh di-commit dan tidak boleh berisi data bersama tim. Lihat [CONTRIBUTION_GUIDELINES.md](CONTRIBUTION_GUIDELINES.md).

## Menjalankan fitur terjadwal

Scheduler dan notifikasi memakai queue database, jadi perlu proses tambahan:

```bash
php artisan queue:work                       # memproses job (mis. notifikasi kedaluwarsa)
php artisan schedule:work                    # menjalankan jadwal 00:01 WIB lokal
php artisan clearance:process                # evaluasi diskon/delisting manual
php artisan batches:refresh-status --sync    # segarkan status + notifikasi tanpa worker (demo)
```

## Akun demo

Seeder membuat akun untuk tiap peran. Alamat email dan kata sandi lokal ada di [database/seeders/UserSeeder.php](database/seeders/UserSeeder.php); kata sandinya sengaja tidak dicetak di sini.

| Peran | Email | Keterangan |
|---|---|---|
| Merchant | `merchant@pangankita.test` | Toko terverifikasi |
| Merchant (pending) | `pending@pangankita.test` | Toko belum diverifikasi |
| Buyer | `buyer@pangankita.test` | Pembeli |
| Admin | `admin@pangankita.test` | Pengelola platform |

Hanya untuk pengembangan lokal. Jangan jalankan seeder demo di lingkungan bersama/produksi.

## Pengujian

```bash
php artisan test                           # semua test (SQLite in-memory, tidak menyentuh MySQL)
php artisan test --filter=NamaTest         # test tertentu
./vendor/bin/pint --test                   # cek gaya kode (tanpa mengubah)
```

### Test browser (Laravel Dusk)

Test E2E ada di `tests/Browser` dan tidak ikut `php artisan test`. Dusk membuka Google Chrome dan menulis ke database yang dipakai `.env`, jadi jalankan hanya dengan database lokal Anda sendiri, bukan MySQL bersama.

```bash
php artisan dusk:chrome-driver --detect    # sekali, atau saat Chrome diperbarui
php artisan serve                          # terminal 1; APP_URL harus sama dengan alamat ini
php artisan dusk                           # terminal 2: semua test browser
php artisan dusk --filter=test_masuk_berhasil
```

Bila test gagal, tangkapan layar tersimpan di `tests/Browser/screenshots/`. Langkahnya mengikuti Modul 3 praktikum (Automated Testing).

Beberapa test masih gagal sebagai baseline yang sudah diketahui; daftarnya ada di [PROJECT_STATUS.md](PROJECT_STATUS.md).

## Struktur singkat

```
app/Http/Controllers/   Controller (Merchant/, Admin/ untuk area per peran)
app/Http/Requests/      Validasi input (FormRequest)
app/Http/Middleware/    role: (CheckRole), merchant.verified
app/Services/           Logika bisnis (FefoService, DiscountEngine, ExpiryNotificationService)
app/Models/             Eloquent model dan relasi
app/Console/Commands/   Command terjadwal; jadwal di routes/console.php
database/               migrations, seeders, factories
resources/views/        Blade (layouts/, merchant/, admin/, catalog/, public/)
tests/Feature/          Test per PBI
docs/                   PRD dan backlog PBI
```
