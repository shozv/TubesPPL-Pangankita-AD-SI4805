# PBI-13 — Verifikasi Legalitas Mitra Toko oleh Admin

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 1 (1–22 November 2026) |
| Pemilik | Farha Qotrinnada (102022400360) |
| Prioritas | Tinggi |
| Kebutuhan fungsional | SKF-14 |
| Entitas terkait | `merchants`, `users`, `notifications` |
| Bergantung pada | Autentikasi multi-peran |
| Membuka jalan untuk | PBI-01 |

## Tujuan

Admin memverifikasi legalitas toko/kelontong/UMKM sebelum merchant diizinkan menjual produk bahan pangan di platform.

## Ruang Lingkup

- Daftar mitra `pending` beserta dokumen legalitas dan lokasi toko.
- Aksi setujui atau tolak; penolakan wajib disertai alasan.

## Kriteria Penerimaan

- [x] Merchant baru berstatus `pending` dan menu jual terkunci.
- [x] Admin melihat dokumen legalitas serta lokasi toko pada daftar verifikasi.
- [x] Menyetujui mengubah status menjadi `verified` dan mencatat `verified_at`.
- [x] Menolak mengubah status menjadi `rejected`, mewajibkan alasan, dan mengirim notifikasi ke merchant.
- [x] Merchant `pending`/`rejected` tetap tidak dapat mengakses fitur penjualan.

## Di Luar Cakupan

- Pengelolaan data master kategori oleh Admin (di luar 3 PBI Farha).
