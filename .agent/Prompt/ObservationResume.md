# Observation Resume
Merupakan fitur untuk mengelola hasil pemeriksaan medis pasien berdasarkan kunjungan. Obervation resume disimpan pada tabel `observation_result`.
Dalam satu kunjungan pasien memungkinkan dilakukan beberapa jenis pemeriksaan beberapa kali (1-n).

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
Ijin Akses fitur ini menggunakan `feature_category: Observation Resume` sesuai yang tertulis pada `DB/service_feature.json`

## Tabel Yang Terlibat
- `observation_result`
- `observation_reference`
- `patient`
- `encounter`
- `medical_personel`

## Referensi
Jika menemukan perubahan atau anda belum membacanya sama skelai pada beberap file ini maka baca ulang dan pelajari.
- `.agentrules`                   : sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- `DB/service_feature.json`       : untuk memahami referensi ijin akses fitur.
- `.agent/Allergen.CodingRules.md`: untuk memahami aturan penulisan coding.
- `.agent/Allergen.CodingSkill.md`: untuk memahami kemampuan penulisan script yang benar.
- `DB/schema.sql`                 : untuk memahami struktur tabel pada database.

## Style
- Form :
  - Gunakan style tampilan form yang berjajar secara vertikal.
  - Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

## Validasi
- Lakukan Validasi Mandatori sesuai struktur database
- Untuk atribut `medicalPersonelId` pada saat insert atau edit tetap wajib diisi.
- Sebagai antisipasi jika `medicalPersonelId` pada tabel `medical_personel` dihapus maka setidaknya masih memiliki record hasil pemeriksaan dengan informasi `medicalPersonelName`.
- Nama tenaga medis, diambil dari kolom `name` tabel `medical_personel`, kecuali jika record sudah dihapus maka tampilkan dari kolom `medicalPersonelName` tabel `observation_result`.

## Persiapan
- Pastikan fitur ditulis di `_Page/ObservationResume`
- Membuat halaman utama di `_Page/ObservationResume/ObservationResume.php` yang berisikan :
  - Tombol Export
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data `Observation Resume`
  - Pagging

- Membuat tampilan modal `_Page/ObservationResume/ModalObservationResume.php` yang berisikan :
  - Modal Form Filter
  - Modal Tambah 
  - Modal Detail 
  - Modal Edit/Ubah 
  - Modal Hapus 
  - Modal Export 

- Membuat script Jquery/Javascript `_Page\ObservationResume\ObservationResume.js` yang berfungsi untuk handle proses berikut:
  - Tampilan Tabel, Filter dan Pagging.
  - List Option Select2 Pasien
  - List Option Kunjungan
  - List Option Kategori Pemeriksaan
  - List Option Jenis Pemeriksaan
  - Handdle Tipe Form Berdasarkan Referensi Jenis Pemeriksaan.
  - Handdle Submit Tambah Pemeriksaan.
  - Handdle Form dan Submit Edit
  - Handdle Menampilkan Detail Hasil Pemeriksaan.
  - Handdel Form dan Submit Hapus Data
  - Handdle Form dan Submit Export

- Membuat Script PHP untuk handle proses berikut:
  - Menampilkan baris tabel data berdasarkan filter dan pagging.
  - Menampilkan list pasien
  - Menampilkan list kunjungan berdasarkan pasien
  - Menampilkan list kategori pemeriksaan
  - Menampilkan list jenis pemeriksaan berdasarkan kategori pemeriksaan
  - Proses Insert Data
  - Menampilkan detail data.
  - Proses Edit Data
  - Proses Hapus Data
  - Proses Export data ke excel

## Tabel Data
Secara default, data diurutkan berdasarkan `observationResumeId` dengan cara `descanding`. Sehingga data yang ditampilkan secara default adalah dari data terbaru ke data yang paling lama.

**Kolom Tabel Yang Ditampilkan :**
- No            : Nomor Urut Data
- No.RM         : `noMedicalRecord` dari tabel `patient`
- Nama Pasien   : `name` dari tabel `patient`
- Tgl.Kunjungan : `registrationDatetime` dari tabel `encounter` menggunakan format dd/mm/YYYY H  : i T (Zona waktu lokal user)
- Waktu Periksa : `observationAt` dari tabel `observation_result` menggunakan format dd/mm/YYYY H: i T (Zona waktu lokal user)
- Kategori      : `categoryName` dari tabel `observation_reference`
- Pemeriksaan   : `observationName` dari tabel `observation_reference`
- ID Observation: `satuSehatCode` dari tabel `observation_result`
- Opsi          : Menampilkan Dropdown Detail, Edit dan Hapus (Setiap opsi disertai icon bootstrap yang relevan)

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

**Pemeriksaan  :**
- Text Berwarna secondary
- Dapat Di click dan menampilkan modal detail Observation (Lihat Fitur Observation).

**ID Observation  :**
- Jika sudah memiliki record `satuSehatCode` maka tampilkan text berwarna hijau (success)
- Dapat di click dan menampilkan modal detail observation dari resource observation SATUSEHAT.

## Modal Tambah Observation Resume
- Pilih Pasien (Seect2)
- Pilih Kunjungan berdasarkan Pasien (Select Option)
- Pilih Kategori Pemeriksaan (Select Option)
- Pilih Jenis Pemeriksaan Berdasarkan kategori pemeriksaan (Select Option)
- Pilih Tenaga Medis (Seect2)
- Isi Tanggal Pemeriksaan dan Jam Pemeriksaan. (Default tanggal dan jam sekarang sesuai format timezone user).
- Isi hasil pemeriksaan (Form sesuai tipe data)
- Isi Keterangan (textarea)

## Proses Tambah/Simpan Pemeriksaan
- Sistem melakukan validasi mandatory.
- Sistem melakukan validasi tipe dan karakter.
- Sanitasi
- Lakukan mapping tipe data berdasaken referensi pemeriksaan yang dipilih `observation_reference`
- Tetapkan Interpertasi `observation_reference_age`, `observation_reference_coded` dan `observation_reference_range` (Jika Ada)
- Simpan data ke database

## Modal Edit
- Form Edit Hapir sama dengan form tambah, hanya saja pasien dan kunjungan permanen tidak bisa diubah.
- Menampilkan tipe form terbaru sesuai `observation_reference`.

## Proses Edit
- Proses edit melakukan interpertasi ulang pada `observation_reference_age`, `observation_reference_coded` dan `observation_reference_range` (Jika Ada)
- Mencatat waktu dan user yang melakukan perubahan.

## Modal Detail
Modal detail menampilkan informasi
- Informasi Pasien
- Informasi Kunjungan
- Informasi Waktu Pemeriksaan dan Tenaga Kesehatan
- Informasi Pemeriksaan dan Hasil
- Metadata

## Modal Hapus
- **[Rekomendasi]** Menampilkan preview: No.RM, Nama Pasien, Tgl.Kunjungan, Waktu Periksa, Kategori, Pemeriksaan, Hasil (beserta satuan dan interpretasi), Tenaga Medis, dan ID Observation.
- **[Rekomendasi]** Pesan di dalam `alert-danger`: "Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?"
- **[K5]** Bila `satuSehatCode` sudah terisi, tampilkan tambahan `alert-warning`: status resource Observation di SATUSEHAT akan diubah menjadi `entered-in-error` sebelum data lokal dihapus.

## Proses hapus
- **[Rekomendasi]** Izin `Hapus Observation Resume`, token CSRF, ID diambil dari POST dan dicek keberadaannya (baris dikunci `FOR UPDATE`).
- **[K5]** Bila `satuSehatCode` terisi: ambil resource `GET /fhir-r4/v1/Observation/{id}`, ubah `status` menjadi `entered-in-error`, lalu `PUT /fhir-r4/v1/Observation/{id}`. Baru setelah SATUSEHAT berhasil, data lokal dihapus (lihat K11 untuk kondisi gagal).
- **[Rekomendasi]** Hard delete (`DELETE FROM observation_result`), karena tabel tidak memiliki kolom status.
- **[Rekomendasi]** Respons JSON berbahasa Inggris; bila SATUSEHAT menolak, respons lengkapnya ditampilkan di modal (pola General Consent). Tabel dimuat ulang setelah berhasil.

## Modal Export
- **[Rekomendasi]** Menampilkan jumlah seluruh baris `observation_result` (teks tebal di tengah) dan peringatan bahwa seluruh data diekspor tanpa filter, mengikuti pola Export Allergy dan General Consent.

## Proses Export
- **[Rekomendasi]** Izin `Export Observation Resume`, PhpSpreadsheet, seluruh baris diurutkan `observationResumeId` DESC, semua sel ditulis sebagai teks eksplisit.
- **[Rekomendasi]** Kolom: No, ID, No.RM, ID IHS Pasien, NIK, Nama Pasien, Gender, Tanggal Lahir, Kode Kunjungan, ID Encounter, Tgl Kunjungan, Tujuan, Usia Saat Periksa, Waktu Periksa, Kategori, Kode Kategori, Pemeriksaan, Kode Pemeriksaan (LOINC), Tipe Hasil, Hasil, Satuan, Kelompok Usia, Interpretasi (label), Kode Interpretasi, Kesimpulan, Normal (Ya/Tidak), Tenaga Medis, Keterangan, ID Observation, Dibuat Pada/Oleh, Diubah Pada/Oleh. Waktu ditampilkan di zona waktu pengguna.

---

# Rencana Pengembangan (Rekomendasi, diperbarui sesuai jawaban K1–K8)
Bagian ini adalah rekomendasi hasil pembacaan `.agentrules`, `DB/schema.sql`, `DB/service_feature.json`, database yang berjalan, serta fitur Observation, Allergy, General Consent, Kunjungan, dan Pasien. Pertanyaan yang masih terbuka dikumpulkan pada **bagian 10 (K9–K11)**.

## 1. Struktur Database (sudah sinkron, K8)
- `DB/schema.sql` sudah sama dengan database yang berjalan untuk tabel `observation_result`:
  - `medicalPersonelId int UNSIGNED DEFAULT NULL` dengan foreign key `observation_result_to_medical_personel` → `medical_personel` `ON DELETE SET NULL`.
  - `medicalPersonelName varchar(255) NOT NULL` (nama tenaga medis yang memeriksa, disalin saat simpan).
- Aturan foreign key yang berpengaruh pada fitur:
  - `patientId` → `patient`: `CASCADE` (pasien dihapus, hasil ikut terhapus).
  - `observationReferenceId` → `observation_reference`: `CASCADE` (lihat K9).
  - `encounterId` → `encounter`: `RESTRICT` (kunjungan yang sudah punya hasil pemeriksaan **tidak dapat dihapus** dari fitur Kunjungan).
  - `InterpertationByAge/Coded/Range`: `SET NULL` (baris rujukan dihapus, hasil tetap ada tanpa interpretasi).
  - `medicalPersonelId`: `SET NULL` (karena itu `medicalPersonelName` wajib disimpan).

## 2. Izin Akses (`feature_category: Observation Resume`)
| Fitur | Dipakai untuk |
|---|---|
| List Observation Resume | Halaman, tabel, filter, list Select2/option |
| Tambah Observation Resume | Form dan proses tambah (termasuk kirim ke SATUSEHAT bila dicentang) |
| Detail Observation Resume | Modal detail dan detail resource SATUSEHAT |
| Edit Observation Resume | Form dan proses edit (termasuk kirim/perbarui ke SATUSEHAT bila dicentang) |
| Hapus Observation Resume | Form dan proses hapus (termasuk ubah status di SATUSEHAT) |
| Export Observation Resume | Count dan proses export |
- Klik No.RM memakai detail fitur Pasien (`_Page/Pasien/FormDetail.php`, izin `List Patient`).
- Klik Tgl.Kunjungan memakai detail fitur Kunjungan (`_Page/Kunjungan/FormDetail.php`, izin `Detail Encounter`).
- Klik Pemeriksaan memakai detail fitur Observation (`_Page/Observation/FormDetail.php`, izin `Detail Observation Reference`).
- Klik ID Observation memakai izin `Detail Observation Resume`.
- Pengguna tanpa izin terkait hanya melihat teks biasa (tidak dapat diklik). Dropdown Opsi hanya memuat aksi yang diizinkan.

## 3. Struktur File `_Page/ObservationResume/`
| File | Fungsi |
|---|---|
| `Common.php` | Helper fitur (prefix `observationResume*`), memakai ulang helper Pasien/Kunjungan (escape, JSON, format waktu, usia, tujuan, gender) |
| `ObservationResume.php` | Halaman utama: tombol Export, Filter, Tambah, card tabel, paging |
| `ModalObservationResume.php` | Modal Filter, Tambah, Detail, Edit, Hapus, Export, Detail Pasien, Detail Kunjungan, Detail Referensi Pemeriksaan, Detail Observation SATUSEHAT |
| `ObservationResume.js` | Seluruh handler halaman (tanpa JS inline) |
| `TabelObservationResume.php` | Baris tabel + paging + filter |
| `Select2ObservationResume.php` | `type=pasien` dan `type=tenaga-medis` (10 data per halaman, infinite scroll) |
| `ListKunjungan.php` | Option kunjungan berdasarkan pasien |
| `ListKategori.php` | Option kategori (DISTINCT `categoryName` dari `observation_reference` aktif) |
| `ListPemeriksaan.php` | Option pemeriksaan berdasarkan kategori (aktif saja) |
| `FormHasil.php` | Fragmen input hasil sesuai `resultType` referensi terpilih |
| `FormTambahObservationResume.php` / `FormEditObservationResume.php` / `FormFields.php` | Form tambah/edit (field dipakai bersama) |
| `ProsesTambahObservationResume.php` / `ProsesEditObservationResume.php` | Proses simpan + kirim SATUSEHAT (opsional), sesuai endpoint di `service_feature.json` |
| `DetailObservationResume.php` | Isi modal detail |
| `DetailSatuSehatObservationResume.php` | Detail resource Observation SATUSEHAT (`GET /fhir-r4/v1/Observation/{id}`) |
| `FormHapusObservationResume.php` / `ProsesHapusObservationResume.php` | Preview dan proses hapus |
| `CountExport.php` / `ProsesExportObservationResume.php` | Jumlah data dan file Excel |
- Pendaftaran halaman: `_partial/RoutingPage.php`, `_partial/Modal.php`, `_partial/RoutingJs.php` (termasuk daftar halaman Select2), `_partial/Head.php` (judul), dan README. Menu `Rekam Medis → Observation` sudah mengarah ke `Page=ObservationResume` (`_partial/Menu.php`).

## 4. Tabel Data
- Kolom sesuai spesifikasi: No, No.RM, Nama Pasien, Tgl.Kunjungan, Waktu Periksa, Kategori, Pemeriksaan, ID Observation, Opsi. **Tidak ada kolom Hasil (K1)**; hasil dilihat lewat modal Detail.
- Teks dipotong 20 karakter + `...` di **belakang** teks (sesuai keputusan di fitur Observation), teks lengkap di atribut `title`.
- ID Observation kosong ditampilkan `-`.
- Filter mengacu pada kolom tabel: jumlah baris, dasar urutan, tipe urutan, kategori, pemeriksaan, rentang waktu periksa (dari–sampai, zona waktu pengguna dikonversi ke UTC), status ID Observation (ada/belum), dasar pencarian, dan kata kunci.

## 5. Form Tambah dan Edit
- Urutan field vertikal:
  1. Pasien (Select2 AJAX, cari No.RM/Nama/NIK).
  2. Kunjungan berdasarkan pasien (select option, label "dd/mm/YYYY H:i T – Tujuan"); nonaktif sebelum pasien dipilih.
  3. Kategori Pemeriksaan (select option, dari referensi aktif).
  4. Jenis Pemeriksaan berdasarkan kategori (select option); nonaktif sebelum kategori dipilih.
  5. Tenaga Medis (Select2 AJAX, hanya `medical_personel.status <> 0`, sama seperti Allergy).
  6. Tanggal dan Jam Pemeriksaan (`date` + `time`, default sekarang di zona waktu pengguna).
  7. Hasil Pemeriksaan (dimuat dari `FormHasil.php` setiap jenis pemeriksaan berubah).
  8. Keterangan (`OtherDetail`, textarea).
  9. **ID Observation (K4):** input teks `satuSehatCode` (maks. 50 karakter), di bawahnya checkbox "Kirim data ke *resource Observation* SATUSEHAT" (pada edit yang sudah memiliki ID: "Perbarui data pada …"). Bila dicentang, input ID Observation menjadi readonly dan dikosongkan, lalu terisi otomatis dari respons SATUSEHAT. Bila tidak dicentang, data tidak dikirim dan ID Observation dapat diisi manual. Pola sama dengan form Allergy.
- Input hasil berdasarkan `resultType` referensi:
  | resultType | Input | Kolom simpan |
  |---|---|---|
  | Numeric | text angka bulat (titik ribuan otomatis, seperti Medication) | `resultNumeric` |
  | Decimal | text angka desimal (titik ribuan, koma desimal, maks. 2 angka) | `resultDecimal` |
  | Coded | select option dari `observation_reference_coded` yang sesuai gender & usia pasien | `resultCoded` (= `valueResult`) |
  | Boolean | select option Ya/Tidak dari `observation_reference_coded` (nilai `true`/`false`) | `resultCoded` |
  | Text | textarea | `resultText` |
  
  Satuan (`unitName`) ditampilkan di samping input Numeric/Decimal. Kolom hasil lain disimpan `NULL`.
- Edit: pasien dan kunjungan ditampilkan readonly. Form hasil memakai tipe referensi terbaru; bila tipe referensi sudah berubah sejak data disimpan, tampilkan `alert-warning` dan hasil lama sebagai keterangan agar pengguna mengisi ulang.

## 6. Proses Tambah dan Edit
1. Izin + token CSRF.
2. Validasi mandatori: pasien, kunjungan, referensi pemeriksaan, tenaga medis (`medicalPersonelId` tetap wajib), tanggal, jam, dan hasil.
3. Validasi relasi:
   - kunjungan harus milik pasien yang dipilih (edit: pasien & kunjungan diambil dari data tersimpan, bukan dari input),
   - referensi pemeriksaan harus berstatus aktif (lihat K9 untuk edit),
   - tenaga medis harus ada dan bukan berstatus dihapus.
4. Validasi tipe dan karakter:
   - Numeric: bilangan bulat dalam batas `int`,
   - Decimal: maks. 13 digit bulat + 2 desimal (`decimal(15,2)`),
   - Coded/Boolean: nilai harus terdaftar pada `observation_reference_coded` milik referensi tersebut yang sesuai gender & kelompok usia pasien,
   - Text dan `OtherDetail`: maks. 65.535 byte (`text`),
   - ID Observation manual: huruf, angka, tanda hubung, maks. 50 karakter,
   - **Waktu periksa (K6):** wajib valid dan **tidak boleh sebelum waktu pendaftaran kunjungan**. Waktu setelah pendaftaran selalu diterima (contoh rawat inap: daftar tanggal 1, diperiksa tanggal 2, 3, dst.).
5. Sanitasi: trim, normalisasi angka format Indonesia, simpan teks apa adanya (escape saat ditampilkan).
6. Interpretasi otomatis (server):
   - **Usia:** bila `allowAge = 1`, hitung usia pasien pada `observationAt` lalu cari baris `observation_reference_age` yang cocok (satuan Hari/Bulan/Tahun) → `InterpertationByAge`.
   - **Gender:** bila `allowSex = 1`, cari baris dengan `groupGender` = gender pasien; bila tidak ada, pakai `All`. Bila `allowSex = 0`, pakai `All`.
   - **Coded** (`InterpretationType = Coded`): baris coded dengan `valueResult` terpilih pada kelompok usia/gender tersebut → `InterpertationByCoded`.
   - **Range** (`InterpretationType = Range`, K2): baris range pada kelompok usia/gender tersebut yang memuat nilai hasil `x` → `InterpertationByRange`:
     - `Less`: `x < maxValue` (batas atas),
     - `More`: `x > minValue` (batas bawah),
     - `Between`: `minValue <= x <= maxValue`.
   - **Tanpa interpretasi (K3):** bila tidak ada kelompok usia, nilai rujukan, atau `InterpretationType = None` (contoh tinggi badan, berat badan), data tetap disimpan apa adanya **tanpa peringatan**; kolom interpretasi yang tidak cocok bernilai `NULL`.
7. Simpan `medicalPersonelName` = `medical_personel.name` saat disimpan.
8. Tambah: `createAt`, `updateAt` = UTC sekarang, `createBy`, `updateBy` = akun login. Edit: hanya `updateAt` dan `updateBy`; interpretasi dihitung ulang.
9. **Kirim SATUSEHAT (K4)** bila checkbox dicentang, setelah data lokal tersimpan:
   - Tambah atau edit tanpa ID: `POST /fhir-r4/v1/Observation`; ID dari respons disimpan ke `satuSehatCode`.
   - Edit yang sudah memiliki ID: ID lama dipertahankan dan resource diperbarui dengan `PUT /fhir-r4/v1/Observation/{id}`.
   - Pemeriksaan kelengkapan dilakukan **sebelum** menyimpan (lihat bagian 9); bila kurang, seluruh proses ditolak dengan daftar kekurangan.
   - Bila SATUSEHAT menolak, data lokal tetap tersimpan (pola Allergy) dan respons lengkap SATUSEHAT ditampilkan di modal. Pengguna dapat mengirim ulang lewat form edit.
10. Respons JSON berbahasa Inggris.

## 7. Modal Detail
- **Informasi Pasien:** No.RM, ID IHS, NIK, Nama, Gender, Tanggal Lahir, Usia Saat Periksa.
- **Informasi Kunjungan:** Kode Kunjungan, ID Encounter, Tanggal (dd/mm/YYYY H:i T), Tujuan.
- **Waktu dan Tenaga Kesehatan:** Waktu Periksa, Tenaga Medis (nama dari `medical_personel.name`; bila sudah terhapus pakai `medicalPersonelName` disertai keterangan "data tenaga medis sudah dihapus"), Kategori tenaga medis, ID Practitioner.
- **Pemeriksaan dan Hasil:** Kategori, Pemeriksaan, Kode/Display/System LOINC, Tipe Hasil, Hasil + satuan, Kelompok Usia, Interpretasi (label, display, kode, sistem, kesimpulan, normal/tidak; "-" bila tidak ada), Keterangan.
- **Metadata:** ID Observation, Dibuat (waktu & akun), Diubah (waktu & akun).

## 8. Detail Observation SATUSEHAT
- Klik ID Observation (hijau) → `GET /fhir-r4/v1/Observation/{satuSehatCode}`: ringkasan data lokal, ringkasan resource (status, kategori, kode, subject, encounter, performer, waktu, nilai, interpretasi), dan respons JSON lengkap. Bila gagal, respons SATUSEHAT ditampilkan utuh.

## 9. Resource Observation yang Dikirim (K4)
| Elemen | Sumber |
|---|---|
| `resourceType` / `status` | `Observation` / `final` (hapus: `entered-in-error`, K5) |
| `identifier` | `http://sys-ids.kemkes.go.id/observation/{Organization ID}` dengan nilai `observationResumeId` |
| `category` | `categoryCode`, `categoryDisplay`, `categorySystem` referensi |
| `code` | `observationCode`, `observationDisplay`, `observationSystem` referensi (LOINC) |
| `subject` | `Patient/{ID IHS pasien}` |
| `encounter` | `Encounter/{ID Encounter kunjungan}` |
| `performer` | `Practitioner/{id_practitioner}` tenaga medis |
| `effectiveDateTime` / `issued` | `observationAt` (UTC, format ISO 8601) |
| `valueQuantity` | Numeric/Decimal: nilai + `unitDisplay`/`unitCode`/`unitSystem` referensi |
| `valueCodeableConcept` | Coded: `codeResult`/`displayResult`/`systemResult` baris coded terpilih |
| `valueBoolean` | Boolean: `true`/`false` (lihat K10) |
| `valueString` | Text: `resultText` |
| `interpretation` | Range: `InterpertationCode`/`InterpertationDisplay`/`InterpertationSystem`; tidak dikirim bila tanpa interpretasi |
| `note` | `OtherDetail` bila diisi |
- Kelengkapan yang diperiksa sebelum kirim: ID IHS pasien, ID Encounter kunjungan, ID Practitioner tenaga medis, kode & sistem pemeriksaan, kode kategori, kode/sistem nilai (Coded) atau satuan (Numeric/Decimal), kredensial SATUSEHAT aktif beserta Organization ID.

## 10. Pertanyaan Lanjutan
- **K9 — Referensi pemeriksaan yang dihapus (lanjutan K7).** Saat ini fitur Observation menghapus referensi dalam dua tahap: hapus pertama hanya mengubah `status` menjadi Deleted (baris tetap ada, sehingga `CASCADE` tidak berjalan dan hasil pemeriksaan **tidak** ikut terhapus), dan hapus permanen **ditolak** selama referensi masih dipakai di `observation_result`. Artinya hasil pemeriksaan dengan referensi berstatus Deleted tetap ada. Pilihan:
  - (a) Biarkan fitur Observation seperti sekarang; di Observation Resume, data dengan referensi Deleted tetap tampil dan dapat diedit tanpa mengganti jenis pemeriksaan (rekomendasi, menjaga hasil pasien).
  - (b) Ubah fitur Observation agar hapus permanen diizinkan walaupun dipakai, sehingga hasil pemeriksaan ikut terhapus sesuai `CASCADE`.
- **K10 — Nilai Boolean ke SATUSEHAT.** Kirim sebagai `valueBoolean` (rekomendasi), atau sebagai `valueCodeableConcept` dari baris coded `true`/`false` bila baris tersebut memiliki kode FHIR?
- **K11 — Hapus saat SATUSEHAT gagal (K5).** Bila perubahan status ke `entered-in-error` ditolak atau SATUSEHAT tidak dapat dihubungi: (a) batalkan penghapusan lokal dan tampilkan respons SATUSEHAT (rekomendasi, agar data lokal dan SATUSEHAT tetap sinkron), atau (b) tetap hapus data lokal?
- **K12 — Batas range yang bersentuhan (akibat K2).** Validasi tumpang tindih di fitur Observation (`ProsesReferensiRange.php`) mengizinkan dua range berbagi batas, misalnya Between 70–100 dan Between 100–120. Dengan aturan K2 (Between inklusif), nilai 100 cocok dengan keduanya. Pasangan Less 70 + Between 70–100 dan Between 70–100 + More 100 tetap aman. Pilihan:
  - (a) Perketat validasi di fitur Observation: dua range **Between** tidak boleh berbagi batas yang sama (rekomendasi).
  - (b) Biarkan validasi; bila lebih dari satu range cocok, Observation Resume memilih range pertama berdasarkan urutan `minValue` terkecil.

# Jawaban Atas Keputusan Yang Diambil
K1 : Jangan tambahkan kolom hasil, biar user click detail untuk mengetahui hasilnya.
K2 : Aturan Less berarti x < Batas Atas, More berarti x > Batas Bawah, Between berati Batas Bawah <= x <= Batas atas (Catat ini dalam README.md).
K3 : Jika tidak ada interpertasi tetap simpan apa adanya tanpa peringatan. Misalnya tinggi badan. dan berat badan. Ini disimpan apadanya.
K4 :Tambahkan 1 form ID Observation, dan checkbox di bawahnya untuk memutuskan apakah dikirim atau tidak. Jika di check maka form readonly dan kosongkan. Jika tidak maka data tidak dikirim ke satusehat.
K5 : Data tetap dihapus, dan lakukan update status ke resource satusehat.
K6 : Waktu periksa hanya tidak boleh kurang dari waktu pendaftaran, namun masih memungkinkan lebih dari waktu pendaftaran. Misalnya Pasien rawat inap, daftar tanggal 1 dan diperiksa tanggal 2-3 dan seterusnya.
K7 : Tidak, jika data referensi dihapus maka data observation_result akan ikut terhapus, lihat relasi pada `observation_result_to_observation_reference`.
K8 : Saya telah memperbaharui sedikit struktur tabel, pelajari ulang agar kita sinkron.


# Jawaban Lanjutan
- K9 : Ubah fitur observasi supaya hapus permanen tetap diizinkan
- K10 : Kirim sebagai `valueBoolean`
- K11 : Ya batalkan penghapusan jika gagal melakukan update ke satusehat.
- K12 : Perketat validasi supaya dua range `between` tidak boleh berbagi batas.

