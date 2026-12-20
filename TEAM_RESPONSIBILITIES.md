# Pembagian Tanggung Jawab (sesuai proposal, PRD §4)

PanganKita dikembangkan tim lima orang. Setiap anggota memegang tepat 3 PBI. Autentikasi multi-peran adalah prasyarat bersama, bukan PBI. Proses kerja: [CONTRIBUTION_GUIDELINES.md](CONTRIBUTION_GUIDELINES.md); status: [PROJECT_STATUS.md](PROJECT_STATUS.md).

| Anggota | NIM | Peran | PBI | Fokus |
|---|---|---|---|---|
| Ahmad Arif Fadhil | 102022400077 | Project Manager / Scrum Master & Developer | 01, 02, 03 | Inventaris, FEFO, notifikasi |
| Andhika Zacky Pradhana Hudaya | 102022400060 | Developer (harga dinamis & katalog) | 04, 05, 06 | `DiscountEngine`, katalog clearance |
| Aqil Demisiva Aghdaq | 102022430012 | Developer (pencarian, checkout, pembayaran) | 07, 08, 09 | Marketplace, `CheckoutService`, `PaymentService` |
| Arvi Ahmad Nahid | 102022400222 | Developer (serah terima, pesanan, komplain) | 10, 11, 12 | QR/OTP, auto-cancel, review/dispute |
| Farha Qotrinnada | 102022400360 | Developer (verifikasi mitra & pelaporan) | 13, 14, 15 | Modul admin, `ImpactCalculator` |

## Tanggung jawab per anggota

| Anggota | PBI dan judul | Area kode utama (yang sudah ada) |
|---|---|---|
| Ahmad Arif Fadhil (PM/Scrum Master + Developer) | 01 Pengelolaan Data Batch dan Masa Simpan; 02 Alokasi Stok FEFO; 03 Notifikasi Peringatan Dini Kedaluwarsa | `Merchant/BatchController`, `Merchant/ProductController`, `FefoService`, `ExpiryNotificationService`, `NotificationController`, job/command refresh status |
| Andhika Zacky Pradhana Hudaya | 04 Konfigurasi Aturan Dynamic Pricing Bertingkat; 05 Publikasi Otomatis ke Katalog Pangan Clearance; 06 Auto-Delisting Produk Kedaluwarsa | `DiscountEngine`, `Merchant/DiscountRuleController`, `ClearanceCatalogController`, command `clearance:process` dan `batches:delist-expired` |
| Aqil Demisiva Aghdaq | 07 Pencarian, Filter Diskon, dan Sortir Toko Terdekat; 08 Keranjang Multi-Item dan Checkout; 09 Integrasi Payment Gateway dan Verifikasi Webhook | `ClearanceCatalogController` (pencarian, filter, jarak; bersama PBI-05), `CartController`, `CheckoutController`, `CheckoutService`, `PaymentController`, `PaymentService` |
| Arvi Ahmad Nahid | 10 Validasi Serah Terima via QR Code/OTP; 11 Auto-Cancel Timeout Pesanan; 12 Penilaian Mutu Pangan dan Komplain/Dispute | `HandoverService`, `OrderHandoverController`, `Merchant/HandoverController` (PBI-10); `OrderController`, command `orders:cancel-expired`, pembatalan di `CheckoutService` (PBI-11); `ReviewService`, `DisputeService`, `OrderReviewController`, `OrderDisputeController`, `Admin/DisputeModerationController` (PBI-12) |
| Farha Qotrinnada | 13 Verifikasi Legalitas Mitra Toko oleh Admin; 14 Dashboard Laporan Finansial dan Cost Recovery; 15 Analitik Metrik Penyelamatan Pangan | `Admin/MerchantVerificationController`, `MerchantRegistrationController`; `Merchant/ReportController` dan `ImpactCalculator` (PBI-14); `Merchant/ImpactController`, `Admin/EnvironmentMetricController` (PBI-15) |

Kriteria penerimaan dan batas tiap PBI: `docs/backlog/PBI-XX-*.md`.

## Aturan
- **Assignee tidak diubah tanpa keputusan tim.** Perubahan dicatat di berkas ini (tanggal, PBI, dari/ke, alasan); pembagian di atas adalah baseline proposal.
- **Pemilik PBI** bertanggung jawab atas kriteria penerimaan, test, dan status PBI-nya di PROJECT_STATUS.md.
- **Menyentuh file/PBI milik anggota lain** (mis. perbaikan lintas modul) boleh bila diperlukan, tetapi: beri tahu pemiliknya, cantumkan di PR dan di PROJECT_STATUS.md, dan jangan mengubah business logic yang sudah disepakati ([TECHNICAL_DECISIONS.md](TECHNICAL_DECISIONS.md)).
- **Project Manager** (Arif) mengoordinasi sprint, memutuskan sengketa review, dan menyetujui tindakan berisiko (migration pada database bersama, perubahan lingkup).
- **Semua anggota** menghormati pembagian di atas dan tidak menganggap seluruh pekerjaan milik satu orang.
- Riwayat pergantian assignee: belum ada.
