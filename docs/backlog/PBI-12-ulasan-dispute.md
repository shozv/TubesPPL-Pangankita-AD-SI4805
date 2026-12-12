# PBI-12 — Penilaian Mutu Pangan dan Komplain/Dispute

| Atribut | Keterangan |
|---------|------------|
| Sprint | Sprint 4 dan finalisasi — Pekan 13–14 |
| Pemilik | Arvi Ahmad Nahid (102022400222) |
| Prioritas | Sedang |
| Kebutuhan fungsional | SKF-15 |
| Entitas terkait | `reviews`, `disputes`, `orders` |
| Bergantung pada | PBI-10 |
| Membuka jalan untuk | PBI-14 |

## Tujuan

Pembeli menilai kondisi pangan yang diterima serta mengajukan refund/dispute bila barang tidak sesuai atau rusak, dengan penyelesaian oleh Admin.

## Ruang Lingkup

- Ulasan rating dan komentar untuk pesanan `completed`.
- Pengajuan dispute dengan alasan dan bukti foto.
- Moderasi dispute oleh Admin dengan catatan keputusan.

## Kriteria Penerimaan

- [x] Pembeli dapat mengirim satu ulasan (rating + komentar) per pesanan yang selesai.
- [x] Ulasan tidak dapat dikirim untuk pesanan yang belum `completed`.
- [x] Pengajuan dispute menampilkan alasan dan mengunggah bukti foto.
- [x] Admin dapat memutuskan dispute menjadi `resolved` atau `rejected` beserta catatan.
- [x] Pembeli melihat status dan hasil penanganan disputenya.

## Di Luar Cakupan

- Refund otomatis melalui payment gateway.
