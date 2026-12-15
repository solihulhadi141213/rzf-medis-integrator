# Buat sebuah Fitur Dengan Ketentuan Sebagai Berikut

## Nama & Penjelasan Fitur
Nama Fiturnya adalah **Wilayah**
Merupakan fitur untuk mengelola data `Referensi Wilayah` pengguna pada tabel `region_province`, `region_city`, `region_district` dan `region_village`.

## Instruksi Penting
Jujur, Tidak Mengira-ngira, Akurat, Presisi.
Malu bertanya sesat dijalan.

## Tahapan Pengembangan
Pelajari file berikut hanya jika ada perubahan.
- Pelajari `.agentrules` sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- Pelajari `DB/service_feature.json` untuk memahami referensi ijin akses fitur.
- Pelajari `.agent/Allergen.CodingRules.md` untuk memahami aturan penulisan coding.
- Pelajari `.agent/Allergen.CodingSkill.md` untuk memahami kemampuan penulisan script yang benar.
- Palajari `DB/schema.sql` untuk memahami struktur tabel `region_province`, `region_city`, `region_district`, `region_village` pada database.

## Persiapan
- Base URL fitur :`index.php?Page=Wilayah`
- Tulis index fitur pada :
  - `_partial/RoutingPage.php`
  -` _partial/RoutingJs.php`
  - `_partial/Modal.php`
- Pastikan fitur ditulis di `_Page/Wilayah`
- Membuat halaman utama fitur `_Page/Wilayah/Wilayah.php` yang berisikan :
  - Title/Judul Halaman `Referensi Wilayah`
  - Breadcrumb `Referensi > Wilayah`
  - Tombol Dropdown `Export/Import` (Export dan Import)
  - Tombol Cari : Untuk mencari nama wilayah baik Provinsi, Kabupaten/kota, kecamatan atau Desa secara global.
  - Tabs/Navigasi (Provinsi, Kabupaten/Kota, Kecamatan, Desa/Kelurahan)
  - Card Tabel Full Berisikan data wilayah berdasarkan tab yang dipilih.
  - card Tabel akan berganti-ganti sesuai segment data yang dipilih.
- Membuat tampilan modal `_Page/Wilayah/ModalWilayah.php` yang berisikan :
  - Form Pencarian
  - Tambah `Data Wilayah` baik untuk tingkat provinsi, kabupaten, kecamatan atau desa.
  - Detail `Data Wilayah` : Menampilkan detail informasi `Wilayah`.
  - Edit/Ubah `Data Wilayah`
  - Hapus `Data Wilayah` 
- Membuat script Jquery/Javascript `_Page/Wilayah/Wilayah.js` yang berfungsi :
  - Handdle tampilan tabel dan filter.
  - Handdle form tambah data dan submit data.
  - Handdle form edit data dan submit edit data.
  - Handdform delete dan submit delete.
  - Handdle notifikasi toast setiap proses berhasil.
- Membuat Script PHP untuk : 
  - Menampilkan baris tabel data.
  - Proses submit tambah, edit dan delete data.

**Keamanan :**
- Lakukann sanitasi data baik pada saat select, insert, update.

**Style :**
- **Form :** Gunakan style tampilan form yang berjajar secara vertikal.
- **Card Tabel Data :** Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

## Lanjutan

**Halaman Utama Fitur Wilayah**
- Secara default, data diurutkan berdasarkan Nama wilayah A to Z secara Ascending. 
- Sehingga data yang ditampilkan secara default dari data dengan nama wilayah alfabet A-Z.
- Tabs/Navigasi (Provinsi, Kabupaten/Kota, Kecamatan, Desa/Kelurahan) tidak bisa di click ke depan, misalnya :
  - Pada saat berada di data provinsi maka Kabupaten, Kecamatan dan Desa tidak bisa di click.
  - Pada saat berada di data Kabupaten, bisa kembali ke Provinsi tapi tidak bisa kembali ke kecamatan dan desa.
  - pada saat berada di kecamatan, bisa kembali ke kabupaten dan provinsi, tapi tidak bisa ke Desa
  - Pada saat berada di desa, bisa kembali ke manapun.
- Tabs/Navigasi hanya bisa maju berdasarkan tingkat yang dipilih:
  - Secara default, Tab Provinsi Terpilih sejak awal
  - Tab Kabupaten/Kota hanya akan tampil jika Salah satu data Provinsi Dipilih.
  - Tab Kecamatan hanya akan tampil jika salah satu data Kabupaten/Kota Dipilih.
  - Tab Desa hanya akan tampil jika salah satu data Kecamatan Dipilih.
- Masing-masing segment wilayah terdapat tombol tambah, untuk menambah data sesuai tingkat wilayah yang terpilih.
- Masing-masing data wilayah, pada tingkat apapun terdapat option dropdown untuk Detail, Edit dan Hapus.

**Export & Import**
Baik export maupun import, menggunakan data tingkat terendah (`region_village`) sebagai acuan.

**Proses Export**
- Ketika user click dropdown Export/Import  terdapat 2 pilihan, yaitu Export dan Import.
- Jika memilih Export, sistem menampilkan modal export yang memberikan informasi jumlah baris data `region_village`.
- Sistem akan melakukan export data ke dalam format excel menggunakan pustaka PHPoffice.
- Kolom data yang ditampilkan terdiri dari : No, Provinsi, BPS Provinsi, Kabupaten, BPS Kabupaten, Kecamatan, BPS Kecamatan, Desa, BPS Desa.

**Proses Import** 
- Sistem menyediakan template data excel yang akan menjadi standar export.
- Template kolom excel terdiri dari : No, Provinsi, BPS Provinsi, Kabupaten, BPS Kabupaten, Kecamatan, BPS Kecamatan, Desa, BPS Desa.
- Sistem menampilkan redaksi tata cara melakukan import.
- Terdapat form input file menggunakan DROPZONE.
- Ketika proses submit, sistem menampilkan notifikasi list (scrollable) baris data yang berhasil diinput ke database dan yang gagal.
- Beri tahu user informasi penyebab kegagalannya.

**Tambah Data Manual**
- Masing-masing segment wilayah, memiliiki tombol tambah dan form modal tambahnya masing-masing.
- Pada form tambah provinsi tersedia form untuk input nama provinsi dan kode BPS.
- Pada tingkat Kabupaten/Kota tersedia informasi Nama Provinsi, Form Nama Kabupaten/Kota dan Kode BPS Nya.
- pada tingkat Kecamatan Tersedia informasi Provinsi, Kabupaten/Kota, Form Nama Kecamatan dan Kode BPS.
- Pada tingkat desa terdapat informasi provinsi, kabupaten, kecamatan dan form input nama desa dan kode BPS nya.

**Edit Manual**
- Masing-masing segment memiliki form edit
- Bisa melakukan edit nama wilayah dan kode BPS nya.
- User tidak bisa memindahkan wilayah dari provinsi satu ke provinsi lainnya.
- Begitu juga dengan kabupaten, kecamatan.

**Hapus Data**
- Jiika menghapus provinsi maka kabupaten, kecamatan dan desa akan ikut terhapus.
- Jika menghapus kabupaten maka kecamatan dan desa akan ikut terhapus.
- jika menghapus kecamatan maka desa akan ikut terhapus

**Detail Data**
- Detail data provinsi menampilkan ID Provinsi, nama provinsi dan Kode BPS
- Detail Kabupaten/Kota menampilkan Nama provinsi, Kode BPS Provinsi, Nama Kabupaten dan Kode BPS Kabupaten.
- Begitu selanjutnya hingga tingkat desa.

**Pencarian Global**
- Tombol pencarian berada di bagian awal/atas halaman.
- Ketika di click akan menampilkan modal (modal-lg) yang menampilkan form pencarian, tombol cari dan box list group hasil pencarian.
- User mengetikan nama wilayah apapun pada form pencarian kemudian submit.
- Sistem melakukan pencarian data pada semua tingkat wilayah berdasarkan nama wilayah ataupun kode BPS nya.
- Sistem menampilkan list hasil pencarian berikut informasi Tingkat Wilayah, nama wilayah dan kode BPS nya.
- Terdapat dropdown option yang menampilkan detail, edit dan Hapus.
