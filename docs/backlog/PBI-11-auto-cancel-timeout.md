# PBI-11 — Auto-Cancel Timeout Pesanan

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 1 (sesuai Proposal §5.1) |
| Pemilik | Arvi Ahmad Nahid (102022400222) |
| Prioritas | Tinggi |
| Kebutuhan fungsional | SKF-11 |
| Entitas terkait | `orders`, `batches` |
| Bergantung pada | PBI-08 |
| Membuka jalan untuk | PBI-09, PBI-10 |

## Tujuan

Pesanan yang belum dibayar dalam batas waktu otomatis dibatalkan dan kuota stok dikembalikan ke katalog clearance.

## Ruang Lingkup

- Pemeriksaan berkala order `pending_payment` yang melewati `expires_at`.
- Pembatalan order dan pengembalian `qty_available` ke batch.

## Kriteria Penerimaan

- [x] Order `pending_payment` melewati batas 15–30 menit berubah otomatis menjadi `cancelled`.
- [x] Jumlah stok yang sempat direservasi kembali tampil di katalog.
- [x] Pesanan yang sudah `paid` atau `completed` tidak ikut dibatalkan.
- [x] Pembeli dapat melihat status pesanan yang dibatalkan beserta alasannya.

## Di Luar Cakupan

- Pengembalian dana untuk order yang sudah dibayar.
