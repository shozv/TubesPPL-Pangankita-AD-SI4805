# PBI-08 — Keranjang Multi-Item dan Checkout

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 2 (23 November–20 Desember 2026) |
| Pemilik | Aqil Demisiva Aghdaq (102022430012) |
| Prioritas | Tinggi |
| Kebutuhan fungsional | SKF-08 |
| Entitas terkait | `carts`, `cart_items`, `orders`, `order_items` |
| Bergantung pada | PBI-07 |
| Membuka jalan untuk | PBI-09, PBI-11 |

## Tujuan

Pembeli menyimpan produk pilihan ke keranjang dan membuat dokumen pemesanan dengan metode pengambilan mandiri (*self pick-up*), dengan stok yang terjamin.

## Ruang Lingkup

- Keranjang multi-item; item dari merchant berbeda dipisah menjadi pesanan terpisah.
- Checkout memakai `DB::transaction` + `lockForUpdate()` pada baris batch.
- Reservasi `qty_available` dan pembuatan order `pending_payment` dengan `expires_at` 15–30 menit.
- Snapshot `unit_price` dan `unit_cost` disimpan pada `order_items`.

## Kriteria Penerimaan

- [x] Pembeli dapat menambah, mengubah jumlah, dan menghapus item keranjang.
- [x] Keranjang berisi item dari dua merchant menghasilkan dua dokumen pesanan terpisah.
- [x] Checkout mengunci baris batch sehingga dua pembeli tidak dapat mengambil stok yang sama (tanpa overselling).
- [x] Order dibuat berstatus `pending_payment` dengan batas waktu pembayaran yang tersimpan.
- [x] Harga dan harga pokok saat transaksi tersimpan sebagai snapshot pada rincian pesanan.
- [x] Bila stok tidak cukup, item dibatalkan dan pembeli diberi tahu.

## Di Luar Cakupan

- Pengiriman/ekspedisi — hanya *self pick-up*.
- Integrasi pembayaran (PBI-09).
