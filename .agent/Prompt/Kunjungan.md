# Kunjungan
Merupakan fitur untuk mengelola data kunjungan pasien pada tabel `encounter`.

## Deskripsi Umum
- Pada halaman utama kunjungan terdiri dari 2 section, yaitu "Data Kunjungan" dan "Detail Kunjungan"
- Kedua section ditampilkan secara dinamis oleh javascript.
- Section "Data Kunjungan" berfungsii menampilkan tombol export, filter, tambah kunjungan dan tabel data kunjungan.
- Section "Detail Kunjungan" berfungsi menampilkan informasi lengkap detail kunjungan, ditambah atribut dari tabel lain yang dibutuhkan.
- Secara **Default**, section "Detail Kunjungan" dalam kondisi hide. Akan ditampilkan jika user mengkonfirmasi ingin menampilkannya berdasarkan `encounterId`.
- Pada section "Detail Kunjungan" terdapat tombol kembali ke halaman data kunjungan, edit kunjungan, hapus kunjungan, card informasi lengkap detail kunjungan, riwayat pemeriksaan, riwayat tindakan, riwayat resep, penyerahan obat, riwayat transaksi dan lainnya.
- Untuk atribut lain, seperti riwayat pemeriksaan, tindakan, obat, transaksi dan lainnya, untuk sementara hanya tampilan statis.
- Judul, Breadcrumb dan tombol halaman tentunya akan berubah. 

## Tabel Yang Terlibat
- `patient`
- `encounter`
- `polyclinic`
- `inpatient_bed`
- `inpatient_class`
- `inpatient_room`
- `account`

## Referensi
Jika menemukan perubahan atau anda belum membacanya sama sekali pada beberap file ini maka baca ulang dan pelajari file berikut ini :
- `.agentrules` : sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- `DB/service_feature.json` : untuk memahami referensi ijin akses fitur.
- `.agent/Allergen.CodingRules.md`: untuk memahami aturan penulisan coding.
- `.agent/Allergen.CodingSkill.md`: untuk memahami kemampuan penulisan script yang benar.
- `DB/schema.sql` : untuk memahami struktur tabel pada database.

## Persiapan
- Pastikan fitur ditulis di `_Page/Kunjungan`
- Membuat halaman utama di `_Page/Kunjungan/Kunjungan.php` yang berisikan :
  - Tombol Export
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data `Master Kunjungan`
  - Pagging

- Membuat tampilan modal `_Page/Kunjungan/ModalKunjungan.php` yang berisikan :
  - Form Filter
  - Tambah `Master Kunjungan`
  - Detail `Master Kunjungan`
  - Edit/Ubah `Master Kunjungan`
  - Hapus `Master Kunjungan`
  - Export `Data Master Kunjungan`

- Membuat script Jquery/Javascript `_Page\Kunjungan\Kunjungan.js` yang berfungsi untuk handle proses berikut:
  - Handdle tampilan section data kunjungan dan detail kunjungan.
  - Handdle tampilan tabel, filter dan pagging.
  - Handdle generate Kode Kunjungan.
  - Handdle form tambah data dan submit data.
  - Handdle form edit data dan submit edit data.
  - Handdform delete dan submit delete.
  - Handdle notifikasi toast setiap proses berhasil.
  - Handdle Proses Export
  - Handdle select2 pencarian pasien dari database.
  - Handdle select option bertingkat untuk menampilkan kelas, ruangan dan tempat tidur.

- Membuat Script PHP untuk handle proses berikut:
  - Pencarian No RM
  - Pencarian Pencarian Kelas, Ruang dan tempat tidur
  - Menampilkan baris tabel data.
  - Proses submit tambah, edit dan delete data.
  - Proses Export data ke excel

## Style
- Form :
  - Gunakan style tampilan form yang berjajar secara vertikal.
  - Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

## Tabel Data
- Secara default, urutkan data berdasarkan ID primary key secara descanding.
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.
- Berikut ini kolom yang ditampilkan :
  - No           : Nomor Urut Data
  - No.RM        : `noMedicalRecord` (text dapat di click dan menampilkan detail pasien)
  - Nama Pasien  : `name`
  - Tanggal      : `registrationDatetime` (dd/mm/YYYY HH:ii T) menggunakan zona waktu lokal user
  - Tujuan       : `destination` (kode tujuan dan artinya)
  - Poliklinik   : `polyclinicId ` Menampilkan nama Poli
  - Kelas/Ruangan: `inpatientClassId`/`inpatientRoomId ` Menampilkan nama kelas dan ruangan
  - Asuransi     : `assuranceName`
  - Status       : `status` (Badge/Lbael status)
  - Opsi         : Menampilkan Dropdown Detail, Edit, Hapus

## Referensi Kode Tujuan Dan Artinya
- AMB   : Ambulatory (Kunjungan Rawat Jalan)
- IMP   : Inpatient Encounter (Kunjungan Rawat Inap)
- EMER  : Emergency (Kunjungan Gawat Darurat/IGD)
- OBSENC: Observation Encounter (Kunjungan Observasi)
- VR    : Virtual (Kunjungan Virtual atau Telemedicine)
- HH    : Home Health (Pelayanan Kesehatan di Rumah / Home Care)

## Tambah Data
Form tambah data pasien terdiri dari beberapa kelompok segment data
- Identitas Pasien
  - No.RM          : `patientId ` (Select2)
  - No.RM Ibu      : `motherMedicalRecord` (Select2) Default Disable, Apabila pasien bayi maka enable.
  - NIK            : `nik` (Input text, hanya bisa diisi angka) Jika pasien bayi maka NIK menggunakan NIK Ibu sesuai No RM yang dipilih.
  - ID IHS         : `satuSehatCode` (Input text + Cari IHS) Sertakan tombol Pencarian Dari resource SATUSEHAT berdasarkan NIK (Hanya jika Nik Sudah Diisi). Jika tidak ditemukan, atau ada maslah dari response, tampilkan keterangan dalam bentuk 'alert-danger' di bawah form.

- Identitas Pasien   
- Kode Kunjungan : `EncounterCode ` (Input Text, Tersedia tombol generate yang akan membuatkan UID kunjungan 20 digit)    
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