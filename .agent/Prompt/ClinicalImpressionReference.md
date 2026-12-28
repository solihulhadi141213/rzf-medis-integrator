# Clinical Impression Reference
Merupakan fitur yang berfungsi untuk mengelola referenci clinical impression pada tabel `clinical_impression_reference`.

## Instruksi Penting
Jujur, Tidak Mengira-ngira, Akurat, Presisi.

## Tahapan Pengembangan

### Referensi Yang diperlukan
Gunakan referensi berikut ini untuk memahami project.
- `.agentrules`                   : sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- `DB/service_feature.json`       : untuk memahami referensi ijin akses fitur.
- `.agent/Allergen.CodingRules.md`: untuk memahami aturan penulisan coding.
- `.agent/Allergen.CodingSkill.md`: untuk memahami kemampuan penulisan script yang benar.
- `DB/schema.sql`                 : untuk memahami struktur tabel pada database.

### Ijin Akses
Ijin Akses fitur ini menggunakan `feature_category: Clinical Impression Reference` sesuai yang tertulis pada `DB/service_feature.json`

### Tabel Yang Terlibat
- `clinical_impression_reference`
- `account`

### Style
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

### Halaman Utama
- Pastikan fitur ditulis di `_Page/ClinicalImpressionReference`
- Membuat halaman utama di `_Page/ClinicalImpressionReference/ClinicalImpressionReference.php` yang berisikan :
  - Tombol Dropdown Export & Import
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data
  - Paging

### Modal
- Membuat tampilan modal `_Page/ClinicalImpressionReference/ModalClinicalImpressionReference.php` yang berisikan :
    - Modal Form Filter
    - Modal Form Tambah 
    - Modal Detail 
    - Modal Form Edit
    - Modal Form Hapus
    - Modal Export
    - Modal Import

### Jquery/Javascript
- Membuat script Jquery/Javascript `_Page\ClinicalImpressionReference\ClinicalImpressionReference.js` yang berfungsi untuk handle proses berikut:
  - Handle Row Tabel, Filter dan Paging.
  - Handle Modal Export
  - Handle Submit Export
  - Handle Modal Import
  - Handle Submit Import
  - Handle Modal Form Tambah Data.
  - Handle Submit Tambah Data.
  - Handle Modal Form Edit
  - Handle Submit Edit
  - Handle Modal Detail
  - Handle Form Hapus
  - Handle Submit Hapus

### PHP
- Membuat Script PHP untuk handle proses berikut:
  - Menampilkan baris tabel data berdasarkan filter dan paging.
  - Proses Export Data Ke Excel
  - Proses Import Data Dari Excel
  - Proses Submit Tambah Data
  - Menampilkan Detail data.
  - Proses Submit Edit Data
  - Proses Submit Hapus Data
 
### Tabel Data
- Secara default, data diurutkan berdasarkan `id_clinical_impression_reference` dengan cara `descending`. 
- Sehingga data yang ditampilkan secara default adalah dari data terbaru ke data yang paling lama.

**Kolom Tabel Yang Ditampilkan :**
- No     : Nomor Urut Data
- Nama   : `clinical_impression_name`
- Code   : `clinical_impression_code`
- Display: `clinical_impression_display`
- System : `clinical_impression_system`
- Opsi   : Menampilkan Dropdown Detail, Edit, Hapus (Setiap opsi disertai icon bootstrap yang relevan)

**Cara Text Record Ditampilkan :**
- Panjang text yang ditampilkan maksimal 20 karakter. 
- Jika lebih, potong dan tambahkan titik tiga (...) di belakang. 
- Tampilkan record lengkapnya pada atribut `title`.

## Rincian Sub-Features
### Modal Tambah
Berikut ini adalah isi dari form modal tambah :
- Form Input Text Nama Evaluasi Klinis
- Form Input Text Kode Evaluasi Klinis
- Form Input Text Display Evaluasi Klinis
- Form Input Text System Evaluasi Klinis

Keterangan :
- Pada system default berisi : `http://snomed.info/sct` (tetap dapat diubah).
- Semua isian wajib, ditandai `*` pada label.

### Proses Tambah
- Sistem melakukan validasi mandatory `clinical_impression_name`, `clinical_impression_code`, `clinical_impression_display` dan `clinical_impression_system`
- Sistem melakukan validasi format dan tipe data
- Sanitasi
- Simpan di database

### Modal Edit
Form Edit hampir sama dengan form tambah.

### Proses Edit
Mencatat waktu dan user yang melakukan perubahan.

### Modal Detail
Modal detail menampilkan seluruh informasi referensi evaluasi klinis berikut dengan metadata

### Modal Hapus
- Modal hapus menampilkan preview detail referensi evaluasi klinis.
- Redaksi konfirmasi hapus : Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?

### Proses Hapus
Menghapus data secara hard delete pada record `clinical_impression_reference`

### Modal Export
- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel `clinical_impression_reference`.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan memuat semua informasi Clinical Impression Reference beserta metadata.

### Modal Import
- Menampilkan redaksi petunjuk import.
- Menyediakan link download template Excel `TemplateClinicalImpressionReference.xlsx` (kolom Nama, Code, Display, System).
- Form upload menggunakan dropzone (hanya `.xlsx`, maksimal 2 MB).

### Proses Import
- Setiap baris divalidasi sama seperti Proses Tambah, termasuk duplikat terhadap database dan terhadap baris lain di file yang sama.
- Baris valid disimpan, baris tidak valid dilewati, lalu ditampilkan jumlah berhasil, jumlah gagal, dan alasan per baris.

---

# Rencana Pengembangan (diperbarui sesuai Jawaban Atas Keputusan)

Rencana ini disusun dari isi dokumen di atas, struktur tabel di database lokal, `DB/schema.sql`, `DB/service_feature.json`, dan dokumentasi resource ClinicalImpression SATUSEHAT. Pola kode mengikuti fitur referensi yang sudah ada, terutama Care Plan Reference.

## A. Temuan Awal
1. **Struktur tabel:** `DB/schema.sql` sudah diperbarui (K1) dan sama dengan database lokal untuk `clinical_impression_reference`, `clinical_impression`, dan `clinical_impression_investigation`.
2. **Kolom tabel:**
   - `id_clinical_impression_reference` (PK, auto increment)
   - `clinical_impression_name` (varchar 255): nama lokal
   - `clinical_impression_code` (varchar 255): kode sesuai FHIR
   - `clinical_impression_display` (varchar 255): display sesuai FHIR
   - `clinical_impression_system` (text): system sesuai FHIR
   - `CreateAt`, `CreateBy`, `UpdateAt`, `UpdateBy`. FK `CreateBy`/`UpdateBy` ke `account` dengan `ON DELETE SET NULL`.

   Tidak ada kolom status atau `SatuSehatCode`, dan tabel masih kosong (0 baris).
3. **Relasi ke `clinical_impression`:** kolom `clinical_impression.id_clinical_impression_reference` memakai FK dengan `ON DELETE SET NULL`. Tabel `clinical_impression` juga menyalin nama, code, display, dan system. Jadi menghapus referensi tidak merusak data Clinical Impression: ID referensinya menjadi NULL, dan salinan kategorinya tetap ada.
4. **Panjang System berbeda:** di referensi `clinical_impression_system` bertipe `text`, sedangkan di `clinical_impression` hanya **varchar(255)**. System yang lebih dari 255 karakter akan gagal disalin nanti. Panjang Code, Display, dan Nama sama-sama 255.
5. **Dokumentasi SATUSEHAT** (halaman resource ClinicalImpression, khusus prognosis):
   - `ClinicalImpression.code` disebut sebagai "kategori dari asesmen klinis" (CodeableConcept), sesuai dengan fungsi tabel ini.
   - Halaman itu **tidak menyebut system atau contoh kode** untuk `code.coding`, dan tidak menyebut SNOMED CT. Default `http://snomed.info/sct` mengikuti dokumen ini (bukan dari dokumentasi SATUSEHAT).
   - Contoh kode yang ada di halaman itu milik elemen lain: ICD-10 untuk `statusReason`/`finding`, dan `http://terminology.kemkes.go.id/CodeSystem/clinical-term` untuk `prognosisCodeableConcept`.
6. **Izin akses** (`feature_category: Clinical Impression Reference` di `DB/service_feature.json`): `List`, `Tambah`, `Detail`, `Edit`, `Hapus`, `Export`, dan `Import Clinical Impression Reference`.
   - Namanya memakai Tambah/Edit/Hapus, berbeda dengan fitur referensi lain yang memakai Create/Update/Delete. Kode akan memakai nama persis seperti di JSON.
   - **Ketujuh izin ini belum ada di tabel `service_feature` database lokal.** Halaman belum bisa dibuka sebelum izin ditambahkan.
7. **Endpoint di JSON** menulis `ProsesTambah.php`, `ProsesEdit.php`, `ProsesHapus.php`, `ProsesExport.php`, dan `ProsesImport.php`. Fitur lain memakai nama lengkap, misalnya `ProsesTambahCarePlanReference.php`.
8. **Menu** "Evaluasi Klinis" (`Page=ClinicalImpressionReference`) sudah ada di `_partial/Menu.php`.
9. **Rincian Modal Import** belum ada di dokumen awal. Sub-bagian "Modal Import" sudah ditambahkan di bawah "Modal Export" (K6).

## B. Struktur File (`_Page/ClinicalImpressionReference`, prefix fungsi `clinicalImpressionReference*`, CSRF `csrf_clinical_impression_reference`)
| File | Fungsi |
|---|---|
| `ClinicalImpressionReference.php` | Halaman utama: dropdown Export/Import, tombol Filter, tombol Tambah, card tabel (tanpa garis pemisah header/body/footer), dan paging |
| `ModalClinicalImpressionReference.php` | Modal Filter, Tambah, Detail, Edit, Hapus, Export, dan Import |
| `ClinicalImpressionReference.js` | Tabel, filter, paging, dan semua modal beserta submitnya |
| `Common.php` | Helper bersama: akses, escape, CSRF, JSON, potong teks 20 karakter, format waktu, ambil data, filter, dan validasi |
| `TabelClinicalImpressionReference.php` | Baris tabel sesuai filter dan paging |
| `FormFields.php` | Field form vertikal yang dipakai bersama form tambah dan edit |
| `DetailClinicalImpressionReference.php` | Isi modal detail |
| `FormEditClinicalImpressionReference.php`, `FormHapusClinicalImpressionReference.php` | Isi modal edit dan modal hapus (preview) |
| `ProsesTambahClinicalImpressionReference.php`, `ProsesEditClinicalImpressionReference.php`, `ProsesHapusClinicalImpressionReference.php` | Proses simpan, ubah, dan hapus |
| `CountExport.php`, `ProsesExportClinicalImpressionReference.php` | Jumlah data dan file Excel (PhpSpreadsheet) |
| `ProsesImportClinicalImpressionReference.php`, `TemplateClinicalImpressionReference.xlsx` | Proses import dan template Excel |

Nama file memakai nama lengkap seperti fitur lain (K7).

Pendaftaran: `_partial/RoutingPage.php`, `_partial/Modal.php`, `_partial/RoutingJs.php`, dan judul halaman di `_partial/Head.php`. README diperbarui.

## C. Izin Akses
| Bagian | Izin |
|---|---|
| Halaman, tabel, filter, paging | `List Clinical Impression Reference` |
| Opsi Detail | `Detail Clinical Impression Reference` |
| Tombol Tambah, proses tambah | `Tambah Clinical Impression Reference` |
| Opsi Edit, proses edit | `Edit Clinical Impression Reference` |
| Opsi Hapus, proses hapus | `Hapus Clinical Impression Reference` |
| Export (menu dan proses) | `Export Clinical Impression Reference` |
| Import (menu dan proses) | `Import Clinical Impression Reference` |

Menu dropdown Export/Import hanya tampil bila pengguna punya salah satu izin tersebut. Opsi yang tidak diizinkan tidak ditampilkan, dan setiap proses PHP memeriksa izinnya lagi.

## D. Tabel Data
- Default diurutkan `id_clinical_impression_reference DESC` (terbaru di atas), 10 baris per halaman.
- Kolom: No, Nama, Code, Display, System, dan Opsi (dropdown Detail `bi-info-circle`, Edit `bi-pencil-square`, Hapus `bi-trash3`).
- Teks lebih dari 20 karakter dipotong dengan `...`, dan teks lengkap ditaruh pada atribut `title`.
- Bila data kosong, tampil satu baris "Belum ada data".

## E. Filter (mengikuti fitur referensi lain)
- **Jumlah Baris:** 5, 10 (default), 25, 50, 100, 250, 500.
- **Dasar Urutan:** Data Terbaru (`id_clinical_impression_reference`), Nama, Code, Display, System.
- **Tipe Urutan:** A To Z (`ASC`) atau Z To A (`DESC`, default).
- **Dasar Pencarian:** Semua, Nama, Code, Display, System.
- **Kata Kunci:** teks bebas.

## F. Form Tambah / Edit (vertikal)
1. **Nama Evaluasi Klinis** (`clinical_impression_name`): wajib, maksimal 255 karakter.
2. **Kode Evaluasi Klinis** (`clinical_impression_code`): wajib, maksimal 255 karakter, hanya huruf, angka, titik, dan tanda hubung (K3).
3. **Display Evaluasi Klinis** (`clinical_impression_display`): wajib, maksimal 255 karakter.
4. **System Evaluasi Klinis** (`clinical_impression_system`):
   - Pada form tambah, isian ini langsung berisi `http://snomed.info/sct` dan tetap dapat diubah.
   - Wajib (K2), ditandai `*` di form seperti isian wajib lain.
   - Harus berupa URL `http://` atau `https://`, maksimal 255 karakter (temuan A4).

Form edit memakai field yang sama dengan nilai tersimpan. Tidak ada daftar pilihan System lewat klik 2x: isian cukup berisi default `http://snomed.info/sct` yang tetap dapat diubah (K8).

## G. Validasi Server (Tambah, Edit, Import)
- Wajib: Nama, Code, Display, dan System (K2).
- Panjang maksimal dan format (bagian F).
- Sanitasi: `trim`, spasi berlebih dirapikan, karakter kontrol ditolak. Output selalu di-escape saat ditampilkan.
- Duplikat (K4): Code tidak boleh sama (dinilai dari Code saja), dan Nama tidak boleh sama (tidak membedakan huruf besar/kecil). Pada edit, data itu sendiri dikecualikan.
- Pesan API dalam bahasa Inggris, dan query memakai PDO prepared statement.

## H. Proses Tambah dan Edit
- Tambah menyimpan `CreateAt` (UTC) dan `CreateBy` (akun login).
- Edit menyimpan `UpdateAt` (UTC) dan `UpdateBy` (akun login).
- Setelah berhasil, modal ditutup, notifikasi tampil, dan tabel dimuat ulang.

## I. Modal Detail
- Menampilkan Nama, Code, Display, dan System.
- Metadata: dibuat (waktu dan nama akun) dan diperbarui (waktu dan nama akun). Waktu ditampilkan dalam zona waktu pengguna, dan akun yang sudah dihapus ditampilkan sebagai `-`.

## J. Modal dan Proses Hapus
- Modal menampilkan preview detail dan redaksi: "Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?"
- Proses: `DELETE` dari database (hard delete). Tidak ada proses SATUSEHAT, karena tabel ini tidak punya ID SATUSEHAT.
- Referensi yang sudah dipakai di `clinical_impression` tetap boleh dihapus. Modal hapus menampilkan peringatan berisi jumlah Clinical Impression yang memakainya (K5).

## K. Export
- Modal menampilkan "Jumlah Data" dan angka total baris tabel `clinical_impression_reference` dalam `<h3>`, di tengah, sebagai teks (bukan form).
- File Excel (PhpSpreadsheet) berisi semua baris tanpa batas.
- Kolom: ID, Nama, Code, Display, System, Dibuat Pada, Dibuat Oleh, Diperbarui Pada, Diperbarui Oleh. Waktu dalam zona waktu pengguna.

## L. Import
Disamakan dengan Care Plan Reference (K6):
- Redaksi petunjuk import dan tautan unduh `TemplateClinicalImpressionReference.xlsx`.
- Upload memakai dropzone (seret atau klik), hanya `.xlsx`, maksimal 2 MB.
- Kolom template mengikuti kolom tabel yang diisi pengguna: Nama, Code, Display, System. ID dan metadata (`CreateAt`, `CreateBy`, `UpdateAt`, `UpdateBy`) diisi sistem, jadi tidak ada di template.
- Template hanya berisi judul kolom, tanpa baris contoh, karena dokumentasi SATUSEHAT tidak memberi contoh kode untuk `ClinicalImpression.code`.
- Setiap baris divalidasi sama seperti form tambah, termasuk duplikat terhadap database dan terhadap baris lain di file yang sama.
- Baris valid disimpan, dan baris tidak valid dilewati.
- Hasil import menampilkan jumlah berhasil, jumlah gagal, dan daftar baris gagal beserta alasannya.

## M. Ringkasan Keputusan
- **K1:** `DB/schema.sql` sudah diperbarui oleh Anda dan sudah dicek ulang.
- **K2:** System wajib, divalidasi di server dan ditandai `*` di form.
- **K3:** Code maksimal 255 karakter, hanya huruf, angka, titik, dan tanda hubung.
- **K4:** duplikat dinilai dari Code saja, dan Nama tidak boleh sama.
- **K5:** hapus tetap diizinkan, dengan peringatan jumlah Clinical Impression yang memakai referensi.
- **K6:** template berisi kolom Nama, Code, Display, System (judul kolom saja).
- **K7:** nama file proses memakai nama lengkap.
- **K8:** System default `http://snomed.info/sct`, tetap dapat diubah, tanpa daftar pilihan klik 2x.
- **K9:** izin akses ditambahkan lewat UI.

### Catatan Saat Pembuatan
- Kode disusun mengikuti fitur Care Plan Reference, dengan urutan kolom Nama, Code, Display, System di tabel, form, filter, export, dan template.
- Template import hanya berisi judul kolom (No, Nama, Code, Display, System), dan kolom Code diformat teks.
- Form edit menampilkan informasi jumlah data clinical impression yang memakai referensi: data tersebut menyimpan salinan kategori sendiri, sehingga tidak ikut berubah.

### Usulan Awal (arsip)
- **K1 — `DB/schema.sql`.** Tabel `clinical_impression_reference`, `clinical_impression`, dan `clinical_impression_investigation` belum ada di `DB/schema.sql`. Usulan: Anda yang menambahkannya, karena saya tidak mengubah `schema.sql` tanpa izin. Atau izinkan saya menyalinnya dari database lokal.
- **K2 — System wajib?** Dokumen hanya mewajibkan Nama, Code, dan Display, tetapi kolom System `NOT NULL`. Usulan: System juga wajib, karena kategori FHIR tanpa system tidak bermakna dan isiannya sudah terisi default.
- **K3 — Format dan panjang Code.** Usulan: maksimal 255 karakter (sama dengan kolom di `clinical_impression`), hanya huruf, angka, titik, dan tanda hubung. Format ini cocok untuk kode SNOMED (angka), ICD-10 (`A15.0`), dan kode Kemkes (`PR000001`).
- **K4 — Duplikat.** Dokumen tidak mengatur duplikat. Usulan, sama seperti Care Plan Reference:
  - Code tidak boleh duplikat (dinilai dari Code saja).
  - Nama tidak boleh duplikat (tidak membedakan huruf besar/kecil).

  Alternatifnya, Code dinilai bersama System, sehingga kode yang sama dari system berbeda tetap boleh.
- **K5 — Hapus referensi yang sudah dipakai.** Data `clinical_impression` tetap aman karena FK `SET NULL` dan kategorinya disalin (temuan A3). Usulan: penghapusan tetap diizinkan, dan modal hapus menampilkan peringatan berisi jumlah Clinical Impression yang memakai referensi ini.
- **K6 — Modal Import.** Rinciannya belum ada di dokumen. Usulan: sama seperti bagian L, dan sub-bagian "Modal Import" saya tambahkan ke dokumen. Isi template:
  - Dokumentasi SATUSEHAT tidak memberi contoh kode untuk `ClinicalImpression.code`, jadi saya tidak akan mengarang contoh SNOMED.
  - Usulan: template hanya berisi judul kolom, kecuali Anda memberikan satu baris contoh.
- **K7 — Nama file proses.** Endpoint di JSON menulis `ProsesTambah.php` dan sejenisnya, sedangkan fitur lain memakai nama lengkap. Usulan: nama lengkap seperti bagian B, agar konsisten. Endpoint di JSON hanya dokumentasi dan tidak dipakai kode.
- **K8 — Pilihan System klik 2x.** Fitur referensi lain punya list group System saat isian diklik 2x, tetapi dokumen ini tidak memintanya. Usulan: tidak dibuat. Mohon sebutkan bila ingin ditambahkan, beserta daftar URL-nya.
- **K9 — Izin di database.** Ketujuh izin Clinical Impression Reference perlu ditambahkan ke tabel `service_feature` (lewat interface) sebelum fitur diuji.

## Jawaban Atas Keputusan
K1 : Saya telah memperbaharui database, cek ulang.
K2 : Ya, setuju. Wajibkan pada saat validasi input dan tandai juga di form
K3 : Ya, setuju
K4 : Ya, setuju
K5 : Ya, Setuju
K6 : Sesuaikan template dengan struktur tabel data apa saja yang perlu dibuat.
K7 : Ya, setuju
K8 : Umumnya system reference menggunakan `http://snomed.info/sct` dan tetap dapat diubah.
K9 : Izin akses nanti saya input melalui Ui.
