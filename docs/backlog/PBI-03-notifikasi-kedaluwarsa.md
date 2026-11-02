# PBI-03 — Notifikasi Peringatan Dini Kedaluwarsa

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 2 — Pekan 7–9 |
| Pemilik | Ahmad Arif Fadhil (102022400077) |
| Prioritas | Tinggi |
| Kebutuhan fungsional | SKF-03 |
| Entitas terkait | `notifications`, `batches` |
| Bergantung pada | PBI-01, PBI-02 |
| Membuka jalan untuk | — |

## Tujuan

Penjual menerima pemberitahuan otomatis saat persediaan memasuki interval hari kritis sebelum kedaluwarsa (H-7, H-3, H-1) tanpa harus memeriksa rak secara manual.

## Ruang Lingkup

- Scheduler memindai seluruh batch setiap hari.
- Notifikasi dibuat pada H-7, H-3, dan H-1, serta status pesanan untuk pembeli.
- Halaman notifikasi dengan penanda sudah dibaca.

## Kriteria Penerimaan

- [ ] Scheduler berjalan dan menghasilkan notifikasi tepat pada H-7, H-3, dan H-1 untuk setiap batch aktif.
- [ ] Notifikasi menyimpan `batch_id`, `user_id`, `type`, dan `is_read`.
- [ ] Penjual melihat indikator status visual `normal`/`warning`/`critical` pada daftar stok.
- [ ] Notifikasi dapat ditandai sudah dibaca.
- [ ] Pengiriman notifikasi berjalan asinkron lewat queue sehingga tidak memperlambat halaman.

## Di Luar Cakupan

- Kanal notifikasi eksternal (WhatsApp/SMS).
