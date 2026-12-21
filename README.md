# PanganKita

PanganKita adalah platform web untuk mengelola inventaris pangan berdasarkan prinsip FEFO (*First Expired, First Out*) sekaligus menjual stok yang mendekati kedaluwarsa melalui katalog *clearance*. Platform ini membantu merchant mengurangi kerugian modal dan menekan *food waste*, sejalan dengan SDG 2 (*Zero Hunger*) dan SDG 12.3 (*Food Waste Reduction*).

Proyek ini merupakan tugas besar mata kuliah Pengembangan Perangkat Lunak (PPL), Telkom University, dan dikembangkan oleh Kelompok A-D kelas SI4805 yang beranggotakan lima orang.

Aplikasi dijalankan di komputer lokal mengikuti langkah [Instalasi](#instalasi). Versi daring juga tersedia di https://pangankita.my.id dengan akun yang sama seperti di [Akun demo](#akun-demo). Data versi daring dikembalikan ke kondisi awal setiap hari pukul 00.15 WIB, dan pembayarannya memakai mode sandbox Midtrans.

## Daftar isi

- [Fitur](#fitur)
- [Hak akses](#hak-akses)
- [Teknologi](#teknologi)
- [Prasyarat](#prasyarat)
- [Instalasi](#instalasi)
- [Tugas terjadwal](#tugas-terjadwal)
- [Akun demo](#akun-demo)
- [Pengujian](#pengujian)
- [Keamanan](#keamanan)
- [Struktur proyek](#struktur-proyek)
- [Dokumentasi](#dokumentasi)
- [Alur kerja git](#alur-kerja-git)
- [Tim pengembang](#tim-pengembang)

## Fitur

### Merchant
- Pencatatan produk dan batch beserta tanggal kedaluwarsa, dengan daftar stok berurutan FEFO (PBI-01, PBI-02).
- Notifikasi batch yang mendekati kedaluwarsa pada H-7, H-3, dan H-1 (PBI-03).
- Aturan diskon bertingkat yang memublikasikan batch ke katalog *clearance* secara otomatis dan menarik batch yang telah kedaluwarsa (PBI-04, PBI-05, PBI-06).
- Serah terima pesanan menggunakan kode QR atau OTP (PBI-10).
- Laporan finansial serta metrik pangan yang terselamatkan (PBI-14, PBI-15).

### Pembeli
- Katalog *clearance* dengan pencarian, filter kategori dan rentang diskon, serta pengurutan berdasarkan jarak toko (PBI-07).
- Keranjang, *checkout*, dan pembayaran melalui QRIS, *e-wallet*, atau *virtual account* (PBI-08, PBI-09).
- Pembatalan otomatis pesanan yang melewati batas waktu pembayaran, disertai pengembalian stok (PBI-11).
- Ulasan dan pengajuan *dispute* atas pesanan yang telah diterima (PBI-12).

### Admin
- Verifikasi dokumen pendaftaran merchant (PBI-13).
- Moderasi *dispute* (PBI-12) dan ringkasan metrik lingkungan tingkat platform (PBI-15).

## Hak akses

| Peran | Halaman yang bisa dibuka | Penjaga |
|---|---|---|
| Tamu | Katalog *clearance* dan rincian batch, masuk, daftar pembeli, daftar merchant | `guest` untuk halaman masuk dan daftar |
| Pembeli | Keranjang, *checkout*, pembayaran, pesanan dan kode serah terima, ulasan dan *dispute*, notifikasi | `role:buyer` |
| Merchant terverifikasi | Produk, inventaris FEFO, aturan diskon, serah terima, laporan finansial, dampak pangan, notifikasi | `role:merchant` dan `merchant.verified` |
| Merchant menunggu atau ditolak | Dasbor status pendaftaran; halaman merchant lain ditolak (403) | `merchant.verified` |
| Admin | Verifikasi merchant, moderasi *dispute*, metrik lingkungan | `role:admin` |

Pesanan, batch, produk, dan berkas privat juga dicek kepemilikannya, sehingga akun hanya bisa membuka datanya sendiri.

## Teknologi

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 12, PHP 8.2+ |
| Frontend | Blade, Tailwind CSS |
| Basis data | MySQL / MariaDB |
| Antrean dan penjadwalan | Laravel Queue (driver `database`), Laravel Scheduler |
| Pembayaran | Midtrans (sandbox), dengan verifikasi *signature* webhook |
| Pengujian | PHPUnit (SQLite *in-memory*), Laravel Dusk |

Aplikasi menggunakan arsitektur monolit berlapis: Controller → Service → Model.

## Prasyarat

- PHP 8.2 atau lebih baru, dengan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `bcmath`, dan `curl`
- Composer 2
- MySQL 8.0 atau MariaDB dengan charset `utf8mb4`
- Node.js bersifat opsional. Tailwind saat ini dimuat melalui CDN, sehingga `npm` tidak diperlukan untuk menjalankan aplikasi.

## Instalasi

1. Clone repositori dan pasang dependensi.

   ```bash
   git clone https://github.com/shozv/TubesPPL-Pangankita-AD-SI4805.git
   cd TubesPPL-Pangankita-AD-SI4805
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

2. Buat basis data kosong bernama `pangankita`, lalu sesuaikan konfigurasi `.env`.

   ```env
   APP_TIMEZONE=Asia/Jakarta
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=pangankita
   DB_USERNAME=<username>
   DB_PASSWORD=<password>

   # Opsional: kunci sandbox dari dashboard Midtrans (Settings > Access Keys)
   MIDTRANS_SERVER_KEY=
   MIDTRANS_CLIENT_KEY=
   MIDTRANS_IS_PRODUCTION=false
   ```

   Tanpa kunci Midtrans, webhook pembayaran akan ditolak. Alur pembayaran tetap dapat diuji melalui tombol simulasi selama `MIDTRANS_IS_PRODUCTION=false`. Bila memakai kunci Midtrans, isi *Payment Notification URL* di dashboard Midtrans dengan `<APP_URL>/webhooks/payment`.

3. Jalankan migrasi beserta seeder, lalu nyalakan server pengembangan.

   ```bash
   php artisan migrate:fresh --seed
   php artisan serve
   ```

   Aplikasi dapat diakses di http://localhost:8000.

> **Penting:** `migrate:fresh` menghapus seluruh tabel. Jalankan hanya pada basis data lokal milik sendiri. Berkas `.env` tidak boleh di-commit; lihat [CONTRIBUTION_GUIDELINES.md](CONTRIBUTION_GUIDELINES.md).

## Tugas terjadwal

Notifikasi dan tugas terjadwal memerlukan *queue worker* dan *scheduler* yang berjalan terpisah:

```bash
php artisan queue:work       # memproses job di antrean
php artisan schedule:work    # menjalankan seluruh jadwal secara lokal
```

| Jadwal (WIB) | Command | Fungsi | PBI |
|---|---|---|---|
| 00:01 | `clearance:process` | Menghitung diskon bertingkat dan memperbarui katalog *clearance* | 04, 05, 06 |
| 00:05 | `batches:delist-expired` | Menarik batch kedaluwarsa dari katalog | 06 |
| 00:05 | `batches:refresh-status` | Memperbarui status batch dan mengirim notifikasi H-7/H-3/H-1 | 03 |
| Setiap menit | `orders:cancel-expired` | Membatalkan pesanan yang melewati batas waktu pembayaran | 11 |

Setiap command juga dapat dijalankan manual. Untuk keperluan demo, `php artisan batches:refresh-status --sync` berjalan langsung tanpa *queue worker*. Definisi jadwal terdapat di `routes/console.php`.

## Akun demo

`php artisan migrate:fresh --seed` membuat akun berikut. Semua akun memakai kata sandi `password`. Di lingkungan lokal (`APP_ENV=local`), halaman masuk menampilkan tombol yang mengisi email akun demo secara otomatis.

| Peran | Email | Keterangan |
|---|---|---|
| Merchant | `merchant@pangankita.test` | Toko terverifikasi |
| Merchant | `pending@pangankita.test` | Toko menunggu verifikasi |
| Merchant | `pasar@pangankita.test` | Pendaftaran menunggu verifikasi admin |
| Merchant | `sembako@pangankita.test` | Pendaftaran ditolak admin |
| Pembeli | `buyer@pangankita.test` | |
| Admin | `admin@pangankita.test` | Pengelola platform |

Untuk mengisi contoh produk, batch, dan riwayat pesanan (dipakai laporan finansial dan katalog *clearance*), jalankan:

```bash
php artisan db:seed --class=ReportDemoSeeder
php artisan clearance:process
```

Akun dan data ini hanya untuk pengembangan dan demo. Jangan menjalankan seeder demo pada basis data yang berisi data asli.

## Pengujian

```bash
php artisan test                      # seluruh test (SQLite in-memory, tidak menyentuh MySQL)
php artisan test --filter=NamaTest    # test tertentu
./vendor/bin/pint --test              # pemeriksaan gaya kode
```

Hasil pengujian terakhir dan daftar bug yang masih terbuka tercatat di [PROJECT_STATUS.md](PROJECT_STATUS.md).

### Test browser (Laravel Dusk)

Test *end-to-end* berada di `tests/Browser` dan tidak termasuk dalam `php artisan test`. Dusk menjalankan Google Chrome dan menulis ke basis data yang dikonfigurasi di `.env`, sehingga harus dijalankan pada basis data lokal.

```bash
php artisan dusk:chrome-driver --detect    # sekali, atau setiap kali Chrome diperbarui
php artisan serve                          # terminal 1; alamatnya harus sama dengan APP_URL
php artisan dusk                           # terminal 2
```

Cakupan saat ini: masuk, pendaftaran pembeli, pencatatan batch dan validasinya (PBI-01), urutan FEFO di inventaris (PBI-02), dan notifikasi H-3 merchant (PBI-03). Data uji sisi merchant dibuat lewat trait `tests/Browser/Concerns/MembuatMerchantUji.php` dan dihapus lagi setelah test selesai.

Tangkapan layar dari test yang gagal disimpan di `tests/Browser/screenshots/`.

## Keamanan

- Hak akses per peran memakai middleware `role:` dan `merchant.verified`. Akses ke pesanan, produk, dan batch dicek kepemilikannya.
- Semua form memakai token CSRF. Webhook pembayaran hanya diterima bila *signature* Midtrans valid.
- Dokumen pendaftaran merchant dan bukti *dispute* disimpan di disk privat dengan nama acak, dan tipe filenya divalidasi.
- Pemeriksaan dependensi dengan `composer audit` dan `npm audit` tidak menemukan kerentanan (20 Desember 2026).

Temuan pemeriksaan keamanan dan perbaikannya tercatat di [PROJECT_STATUS.md](PROJECT_STATUS.md).

## Struktur proyek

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
│   ├── migrations/            # Skema basis data
│   └── seeders/               # Data awal dan akun demo
├── docs/
│   ├── backlog/               # Kriteria penerimaan PBI-01 s.d. PBI-15
│   └── PRD.md                 # Kebutuhan produk, ERD, dan alur bisnis
├── public/                    # Aset statis (css/, js/)
├── resources/
│   └── views/                 # Template Blade per modul dan peran
├── routes/
│   ├── console.php            # Jadwal tugas terjadwal
│   └── web.php                # Rute aplikasi
└── tests/
    ├── Browser/               # Test end-to-end (Laravel Dusk)
    ├── Feature/               # Test fitur per PBI
    └── Unit/                  # Test unit
```

## Dokumentasi

| Dokumen | Isi |
|---|---|
| [PROJECT_STATUS.md](PROJECT_STATUS.md) | Status sprint, PBI, dan hasil pengujian |
| [TEAM_RESPONSIBILITIES.md](TEAM_RESPONSIBILITIES.md) | Pembagian PBI per anggota |
| [CONTRIBUTION_GUIDELINES.md](CONTRIBUTION_GUIDELINES.md) | Alur branch, commit, pull request, dan review |
| [DEVELOPMENT_GUIDELINES.md](DEVELOPMENT_GUIDELINES.md) | Standar kode, validasi, migration, dan pengujian |
| [TECHNICAL_DECISIONS.md](TECHNICAL_DECISIONS.md) | Catatan keputusan teknis |
| [docs/PRD.md](docs/PRD.md) | Kebutuhan produk, ERD, dan alur bisnis |
| [docs/backlog/](docs/backlog/README.md) | Kriteria penerimaan setiap PBI |

## Alur kerja git

1. Setiap anggota bekerja di branch bernama dirinya (mis. `Arif`, `Dhika`), tidak langsung di `main`.
2. Pesan commit diawali key Jira, mis. `PANGANKITA-3 PBI-01 ...`; perubahan non-PBI memakai `docs:`, `fix:`, atau `test:`.
3. Perubahan masuk ke `main` lewat *pull request* yang sudah mendapat minimal satu *approve* dari anggota lain dan lulus `php artisan test`.

Aturan lengkapnya ada di [CONTRIBUTION_GUIDELINES.md](CONTRIBUTION_GUIDELINES.md).

## Tim pengembang

| Nama | Peran | PBI |
|---|---|---|
| Ahmad Arif Fadhil | Project Manager / Scrum Master, Developer | 01, 02, 03 |
| Andhika Zacky Pradhana Hudaya | Developer | 04, 05, 06 |
| Aqil Demisiva Aghdaq | Developer | 07, 08, 09 |
| Arvi Ahmad Nahid | Developer | 10, 11, 12 |
| Farha Qotrinnada | Developer | 13, 14, 15 |

Rincian tanggung jawab tiap anggota tersedia di [TEAM_RESPONSIBILITIES.md](TEAM_RESPONSIBILITIES.md).
