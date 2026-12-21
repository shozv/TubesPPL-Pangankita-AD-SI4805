# PBI-02 — Alokasi Stok Berbasis FEFO

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 1 (1–22 November 2026) |
| Pemilik | Ahmad Arif Fadhil (102022400077) |
| Prioritas | Tinggi |
| Kebutuhan fungsional | SKF-02 |
| Entitas terkait | `batches` |
| Bergantung pada | PBI-01 |
| Membuka jalan untuk | PBI-03 |

## Tujuan

Sistem mengurutkan dan mengalokasikan pengeluaran persediaan secara otomatis berdasarkan tanggal kedaluwarsa terdekat (First Expired, First Out) agar tidak ada stok mati di rak belakang.

## Ruang Lingkup

- Daftar stok merchant selalu terurut `expiry_date ASC`.
- Indeks basis data pada kolom `expiry_date`.
- Alokasi otomatis memakai batch terdekat kedaluwarsa lebih dulu saat stok dikeluarkan.

## Kriteria Penerimaan

- [x] Batch dengan tanggal kedaluwarsa paling dekat tampil di baris teratas daftar stok.
- [x] Urutan tetap benar setelah ada batch baru, perubahan, atau penghapusan.
- [x] Saat stok batch terdekat tidak mencukupi, sistem melanjutkan ke batch berikutnya menurut urutan FEFO.
- [x] Fungsi pengurutan dipusatkan pada `FefoService` dan dipakai ulang oleh daftar inventaris dan dashboard.
  Diubah 20 Desember 2026 (keputusan PM): checkout tidak memakai `FefoService` karena pembeli memilih batch tertentu dari katalog clearance, sehingga tidak ada alokasi otomatis antarbatch saat checkout.

## Di Luar Cakupan

- Notifikasi masa kritis (PBI-03).
- Reservasi stok saat checkout (PBI-08).
