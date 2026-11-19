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

> **Ditunda ke Sprint 2 (19 November 2026).** Jadwal harian `batches:refresh-status` dicabut dari `routes/console.php` lewat branch `fix/tunda-pbi-03-sprint-2`, sehingga notifikasi H-7/H-3/H-1 tidak lagi dibuat otomatis. Kode PBI-03 (command, job, service, test) tetap ada. Inbox `/notifikasi` tetap aktif karena dipakai PBI-13. Referensi implementasi: commit `33ffa5b`, penyesuaian job oleh PBI-05 di `af311c1`. Untuk melanjutkan di Sprint 2: buat branch dari `main`, lalu `git revert` commit penundaan ini.

## Tujuan

Penjual menerima pemberitahuan otomatis saat persediaan memasuki interval hari kritis sebelum kedaluwarsa (H-7, H-3, H-1) tanpa harus memeriksa rak secara manual.

## Ruang Lingkup

- Scheduler memindai seluruh batch setiap hari.
- Notifikasi dibuat pada H-7, H-3, dan H-1, serta status pesanan untuk pembeli.
- Halaman notifikasi dengan penanda sudah dibaca.

## Kriteria Penerimaan

- [x] Scheduler berjalan dan menghasilkan notifikasi tepat pada H-7, H-3, dan H-1 untuk setiap batch aktif.
- [x] Notifikasi menyimpan `batch_id`, `user_id`, `type`, dan `is_read`.
- [x] Penjual melihat indikator status visual `normal`/`warning`/`critical` pada daftar stok.
- [x] Notifikasi dapat ditandai sudah dibaca.
- [x] Pengiriman notifikasi berjalan asinkron lewat queue sehingga tidak memperlambat halaman.

## Di Luar Cakupan

- Kanal notifikasi eksternal (WhatsApp/SMS).
