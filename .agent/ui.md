# UI Tampilan index.php
## Deskripsi
Ketika user pertama kali memasang (instal) aplikasi ini maka diperlukan beberapa setup agar aplikasi dapat berjalan dengan baik. Walapun aplikasi ini adalah Backend dari sistem microservice, namun diperlukan tampilan yang mempermudah pengguna memahami penggunaannya pertama kali.

## Rincian Utama Desain UI
- Referensi `.agent\RZF-Backend.png`
- Font : `Inter`
- Color :
  - Primary : `#FFFFFF`
  - Secondary : `#000000`
  - Custome : `#E75404`, `#5C67FF`, `#E75404`
- Tempatkan CSS di `assets\css\style.css`
- Tempatkan Javascript di `assets\js\main.js`
- CSS Font ada di `assets\fonts\fonts.css`
- Boleh menggunakan Bootstrap dan Bootstrap Icon (Instal dengan NPM)

## Metatag
- Title : `RZF MEdis Integrator v1.0`
- Description : `RZF Medis Integrator merupakan aplikasi backend berbasis PHP yang berfungsi sebagai middleware antara aplikasi SIMRS dengan berbagai layanan eksternal, khususnya SATUSEHAT Platform.`
- Pavicon : `assets\favicon`
- Logo : `assets\favicon\android-chrome-512x512.png`

## Header
- Bagian header menampilkan logo, nama aplikasi dan navbar.
- Navbar terdiri dari Dashboard, API Key, Account, Redme, Postman
- Sticky Header atau Fixed Header
- Navbar Postman akan mengarah ke `https://rsuelsyifa.postman.co/workspace/c0687880-a5b8-40fd-91fa-b141d98ad5dc`


## Body
### Section 1 : Jumbotron
- Menampilkan Primary Caption `Middleware Untuk Integrasi Satusehat`
- Menampilkan secondary Caption `RZF Medis Integrator merupakan aplikasi backend berbasis PHP yang berfungsi sebagai middleware antara aplikasi SIMRS dengan berbagai layanan eksternal, khususnya SATUSEHAT Platform.`
- Menampilkan tombol status pengaturan .env
  - Apabila belum diatur maka menampilkan tulisan "Start Now" berwarna `#E75404` dengan outline 2px berwarna `#E75404` dan background `#FFFFFF`
  - Apabila sudah diatur maka menampilkan Icon Checklist Dan Status APP_ENV
    - Apabila development maka tombol berwarna `#E75404`
    - Apabila production maka berwarna `#8EF879` dengan text putih
- Menampilkan gambar `assets\animate\integrate.svg`

### Section 2 : API Key
Menampilkan card berisikan status atau form pengisian API Key Pertama kali.
- Apabila Api Key belum diatur maka akan menampilkan keterangan `Agar sistem dapat menerima request dengan aman, atur API Key untuk pertama kali. Jangan lupa catat Client Key dan Clinet Id Yang sudah Dibuat.` dan menampilkan form untuk membuat API key. Syarat untuk pengisian form adalah .env sudah diatur.
- Apabila API Key Sudah Dibuat maka akan menampilkan alert success dengan isi bahwa API Key sudah dibuat.
- Ketika tombol submit di tekan maka sistem akan menampilkan spiner pada tombol.
- Jika gagal maka sistem menampilkan alert-danger yang berisikan keterngan kesalahan.
- Jika proses simpan berhasil Sistem akan menampilkan clinet_id dan client_key dalam bentuk modal dan tombol copy.
- Block form akan digantikan dengan keterangan bahwa API key sudah dibuat.

### Section 3 : Account
Menampilkan card yang berisikan informasi account dan form pembuatan account pertama kali.
- Apabila belum ada, maka menampilkan form untuk membuat Account pertama kali. Dengan syarat bahwa .env sudah diatur dan API Key sudah dibuat
- Apabila sudah ada maka sistem menampilkan alert-success yang menyatakan bahwa akun sudah ada, atau sudah selesai di buat.
- Ketika tombol submit di tekan maka sistem akan menampilkan spiner pada tombol.
- Jika gagal maka sistem menampilkan alert-danger yang berisikan keterngan kesalahan.
- Jika proses simpan berhasil sistem akan mengganti block form dengan keterangan bahwa account telah dibuat.

### Section 4 : Readme
Menampilkan card yang berisikan isi dari readme.md
Menampilkan dalam 2 mode yang dapat diubah, dalam mode preview dan mode markdown

## Footer Copyright
Menampilkan `© 2026 RZF Medis Integrator`

Berikut ini workflow index.php yang perlu disesuaikan.
1. pada saat index.php dikunjungi, sistem akan memeriksa apakah file `.env` ada dan didalamnya sudah terdapat nilai yang mengatur parameter koneksi ke database.
2. Sistem memeriksa apakah database (sesuai .env) tersebut ada.
3. Jika salah satunya tidak memenuhi maka diasumsikan bahwa koneksi database belum sesuai.
4. Maka sistem akan menampilkan tombol Start Now pada section 1 jumbotron.
5. Hal ini bertujuan agar usert idak bingung, langkah-langkah nya harus berurutan.
6. Di waktu yang sama, section API Key dan Account menampilkan alert yang menyatakan bahwa database perlu diatur terlebih dulu.
7. Ketika user click Start Now maka sistem akan menampilkan modal yang berisikan form untuk mengatur .env
8. Jika user click submit maka tombol tersebut (yang ada pada modal) berubah menjadi spiner.
9. Di waktu yang sama sistem akan menuliskan parameter dari form ke .env dan membuatkan database sesuai schema.sql.
10. Selama proses masih berlangsung, maka button masih loading (spiner).
11. Jika gagal, hentikan spiner dan tampilkan keterangan kesalahan.
12. Jika berhasil sistem akan menutup modal, menampilkan sweet alert yang menyatakan bahwa proses berhasil.
13. Ketika Sweet alert ditutup, sistem akan melakukan reload.
14. Dalam hal ini anda boleh menggunakan Sweet alert dengan CDN