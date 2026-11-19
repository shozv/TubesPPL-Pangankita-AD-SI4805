# PBI-02 — Alokasi Stok Berbasis FEFO

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 1 — Pekan 4–6 |
| Pemilik | Ahmad Arif Fadhil (102022400077) |
| Prioritas | Tinggi |
| Kebutuhan fungsional | SKF-02 |
| Entitas terkait | `batches` |
| Bergantung pada | PBI-01 |
| Membuka jalan untuk | PBI-03 |

> **Alur integrasi diulang (19 November 2026).** PBI-02 masuk `main` lewat push langsung (`a50214b`, perbaikan di `2f12ad5`). Branch `fix/revert-pbi-02` mengeluarkan `FefoService` dan `FefoServiceTest` dari `main`; inventaris dan dashboard kembali memakai urutan tanggal kedaluwarsa langsung di controller, dengan hasil yang sama. PBI-02 dimasukkan ulang sebagai commit baru di branch `Arif` dengan `git revert` commit tersebut, lalu diajukan lewat PR `Arif → main`.

## Tujuan

Sistem mengurutkan dan mengalokasikan pengeluaran persediaan secara otomatis berdasarkan tanggal kedaluwarsa terdekat (First Expired, First Out) agar tidak ada stok mati di rak belakang.

## Ruang Lingkup

- Daftar stok merchant selalu terurut `expiry_date ASC`.
- Indeks basis data pada kolom `expiry_date`.
- Alokasi otomatis memakai batch terdekat kedaluwarsa lebih dulu saat stok dikeluarkan.

## Kriteria Penerimaan

- [ ] Batch dengan tanggal kedaluwarsa paling dekat tampil di baris teratas daftar stok.
- [ ] Urutan tetap benar setelah ada batch baru, perubahan, atau penghapusan.
- [ ] Saat stok batch terdekat tidak mencukupi, sistem melanjutkan ke batch berikutnya menurut urutan FEFO.
- [ ] Fungsi pengurutan dipusatkan pada `FefoService` dan dipakai ulang oleh proses checkout.

## Di Luar Cakupan

- Notifikasi masa kritis (PBI-03).
- Reservasi stok saat checkout (PBI-08).
