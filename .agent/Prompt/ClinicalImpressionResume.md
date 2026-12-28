# Clinical Impression Resume
Merupakan fitur yang berfungsi untuk mengelola rekam medis clinical impression pasien berdasarkan kunjungan yang ditulis pada tabel `clinical_impression`.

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
Ijin Akses fitur ini menggunakan `feature_category: Clinical Impression Resume` sesuai yang tertulis pada `DB/service_feature.json`. Ijin akses akan dikelola melalui Ui aplikasi oleh admin.

### Tabel Yang Terlibat
- `patient`
- `encounter`
- `clinical_impression`
- `clinical_impression_investigation`
- `clinical_impression_reference`
- `medical_personel`
- `account`

### Style
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

### Halaman Utama
- Pastikan fitur ditulis di `_Page/ClinicalImpressionResume`
- Membuat halaman utama di `_Page/ClinicalImpressionResume/ClinicalImpressionResume.php` yang berisikan :
  - Tombol Export
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data
  - Paging

### Modal
- Membuat tampilan modal `_Page/ClinicalImpressionResume/ModalClinicalImpressionResume.php` yang berisikan :
    - Modal Form Filter
    - Modal Form Tambah 
    - Modal Detail 
    - Modal Form Edit
    - Modal Form Hapus
    - Modal Export
    - Modal Kirim Clinical Impression (SATUSEHAT)
    - Modal Detail Clinical Impression (SATUSEHAT)
    - Modal Detail Pasien
    - Modal Detail Kunjungan

### Jquery/Javascript
- Membuat script Jquery/Javascript `_Page\ClinicalImpressionResume\ClinicalImpressionResume.js` yang berfungsi untuk handle proses berikut:
  - Handle Row Tabel, Filter dan Paging.
  - Handle Modal Export
  - Handle Submit Export
  - Handle Modal Form Tambah Data.
  - Handle Submit Tambah Data.
  - Handle Modal Form Edit
  - Handle Submit Edit
  - Handle Modal Detail
  - Handle Form Hapus
  - Handle Submit Hapus
  - Handle Form Modal Kirim Clinical Impression (SATUSEHAT)
  - Handle Submit Kirim Clinical Impression (SATUSEHAT)
  - Handle Modal Detail Clinical Impression (SATUSEHAT)
  - Handle Modal Detail Pasien
  - Handle Modal Detail Kunjungan

### PHP
- Membuat Script PHP untuk handle proses berikut:
  - Menampilkan baris tabel data berdasarkan filter dan paging.
  - Proses Export Data Ke Excel
  - Proses Submit Tambah Data
  - Menampilkan Detail data.
  - Proses Submit Edit Data
  - Proses Submit Hapus Data
  - Menampilkan Modal Form Kirim Clinical Impression (SATUSEHAT)
  - Proses Submit Kirim Clinical Impression (SATUSEHAT)
  - Menampilkan Detail Clinical Impression (SATUSEHAT)

### Tabel Data
- Secara default, data diurutkan berdasarkan `id_clinical_impression` dengan cara `descending`. 
- Sehingga data yang ditampilkan secara default adalah dari data terbaru ke data yang paling lama.

**Kolom Tabel Yang Ditampilkan :**
- No                    : Nomor Urut Data
- No.RM                 : `noMedicalRecord` dari tabel `patient` (dapat di click dan menampilkan modal detail pasien)
- Nama Pasien           : `name` dari tabel `patient`
- Tgl.Kunjungan         : `registrationDatetime` dari tabel `encounter` (dapat di click dan menampilkan modal detail kunjungan)
- Nama Nakes            : `name` dari tabel `medical_personel`
- Evaluasi Klinis       : `clinical_impression_name` dari tabel `clinical_impression`
- ID Clinical Impression: `SatuSehatCode` dari tabel `clinical_impression`
- Status                : `status` dari tabel `clinical_impression`
- Opsi                  : Menampilkan Dropdown Detail, Edit, Hapus (Setiap opsi disertai icon bootstrap yang relevan)

**Cara Text Record Ditampilkan :**
- Panjang text yang ditampilkan maksimal 20 karakter. 
- Jika lebih, potong dan tambahkan titik tiga (...) di belakang. 
- Tampilkan record lengkapnya pada atribut `title`.

## Rincian Sub-feature
### Modal Tambah
Berikut ini adalah isi dari form modal tambah :
- Form select2 pencarian dan pilih pasien
- Form select option pilih kunjungan berdasarkan pasien
- Form select2 pencarian dan pilih tenaga kesehatan
- Form select2 pencarian dan pilih referensi clinical impression (boleh dikosongkan)
- Form input text nama referensi clinical impression
- Form input text display referensi clinical impression
- Form input text code referensi clinical impression
- Form input text system referensi clinical impression
- Form select option prognosis (Baik, Cenderung Baik, Cenderung Tidak Baik, Tidak Baik); code, display, dan system terisi otomatis
- Form Input date Tanggal Assesment
- Form Input time Jam Assesment
- Form Multiple `clinical_impression_investigation`
  - Select Option `resource_type`
  - Cari dan Pilih Select2 `resource_id`-`keterangan`
- Form select option status
- Form Textarea summary
- Form input text id clinical impression dan checkbox dibawahnya (Kirim ke satusehat)

Keterangan :
- Ketika pasien dipilih, tampilkan rincian informasi pasien dalam bentuk alert-success di bawah form.
- Ketika kunjungan dipilih, tampilkan rincian informasi encounter dalam bentuk alert-success di bawah form.
- Ketika tenaga kesehatan dipilih, tampilkan informasi nakes dalam bentuk alert-secondary di bawah form.
- Ketika referensi clinical impression dipilih, tampilkan display, code dan system pada bagian bawah form. 
- Form Name, Code, Display dan system tetap dapat diubah
- Pada multiple investigation, menghubungkan clinical impression dengan resource lain.
  - Tambah resource yang terhubung, kemudian menampilkan form select2 / input text
  - `resource_id` = Observation -> select2 Mencari dari tabel `observation_result` berdasarkan pasien + kunjungan
  - `resource_id` = Condition -> select2 Mencari dari tabel `diagnosis` berdasarkan pasien + kunjungan
  - `resource_id` = Procedure -> select2 Mencari dari tabel `procedure_encounter` berdasarkan pasien + kunjungan
  - `resource_id` = AllergyIntolerance -> select2 Mencari dari tabel `allergy` berdasarkan pasien + kunjungan
  - `resource_id` = DiagnosticReport -> Text input keterangan dan Text input resource_id (sementara karena DiagnosticReport belum dibuat)
- Jika checkbox kirim ke satusehat di click maka input text id clinical impression menjadi kosong dan readonly.

### Proses Tambah
- Sistem melakukan validasi mandatory
  - Pasien, kunjungan, nakes, dan referensi yang sama tidak bisa diinput 2 kali 
- Sistem melakukan validasi format dan tipe data
- Sanitasi
- Ubah timezone Tanggal dan jam assesment menjadi UTC
- `ClinicalImpressionCode` di generate oleh sistem (UID)
- Simpan di database

### Modal Edit
Form Edit hampir sama dengan form tambah.

### Proses Edit
Mencatat waktu dan user yang melakukan perubahan.

### Modal Detail
Modal detail menampilkan informasi Clinical Impression berikut dengan metadata :
- Informasi pasien
- Informasi kunjungan
- Informasi Nakes
- Informasi Referensi Clinical Impression
- Informasi status, summary, dan DatetimeAssesment Clinical Impression
- List group clinical impression investigation
- Metadata

### Modal Hapus
- Modal hapus menampilkan preview detail Clinical Impression.
- Redaksi konfirmasi hapus : Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?

### Proses Hapus
Ketika user menghapus Clinical Impression, dan data memiliki `SatuSehatCode` maka lakukan update (PUT) status ke SATUSEHAT. Jika gagal update, batalkan penghapusan.

### Modal Export
- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel `clinical_impression`.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan memuat semua informasi Clinical Impression beserta metadata.

### Modal Detail Clinical Impression (SATUSEHAT)
- Menampilkan informasi Clinical Impression dari SATUSEHAT
- Menampilkan data raw response satusehat

### Modal Kirim Clinical Impression (SATUSEHAT)
- Modal menampilkan informasi parameter yang akan dikirim
- Apabila data lengkap (memenuhi syarat pengiriman data satusehat) tampilkan alert success.
- Sebaliknya tampilkan alert danger disertai keterangan kekurangan

---

# Rencana Pengembangan (diperbarui sesuai Jawaban Atas Keputusan)

Rencana ini disusun dari isi dokumen di atas, `DB/schema.sql`, struktur tabel di database lokal, `DB/service_feature.json`, `_partial/Menu.php`, dan dokumentasi SATUSEHAT ClinicalImpression (halaman resource dan halaman API). Pola kode mengikuti fitur Care Plan (`_Page/CarePlanResume`).

## A. Temuan Awal
1. **Tabel `clinical_impression`** (schema sama dengan database lokal):
   - `ClinicalImpressionCode varchar(255) NOT NULL`: kode lokal (UID dibuat sistem). Tidak ada indeks unik, jadi keunikan diperiksa aplikasi.
   - `medicalPersonelId` boleh NULL, tetapi `medicalPersonelName` wajib (salinan nama).
   - `id_clinical_impression_reference` boleh NULL (FK `ON DELETE SET NULL`). Nama, code, display, dan system kategori disalin dan semuanya `NOT NULL`, dengan panjang 255.
   - `DatetimeAssesment datetime NOT NULL`, `summary text NOT NULL`, `status enum('completed','in-progress','entered-in-error')`.
   - Kolom prognosis (ditambahkan pengguna, K3): `prognosis_code`, `prognosis_display`, `prognosis_system`, semuanya `varchar(255) NOT NULL`.
   - `SatuSehatCode varchar(255) NOT NULL`: disimpan string kosong bila belum dikirim.
   - Kolom kategori dan prognosis yang belum diisi disimpan sebagai string kosong, karena kolomnya `NOT NULL` (K5).
   - Relasi ke `patient` dan `encounter`: `ON DELETE CASCADE`. Ke `medical_personel`: `ON DELETE SET NULL`.
2. **Tabel `clinical_impression_investigation`:** `keterangan` (text), `resource_type` (enum Observation, Condition, Procedure, AllergyIntolerance, DiagnosticReport), `resource_id` (varchar 255, **ID resource SATUSEHAT**). Relasi ke `clinical_impression` `ON DELETE CASCADE`, jadi investigasi ikut terhapus. Tidak ada kolom ID lokal sumber, sehingga yang disimpan hanya ID SATUSEHAT.
3. **Sumber investigasi** (diperiksa di database lokal):

   | Tipe | Tabel | Kolom ID SATUSEHAT | Label untuk Select2 |
   |---|---|---|---|
   | Observation | `observation_result` | `satuSehatCode` | `observation_reference.observationName` + waktu periksa |
   | Condition | `diagnosis` | `idCondition` | kategori + `icdCode` + `icdDescription` |
   | Procedure | `procedure_encounter` | `satusehatCode` | `procedure_reference.procedureName` + waktu mulai |
   | AllergyIntolerance | `allergy` | `satuSehatCode` | kategori + `allergenName` |
   | DiagnosticReport | belum ada tabel | (input manual) | (input manual) |

   Semua tabel sumber punya `patientId` dan `encounterId`, jadi pencarian bisa dibatasi pada pasien + kunjungan terpilih.
4. **Izin akses** (`feature_category: Clinical Impression Resume`): `List`, `Tambah`, `Detail`, `Edit`, `Hapus`, dan `Export Clinical Impression Resume`. **Keenam izin belum ada di tabel `service_feature` lokal**, dan akan ditambahkan admin lewat UI.
5. **Menu** "Clinical Impression" (`Page=ClinicalImpressionResume`) sudah ada di `_partial/Menu.php`.
6. **Data lokal saat ini:** 0 clinical impression, 0 referensi clinical impression. Data sumber investigasi: 3 observation, 2 diagnosis, 1 procedure, 1 allergy, dan semuanya sudah punya ID SATUSEHAT.
7. **Dokumentasi SATUSEHAT ClinicalImpression:**
   - Halaman resource ditulis untuk use case **prognosis**. Elemen bertanda wajib: `status`, `subject`, `encounter`, `investigation.code`, dan `prognosisCodeableConcept`. Halaman juga menyebut bahwa sifat wajib mengikuti Panduan Interoperabilitas per use case.
   - `code`: "kategori dari asesmen klinis", tanpa system atau contoh kode.
   - `investigation.item` hanya boleh mereferensikan `Observation`, `QuestionnaireResponse`, `FamilyMemberHistory`, `DiagnosticReport`, `RiskAssessment`, `ImagingStudy`, atau `Media`. **Condition, Procedure, dan AllergyIntolerance tidak termasuk** (lihat K1).
   - Elemen lain yang bisa dipakai: `finding.itemReference` (Condition, Observation, Media), `problem` (Condition, AllergyIntolerance), `supportingInfo` (resource apa pun).
   - `prognosisCodeableConcept`: halaman resource memberi contoh system `http://terminology.kemkes.go.id/CodeSystem/clinical-term` (`PR000001` Prognosis baik), tetapi contoh payload lengkap dari pengguna memakai SNOMED CT (`170968001` Prognosis good). Rencana ini mengikuti contoh payload dan daftar prognosis SNOMED dari pengguna (K3).
   - `effectiveDateTime` dan `date` dalam UTC (`+00:00`), tidak boleh sebelum 03 Juni 2014. `assessor`: `Practitioner/{IHS}`.
   - Identifier: `http://sys-ids.kemkes.go.id/clinicalimpression/{org}`.
   - Endpoint: POST `/ClinicalImpression`, GET `/ClinicalImpression/{id}`, PUT `/ClinicalImpression/{id}`.
   - Contoh payload lengkap tidak ada di halaman yang dibaca (halaman API hanya berisi placeholder), tetapi pengguna memberikan contoh payload lengkap. Bagian J disusun dari contoh itu.
   - Isi contoh payload pengguna: `identifier`, `status`, `description`, `subject`, `encounter` (dengan `display`), `effectiveDateTime`, `date`, `assessor`, `problem` (Condition), `investigation` (`code.text` + item DiagnosticReport dan Observation), `summary`, `finding` (`itemCodeableConcept` ICD-10 + `itemReference` Condition yang sama), dan `prognosisCodeableConcept` (SNOMED). Tidak ada `code` (kategori).
8. **Isian Nama** kategori disebut di Keterangan ("Form Name, Code, Display dan system tetap dapat diubah"), tetapi tidak ada di daftar isian Modal Tambah. Isian Nama dan isian prognosis sudah ditambahkan ke daftar Modal Tambah (K12).

## B. Struktur File (`_Page/ClinicalImpressionResume`, prefix `clinicalImpressionResume*`, CSRF `csrf_clinical_impression_resume`)
| File | Fungsi |
|---|---|
| `ClinicalImpressionResume.php` | Halaman utama: tombol Export, Filter, Tambah; card tabel tanpa garis pemisah; paging |
| `ModalClinicalImpressionResume.php` | Modal Filter, Tambah, Detail, Edit, Hapus, Export, Kirim, Respon SATUSEHAT, Detail Clinical Impression (SATUSEHAT), Detail Pasien, Detail Kunjungan |
| `ClinicalImpressionResume.js` | Semua handler pada spesifikasi, termasuk baris investigasi dinamis |
| `Common.php` | Helper bersama: akses, CSRF, validasi, query, render, resource SATUSEHAT |
| `FormFields.php` | Isian form Tambah/Edit (vertikal) |
| `FormTambahClinicalImpressionResume.php`, `FormEditClinicalImpressionResume.php` | Fragmen form |
| `TabelClinicalImpressionResume.php` | Baris tabel sesuai filter dan paging |
| `ListKunjungan.php` | Opsi kunjungan milik pasien terpilih |
| `InfoClinicalImpressionResume.php` | Alert informasi pasien, kunjungan (success), dan tenaga kesehatan (secondary) |
| `Select2ClinicalImpressionResume.php` | Select2 `pasien`, `nakes`, `referensi`, dan `investigasi` (per tipe resource, dibatasi pasien + kunjungan) |
| `ProsesTambah…`, `ProsesEdit…`, `ProsesHapus…`, `ProsesKirim…` | Proses simpan, ubah, hapus, kirim |
| `DetailClinicalImpressionResume.php`, `DetailSatuSehatClinicalImpressionResume.php` | Detail lokal dan detail dari SATUSEHAT (GET) |
| `FormHapusClinicalImpressionResume.php`, `FormKirimClinicalImpressionResume.php` | Pratinjau hapus dan pratinjau kirim |
| `CountExport.php`, `ProsesExportClinicalImpressionResume.php` | Jumlah data dan file Excel (PhpSpreadsheet) |

Pendaftaran: `_partial/RoutingPage.php`, `_partial/Modal.php`, `_partial/RoutingJs.php` (termasuk daftar halaman Select2), judul pada `_partial/Head.php`, dan kelas Select2 pada `assets/css/main.css`. `_partial/Menu.php` tidak berubah. README diperbarui.

Kode yang dipakai ulang: fragmen Detail Pasien (`_Page/Pasien/FormDetail.php`) dan Detail Kunjungan (`_Page/Kunjungan/FormDetail.php`), pola Select2 pasien/nakes/referensi, daftar kunjungan, alert informasi, dan koneksi SATUSEHAT (token, organisasi, request, ringkasan respons) dari fitur Care Plan.

## C. Izin Akses
| Aksi | Izin |
|---|---|
| Halaman, tabel, filter, paging | `List Clinical Impression Resume` |
| Detail, Detail Clinical Impression (SATUSEHAT) | `Detail Clinical Impression Resume` |
| Tambah (termasuk Select2, daftar kunjungan, alert informasi) | `Tambah Clinical Impression Resume` |
| Edit, badge Kirim, dan proses kirim | `Edit Clinical Impression Resume` |
| Hapus | `Hapus Clinical Impression Resume` |
| Export | `Export Clinical Impression Resume` |
| Detail Pasien / Detail Kunjungan | `List Patient` / `Detail Encounter` (sama dengan fitur Resume lain) |

## D. Tabel Data
- Default `ORDER BY id_clinical_impression DESC`. Teks dipotong 20 karakter dengan `...`, dan teks lengkap pada `title`.
- Kolom: No, No.RM, Nama Pasien, Tgl.Kunjungan (zona waktu pengguna), Nama Nakes, Evaluasi Klinis (`clinical_impression_name`), ID Clinical Impression (`SatuSehatCode`), Status, Opsi.
- No.RM membuka Detail Pasien, Tgl.Kunjungan membuka Detail Kunjungan.
- Status tampil sebagai badge: `completed` Selesai, `in-progress` Berlangsung, `entered-in-error` Salah Input.
- ID Clinical Impression: kosong → badge warning `Kirim` (ikon `bi-send`) yang membuka Modal Kirim; terisi → teks hijau yang membuka Detail Clinical Impression (SATUSEHAT). Pola ini sama dengan fitur Resume lain.
- Opsi: dropdown Detail (`bi-info-circle`), Edit (`bi-pencil-square`), Hapus (`bi-trash3`), sesuai izin.
- Filter (mengikuti kolom yang tampil): jumlah baris, dasar urutan, tipe urutan, kata kunci per kolom (No.RM, Nama Pasien, Nama Nakes, Evaluasi Klinis, ID Clinical Impression, Kode Clinical Impression) atau semua kolom, status, status kirim SATUSEHAT (sudah/belum), rentang tanggal kunjungan.

## E. Form Tambah / Edit (vertikal)
1. **Pasien** (Select2, wajib). Setelah dipilih: alert-success berisi No.RM, nama, NIK (disensor 3 digit terakhir), tanggal lahir, jenis kelamin, ID IHS.
2. **Kunjungan** (select, wajib; kunjungan milik pasien, terbaru di atas). Setelah dipilih: alert-success berisi kode kunjungan, tanggal, poli/tujuan, status, ID Encounter.
3. **Tenaga Kesehatan** (Select2, wajib; tenaga medis berstatus dihapus tidak ditampilkan, kecuali nilai lama saat edit). Setelah dipilih: alert-secondary berisi nama, NIK (disensor), ID Practitioner.
4. **Referensi Clinical Impression** (Select2, opsional, K5; bisa dikosongkan kembali). Setelah dipilih, Nama, Display, Code, dan System terisi dari referensi.
5. **Nama, Display, Code, System** kategori (text, opsional saat simpan, K5). Tetap dapat diubah walau berbeda dengan referensi. System default `http://snomed.info/sct`.
5a. **Prognosis** (select option, opsional saat simpan, wajib saat kirim, K3). Daftar tetap dari pengguna, disimpan di kode program (`Common.php`), tanpa tabel baru:

    | Pilihan | Code | Display | System |
    |---|---|---|---|
    | Baik | `170968001` | Prognosis good | `http://snomed.info/sct` |
    | Cenderung Baik | `65872000` | Fair prognosis | `http://snomed.info/sct` |
    | Cenderung Tidak Baik | `67334001` | Guarded prognosis | `http://snomed.info/sct` |
    | Tidak Baik | `170969009` | Prognosis bad | `http://snomed.info/sct` |

    Saat disimpan, Code, Display, dan System pilihan ditulis ke `prognosis_code`, `prognosis_display`, `prognosis_system`. Saat edit, pilihan dicocokkan dari Code tersimpan.
6. **Tanggal Assesment** (date) dan **Jam Assesment** (time), wajib. Diisi dalam zona waktu pengguna, lalu disimpan dalam UTC.
7. **Investigasi** (bisa lebih dari satu baris, tombol "Tambah Investigasi" dan tombol hapus per baris):
   - Tipe Resource (select: Observation, Condition, Procedure, AllergyIntolerance, DiagnosticReport).
   - Observation, Condition, Procedure, AllergyIntolerance: Select2 data dari tabel sumber (bagian A3), dibatasi pasien + kunjungan terpilih, dan hanya data yang sudah punya ID SATUSEHAT (K4). Setelah dipilih, isian Keterangan terisi dari label data dan tetap bisa diubah.
   - DiagnosticReport: input teks Keterangan dan input teks Resource ID (sementara, karena fitur DiagnosticReport belum ada).
   - Select2 investigasi baru aktif setelah pasien dan kunjungan dipilih. Bila pasien atau kunjungan diganti, baris investigasi dikosongkan.
   - Keterangan untuk pengguna di bawah daftar investigasi (K2): "Untuk dikirim ke SATUSEHAT, minimal satu investigasi bertipe Observation atau DiagnosticReport. Condition, Procedure, dan AllergyIntolerance tetap disimpan, tetapi dikirim di luar `investigation` sesuai aturan SATUSEHAT."
8. **Status** (select, default lihat K9; `entered-in-error` hanya tersedia saat edit).
9. **Summary** (textarea, wajib karena kolom `NOT NULL`, maksimal 5.000 karakter).
10. **ID Clinical Impression** (`SatuSehatCode`) dan checkbox "Kirim ke SATUSEHAT" di bawahnya. Bila dicentang, isian ID dikosongkan dan menjadi readonly.

Edit: pasien dan kunjungan tampil readonly (K11). Isian lain sama dengan Tambah, dengan baris investigasi tersimpan.

## F. Validasi (server)
- Token CSRF, izin, dan isian wajib: pasien, kunjungan, tenaga kesehatan, tanggal dan jam assesment, status, summary. Referensi, kategori, dan prognosis boleh kosong saat simpan (K5).
- Pasien ada; kunjungan milik pasien; tenaga medis ada dan tidak dihapus (kecuali nilai lama saat edit); referensi ada bila dipilih.
- Prognosis, bila dipilih: harus salah satu dari 4 Code pada daftar tetap; nilai Display dan System diambil dari daftar, bukan dari input.
- Kategori, bila diisi: Nama/Display maksimal 255 karakter; Code maksimal 255 karakter (huruf, angka, titik, tanda hubung); System URL http(s) maksimal 255 karakter.
- Waktu assesment (K7): format tanggal dan jam valid; tidak sebelum waktu pendaftaran kunjungan, tidak di masa depan, dan tidak sebelum 03 Juni 2014.
- Status harus salah satu nilai enum; `entered-in-error` ditolak saat tambah.
- Investigasi: tipe harus salah satu enum; untuk 4 tipe pertama, ID harus milik data sumber pada pasien + kunjungan yang sama; DiagnosticReport: ID berisi huruf, angka, tanda hubung (maksimal 255) dan keterangan wajib; resource yang sama tidak boleh dipilih dua kali; keterangan maksimal 1.000 karakter.
- ID Clinical Impression manual: huruf, angka, tanda hubung, maksimal 255 karakter, unik.
- Karakter kontrol ditolak, spasi berlebih dirapikan (summary tetap mempertahankan baris baru).
- Duplikat (spesifikasi, K6): pasien + kunjungan + tenaga kesehatan + referensi yang sama tidak boleh tersimpan dua kali. Bila referensi kosong, duplikat dinilai dari pasien + kunjungan + tenaga kesehatan + Code kategori (hanya bila Code diisi).
- Saat simpan (satu transaksi):
  - `ClinicalImpressionCode` dibuat saat tambah berupa UUID v4 acak, diperiksa unik, dan tidak berubah saat edit.
  - `medicalPersonelName` disalin dari tenaga medis terpilih.
  - Edit mengganti seluruh baris investigasi dengan isian form.
  - `CreateAt`/`CreateBy` saat tambah, `UpdateAt`/`UpdateBy` saat edit (UTC).
  - Bila kirim dicentang tetapi data belum lengkap (bagian L), data lokal tetap tersimpan dan daftar kekurangan ditampilkan. Bila pengiriman gagal, data lokal tetap tersimpan dan pesan gagal beserta respons ditampilkan (pola Care Plan).

## G. Detail (izin `Detail Clinical Impression Resume`)
Bagian sesuai spesifikasi: Pasien, Kunjungan, Tenaga Kesehatan, Referensi Clinical Impression (nama referensi, nama, display, code, system), Prognosis (code, display, system), Clinical Impression (kode lokal, status, waktu assesment dalam zona waktu pengguna, summary, ID SATUSEHAT), list group investigasi (tipe, keterangan, resource ID), dan Metadata.

## H. Hapus (hard, izin `Hapus Clinical Impression Resume`)
- Pratinjau detail, lalu kalimat "Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?"
- Bila punya `SatuSehatCode`: GET resource, ubah `status` menjadi `entered-in-error`, lalu PUT. Bila gagal, penghapusan dibatalkan dan respons ditampilkan.
- `DELETE` baris clinical impression. Investigasi ikut terhapus lewat FK `ON DELETE CASCADE`.

## I. Export (izin `Export Clinical Impression Resume`)
- Modal menampilkan "Jumlah Data" dan angka `<h3>` di tengah (semua baris `clinical_impression`, teks biasa).
- Excel berisi semua baris tanpa batas: ID, kode lokal, ID SATUSEHAT, pasien (No.RM, nama, IHS), kunjungan (kode, tanggal, ID Encounter), tenaga kesehatan (nama, ID Practitioner), kategori (nama referensi, nama, display, code, system), prognosis (code, display, system), waktu assesment, status, summary, investigasi (digabung per baris: `tipe/ID - keterangan`), dan metadata. Kolom kode ditulis sebagai teks.

## J. Resource SATUSEHAT
Disusun mengikuti contoh payload lengkap dari pengguna:
```json
{
  "resourceType": "ClinicalImpression",
  "identifier": [{ "system": "http://sys-ids.kemkes.go.id/clinicalimpression/{org}", "use": "official", "value": "{ClinicalImpressionCode}" }],
  "status": "{status}",
  "code": { "coding": [{ "system": "{clinical_impression_system}", "code": "{clinical_impression_code}", "display": "{clinical_impression_display}" }] },
  "subject": { "reference": "Patient/{IHS pasien}", "display": "{nama pasien}" },
  "encounter": { "reference": "Encounter/{ID Encounter}", "display": "Kunjungan {nama pasien} tanggal {tanggal kunjungan}" },
  "effectiveDateTime": "{DatetimeAssesment, UTC YYYY-MM-DDThh:mm:ss+00:00}",
  "date": "{CreateAt, UTC}",
  "assessor": { "reference": "Practitioner/{id_practitioner}", "display": "{nama nakes}" },
  "problem": [{ "reference": "Condition/{resource_id}" }, { "reference": "AllergyIntolerance/{resource_id}" }],
  "investigation": [
    { "code": { "text": "{keterangan}" }, "item": [{ "reference": "DiagnosticReport/{resource_id}" }, { "reference": "Observation/{resource_id}" }] }
  ],
  "summary": "{summary}",
  "finding": [
    {
      "itemCodeableConcept": { "coding": [{ "system": "http://hl7.org/fhir/sid/icd-10", "code": "{diagnosis.icdCode}", "display": "{diagnosis.icdDescription}" }] },
      "itemReference": { "reference": "Condition/{resource_id}" }
    }
  ],
  "supportingInfo": [{ "reference": "Procedure/{resource_id}" }],
  "prognosisCodeableConcept": [{ "coding": [{ "system": "{prognosis_system}", "code": "{prognosis_code}", "display": "{prognosis_display}" }] }]
}
```
- **Investigation (K2):** Observation dan DiagnosticReport dikelompokkan per `keterangan` yang sama. Setiap kelompok menjadi satu `investigation` dengan `code.text` = keterangan, sama seperti contoh ("Pemeriksaan Sputum BTA").
- **Condition (K1):** dikirim di `problem` dan di `finding`, sama seperti contoh.
  - `finding.itemReference` = `Condition/{resource_id}`.
  - `finding.itemCodeableConcept` diambil dari data `diagnosis` yang punya `idCondition` tersebut. Hanya dikirim bila `icdVersion` = ICD10, dengan system `http://hl7.org/fhir/sid/icd-10`. Diagnosis ICD9/ICD11, atau ID Condition yang tidak ditemukan di tabel `diagnosis`, hanya dikirim sebagai `itemReference`.
- **AllergyIntolerance (K1):** dikirim di `problem` (FHIR mengizinkan Condition dan AllergyIntolerance pada `problem`; contoh hanya berisi Condition).
- **Procedure (K1):** dikirim di `supportingInfo` (contoh tidak memuat Procedure).
- Semua data investigasi tetap disimpan di `clinical_impression_investigation`, apa pun tempat pengirimannya.
- **`code`** (kategori) tidak ada di contoh. Dikirim hanya bila Code, Display, dan System kategori terisi (K5).
- **`description`** ada di contoh, tetapi tabel tidak punya kolom deskripsi, jadi tidak dikirim. `summary` dikirim dari kolom `summary`.
- **Waktu:** contoh memakai `+07:00`. Rencana ini tetap mengirim UTC (`+00:00`), sesuai ketentuan halaman resource SATUSEHAT dan fitur lain. Keduanya menunjuk waktu yang sama.
- Elemen tanpa data (misalnya `problem`, `finding`, atau `supportingInfo` kosong) tidak dikirim.
- **`prognosisCodeableConcept`** dari kolom prognosis (K3).
- Tambah: POST. Edit dengan checkbox dicentang: PUT bila ID sudah ada, POST bila belum (K10).
- Detail Clinical Impression (SATUSEHAT): GET `/ClinicalImpression/{id}`, ringkasan parameter dan JSON mentah.

## K. Modal Kirim (izin `Edit Clinical Impression Resume`)
- Menampilkan parameter yang akan dikirim (tabel ringkasan dan JSON).
- Bila lengkap: alert-success "data siap dikirim". Bila belum: alert-danger berisi daftar kekurangan dan tombol kirim nonaktif.

## L. Syarat Kelengkapan Kirim
- Organisasi aktif SATUSEHAT tersedia.
- IHS pasien terisi (`subject`, wajib).
- ID Encounter kunjungan terisi (`encounter`, wajib).
- `id_practitioner` tenaga medis terisi (K8).
- Minimal satu investigasi Observation atau DiagnosticReport (karena `investigation.code` wajib, K2). Pesan kekurangan menjelaskan alasannya.
- Prognosis sudah dipilih (K3).
- Kategori: boleh kosong semua (`code` tidak dikirim), tetapi bila salah satu diisi, ketiganya (Code, Display, System) harus lengkap (K5).
- Data berstatus `entered-in-error` tanpa ID tidak bisa dikirim.

## M. Ringkasan Keputusan
- **K1:** mengikuti contoh payload pengguna: Condition → `problem` dan `finding` (`itemReference`, plus `itemCodeableConcept` ICD-10 bila diagnosis ICD10), AllergyIntolerance → `problem`, Procedure → `supportingInfo`; semua tetap disimpan di tabel investigasi.
- **K2:** Observation/DiagnosticReport dikelompokkan per keterangan sebagai `investigation.code.text`; pengguna diberi keterangan di form dan di modal kirim.
- **K3:** prognosis memakai kolom baru `prognosis_code`, `prognosis_display`, `prognosis_system`, diisi dari select option berisi 4 pilihan SNOMED CT dari pengguna (Baik, Cenderung Baik, Cenderung Tidak Baik, Tidak Baik), tanpa tabel referensi baru; wajib saat kirim.
- **K4:** investigasi hanya dari data yang sudah punya ID SATUSEHAT.
- **K5:** referensi, kategori, dan prognosis boleh kosong saat simpan, agar pengisian tidak terhambat syarat SATUSEHAT.
- **K6:** tanpa referensi, duplikat dinilai dari pasien + kunjungan + nakes + Code kategori.
- **K7:** waktu assesment tidak sebelum pendaftaran kunjungan dan tidak di masa depan.
- **K8:** ID Practitioner wajib untuk kirim.
- **K9:** status default `completed`.
- **K10:** edit dengan checkbox kirim: PUT bila ID ada, POST bila belum.
- **K11:** pasien dan kunjungan terkunci saat edit.
- **K12:** salah tulis diperbaiki; isian Nama dan prognosis ditambahkan ke daftar Modal Tambah.
- **K13:** izin ditambahkan lewat UI.

### Usulan Awal (arsip)
- **K1 — Penempatan Condition, Procedure, AllergyIntolerance.** Menurut dokumentasi, `investigation.item` hanya menerima Observation, DiagnosticReport, dan beberapa resource lain, tetapi **tidak** Condition, Procedure, atau AllergyIntolerance. Usulan: tetap disimpan di `clinical_impression_investigation` seperti spesifikasi, tetapi saat dikirim:
  - Condition → `finding.itemReference`.
  - AllergyIntolerance → `problem`.
  - Procedure → `supportingInfo`.

  Alternatifnya, semua dikirim di `investigation.item`, dengan risiko ditolak SATUSEHAT.
- **K2 — `investigation.code` (wajib).** Tabel hanya punya `keterangan`. Usulan: Observation/DiagnosticReport dikelompokkan per keterangan, dan keterangan dikirim sebagai `investigation.code.text`. Akibatnya, data tanpa Observation atau DiagnosticReport tidak bisa dikirim (bagian L).
- **K3 — Prognosis.** Halaman resource menandai `prognosisCodeableConcept` wajib, tetapi tabel tidak punya kolom prognosis. Pilihan:
  - (a) Tidak dikirim dulu, dan dilihat apakah SATUSEHAT menolak saat uji kirim pertama (usulan).
  - (b) Anda menambahkan kolom prognosis (code, display, system) di tabel, lalu saya buat isiannya.
- **K4 — Investigasi hanya dari data yang sudah terkirim.** `resource_id` menyimpan ID SATUSEHAT, jadi Select2 hanya menampilkan data sumber yang sudah punya ID SATUSEHAT. Data yang belum terkirim tidak bisa dipilih. Setuju?
- **K5 — Referensi dan kategori.** Usulan: Referensi boleh dikosongkan, tetapi Nama, Code, Display, dan System kategori wajib diisi saat simpan (kolomnya `NOT NULL`, sama seperti K2 pada fitur Referensi Evaluasi Klinis). Alternatifnya, kategori boleh kosong saat simpan dan baru wajib saat kirim (pola Care Plan).
- **K6 — Duplikat tanpa referensi.** Aturan "pasien, kunjungan, nakes, dan referensi yang sama" tidak berlaku bila referensi kosong. Usulan: bila referensi kosong, duplikat dinilai dari pasien + kunjungan + nakes + Code kategori.
- **K7 — Waktu assesment.** Usulan: tidak boleh sebelum waktu pendaftaran kunjungan dan tidak boleh di masa depan (sama dengan Observation dan Imunisasi). `effectiveDateTime` = waktu assesment, `date` = `CreateAt`.
- **K8 — ID Practitioner wajib untuk kirim?** `assessor` tidak bertanda wajib di dokumentasi. Usulan: tetap wajib, sama dengan Care Plan (K13).
- **K9 — Status default** saat tambah. Usulan: `completed`.
- **K10 — Edit dengan checkbox kirim.** Usulan: PUT bila ID sudah ada, POST bila belum (sama dengan Care Plan).
- **K11 — Pasien dan kunjungan terkunci saat edit.** Usulan: ya, karena investigasi terikat pada pasien + kunjungan.
- **K12 — Salah tulis pada dokumen.** "clinicak impression" → clinical impression; "Rincian Sub-fiture" → Rincian Sub-feature; butir kosong "- " pada Keterangan; isian Nama kategori yang belum ada di daftar Modal Tambah (temuan A8). Boleh saya perbaiki?
- **K13 — Izin di database.** Keenam izin Clinical Impression Resume perlu ditambahkan ke tabel `service_feature` (lewat UI) sebelum fitur diuji.

## Jawaban Atas Keputusan
K1 : Sesuaikan dengan aturan SATUSEHAT dan data tetap disimpan
K2 : Ya, setuju. Beri keterangan kepada user tentang masalah itu
K3 : Opsi (b) saya telah memperbaharui database
K4 : Ya, setuju
K5 : Referensi bisa dikosongkan dulu, agar user tidak terkendala pengiriman satusehat pada saat pengisian
K6 : Ya, setuju
K7 : Ya, Setuju
K8 : Ya, setuju
K9 : Ya, setuju
K10 : Ya, setuju
K11 : Ya, setuju
K12 : Ya, perbaiki dokumen
K13 : Ya nanti saya input lewat Ui

## Catatan Saat Pembuatan
- Seluruh file pada bagian B sudah dibuat dan didaftarkan di `_partial/RoutingPage.php`, `_partial/Modal.php`, `_partial/RoutingJs.php` (termasuk daftar halaman Select2), dan `_partial/Head.php` (judul "Clinical Impression"). Kelas Select2 `.ci-resume-select2` ditambahkan di `assets/css/main.css` (versi CSS dinaikkan ke `v=45`). `_partial/Menu.php` tidak berubah.
- Label data sumber investigasi (Observation dan Procedure) menampilkan waktu dalam zona waktu pengguna, dihitung di PHP, bukan di SQL.
- Detail dan form edit menampilkan label data sumber setiap investigasi. Bila data sumber sudah tidak ditemukan (misalnya dihapus), detail memberi peringatan; investigasi tetap tersimpan.
- Resource ID investigasi (semua tipe, termasuk DiagnosticReport) menerima huruf, angka, tanda hubung, dan titik. Titik ikut diizinkan karena merupakan karakter sah pada ID resource FHIR.
- Prognosis dan kategori yang belum diisi disimpan sebagai string kosong. `SatuSehatCode` kosong disimpan sebagai string kosong karena kolomnya `NOT NULL`.
- Pengujian dilakukan dengan izin sementara (dihapus kembali) pada data pasien 2, kunjungan 1:
  - validasi tambah/edit;
  - duplikat per referensi dan per Code;
  - 6 tipe investigasi, termasuk penolakan resource dari kunjungan lain;
  - tabel, filter, dan urutan;
  - detail, form edit, dan form kirim (payload sesuai contoh pengguna);
  - kirim yang belum lengkap;
  - hapus (cascade investigasi), count, export, dan render halaman.
- Selama pengujian tidak ada POST/PUT ke SATUSEHAT. Satu-satunya permintaan ke SATUSEHAT adalah GET dengan ID palsu (detail SATUSEHAT dan pembatalan hapus saat GET gagal). Data uji sudah dihapus.
