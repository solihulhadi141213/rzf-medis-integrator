# Medication Statement Resume
Merupakan fitur yang digunakan untuk mengelola rekam medis pasien terkait pengakuan riwayat penggunaan obat oleh pasien.
Fitur ini menggunakan tabel `medication_statement`.

## Instruksi Penting
Jujur, Tidak Mengira-ngira, Akurat, Presisi.

## Tahapan Pengembangan
Jika menemukan perubahan atau anda belum membacanya sama sekali pada beberapa file ini maka baca ulang dan pelajari.
- `.agentrules` : sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- `DB/service_feature.json` : untuk memahami referensi ijin akses fitur.
- `.agent/Allergen.CodingRules.md`: untuk memahami aturan penulisan coding.
- `.agent/Allergen.CodingSkill.md`: untuk memahami kemampuan penulisan script yang benar.
- `DB/schema.sql` : untuk memahami struktur tabel pada database.

## Referensi Parameter
**Medication Statement Category**
| Kode | Display | Istilah Lokal | Penjelasan |
|---|---|---|---|
| `inpatient` | Inpatient | Rawat Inap | Digunakan untuk mencatat penggunaan obat dalam lingkungan pelayanan rawat inap atau perawatan akut di rumah sakit. |
| `outpatient` | Outpatient | Rawat Jalan | Digunakan untuk mencatat penggunaan obat dalam lingkungan pelayanan rawat jalan, termasuk IGD, klinik, praktik dokter, dan tindakan operasi rawat jalan. |
| `community` | Community | Penggunaan Obat di Rumah / Komunitas | Digunakan untuk mencatat penggunaan obat oleh pasien di rumah atau lingkungan komunitas, termasuk panti jompo, fasilitas perawatan jangka panjang, dan hospice. |
| `patientspecified` | Patient Specified | Obat Berdasarkan Pernyataan Pasien | Digunakan untuk mencatat informasi penggunaan obat yang disampaikan oleh pasien, keluarga atau perwakilannya, maupun penyedia layanan kesehatan lain, termasuk penggunaan obat bebas (OTC). |

**Status**
| Kode | Display | Penjelasan |
|---|---|---|
| `active` | Active | Catatan penggunaan obat menunjukkan bahwa pasien sedang menggunakan obat tersebut. |
| `completed` | Completed | Penggunaan obat telah selesai sesuai periode atau rencana pengobatan. |
| `entered-in-error` | Entered in Error | Catatan penggunaan obat dibuat karena kesalahan dan tidak seharusnya dianggap sebagai data yang valid. |
| `intended` | Intended | Penggunaan obat direncanakan, tetapi belum tentu sudah mulai dilakukan oleh pasien. |
| `stopped` | Stopped | Penggunaan obat telah dihentikan sebelum atau setelah rencana pengobatan selesai. |
| `on-hold` | On Hold | Penggunaan obat ditangguhkan sementara dan dapat dilanjutkan kembali. |
| `unknown` | Unknown | Status penggunaan obat tidak diketahui atau belum dapat dipastikan. |
| `not-taken` | Not Taken | Pasien tidak mengonsumsi atau tidak menggunakan obat tersebut. |

## Persiapan
- Pastikan fitur ditulis di `_Page/MedicationStatementResume`
- Membuat halaman utama di `_Page/MedicationStatementResume/MedicationStatementResume.php` yang berisikan :
  - Tombol Export
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data
  - Paging

- Membuat tampilan modal `_Page/MedicationStatementResume/ModalMedicationStatementResume.php` yang berisikan :
  - Form Filter
  - Modal Tambah
  - Modal Detail
  - Modal Edit
  - Modal Hapus
  - Modal Export

- Membuat script Jquery/Javascript `_Page\MedicationStatementResume\MedicationStatementResume.js` yang berfungsi :
  - Handle tampilan tabel, filter dan paging.
  - Handle select2 pencarian dan pilih pasien
  - Handle select option kunjungan berdasarkan data pasien
  - Handle select2 data nakes (medical personel)
  - Handle ketika memilih select option Medication Statement Category.
  - Handle select2 pencarian KFA dari SATUSEHAT
  - Handle form tambah data dan submit data.
  - Handle form edit data dan submit edit data.
  - Handle form delete dan submit delete.
  - Handle notifikasi toast setiap proses berhasil.
  - Handle Proses export

- Membuat Script PHP untuk :
  - Menampilkan baris tabel data.
  - Proses submit tambah, edit dan delete data.
  - Referensi data untuk select2.
  - Proses Export data ke excel

**Keamanan :**
- Lakukan sanitasi data baik pada saat select, insert, update.

**Style :**
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

**Validasi**
- Lakukan validasi mandatory
- Validasi `effectivePeriodStart` tidak boleh melebihi `effectivePeriodEnd`
- Validasi duplikat `MedicationStatementCode`
- Validasi duplikat, pasien yang sama dengan kunjungan yang sama dan jenis obat yang sama.

## Tabel Data
- Secara default, urutkan data berdasarkan ID primary key secara descending.
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.
- Berikut ini kolom yang ditampilkan :
  - No              : Nomor Urut Data
  - No.RM           : `noMedicalRecord` dari tabel `patient`
  - Nama Pasien     : `name` dari tabel `patient`
  - Tgl.Kunjungan   : `registrationDatetime` dari tabel `encounter`
  - Practitioner    : `name` dari tabel `medical_personel`
  - Obat            : `KfaObatDisplay` dari tabel `medication_statement`
  - ID Med Statement: `SatuSehatCode` dari tabel `medication_statement`
  - Status          : `Status` dari tabel `medication_statement`
  - Opsi            : Menampilkan Dropdown Detail, Edit, Hapus (Gunakan Icon (menggunakan bootstrap icon) yang relevan)

## Tambah Data
Berikut ini alur pengisian form :
- Pasien :
  - Memilih/Mencari Pasien (select2).
  - Limit 10, infinity scroll.
  - Ketika memilih pasien, tampilkan detail pasien dalam alert-success
- Memilih Kunjungan (select option sesuai pasien)
  - Kunjungan muncul setelah memilih pasien
  - List option berdasarkan data pasien yang dipilih
- Memilih/Mencari medical personel (select2)
  - Select2 limit 10.
  - Infinity scroll
  - Setelah memilih, tampilkan detail nakes di dalam alert success.
- Memilih/Mencari KFA dari satu sehat, jika memilih maka Display dan system terisi otomatis.
  - Input Form KFA Code
  - Input Form KFA Display
  - Input Form KFA System
  - User masih bisa mengisinya secara manual
- Memilih Medication Statement Category
  - Select option
  - Jika dipilih akan menampilkan detail informasi name, display, code dan system dalam bentuk alert-success
- Form Input date `effectivePeriodStart`
- Form Input date `effectivePeriodEnd`
- Form Input date `dateAsserted`
- Form Input time `dateAsserted`
- Form Textarea Dosis
- Form textarea keterangan
- Select option status
- Form input ID Medication statement 
  - Checkbox Kirim ke satusehat
  - Jika di check maka form input ID Medication statement akan readonly dan kosong


## Edit Data
- Form Edit tidak jauh berbeda dengan form tambah.
- Tetap menggunakan select2 untuk mempermudah perubahan.

## Detail Data
- Menampilkan modal detail
- Menampilkan informasi beberapa segment :
  - Informasi pasien
  - Informasi kunjungan
  - Informasi Nakes
  - Informasi Category
  - Informasi KFA
  - Informasi medication statement
    - Tanggal Start
    - Tanggal End
    - Dosis
    - Keterangan
    - Tanggal Efektif
  - Metadata

## Hapus Data
- Modal hapus data menampilkan detail informasi preview medication statement.
- Dibawahnya kemudian terdapat redaksi konfirmasi hapus "Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?"
- Redaksi konfirmasi hapus dibungkus oleh alert-warning.
- Apabila data sudah memiliki `SatuSehatCode` maka update ke satusehat. 
- Jika gagal batalkan proses

## Export
- Pada Tombol Export, informasi total baris data dalam bentuk text bold biasa (Bukan Form) dan menampilkan jumlah baris data dari tabel `medication_statement`.
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Menampilkan kolom lengkap medication statement

## Payload
Berikut contoh payload :
```
{
    "resourceType": "MedicationStatement",
    "status": "active",
    "category": {
        "coding": [
            {
                "system": "http://terminology.hl7.org/CodeSystem/medication-statement-category",
                "code": "community",
                "display": "Community"
            }
        ]
    },
    "medicationCodeableConcept": {
        "coding": [
            {
                "system": "http://sys-ids.kemkes.go.id/kfa",
                "code": "93002512",
                "display": "Amlodipine Besilate 5 mg Tablet (KIMIA FARMA)"
            }
        ]
    },
    "subject": {
        "reference": "Patient/{{Patient_id}}"
    },
    "dosage": [
        {
            "text": "1 kapsul 1 hari",
            "timing": {
                "repeat": {
                    "frequency": 1,
                    "period": 1,
                    "periodUnit": "d"
                }
            }
        }
    ],
    "effectiveDateTime": "2023-02-28T20:00:00+00:00",
    "dateAsserted": "2023-03-01T02:10:00+00:00",
    "informationSource": {
        "reference": "Patient/{{Patient_id}}"
    },
    "context": {
        "reference": "Encounter/{{Encounter_02}}"
    }
}
```
Untuk dosis bisa menggunakan text
```
{
  "dosage": [
    {
      "text": "1 tablet, 3 kali sehari sesudah makan"
    }
  ]
}
```

# Rencana Pengembangan (diperbarui sesuai Jawaban Atas Keputusan)

Rencana ini disusun dari isi dokumen di atas (termasuk contoh payload), `DB/schema.sql`, struktur tabel di database lokal, `DB/service_feature.json`, `_partial/Menu.php`, dan halaman resource SATUSEHAT MedicationStatement (https://satusehat.kemkes.go.id/platform/docs/id/fhir/resources/medication-statement/). Pola kode mengikuti fitur Clinical Impression (`_Page/ClinicalImpressionResume`).

## A. Temuan Awal
1. **Tabel `medication_statement`** (schema sama dengan database lokal, saat ini 0 baris):
   - Kode lokal `varchar(255) NOT NULL`, tanpa indeks unik, jadi keunikan diperiksa aplikasi.
   - `SatuSehatCode varchar(255) NOT NULL`: disimpan string kosong bila belum dikirim.
   - `patientId`, `encounterId` wajib. `medicalPersonelId` boleh NULL, tetapi `medicalPersonelName` wajib (salinan nama).
   - Kategori: Name, Display, Code, System, semuanya `NOT NULL`.
   - KFA: `KfaObatDisplay`, `KfaObatCode`, `KfaObatSystem`, semuanya boleh NULL.
   - `effectivePeriodStart` dan `effectivePeriodEnd` bertipe `date` dan boleh NULL.
   - `dateAsserted datetime NOT NULL`, `dosis text NOT NULL`, `Keterangan text` (boleh NULL).
   - `status enum('active','completed','entered-in-error','intended','stopped','on-hold','unknown','not-taken') NOT NULL`, sama dengan tabel Status di atas.
   - Metadata `CreateAt`/`CreateBy`/`UpdateAt`/`UpdateBy`.
2. **Relasi (K2, sudah diperbarui pengguna):** `patientId` → `patient` dan `encounterId` → `encounter` (`ON DELETE CASCADE`); `medicalPersonelId` → `medical_personel`, `CreateBy`/`UpdateBy` → `account` (`ON DELETE SET NULL`). Data ikut terhapus bila pasien atau kunjungannya dihapus.
3. **Penamaan kolom (K1):** `MedicatiionStatementCode` (huruf i ganda) dan `MedicalStatementCategoryName/Display/Code/System` (Medical, bukan Medication) diperbaiki sebelum pembuatan fitur (bagian N).
4. **Izin akses (K3):** kategori `Medication Statement` sudah ada di `DB/service_feature.json`, tetapi belum ada di tabel `service_feature` lokal. Izin akan ditambahkan pengguna lewat UI.
5. **Menu** "Medication Statement" (`Page=MedicationStatementResume`) sudah ada di `_partial/Menu.php`.
6. **Pencarian KFA** sudah ada di fitur Medication (`_Page/Medication/Select2SatuSehat.php`, GET `/kfa-v2/products/all`). System KFA: `http://sys-ids.kemkes.go.id/kfa`.
7. **Dokumentasi SATUSEHAT MedicationStatement:**
   - Halaman resource hanya memuat daftar elemen. Bertanda wajib: `status`, `medication[x]`, `subject`.
   - `category`: system `http://terminology.hl7.org/CodeSystem/medication-statement-category`.
   - `effective[x]`: `effectiveDateTime` atau `effectivePeriod` (start/end `YYYY-MM-DD`).
   - Waktu dikirim dalam UTC (`+00:00`) dan tidak boleh sebelum 03 Juni 2014.
   - Contoh payload dari pengguna (K9) memakai `medicationCodeableConcept` (KFA), `dosage.text`, `effectiveDateTime`, `dateAsserted`, `informationSource`, dan `context`, **tanpa `identifier`**.
   - Endpoint tidak tertulis di halaman resource. Rencana ini memakai pola endpoint yang sama dengan resource lain: POST `/fhir-r4/v1/MedicationStatement`, GET dan PUT `/fhir-r4/v1/MedicationStatement/{id}`.

## B. Struktur File (`_Page/MedicationStatementResume`, prefix `medicationStatementResume*`, CSRF `csrf_medication_statement_resume`)
| File | Fungsi |
|---|---|
| `MedicationStatementResume.php` | Halaman utama: tombol Export, Filter, Tambah; card tabel tanpa garis pemisah; paging |
| `ModalMedicationStatementResume.php` | Modal Filter, Tambah, Detail, Edit, Hapus, Export, Kirim, Respon SATUSEHAT, Detail Medication Statement (SATUSEHAT), Detail Pasien, Detail Kunjungan |
| `MedicationStatementResume.js` | Semua handler pada spesifikasi |
| `Common.php` | Helper bersama: akses, CSRF, daftar kategori dan status, validasi, query, render, resource SATUSEHAT |
| `FormFields.php` | Isian form Tambah/Edit (vertikal) |
| `FormTambahMedicationStatementResume.php`, `FormEditMedicationStatementResume.php` | Fragmen form |
| `TabelMedicationStatementResume.php` | Baris tabel sesuai filter dan paging |
| `ListKunjungan.php` | Opsi kunjungan milik pasien terpilih |
| `InfoMedicationStatementResume.php` | Alert informasi pasien, kunjungan, tenaga kesehatan, dan kategori |
| `Select2MedicationStatementResume.php` | Select2 `pasien`, `nakes`, dan `kfa` (limit 10, infinite scroll) |
| `ProsesTambah…`, `ProsesEdit…`, `ProsesHapus…`, `ProsesKirim…` | Proses simpan, ubah, hapus, kirim |
| `DetailMedicationStatementResume.php`, `DetailSatuSehatMedicationStatementResume.php` | Detail lokal dan detail dari SATUSEHAT (GET) |
| `FormHapusMedicationStatementResume.php`, `FormKirimMedicationStatementResume.php` | Pratinjau hapus dan pratinjau kirim |
| `CountExport.php`, `ProsesExportMedicationStatementResume.php` | Jumlah data dan file Excel (PhpSpreadsheet) |

Pendaftaran: `_partial/RoutingPage.php`, `_partial/Modal.php`, `_partial/RoutingJs.php` (termasuk daftar halaman Select2), judul pada `_partial/Head.php`, dan kelas Select2 pada `assets/css/main.css`. `_partial/Menu.php` tidak berubah. README diperbarui. Setiap proses yang berhasil dicatat ke tabel `log` dengan `LogFeatureActivity()`.

Kode yang dipakai ulang: fragmen Detail Pasien (`_Page/Pasien/FormDetail.php`) dan Detail Kunjungan (`_Page/Kunjungan/FormDetail.php`), pola Select2 pasien/nakes, daftar kunjungan, alert informasi, koneksi SATUSEHAT (token, organisasi, request, ringkasan respons) dari fitur Clinical Impression, dan pola pencarian KFA dari fitur Medication.

## C. Izin Akses (sesuai `DB/service_feature.json`, kategori `Medication Statement`)
| Aksi | Izin |
|---|---|
| Halaman, tabel, filter, paging | `List Medication Statement` |
| Detail, Detail Medication Statement (SATUSEHAT) | `Detail Medication Statement` |
| Tambah (termasuk Select2 pasien/nakes/KFA, daftar kunjungan, alert informasi) | `Tambah Medication Statement` |
| Edit, badge Kirim, dan proses kirim | `Edit Medication Statement` |
| Hapus | `Hapus Medication Statement` |
| Export | `Export Medication Statement` |
| Detail Pasien / Detail Kunjungan | `List Patient` / `Detail Encounter` (sama dengan fitur Resume lain) |

Pencarian KFA di fitur ini memakai izin Tambah/Edit fitur ini, bukan `Search KFA` milik fitur Medication.

## D. Tabel Data
- Default `ORDER BY id_medication_statement DESC`. Teks dipotong 20 karakter dengan `...`, dan teks lengkap pada `title`.
- Kolom: No, No.RM, Nama Pasien, Tgl.Kunjungan (zona waktu pengguna), Practitioner (`medicalPersonelName`), Obat (`KfaObatDisplay`), ID Med Statement (`SatuSehatCode`), Status, Opsi.
- No.RM membuka Detail Pasien, Tgl.Kunjungan membuka Detail Kunjungan.
- Status tampil sebagai badge berbahasa Indonesia: Aktif, Selesai, Salah Input, Direncanakan, Dihentikan, Ditunda, Tidak Diketahui, Tidak Dikonsumsi.
- ID Med Statement (K10): kosong → badge warning `Kirim` (ikon `bi-send`) yang membuka Modal Kirim berisi parameter payload; terisi → teks hijau yang membuka Detail Medication Statement dari SATUSEHAT.
- Obat kosong (KFA belum diisi) tampil `-`.
- Opsi: dropdown Detail (`bi-info-circle`), Edit (`bi-pencil-square`), Hapus (`bi-trash3`), sesuai izin.
- Filter: jumlah baris, dasar urutan, tipe urutan, kata kunci per kolom (No.RM, Nama Pasien, Practitioner, Obat, ID Med Statement, Kode Medication Statement) atau semua kolom, status, kategori, status kirim SATUSEHAT (sudah/belum), rentang tanggal kunjungan.

## E. Form Tambah / Edit (vertikal)
1. **Pasien** (Select2, wajib, limit 10, infinite scroll). Setelah dipilih: alert-success berisi No.RM, nama, NIK (disensor 3 digit terakhir), tanggal lahir, jenis kelamin, ID IHS.
2. **Kunjungan** (select, wajib). Muncul setelah pasien dipilih, berisi kunjungan milik pasien (terbaru di atas). Setelah dipilih: alert-success berisi kode kunjungan, tanggal, poli/tujuan, status, ID Encounter.
3. **Tenaga Kesehatan** (Select2, wajib, limit 10, infinite scroll; tenaga medis berstatus dihapus tidak ditampilkan, kecuali nilai lama saat edit). Setelah dipilih: alert-success berisi nama, NIK (disensor), ID Practitioner.
4. **Obat KFA** (Select2 pencarian ke SATUSEHAT, limit 10, infinite scroll, opsional, K5). Setelah dipilih, isian **Kode KFA**, **Display KFA**, dan **System KFA** terisi otomatis dan tetap bisa diubah manual. System default `http://sys-ids.kemkes.go.id/kfa`. Bila KFA kosong, form menampilkan keterangan bahwa data belum bisa dikirim ke SATUSEHAT sebelum KFA diisi.
5. **Kategori Medication Statement** (select option, wajib karena kolomnya `NOT NULL`). Daftar tetap disimpan di `Common.php`, tanpa tabel baru, mengikuti tabel Referensi Parameter (K6). Setelah dipilih: alert-success berisi Nama, Display, Code, System.

   | Nama (lokal) | Code | Display | System |
   |---|---|---|---|
   | Rawat Inap | `inpatient` | Inpatient | `http://terminology.hl7.org/CodeSystem/medication-statement-category` |
   | Rawat Jalan | `outpatient` | Outpatient | sama |
   | Penggunaan Obat di Rumah / Komunitas | `community` | Community | sama |
   | Obat Berdasarkan Pernyataan Pasien | `patientspecified` | Patient Specified | sama |

6. **Tanggal Mulai** (`effectivePeriodStart`, date) dan **Tanggal Selesai** (`effectivePeriodEnd`, date), opsional.
7. **Tanggal Pernyataan** dan **Jam Pernyataan** (`dateAsserted`, date + time, wajib): waktu pasien menyatakan riwayat obat tersebut (K11). Diisi dalam zona waktu pengguna, lalu disimpan dalam UTC. Default: waktu sekarang.
8. **Dosis** (textarea, wajib karena kolom `NOT NULL`, maksimal 1.000 karakter).
9. **Keterangan** (textarea, opsional, maksimal 5.000 karakter).
10. **Status** (select, wajib, default `active`; `entered-in-error` hanya tersedia saat edit).
11. **ID Medication Statement** (`SatuSehatCode`) dan checkbox "Kirim ke SATUSEHAT" di bawahnya. Bila dicentang, isian ID dikosongkan dan menjadi readonly.

Edit (K4): isian sama dengan Tambah dan tetap memakai Select2, kecuali **pasien dan kunjungan yang tampil readonly**.

## F. Validasi (server)
- Token CSRF, izin, dan isian wajib: pasien, kunjungan, tenaga kesehatan, kategori, tanggal dan jam pernyataan, dosis, status.
- Pasien ada; kunjungan milik pasien; tenaga medis ada dan tidak dihapus (kecuali nilai lama saat edit).
- Edit: pasien dan kunjungan diambil dari data tersimpan, bukan dari input (K4).
- Kategori harus salah satu dari 4 Code pada daftar tetap; Nama, Display, dan System diambil dari daftar, bukan dari input.
- KFA, bila diisi: Kode KFA hanya angka (maksimal 50); Display maksimal 255 karakter; System URL http(s) maksimal 255 karakter. Bila Kode diisi, Display wajib; System kosong diisi default.
- Tanggal (K7):
  - `effectivePeriodStart` tidak boleh melebihi `effectivePeriodEnd` (spesifikasi).
  - Tanggal selesai hanya boleh diisi bila tanggal mulai diisi.
  - Tanggal mulai boleh sebelum tanggal kunjungan (riwayat obat).
  - Tanggal mulai dan selesai boleh di masa depan (misalnya status `intended`); waktu pernyataan tidak boleh di masa depan.
  - Semua tanggal tidak sebelum 03 Juni 2014 (aturan SATUSEHAT).
- Status harus salah satu nilai enum; `entered-in-error` ditolak saat tambah.
- ID Medication Statement manual: huruf, angka, tanda hubung, titik, maksimal 255 karakter, unik.
- Karakter kontrol ditolak, spasi berlebih dirapikan (dosis dan keterangan tetap mempertahankan baris baru).
- **Duplikat kode** (spesifikasi, K8): `MedicationStatementCode` dibuat sistem saat proses tambah berupa UUID v4 acak, diperiksa unik, tidak tampil sebagai isian form, dan tidak berubah saat edit.
- **Duplikat data** (spesifikasi, K5): pasien + kunjungan + Kode KFA yang sama tidak boleh tersimpan dua kali. Bila Kode KFA kosong, dibandingkan dengan Display KFA (tanpa membedakan huruf besar/kecil). Bila keduanya kosong, tidak diperiksa.
- Saat simpan:
  - `medicalPersonelName` disalin dari tenaga medis terpilih.
  - `CreateAt`/`CreateBy` saat tambah, `UpdateAt`/`UpdateBy` saat edit (UTC).
  - Bila kirim dicentang tetapi data belum lengkap (bagian L), data lokal tetap tersimpan dan daftar kekurangan ditampilkan. Bila pengiriman gagal, data lokal tetap tersimpan dan pesan gagal beserta respons ditampilkan (pola Clinical Impression).

## G. Detail (izin `Detail Medication Statement`)
Segmen sesuai spesifikasi:
- Informasi Pasien, Informasi Kunjungan, Informasi Nakes.
- Informasi Kategori (nama, display, code, system).
- Informasi KFA (kode, display, system).
- Informasi Medication Statement: kode lokal, status, tanggal mulai, tanggal selesai, dosis, keterangan, tanggal pernyataan (`dateAsserted`, zona waktu pengguna, K11), ID SATUSEHAT.
- Metadata.

## H. Hapus (hard, izin `Hapus Medication Statement`)
- Pratinjau detail, lalu kalimat dalam alert-warning: "Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?"
- Bila punya `SatuSehatCode`: GET resource, ubah `status` menjadi `entered-in-error`, lalu PUT. Bila gagal, penghapusan dibatalkan dan respons ditampilkan.
- `DELETE` baris medication statement.

## I. Export (izin `Export Medication Statement`)
- Modal menampilkan teks tebal "Jumlah Data" dan jumlah semua baris `medication_statement` (teks biasa, bukan form).
- Excel berisi semua baris tanpa batas: ID, kode lokal, ID SATUSEHAT, pasien (No.RM, nama, IHS), kunjungan (kode, tanggal, ID Encounter), tenaga kesehatan (nama, ID Practitioner), kategori (nama, display, code, system), KFA (kode, display, system), tanggal mulai, tanggal selesai, tanggal pernyataan, dosis, keterangan, status, dan metadata. Kolom kode ditulis sebagai teks.

## J. Resource SATUSEHAT
Disusun mengikuti contoh payload pengguna (K9):
```json
{
  "resourceType": "MedicationStatement",
  "status": "{status}",
  "category": { "coding": [{ "system": "{MedicationStatementCategorySystem}", "code": "{MedicationStatementCategoryCode}", "display": "{MedicationStatementCategoryDisplay}" }] },
  "medicationCodeableConcept": { "coding": [{ "system": "{KfaObatSystem}", "code": "{KfaObatCode}", "display": "{KfaObatDisplay}" }] },
  "subject": { "reference": "Patient/{IHS pasien}", "display": "{nama pasien}" },
  "dosage": [{ "text": "{dosis}" }],
  "effectivePeriod": { "start": "{effectivePeriodStart}", "end": "{effectivePeriodEnd}" },
  "dateAsserted": "{dateAsserted, UTC YYYY-MM-DDThh:mm:ss+00:00}",
  "informationSource": { "reference": "Patient/{IHS pasien} atau Practitioner/{id_practitioner}", "display": "{nama}" },
  "context": { "reference": "Encounter/{ID Encounter}" },
  "note": [{ "text": "{Keterangan}" }]
}
```
- **identifier tidak dikirim**, mengikuti contoh payload (system identifier MedicationStatement tidak tertulis di dokumentasi). Kode lokal tetap disimpan di database.
- **Dosis:** dikirim sebagai `dosage.text` saja, sesuai contoh kedua. `timing` tidak dikirim karena tabel tidak menyimpan frekuensi.
- **Periode:** contoh memakai `effectiveDateTime`, sedangkan tabel menyimpan tanggal mulai dan selesai. Dikirim sebagai `effectivePeriod` (dicantumkan di halaman resource, format `YYYY-MM-DD`) bila tanggal mulai terisi; `end` hanya dikirim bila tanggal selesai terisi. Bila keduanya kosong, `effective[x]` tidak dikirim. Bila SATUSEHAT menolak, opsi lain adalah mengirim tanggal mulai sebagai `effectiveDateTime`.
- **informationSource (K12):** kategori `patientspecified` → `Patient/{IHS pasien}`; kategori lain → `Practitioner/{id_practitioner}`.
- `display` pada `subject` dan `informationSource` ditambahkan seperti fitur Resume lain (opsional dalam FHIR).
- `note` hanya dikirim bila keterangan terisi (elemen ada di halaman resource, tidak ada di contoh).
- Tambah: POST. Edit dengan checkbox dicentang: PUT bila ID sudah ada, POST bila belum.
- Detail Medication Statement (SATUSEHAT): GET `/MedicationStatement/{id}`, ringkasan parameter dan JSON mentah.

## K. Modal Kirim (izin `Edit Medication Statement`)
- Menampilkan parameter payload yang akan dikirim (tabel ringkasan dan JSON, K10).
- Bila lengkap: alert-success "data siap dikirim". Bila belum: alert-danger berisi daftar kekurangan dan tombol kirim nonaktif.

## L. Syarat Kelengkapan Kirim
- Organisasi aktif SATUSEHAT tersedia.
- IHS pasien terisi (`subject`, wajib).
- ID Encounter kunjungan terisi (`context`).
- `id_practitioner` tenaga medis terisi, bila kategori bukan `patientspecified` (`informationSource`).
- Kode, Display, dan System KFA terisi (`medication[x]`, wajib). Pesan peringatan menjelaskan bahwa KFA harus dilengkapi lewat Edit sebelum dikirim (K5).
- Data berstatus `entered-in-error` tanpa ID tidak bisa dikirim.

## M. Ringkasan Keputusan
- **K1:** nama kolom diperbaiki di database dan `DB/schema.sql` (bagian N).
- **K2:** relasi tabel sudah ditambahkan pengguna; data ikut terhapus bersama pasien/kunjungan.
- **K3:** izin mengikuti `DB/service_feature.json` (kategori `Medication Statement`); database diisi pengguna lewat UI.
- **K4:** saat edit, pasien dan kunjungan readonly; isian lain tetap memakai Select2.
- **K5:** KFA boleh kosong saat simpan; diperingatkan di form dan diwajibkan saat kirim.
- **K6:** nama lokal kategori mengikuti kolom Istilah Lokal pada Referensi Parameter.
- **K7:** aturan tanggal sesuai usulan.
- **K8:** kode lokal UUID v4 dibuat saat proses tambah.
- **K9:** payload mengikuti contoh pengguna (tanpa identifier; dosis sebagai teks).
- **K10:** badge Kirim bila `SatuSehatCode` kosong (Modal Kirim dengan parameter payload); teks hijau bila sudah ada (Detail dari SATUSEHAT).
- **K11:** `dateAsserted` = waktu pasien menyatakan riwayat obat.
- **K12:** `informationSource` Patient untuk `patientspecified`, Practitioner untuk kategori lain.
- **K13:** salah tulis pada bagian spesifikasi sudah diperbaiki.

## N. Perbaikan Nama Kolom (K1, sudah dikerjakan)
Tabel masih kosong (0 baris), jadi aman diubah dengan `ALTER TABLE … RENAME COLUMN` di database lokal, lalu disamakan di `DB/schema.sql`:

| Nama lama | Nama baru |
|---|---|
| `MedicatiionStatementCode` | `MedicationStatementCode` |
| `MedicalStatementCategoryName` | `MedicationStatementCategoryName` |
| `MedicalStatementCategoryDisplay` | `MedicationStatementCategoryDisplay` |
| `MedicalStatementCategoryCode` | `MedicationStatementCategoryCode` |
| `MedicalStatementCategorySystem` | `MedicationStatementCategorySystem` |

Komentar kolom `KfaObatDisplay` ("Display bat KFA") ikut diperbaiki menjadi "Display obat KFA". Tipe data, nullability, dan relasi tidak berubah.

Status: sudah diterapkan di database lokal (`ALTER TABLE … RENAME COLUMN`) dan di `DB/schema.sql`. Kode fitur memakai nama kolom baru.

## Jawaban Atas Keputusan
K1 : Ya, bantu perbaiki 
K2 : Saya telah memperbaharui tabel pada database, periksa ulang.
K3 : Saya telah memperbaharui `DB\service_feature.json` sedangkan databasenya nanti saya tambahkan melalui Ui
K4 : Ya, setuju. Khusus untuk pasien dan kunjungan buat readonly
K5 : Perbolehkan kosong, jika nakes tidak tahu atau tidak ditemukan pada KFA. Namun nanti peringatkan saat kirim ke satusehat.
K6 : Sudah saya perbaharui pada `.agent\Prompt\MedicationStatementResume.md`
K7 : Ya, setuju
K8 : Ya, setuju. Generate saat proses
K9 : Sudah saya sertakan contoh payload pada `.agent\Prompt\MedicationStatementResume.md`
K10 : Buat badge kirim jika `SatuSehatCode` belum ada. Tampilkan modal kirim, menampilkan parameter payload yang akan dikirim. Jika sudah, buat text hijau bisa di click dan menampilkan modal detail medication statement dari satusehat.
K11 : Ya, `dateAsserted` adalah tanggal dimana pasien menyatakan hal tersebut.
K12 : Ya, setuju
K13 : Ya, bantu perbaiki

## Catatan Saat Pembuatan
- Seluruh file pada bagian B sudah dibuat dan didaftarkan di `_partial/RoutingPage.php`, `_partial/Modal.php`, `_partial/RoutingJs.php` (termasuk daftar halaman Select2), dan `_partial/Head.php` (judul "Medication Statement"). Kelas Select2 `.ms-resume-select2` ditambahkan di `assets/css/main.css` (versi CSS dinaikkan ke `v=47`). `_partial/Menu.php` tidak berubah.
- Informasi tenaga kesehatan pada form memakai alert-success, sesuai spesifikasi (fitur Resume lain memakai alert-secondary).
- Konfirmasi hapus memakai alert-warning sesuai spesifikasi. Bila data sudah terkirim, keterangan pembaruan status SATUSEHAT ditampilkan dalam alert-info terpisah.
- Pencarian KFA hanya mencari produk farmasi (`product_type=farmasi`), minimal 3 huruf.
- Kolom KFA yang kosong disimpan sebagai NULL. System KFA hanya disimpan bila Kode atau Display KFA terisi.
- Pengujian dilakukan dengan izin sementara (dihapus kembali) pada data pasien 2, kunjungan 1, nakes 3:
  - validasi tambah/edit (wajib, kategori, kunjungan milik pasien, urutan dan batas tanggal, waktu pernyataan di masa depan, Kode KFA, status `entered-in-error` saat tambah);
  - duplikat per Kode KFA dan per Display KFA, duplikat ID manual;
  - edit dengan pasien/kunjungan yang dimanipulasi (tetap memakai data tersimpan);
  - tabel, filter (kategori, kata kunci), urutan, daftar kunjungan, Select2 pasien/nakes/KFA, alert informasi;
  - detail, form edit, form kirim (payload dan `informationSource` Patient/Practitioner), kirim yang belum lengkap;
  - hapus tanpa ID SATUSEHAT, pembatalan hapus saat GET SATUSEHAT gagal (ID palsu, HTTP 404), detail SATUSEHAT dengan ID palsu;
  - count, export, render halaman dan modal, akses ditolak, token CSRF salah, dan pencatatan log.
- Hasil uji kirim pengguna: `effectivePeriod` berformat `YYYY-MM-DD` ditolak sebagai "Invalid date time value" (Rule 10477, 10478) walau tanggalnya sudah lampau, sama seperti Episode Of Care. Tanggal kini dikirim sebagai dateTime pukul 00:00 zona waktu pengguna (`2026-12-21T00:00:00+07:00`). Tanggal mulai/selesai di masa depan tetap boleh disimpan (K7), tetapi masuk daftar kekurangan saat kirim karena SATUSEHAT menolak tanggal masa depan.
- Selama pengujian tidak ada POST/PUT ke SATUSEHAT. Permintaan ke SATUSEHAT hanya GET: pencarian KFA dan GET dengan ID palsu. Data uji, log uji, dan izin sementara sudah dihapus.
