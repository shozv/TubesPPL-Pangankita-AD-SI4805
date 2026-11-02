# PanganKita 🌾

> **Platform Manajemen Inventaris FEFO (First Expired, First Out) & Penjualan Pangan Clearance.**  
> Misi: Menyelamatkan modal merchant dan menekan pemborosan pangan (*Food Waste*) untuk mendukung **SDG 2 (Zero Hunger)** dan **SDG 12.3 (Food Waste Reduction)**.

---

## 🛠️ Prasyarat Lingkungan (Prerequisites)

- **PHP:** >= 8.2 (ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `bcmath`, `curl`)
- **Composer:** >= 2.x
- **MySQL / MariaDB:** >= 8.0 (Database charset `utf8mb4`)

---

## 🚀 Panduan Instalasi Cepat (Local Setup)

Ikuti langkah-langkah berikut untuk menjalankan project di komputer lokal:

### 1. Clone & Masuk Direktori
```bash
git clone <repository-url>
cd Pangankita
```

### 2. Instal Dependensi Composer
```bash
composer install
```

### 3. Konfigurasi Lingkungan (`.env`)
Salin file template `.env.example` ke `.env`:
```bash
cp .env.example .env
```
Pastikan pengaturan database di `.env` sesuai dengan konfigurasi lokal Anda:
```env
APP_NAME=PanganKita
APP_TIMEZONE=Asia/Jakarta

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pangankita
DB_USERNAME=root
DB_PASSWORD=
```
*(Catatan: Buat database kosong bernama `pangankita` di MySQL jika belum ada)*

### 4. Generate Application Key
```bash
php artisan key:generate
```

### 5. Jalankan Migrasi & Seeder Database
```bash
php artisan migrate:fresh --seed
```

### 6. Buat Symlink Storage Publik
```bash
php artisan storage:link
```

### 7. Jalankan Server Lokal
```bash
php artisan serve
```
Aplikasi dapat diakses di: **`http://localhost:8000`**

---

## 👥 Akun Demo Siap Pakai

Semua akun demo di bawah telah otomatis dibuat oleh seeder dengan kata sandi: **`password`**

| Peran | Nama Akun | Email | Keterangan |
| :--- | :--- | :--- | :--- |
| **Merchant (Penjual)** | Ahmad Arif Fadhil | `merchant@pangankita.test` | Toko **Bakery Aneka Roti** (terverifikasi) |
| **Merchant (Pending)** | Pemilik Frozen Food Makmur | `pending@pangankita.test` | Toko **Frozen Food Makmur**, belum terverifikasi |
| **Buyer (Pembeli)** | Farha Qotrinnada | `buyer@pangankita.test` | Akun pelanggan |
| **Admin** | Admin PanganKita | `admin@pangankita.test` | Pengelola platform |

> 💡 **Tip:** Halaman login menyediakan tombol bantuan **"Masuk sebagai demo"** untuk mengisi email & kata sandi secara instan dengan 1 klik.

---

## 🧪 Pengujian & Kualitas Kode

### Menjalankan Unit & Feature Test
```bash
php artisan test
```

### Memeriksa & Memformat Gaya Kode (Laravel Pint)
```bash
./vendor/bin/pint --test   # Cek tanpa mengubah
./vendor/bin/pint          # Format otomatis sesuai standar PSR-12/Laravel
```

---

## 📁 Struktur Modul & Fitur Saat Ini

- **PBI-01 — Pengelolaan Data Batch & Masa Simpan:**
  - Master data produk (`/merchant/produk`)
  - Inventaris urutan FEFO otomatis (`/merchant/inventaris`)
  - Form pencatatan batch & lot terpisah (`/merchant/inventaris/buat`)
  - Perhitungan otomatis status batch (`normal`, `warning`, `critical`, `expired`) berdasarkan tanggal kedaluwarsa.
