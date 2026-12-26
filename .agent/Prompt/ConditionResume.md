# Condition Resume
Merupakan fitur untuk mengelola hasil diagnosis pasien dalam sebuah kunjungan.
Dalam sebuah kunjungan memungkinkan memiliki banyak keputusan diagnosis (1-n).
Diagnosis bertumpu pada referensi ICD10 yang dicatat pada tabel `icd`.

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
Ijin Akses fitur ini menggunakan `feature_category: Condition` sesuai yang tertulis pada `DB/service_feature.json`

## Tabel Yang Terlibat
- `diagnosis`
- `patient`
- `encounter`
- `medical_personel`
- `icd`

## Style
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

## Validasi
Seorang tenaga medis yang sama tidak bisa menambahkan diagnosa yang sama dalam waktu yang sama dan category yang sama. Ini kemungkinan duplikat. Dan Sistem perlu mencegahnya.


## Persiapan
- Pastikan fitur ditulis di `_Page/ConditionResume`
- Membuat halaman utama di `_Page/ConditionResume/ConditionResume.php` yang berisikan :
  - Tombol Export
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data `Condition Resume`
  - Pagging

- Membuat tampilan modal `_Page/ConditionResume/ModalConditionResume.php` yang berisikan :
  - Modal Form Filter
  - Modal Tambah 
  - Modal Detail 
  - Modal Edit/Ubah 
  - Modal Hapus 
  - Modal Export 

- Membuat script Jquery/Javascript `_Page\ConditionResume\ConditionResume.js` yang berfungsi untuk handle proses berikut:
  - Tampilan Tabel, Filter dan Pagging.
  - List Option Select2 Pasien
  - List Option Kunjungan berdasarkan pasien
  - List Option Select2 Tenaga Medis (Dokter)
  - List Option ICD Version (Distinct dari tabel `icd`)
  - List Option (Select2) ICD Code (pencarian kode diagnosis dari tabel `icd`)
  - Handle Submit Tambah Data.
  - Handle Form dan Submit Edit
  - Handle Menampilkan Detail.
  - Handle Form dan Submit Hapus Data
  - Handle Form dan Submit Export

- Membuat Script PHP untuk handle proses berikut:
  - Menampilkan baris tabel data berdasarkan filter dan pagging.
  - Menampilkan list pasien
  - Menampilkan list kunjungan berdasarkan pasien
  - Menampilkan list tenaga medis
  - Menampilkan list ICD Version (Distinct dari tabel `icd`)
  - Menampilkan list ICD Code (pencarian kode diagnosis dari tabel `icd`)
  - Proses Insert Data
  - Menampilkan detail data.
  - Proses Edit Data
  - Proses Hapus Data
  - Proses Export data ke excel

## Tabel Data
Secara default, data diurutkan berdasarkan `diagnosisId` dengan cara `descending`. Sehingga data yang ditampilkan secara default adalah dari data terbaru ke data yang paling lama.

**Kolom Tabel Yang Ditampilkan :**
- No           : Nomor Urut Data
- No.RM        : `noMedicalRecord` dari tabel `patient`
- Nama Pasien  : `name` dari tabel `patient`
- Tgl.Kunjungan: `registrationDatetime` dari tabel `encounter` menggunakan format dd/mm/YYYY H: i T (Zona waktu lokal user)
- Dokter       : `name` dari tabel `medical_personel`
- Kategori     : `category` dari tabel `diagnosis`
- ICD Code     : `icdCode` dari tabel `diagnosis`
- Kasus        : `caseStatus` dari tabel `diagnosis`
- Kepastian    : `certaintyStatus` dari tabel `diagnosis`
- ID Condition : `idCondition` dari tabel `diagnosis`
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

**ICD Code  :**
- Text Berwarna biru (primary)
- Dapat Di click dan menampilkan modal detail ICD dari tabel `icd`.

**ID Condition  :**
- Text Berwarna hijau (success)
- Dapat Di click dan menampilkan modal detail condition dari satusehat (Jika ada nilainya).
- Jika belum ada, menampilkan badge warning (Kirim) dan menampilkan modal kirim condition ke satusehat dengan menampilkan detail parameter yang akan dikirim.

## Modal Tambah Condition Resume
- Pilih Pasien (Select2)
- Pilih Kunjungan berdasarkan Pasien (Select Option)
- Pilih Tenaga medis yang menegakan diagnosis (Dokter) (Select2)
- Pilih Kategori Diagnosis (Select Option)
- Pilih dan cari kode diagnosis (Select2)
- Pilih status kasus
- Pilih status kepastian
- Mengisi keterangan dokter (textarea, opsional)
- Mengisi Form ID Condition jika sudah ada.
- Checkbox kirim Condition Ke Satusehat, jika di check maka sistem akan mengirimkan data ke satusehat.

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
- Informasi Diagnosis dan tenaga kesehatan
- Informasi Status
- Metadata

## Modal Hapus
Modal hapus menampilkan preview detail diagnosis :
- Informasi Pasien
- Informasi Kunjungan
- Informasi Diagnosis

## Proses Hapus

## Proses Export

## Modal Kirim Condition Satusehat

## Proses Kirim Condition Satusehat

---

# Rencana Pengembangan (diperbarui sesuai jawaban K1–K15)

Catatan: bagian ini disusun dari `DB/schema.sql`, `DB/service_feature.json`, database lokal, kode `_API/Diagnosis`, fitur Observation Resume, dan dokumentasi SATUSEHAT. Keputusan K1–K15 sudah dijawab (K1–K14 di bagian "Jawaban Atas Keputusan" di akhir dokumen; K15: duplikat dinilai per hari).

## A. Temuan Awal
1. **Izin akses** `feature_category: Condition` (`service_feature.json`): `List Condition`, `Detail Condition`, `Create Condition`, `Update Condition`, `Delete Condition`, `Export Condition`.
   - Database lokal baru memuat 4 baris (List, Create, Update, Delete). **`Detail Condition` dan `Export Condition` perlu diimpor ke tabel `service_feature`** dan diberikan ke level akses; tanpa itu modal Detail dan Export tidak bisa dibuka siapa pun.
2. **Tabel `diagnosis`** (belum ada data):
   - `category` enum `Admission, Provisional, Primary, Secondary, Working, Differential, Final` (wajib).
   - `icdVersion` enum `ICD9, ICD10, ICD11`; `icdCode` varchar(20); `icdDescription` text (wajib); `diagnosisText` text (opsional).
   - `caseStatus` enum `Baru, Lama, Kambuh, Kronis`; `certaintyStatus` enum `Provisional, Final`.
   - `idCondition` varchar(50) nullable; `medicalPersonelId` nullable; `createAt/updateAt` (UTC), `createBy/updateBy`.
   - FK: patient/encounter/medical_personel `ON DELETE CASCADE`.
   - Satu-satunya tabel lain yang merujuk `diagnosis` adalah `episode_of_care.diagnosisId` (`ON DELETE CASCADE`) → dicegah di proses hapus (K13).
3. **Tabel `icd`**: `id_icd`, `kode` (UNIQUE), `long_des`, `short_des`, `icd` (enum `ICD9/ICD10/ICD11`). Data lokal: 102 baris, versi yang ada `ICD9` dan `ICD10`.
4. **Fitur ICD** (`_Page/Icd`) sudah punya detail: `FormIcd.php?mode=detail&id={id_icd}` dengan izin `List ICD`. Tabel `diagnosis` hanya menyimpan `icdCode`, jadi `id_icd` dicari lewat `icd.kode` (unik).
5. **API lama** `_API/Diagnosis/*` sudah mengirim Condition, tetapi memetakan `Final → clinicalStatus resolved` dan mematikan verifikasi SSL. Pola itu **tidak diikuti**, dan API lama **tidak diubah**.
6. **Dokumentasi SATUSEHAT Condition** ([resource Condition](https://satusehat.kemkes.go.id/platform/docs/id/fhir/resources/condition/)):
   - Elemen wajib (bertanda *): `code`, `subject` (`Patient/{IHS}`), `encounter` (`Encounter/{ID}`).
   - Opsional: `identifier` (`http://sys-ids.kemkes.go.id/condition/{Organization ID}`), `clinicalStatus` (`http://terminology.hl7.org/CodeSystem/condition-clinical`), `verificationStatus` (`http://terminology.hl7.org/CodeSystem/condition-ver-status`), `category` (`http://terminology.hl7.org/CodeSystem/condition-category`, `encounter-diagnosis`), `onset[x]`, `recordedDate`, `recorder` (`Practitioner/{ID}`), `note`.
   - ICD-10 memakai system `http://hl7.org/fhir/sid/icd-10`. "Satu payload Condition hanya dapat digunakan untuk melaporkan 1 kode ICD-10."
   - Tidak ada aturan tertulis tentang PUT, DELETE, atau `entered-in-error`, tidak ada contoh body POST lengkap, dan **tidak ada system resmi untuk ICD9 atau ICD11** pada halaman tersebut.
7. **Menu** Rekam Medis → Condition sudah mengarah ke `Page=ConditionResume`; halamannya belum ada.

## B. Struktur File (`_Page/ConditionResume`, mengikuti pola Observation Resume)
| File | Fungsi |
|---|---|
| `ConditionResume.php` | Halaman: tombol Export, Filter, Tambah; card tabel tanpa garis pemisah header/body/footer; paging |
| `ModalConditionResume.php` | Modal Filter, Tambah, Edit, Detail, Hapus, Export, Kirim, Detail SATUSEHAT, respons SATUSEHAT, serta detail Pasien/Kunjungan/ICD (memakai fragmen fitur lain) |
| `ConditionResume.js` | Tabel, filter, paging, Select2, submit form, modal |
| `Common.php` | Helper, CSRF `csrf_condition_resume`, validasi, query bersama, resource Condition, koneksi SATUSEHAT (`/fhir-r4/v1/Condition`) |
| `TabelConditionResume.php` | Baris tabel + metadata paging |
| `Select2ConditionResume.php` | `type=pasien` / `type=dokter` / `type=icd` (infinity scroll, 10 per halaman) |
| `ListKunjungan.php` | Option kunjungan milik pasien |
| `ListIcdVersion.php` | `SELECT DISTINCT icd FROM icd` |
| `FormFields.php`, `FormTambahConditionResume.php`, `FormEditConditionResume.php` | Form vertikal (satu kolom) |
| `ProsesTambahConditionResume.php`, `ProsesEditConditionResume.php` | Validasi, transaksi, kirim opsional |
| `DetailConditionResume.php`, `DetailSatuSehatConditionResume.php` | Detail lokal dan detail resource Condition (GET) |
| `FormHapusConditionResume.php`, `ProsesHapusConditionResume.php` | Preview dan hapus |
| `FormKirimConditionResume.php`, `ProsesKirimConditionResume.php` | Modal persiapan kirim dan proses POST |
| `CountExport.php`, `ProsesExportConditionResume.php` | Export Excel (PhpSpreadsheet) |

Wiring: `_partial/RoutingPage.php`, `Modal.php`, `RoutingJs.php` (termasuk daftar halaman Select2), `Head.php` (judul "Condition Resume", versi `main.css` naik bila ada CSS baru), dan README.

## C. Izin Akses (K1)
| Aksi | Izin |
|---|---|
| Halaman, tabel, filter | `List Condition` |
| Detail diagnosis, detail Condition SATUSEHAT | `Detail Condition` |
| Tambah | `Create Condition` |
| Edit, badge dan modal Kirim | `Update Condition` |
| Hapus | `Delete Condition` |
| Export | `Export Condition` |
| Klik No.RM / Tgl.Kunjungan / ICD Code | `List Patient` / `Detail Encounter` / `List ICD` (fragmen fitur lain) |

## D. Tabel Data
- Default `ORDER BY diagnosisId DESC`; teks dipotong 20 karakter dengan `title` berisi teks lengkap.
- Kolom: No, No.RM (biru, detail pasien), Nama Pasien, Tgl.Kunjungan (biru, detail kunjungan, format `dd/mm/YYYY H:i T` zona waktu pengguna), Dokter, Kategori, ICD Code (biru, detail ICD), Kasus, Kepastian, ID Condition, Opsi.
- ICD Code: bila kode sudah tidak ada di tabel `icd`, modal menampilkan data tersimpan (`icdVersion`, `icdCode`, `icdDescription`) dengan keterangan bahwa referensinya tidak ditemukan.
- ID Condition:
  - Terisi: teks hijau, klik membuka detail Condition dari SATUSEHAT (GET).
  - Kosong: **badge warning** "Kirim" berikon `bi-send` (K8, sama dengan Observation dan General Consent). Badge hanya tampil bagi izin `Update Condition`; selain itu tampil "-".
- Opsi (dropdown): Detail (`bi-eye`), Edit (`bi-pencil-square`), Hapus (`bi-trash3`), masing-masing sesuai izin.
- Filter: jumlah baris, urutan (kolom tabel), dasar pencarian + kata kunci (No.RM, nama pasien, dokter, ICD Code, deskripsi ICD, ID Condition), kategori, kasus, kepastian, versi ICD, dan status ID Condition (terkirim/belum).

## E. Form Tambah / Edit (vertikal)
1. Pasien (Select2: No.RM/nama/NIK).
2. Kunjungan milik pasien (select option, terbaru lebih dulu). **Semua status kunjungan boleh dipilih** (K10).
3. Dokter (Select2: hanya `Dokter Umum` dan `Dokter Spesialis` yang tidak berstatus Dihapus) (K9).
4. Kategori diagnosis (select: 7 nilai enum dengan label Indonesia).
5. Versi ICD (select dari `DISTINCT icd`; **semua versi boleh dipilih**, termasuk ICD11 bila kelak ada datanya) (K5) → menyaring Select2 kode diagnosis.
6. Kode diagnosis (Select2 dari `icd` sesuai versi, cari `kode`/`long_des`/`short_des`, tampil `kode - long_des`).
7. Status kasus (Baru/Lama/Kambuh/Kronis).
8. Status kepastian (Provisional/Final, label Sementara/Tetap).
9. Keterangan dokter `diagnosisText` (textarea opsional) (K6).
10. ID Condition + checkbox "Kirim ke SATUSEHAT" (pola Observation: dicentang → input readonly dan dikosongkan; tidak dicentang → ID boleh diisi manual dan tidak dikirim).

Edit (K12):
- Pasien dan kunjungan **ditampilkan sebagai teks dan tidak dapat diubah**; server memakai nilai tersimpan dan mengabaikan input klien.
- Field lain sama dengan form tambah.
- Bila sudah punya ID Condition dan dicentang, resource diperbarui dengan PUT.

## F. Validasi (server)
- CSRF; mandatory: pasien, kunjungan, dokter, kategori, versi ICD, kode ICD, kasus, kepastian.
- Kunjungan milik pasien. Dokter ada, berkategori dokter, dan tidak berstatus Dihapus (pada edit, dokter lama tetap diterima selama tidak diganti).
- Kode ICD harus ada di `icd` dengan versi yang dipilih; `icdVersion`, `icdCode`, `icdDescription` (`long_des`) diambil dari database, bukan dari input klien.
- Enum diperiksa terhadap daftar nilai yang sah.
- ID Condition manual: pola `^[A-Za-z0-9\-]{1,50}$` dan tidak dipakai data lain.
- `diagnosisText`: di-trim, maksimal 2.000 karakter, disimpan apa adanya dan di-escape saat tampil.
- **Waktu diagnosis** (K2, K11): `createAt` diisi otomatis dengan tanggal dan jam sekarang (UTC) saat data dibuat, dan tidak berubah saat edit.
- **Duplikat** (aturan bagian Validasi, K2, K15): ditolak bila sudah ada diagnosis dengan **pasien, kunjungan, dokter, kode ICD, dan kategori yang sama pada hari yang sama**.
  - "Hari yang sama" dihitung dari `createAt` yang dikonversi ke zona waktu pengguna yang menyimpan (rentang 00:00–23:59 hari itu, diubah ke UTC untuk query).
  - Pengecekan dilakukan di dalam transaksi dengan penguncian (`GET_LOCK` per kunjungan) agar dua kiriman bersamaan tidak sama-sama lolos.
  - Pada edit, baris sendiri dikecualikan dan hari dari `createAt` lama yang dipakai, sehingga mengganti dokter, kode ICD, atau kategori menjadi kombinasi yang sudah ada pada hari itu juga ditolak.
- Saat kirim dicentang: kelengkapan diperiksa **sebelum commit**. Bila kurang, seluruh proses dibatalkan dan kekurangan ditampilkan. Kelengkapan yang diperiksa:
  - ID IHS pasien
  - ID Encounter kunjungan
  - ID Practitioner dokter
  - versi ICD yang punya system FHIR (lihat G)
  - kredensial aktif dengan Organization ID
- Edit mencatat `updateAt` (UTC) dan `updateBy` (akun login).

## G. Resource Condition yang Dikirim
```json
{
  "resourceType": "Condition",
  "identifier": [{ "system": "http://sys-ids.kemkes.go.id/condition/{Organization ID}", "value": "{diagnosisId}" }],
  "clinicalStatus": { "coding": [{ "system": "http://terminology.hl7.org/CodeSystem/condition-clinical", "code": "active", "display": "Active" }] },
  "verificationStatus": { "coding": [{ "system": "http://terminology.hl7.org/CodeSystem/condition-ver-status", "code": "provisional | confirmed" }] },
  "category": [{ "coding": [{ "system": "http://terminology.hl7.org/CodeSystem/condition-category", "code": "encounter-diagnosis", "display": "Encounter Diagnosis" }] }],
  "code": { "coding": [{ "system": "http://hl7.org/fhir/sid/icd-10", "code": "{icdCode}", "display": "{icdDescription}" }] },
  "subject": { "reference": "Patient/{ID IHS}", "display": "{nama pasien}" },
  "encounter": { "reference": "Encounter/{ID Encounter}" },
  "recorder": { "reference": "Practitioner/{id_practitioner}", "display": "{nama dokter}" },
  "recordedDate": "{createAt ISO 8601}",
  "note": [{ "text": "{diagnosisText}" }]
}
```
- `clinicalStatus` selalu `active` (K4); `verificationStatus`: `Provisional → provisional`, `Final → confirmed`.
- `category` selalu `encounter-diagnosis` (K3). Kategori lokal (Admission/Primary/...) dan status kasus hanya disimpan lokal.
- `recordedDate` = `createAt` (K11). `onset[x]` tidak dikirim karena tidak ada kolomnya.
- `note` hanya dikirim bila `diagnosisText` terisi.
- **System kode per versi ICD:** `ICD10 → http://hl7.org/fhir/sid/icd-10` (sesuai dokumentasi). Untuk ICD9 dan ICD11 dokumentasi SATUSEHAT tidak menyebut system. Karena itu diagnosis ICD9/ICD11 **boleh disimpan** (K5), tetapi **belum dapat dikirim**; daftar kelengkapan menampilkan "Versi ICD belum didukung SATUSEHAT Condition". Ketentuan ini bisa dibuka bila nanti ada acuan resmi.

## H. Modal Kirim Condition SATUSEHAT
Sama dengan Observation Resume:
- Informasi diagnosis.
- Tabel parameter (elemen, nilai, sumber data).
- Resource JSON lengkap (bisa dibuka-tutup).
- Kelengkapan: alert merah dan tombol nonaktif bila kurang atau sudah ber-ID; alert hijau bila siap.
- Modal scrollable dengan class `patient-scroll-form`.

Proses: izin `Update Condition`, CSRF, `GET_LOCK` per diagnosis, cek ulang belum ber-ID, POST, simpan `idCondition` hanya bila berhasil. Bila gagal, pesan dan respons lengkap SATUSEHAT tampil di modal.

## I. Detail (izin `Detail Condition`)
Bagian Informasi Pasien, Informasi Kunjungan, Diagnosis & Tenaga Kesehatan (kategori, versi, kode, deskripsi, keterangan dokter, dokter), Status (kasus, kepastian, ID Condition), dan Metadata (waktu diagnosis/dibuat, dibuat oleh, diubah oleh dan kapan, dalam zona waktu pengguna).

## J. Hapus (permanen)
- Preview: informasi pasien, kunjungan, dan diagnosis.
- **Dicegah bila diagnosis masih dipakai fitur lain** (K13). Saat ini satu-satunya yang merujuk adalah Episode Perawatan (`episode_of_care`).
  - Modal hapus menampilkan alert merah berisi daftar data yang terikat: kode Episode Perawatan, tipe, status, dan tanggal mulai.
  - Tombol Hapus dinonaktifkan.
  - Server memeriksa ulang di dalam transaksi (`FOR UPDATE`) dan menolak dengan HTTP 409 beserta daftar yang sama.
- Bila tidak terikat dan punya ID Condition (K7):
  1. GET resource.
  2. Ubah `verificationStatus` menjadi `entered-in-error` (PUT).
  3. Hapus data lokal.

  Bila SATUSEHAT gagal dibaca atau diperbarui, penghapusan dibatalkan dan respons lengkap ditampilkan.

## K. Export Excel (izin `Export Condition`)
Seluruh data (tanpa filter, `diagnosisId DESC`): No.RM, nama pasien, kode & tanggal kunjungan, dokter, kategori, versi ICD, kode, deskripsi, keterangan dokter, kasus, kepastian, ID Condition, waktu diagnosis, serta dibuat/diubah oleh dan kapan. Waktu dalam zona waktu pengguna.

## L. Ringkasan Keputusan
| No | Keputusan | Diterapkan di |
|---|---|---|
| K1 | Detail memakai `Detail Condition` | C, I |
| K2 | `createAt` sebagai waktu diagnosis | F |
| K3 | `category = encounter-diagnosis` | G |
| K4 | `clinicalStatus` selalu `active` | G |
| K5 | Semua versi ICD boleh dipilih | E, G |
| K6 | Textarea keterangan dokter → `note` | E, G |
| K7 | Hapus data terkirim: `entered-in-error`, batal bila gagal | J |
| K8 | Badge Kirim warna warning | D |
| K9 | Pilihan dokter: Dokter Umum/Spesialis, tidak Dihapus | E, F |
| K10 | Semua status kunjungan boleh dicatat | E |
| K11 | `recordedDate` = `createAt`, otomatis sekarang (UTC) | F, G |
| K12 | Pasien dan kunjungan dikunci saat edit | E |
| K13 | Cegah hapus bila dipakai fitur lain, tampilkan datanya | J |
| K14 | Judul "Modal Tambah Observation Resume" diperbaiki | Spesifikasi |
| K15 | Duplikat: pasien, kunjungan, dokter, kode ICD, dan kategori sama pada hari yang sama | F |

## Jawaban Atas Keputusan
- K1 : Saya telah menambahkan aturan `Detail Condition`. Gunakan `Detail Condition` untuk aturan akses.
- K2 : Gunakan `createAt` sebagai informasi waktu diagnosis.
- K3 : Ya gunakan `encounter-diagnosis`
- K4 : Ya setuju
- K5 : Sebagai antisipasi user memiliki ICD11 maka berikan kebebasan user untuk memilih
- K6 : Ya tambahkan textarea
- K7 : Ya, setuju
- K8 : Ya, Maksud saya warning. Maaf keliru
- K9 : Ya, Setuju
- K10 : Apapun status kunjungannya, tetap bisa mencatat diagnosis
- K11 : Gunakan `createAt` sebagai waktu pencatatan. Dibuat default tanggal jam sekarang UTC.
- K12 : Ya, Pasien dan kunjungan tidak semestinya bisa di ubah karena akan berpengaruh pada data satusehat.
- K13 : Cegah user menghapus data deagnosis yang sudah digunakan pada fitur lain. Beri tahu data apa yang terikat.
- K14 : Ya, maaf saya salah tulis karena mengikuti pola sebelumnya (Bantu perbaiki)

Catatan : Perbaiki dokumen ini sebelum membuat fitur, kabari saya hasil perbaikannya.