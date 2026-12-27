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
  - Modal Detail Procedure Dari Satusehat.
  - Modal kelola performer (Nakes yang terlibat dalam tindakan)

- Membuat script Jquery/Javascript `_Page\ProcedureResume\ProcedureResume.js` yang berfungsi untuk handle proses berikut:
  - Tampilan Tabel, Filter dan Pagging.
  - List Option Select2 Pasien
  - List Option Kunjungan berdasarkan pasien
  - List Option Select2 Procedure Reference (referensi tindakan)
  - List Option Select2 Reason Reference (kode alasan `resonCode`)
  - Multiple Form Add Performer (`performerType`, `id_practitioner`, `performerNote`)
  - Handle Submit Tambah Data.
  - Handle Form dan Submit Edit
  - Handle Menampilkan Detail.
  - Handle Form dan Submit Hapus Data
  - Handle Form dan Submit Export
  - Handle list performer pada data tindakan.
  - Handle tambah performer pada data tindakan.
  - Handle edit performer pada data tindakan.
  - Handle hapus performer pada data tindakan.

- Membuat Script PHP untuk handle proses berikut:
  - Menampilkan baris tabel data berdasarkan filter dan pagging.
  - Menampilkan list pasien
  - Menampilkan list kunjungan berdasarkan pasien
  - Menampilkan list Procedure Reference (referensi tindakan)
  - Menampilkan list Reason Reference (kode alasan dari tabel `icd`)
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
- Tgl.Kunjungan: `registrationDatetime` dari tabel `encounter` menggunakan format dd/mm/YYYY H:i T (Zona waktu lokal user)
- Pelaksanaan  : `procedureStart` dari tabel `procedure_encounter` menggunakan format dd/mm/YYYY H: i T (Zona waktu lokal user)
- Kategori     : `procedureCategoryName` dari tabel `procedure_reference`
- Tindakan     : `procedureName` dari tabel `procedure_reference`
- ICD9         : `icd9Code` dari tabel `procedure_reference`
- ID Procedure : `satusehatCode` dari tabel `procedure_encounter`
- Status       : `procedureEnd` dari tabel `procedure_encounter`
- Opsi         : Menampilkan Dropdown Detail, Edit, Hapus dan Performer (Setiap opsi disertai icon bootstrap yang relevan)

**Cara Text Record Ditampilkan :**
- Panjang text yang ditampilkan maksimal 20 karakter. 
- Jika lebih, potong dan tambahkan titik tiga (...) di belakang. 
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

## Modal Tambah Procedure Resume
- Pilih Pasien (Select2)
- Pilih Kunjungan berdasarkan Pasien (Select Option)
- Mengisi tanggal dan jam mulai (Form Date dan Form Time)
- Mengisi tanggal dan jam berakhir (Form Date dan Form Time) (boleh dikosongkan jika masih rencana)
- Memilih referensi tindakan (Procedure Reference) (Select2). Setelah dipilih, tampilkan detailnya di bawah form dengan bungkus alert-success.
- Memilih versi kode alasan (`resonReference`: ICD10/ICD11) dalam bentuk select option.
- Memilih kode alasan (`resonCode`) dari tabel `icd` dengan Select2, limit 10, infinity scroll.
- Mengisi multiple form (Nakes yang terlibat dalam tindakan medis tersebut, terdiri dari performerType (select option), nakes dari tabel `medical_personel` (Select2), performerNote (textarea)). Nama, NIK, dan ID Practitioner nakes disalin ke `procedure_performer` (K2). Form ini boleh dikosongkan sementara sebelum di kirim atau masih dalam rencana.
- Mengisi `postProcedure` textarea (Boleh dikosongkan)
- Checkbox kirim procedure Ke Satusehat, jika di check maka sistem akan mengirimkan data ke satusehat.

## Proses Tambah
- Sistem melakukan validasi mandatory
- Validasi duplikat data
- Sistem melakukan validasi format dan tipe data
- Sanitasi
- Kirim ke satusehat
- Simpan di database
## Modal Edit
Form Edit hampir sama dengan form tambah.
## Proses Edit
Mencatat waktu dan user yang melakukan perubahan.
## Modal Detail
Modal detail menampilkan informasi
- Informasi Pasien
- Informasi Kunjungan
- Informasi Tindakan
- Informasi List Performer yang terlibat
- Informasi Status
- Metadata
## Modal Hapus
Modal hapus menampilkan preview detail tindakan :
- Informasi Pasien
- Informasi Kunjungan
- Informasi Tindakan

## Proses Hapus
- Jika memiliki data `satusehatCode` maka update ke satusehat dan batalkan jika gagal.

## Modal Performer
Modal performer berfungsi mengelola nakes yang terlibat dalam sebuah tindakan.
- Tampilkan No.RM dan Nama pasien
- Tampilkan Tanggal Kunjungan
- Tampilkan Informasi tindakan (nama tindakan, tanggal jam mulai dan selesai)
- Menampilkan tombol tambah performer
- Menampilkan list group nakes yang terlibat (performer) sertai dengan tombol drop down opsi

## Tambah Performer
- Pada saat tambah tindakan (procedure), cegah performer yang sama, diinput dua kali.



---

# Rencana Pengembangan (diperbarui sesuai jawaban K1–K14)

Catatan: bagian ini disusun dari `DB/schema.sql`, `DB/service_feature.json`, database lokal, fitur Referensi Tindakan (`_Page/Procedure`), pola fitur Condition/Observation Resume, dan [dokumentasi SATUSEHAT Procedure](https://satusehat.kemkes.go.id/platform/docs/id/fhir/resources/procedure/). Hal yang tidak tertulis di sumber-sumber itu ditandai sebagai keputusan (K) dan belum diimplementasikan.

## A. Temuan Awal
1. **Izin akses**
   - `feature_category: Procedure` (`service_feature.json`): `List`, `Detail`, `Create`, `Update`, `Delete`, `Export Procedure`. Di database lokal baru ada 5 baris; **`Export Procedure` belum diimpor**.
   - Performer: di `service_feature.json` kategorinya `Performer`, sedangkan di database `Procedure Performer`. Nama izinnya sama: `Add Performer`, `Update Performer`, `Delete Performer`. Pengecekan izin memakai nama, jadi perbedaan kategori tidak berpengaruh.
   - Detail referensi tindakan (klik Tindakan) memakai izin `List Procedure Reference` milik fitur Referensi Tindakan.
2. **Tabel `procedure_encounter`** (belum ada data):
   - `procedureStart` datetime wajib (UTC); `procedureEnd` boleh NULL (rencana).
   - `procedureReferenceId` wajib → `procedure_reference` (`ON DELETE CASCADE`).
   - `resonReference` enum `ICD10, ICD11` **wajib**; `resonCode` varchar(50) dan `resonDisplay` varchar(255) boleh NULL.
   - `postProcedure` text; `satusehatCode` varchar(50); `createAt/updateAt/createBy/updateBy`.
   - FK patient/encounter `ON DELETE CASCADE`. Satu-satunya tabel yang merujuk `procedure_encounter` adalah `procedure_performer` (`ON DELETE CASCADE`).
3. **Tabel `procedure_performer`**:
   - `performerType` enum `Primary, Assistant` (wajib), `performerName` wajib.
   - `medicalPersonelId` boleh NULL (`ON DELETE SET NULL`), `id_practitioner`, `performerNik`, dan `performerNote` opsional.
   - Tidak ada kolom waktu atau akun pembuat/pengubah.
4. **Tabel `procedure_reference`**: 34 data aktif. Berisi kategori (SNOMED), tindakan (SNOMED), lokasi tubuh (SNOMED), serta `icd9Code`/`icd9Description`.
   - **33 dari 34 `icd9Code` tidak ada di tabel `icd`** (contoh `87.03`, `87.41`). Sesuai K12, modal detail ICD9 tetap membaca tabel `icd` dan memberi tahu pengguna bila kodenya tidak ditemukan (lihat D).
5. **Fitur Referensi Tindakan** (`_Page/Procedure/FormDetail.php`, POST `procedureReferenceId`, izin `List Procedure Reference`) sudah punya detail referensi yang bisa dipakai ulang.
6. **Dokumentasi SATUSEHAT Procedure:**
   - Elemen wajib (bertanda *): `status`, `code` (`code.coding`), `subject`, `encounter`, `performer.actor`.
   - `code`: ICD-9 CM, system `http://hl7.org/fhir/sid/icd-9-cm` (contoh `87.44`).
   - `category`: SNOMED CT `http://snomed.info/sct`.
   - `reasonCode`: ICD-10, system `http://hl7.org/fhir/sid/icd-10`. Tidak ada system untuk ICD-11.
   - `bodySite`: SNOMED CT.
   - `performedPeriod.start/end`: `end` tidak bertanda wajib.
   - `performer[i].actor`: `Practitioner/{ID}`.
   - `performer.function`: SNOMED CT ProcedurePerformerRoleCodes, tetapi tanpa contoh kode.
   - `identifier`: `http://sys-ids.kemkes.go.id/procedure/{Organization ID}`; `note[i].text`.
   - Nilai `status` mengikuti EventStatus (contoh di dokumentasi hanya `completed`). Tanggal tidak boleh sebelum 3 Juni 2014.
   - Tidak ada aturan tertulis tentang PUT atau `entered-in-error`, dan tidak ada contoh body POST lengkap.
7. **Menu** Rekam Medis → Procedure sudah mengarah ke `Page=ProcedureResume`; halamannya belum ada.

## B. Struktur File (`_Page/ProcedureResume`, pola Condition Resume)
| File | Fungsi |
|---|---|
| `ProcedureResume.php` | Halaman: tombol Export, Filter, Tambah; card tabel tanpa garis pemisah; paging |
| `ModalProcedureResume.php` | Modal Filter, Tambah, Edit, Detail, Hapus, Export, Kirim, Detail SATUSEHAT, respons SATUSEHAT, Performer (+ form tambah/edit/hapus performer), dan detail Pasien/Kunjungan/Referensi Tindakan/ICD9 |
| `ProcedureResume.js` | Tabel, filter, paging, Select2, baris performer dinamis, submit form, modal |
| `Common.php` | Helper (prefix `procedureResume*`), CSRF `csrf_procedure_resume`, validasi, query bersama, resource Procedure, koneksi SATUSEHAT (`/fhir-r4/v1/Procedure`) |
| `TabelProcedureResume.php` | Baris tabel + metadata paging |
| `Select2ProcedureResume.php` | `type=pasien` / `type=referensi` (referensi tindakan aktif) / `type=alasan` (kode `icd` sesuai versi) / `type=nakes` (tenaga medis tidak Dihapus); infinity scroll 10 data |
| `ListKunjungan.php` | Option kunjungan milik pasien |
| `InfoReferensi.php` | Ringkasan referensi terpilih (alert-success di bawah Select2) |
| `FormFields.php`, `FormTambahProcedureResume.php`, `FormEditProcedureResume.php` | Form vertikal |
| `ProsesTambahProcedureResume.php`, `ProsesEditProcedureResume.php` | Validasi, transaksi, kirim opsional |
| `DetailProcedureResume.php`, `DetailSatuSehatProcedureResume.php`, `DetailIcd9ProcedureResume.php` | Detail lokal, resource Procedure (GET), dan ICD9 |
| `FormHapusProcedureResume.php`, `ProsesHapusProcedureResume.php` | Preview dan hapus |
| `FormKirimProcedureResume.php`, `ProsesKirimProcedureResume.php` | Modal persiapan kirim dan POST |
| `ListPerformer.php`, `FormPerformer.php`, `ProsesTambahPerformer.php`, `ProsesEditPerformer.php`, `ProsesHapusPerformer.php` | Kelola performer satu tindakan |
| `CountExport.php`, `ProsesExportProcedureResume.php` | Export Excel |

Wiring: `_partial/RoutingPage.php`, `Modal.php`, `RoutingJs.php` (termasuk daftar halaman Select2), `Head.php` (judul "Procedure Resume"), class `procedure-resume-select2` di `main.css`, dan README.

## C. Izin Akses
| Aksi | Izin |
|---|---|
| Halaman, tabel, filter | `List Procedure` |
| Detail tindakan, detail Procedure SATUSEHAT, daftar performer | `Detail Procedure` |
| Tambah (termasuk performer awal) | `Create Procedure` |
| Edit, badge dan modal Kirim | `Update Procedure` |
| Hapus | `Delete Procedure` |
| Export | `Export Procedure` |
| Tambah / edit / hapus performer di modal Performer | `Add` / `Update` / `Delete Performer` |
| Klik No.RM / Tgl.Kunjungan / Tindakan / ICD9 | `List Patient` / `Detail Encounter` / `List Procedure Reference` / `List ICD` (K12, data dari tabel `icd`) |

## D. Tabel Data
- Default `ORDER BY procedureId DESC`; teks dipotong 20 karakter dengan `title` berisi teks lengkap.
- Kolom: No, No.RM (biru, detail pasien), Nama Pasien, Tgl.Kunjungan (biru, detail kunjungan), Pelaksanaan (`procedureStart`, `dd/mm/YYYY H:i T`), Kategori, Tindakan (biru, detail referensi dari fitur Referensi Tindakan), ICD9 (badge secondary), ID Procedure, Status, Opsi.
- ICD9 (badge secondary, dapat diklik, K12): modal detail membaca tabel `icd` berdasarkan `icd9Code`. Bila kodenya tidak ada (belum terdaftar atau sudah dihapus; tabel `icd` tidak punya status, jadi keduanya terbaca sama), modal menampilkan alert warning "Kode ICD9 {kode} tidak ditemukan di referensi ICD. Kode mungkin belum terdaftar atau sudah dihapus."
- ID Procedure:
  - Terisi: teks hijau, klik membuka detail Procedure dari SATUSEHAT (GET).
  - Kosong: badge warning "Kirim" (`bi-send`) bagi izin `Update Procedure`; selain itu "-".
- Status (dari `procedureEnd`):
  - `procedureEnd` terisi → badge "Selesai" (success).
  - Kosong → badge "Rencana" (secondary).
- Opsi (dropdown): Detail (`bi-eye`), Performer (`bi-people`), Edit (`bi-pencil-square`), Hapus (`bi-trash3`), sesuai izin.
- Filter: jumlah baris, urutan (kolom tabel), status (Selesai/Rencana), kategori tindakan, rentang tanggal pelaksanaan, status ID Procedure, dasar pencarian + kata kunci (No.RM, nama pasien, tindakan, ICD9, ID Procedure).

## E. Form Tambah / Edit (vertikal)
1. Pasien (Select2: No.RM/nama/NIK).
2. Kunjungan milik pasien (select option, terbaru lebih dulu).
3. Tanggal + jam mulai (wajib, zona waktu pengguna → UTC). Default: sekarang.
4. Tanggal + jam selesai (opsional; kosong = rencana).
5. Referensi tindakan (Select2: referensi aktif, cari nama/kategori/kode/ICD9). Setelah dipilih, detail referensi tampil dalam `alert-success` di bawahnya: kategori, tindakan + kode SNOMED, lokasi tubuh, ICD9.
6. Versi kode alasan `resonReference` (select: ICD10/ICD11; default ICD10 karena kolom wajib).
7. Kode alasan `resonCode` (Select2 dari tabel `icd` sesuai versi, limit 10, infinity scroll; opsional). `resonDisplay` diambil dari `icd.long_des`.
8. Performer (baris dinamis, boleh kosong; lihat K2):
   - Setiap baris: tipe (select Primary/Assistant), nakes (Select2 `medical_personel`), catatan (textarea).
   - Tombol "+ Tambah Performer" dan hapus baris.
   - Nakes yang sama tidak bisa dipilih dua kali (dicek di browser dan server).
9. Kondisi setelah tindakan `postProcedure` (textarea, opsional).
10. ID Procedure + checkbox "Kirim ke SATUSEHAT" (pola yang sama: dicentang → ID readonly dan dikosongkan).

Edit:
- Pasien dan kunjungan ditampilkan sebagai teks dan tidak dapat diubah (K6). Field lain sama dengan form tambah.
- Performer dikelola lewat modal Performer, tidak di form edit (K7).
- Bila sudah punya ID Procedure dan dicentang, resource diperbarui dengan PUT.

## F. Validasi (server)
- CSRF; wajib: pasien, kunjungan, waktu mulai, referensi tindakan, versi alasan.
- Kunjungan milik pasien. Referensi aktif (referensi lama tetap diterima saat edit).
- Waktu:
  - format valid
  - mulai ≥ waktu pendaftaran kunjungan (K5)
  - selesai ≥ mulai
  - tidak sebelum 3 Juni 2014 (aturan SATUSEHAT)
- Kode alasan:
  - harus ada di `icd` dengan versi yang dipilih
  - `resonCode` dan `resonDisplay` diambil dari database
  - kosong diperbolehkan
- Performer:
  - tipe sah dan nakes ada serta tidak berstatus Dihapus
  - tidak duplikat dalam satu tindakan
  - `performerName`, `performerNik`, dan `id_practitioner` disalin dari `medical_personel` saat disimpan (K2)
  - catatan maksimal 2.000 karakter
- `postProcedure` maksimal 2.000 karakter. ID Procedure manual: `^[A-Za-z0-9\-]{1,50}$` dan unik.
- Duplikat tindakan (K1): pasien, kunjungan, referensi tindakan, dan waktu mulai (menit) yang sama ditolak (HTTP 409), dengan penguncian per kunjungan (`GET_LOCK`).
- Saat kirim dicentang: kelengkapan diperiksa **sebelum commit**; bila kurang, seluruh proses dibatalkan. Yang diperiksa:
  - ID IHS pasien
  - ID Encounter kunjungan
  - ICD9 referensi
  - minimal satu performer dengan ID Practitioner (`performer.actor` wajib)
  - kode alasan bukan ICD11 (K10)
  - kredensial aktif dengan Organization ID
- Edit mencatat `updateAt` (UTC) dan `updateBy`.

## G. Resource Procedure yang Dikirim (rekomendasi)
```json
{
  "resourceType": "Procedure",
  "identifier": [{ "system": "http://sys-ids.kemkes.go.id/procedure/{Organization ID}", "use": "official", "value": "{procedureId}" }],
  "status": "completed | preparation",
  "category": { "coding": [{ "system": "http://snomed.info/sct", "code": "{procedureCategoryCode}", "display": "{procedureCategoryDipsplay}" }], "text": "{procedureCategoryName}" },
  "code": { "coding": [{ "system": "http://hl7.org/fhir/sid/icd-9-cm", "code": "{icd9Code}", "display": "{icd9Description}" }], "text": "{procedureName}" },
  "subject": { "reference": "Patient/{ID IHS}", "display": "{nama pasien}" },
  "encounter": { "reference": "Encounter/{ID Encounter}" },
  "performedPeriod": { "start": "{procedureStart}", "end": "{procedureEnd}" },
  "performer": [{ "actor": { "reference": "Practitioner/{id_practitioner}", "display": "{performerName}" } }],
  "reasonCode": [{ "coding": [{ "system": "http://hl7.org/fhir/sid/icd-10", "code": "{resonCode}", "display": "{resonDisplay}" }] }],
  "bodySite": [{ "coding": [{ "system": "http://snomed.info/sct", "code": "{bodySiteCode}", "display": "{bodySiteDisplay}" }] }],
  "note": [{ "text": "{postProcedure}" }]
}
```
- `status` (K3): `procedureEnd` terisi → `completed`; kosong → `preparation` (tindakan masih rencana). `performedPeriod.end` hanya dikirim bila terisi. Dokumentasi SATUSEHAT hanya memberi contoh `completed`; `preparation` adalah nilai sah EventStatus FHIR R4, tetapi penerimaannya oleh SATUSEHAT baru dapat dipastikan saat uji kirim.
- `category`, `bodySite`, `reasonCode`, dan `note` hanya dikirim bila datanya ada.
- Waktu dikirim dalam UTC (`+00:00`) sesuai catatan dokumentasi.
- Performer tanpa ID Practitioner tidak ikut dikirim. `performerType` dan catatan performer tidak dikirim; keduanya hanya keterangan lokal (K4). `performer.function` tidak wajib menurut aturan FHIR dan SATUSEHAT, jadi resource tetap sah tanpanya.

## H. Modal Kirim Procedure SATUSEHAT
Sama dengan Condition Resume:
- Ringkasan pasien, kunjungan, dan tindakan.
- Tabel parameter (elemen, nilai, sumber data).
- Resource JSON lengkap (bisa dibuka-tutup).
- Kelengkapan: alert merah dan tombol nonaktif bila kurang atau sudah ber-ID; alert hijau bila siap.
- Modal scrollable (`patient-scroll-form`).

Proses: izin `Update Procedure`, CSRF, `GET_LOCK` per tindakan, cek ulang, POST, simpan `satusehatCode` hanya bila berhasil. Bila gagal, respons lengkap tampil di modal.

## I. Detail (izin `Detail Procedure`)
Bagian:
- Informasi Pasien.
- Informasi Kunjungan.
- Informasi Tindakan: referensi, kode SNOMED, ICD9, lokasi tubuh, waktu mulai/selesai, alasan, kondisi setelah tindakan.
- Daftar Performer: tipe, nama, NIK, ID Practitioner, catatan.
- Status: Selesai/Rencana dan ID Procedure.
- Metadata.

## J. Modal Performer
- Ringkasan: No.RM, nama pasien, tanggal kunjungan, nama tindakan, waktu mulai dan selesai.
- Tombol "+ Tambah Performer" (`btn-primary`, lebar 100%; izin `Add Performer`).
- List-group performer: tipe (badge), nama, NIK, ID Practitioner, catatan, dan dropdown Opsi (Edit `Update Performer`, Hapus `Delete Performer`).
- Form tambah/edit performer (di modal yang sama): tipe, nakes (Select2), catatan.
- Nakes yang sudah ada pada tindakan itu ditolak.
- Hapus performer menampilkan konfirmasi.
- Setelah perubahan, daftar dan tabel utama dimuat ulang.
- Bila tindakan sudah punya ID Procedure, tampil catatan bahwa perubahan performer baru tercermin di SATUSEHAT setelah dikirim ulang melalui Edit (K7).

## K. Hapus (permanen)
- Preview: informasi pasien, kunjungan, dan tindakan, beserta jumlah performer yang ikut terhapus.
- Bila punya ID Procedure:
  1. GET resource.
  2. Ubah `status` menjadi `entered-in-error` (PUT).
  3. Hapus data lokal (performer ikut terhapus karena FK cascade).

  Bila SATUSEHAT gagal, penghapusan dibatalkan.

## L. Export Excel (izin `Export Procedure`)
- Sheet 1 "Procedure": seluruh tindakan (`procedureId DESC`) berisi pasien, kunjungan, waktu mulai/selesai, status, kategori, tindakan, kode SNOMED, ICD9, lokasi tubuh, alasan, kondisi setelah tindakan, jumlah performer, ID Procedure, dan metadata.
- Sheet 2 "Performer": daftar performer per tindakan.
- Waktu dalam zona waktu pengguna.

## M. Ringkasan Keputusan
| Kode | Keputusan | Diterapkan di |
|---|---|---|
| K1 | Duplikat: pasien, kunjungan, referensi tindakan, dan waktu mulai (menit yang sama) ditolak (HTTP 409), dengan penguncian per kunjungan | F |
| K2 | Performer dipilih dari `medical_personel` (Select2); nama, NIK, dan ID Practitioner disalin ke `procedure_performer`; nama manual tanpa nakes tidak diizinkan | E, F |
| K3 | Tindakan tanpa `procedureEnd` dikirim dengan `status: preparation` (masih rencana); yang sudah selesai `completed` | G |
| K4 | `performerType` (Primary/Assistant) tidak dikirim ke SATUSEHAT; hanya keterangan lokal peran nakes. `performer.function` tidak wajib, sehingga resource tetap sesuai aturan FHIR | G |
| K5 | Waktu mulai tidak boleh sebelum waktu pendaftaran kunjungan, boleh sesudahnya | F |
| K6 | Pasien dan kunjungan dikunci saat edit | E |
| K7 | Form edit tidak memuat performer; performer dikelola di modal Performer; perubahan performer tidak otomatis dikirim | E, J |
| K8 | Pilihan kategori filter dari `DISTINCT procedureCategoryName` referensi aktif | D |
| K9 | `code.coding` hanya ICD-9 CM; kode SNOMED tindakan hanya disimpan dan ditampilkan lokal | G |
| K10 | Alasan ICD11 boleh disimpan, tetapi tindakannya belum bisa dikirim | F |
| K11 | Fitur Referensi Tindakan tidak diubah. Risiko tetap ada: menghapus referensi ikut menghapus tindakan pasien yang memakainya beserta performernya (FK cascade) | — |
| K12 | Detail ICD9 dari tabel `icd` (izin `List ICD`); bila tidak ditemukan atau sudah dihapus, pengguna diberi tahu | C, D |
| K13 | Semua isian form Tambah, termasuk performer awal, di bawah izin `Create Procedure` | C |
| K14 | Salah tulis di bagian spesifikasi sudah diperbaiki; nama kolom database (`resonReference`, `resonCode`, `resonDisplay`, `procedureCategoryDipsplay`) tetap dipakai apa adanya | Spesifikasi |

## Jawaban Atas Keputusan
- K1 : Ya, setuju
- K2 : Ya setuju rekomendasi anda
- K3 : Ya, beritahu satusehat bahwa ini masih rencana
- K4 : Saya tidak paham maksud anda
  - K4 (lanjutan) : tipe performer tidak perlu di kirim ke satusehat selama sesuai aturan FHIR. Tipe ini hanya keterangan pada lokal untuk mengetahui peran masing-masing nakes.
- K5 : Ya, saya setuju
- K6 : Ya, Setuju
- K7 : Ya, setujua
- K8 : Ya, Setuju
- K9 : Ya, setuju 
- K10 : Ya, Setuju
- K11 : Jangan ubah fitur Referensi Tindakan dulu. 
- K12 : diambil dari tabel `icd` beritahu user jika tidak ditemukan atau sudah dihapus.
- K13 : Pada form tambah/creat procedure, semuanya dibawah ijin Creat Procedure.
- K14 : Perbaiki penulisan.