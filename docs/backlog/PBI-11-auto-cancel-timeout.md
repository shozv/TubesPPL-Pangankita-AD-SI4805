# PBI-11 — Auto-Cancel Timeout Pesanan

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 3 — Pekan 10–12 |
| Pemilik | Arvi Ahmad Nahid (102022400222) |
| Prioritas | Tinggi |
| Kebutuhan fungsional | SKF-11 |
| Entitas terkait | `orders`, `batches` |
| Bergantung pada | PBI-08 |
| Membuka jalan untuk | — |

## Tujuan

Pesanan yang belum dibayar dalam batas waktu otomatis dibatalkan dan kuota stok dikembalikan ke katalog clearance.

## Ruang Lingkup

- Pemeriksaan berkala order `pending_payment` yang melewati `expires_at`.
- Pembatalan order dan pengembalian `qty_available` ke batch.

## Kriteria Penerimaan

- [ ] Order `pending_payment` melewati batas 15–30 menit berubah otomatis menjadi `cancelled`.
- [ ] Jumlah stok yang sempat direservasi kembali tampil di katalog.
- [ ] Pesanan yang sudah `paid` atau `completed` tidak ikut dibatalkan.
- [ ] Pembeli dapat melihat status pesanan yang dibatalkan beserta alasannya.

## Di Luar Cakupan

- Pengembalian dana untuk order yang sudah dibayar.
