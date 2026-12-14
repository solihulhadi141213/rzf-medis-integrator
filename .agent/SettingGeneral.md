# Pengaturan Umum

Fitur pengaturan umum mengelola data konfigurasi aplikasi berdasarkan tabel `setting`, yaitu environment, base URL, profil fasilitas kesehatan, logo, dan status aktif.

## Rincian

**Directory Feature:** `_Page/SettingGeneral`

**Izin akses:** fitur `Pengaturan Umum` pada `account_permission`.

**Fitur:**

- Filter berdasarkan kata kunci, environment, dan status.
- Daftar data dengan paging.
- Detail, tambah, edit, dan hapus pengaturan.
- Dua berkas logo: persegi (`logo_square`, rasio 1:1) dan horizontal (`logo_horizontal`, rasio 16:9).

## Aturan Khusus

- Maksimal satu data pengaturan boleh berstatus aktif. Saat data diaktifkan, data aktif lainnya dinonaktifkan dalam transaksi yang sama.
- Berkas logo disimpan pada `Storage/Img/logo` dengan nama acak.
- Logo lama dihapus setelah tidak lagi dipakai oleh data pengaturan mana pun.

## Keamanan

- Query menggunakan prepared statement. Nilai yang ditampilkan di HTML di-escape dan nilai pada modal dibangun sebagai teks DOM.
- Perubahan data memerlukan token CSRF dan izin fitur `Pengaturan Umum`.
- Ukuran maksimal masing-masing berkas logo adalah 2 MB.
- Format berkas yang diterima: JPG, PNG, GIF, BMP, WEBP, dan SVG.
- SVG dibaca tanpa akses jaringan dan disaring menggunakan daftar elemen serta atribut yang diizinkan sebelum disimpan.
- Nama berkas dibuat dengan nilai acak kriptografis dan ekstensi yang sudah divalidasi.
