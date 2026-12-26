# General Consent Resume
Merupakan fitur untuk mengelola **General Consent** pasien pada tabel `general_consent`. 
Data ini dibuat sebagai fungsi untuk menyatakan persetujuan pasien, sehingga keabsahan datanya harus dipertahankan.
Fitur ini hanya memiliki sub fitur : 
- Create / Buat Dokumen (menandatangani pernyataan) : dari tabel yang dipilih kemudian menampilkan form isian.
- Update (Terbatas hanya saat pengisian tanda tangan) : Setelah petugas menyimpan data General Consent, kemudian menyimpannya, jika belum ditandatangani fitur ini masih bisa di buka.
- Detail (Melihat dan cetak Dokumen) : Melihat rincian informasi dokumen dengan tujuan melakukan cetak dokumen.
- Hapus (Menghapus Dokumen) : berarti dokumen dibatalkan karena suatu kesalahan.
- Export (Export General Consent Yang Sudah Dibuat) : Export data ke excel
Satu data kunjungan hanya memiliki satu General Consent (1-1)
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
Ijin Akses fitur ini menggunakan `feature_category: General Consent Resume` sesuai yang tertulis pada `DB/service_feature.json`

## Persiapan
- Pastikan fitur ditulis di `_Page/GeneralConsentResume`
- Membuat halaman utama di `_Page/GeneralConsentResume/GeneralConsentResume.php` yang berisikan :
  - Tombol Export
  - Tombol Filter
  - Card Data Table
  - Pagging

- Membuat tampilan modal `_Page/GeneralConsentResume/ModalGeneralConsentResume.php` yang berisikan :
  - Modal Export
  - Modal Form Filter
  - Modal Create General Consent
  - Modal Detail General Consent
  - Modal Update (Tanda Tangan)
  - Modal Hapus (Hard)
  - Modal Export dari database ke file excel

- Membuat script Jquery/Javascript `_Page\GeneralConsentResume\GeneralConsentResume.js` yang berfungsi :
  - Handdle tampilan tabel, filter dan pagging.
  - Handle tampilan detail.
  - Handdle form create data dan submit data.
  - Handdle tampilan form select2 dari tabel `medical_personel`
  - Handdle update tanda tangan.
  - Handdform delete dan submit delete.
  - Handdle notifikasi toast setiap proses berhasil.
  - Handdle Form Export dan Proses Export.

- Membuat Script PHP untuk :
  - Menampilkan baris tabel data.
  - Menampilkan detail, form update tanda tangan dan konfirmasi hapus.
  - Proses submit creat, update dan delete data.
  - Proses Export data ke excel.

## Keamanan
- Lakukann sanitasi data baik pada saat select, insert, update.

## Style
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.
- Untuk pad tanda tangan petugas dan yang memberikan pernyataan di buat dalam kotak khusus dengan haris putus-putus.

## Validasi
- Satu kunjungan hanya memiliki satu General Consent.
- `pernyataan_pasien` Harus lengkap.

## Tabel Yang Terlibat
- `general_consent`
- `encounter`
- `patient`
- `account`

## Tabel Data
- Secara default, urutkan data berdasarkan ID primary key secara descanding.
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.
- Tabel menampilkan data kunjungan dari tabel `encounter`
- Berikut ini kolom yang ditampilkan :
  - No           : Nomor Urut Data
  - No.RM        : `noMedicalRecord`
  - Nama Pasien  : `name` dari tabel `patient`
  - Tgl Kunjungan: `registrationDatetime` dari tabel `encounter`
  - Tujuan       : `destination` dari tabel `encounter`
  - Petugas      : `petugas_edukasi_nama` dari tabel `general_consent` Jika belum ada "-"
  - Penandatangan: `penandatangan_nama` dari tabel `general_consent` Jika belum ada "-"
  - Status       : `status` dari tabel `general_consent` Jika belum ada "-"
  - Opsi         : 
    - Apabila belum ada data pada `general_consent` maka tombol primary + Buat. 
    - Jika sudah ada, namun `penandatangan_ttd` masih kosong maka tombol warning [icon pensil] Lengkapi.
    - Jika sudah ada, maka tombol success [icon dokumen] Detail.
- Panjang karakter yang ditampilkan maksimal 20 karakter, jika lebih maka potong dan tambahkan titik tiga (...) dan tampilkan record lengkapnya pada atribut title.

## Tambah Data
Ketika user memilih tombol + Buat pada tabel, maka sistem menampilkan modal form buat dokumen General Consent.
Form buat dokumen general consent terdiri dari beberapa form diantaranya:
| Label | name | Type | Keterangan |
|---------|---------|---------|---------|
| No.RM | `patientId`  | Input Readonly | Terisi No.RM pasien sesuai yang dipilih |
| Nama Pasien | `name`  | Input Readonly | Terisi Nama pasien sesuai yang dipilih |
| Tgl.Kunjungan | `registrationDatetime`  | Input Readonly | Terisi Tanggal Kunjungan sesuai yang dipilih |
| Tujuan | `destination`  | Input Readonly | Terisi Tujuan Kunjungan sesuai yang dipilih |
| ID Petugas | `petugas_edukasi_id `  | Input Hidden | Terisi otomatis sesuai petugas yang login dari tabel `account` |
| Nama Petugas | `petugas_edukasi_id`  | Input Text | Terisi otomatis sesuai petugas yang login dari tabel  `account` |
| NIK Petugas | `petugas_edukasi_nik`  | Input Text | Terisi otomatis sesuai petugas yang login dari tabel  `medicalPersonelCode` |
| Pihak Pasien | `penandatangan_tipe`  | Select Option | Sesuai Enum |
| Nama Pemberi Pernyataan | `penandatangan_nama`  | Input Text | Diisi Oleh Petugas Nama Yang akan menandatangani |
| NIK Pemberi Pernyataan | `penandatangan_nik`  | Input Text | Diisi Oleh Petugas Nama Yang akan menandatangani |
| Aturan Kebijakan | `policy_rule`  | Radio Button | Sesuai Enum |
| Pernyataan | `pernyataan_pasien`  | Checkbox | Checked semua (Wajib) |

**Keterangan :**
- Ketika data disimpan, maka status otomatis 1
- `datetime_create` sesuai tanggal dan jam dokumen dibuat dalam UTC.

## Modal Lengkapi (Update)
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

- Informasi Consent
  - Metode           : `metode_consent`
  - ID Consent       : `id_consent`
  - Aturan Kebijakan : `policy_rule`
  - Pernyataan Pasien: `pernyataan_pasien` (Buat dalam bentuk list)
  - Status           : `status`
  - Tanggal Dokumen  : `datetime_create` (dd/mm/YYYY H:i T) Zona waktu sesuaikan

- Petugas
  - Nama Petugas: `petugas_edukasi_nama`
  - NIK Petugas : `petugas_edukasi_nik` (Tampilkan utuh)
  - Apabila petugas belum menandatangani, maka tampilkan box kotak untuk menulisakan tanda tangan.
  - Jika sudah tampilkan image tanda tangannya.

- Pihak pasien
  - Tipe Pemberi Pernyataan: `penandatangan_tipe`
  - Nama Pemberi Pernyataan: `penandatangan_nama`
  - NIK Pemberi Pernyataan : `penandatangan_nik` (Tampilkan utuh)
  - Apabila Pemberi Pernyataan belum menandatangani, maka tampilkan box kotak untuk menulisakan tanda tangan.
  - Jika sudah tampilkan image tanda tangannya.

## Modal Hapus Data
- Modal hapus data menampilkan preview detail informasi `general_consent` :
  - No.RM            : `noMedicalRecord`
  - Nama Pasien      : `name`
  - Kode Kunjungan   : `EncounterCode`
  - Tanggal Kunjungan: `registrationDatetime` dd/mm/YYYY H: i T
  - Tujuan Kunjungan : `destination`
  - Metode           : `metode_consent`
  - ID Consent       : `id_consent`
  - Aturan Kebijakan : `policy_rule`
  - Tanggal Dokumen  : `datetime_create` (dd/mm/YYYY H:i T) Zona waktu sesuaikan
- Dibawahnya kemudian terdapat redaksi konfirmasi hapus 
- Redaksi konfirmasi hapus : "Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini"
- Redaksi konfirmasi hapus dibungkus oleh `alert-danger`.

## Modal Export
- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel `general_consent`.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan memuat informasi pasien, kunjungan, Informasi consent, Petugas, pemberi pernyataan

# Perbaikan
- Pada tabel utama General Consent lakukan perubahan berikut:
  - Kolom No.RM dapat di click dan menampilkan modal detail pasien.
  - Kolom Tgl Kunjungan dapat di click dan menampilkan modal detail kunjungan.
  - Tambahkan 1 kolom bernama Id Consent.
  - Jika nilai `id_consent` sudah ada, maka tampilkan text yang bisa di click dan menampilkan modal detail consent dari satusehat. 
  - Sebaliknya jika belum ada maka buat dalam bentuk badge warning [icon kirim] Kirim
  - Ketika click Kirim, tampilkan modal persiapan pengiriman data ke satusehat.
  - Menampilkan parameter apa saja yang akan dikirim ke satusehat.
  - Pada modal kirim, sistem memeriksa kelengkapan data apakah sudah layak dikirim atau belum.
  - Jika belum, tombol kirim disable, dan menampilkan alert-danger berisikan keterangan kekurangan yang perlu dilengkapi.
  - Jika sudah lengkap maka menampilkan alert-success yang menampilkan bahwa data siap dikirim ke satusehat.


- Detail Pasien dan Kunjungan, gunakan dari fitur yang sudah ada.