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
- `encounter_performer`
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
  - Tambah `Master Pasien`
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

## Tabel Data Kunjungan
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

## Referensi Prioritas
- R : Routine (Prioritas Rutin/Biasa)
- UR: Urgent (Prioritas Mendesak)
- EM: Emergency (Prioritas Gawat Darurat)
- EL: Elective (Prioritas Terencana atau Elektif)

## Referensi Status Encounter
- planned         : Kunjungan telah direncanakan, tetapi pasien belum datang atau pelayanan belum dimulai.
- arrived         : Pasien telah tiba di fasilitas pelayanan kesehatan dan menunggu proses pelayanan.
- triaged         : Pasien telah melalui proses triase untuk menentukan tingkat kegawatan dan prioritas pelayanan.
- in-progress     : Kunjungan sedang berlangsung dan pasien sedang mendapatkan pelayanan kesehatan.
- onleave         : Kunjungan sedang dalam status jeda atau pasien sementara meninggalkan pelayanan, tetapi kunjungan belum selesai.
- finished        : Kunjungan telah selesai dan pelayanan kesehatan telah berakhir.
- cancelled       : Kunjungan yang sebelumnya direncanakan atau dijadwalkan telah dibatalkan sebelum pelayanan selesai.
- entered-in-error: Data kunjungan dibuat atau dimasukkan karena kesalahan dan dianggap tidak valid.
- unknown         : Status kunjungan tidak diketahui.
## Modal Tambah Kunjungan
Form tambah data kunjungan terdiri dari :
  - No.RM              : `patientId` (select2 dari tabel `patient`, memungkinkan user mencari berdasarkan No rm, nama atau nik. Ketika No.RM sudah dipilih, informasi detail pasien secara ringkas (No.RM, Nama, NIK, Kategori Pasien) muncul di bawah form. Terdapat tombol tambah pasien di sebelah form)
  - Kode Kunjungan     : `EncounterCode` (Input Text, Tersedia tombol generate yang akan membuatkan UID kunjungan 20 digit)
  - Tanggal Kunjungan  : `registrationDatetime` (Input Date, Default tanggal sekarang sesuai timezone lokal user)
  - Jam Kunjungan      : `registrationDatetime` (Input Time, Default Jam, Menit sekarang sesuai timezone lokal user)
  - Alasan Kunjungan   : `reasonForVisit` (Input Text)
  - Keluhan            : `chiefComplaint` (Input Text)
  - Prioritas          : `priority` (Select Option)
  - Tujuan             : `destination` (Select Option)
  - Poliklinik         : `polyclinicId` (Select Option)
  - Kelas Rawat        : `inpatientClassId` (Select Option)
  - Ruang Rawat        : `inpatientRoomId` (Select Option)
  - Tempat Tidur       : `inpatientBedId` (Select Option)
  - Asuransi           : `assurance` (checkbox)
  - Nama Asuransi      : `assuranceName` (select2, enable saat form Asuransi checked, Kosongkan jika uncheck, menampilkan data `assuranceName` secara DISTINCT dari tabel `encounter` jika tidak ditemukan user masih bisa input manual, Limit 10 infinity Scroll)
  - Nomor ASuransi     : `assuranceNumber` (Inpit Text, enable saat form Asuransi checked, Kosongkan jika uncheck)
  - Nama Kontak Darurat: `emergencyContactName` (Input Text)
  - No Kontak Darurat  : `emergencyContactPhone` (Input Text, hanya bisa diisi angka)
  - Status             : `status` (select option, secara default "arrived" Gunakan istilah singkat untuk label option.)
  - ID Encounter       : `satuSehatCode` (Input Text, Terdapat checkbox untuk kirim encounter ke resource SATUSEHAT. Jika di check maka form kosong dan disable. Apabila checkbox tersebut di check, maka ketika submit )

 ## Modal Tambah Pasien
 - Ketika menampilkan modal tambah kunjungan, terdapat tombol untuk tambah pasien.
 - Ketika click tambah pasien, akan menampilkan modal tambah pasien dilapisan berikutnya.
 - Modal Form tambah pasien mengikuti fitur `_Page\Pasien`
 - Ketika submit berhasil/selesai, modal tambah pasien hide, dan kembali focus pada modal tambah kunjungan.
## Modal Edit Kunjungan
- Form Edit tidak jauh berbeda dengan form tambah.
- Pertahankan tipe form
- Otomatis terisi sesuai record database

## Modal Detail Kunjungan
- Menampilkan modal detail, informasi ringkas kunjungan.
- Terdapat tombol selengkapnya untuk menampilkan section "Detail Kunjungan". Jika di click modal detail kunjungan hide.
- Menampilkan informasi kunjungan dalam 3 segment:
- Informasi Pasien
  - Kategori Pasien      : `isInfant`
  - No.RM                : `noMedicalRecord`
  - No.RM Ibu            : `motherMedicalRecord`
  - NIK                  : `nik`
  - Nama Pasien          : `name`
  - Gender               : `gender`
  - Tempat Lahir         : `birthPlace`
  - Tanggal Lahir        : `birthDate`
  - Usia Saat Pendaftaran: Hari jika usia < 1 Bulan, Bulan jika < 1 tahun
- Informasi Kunjungan       
  - No.Kunjungan       : `EncounterCode`
  - ID Encounter       : `satuSehatCode`
  - Tanggal/Jam Daftar : `registrationDatetime` (dd/mm/YYYY H:i T) Sesuai zona waktu pengguna
  - Keluhan Pasien     : `chiefComplaint`
  - Prioritas          : `priority`
  - Tujuan             : `destination`
  - Poliklinik         : `polyclinicId`
  - Kelas/Ruangan      : `inpatientClassId`/`inpatientRoomId ` Menampilkan nama kelas dan ruangan
  - Nama Asuransi      : `assuranceName` Hanya jika `assurance` true
  - No Asuransi        : `assuranceNumber` Hanya jika `assurance` true
  - Nama Kontak Darurat: `emergencyContactName`
  - No.Kontak Darurat  : `emergencyContactPhone`
  - Status             : `status`
- Metadata
  - Dibuat Oleh : Nama account berdasarkan `createBy`  
  - Dibuat Pada : `createAt` (dd/mm/YYYY H:i:s T) (Zona waktu menggunakan zona waktu lokal pengguna)
  - Diperbaharui Oleh : Nama account berdasarkan `updateBy` 
  - Diperbaharui Pada : `updateAt` (dd/mm/YYYY H:i:s T) (Zona waktu menggunakan zona waktu lokal pengguna)

## Hapus Data
- Modal hapus data menampilkan preview data kunjungan :
  - No.RM
  - No.Kunjungan
  - Kategori Pasien
  - Nama Pasien
  - Tanggal Kunjungan
  - Tujuan Kunjungan
  - Poliklinik
  - Kelas/Ruang Rawat
  - Status Kunjungan
- Dibawahnya kemudian terdapat redaksi konfirmasi hapus 
- Redaksi konfirmasi hapus : "Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini"
- Redaksi konfirmasi hapus dibungkus oleh `alert-warning` `text-center`.
- Proses hapus merupakan hapus secara hard delete database.

## Section Detail Kunjungan
Pada saat user memilih tombol selengkapnya pada "Modal Detail Kunjungan", maka sistem akan menampilkan section "Detail Kunjungan" dan menutup "Modal Detail Kunjungan" tersebut. Data/informasi yang ditampilkan di load menggunakan jquery sehingga mudah selanjutnya untuk dimanipulasi.
### Struktur Tampilan "Section Detail Kunjungan" 
Secara umum, "Section Detail Kunjungan" terdiri dari 3 bagian penting :
- Bagian atas yang berisikan Judul, Breadcrumb (Dashboard>Kunjungan>Detail Kunjungan), Tombol Kembali, Tombol Edit Kunjungan dan Tombol Hapus Kunjungan.
- Bagian Detail Kunjungan : Merupakan card yang dibungkus oleh grid col-md-8 menampilkan detail informasi kunjungan dan data performer secara lengkap.
- Bagian Atribut : Merupakan beberapa card yang dibungkus grid col-md-4 yang menampilkan atribut kunjungan.
Berikut ini uraian masing-masing bagian :
- Bagian Atas :
  - Judul
  - Breadcrumb
  - Tombol Kembali
  - Tombol Edit (Menampilkan modal edit)
  - Tombol Hapus (Menampilkan Modal Hapus) Setelah hapus berhasil, kembali ke data kunjungan
- Bagian Detail Kunjungan
  - menampilkan detail informasiu kunjungan secara lengkap
  - menampilkan tabel performer
- Bagian Atribut Pemeriksaan : Menampilkan informasi pemeriksaan (Saat ini kosongkan, buat card nya saja)
- Bagian Atribut Tindakan : Menampilkan informasi tindakan (Saat ini kosongkan, buat card nya saja)
- Bagian Atribut Obat : Menampilkan informasi obat (Saat ini kosongkan, buat card nya saja)
## Export
- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris.
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel `encounter`.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan sesuai dengan parameter yang ditampilkan pada "Detail Kunjungan"
- Terdapat redaksi dalam alert-warning "Semakin Besar Data, Maka Sistem Membutuhkan Waktu Lebih Lama"

## Keamanan
- Lakukann sanitasi data pada saat select, insert, update.
- Pada tampilan tabel Sensor 3-4 karakter di belakang di kolom NIK.

## Keterangan
Jika ada yang tidak jelas, atau ada yang perlu dikonfirmasi silahkan ajukan pertanyaan!