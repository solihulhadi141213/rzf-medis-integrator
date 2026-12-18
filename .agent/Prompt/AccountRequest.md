# AccountRequest
Merupakan fitur untuk mengelola data **Permintaan Akses Pengguna** pada tabel `account_request`.
Admin yang dapat mengakses halaman ini berwenang melakukan :
- Menerima atau menolak permintaan akses pengguna.
- Memeriksa apakah permintaan berasal dari pengguna yang sah.
- Apabila permintaan ditolak maka wajib menulis alasan penolakan.
- Jika akses diterima, sistem akan membuatkan password dengan karakter acak dari 6-20 karakter dan mengubahnya menjadi hash.
- Sistem memperbaharui data `account_request` dan menyalin informasi tersebut ke tabel `account`.
- Password untuk akun yang diterima akan dikirim melalui email.
- Data `account_request` pada akun yang sudah diterima tidak akan bisa diubah atau dihapus.
- Data `account_request` hanya bisa diubah atau dihapus jika belum diterima atau sudah ditolak.

## Instruksi Penting
Jujur, Tidak Mengira-ngira, Akurat, Presisi.

## Tahapan Pengembangan
Jika menemukan perubahan atau anda belum membacanya sama skelai pada beberap file ini maka baca ulang dan pelajari.
- `.agentrules` : sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- `DB/service_feature.json` : untuk memahami referensi ijin akses fitur.
- `.agent/Allergen.CodingRules.md`: untuk memahami aturan penulisan coding.
- `.agent/Allergen.CodingSkill.md`: untuk memahami kemampuan penulisan script yang benar.
- `DB/schema.sql` : untuk memahami struktur tabel pada database.

## Persiapan
- Pastikan fitur ditulis di `_Page/AccountRequest`
- Membuat halaman utama di `_Page/AccountRequest/AccountRequest.php` yang berisikan :
  - Tombol Export
  - Tombol Filter
  - Card Tabel Data `Permintaan Akses`
  - Pagging

- Membuat tampilan modal `_Page/AccountRequest/ModalAccountRequest.php` yang berisikan :
  - Form Filter
  - Detail `Permintaan Akses`
  - Edit `Permintaan Akses`
  - Terima/Tolak `Permintaan Akses`
  - Hapus `Permintaan Akses`
  - Export `Data Permintaan Akses` dari database ke excel

- Membuat script Jquery/Javascript `_Page\AccountRequest\AccountRequest.js` yang berfungsi :
  - Handdle tampilan tabel, filter dan pagging.
  - Handdle form Penerimaan/Penolakan permintaan akses dan submit data.
  - Handdle form edit data dan submit edit data.
  - Handdform delete dan submit delete.
  - Handdle notifikasi toast setiap proses berhasil.
  - Handdle Proses Export

- Membuat Script PHP untuk :
  - Menampilkan baris tabel data.
  - Proses submit Penerimaan/Penolakan permintaan akses, edit dan delete data.
  - Proses Export data ke excel
  
**Keamanan :**
- Lakukann sanitasi data baik pada saat select, insert, update.

**Style :**
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

**Validasi**
- Lakukan Validasi pada saat tambah atau edit `email` dan `kontak` tidak boleh duplikat.
- Lakukan validasi pada saat tambah atau edit untuk atribut `email` harus berbentuk email yang valid
- Lakukan validasi pada saat tambah atau edit untuk atribut `kontak` harus berbentuk nomor kontak yang valid

## Tabel Data
- Secara default, urutkan data berdasarkan ID primary key secara descanding.
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.
- Berikut ini kolom yang ditampilkan :
  - No    : Nomor Urut Data
  - Nama  : `nama`
  - Kontak: `kontak`
  - Email : `email`
  - status: `status`
  - Opsi  : Menampilkan Dropdown Detail, Edit, Hapus (Setiap opsi disertai icon bootstrap icon yang relevan)

## Penerimaan/Penolakan Permintaan Akses
Form Penerimaan/Penolakan Permintaan Akses terdiri dari beberapa segment.
- Informasi Permintaan Akses: Menampilkan parameter informasi permintaan
- Penolakan/Permintaan      : `status` (Select Option)
- Keterangan                : `keterangan` (textarea) muncul hanya jika status Ditolak

Apabila Ditolak
- Wajib mengisi keterangan
- Notifikasi penolakan akan dikirimkan melalui email (Lihat script `_Page\EmailGateway\ProsesKirim.php`)
- Redaksi Penolakan :
```
Kepada YTH {{nama}}
Mohon maaf, bahwa permintaan akses anda pada saat ini **DITOLAK**.
Alasan penolakan : {{keterangan}}
```
Apabila diterima :
- Sistem akan membuatkan password dari karakter acak terdiri dari huruf dan angka.
- Sistem mengubahnya menjadi hash
- Menyalin informasi dari tabel `account_request` ke `account` berikut password yang sudah diubah ke hash.
- Sistem mengirimkan informasi email dan password ke email
- Redaksi :
```
Kepada YTH {{nama}}
Pengajuan akses anda telah **DITERIMA**
Berikut ini rincian akses anda :
Email : {{alamat email}}
Password : {{password sebelum di hash}}
Setelah login pertama kali, silahkan ganti password anda dengan karakter yang mudah diingat.
```
## Edit Data
- Form Edit terdiri dari :
  - nik      : form input text
  - nama     : form input text
  - kontak   : form input text
  - email    : form input email
  - deskripsi: textarea

## Detail Data
- Menampilkan modal detail
- Menampilkan informasi `account_request` berdasarkan database lengkap dengan metadata

## Hapus Data
- Modal hapus data menampilkan detail informasi permintaan akses.
- Dibawahnya kemudian terdapat redaksi konfirmasi hapus 
- Redaksi konfirmasi hapus : "Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakun akan menghapus data ini"
- Redaksi konfirmasi hapus dibungkus oleh `alert-danger`.

## Export
- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel `account_request`.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan :
    - No        : Nomor Urut
    - NIK       : Nomor identitas NIK
    - Nama      : Nama orang yang mengajukan
    - Kontak    : Nomor kontak
    - Email     : Alamat email
    - Deskripsi : Gambaran dan tujuan permintaan akses
    - Status    : Status Diterima atau Ditolak
    - Keterangan: Keterangan penerimaan atau penolakan
## Keterangan
Jika ada yang tidak jelas, atau ada yang perlu dikonfirmasi silahkan ajukan pertanyaan!
