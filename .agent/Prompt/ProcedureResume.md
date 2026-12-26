# Procedure Resume
Merupakan fitur untuk mengelola tindakan medis yang dilakukan pada pasien pada kunjungan tertentu. 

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
Ijin Akses fitur ini menggunakan `feature_category: Procedure` sesuai yang tertulis pada `DB/service_feature.json`

## Tabel Yang Terlibat
- `procedure_encounter`
- `procedure_reference`
- `procedure_performer`
- `patient`
- `encounter`
- `medical_personel`

## Style
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

## Persiapan
- Pastikan fitur ditulis di `_Page/ProcedureResume`
- Membuat halaman utama di `_Page/ProcedureResume/ProcedureResume.php` yang berisikan :
  - Tombol Export
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data
  - Pagging

- Membuat tampilan modal `_Page/ProcedureResume/ModalProcedureResume.php` yang berisikan :
  - Modal Form Filter
  - Modal Tambah 
  - Modal Detail 
  - Modal Edit/Ubah 
  - Modal Hapus 
  - Modal Export 
  - Modal Kirim Procedure Ke Satusehat.
  - Modal Detail Procedure Dari Satusehat

- Membuat script Jquery/Javascript `_Page\ProcedureResume\ProcedureResume.js` yang berfungsi untuk handle proses berikut:
  - Tampilan Tabel, Filter dan Pagging.
  - List Option Select2 Pasien
  - List Option Kunjungan berdasarkan pasien
  - List Option Select2 Procedure Referense
  - List Option Select2 Reson Referense
  - Multiple Form Add Performer (`performerType`, `id_practitioner`, `performerNote`)
  - Handle Submit Tambah Data.
  - Handle Form dan Submit Edit
  - Handle Menampilkan Detail.
  - Handle Form dan Submit Hapus Data
  - Handle Form dan Submit Export

- Membuat Script PHP untuk handle proses berikut:
  - Menampilkan baris tabel data berdasarkan filter dan pagging.
  - Menampilkan list pasien
  - Menampilkan list kunjungan berdasarkan pasien
  - Menampilkan list Procedure Referense
  - Menampilkan list Reson Referense
  - Menampilkan list Nakes (`medical_personel`)
  - Proses Insert Data
  - Menampilkan detail data.
  - Proses Edit Data
  - Proses Hapus Data
  - Proses Export data ke excel

## Tabel Data
Secara default, data diurutkan berdasarkan `procedureId` dengan cara `descending`. Sehingga data yang ditampilkan secara default adalah dari data terbaru ke data yang paling lama.

**Kolom Tabel Yang Ditampilkan :**
- No           : Nomor Urut Data
- No.RM        : `noMedicalRecord` dari tabel `patient`
- Nama Pasien  : `name` dari tabel `patient`
- Tgl.Kunjungan: `registrationDatetime` dari tabel `encounter` menggunakan format dd/mm/YYYY H    : i T (Zona waktu lokal user)
- Pelaksanaan  : `procedureStart` dari tabel `procedure_encounter` menggunakan format dd/mm/YYYY H: i T (Zona waktu lokal user)
- Kategori     : `procedureCategoryName` dari tabel `procedure_reference`
- Tindakan     : `procedureName` dari tabel `procedure_reference`
- ICD9         : `icd9Code` dari tabel `procedure_reference`
- ID Procedure : `satusehatCode` dari tabel `procedure_encounter`
- Status       : `satusehatCode` dari tabel `procedure_encounter`
- Opsi         : Menampilkan Dropdown Detail, Edit dan Hapus (Setiap opsi disertai icon bootstrap yang relevan)

**Cara Text Record Ditampilkan :**
- Panjang text yang ditampilkan maksimal 20 karakter. 
- Jika lebih, potong dan tambahkan titik tiga (...) didepan. 
- Tampilkan record lengkapnya pada atribut `title`.

**No.RM :**
- Text Berwarna biru (primary)
- Dapat Di click dan menampilkan modal detail pasien.

**Tgl.Kunjungan  :**
- Text Berwarna biru (primary)
- Dapat Di click dan menampilkan modal detail kunjungan.

**Tindakan :**
- Text Berwarna biru (primary)
- Dapat Di click dan menampilkan modal detail referensi tindakan dari tabel `procedure_reference`.

**ICD9 :**
- Ditampilkan dalam badge secondary
- Dapat Di click dan menampilkan modal detail ICD9 dari tabel `icd`.

**ID Procedure  :**
- Text Berwarna hijau (success)
- Dapat Di click dan menampilkan modal detail procedure dari satusehat (Jika ada nilainya).
- Jika belum ada, menampilkan badge warning (Kirim) dan menampilkan modal kirim procedure ke satusehat dengan menampilkan detail parameter yang akan dikirim.

**Status  :**
- Menampilkan apakah tindakan (procedur sudah dilaksanakan atau belum)
- Dilihat dari `procedureEnd` apakah sudah diisi atau belum.
- Jika diisi berarti tindakan sudah selesai.
- Jika belum diisi maka tindakan baru rencana.

## Modal Tambah procedure Resume
- Pilih Pasien (Select2)
- Pilih Kunjungan berdasarkan Pasien (Select Option)
- Mengisi tanggal dan jam mulai (Form Date dan Form Time)
- Mengisi tanggal dan jam berakhir (Form Date dan Form Time) (boleh dikosongkan jika masih rencana)
- Memilih referensi tindakan (Procedure Referense) (Select2). Setelah dipilih, tampilkan detailnya di bawah form dengan bungkus aler-success.
- Memilik reson reference dalam bentuk select option.
- Memilih `resonCode` dari tabel icd dengan select2, limit 10, infinity scroll.
- Mengisi multiple form (Nakes yang terlibat dalam tindakan medis tersebut, terdiri dari performerType (select option), performerName (input text), performerNote (textarea)). Form ini boleh dikosongkan sementara sebelum di kirim atau masih dalam rencana.
- Mengisi `postProcedure` textarea (Boleh dikosongkan)
- Checkbox kirim procedure Ke Satusehat, jika di check maka sistem akan mengirimkan data ke satusehat.

## Proses Tambah
- Sistem melakukan validasi mandatory
- Validasi duplikat data
- Sistem melakukan validasi format dan tipe data
- Sanitasi
- Kirim ke satusehat
- Simpan di database
