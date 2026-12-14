# Rencana Perbaikan

## Penulisan (Typing)
- Memperbaiki istilah **creat** menjadi kata yang benar **(create)** baik pada database `DB\schema.sql` ataupun pada script PHP.
- Memeriksa kesalahan penulisan, tata bahasa pada dokumentasi, komentar dan response API.

## Standar Pencatatan Waktu
- Memperbaiki standar pencatatan waktu menjadi **UTC** sesuai `.agentrules`
- Memperbaiki standar informasi waktu yang ditampilkan kepada client (response API) sesuai `.agentrules`

## Perbaikan tampilan pada index.php
- Halaman `index.php` harus memiliki fitur untuk dapat membaca README.md
- Halaman `index.php` harus memiliki fitur tombol untuk **Installation Wizard** ketika pertama kali, jika memenuhi syarat instalasi awal.
- Rapihkan tampilan dan pastikan tidak ada section yang tertutup, tumpang tindih atau tidak jelas.
- Menggunakan logo, pavicon atau icon dari `assets\favicon`

## Fitur Instalasi Pertama Kali
- Membuat fitur **One Click Intalation**, yaitu instalasi dalam 1 click pertama kali dengan mekanisme :
  - Fitur **Installation Wizard** diatur pada script `index.php`
  - Sistem memeriksa persyaratan dasar apakah `.env` sudah dibuat atau belum.
  - Sistem akan memeriksa apakah file `.env` sudah sesuai dengan standar `.env.example` atau belum.
  - Sistem akan memeriksa apakah koneksi dengan **database** sudah dibuat atau belum pada `.env`
  - Sistem akan memeriksa apakah **database** sudah dibuat atau belum sesuai `.env`
  - Struktur **Database** menggunakan `DB\schema.sql`
  - Jika belum memenuhi semua itu, sistem akan menampilkan alert warning pada halaman `index.php`
  - Sistem menyediakan tautan untuk di click.
  - Menampilkan form isian, untuk melengkapi parameter instalasi awal : Parameter pada `.env`, akun default, aturan akun awal, pengaturan aplikasi, 

## Test/Pengujian
Desain pengujian dan test sepenuhnya diatur pada prompt yang ditulis pada `.agent\uni-test.md`

## Pembaharuan README.md
Lakukan pembaharuan pada `README.md` setelah perbaikan selesai. Sesuaikan dokumentasi dengan perubahan yang dilakukan.

## Validasi `account_token`
- Setiap service API selain login dan logout memerlukan validasi sesi akses dengan cara memvalidasi `account_token`