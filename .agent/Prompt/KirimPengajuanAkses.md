# Kirim Pengajuan Akses
Bertujuan untuk mengirimkan pengajuan akses dari user yang belum memiliki akses ke sistem.

## Tabel yang terlibat
- Baca struktur database `DB\schema.sql`
- Tabel yang digunakan adalah `account_request`

## Sekenario
- Pada halaman `Login.php` ketika user click pada tautan "Ajukan akses" maka sistem akan menampilkan modal yang berisikan form pengajuan akses.
- Form pengajuan akses berisikan form yang terdirii dari :
  - Nama Lengkap
  - NIK (Nomor KTP)
  - Nomor Kontak
  - Alamat Email
  - Tujuan Akses
  - Captcha
  - Keterangan yang menyatakan bahwa informasi akun akses akan dikirim melalui email.
  - Tombol Submit
- Ketika click submit, tombol berubah loading.
- Ketika proses submit sistem melakukan hal berikut :
  - Validasi captcha
  - Sanitasi data yang diterima
  - Validasi NIK tidak duplikat, memastikan NIK tidak terdaftar 2 kali.
  - Validasi alamat email pada tabel `account` dan `account_request`
  - Validasi mandatory
  - validasi jumlah dan tipe karakter.
  - Apabila semuanya valid maka sistem akan menyimpan data pada tabel `account_request`
- Apabila proses submit berhasil, sistem akan:
  - Mengembalikan tombol seperti semula. 
  - Reset form dan captcha.
  - Menutup Modal
  - Menampilkan notifikasi dalam bentuk toast yang menyatakan bahwa pengajuan akses berhasil dikirim.
- Apabila gagal maka tampilkan notifikasi, informasi penyebab kegagalan dalam bentuk alert-danger di bawah form / di atas tombol.

## Style Modal
- Tombol x untuk menutup modal di pojok kanan atas.
- Tombol Submit dan Close di kanan bawah.
- Menggunakan class `modal-lg`
- Tiru style tombol dan modal seperti pada `_Page\Allergen\ModalAllergen.php`

## Keterangan
- Apabila ada yang kurang jelas, silahkan tanyakan
- Apabila perlu melakukan instalasi dependensi, pustaka silahkan konfirmasi.
