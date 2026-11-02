# PRD — Project Requirements Document

## 1. Overview

**Nama Produk:** PanganKita — Aplikasi Manajemen Inventaris Bahan Pangan Kedaluwarsa dan Penjualan Fluktuatif
**Topik SDG:** SDG No. 2 — Zero Hunger (Tanpa Kelaparan), beririsan dengan SDG 12 Target 12.3 (efisiensi rantai pasok dan penekanan *food waste* di tingkat ritel)
**Dokumen Acuan:** Proposal Pengembangan Produk PanganKita (8 Oktober 2026)

### Masalah yang Diselesaikan

Tingginya pemborosan bahan pangan (*food waste*) di tingkat hilir — ritel, toko kelontong, supermarket lokal, dan UMKM kuliner — dipicu oleh buruknya pemantauan masa simpan produk. Sebagian besar peritel masih mencatat inventaris secara manual tanpa nomor batch dan tanggal kedaluwarsa, sehingga:

- Produk mendekati kedaluwarsa menumpuk di bagian belakang rak (*stagnant inventory*) dan baru teridentifikasi setelah melewati masa simpan.
- Tidak ada mekanisme penyesuaian harga dinamis (*dynamic pricing*), sehingga barang tetap dijual dengan harga normal hingga kedaluwarsa.
- Barang akhirnya dibuang (*food waste*) atau diretur, menimbulkan kerugian finansial total (*total loss*) bagi penjual.
- Pada saat yang sama, masyarakat berpenghasilan rendah dan pelaku UMKM mikro kesulitan mengakses bahan pangan layak konsumsi dengan harga terjangkau.

### Tujuan Utama Aplikasi

PanganKita adalah platform web manajemen inventaris pintar sekaligus *marketplace clearance sale* bahan pangan, dengan tujuan:

1. **Mendigitalisasi pemantauan masa simpan** — menggantikan pencatatan manual dengan inventaris berbasis batch dan metode FEFO (*First Expired, First Out*).
2. **Menerapkan dynamic clearance pricing** — menyesuaikan diskon secara bertahap dan otomatis berdasarkan sisa hari kedaluwarsa untuk mempercepat perputaran stok.
3. **Menyediakan akses pangan terjangkau** — membuka katalog "Pangan Clearance" yang menghubungkan peritel dengan konsumen dan UMKM kuliner mikro.
4. **Mengoptimalkan cost recovery & menekan sampah organik** — mengurangi potensi kerugian modal dan menghitung dampak penyelamatan pangan.

---

## 2. Requirements

### 2.1 Kebutuhan Fungsional

| ID | Kebutuhan | Deskripsi | PBI/Prasyarat |
|----|-----------|-----------|---------------|
| SKF-01 | Pengelolaan batch inventaris & tanggal kedaluwarsa | Mencatat, memperbarui, dan menghapus batch pangan yang mencakup nomor lot, kuantitas unit, harga pokok, harga jual normal, dan tanggal kedaluwarsa. | PBI-01 |
| SKF-02 | Pengurutan stok berbasis FEFO | Melakukan alokasi dan pengurutan prioritas pengeluaran persediaan otomatis berdasarkan tanggal kedaluwarsa terdekat. | PBI-02 |
| SKF-03 | Notifikasi peringatan dini kedaluwarsa | Mendeteksi dan mengirim pemberitahuan otomatis kepada penjual saat persediaan memasuki interval kritis (H-7, H-3, H-1). | PBI-03 |
| SKF-04 | Pengaturan parameter diskon fluktuatif | Menyediakan modul konfigurasi aturan persentase potongan harga dinamis berdasarkan sisa masa simpan. | PBI-04 |
| SKF-05 | Pembaruan otomatis etalase Pangan Clearance | Mengubah status ketersediaan dan mempublikasikan produk ke katalog publik dengan label harga diskon secara otomatis. | PBI-05 |
| SKF-06 | Penarikan otomatis produk kedaluwarsa | Menonaktifkan dan menghapus produk dari katalog publik otomatis saat melampaui tanggal kedaluwarsa (*zero-tolerance expired delisting*). | PBI-06 |
| SKF-07 | Pencarian dan penyaringan berbasis jarak | Mencari bahan pangan, menyaring kategori dan rentang diskon, serta mengurutkan berdasarkan jarak toko terdekat (*proximity filter*). | PBI-07 |
| SKF-08 | Pengelolaan keranjang dan pemrosesan pesanan | Mengelola keranjang belanja dan memproses pembuatan pesanan dengan metode pengambilan mandiri (*self pick-up*). | PBI-08 |
| SKF-09 | Pemrosesan dan verifikasi pembayaran digital | Mengintegrasikan payment gateway untuk memvalidasi transaksi digital secara real-time dan memperbarui status pesanan. | PBI-09 |
| SKF-10 | Validasi serah terima pesanan | Menerbitkan kode verifikasi unik (QR Code atau OTP) di sisi pembeli dan menyediakan pemindaian validasi di sisi penjual. | PBI-10 |
| SKF-11 | Pembatalan otomatis (*auto-cancel timeout*) | Membatalkan pesanan yang belum dibayar dalam jangka waktu tertentu (15–30 menit) dan mengembalikan kuota stok ke katalog. | PBI-11 |
| SKF-12 | Pelaporan finansial & cost recovery | Menyajikan laporan total nilai kerugian yang berhasil diselamatkan (*recovered revenue*), perputaran stok, dan riwayat penjualan. | PBI-14 |
| SKF-13 | Metrik dampak lingkungan | Menghitung dan menampilkan estimasi berat pangan yang diselamatkan (kg) dan reduksi emisi metana/jejak karbon secara akumulatif. | PBI-15 |
| SKF-14 | Verifikasi & manajemen profil merchant | Memungkinkan Admin memverifikasi legalitas toko/UMKM sebelum diizinkan menjual produk di platform. | PBI-13 |
| SKF-15 | Manajemen komplain & ulasan transaksi | Memungkinkan pembeli memberi ulasan kondisi pangan dan mengajukan refund/dispute bila barang tidak sesuai atau rusak. | PBI-12 |
| — | Autentikasi multi-peran | Registrasi, login, logout untuk tiga peran (merchant, buyer, admin). **Prasyarat seluruh PBI, bukan PBI.** | — |

### 2.2 Kebutuhan Non-Fungsional

| ID | Aspek | Target |
|----|-------|--------|
| SKNF-01 | Kinerja katalog | Response time maksimal **2 detik** saat memuat katalog produk dan mengeksekusi penyaringan lokasi toko. |
| SKNF-02 | Ketersediaan | Uptime minimal **99,5% per bulan** agar pengecekan kedaluwarsa dan verifikasi pengambilan pesanan tidak terganggu. |
| SKNF-03 | Keamanan transport & kredensial | Seluruh komunikasi terenkripsi **HTTPS/TLS 1.3**. Password di-hash dengan **Argon2 atau Bcrypt**. |
| SKNF-04 | Integritas & keamanan data | Checkout wajib memakai **pessimistic locking** (`SELECT ... FOR UPDATE`) atau transaksi atomik untuk mencegah race condition dan overselling (stok minus). |
| SKNF-05 | Keandalan concurrency | Scheduler evaluasi kedaluwarsa dan penyesuaian harga fluktuatif berjalan konsisten setiap pergantian hari, **pukul 00:01 WIB**. |
| SKNF-06 | Usability / responsif | Antarmuka **mobile-first**, nyaman di smartphone (minimal 360×640 px) dan desktop. |
| SKNF-07 | Kepatuhan regulasi pangan | Wajib menampilkan *disclaimer banner* bahwa produk clearance harus dikonsumsi sebelum tanggal tertera, dan melarang penjualan produk lewat kedaluwarsa (*zero-tolerance expired delisting*). |

### 2.3 Kebutuhan Teknis

| ID | Kebutuhan | Spesifikasi |
|----|-----------|-------------|
| SKT-01 | Backend | **PHP Laravel 11** — RESTful API, validasi bisnis, task scheduling. |
| SKT-02 | Frontend | **Blade Engine + Tailwind CSS** (sesuai proposal; arsitektur monolit berlapis). |
| SKT-03 | Database | **MySQL** — data transaksional, inventaris batch, relasi pesanan dengan integritas ACID. |
| SKT-04 | Third-party API | **Midtrans / Xendit** untuk pembayaran digital (QRIS/E-Wallet) — wajib. **Nominatim / Google Maps Places API** opsional: koordinat toko boleh diisi manual saat pendaftaran. |
| SKT-05 | Scheduler & cache | **Redis** dan **Laravel Scheduler** untuk kalkulasi diskon harian, kadaluarsa token, dan session store. |
| SKT-06 | Web server & hosting | **VPS Ubuntu LTS** + **Nginx** + PHP-FPM, **Git/GitHub** sebagai VCS. |
| SKT-07 | Perangkat pengguna | Smartphone/PC RAM minimal 2 GB, resolusi minimal 360×640 px, peramban modern (Chromium-based atau Firefox). |

### 2.4 Karakteristik Pengguna

| Kategori | Deskripsi | Hak Akses |
|----------|-----------|-----------|
| **Penjual (Merchant)** | Pengelola toko, peritel, atau UMKM kuliner yang mengelola persediaan, konfigurasi diskon, validasi serah terima, dan monitor laporan. | CRUD produk & batch milik sendiri; update konfigurasi diskon; read/update status pesanan; read laporan transaksi & cost recovery. |
| **Pembeli (Consumer)** | Masyarakat umum, mahasiswa, atau pelaku usaha mikro yang mencari komoditas pangan berdiskon dan mengambil pesanan di toko mitra. | Read katalog clearance; CRUD keranjang; create pesanan; read riwayat transaksi & kode QR; create ulasan; read/update profil. |
| **Administrator** | Pengelola platform yang mengawasi operasional, memvalidasi legalitas mitra, dan memoderasi sengketa. | CRUD seluruh data pengguna dan toko; update status verifikasi mitra; read/update penyelesaian dispute; read metrik lingkungan global dan seluruh log transaksi. |

---

## 3. Core Features

### Fase 1 — Visibilitas Stok & Fondasi (Sprint 1, Pekan 4–6)

- **PBI-01 Pengelolaan Data Batch dan Masa Simpan** `[Tinggi]` — Arif
  - Form tambah/ubah/hapus batch: produk, nomor lot, kuantitas, harga pokok, harga jual normal, tanggal kedaluwarsa.
  - Validasi menolak tanggal kedaluwarsa yang sudah lewat dan kuantitas ≤ 0.
  - Penghapusan ditolak bila batch terikat pesanan aktif.
  - Status batch dihitung otomatis: `normal` / `warning` / `critical`.
- **PBI-02 Alokasi Stok Berbasis FEFO** `[Tinggi]` — Arif
  - Daftar stok terurut `expiry_date ASC`, indeks pada kolom tersebut.
  - Alokasi batch otomatis saat stok dikeluarkan (batch terdekat kedaluwarsa dipakai lebih dulu).
- **PBI-13 Verifikasi Legalitas Mitra Toko oleh Admin** `[Tinggi]` — Farha
  - Daftar merchant `pending`, pemeriksaan dokumen legalitas dan lokasi toko.
  - Aksi setujui/tolak; penolakan wajib alasan + notifikasi ke merchant.
  - Merchant belum `verified` tidak dapat menjual.

### Fase 2 — Diskon Otomatis & Katalog (Sprint 2, Pekan 7–9)

- **PBI-03 Notifikasi Peringatan Dini Kedaluwarsa** `[Tinggi]` — Arif
  - Scheduler memindai stok harian, mengirim notifikasi pada H-7, H-3, H-1.
- **PBI-04 Konfigurasi Aturan Dynamic Pricing Bertingkat** `[Sedang]` — Andhika
  - CRUD `discount_rules`: rentang `min_days`–`max_days`, `discount_pct`, `min_price_floor`.
  - Aturan default sistem dipakai bila penjual belum mengonfigurasi.
- **PBI-05 Publikasi Otomatis ke Katalog Pangan Clearance** `[Sedang]` — Andhika
  - `harga_clearance = harga_normal × (1 − diskon%)`, label harga terupdate tanpa input manual.
- **PBI-06 Auto-Delisting Produk Kedaluwarsa** `[Sedang]` — Andhika
  - Batch melewati tanggal kedaluwarsa → status `expired`, dihapus dari katalog publik.
- **PBI-07 Pencarian, Filter Diskon, dan Sortir Toko Terdekat** `[Sedang]` — Aqil
  - Pencarian nama produk, filter kategori & rentang diskon, sortir jarak via koordinat toko (*proximity filter*).

### Fase 3 — Transaksi & Serah Terima (Sprint 3, Pekan 10–12)

- **PBI-08 Keranjang Multi-Item dan Checkout** `[Tinggi]` — Aqil
  - Keranjang multi-item lintas merchant dipisah per pesanan; self pick-up.
  - Checkout memakai row lock, reservasi `qty_available`, order `pending_payment` dengan `expires_at`.
- **PBI-09 Integrasi Payment Gateway dan Verifikasi Webhook** `[Tinggi]` — Aqil
  - Transaksi Midtrans/Xendit, status ditentukan dari webhook server-to-server (bukan klaim browser), verifikasi tanda tangan.
- **PBI-10 Validasi Serah Terima via QR Code/OTP** `[Tinggi]` — Arvi
  - Penerbitan `pickup_code` setelah order `paid`; pemindaian memeriksa kode, kepemilikan toko, dan masa berlaku → order `completed`.
- **PBI-11 Auto-Cancel Timeout Pesanan** `[Tinggi]` — Arvi
  - Order `pending_payment` melewati batas waktu dibatalkan otomatis, stok dikembalikan ke katalog.

### Fase 4 — Pasca-Transaksi, Pelaporan & Finalisasi (Sprint 4, Pekan 13–14)

- **PBI-12 Penilaian Mutu Pangan dan Komplain/Dispute** `[Sedang]` — Arvi
  - Ulasan rating + komentar; pengajuan dispute/refund dengan bukti; moderasi oleh Admin.
- **PBI-14 Dashboard Laporan Finansial dan Cost Recovery** `[Tinggi]` — Farha
  - Recovered revenue, perputaran stok, riwayat penjualan harian/bulanan, ekspor laporan.
- **PBI-15 Analitik Metrik Penyelamatan Pangan** `[Sedang]` — Farha
  - Estimasi berat pangan terselamatkan (kg) dari `qty × weight_kg_per_unit`, akumulasi reduksi emisi metana/jejak karbon.
- **Pekan 14** — User Acceptance Testing, black-box testing, perbaikan bug, latihan presentasi.

---

## 4. PBI Matrix (Pembagian Perorangan)

Setiap anggota memegang tepat **3 PBI**. PBI prasyarat (`Auth`) dikerjakan bersama di awal Sprint 1.

| Anggota | NIM | Peran Tim | PBI | Fokus Teknis |
|---------|-----|-----------|-----|--------------|
| Ahmad Arif Fadhil | 102022400077 | Project Manager / Scrum Master & Developer | PBI-01, PBI-02, PBI-03 | Inventaris, FEFO, notifikasi |
| Andhika Zacky Pradhana Hudaya | 102022400060 | Developer (harga dinamis & katalog) | PBI-04, PBI-05, PBI-06 | `DiscountEngine`, katalog clearance |
| Aqil Demisiva Aghdaq | 102022430012 | Developer (pencarian, checkout, pembayaran) | PBI-07, PBI-08, PBI-09 | Marketplace, `CheckoutService`, `PaymentService` |
| Arvi Ahmad Nahid | 102022400222 | Developer (serah terima, pesanan, komplain) | PBI-10, PBI-11, PBI-12 | QR/OTP, auto-cancel, review/dispute |
| Farha Qotrinnada | 102022400360 | Developer (verifikasi mitra & pelaporan) | PBI-13, PBI-14, PBI-15 | Modul admin, `ImpactCalculator` |

### Dependensi Antar-PBI

```mermaid
graph LR
    AUTH[Auth Multi-Peran] --> P01[PBI-01]
    P01 --> P02[PBI-02]
    P01 --> P03[PBI-03]
    P01 --> P04[PBI-04]
    P04 --> P05[PBI-05]
    P05 --> P06[PBI-06]
    P05 --> P07[PBI-07]
    P07 --> P08[PBI-08]
    P08 --> P09[PBI-09]
    P09 --> P10[PBI-10]
    P08 --> P11[PBI-11]
    P10 --> P12[PBI-12]
    AUTH --> P13[PBI-13]
    P09 --> P14[PBI-14]
    P12 --> P14
    P14 --> P15[PBI-15]
```

Prinsip: PBI yang tidak saling bergantung boleh dikerjakan paralel dalam sprint yang sama; PBI hilir tidak dimulai sebelum PBI hulunya memenuhi *definition of done*.

---

## 5. User Flow

### 5.1 Alur Penjual (Merchant)

1. Merchant mendaftar dengan data toko (nama usaha, alamat lengkap, kota/kabupaten, kecamatan, koordinat lokasi yang diisi manual), mengunggah dokumen legalitas, lalu menunggu **verifikasi Admin** (PBI-13). Selama `pending`, menu jual terkunci.
2. Setelah `verified`, merchant membuka menu **Inventaris** dan menambah batch baru: produk, nomor lot, kuantitas, harga pokok, harga jual normal, tanggal kedaluwarsa (PBI-01).
3. Sistem menyimpan batch, menghitung status (`normal`/`warning`/`critical`), dan menempatkannya di daftar **FEFO** sesuai tanggal kedaluwarsa (PBI-02).
4. Merchant mengatur **aturan diskon bertingkat** sekali saja (mis. H-7: 20%, H-3: 40%, H-1: 60%) (PBI-04).
5. Setiap **00:01 WIB**, scheduler mengevaluasi seluruh batch: memperbarui `clearance_price`, mempublikasikan batch kritis ke katalog, dan menandai batch kedaluwarsa sebagai delisted (PBI-05, PBI-06).
6. Merchant menerima **notifikasi H-7/H-3/H-1** dan membuka daftar masa kritis (PBI-03).
7. Pesanan masuk → merchant memantau status pembayaran (PBI-09).
8. Pembeli datang, merchant **memindai QR / memasukkan OTP** untuk menyelesaikan pesanan (PBI-10).
9. Merchant membuka **laporan** untuk melihat recovered revenue, perputaran stok, dan metrik pangan terselamatkan (PBI-14, PBI-15).

### 5.2 Alur Pembeli (Consumer)

1. Pembeli membuka **katalog Pangan Clearance** publik, mencari produk, memfilter kategori dan rentang diskon, lalu menyortir berdasarkan toko terdekat (PBI-07).
2. Pembeli melihat detail batch: sisa hari, harga normal, harga clearance, dan **disclaimer wajib konsumsi sebelum tanggal tertera** (SKNF-07).
3. Produk dimasukkan ke **keranjang multi-item** (PBI-08).
4. Checkout dengan metode **self pick-up**; sistem mengunci baris batch, mereservasi stok, membuat order `pending_payment` berbatas waktu 15–30 menit (PBI-08).
5. Pembeli membayar via QRIS/E-Wallet; webhook gateway mengubah order menjadi `paid` dan menerbitkan QR/OTP (PBI-09, PBI-10).
6. Bila pembayaran tidak selesai dalam batas waktu, order **batal otomatis** dan stok kembali ke katalog (PBI-11).
7. Pembeli datang ke toko, menunjukkan QR/OTP, lalu pesanan ditandai `completed`.
8. Pembeli memberi **ulasan**; bila barang tidak sesuai, dapat mengajukan **dispute/refund** (PBI-12).

### 5.3 Alur Administrator

1. Admin membuka daftar merchant `pending` dan memeriksa dokumen legalitas serta lokasi toko (PBI-13).
2. Admin menyetujui (`verified`) atau menolak dengan alasan (status `rejected` + notifikasi).
3. Admin memoderasi dispute: membaca bukti, menulis `admin_note`, menentukan keputusan (PBI-12).
4. Admin memantau metrik dampak lingkungan global (PBI-15).

---

## 6. Use Case

### 6.1 Aktor

| Aktor | Jenis | Keterangan |
|-------|-------|------------|
| Penjual (Merchant) | Primer | Mengelola batch, diskon, pesanan, dan laporan. |
| Pembeli (Consumer) | Primer | Mencari, memesan, membayar, dan mengambil pesanan. |
| Administrator | Primer | Verifikasi merchant, moderasi dispute, data master. |
| Payment Gateway (Midtrans/Xendit) | Sekunder (eksternal) | Memvalidasi pembayaran. |
| Scheduler (cron job) | Sekunder (internal) | Evaluasi kedaluwarsa, diskon, auto-cancel. |

### 6.2 Daftar Use Case

| ID | Use Case | Aktor | Kebutuhan |
|----|----------|-------|-----------|
| UC-01 | Registrasi & login | Penjual, Pembeli, Admin | Auth |
| UC-02 | Verifikasi merchant | Admin | SKF-14 |
| UC-03 | Kelola produk & batch | Penjual | SKF-01 |
| UC-04 | Lihat urutan stok FEFO | Penjual | SKF-02 |
| UC-05 | Terima notifikasi peringatan dini | Penjual, Scheduler | SKF-03 |
| UC-06 | Atur aturan diskon fluktuatif | Penjual | SKF-04 |
| UC-07 | Perbarui katalog otomatis (harga & delisting) | Scheduler | SKF-05, SKF-06 |
| UC-08 | Cari & filter produk (kategori, diskon, jarak) | Pembeli | SKF-07 |
| UC-09 | Kelola keranjang & checkout | Pembeli | SKF-08 |
| UC-10 | Bayar pesanan | Pembeli, Payment Gateway | SKF-09 |
| UC-11 | Auto-cancel pesanan timeout | Scheduler | SKF-11 |
| UC-12 | Validasi serah terima (scan QR/OTP) | Pembeli, Penjual | SKF-10 |
| UC-13 | Lihat laporan finansial & cost recovery | Penjual | SKF-12 |
| UC-14 | Lihat metrik dampak lingkungan | Penjual, Admin | SKF-13 |
| UC-15 | Beri ulasan & ajukan refund/dispute | Pembeli | SKF-15 |
| UC-16 | Moderasi dispute | Admin | SKF-15 |

### 6.3 Skenario Kunci — Kelola Produk & Batch

| Elemen | Deskripsi |
|--------|-----------|
| Aktor | Penjual |
| Prakondisi | Penjual sudah login dan statusnya terverifikasi Admin |
| Alur utama | 1) Penjual membuka menu Inventaris. 2) Memilih "Tambah Batch". 3) Mengisi produk, nomor lot, kuantitas, harga pokok, harga jual normal, tanggal kedaluwarsa. 4) Sistem memvalidasi input. 5) Sistem menyimpan batch dan menghitung status (`normal`/`warning`/`critical`). 6) Daftar batch tampil terurut FEFO. |
| Alur alternatif | 4a) Tanggal kedaluwarsa sudah lewat atau kuantitas ≤ 0 → sistem menolak dan menampilkan pesan error. 2a) Penjual mengubah/menghapus batch → sistem menolak penghapusan bila batch terikat pesanan aktif. |
| Pascakondisi | Batch tersimpan dan masuk perhitungan harian Scheduler. |

### 6.4 Skenario Kunci — Update Katalog Otomatis

| Elemen | Deskripsi |
|--------|-----------|
| Aktor | Scheduler |
| Prakondisi | Terdapat batch dengan `qty_available > 0` |
| Alur utama | 1) Scheduler berjalan 00:01 WIB. 2) Hitung *days-to-expiry* tiap batch. 3) Cocokkan dengan aturan diskon milik penjual. 4) Perbarui `clearance_price = normal_price × (1 − discount%)`. 5) Batch yang masuk ambang diterbitkan ke katalog Pangan Clearance. 6) Notifikasi dikirim pada H-7, H-3, H-1. |
| Alur alternatif | 2a) Batch melewati tanggal kedaluwarsa → status `expired`, dihapus dari katalog. 3a) Penjual belum punya aturan diskon → dipakai aturan default sistem. |
| Pascakondisi | Harga, status batch, dan katalog sinkron dengan tanggal hari ini. |

### 6.5 Skenario Kunci — Checkout dan Pembayaran

| Elemen | Deskripsi |
|--------|-----------|
| Aktor | Pembeli, Payment Gateway |
| Prakondisi | Pembeli login dan keranjang berisi minimal satu item |
| Alur utama | 1) Checkout + pilih self pick-up. 2) Buka transaksi DB dan kunci baris batch (`SELECT ... FOR UPDATE`). 3) Periksa stok, kurangi `qty_available` (reservasi), buat order `pending_payment` dengan batas 15–30 menit. 4) Buat transaksi di payment gateway (QRIS/E-Wallet). 5) Pembeli membayar. 6) Gateway mengirim webhook; sistem memverifikasi tanda tangan/status lalu mengubah order menjadi `paid` dan menerbitkan QR/OTP. |
| Alur alternatif | 3a) Stok tidak cukup → item dibatalkan dan pembeli diberi tahu. 5a) Pembayaran gagal/waktu habis → UC-11 membatalkan order dan mengembalikan stok ke katalog. |
| Pascakondisi | Order `paid` dengan kode serah terima, atau `cancelled` dengan stok dikembalikan. |

### 6.6 Skenario Kunci — Validasi Serah Terima

| Elemen | Deskripsi |
|--------|-----------|
| Aktor | Pembeli, Penjual |
| Prakondisi | Order berstatus `paid` |
| Alur utama | 1) Pembeli datang dan menunjukkan QR/OTP. 2) Penjual memindai/memasukkan kode. 3) Sistem memeriksa kode, kepemilikan toko, dan masa berlaku. 4) Order menjadi `completed`. 5) Data masuk ke laporan dan metrik dampak. |
| Alur alternatif | 3a) Kode tidak valid, sudah dipakai, atau bukan milik toko tersebut → sistem menolak. |
| Pascakondisi | Order `completed`, pendapatan tercatat. |

### 6.7 Skenario Kunci — Verifikasi Merchant

| Elemen | Deskripsi |
|--------|-----------|
| Aktor | Administrator |
| Prakondisi | Penjual sudah mendaftar dan mengunggah dokumen legalitas |
| Alur utama | 1) Admin membuka daftar merchant `pending`. 2) Memeriksa dokumen dan lokasi toko. 3) Memilih setujui. 4) Status menjadi `verified` dan Penjual dapat menjual. |
| Alur alternatif | 3a) Ditolak → Admin mengisi alasan, status `rejected`, Penjual diberi notifikasi. |
| Pascakondisi | Status merchant terbarui. |

---

## 7. Architecture

### 7.1 Gambaran

PanganKita memakai **arsitektur monolit berlapis** (*layered architecture*) dengan pola **MVC** dan **RESTful API**, dibangun di atas **Laravel 11** (SKT-01) dengan **Blade + Tailwind CSS** (SKT-02), basis data **MySQL** (SKT-03), **Redis** untuk cache/session/queue (SKT-05), serta integrasi pihak ketiga **Midtrans/Xendit** (SKT-04) dan *opsional* **Nominatim** untuk pencarian koordinat toko. Seluruh sistem berjalan di **VPS Ubuntu LTS** dengan **Nginx** (SKT-06).

### 7.2 Lapisan

| Lapisan | Komponen | Tanggung jawab |
|---------|----------|----------------|
| Presentation | Blade view, Tailwind, Controller, route REST | UI responsif, menerima request, validasi awal, otorisasi per peran (RBAC). |
| Business Logic | `FefoService`, `DiscountEngine`, `CheckoutService`, `PaymentService`, `ImpactCalculator` | Aturan bisnis inti: urutan FEFO, kalkulasi diskon, reservasi stok, verifikasi pembayaran. |
| Data Access | Eloquent Model, Migration | Akses basis data terpisah dari logika bisnis. |
| Infrastruktur | MySQL, Redis, Scheduler, Queue | Penyimpanan ACID, cache, tugas terjadwal, notifikasi asinkron. |
| Integrasi | Midtrans/Xendit, Nominatim (opsional) | Pembayaran digital dan pencarian koordinat toko terdekat. |

### 7.3 Alasan Pemilihan

1. **Monolit berlapis, bukan microservices** — untuk tim 5 orang, durasi satu semester, dan skala UMKM lokal, monolit lebih sederhana dibangun, di-deploy, dan di-debug (Fowler, 2002).
2. **Web responsif, bukan aplikasi native** — pembeli cukup memakai peramban ponsel, tanpa instalasi, satu basis kode (SKNF-06).
3. **Laravel** — menyediakan Eloquent, Scheduler (SKNF-05), queue, middleware RBAC, serta hashing Bcrypt/Argon2 (SKNF-03) tanpa banyak pustaka tambahan.
4. **MySQL/RDBMS** — data inventaris, batch, dan pesanan saling berelasi dan menuntut ACID (Haerder & Reuter, 1983). Row lock dan transaksi atomik mencegah overselling (SKNF-04).
5. **Redis** — cache katalog menjaga waktu respons ≤ 2 detik (SKNF-01) sekaligus queue/session.
6. **Webhook payment gateway** — status bayar ditentukan dari notifikasi server-ke-server, bukan klaim browser, agar tidak dapat dimanipulasi.

### 7.4 Alur Integrasi Utama

```mermaid
sequenceDiagram
    autonumber
    participant C as Pembeli
    participant W as Web (Blade)
    participant B as Controller/Service
    participant DB as MySQL
    participant G as Midtrans/Xendit
    participant S as Scheduler

    C->>W: Checkout (self pick-up)
    W->>B: CheckoutService
    B->>DB: BEGIN; SELECT batch FOR UPDATE
    B->>DB: Reservasi qty_available, order pending_payment
    B->>G: Buat transaksi QRIS/E-Wallet
    G-->>C: Instruksi pembayaran
    G->>B: Webhook status paid
    B->>DB: Order paid, terbitkan pickup_code
    C->>W: Tunjukkan QR/OTP di toko
    W->>B: Validasi pickup_code
    B->>DB: Order completed, stok final

    Note over S,DB: 00:01 WIB setiap hari
    S->>DB: Evaluasi days-to-expiry seluruh batch
    S->>DB: Update clearance_price, publish/delist katalog
    S->>B: Kirim notifikasi H-7/H-3/H-1
```

---

## 8. Database Schema

### 8.1 ERD

```mermaid
erDiagram
    USERS ||--o| MERCHANTS : "memiliki profil toko"
    USERS ||--o{ CARTS : "membeli"
    USERS ||--o{ ORDERS : "membuat"
    USERS ||--o{ REVIEWS : "menulis"
    USERS ||--o{ DISPUTES : "mengajukan"
    MERCHANTS ||--o{ PRODUCTS : "menjual"
    MERCHANTS ||--o{ DISCOUNT_RULES : "mengonfigurasi"
    MERCHANTS ||--o{ ORDERS : "menerima"
    CATEGORIES ||--o{ PRODUCTS : "mengelompokkan"
    PRODUCTS ||--o{ BATCHES : "memiliki lot"
    BATCHES ||--o{ CART_ITEMS : "dipilih"
    BATCHES ||--o{ ORDER_ITEMS : "dipesan"
    BATCHES ||--o{ NOTIFICATIONS : "memicu"
    CARTS ||--o{ CART_ITEMS : "berisi"
    ORDERS ||--|{ ORDER_ITEMS : "merinci"
    ORDERS ||--o| PAYMENTS : "dibayar"
    ORDERS ||--o| REVIEWS : "dinilai"
    ORDERS ||--o| DISPUTES : "disengketakan"

    USERS {
        bigint id PK
        string name
        string email UK
        string password_hash
        string role
        bigint store_id FK
        timestamp created_at
    }

    MERCHANTS {
        bigint id PK
        bigint user_id FK
        string store_name
        string address
        string city
        string district
        decimal latitude
        decimal longitude
        string legal_doc_path
        string verification_status
        timestamp verified_at
    }

    CATEGORIES {
        bigint id PK
        string name
    }

    PRODUCTS {
        bigint id PK
        bigint merchant_id FK
        bigint category_id FK
        string name
        string description
        string unit
        decimal weight_kg_per_unit
        timestamp created_at
    }

    BATCHES {
        bigint id PK
        bigint product_id FK
        string lot_number
        decimal qty_available
        decimal cost_price
        decimal normal_price
        decimal clearance_price
        date expiry_date
        string status
        timestamp received_at
    }

    DISCOUNT_RULES {
        bigint id PK
        bigint merchant_id FK
        int min_days
        int max_days
        decimal discount_pct
        decimal min_price_floor
    }

    CARTS {
        bigint id PK
        bigint user_id FK
        timestamp updated_at
    }

    CART_ITEMS {
        bigint id PK
        bigint cart_id FK
        bigint batch_id FK
        decimal qty
    }

    ORDERS {
        bigint id PK
        bigint merchant_id FK
        bigint user_id FK
        string status
        string pickup_code
        string code_type
        datetime expires_at
        timestamp completed_at
    }

    ORDER_ITEMS {
        bigint id PK
        bigint order_id FK
        bigint batch_id FK
        decimal qty
        decimal unit_price
        decimal unit_cost
    }

    PAYMENTS {
        bigint id PK
        bigint order_id FK
        string gateway_ref
        string method
        string status
        timestamp paid_at
    }

    REVIEWS {
        bigint id PK
        bigint order_id FK
        bigint user_id FK
        tinyint rating
        text comment
        timestamp created_at
    }

    DISPUTES {
        bigint id PK
        bigint order_id FK
        bigint user_id FK
        string reason
        string evidence_path
        string status
        text admin_note
    }

    NOTIFICATIONS {
        bigint id PK
        bigint batch_id FK
        bigint user_id FK
        string type
        boolean is_read
        timestamp created_at
    }
```

### 8.2 Catatan Perancangan

- ERD dinormalisasi hingga **bentuk normal ketiga (3NF)**.
- `order_items.unit_price` dan `order_items.unit_cost` disimpan sebagai **snapshot** saat transaksi dibuat, agar laporan keuangan (SKF-12) tetap benar walau harga batch berubah setiap hari.
- `products.weight_kg_per_unit` dipakai `ImpactCalculator` untuk menghitung berat pangan yang diselamatkan (SKF-13).
- `merchants.latitude` / `longitude` dipakai filter proximity (SKF-07); koordinat diisi manual penjual saat pendaftaran, geocoding Nominatim bersifat opsional.

### 8.3 Detail Tabel

#### `users`
Akun seluruh pengguna dengan tiga peran.
| Kolom | Tipe | Kegunaan |
|-------|------|----------|
| id | bigint (PK) | Identitas unik pengguna. |
| name | string | Nama pengguna. |
| email | string (unique) | Alamat email untuk login. |
| password_hash | string | Kata sandi (Argon2/Bcrypt). |
| role | string | `merchant`, `buyer`, atau `admin`. |
| store_id | bigint (FK, nullable) | Toko tempat pengguna bernaung (untuk staf). |
| created_at | timestamp | Waktu akun dibuat. |

#### `merchants`
Profil toko mitra penjual.
| Kolom | Tipe | Kegunaan |
|-------|------|----------|
| id | bigint (PK) | Identitas unik merchant. |
| user_id | bigint (FK) | Akun pengelola toko. |
| store_name | string | Nama usaha. |
| address | string | Alamat lengkap toko (dipakai di laporan dan halaman detail). |
| city | string | Kota/kabupaten toko, dipakai di halaman detail. |
| district | string | Kecamatan toko, dipakai di halaman detail. |
| latitude | decimal(10,7) | Koordinat untuk filter jarak (SKF-07), diisi manual saat pendaftaran. |
| longitude | decimal(10,7) | Koordinat untuk filter jarak (SKF-07), diisi manual saat pendaftaran. |
| legal_doc_path | string | Dokumen legalitas untuk verifikasi. |
| verification_status | string | `pending`, `verified`, `rejected`. |
| verified_at | timestamp | Waktu verifikasi Admin. |

#### `categories`
Kategori bahan pangan.
| Kolom | Tipe | Kegunaan |
|-------|------|----------|
| id | bigint (PK) | Identitas kategori. |
| name | string | Nama kategori (mis. "Bahan Kering"). |

#### `products`
Master produk milik merchant.
| Kolom | Tipe | Kegunaan |
|-------|------|----------|
| id | bigint (PK) | Identitas produk. |
| merchant_id | bigint (FK) | Toko pemilik produk. |
| category_id | bigint (FK) | Kategori produk. |
| name | string | Nama produk (mis. "Tepung Terigu 1 kg"). |
| description | text | Deskripsi produk. |
| unit | string | Satuan (kg, liter, pcs). |
| weight_kg_per_unit | decimal | Berat per unit, untuk metrik kg diselamatkan. |
| created_at | timestamp | Waktu dibuat. |

#### `batches`
Inti sistem FEFO — satu lot produk dengan tanggal kedaluwarsa.
| Kolom | Tipe | Kegunaan |
|-------|------|----------|
| id | bigint (PK) | Identitas batch. |
| product_id | bigint (FK) | Produk terkait. |
| lot_number | string | Nomor lot/batch dari supplier. |
| qty_available | decimal | Sisa kuantitas siap jual. |
| cost_price | decimal | Harga pokok per unit. |
| normal_price | decimal | Harga jual normal per unit. |
| clearance_price | decimal | Harga setelah diskon fluktuatif. |
| expiry_date | date | Tanggal kedaluwarsa (kunci pengurutan FEFO). |
| status | string | `normal`, `warning`, `critical`, `clearance`, `expired`, `sold`, `wasted`. |
| received_at | timestamp | Waktu barang masuk. |

#### `discount_rules`
Aturan diskon bertingkat per merchant.
| Kolom | Tipe | Kegunaan |
|-------|------|----------|
| id | bigint (PK) | Identitas aturan. |
| merchant_id | bigint (FK) | Toko pemilik aturan. |
| min_days | int | Batas bawah sisa hari. |
| max_days | int | Batas atas sisa hari. |
| discount_pct | decimal | Persentase potongan. |
| min_price_floor | decimal | Batas harga terendah setelah diskon. |

#### `carts` & `cart_items`
Keranjang belanja pembeli.
| Kolom | Tipe | Kegunaan |
|-------|------|----------|
| carts.id | bigint (PK) | Identitas keranjang. |
| carts.user_id | bigint (FK) | Pembeli pemilik keranjang. |
| cart_items.cart_id | bigint (FK) | Keranjang terkait. |
| cart_items.batch_id | bigint (FK) | Batch yang dipilih. |
| cart_items.qty | decimal | Jumlah yang dipilih. |

#### `orders` & `order_items`
Pesanan pembeli ke satu merchant.
| Kolom | Tipe | Kegunaan |
|-------|------|----------|
| orders.id | bigint (PK) | Identitas pesanan. |
| orders.merchant_id | bigint (FK) | Toko tujuan pengambilan. |
| orders.user_id | bigint (FK) | Pembeli. |
| orders.status | string | `pending_payment`, `paid`, `completed`, `cancelled`, `disputed`. |
| orders.pickup_code | string | Kode serah terima QR/OTP. |
| orders.code_type | string | `qr` atau `otp`. |
| orders.expires_at | datetime | Batas waktu pembayaran (auto-cancel). |
| orders.completed_at | timestamp | Waktu serah terima selesai. |
| order_items.order_id | bigint (FK) | Pesanan terkait. |
| order_items.batch_id | bigint (FK) | Batch yang dibeli. |
| order_items.qty | decimal | Jumlah. |
| order_items.unit_price | decimal | Snapshot harga jual saat transaksi. |
| order_items.unit_cost | decimal | Snapshot harga pokok saat transaksi. |

#### `payments`
Rekam transaksi payment gateway.
| Kolom | Tipe | Kegunaan |
|-------|------|----------|
| id | bigint (PK) | Identitas pembayaran. |
| order_id | bigint (FK) | Pesanan terkait. |
| gateway_ref | string | Referensi transaksi Midtrans/Xendit. |
| method | string | Metode bayar (QRIS/E-Wallet). |
| status | string | `pending`, `settlement`, `expire`, `deny`. |
| paid_at | timestamp | Waktu pembayaran terverifikasi. |

#### `reviews` & `disputes`
Pasca-transaksi.
| Kolom | Tipe | Kegunaan |
|-------|------|----------|
| reviews.order_id | bigint (FK) | Pesanan yang dinilai. |
| reviews.user_id | bigint (FK) | Pembeli penulis ulasan. |
| reviews.rating | tinyint | Nilai 1–5. |
| reviews.comment | text | Ulasan kondisi pangan. |
| disputes.order_id | bigint (FK) | Pesanan yang disengketakan. |
| disputes.reason | string | Alasan refund/dispute. |
| disputes.evidence_path | string | Bukti foto. |
| disputes.status | string | `open`, `resolved`, `rejected`. |
| disputes.admin_note | text | Catatan keputusan Admin. |

#### `notifications`
Peringatan dini dan status pesanan.
| Kolom | Tipe | Kegunaan |
|-------|------|----------|
| id | bigint (PK) | Identitas notifikasi. |
| batch_id | bigint (FK, nullable) | Batch pemicu (untuk H-7/H-3/H-1). |
| user_id | bigint (FK) | Penerima. |
| type | string | Jenis notifikasi (mis. `expiry_h7`, `order_paid`). |
| is_read | boolean | Sudah dibaca. |
| created_at | timestamp | Waktu dibuat. |

---

## 9. Tech Stack

| Lapisan | Teknologi | Alasan |
|---------|-----------|--------|
| **Backend** | **Laravel 11** (wajib) | Eloquent, Scheduler, queue, middleware RBAC, Bcrypt/Argon2. |
| **Frontend** | **Blade + Tailwind CSS** | Monolit berlapis, render server-side, UI responsif mobile-first. |
| **Database** | **MySQL** | Integritas ACID untuk checkout; indeks pada `expiry_date`. |
| **Cache/Queue/Session** | **Redis** | Cache katalog ≤ 2 detik, queue notifikasi asinkron. |
| **Payment** | Midtrans / Xendit | Pembayaran QRIS/E-Wallet + webhook server-to-server. |
| **QR Code** | `simple-qrcode` (server) + scanner | Penerbitan dan pemindaian kode serah terima. |
| **Penjadwalan** | Laravel Scheduler + Cron (VPS) | Evaluasi kedaluwarsa dan diskon harian 00:01 WIB. |
| **Web Server** | Nginx + PHP-FPM | Melayani aplikasi Laravel di VPS Ubuntu LTS. |
| **Version Control** | Git + GitHub | Kolaborasi tim dan pelacakan perubahan. |

### Catatan Implementasi

- **Pengurutan FEFO** dilakukan dengan `ORDER BY expiry_date ASC` pada tabel `batches`, memanfaatkan indeks pada kolom `expiry_date`.
- **Evaluasi harian** dijalankan `DiscountEngine` melalui scheduler 00:01 WIB: hitung *days-to-expiry*, terapkan `discount_rules`, perbarui `clearance_price`, publikasikan atau delist batch, lalu kirim notifikasi H-7/H-3/H-1.
- **Checkout** wajib memakai `DB::transaction` + `lockForUpdate()` pada baris batch (SKNF-04).
- **Recovered revenue** = `Σ(order_items.qty × order_items.unit_cost)` untuk order `completed`, dihitung dari snapshot, bukan harga batch terkini.
- **Metrik pangan terselamatkan** = `Σ(order_items.qty × products.weight_kg_per_unit)` untuk order `completed`.
- **Auto-delisting** bersifat *zero-tolerance*: batch dengan `expiry_date < today` langsung `status = expired` dan hilang dari katalog publik.
- **Keamanan kode serah terima** memakai nilai acak sekali pakai yang disimpan di `orders.pickup_code`, divalidasi bersama kepemilikan merchant dan masa berlaku.

---

## 10. Non-Goals

Agar lingkup tugas tidak melebar, hal berikut di luar cakupan:

- Aplikasi native (Android/iOS) — hanya web responsif.
- **Komoditas** di luar bahan pangan kemasan, olahan, dan segar berwadah yang berlabel jelas tanggal kedaluwarsa/batas konsumsi — produk curah tanpa kemasan tidak didukung.
- **Skop wilayah**: transaksi dibatasi lokal/regional. Implementasi hanya *self pick-up* di toko (SKF-08); pengiriman jarak pendek instan yang disebut proposal sebagai batasan tidak diimplementasikan.
- **Skala pengguna**: mitra ritel/UMKM pangan kecil–menengah dan konsumen akhir; bukan platform multi-cabang berskala enterprise.
- Perhitungan harga pasar eksternal otomatis — persentase diskon murni dari konfigurasi penjual.
- Rekomendasi berbasis machine learning.
