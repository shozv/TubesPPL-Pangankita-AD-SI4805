# PBI-06 — Auto-Delisting Produk Kedaluwarsa

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 2 — Pekan 7–9 |
| Pemilik | Andhika Zacky Pradhana Hudaya (102022400060) |
| Prioritas | Sedang |
| Kebutuhan fungsional | SKF-06 |
| Entitas terkait | `batches` |
| Bergantung pada | PBI-05 |
| Membuka jalan untuk | — |

## Tujuan

Produk yang melampaui tanggal kedaluwarsa otomatis dinonaktifkan dan hilang dari katalog publik demi kepatuhan keamanan pangan (*zero-tolerance expired delisting*).

## Ruang Lingkup

- Batch dengan `expiry_date < hari ini` ditandai `expired`.
- Batch tersebut dihapus dari tampilan katalog publik.

## Kriteria Penerimaan

- [ ] Setelah pergantian hari, batch kedaluwarsa berstatus `expired`.
- [ ] Batch `expired` tidak muncul di katalog publik maupun hasil pencarian.
- [ ] Pembeli tidak dapat menambahkan batch `expired` ke keranjang walau tahu tautannya.
- [ ] Data batch tetap tersimpan untuk kebutuhan laporan dan audit.

## Di Luar Cakupan

- Pengembalian stok ke penjual atau proses retur ke supplier.
