# Observation
Merupakan fitur untuk mengelola data **Referensi Pemeriksaan** pada tabel `observation_reference` beserta paramter yang terikat.

## Tabel Yang Terlibat
- `observation_reference` : Data utama referensi pemeriksaan
- `observation_reference_age` : Referensi Kategori/Kelompok Usia yang terikat 
- `observation_reference_coded` : Referensi Coded ketika `resultType` pada `observation_reference` bernilai `Coded`
- `observation_reference_range` : Referensi Nilai Rujukan (Kelompok Normal) ketika `resultType` pada `observation_reference` bernilai `Numeric` atau `Decimal`

## Referensi
Jika menemukan perubahan atau anda belum membacanya sama skelai pada beberap file ini maka baca ulang dan pelajari.
- `.agentrules`                   : sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- `DB/service_feature.json`       : untuk memahami referensi ijin akses fitur.
- `.agent/Allergen.CodingRules.md`: untuk memahami aturan penulisan coding.
- `.agent/Allergen.CodingSkill.md`: untuk memahami kemampuan penulisan script yang benar.
- `DB/schema.sql`                 : untuk memahami struktur tabel pada database.

## Persiapan
- Pastikan fitur ditulis di `_Page/Observation`
- Membuat halaman utama di `_Page/Observation/Observation.php` yang berisikan :
  - Tombol Export
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data `Referensi Pemeriksaan`
  - Pagging

- Membuat tampilan modal `_Page/Observation/ModalObservation.php` yang berisikan :
  - Modal Form Filter
  - Modal Tambah `Referensi Pemeriksaan`
  - Modal Detail `Referensi Pemeriksaan`
  - Modal Edit/Ubah `Referensi Pemeriksaan`
  - Modal Hapus `Referensi Pemeriksaan`
  - Modal Export `Referensi Pemeriksaan`
  - Modal Referensi Usia
  - Modal Referensi Coded
  - Modal Referensi Range

- Membuat script Jquery/Javascript `_Page\Observation\Observation.js` yang berfungsi untuk handle proses berikut:
  - Handdle tampilan tabel, filter dan pagging.
  - ~~Handdle generate kode pemeriksaan (`observationCode`)~~ (dihapus, lihat **K2**)
  - Handdle form tambah data dan submit data.
  - Handdle form edit data dan submit edit data.
  - Handdform delete dan submit delete.
  - Handdle notifikasi toast setiap proses berhasil.
  - Handdle Proses Export
  - Handdle select2 pencarian `categoryName` dari tabel `observation_reference` secara distinct
  - Handdle select2 pencarian `unitName` dari `unit_reference`

- Membuat Script PHP untuk handle proses berikut:
  - Menampilkan baris tabel data.
  - Proses submit tambah, edit dan delete data.
  - Proses Export data ke excel

## Style
- Form :
  - Gunakan style tampilan form yang berjajar secara vertikal.
  - Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

## Validasi
- Validasi Data Duplikat :
  - `observationName` 
  - `observationCode`
  - `observationDisplay`

- Lakukan validasi tipe data :
  - `categorySystem`   : Hanya boleh URL Valid
  - `observationSystem`: Hanya boleh URL Valid
  - `unitSystem`       : Hanya boleh URL Valid

## Referensi System
Berikut ini adalah system reference yang digunakan secara default.
- `categorySystem`   : `http://terminology.hl7.org/CodeSystem/observation-category`
- `observationSystem`: `http://loinc.org`
- `unitSystem`       : `http://unitsofmeasure.org`

## Tabel Data
Secara default, data diurutkan berdasarkan `observationReferenceId` dengan cara `descanding`. Sehingga data yang ditampilkan secara default adalah dari data terbaru ke data yang paling lama.

**Kolom Tabel Yang Ditampilkan :**
- No                  : Nomor Urut Data
- Nama Pemeriksaan    : `observationName`
- Kategori Pemeriksaan: `categoryName`
- Satuan/Unit         : `unitName`
- Tipe Hasil          : `resultType`
- Interpertasi        : `InterpretationType`
- Gender              : `allowSex`
- Kelas Usia          : `allowAge`
- Status              : `status`
- Opsi                : Menampilkan Dropdown Detail, Edit dan Hapus (Setiap opsi disertai icon bootstrap yang relevan)

**Cara Text Record Ditampilkan :**
- Panjang text yang ditampilkan maksimal 20 karakter. 
- Jika lebih, potong dan tambahkan titik tiga (...) didepan. 
- Tampilkan record lengkapnya pada atribut `title`.

**Nama Pemeriksaan :**
- Text berwarna `primary`.
- Dapat di click.
- Menampilkan detail referensi pemeriksaan.

**Tipe Hasil**
- Untuk tipe `Boolean` dan `Coded` wajib memiliki nilai pada tabel `observation_reference_coded`. 
- Jika tidak memiliki record pada tabel tersebut text menjadi `text-danger` dan atribut title menjelaskan masalahnya.
- Untuk tipe `Boolean` dan `Coded` wajib memiliki nilai `Coded` pada kolom `InterpretationType`. 
- Jika tidak sesuai maka text menjadi `text-danger` dan atribut title menjelaskan masalahnya.

**Interpertasi**
- Untuk `InterpretationType` bernilai `Range`, namun belum memiliki record pada `observation_reference_range` maka `text-danger`
- Untuk `InterpretationType` bernilai `Range`, dapat di click dan menampilkan `Modal Referensi Range`
- Untuk `InterpretationType` bernilai `Coded`, namun belum memiliki record pada `observation_reference_coded` maka `text-danger`
- Untuk `InterpretationType` bernilai `Coded`, dapat di click dan menampilkan `Modal Referensi Coded`

**Gender**
- Jia 0 maka tampilkan text `Unclassified` dengan `badge-secondary`
- Jia 1 maka tampilkan text `Classified` dengan `badge-success`

**Kelas Usia**
- Jika 0 maka tampilkan text `Unclassified` dengan `badge-secondary`
- Jika 1 wajib memiliki record pada tabel `observation_reference_age`
  - Jika belum memiliki record tampilkan text `No Record` dengan `badge-danger`, clickable, menampilkan `Modal Referensi Usia` 
  - Jika sudah memiliki record tampilkan text `Classified` dengan `badge-success`, clickable, menampilkan `Modal Referensi Usia` 

**Status**
- Jia 0 maka tampilkan text `Deleted` dengan `badge-danger`
- Jia 1 maka tampilkan text `Active` dengan `badge-success`

## Keterangan Parameter

### Referensi Kategori Pemeriksaan
Berikut ini adalah data default referensi kategori pemeriksaan
```
[
  {
    "name": "Riwayat Sosial",
    "system": "http://terminology.hl7.org/CodeSystem/observation-category",
    "code": "social-history",
    "display": "Social History"
  },
  {
    "name": "Tanda Vital",
    "system": "http://terminology.hl7.org/CodeSystem/observation-category",
    "code": "vital-signs",
    "display": "Vital Signs"
  },
  {
    "name": "Pencitraan Medis",
    "system": "http://terminology.hl7.org/CodeSystem/observation-category",
    "code": "imaging",
    "display": "Imaging"
  },
  {
    "name": "Laboratorium",
    "system": "http://terminology.hl7.org/CodeSystem/observation-category",
    "code": "laboratory",
    "display": "Laboratory"
  },
  {
    "name": "Tindakan Medis",
    "system": "http://terminology.hl7.org/CodeSystem/observation-category",
    "code": "procedure",
    "display": "Procedure"
  },
  {
    "name": "Asesmen",
    "system": "http://terminology.hl7.org/CodeSystem/observation-category",
    "code": "survey",
    "display": "Survey"
  },
  {
    "name": "Pemeriksaan Fisik",
    "system": "http://terminology.hl7.org/CodeSystem/observation-category",
    "code": "exam",
    "display": "Exam"
  },
  {
    "name": "Response Terapi",
    "system": "http://terminology.hl7.org/CodeSystem/observation-category",
    "code": "therapy",
    "display": "Therapy"
  },
  {
    "name": "Aktivitas",
    "system": "http://terminology.hl7.org/CodeSystem/observation-category",
    "code": "activity",
    "display": "Activity"
  },
  {
    "name": "Gejala",
    "system": "http://terminology.hl7.org/CodeSystem/observation-category",
    "code": "symptom",
    "display": "Symptom"
  }
]
```

## Modal Tambah
Form tambah data terdiri dari beberapa form diantaranya:
| Label | name | Type | Keterangan |
|---------|---------|---------|---------|
| Kategori Pemeriksaan | `categoryName`  | Select2 | Menampilkan Data `Referensi Kategori Pemeriksaan` + Distinct Dari tabel `observation_reference` yang belum ada pada referensi, limit 10, input manual |
| Kode Kategori | `categoryCode`  | Input Text | Dapat terisi otomatis saat `Kategori Pemeriksaan` dipilih |
| Display Kategori | `categoryDisplay`  | Input Text | Dapat terisi otomatis saat `Kategori Pemeriksaan` dipilih |
| Sistem Kategori | `categorySystem`  | Input Text | Dapat terisi otomatis saat `Kategori Pemeriksaan` dipilih |
| Nama Pemeriksaan | `observationName` | Input Text | Wajib. Maks 255. Cek duplikat (lihat Validasi) |
| Kode Pemeriksaan | `observationCode` | Input Text | Maks 20. Kode standar FHIR, diketik manual (tanpa tombol generate, lihat **K2**) |
| Display Pemeriksaan | `observationDisplay` | Input Text | Maks 255. Nama baku sesuai LOINC (bahasa Inggris) |
| Sistem Pemeriksaan | `observationSystem` | Input Text | Default `http://loinc.org`. Wajib URL valid |
| Satuan/Unit | `unitName` | Select2 | Data dari `unit_reference`, limit 10, infinity scroll, boleh input manual. Tidak wajib (hasil Coded/Boolean/Text biasanya tanpa satuan) |
| Kode Unit | `unitCode` | Input Text | Terisi otomatis dari `unit_reference.unitCode` saat satuan dipilih. Maks 20 |
| Display Unit | `unitDisplay` | Input Text | Terisi otomatis dari `unit_reference.unitDisplay` |
| Sistem Unit | `unitSystem` | Input Text | Default `http://unitsofmeasure.org`. Wajib URL valid jika diisi |
| Tipe Hasil | `resultType` | Select | Wajib. `Numeric`, `Decimal`, `Coded`, `Boolean`, `Text`. Boolean otomatis dibuatkan nilai coded Ya/Tidak (lihat **K7**) |
| Interpretasi | `InterpretationType` | Select | Wajib. Pilihan dibatasi sesuai Tipe Hasil (lihat **Aturan Konsistensi**) |
| Dikelompokkan Gender | `allowSex` | Switch/Checkbox | Default tidak dicentang (0) |
| Dikelompokkan Usia | `allowAge` | Switch/Checkbox | Default tidak dicentang (0) |
| Status | `status` | - | Tidak ditampilkan di form tambah. Otomatis `1` (Active) |

- Kategori bawaan (10 kategori HL7 di atas) cukup disimpan sebagai array di `Common.php`, tidak perlu tabel baru.
- Saat Kategori dipilih dari data bawaan → isi `categoryCode`, `categoryDisplay`, `categorySystem`. Saat dipilih dari data distinct tabel → isi dari baris terakhir yang memakai kategori tersebut. Saat diinput manual → ketiga kolom dikosongkan dan `categorySystem` diisi default.
- `createAt`/`updateAt` disimpan UTC, `createBy`/`updateBy` dari akun yang login.

## Modal Detail
> **[Rekomendasi]**
- Dibuka dari klik Nama Pemeriksaan atau menu Detail.
- Ditampilkan berkelompok (pola sama dengan Medication):
  - **Kategori**            : Nama, Kode, Display, Sistem.
  - **Pemeriksaan**         : Nama, Kode, Display, Sistem.
  - **Satuan**              : Nama, Kode, Display, Sistem.
  - **Hasil & Interpretasi**: Tipe Hasil, Interpretasi, Gender (badge), Kelas Usia (badge), Status (badge).
  - **Ringkasan Referensi** : jumlah record Usia, Coded, Range. Masing-masing dapat di click membuka modal referensinya. Masalah konsistensi (misalnya Coded tanpa record) ditampilkan sebagai alert kuning.
  - **Audit**               : Dibuat/Diperbarui (waktu dikonversi ke zona waktu user) beserta nama akun.
- Ijin: `Detail Observation Reference`.

## Modal Edit
> **[Rekomendasi]**
- Field sama dengan Modal Tambah, ditambah `status` (Active/Deleted) agar data yang terhapus lunak bisa dipulihkan.
- Validasi sama dengan tambah; cek duplikat mengecualikan ID yang sedang diedit.
- `allowAge`, `allowSex`, `resultType`, dan `InterpretationType` tetap boleh diubah walaupun data turunan sudah ada (lihat **K4**).
- Ijin: `Update Observation Reference`.

## Modal Delete
> **[Rekomendasi]**
- Tampilkan preview singkat (Nama, Kategori, Tipe Hasil, Status) dan jumlah record Usia/Coded/Range serta jumlah hasil pasien (`observation_result`).
- **Peringatan penting:** FK `observation_result → observation_reference` memakai `ON DELETE CASCADE`. Hapus permanen akan **ikut menghapus hasil pemeriksaan pasien**.
- Karena itu dua mode (pola sama dengan Medication):
  - Data `status = 1` → **Hapus** (soft delete, `status = 0`). Data turunan tidak tersentuh.
  - Data `status = 0` → **Hapus Permanen**. Ditolak jika masih dipakai di `observation_result`. Record Usia/Coded/Range ikut terhapus oleh FK cascade, dan ini disebutkan di konfirmasi.
- Ijin: `Delete Observation Reference`.

## Modal Export
> **[Rekomendasi]**
- Mengikuti filter yang sedang aktif di tabel. Tampilkan jumlah data yang akan diekspor sebelum tombol unduh (pola `CountExport.php` di Medication).
- File Excel (PhpSpreadsheet) dengan 4 sheet:
  1. `Referensi Pemeriksaan` (semua kolom `observation_reference`, waktu dalam zona waktu user)
  2. `Kelompok Usia`
  3. `Coded`
  4. `Range`
  Sheet 2–4 memuat `observationReferenceId` + `observationName` sebagai kolom penghubung.
- Ijin: `List Observation Reference` (tidak ada ijin export khusus di `service_feature.json`).
- Impor Excel **tidak** dibuat karena tidak diminta.

## Modal Referensi Usia
> **[Rekomendasi]**
- Dibuka dari badge Kelas Usia, atau dari Ringkasan Referensi di Modal Detail.
- Bagian atas: preview informasi pemeriksaan (Nama, Kategori, Tipe Hasil, Interpretasi).
- Tabel: Kategori Usia (`ageCategory`), Usia Min, Usia Maks, Satuan (`ageUnit`), Opsi (dropdown Edit/Hapus). Diurutkan dari usia termuda (dikonversi ke hari).
- Tombol `+ Tambah Kelompok Usia` btn-md btn-primary w-100 (sama dengan Multi Satuan).
- Form: `ageCategory` (wajib), `ageMin`, `ageMax` (integer ≥ 0, minimal salah satu diisi, min ≤ maks), `ageUnit` (`Year`/`Month`/`Day`).
- Validasi: nama kelompok tidak boleh dobel dalam satu pemeriksaan; rentang usia tidak boleh tumpang tindih (dibandingkan dalam satuan hari: Year = 365, Month = 30).
- Hapus kelompok usia ikut menghapus record Coded/Range yang terkait (FK cascade). Konfirmasi hapus menyebutkan jumlahnya.
- Setelah tambah/hapus, tabel utama dimuat ulang (badge `No Record` ↔ `Classified`).
- Ijin: `List/Create/Update/Delete Age Group Reference`.

## Modal Referensi Coded
> **[Rekomendasi]**
- Dibuka dari kolom Interpretasi/Tipe Hasil, atau dari Modal Detail.
- Preview informasi pemeriksaan di bagian atas.
- Tabel: Kelompok Usia, Gender, Nilai (`valueResult`), Label (`labelResult`), Display, Kode, Normal (badge), Opsi.
- Form:
  - `observationReferenceAgeId`: Select dari kelompok usia milik pemeriksaan ini. Wajib jika `allowAge = 1`, disembunyikan jika `allowAge = 0`.
  - `groupGender`: `Male`/`Female`/`All`. Jika `allowSex = 0` dikunci ke `All`.
  - `valueResult` (wajib), `labelResult` (wajib), `displayResult`, `codeResult`, `systemResult` (URL valid jika diisi).
  - `normalResult`: checkbox.
- Validasi: `valueResult` tidak boleh dobel pada kombinasi usia + gender yang sama.
- Untuk `resultType = Boolean`, maksimal 2 nilai per kombinasi usia + gender.
- Setelah perubahan, tabel utama dimuat ulang (warna `text-danger` hilang/muncul).
- Ijin: `List/Create/Update/Delete Coded Reference`.

## Modal Referensi Range
> **[Rekomendasi]**
- Dibuka dari kolom Interpretasi, atau dari Modal Detail.
- Preview informasi pemeriksaan + satuan di bagian atas.
- Tabel dikelompokkan per Kelompok Usia → Gender: Operator + nilai (contoh `< 70`, `70 – 100`, `> 100` + satuan), Label, Display, Kode, Kesimpulan, Normal (badge), Opsi.
- Form:
  - `observationReferenceAgeId` dan `groupGender`: aturan sama dengan Coded.
  - `rangeOperator`: `Less` (hanya `maxValue`), `More` (hanya `minValue`), `Between` (keduanya, min < maks). Field yang tidak dipakai disembunyikan dan disimpan NULL.
  - `minValue`/`maxValue`: input text format Indonesia (titik ribuan, koma desimal), dinormalisasi ke `decimal(15,2)` seperti Medication. Untuk `resultType = Numeric` hanya bilangan bulat.
  - `InterpertationLabel` (contoh: Normal, Rendah, Tinggi), `InterpertationDisplay`, `InterpertationCode`, `InterpertationSystem` (URL valid), `InterpertationConclusion`, `normalResult`.
- Pilihan cepat interpretasi (mengisi Label/Display/Code/System sekaligus), memakai sistem `http://terminology.hl7.org/CodeSystem/v3-ObservationInterpretation` yang dipakai FHIR untuk `Observation.interpretation`: `N` Normal, `L` Low, `H` High, `LL` Critical low, `HH` Critical high, `A` Abnormal. Lihat **Keputusan K5**.
- Validasi: rentang tidak boleh tumpang tindih pada kombinasi usia + gender yang sama.
- Ijin: `List/Create/Update/Delete Range Reference`.

## Filter
> **[Rekomendasi]**
- Kata kunci (mencari di `observationName`, `observationCode`, `observationDisplay`)
- Kategori (Select2 yang sama dengan form)
- Tipe Hasil, Interpretasi, Status
- Urutan kolom + arah (default `observationReferenceId DESC`), jumlah per halaman.

## Aturan Konsistensi Data
> **[Rekomendasi]** Aturan berikut **dijaga di form dan di server**, bukan hanya ditandai merah di tabel.

| Tipe Hasil | Interpretasi yang diizinkan | Satuan |
|---|---|---|
| `Numeric` | `Range` atau `None` | Disarankan diisi |
| `Decimal` | `Range` atau `None` | Disarankan diisi |
| `Coded` | `Coded` (otomatis) | Tidak perlu |
| `Boolean` | `Coded` (otomatis) | Tidak perlu |
| `Text` | `None` (otomatis) | Tidak perlu |

- Dengan aturan ini, tanda `text-danger` di tabel hanya muncul karena **record turunan belum diisi** (Coded/Range/Usia kosong), atau karena data lama yang tidak konsisten. Atribut `title` tetap menjelaskan masalahnya.
- `allowSex = 0` → semua record Coded/Range memakai `groupGender = All`.
- `allowSex = 1` → record memakai `Male`/`Female`; `All` tetap diizinkan untuk nilai yang sama bagi semua gender.
- `allowAge = 1` → record Coded/Range wajib terikat ke kelompok usia.
- Semua pesan JSON dari server dalam bahasa Inggris (sesuai `.agentrules`).

## Struktur File
> **[Rekomendasi]** Mengikuti pola `_Page/Medication`.

| File | Fungsi |
|---|---|
| `Observation.php` | Halaman utama (tombol, card tabel, paging) |
| `ModalObservation.php` | Semua kerangka modal |
| `Observation.js` | Semua handler jQuery |
| `Common.php` | Helper: escape, truncate (30), kategori bawaan, validasi, normalisasi angka, aturan konsistensi |
| `TabelObservation.php` | Baris tabel + paging |
| `FormFields.php` | Field bersama form tambah/edit |
| `FormDetail.php`, `FormEdit.php`, `FormHapus.php` | Isi modal |
| `ProsesTambah.php`, `ProsesEdit.php`, `ProsesHapus.php` | Simpan, ubah, hapus |
| `ProsesCekDuplikat.php` | Cek duplikat saat mengetik (opsional, pola Medication) |
| `Select2Referensi.php` | Sumber data Select2 Kategori dan Satuan |
| `CountExport.php`, `ProsesExport.php` | Export |
| `FormReferensiUsia.php`, `ProsesReferensiUsia.php` | Modal & proses Kelompok Usia |
| `FormReferensiCoded.php`, `ProsesReferensiCoded.php` | Modal & proses Coded |
| `FormReferensiRange.php`, `ProsesReferensiRange.php` | Modal & proses Range |

- Tambahkan route `'Observation' => '_Page/Observation/Observation.php'` di `_partial/RoutingPage.php`. Menu `Pemeriksaan` sudah mengarah ke `Page=Observation`.
- Tidak ada perubahan `DB/schema.sql`. Nama kolom yang salah ketik di skema (`InterpertationLabel`, dll.) tetap dipakai apa adanya.

## Keputusan (Sudah Dikonfirmasi)
- **K1 – Judul dokumen:** `# Observation`.
- **K2 – `observationCode`:** kode standar FHIR, diketik sendiri oleh pengguna. Tidak ada tombol generate.
- **K3 – Potong teks:** maksimal 20 karakter, titik tiga (...) di belakang, teks lengkap pada atribut `title`.
- **K4 – Edit:** pengguna boleh mengubah `allowAge`, `allowSex`, `resultType`, dan `InterpretationType` walaupun data turunan sudah ada. Ketidaksesuaian ditandai merah di tabel dan sebagai peringatan di modal.
- **K5 – Sistem interpretasi Range:** `http://terminology.hl7.org/CodeSystem/v3-ObservationInterpretation`.
- **K6 – Validasi duplikat:** data berstatus Deleted ikut dicek, dan pesannya menyebutkan bahwa data tersebut pernah ada lalu dihapus.
- **K7 – Boolean:** saat tipe hasil Boolean disimpan (tambah, atau edit menjadi Boolean) dan belum ada nilai coded, otomatis dibuat 2 record Coded: `true`/Ya/Yes dan `false`/Tidak/No (gender `All`, bukan nilai normal). Tidak dibuat bila kelas usia aktif, karena nilai coded wajib terikat ke kelompok usia.

# Pebaikan pada fitur "Observation"
- Pada Modal `Tambah Nilai Coded` pada Form `System` dapat di click 2x dan menampilkan listgroup URL snomed dan loinc
- Pada Modal `Edit Nilai Coded` pada Form `System` dapat di click 2x dan menampilkan listgroup URL snomed dan loinc