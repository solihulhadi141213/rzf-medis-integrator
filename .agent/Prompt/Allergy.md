# Allergy
Merupakan fitur untuk mengelola data rekam medis riwayat **Allergy** pasien pada tabel `allergy`.

## Instruksi Penting
Jujur, Tidak Mengira-ngira, Akurat, Presisi.

## Tahapan Pengembangan
Referensi Yang diperlukan
- `.agentrules`                   : sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- `DB/service_feature.json`       : untuk memahami referensi ijin akses fitur.
- `.agent/Allergen.CodingRules.md`: untuk memahami aturan penulisan coding.
- `.agent/Allergen.CodingSkill.md`: untuk memahami kemampuan penulisan script yang benar.
- `DB/schema.sql`                 : untuk memahami struktur tabel pada database.

## Ijin Akses
Ijin Akses fitur ini menggunakan `feature_category: Allergy` sesuai yang tertulis pada `DB/service_feature.json`

## Persiapan
- Pastikan fitur ditulis di `_Page/AllergyIntoleranceResume`
- Membuat halaman utama di `_Page/AllergyIntoleranceResume/AllergyIntoleranceResume.php` yang berisikan :
  - Tombol Export
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data Allergy 
  - Pagging

- Membuat tampilan modal `_Page/AllergyIntoleranceResume/ModalAllergyIntoleranceResume.php` yang berisikan :
  - Modal Form Export
  - Modal Form Filter
  - Modal Tambah
  - Modal Detail
  - Modal Edit
  - Modal Hapus (Hard)
  - Modal Export dari database ke file excel

- Membuat script Jquery/Javascript `_Page\AllergyIntoleranceResume\AllergyIntoleranceResume.js` yang berfungsi :
  - Handdle tampilan tabel, filter dan pagging.
  - Handle tampilan detail.
  - Handdle form tambah data dan submit data.
  - Handdle tampilan form select2 dari tabel `allergen`
  - Handdle form edit data dan submit edit data.
  - Handdform delete dan submit delete.
  - Handdle notifikasi toast setiap proses berhasil.
  - Handdle Form Export dan Proses Export.

- Membuat Script PHP untuk :
  - Menampilkan baris tabel data.
  - Menampilkan detail, form edit dan konfirmasi hapus.
  - Proses submit tambah, edit dan delete (soft dan Hard) data.
  - Proses Export data ke excel.
  - Proses pencarian data dari tabel `allergen`.

## Keamanan
- Lakukann sanitasi data baik pada saat select, insert, update.

## Style
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

## Validasi
- Pastikan `allergenCode` tidak terinput dua kali untuk `patientId` dan `encounterId` yang sama.
- Lakukan validasi tipe data dan panjang karakter sesuai struktur database.

## Tabel Yang Terlibat
- `allergy`
- `allergen`
- `patient`
- `encounter`
- `medical_personel`
- `account`

## Tabel Data
- Secara default, urutkan data berdasarkan ID primary key secara descanding.
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.
- Berikut ini kolom yang ditampilkan :
  - No           : Nomor Urut Data
  - No.RM        : `noMedicalRecord`
  - Nama Pasien  : `name` dari tabel `patient`
  - Tgl Kunjungan: `registrationDatetime` dari tabel `encounter`
  - Dokter       : `name ` dari tabel `medical_personel`
  - Kategori     : `allergenCategory`
  - Allergen     : `allergenName`
  - Klinis       : `clinicalStatus`
  - Verifikasi   : `verificationStatus`
  - ID Allergy   : `satuSehatCode`
  - Opsi         : Menampilkan Dropdown Detail, Edit, Hapus.
- Panjang karakter yang ditampilkan maksimal 20 karakter, jika lebih maka potong dan tambahkan titik tiga (...) dan tampilkan record lengkapnya pada atribut title.

## Tambah Data
Form tambah data terdiri dari beberapa form diantaranya:
| Label | name | Type | Keterangan |
|---------|---------|---------|---------|
| patientId | `patientId`  | Input Hide | Terisi jika user sudah memilih No.RM pasien |
| No.RM | `noMedicalRecord`  | Select2 | User dapat melakukan pencarian berdasarkan `name`, `nik` dan `noMedicalRecord`|
| Nama Pasien | `name`  | Input Text (Readonly) | Berubah, terisi sesuai `noMedicalRecord` yang dipilih |
| Tanggal Kunjungan | `encounterId`  | Select Option | Option menyesuaikan `patientId` yang dipilih, menampilkan `registrationDatetime` (`destination`), value tetap `encounterId` |
| Dokter | `medicalPersonelId`  | Select2 | Option menampilkan data dari tabel `medical_personel`, Limit 10, A to Z, Infinity scroll |
| Kategori Allergen | `allergenCategory`  | Select Option | Option menampilkan data dari tabel `allergen` secara distinct `allergenCategory` |
| Nama Allergen | `allergenName`  | Select2 | Option menampilkan data dari tabel `allergen` Berdasarkan `allergenCategory` yang dipilih, namun user masih bisa input secara manual jika `allergenName` yang diketik tidak ditemukan. Limit 10, Infinity Scroll |
| Kode Allergen | `allergenCode`  | Input Text | Otomatis terisi sesuai `allergenName` yang dipilih, namun user masih bisa input manual |
| Display Allergen | `allergenDisplay`  | Input Text | Otomatis terisi sesuai `allergenName` yang dipilih, namun user masih bisa input manual |
| Sistem Allergen | `allergenSystem`  | Input Text | Otomatis terisi sesuai `allergenName` yang dipilih, namun user masih bisa input manual |
| Status Klinis | `clinicalStatus`  | Select Option | Option Sesuai Enum |
| Status Verifikasi | `verificationStatus`  | Select Option | Option Sesuai Enum |
| Deskripsi Alergi | `allergyDescription`  | Textarea | Penjelasan gejala alergi |
| ID Allergy | `satuSehatCode`  | Input Text | Terdapat checkbox yang menyatakan kirim ke SATUSEHAT. Jika di check maka `satuSehatCode` dikosongkan dan readonly |

## Modal Detail
Menampilkan informasi detail yang terdiri dari Beberapa Segment :

-Informasi Pasien
  - No.RM           : `noMedicalRecord`
  - ID IHS          : `satuSehatCode` dari tabel `patient`
  - NIK             : `nik` dari tabel `patient`
  - Nama Pasien     : `name`
  - Gender          : `gender`
  - Usia Sekarang   : `birthDate` - Sekarang
  - Usia Saat Datang: `birthDate` - `registrationDatetime`
  - Status          : `medicalRecordStatus`

- Informasi Kunjungan
  - Kode Kunjungan   : `EncounterCode`
  - ID Encounter     : `satuSehatCode`
  - Tanggal Kunjungan: `registrationDatetime` dd/mm/YYYY H: i T
  - Tujuan Kunjungan : `destination`

- Dokter Yang Memberikan Pernyataan
  - Kode Dokter: `medicalPersonelCode`
  - ID IHS     : `id_practitioner`
  - Kategori   : `medicalPersonelCategory`
  - Nama Dokter: `name`

- Allergy Intolerance :
  - Kategori Allergen: `allergenCategory`
  - Nama Allergen    : `allergenName`
  - Kode Allergen    : `allergenCode`
  - Display Allergen : `allergenDisplay`
  - System Allergen  : `allergenSystem`
  - Deskripsi        : `allergyDescription`
  - Status Klinis    : `clinicalStatus`
  - Status Verifikasi: `verificationStatus`

- Metadata
  - Dibuat Pada : `createAt`
  - Dibuat Oleh : `createBy `
  - Diubah Pada : `updateAt`
  - Diubah Oleh : `updateBy` 

## Modal Edit Data
Form Edit tidak jauh berbeda dengan form tambah.
- Pertahankan select2 dan select option
- Pada form terisi sesuai data yang dipilih


## Modal Hapus Data
- Modal hapus data menampilkan preview detail informasi `allergy` :
   - No.RM            : `noMedicalRecord`
   - Nama Pasien      : `name`
   - Kode Kunjungan   : `EncounterCode`
   - Tanggal Kunjungan: `registrationDatetime` dd/mm/YYYY H: i T
   - Tujuan Kunjungan : `destination`
   - Kategori Dokter  : `medicalPersonelCategory`
   - Nama Dokter      : `name`
   - Kategori Allergen: `allergenCategory`
   - Nama Allergen    : `allergenName`
- Dibawahnya kemudian terdapat redaksi konfirmasi hapus 
- Redaksi konfirmasi hapus : "Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakun akan menghapus data ini"
- Redaksi konfirmasi hapus dibungkus oleh `alert-danger`.

## Modal Export
- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel `allergy`.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan memuat informasi pasien, kunjungan, dokter, informasi allergen, deskripsi dan metadata.

# Perbaikan Tambahan
## Keputusan yang Telah Diperiksa
1. Hapus Allery hanya hard delete, hal ini agar tidak rancu antara input duplikat dengan input yang sudah pasti.
2. Ya, ijin detail gunakan `List Allergy`
3. Tetapkan nilai encounterId wajib diisi pada form dan proses input. Karena secara relasi, keduanya terikat. Begitu juga dengan patientId. Begitu juga untuk `medicalPersonelId` tetap wajib diisi pada proses input.
4. Ya, dokter yang statusnya sudah dihapus jangan tampilkan di selet2 dokter
5. Ya, nama allergen wajib bergantung pada kategori
6. Ya, checkbox mencegah user memasukan nilai ke ID Allergy
7. Ya, sudah saya cek dan menampilkan excel dengan benar
8. Terima kasih sudah memperbaiki

## Tambahan lain :
1. Pada tabel Allergy, kolom ID Allergy dapat di click dan menampilkan modal detail Allergy dari resource satusehat.
2. No.Rm dapat di click dan menampilkan detail pasien (Koneksikan dengan fitur Pasien pada `_Page\Pasien`)
3. Kolom Tgl Kunjungan dapat di click dan menampilkan modal detail kunjungan (Lihat fitur kunjungan `_Page\Kunjungan`)