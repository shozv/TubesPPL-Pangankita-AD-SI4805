# Panduan Kontribusi

Berlaku untuk seluruh anggota tim. Standar kode ada di [DEVELOPMENT_GUIDELINES.md](DEVELOPMENT_GUIDELINES.md); pemilik PBI di [TEAM_RESPONSIBILITIES.md](TEAM_RESPONSIBILITIES.md).

## Branch
- `main` selalu stabil; tidak ada commit langsung ke `main`.
- Satu PBI satu branch: `feat/pbi-XX-nama-singkat` (contoh: `feat/pbi-13-verifikasi-merchant`). Perbaikan: `fix/nama-singkat`; dokumentasi: `docs/nama-singkat`.
- Perubahan lintas PBI yang saling bergantung boleh dalam satu branch/PR terkoordinasi (lihat PR). Jangan memecah implementasi secara artifisial.

## Commit
- Pola riwayat repo: `PBI-XX judul singkat` (mis. `PBI-07 Pencarian, filter diskon, dan sortir toko terdekat`). Lintas PBI: `PBI-04/05 ...`. Non-PBI: `fix:`, `docs:`, `chore:` diikuti ringkasan.
- Commit kecil dan bermakna; satu tujuan per commit. Cicil commit saat mengerjakan, jangan menabung perubahan lalu commit sekaligus; riwayat dan waktu commit terlihat di daftar Contributors GitHub.
- Awali pesan commit dengan key Jira: nomor PBI + 2 (PBI-03 = PANGANKITA-5), mis. `PANGANKITA-5 PBI-03 judul singkat`. Dengan begitu commit tampil di bagian Development tiket Jira. Commit non-PBI memakai `fix:`, `docs:`, atau `chore:` tanpa key.
- Author commit adalah anggota yang mengerjakan. Jangan ada trailer `Co-Authored-By` atau nama di luar tim di commit dan PR. Sebelum push, periksa `git log origin/main..HEAD` dan pastikan daftar Contributors tetap hanya anggota tim.
- Jangan commit atau push tanpa sepengetahuan penulis perubahan.

## Pull Request
- Muat key Jira di judul PR sejak PR dibuat (mis. `PBI-15 Analitik metrik penyelamatan pangan PANGANKITA-17`), karena otomasi Jira membaca key saat PR dibuat dan di-merge. PR non-PBI memakai `docs:` atau `fix:` tanpa key.
- Metode merge: **Create a merge commit** bila branch memuat commit merge (Rebase and merge akan gagal), **Rebase and merge** bila branch lurus di atas `main`. Squash and merge hanya bila disepakati, karena meleburkan cicilan commit menjadi satu.
- Target `main`. Satu PBI per PR; bila lintas PBI, cantumkan **semua PBI terdampak dan anggota yang terlibat**, dan beri tahu pemilik tiap PBI sebelum PR dibuka.
- Deskripsi PR memuat: PBI/kriteria penerimaan yang dipenuhi, ringkasan perubahan dan file utama, hasil test (perintah dan ringkasan), ada/tidaknya migration, bukti tampilan (tangkapan layar) bila ada perubahan UI, dan catatan risiko.

## Code review
- Minimal satu anggota lain mereview; penulis tidak menyetujui PR sendiri. Sengketa diputuskan Project Manager.
- Reviewer memeriksa: kriteria PBI terpenuhi; validasi dan otorisasi (FormRequest, middleware, kepemilikan data); test menguji perilaku, bukan sekadar route hidup; tidak ada perubahan business logic yang sudah disepakati ([TECHNICAL_DECISIONS.md](TECHNICAL_DECISIONS.md)); tidak ada data sensitif.

## Pengujian sebelum merge
Syarat merge (suite penuh tidak harus hijau selama baseline merah terdokumentasi):
1. Test yang relevan dengan PBI/perubahan lulus.
2. Tidak ada regresi baru: daftar test gagal tidak bertambah dibanding baseline di [PROJECT_STATUS.md](PROJECT_STATUS.md).
3. Kegagalan baseline yang masih ada tercatat di PROJECT_STATUS.md.
4. Kriteria penerimaan PBI terpenuhi dan dicentang di `docs/backlog/PBI-XX-*.md`.
5. PROJECT_STATUS.md diperbarui (dan TECHNICAL_DECISIONS.md bila ada keputusan baru).

Status "Selesai" hanya bila: sudah merge ke `main`, kriteria tercentang, ada bukti test, dan bisa didemokan di browser. Tanpa verifikasi visual, tulis "Selesai (test), tampilan belum diverifikasi".

## Larangan data sensitif
Jangan pernah commit: `.env` dan variasinya, kredensial/kata sandi, API key (Midtrans/Xendit/Maps), token, dokumen legalitas asli, dump database berisi data nyata, berkas `storage/` berisi unggahan. `.env.example` hanya berisi placeholder. Jika data sensitif terlanjur ter-commit atau ter-push, segera beri tahu PM dan rotasi kredensialnya; menghapus commit saja tidak cukup.

## Ritme kerja
- Laporan harian dikirim sebelum pukul 12.00.
- Migration pada database bersama/produksi hanya dijalankan atas persetujuan PM (lihat DEVELOPMENT_GUIDELINES).
