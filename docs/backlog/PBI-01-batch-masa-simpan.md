# PBI-01 — Pengelolaan Data Batch dan Masa Simpan

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 1 — Pekan 4–6 |
| Pemilik | Ahmad Arif Fadhil (102022400077) |
| Prioritas | Tinggi |
| Kebutuhan fungsional | SKF-01 |
| Entitas terkait | `products`, `batches` |
| Bergantung pada | Autentikasi multi-peran |
| Membuka jalan untuk | PBI-02, PBI-03, PBI-04 |

## Tujuan

Merchant dapat mencatat, mengubah, dan menghapus batch bahan pangan beserta nomor lot, kuantitas, harga pokok, harga jual normal, dan tanggal kedaluwarsa, sehingga data masa simpan akurat sejak barang masuk gudang (menggantikan pencatatan manual).

## Ruang Lingkup

- Form tambah/ubah/hapus batch pada menu Inventaris.
- Validasi input: menolak tanggal kedaluwarsa yang sudah lewat dan kuantitas ≤ 0.
- Penghapusan batch ditolak bila batch masih terikat pesanan aktif.
- Status batch dihitung otomatis: `normal`, `warning`, `critical`.
- Batch tersimpan otomatis masuk perhitungan harian Scheduler.

## Kriteria Penerimaan

- [x] Merchant berstatus `verified` dapat membuka menu Inventaris dan menambah batch.
- [ ] Field batch lengkap: produk, nomor lot, kuantitas, harga pokok, harga jual normal, tanggal kedaluwarsa.
  Semua field ada; nomor lot kini dibuat sistem (TD-09), bukan diisi merchant. Dicentang setelah tim menyetujui perbedaan ini dari proposal.
- [x] Input dengan tanggal kedaluwarsa lampau atau kuantitas ≤ 0 ditolak dengan pesan error yang jelas.
- [x] Penghapusan batch yang terikat pesanan aktif ditolak.
- [x] Setelah batch disimpan, daftar batch menampilkan status `normal`/`warning`/`critical` hasil hitungan sistem.

## Di Luar Cakupan

- Pengurutan daftar stok (PBI-02).
- Perhitungan harga diskon (PBI-04).
