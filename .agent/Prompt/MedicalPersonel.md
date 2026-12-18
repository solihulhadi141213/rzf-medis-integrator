# Medical Personel
Merupakan fitur untuk mengelola data master **Tenaga Medis** pada tabel `medical_personel`.

## Instruksi Penting
Jujur, Tidak Mengira-ngira, Akurat, Presisi.

## Tahapan Pengembangan
Referensi Yang diperlukan
- `.agentrules`                   : sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- `DB/service_feature.json`       : untuk memahami referensi ijin akses fitur.
- `.agent/Allergen.CodingRules.md`: untuk memahami aturan penulisan coding.
- `.agent/Allergen.CodingSkill.md`: untuk memahami kemampuan penulisan script yang benar.
- `DB/schema.sql`                 : untuk memahami struktur tabel pada database.

## Persiapan
- Pastikan fitur ditulis di `_Page/MedicalPersonel`
- Membuat halaman utama di `_Page/MedicalPersonel/MedicalPersonel.php` yang berisikan :
  - Tombol Export
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data `Master Tenaga Medis`
  - Pagging

- Membuat tampilan modal `_Page/MedicalPersonel/ModalMedicalPersonel.php` yang berisikan :
  - Form Filter
  - Tambah `Master Tenaga Medis`
  - Detail `Master Tenaga Medis`
  - Edit/Ubah `Master Tenaga Medis`
  - Hapus `Master Tenaga Medis`
  - Export `Data Tenaga Medis` dari database ke file excel

- Membuat script Jquery/Javascript `_Page\MedicalPersonel\MedicalPersonel.js` yang berfungsi :
  - Handdle tampilan tabel, filter dan pagging.
  - Handdle form tambah data dan submit data.
  - Handdle form edit data dan submit edit data.
  - Handdform delete dan submit delete.
  - Handdle notifikasi toast setiap proses berhasil.
  - Handdle Proses Export
  - Handdle Proses Pencarian id practitioner dari satusehat berdasarkan NIK
  - Handdle Form select option dinamis untuk pengisian alaman berdasarkan data `wilayah`

- Membuat Script PHP untuk :
  - Menampilkan baris tabel data.
  - Proses submit tambah, edit dan delete data.
  - Proses Export data ke excel
  - Proses pencarian data id practitioner dari satusehat berdasarkan NIK
  - List wilayah bertingkat.

**Keamanan :**
- Lakukann sanitasi data baik pada saat select, insert, update.

**Style :**
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

**Validasi**
- Lakukan Validasi duplikat pada atribut berikut :
  - `medicalPersonelCode`
  - `id_practitioner`
  - `nik`
  - `email` 
  - `phone`

- Lakukan validasi tipe data dan panjang karakter sesuai struktur database.

## Tabel Data
- Secara default, urutkan data berdasarkan ID primary key secara descanding.
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.
- Berikut ini kolom yang ditampilkan :
  - No               : Nomor Urut Data
  - kategori Praktisi: `medicalPersonelCategory`
  - Nama Praktisi    : `name`
  - NIK              : `nik`
  - Jenis Kelamin    : `gender`
  - ID Practitioner  : `id_practitioner`
  - Opsi             : Menampilkan Dropdown Detail, Edit, Hapus (Setiap opsi disertai icon bootstrap icon yang relevan)

## Tambah Data
Form tambah data terdiri dari beberapa form diantaranya:
- Kategori Praktisi  : `medicalPersonelCategory` (Select Option Sesuai Enum)
- Nama Praktisi      : `name` (Input Text)
- NIK                : `nik` (Input Text)
- ID Praktisi        : `id_practitioner` (Input Text + Tombol Pencarian untuk mencari data id_practitioner danri satusehat)
- Jenis Kelamin      : `gender` (Select Optin Sesuai Enum)
- Alamat Email       : `email` (Input type email)
- No.Kontak          : `phone` (Input text, validasi hanya boleh angka)
- Status Warga Negara: `citizenshipStatus` (Radio Button, Default WNI)
- Almaat/Domisili : 
  Form kabupaten berubah reaktif sesuai perubahan provinsi, Kecamatan sesuai kabupaten/kota dan desa sesuai kecamatan.
    - Provinsi           : `provinceId` (Select Option dari tabel `region_province`)
    - Kabupaten/Kota     : `cityId ` (Select Option dari tabel `region_city` sesuai `region_province`)
    - Kecamatan          : `districtId ` (Select Option dari tabel `region_district` sesuai `region_city`)
    - Desa/Kelurahan     : `villageId` (Select Option dari tabel `region_village` sesuai `region_district`)
    - Kode Pos           : `postalCode` (Input text, validasi hanya boleh angka)
    - Alamat Selengkapnya: `address` (Textarea)
- Foto Praktisi      : `photo` (Input type File, validasi maksimal 5 mb, format jpg, png, gif, svg, webp)
- - Status           : `status` Otomatis terisi 1
## Edit Data
- Form Edit tidak jauh berbeda dengan form tambah.

## Upload Foto
- File foto akan di rename menggunakan randomestring sebanyak 16 karakter + extensi.
- Disimpan di directory `Storage\Img\MedicalPersonel`
- Apabila file foto disertakan pada form edit maka foto lama dihapus.
## Detail Data

- Menampilkan modal detail
- Menampilkan informasi `medical_personel` berdasarkan database lengkap dengan metadata

## Hapus Data
- Modal hapus data menampilkan detail informasi master **Praktisi Kesehatan**.
- Dibawahnya kemudian terdapat redaksi konfirmasi hapus 
- Redaksi konfirmasi hapus : "Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakun akan menghapus data ini"
- Redaksi konfirmasi hapus dibungkus oleh `alert-danger`.

## Export
- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel `medical_personel`.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan :
- No  : Nomor Urut
- Kategori Praktisi  : `medicalPersonelCategory`
- Nama Praktisi      : `name`
- NIK                : `nik
- ID Praktisi        : `id_practitioner`
- Jenis Kelamin      : `gender`
- Alamat Email       : `email`
- No.Kontak          : `phone`
- Status Warga Negara: `citizenshipStatus`
- Provinsi           : Menampilkan Nama Provinsi berdasarkan `provinceId`
- Kabupaten/Kota     : Menampilkan Nama Kabupaten Kota berdasarkan `cityId `
- Kecamatan          : Menampilkan Nama Kecamatan berdasarkan `districtId `
- Desa/Kelurahan     : Menampilkan Nama Desa/Kelurahan berdasarkan `villageId`
- Kode Pos           : `postalCode`
- Alamat Selengkapnya: `address`
- Status           : `status` (Active/Inactive)
## Keterangan
Jika ada yang tidak jelas, atau ada yang perlu dikonfirmasi silahkan ajukan pertanyaan!
