# Pasien
Merupakan fitur untuk mengelola data master **Pasien** pada tabel `patient`.

## Tabel Yang Terlibat
- `patient`
- `region_province`
- `region_city`
- `region_district`
- `region_village`
- `region_village`

## Referensi
Jika menemukan perubahan atau anda belum membacanya sama skelai pada beberap file ini maka baca ulang dan pelajari.
- `.agentrules` : sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- `DB/service_feature.json` : untuk memahami referensi ijin akses fitur.
- `.agent/Allergen.CodingRules.md`: untuk memahami aturan penulisan coding.
- `.agent/Allergen.CodingSkill.md`: untuk memahami kemampuan penulisan script yang benar.
- `DB/schema.sql` : untuk memahami struktur tabel pada database.


## Persiapan
- Pastikan fitur ditulis di `_Page/Pasien`
- Membuat halaman utama di `_Page/Pasien/Pasien.php` yang berisikan :
  - Tombol Export
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data `Master Pasien`
  - Pagging

- Membuat tampilan modal `_Page/Pasien/ModalPasien.php` yang berisikan :
  - Form Filter
  - Tambah `Master Pasien`
  - Detail `Master Pasien`
  - Edit/Ubah `Master Pasien`
  - Hapus `Master Pasien`
  - Export `Data Master Pasien`
  - Import `Data Pasien` dari excel ke database.

- Membuat script Jquery/Javascript `_Page\Pasien\Pasien.js` yang berfungsi untuk handle proses berikut:
  - Handdle tampilan tabel, filter dan pagging.
  - Handdle generate No.RM
  - Handdle pencarian id patient dari resource SATUSEHAT berdasarkan NIK
  - Handdle form tambah data dan submit data.
  - Handdle form edit data dan submit edit data.
  - Handdform delete dan submit delete.
  - Handdle notifikasi toast setiap proses berhasil.
  - Handdle Proses Export
  - Handdle Proses Import
  - Handdle select2 pencarian Provinsi, Kabupaten/Kota, Kecamatan dan Desa
  - Handdle select2 pencarian No RM Ibu

- Membuat Script PHP untuk handle proses berikut:
  - Pencarian No RM Ibu
  - Pencarian Pencarian Wilayah Bertingkat
  - Pencarian id patient (satuSehatCode) dari resource SATUSEHAT berdasarkan NIK
  - Menampilkan baris tabel data.
  - Proses submit tambah, edit dan delete data.
  - Proses Export data ke excel
  - Proses Import Data dari Excel Ke database

## Style
- Form :
  - Gunakan style tampilan form yang berjajar secara vertikal.
  - Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

## Validasi
- Validasi Data Duplikat :
  - `noMedicalRecord` 
  - `satuSehatCode`
  - `email`
  - `phone`
  - `nik`
  - `photo` (untuk antisipasi jika nama file sama)

- Lakukan validasi tipe data :
  - `nik`       : Hanya boleh Angka
  - `postalCode`: Hanya Boleh Angka
  - `phone`     : Hanya Boleh Angka
  - `kkNumber`  : Hanya Boleh Angka
  - `email`     : Format Email

## Tabel Data
- Secara default, urutkan data berdasarkan ID primary key secara descanding.
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.
- Berikut ini kolom yang ditampilkan :
  - No           : Nomor Urut Data
  - No.RM        : `noMedicalRecord` (text dapat di click dan menampilkan detail pasien)
  - Nama Pasien  : `name`
  - Jenis Kelamin: `gender` (Label, badge, Male/Female ATAU L/P)
  - Usia         : `birthDate` (Jika < 1 bulan maka hitung Hari, Jika Kurang Dari 1 Tahun maka hitung Bulan)
  - NIK/KTP      : `nik`
  - IHS          : `satuSehatCode` (text dapat di click dan menampilkan detail IHS dari satu sehat)
  - Bayi         : `isInfant` (Neonatal | Non-Bayi)
  - Status       : `medicalRecordStatus` tampilkan dalam label/badge
  - Opsi         : Menampilkan Dropdown Detail, Edit, Hapus, Riwayat Kunjungan, IHS pasien (Setiap opsi disertai icon bootstrap icon yang relevan)
Pada dropdown opsi, kelompok Detail, Edit dan Hapus dipisahkan dengan Riwayat Kunjungan dan IHS Pasien dengan tag `<hr>`.
- Ketika click Riwayat Kunjungan, sistem menampilkan modal (modal-lg) yang berisi riwayat kunjungan pasien (dari tabel `encounter`).
- Ketika click Detail IHS akan menampilkan modal detail IHS pasien berdasarkan `satuSehatCode` dari resource SATUSEHAT.

## Tambah Data
Form tambah data pasien terdiri dari beberapa kelompok segment data
- Master Rekam Medis
  - Kategori Pasien: `isInfant` (Select Option : Bukan Bayi (Default) | Bayi)
  - No.RM          : `noMedicalRecord ` (Input Text) Sertakan tombol generate No.RM
  - No.RM Ibu      : `motherMedicalRecord` (Select2) Default Disable, Apabila pasien bayi maka enable.
  - NIK            : `nik` (Input text, hanya bisa diisi angka) Jika pasien bayi maka NIK menggunakan NIK Ibu sesuai No RM yang dipilih.
  - ID IHS         : `satuSehatCode` (Input text + Cari IHS) Sertakan tombol Pencarian Dari resource SATUSEHAT berdasarkan NIK (Hanya jika Nik Sudah Diisi). Jika tidak ditemukan, atau ada maslah dari response, tampilkan keterangan dalam bentuk 'alert-danger' di bawah form.

- Identitas Pasien       
  - Nama Lengkap       : `name` (Input Text)
  - Email              : `email` (Input Email)
  - No.Kontak          : `phone` (Input Text, hanya boleh angka)
  - Gender             : `gender` (Select Option)
  - Tempat Lahir       : `birthPlace` (Input Text)
  - Tanggal Lahir      : `birthDate` (Input date)
  - Agama              : `religion` (Select Option)
  - Status Pernikahan  : `martialStatus` (Select Option)
  - Pendidikan Terakhir: `lastEducation` (Select Option)
  - Pekerjaan          : `occupation` (Select Option)
  - Bahasa             : `language` (Select2) (Menampilkan data `language` secara DISTINCT, Limit 10 terbaru, Input manual, Infinity Scroll)
  - Etnis/Suku Bangasa : `ethnic` (Select2) (Menampilkan data `language` secara DISTINCT, Limit 10 terbaru, Input manual, Infinity Scroll)
  - Status Warga Negara : `citizenshipStatus` (Select Option)

- Alamat
  Untuk provinsi, kabupaten, kecamatan dan desa, ditampilkan dengan select option secara bertingkat    
  - Provinsi      : `provinceId` (Select)
  - Kab/Kota      : `cityId` (Select)
  - Kecamatan     : `districtId` (Select)
  - Desa/Kelurahan: `villageId` (Select)
  - RT            : `rt` (Input text)
  - RW            : `rw` (Input text)
  - Kode Pos      : `varchar` (Input text)
  - Alamat        : `address` (Input text) (Informasi alamat selengkapnya, nomor rumah, gang atau lantai)

- Status Rekam Medis
  - Status                : `medicalRecordStatus` (Select Option)
  - No.RM Lama            : `oldMedicalRecord` (Select2, pencarian dari database, infinity scroll, limit 10/page)
  - No.Kartu Keluarga (KK): `kkNumber` (Input text)
  - Nama Kepala Keluarga  : `kkName` (Input text)

- Lampiran
  - Foto Pasien : `photo` (Input File) validasi maksimal 2 mb, tipe file jpg, png, gif, webp

## Edit Data
- Form Edit tidak jauh berbeda dengan form tambah.
- Pertahankan tipe form
- Otomatis terisi sesuai record database

## Detail Data
- Menampilkan modal detail
- Menampilkan informasi pasien dalam beberapa segment:
- Master Rekam Medis
  - Kategori Pasien: `isInfant`
  - No.RM          : `noMedicalRecord `
  - No.RM Ibu      : `motherMedicalRecord`
  - NIK            : `nik`
  - ID IHS         : `satuSehatCode`
- Identitas Pasien       
  - Nama Lengkap       : `name`
  - Email              : `email`
  - No.Kontak          : `phone`
  - Gender             : `gender`
  - Tempat Lahir       : `birthPlace`
  - Tanggal Lahir      : `birthDate`
  - Agama              : `religion`
  - Status Pernikahan  : `martialStatus`
  - Pendidikan Terakhir: `lastEducation`
  - Pekerjaan          : `occupation`
  - Bahasa             : `language`
  - Etnis/Suku Bangasa : `ethnic`
  - Status Warga Negara : `citizenshipStatus`
- Alamat
  - Provinsi      : `provinceId`
  - Kab/Kota      : `cityId`
  - Kecamatan     : `districtId`
  - Desa/Kelurahan: `villageId`
  - RT/RW           : `rt`/`rw` 
  - Kode Pos      : `varchar`
  - Alamat        : `address`

- Status Rekam Medis
  - Status                : `medicalRecordStatus`
  - No.RM Lama            : `oldMedicalRecord`
  - No.Kartu Keluarga (KK): `kkNumber`
  - Nama Kepala Keluarga  : `kkName`

- Lampiran
  - Foto Pasien : `photo` Jika ada maka akan menampilkan URL pada tag `<a>Lihat Foto</a>` dengan target blank untuk menampilkan tab baru. Foto ditampilkan menggunakan `_Proxy\ImageProxy\PatientImage.php`

- Metadata
  - Dibuat Oleh : Nama account berdasarkan `createBy`  
  - Dibuat Pada : `createAt` (dd/mm/YYYY H:i:s T) (Zona waktu menggunakan zona waktu lokal pengguna)
  - Diperbaharui Oleh : Nama account berdasarkan `updateBy` 
  - Diperbaharui Pada : `updateAt` (dd/mm/YYYY H:i:s T) (Zona waktu menggunakan zona waktu lokal pengguna)

## Hapus Data
- Modal hapus data menampilkan detail informasi pasien :
  - No.RM
  - Kategori pasien
  - Nama Pasien
  - Gender
  - Tempat Lahir
  - Tanggal Lahir
  - Usia
  - Status RM
- Dibawahnya kemudian terdapat redaksi konfirmasi hapus 
- Redaksi konfirmasi hapus : "Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini"
- Redaksi konfirmasi hapus dibungkus oleh `alert-warning` `text-center`.

## Export/Import
- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris.
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel `patient`.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan :
    - No
    - No.RM
    - Kategori
    - Nama Pasien
    - Gender
    - Status RM
    - Dibuat Oleh
    - Dibuat Pada
- Terdapat redaksi dalam alert-warning "Semakin Besar Data, Maka Sistem Membutuhkan Waktu Lebih Lama"

## Keamanan
- Lakukann sanitasi data pada saat select, insert, update.
- Pada tampilan tabel Sensor 3-4 karakter di belakang di kolom NIK.

## Keterangan
Jika ada yang tidak jelas, atau ada yang perlu dikonfirmasi silahkan ajukan pertanyaan!

# Pebaikan
## Modal Form Tambah Pasien
- Pada form bahasa, select2 tetap memungkinkan untuk input manual jika data tidak ditemukan.
- Pada Form Etnis/Suku bangsa, select2 tetap memungkinkan untuk input manual ketika data tidak ditemukan.

## Proses Export Pasien
Tambahkan beberapa atribut/kolom berikut :
- ID IHS Pasien
- Email
- Kontak
- Tempat Lahir
- Tanggal Lahir
- NIK
- Agama
- Status Pernikahan
- Pendidikan Terakhir
- Pekerjaan
- Bahasa
- Etnik/Suku Bangsa
- Warga Negara
- Provinsi
- Kab/Kota
- Kecamatan
- Desa
- RT
- RW
- Kode Pos
- Alamat Lengkap
- RM Lama
- RM Ibu
- No.KK
- Kepala Keluarga
- Dibuat Oleh
- Dibuat Pada
- Diperbaharui Oleh
- Diperbaharui Pada

## Ijin Akses
Saya telah memperbaharui `DB\service_feature.json` dan terapkan ijin akses pada setiap sub fitur :
- Export Data Pasien
- Import data pasien
- Riwayat Kunjungan pasien




