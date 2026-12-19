# Reset password
Fitur yang berfungsi ketika user lupa password.

# Desain Ui
Desain ui untuk halaman `ResetPassword.php` dapat dilihat di `.agent\reset-password.png`

# Tabel Yang Terlibat
- `account_reset_password`
- `account`
# Cara Kerja
- Pada halaman login, user click "Lupa Password"
- Sistem menampilkan modal berisikan form untuk mengisi Email dan Captcha.
- User mengisi email dan captcha.
- User click reset password (Submit)
- Sistem melakukan validasi :
  - Sanitasi input yang diterima dari form.
  - Validasi captcha
  - Validasi apakah email terdaftar pada tabel `account`
  - Validasi apakah sudah memiliki data pada tabel `account_reset_password` yang belum expired dan belum memiliki `usedAt`.
- Jika valid, sistem akan membuatkan data pada tabel `account_reset_password`
- Melakukan generate `resetToken` dalam bentuk karakter acak 16 digit.
- Menghitung `expiredAt` 24 jam setelah data dibuat.
- Mengirimkan pesan ke email pengguna (email ada pada tabel `account`)
- Tutup modal
- Sistem memberitahu bahwa tautan untuk reset password telah dikirim melalui email dalam bentuk sweet alert.
- Email berisikan :
```
Kepada YTH : {{nama user}}
Anda telah meminta melakukan reset password. Abaikan pesan ini jika anda tidak merasa memintanya.
Berikut ini adalah tautan untuk melkukan reset password : base_url/ResetPassword.php?token={{resetToken}}
```
- Halaman `ResetPassword.php` melakukan validasi :
  - Validasi nilai `token` apakah ada pada tabel.
  - Validasi nilai `token` apakah masih berlaku
  - Validasi nilai `token` apakah sudah digunakan.
- Jika valid maka tampilkan form reset password :
  - Masukan Password Baru
  - Masukan ulang password Baru
  - Tombol Reset
- User akan submit.
- Sistem akan melakukan validasi :
  - Validasi nilai `token` apakah ada pada tabel.
  - Validasi nilai `token` apakah masih berlaku
  - Validasi nilai `token` apakah sudah digunakan.
  - Validasi password apakah sesuai ketentuan 6 - 20 karakter
  - Ubah password ke hash
  - Simpan password baru sesuai `accountId`
- Submit berhasil, user akan diarahkan (redirect) kembali ke halaman login

# Aturan Ui
- Ubah tombol submit menjadi spiner loading saat submit.
- Setelah selesai kembalikan tombol.
- Tampilkan pesan kesalahan dalam bentuk alert-warning atau alert-danger.

# Apa yang harus dilakukan :
- Perbaharui `Login.php` agar dapat menampilkan modal form reset password
- Buat halaman `ResetPassword.php` yang berfungsi melakukan validasi token dan menampilkan form password baru.
- Buat CSS tampilan `assets\css\reset_password.css` untuk kostumasi tampilan.
- Buat script Javascript `assets\js\reset-password.js` untuk handdle proses reset.
- Buat script PHP `_Page\ResetPassword\ProsesKirimTautan.php` untuk mengirimkan tautan reset password
- Buat script PHp `_Page\ResetPassword\ProsesResetPassword.php` untuk mengubah password.

# Keterangan
- Apabila anda menemukan ide untuk menambah validasi, atau proses keamanan lain maka konfirmasi.
- Apabila ada informasi yang kurang jelas, maka tanyakan. 
- Apabila ada dependensi yang perlu diinstal maka konfirmasi dulu.