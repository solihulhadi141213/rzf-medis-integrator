# Care Plan Resume
Merupakan fitur yang berfungsi untuk mengelola rekam medis rencana perawatan pasien berdasarkan kunjungan yang ditulis pada tabel `care_plan`.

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
Ijin Akses fitur ini menggunakan `feature_category: Care Plan` sesuai yang tertulis pada `DB/service_feature.json`

### Tabel Yang Terlibat
- `patient`
- `encounter`
- `care_plan_reference`
- `care_plan`
- `medical_personel`
- `account`

### Style
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

### Halaman Utama
- Pastikan fitur ditulis di `_Page/CarePlanResume`
- Membuat halaman utama di `_Page/CarePlanResume/CarePlanResume.php` yang berisikan :
  - Tombol Export
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data
  - Paging

### Modal
- Membuat tampilan modal `_Page/CarePlanResume/ModalCarePlanResume.php` yang berisikan :
    - Modal Form Filter
    - Modal Form Tambah 
    - Modal Detail 
    - Modal Form Edit
    - Modal Form Hapus
    - Modal Export
    - Modal Kirim Care Plan
    - Modal Detail Care Plan (SATUSEHAT)
    - Modal Detail Pasien
    - Modal Detail Kunjungan

### Jquery/Javascript
- Membuat script Jquery/Javascript `_Page\CarePlanResume\CarePlanResume.js` yang berfungsi untuk handle proses berikut:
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
  - Handle Form Modal Kirim Care Plan (SATUSEHAT)
  - Handle Submit Kirim Care Plan (SATUSEHAT)
  - Handle Modal Detail Care Plan (SATUSEHAT)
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
  - Menampilkan Modal Form Kirim Care Plan (SATUSEHAT)
  - Proses Submit Kirim Care Plan (SATUSEHAT)
  - Menampilkan Detail Care Plan (SATUSEHAT)

### Tabel Data
- Secara default, data diurutkan berdasarkan `CarePlanId` dengan cara `descending`. 
- Sehingga data yang ditampilkan secara default adalah dari data terbaru ke data yang paling lama.

**Kolom Tabel Yang Ditampilkan :**
- No               : Nomor Urut Data
- No.RM            : `noMedicalRecord` dari tabel `patient` (dapat di click dan menampilkan modal detail pasien)
- Nama Pasien      : `name` dari tabel `patient`
- Tgl.Kunjungan    : `registrationDatetime` dari tabel `encounter` (dapat di click dan menampilkan modal detail kunjungan)
- Nama Nakes       : `name` dari tabel `medical_personel`
- Rencana Perawatan: `CarePlanTitle` dari tabel `care_plan`
- Tujuan           : `CarePlanIntent` dari tabel `care_plan`
- ID Care Plan     : `SatuSehatCode` dari tabel `care_plan`
- Status           : `CarePlanStatus` dari tabel `care_plan`
- Opsi             : Menampilkan Dropdown Detail, Edit, Hapus (Setiap opsi disertai icon bootstrap yang relevan)

**Cara Text Record Ditampilkan :**
- Panjang text yang ditampilkan maksimal 20 karakter. 
- Jika lebih, potong dan tambahkan titik tiga (...) di belakang. 
- Tampilkan record lengkapnya pada atribut `title`.

## Rincian Sub-fiture
### Modal Tambah
Berikut ini adalah isi dari form modal tambah :
- Form select2 pencarian dan pilih pasien
- Form select option pilih kunjungan berdasarkan pasien
- Form select2 pencarian dan pilih tenaga kesehatan
- Form input text judul rencana perawatan
- Form select2 pencarian dan pilih referensi rencana perawatan
- Form input text display referensi rencana perawatan
- Form input text code referensi rencana perawatan
- Form input text system referensi rencana perawatan
- Form select option tujuan
- Form select option status
- Form textarea deskripsi rencana perawatan
- Form input text id care plan dan checkbox dibawahnya (Kirim ke satusehat)

Keterangan :
- Ketika pasien dipilih, tampilkan rincian informasi pasien dalam bentuk alert-success di bawah form.
- Ketika kunjungan dipilih, tampilkan rincian informasi encounter dalam bentuk alert-success di bawah form.
- Ketika tenaga kesehatan dipilih, tampilkan informasi nakes dalam bentuk alert-secondary di bawah form.
- Ketika referensi rencana perawatan dipilih, tampilkan display, code dan system pada form. 
- Jika checkbox kirim ke satusehat di click maka input text id care plan menjadi kosong dan readonly.

### Proses Tambah
- Sistem melakukan validasi mandatory
- Sistem melakukan validasi format dan tipe data
- Sanitasi
- Simpan di database

### Modal Edit
Form Edit hampir sama dengan form tambah.

### Proses Edit
Mencatat waktu dan user yang melakukan perubahan.

### Modal Detail
Modal detail menampilkan informasi rencana perawatan berikut dengan metadata :
- Informasi pasien
- Informasi kunjungan
- Informasi Nakes
- Informasi Referensi Rencana Perawatan
- Informasi status, tujuan dan deskripsi rencana perawatan
- Metadata

### Modal Hapus
- Modal hapus menampilkan preview detail rencana perawatan.
- Redaksi konfirmasi hapus : Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?

### Proses Hapus
Ketika user menghapus care plan, dan data memiliki `SatuSehatCode` maka lakukan update (PUT) status ke SATUSEHAT. Jika gagal update, batalkan penghapusan.

### Modal Export
- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel `care_plan`.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan memuat semua informasi rencana perawatan beserta metadata.

### Modal Detail Rencana Perawatan (SATUSEHAT)
- Menampilkan informasi rencana perawatan dari SATUSEHAT
- Menampilkan data raw response satusehat

### Modal Kirim Rencana Perawatan (SATUSEHAT)
- Modal menampilkan informasi parameter yang akan dikirim
- Apabila data lengkap (memenuhi syarat pengiriman data satusehat) tampilkan alert success.
- Sebaliknya tampilkan alert danger disertai keterangan kekurangan


# Rencana Pengembangan (diperbarui sesuai jawaban K1–K14)

## A. Temuan Awal
Hasil pemeriksaan `DB/schema.sql`, database lokal, `DB/service_feature.json`, `_partial/Menu.php`, dan dokumentasi SATUSEHAT CarePlan (halaman resource):

1. **Struktur tabel `care_plan` di database lokal sama dengan `DB/schema.sql`** (diperiksa ulang setelah pembaruan pengguna).
   - Relasi ke `patient`, `encounter`, `medical_personel`: `ON DELETE CASCADE`.
   - Relasi ke `care_plan_reference`: `ON DELETE SET NULL`. Kategori disalin ke `care_plan`, jadi tetap ada walau referensi dihapus.
   - Ukuran kolom kategori di `care_plan`: Code `varchar(20)`, Display `varchar(266)`, System `text`.
   - Kolom baru `CarePlanCode varchar(255) NOT NULL` (kode lokal dokumen, K6). Kolom ini tidak punya indeks unik, jadi keunikan diperiksa oleh aplikasi.
   - Kolom deskripsi sudah bernama `CarePlanDescription` (sebelumnya `CarePlaneDescription`).
   - Tidak ada kolom tanggal periode, dan tidak ada tanggal dibuat selain `createAt` (K7).
2. **Izin akses.** `feature_category: Care Plan` berisi List, Detail, Create, Update, Delete, Export (K2). Lima izin pertama sudah ada di tabel `service_feature` lokal; `Export Care Plan` belum dan akan ditambahkan pengguna lewat UI.
3. **Folder:** `_Page/CarePlanResume`, sesuai halaman `CarePlanResume` di `_partial/Menu.php` (K1).
4. **Data lokal saat ini:** 0 care plan, 13 referensi rencana perawatan.
5. **Dokumentasi SATUSEHAT CarePlan:**
   - Wajib: `status`, `intent`, `subject` (`Patient/{IHS}`). Bila `activity.detail` dikirim, `activity.detail.status` wajib.
   - Opsional yang datanya tersedia lokal: `identifier`, `category` (SNOMED CT, contoh `736372004` Discharge care plan), `title`, `description`, `encounter` (`Encounter/{id}`), `created` (dateTime), `author` (`Practitioner/{IHS}`).
   - Opsional yang datanya tidak ada lokal (tidak dikirim): `instantiatesCanonical`, `instantiatesUri`, `basedOn`, `replaces`, `partOf`, `period`, `contributor`, `careTeam`, `addresses`, `supportingInfo`, `goal`, `activity`, `note`.
   - System identifier: teks menulis `http://sys-ids.kemkes.go.id/careplan/{org}/` (dengan garis miring di akhir), contoh JSON tanpa garis miring. Dipakai versi contoh JSON (tanpa garis miring), sama seperti keputusan EOC.
   - Waktu dikirim dalam UTC dan tanggal tidak boleh sebelum 03 Juni 2014. Aturan validasi lain tidak disebut, jadi kelengkapan di bagian L bisa berubah setelah uji kirim pertama.

## B. Struktur File (`_Page/CarePlanResume`, prefix `carePlanResume*`, CSRF `csrf_care_plan_resume`)
| File | Fungsi |
|---|---|
| `CarePlanResume.php` | Halaman utama: tombol Export, Filter, Tambah; card tabel tanpa garis pemisah header/body/footer; paging |
| `ModalCarePlanResume.php` | Modal Filter, Tambah, Detail, Edit, Hapus, Export, Kirim Care Plan, Detail Care Plan (SATUSEHAT), Respon SATUSEHAT, Detail Pasien, Detail Kunjungan |
| `CarePlanResume.js` | Semua handler pada spesifikasi (tabel, filter, paging, Select2, submit, fragmen modal, kirim, detail SATUSEHAT, detail pasien, detail kunjungan) |
| `Common.php` | Helper bersama: akses, CSRF, validasi, query, render, resource SATUSEHAT |
| `FormFields.php` | Isian form Tambah/Edit (vertikal) |
| `FormTambahCarePlanResume.php`, `FormEditCarePlanResume.php` | Fragmen form |
| `TabelCarePlanResume.php` | Baris tabel sesuai filter dan paging |
| `ListKunjungan.php` | Opsi kunjungan milik pasien terpilih |
| `InfoCarePlanResume.php` | Alert informasi pasien (success), kunjungan (success), tenaga medis (secondary) setelah dipilih |
| `Select2CarePlanResume.php` | Select2 `pasien`, `nakes`, `referensi`; 10 data per halaman |
| `ProsesTambah…`, `ProsesEdit…`, `ProsesHapus…`, `ProsesKirim…` | Proses simpan, ubah, hapus, kirim |
| `DetailCarePlanResume.php`, `DetailSatuSehatCarePlanResume.php` | Detail lokal dan detail dari SATUSEHAT (GET) |
| `FormHapusCarePlanResume.php`, `FormKirimCarePlanResume.php` | Pratinjau hapus dan pratinjau kirim |
| `CountExport.php`, `ProsesExportCarePlanResume.php` | Jumlah data dan file Excel (PhpSpreadsheet) |

Pendaftaran: `_partial/RoutingPage.php`, `_partial/Modal.php`, `_partial/RoutingJs.php` (termasuk daftar halaman Select2), judul pada `_partial/Head.php`, dan grup Select2 pada `assets/css/main.css` bila perlu. `_partial/Menu.php` tidak berubah. README diperbarui.

Kode yang dipakai ulang: fragmen Detail Pasien (fitur Pasien) dan Detail Kunjungan (fitur Kunjungan) seperti pada fitur Resume lain (K3), pola Select2 pasien/nakes, daftar kunjungan, koneksi SATUSEHAT (token, organisasi, request, ringkasan respons), dan tampilan Detail SATUSEHAT dari fitur EpisodeOfCareResume/ProcedureResume.

## C. Izin Akses
| Aksi | Izin |
|---|---|
| Halaman, tabel, filter | `List Care Plan` |
| Detail, Detail Care Plan (SATUSEHAT) | `Detail Care Plan` |
| Tambah (termasuk Select2, daftar kunjungan, alert informasi) | `Create Care Plan` |
| Edit, badge Kirim dan proses kirim | `Update Care Plan` |
| Hapus | `Delete Care Plan` |
| Export | `Export Care Plan` (K2) |
| Detail Pasien / Detail Kunjungan | `List Patient` / `Detail Encounter` (sama dengan fitur Resume lain) |

## D. Tabel Data
- Default `ORDER BY CarePlanId DESC`; teks dipotong 20 karakter dengan `...` dan teks lengkap pada `title`.
- Kolom: No, No.RM, Nama Pasien, Tgl.Kunjungan (`registrationDatetime`, `dd/mm/YYYY H:i T` dalam zona waktu pengguna), Nama Nakes, Rencana Perawatan (`CarePlanTitle`), Tujuan (`CarePlanIntent`), ID Care Plan (`SatuSehatCode`), Status (`CarePlanStatus`), Opsi.
- No.RM berupa teks primary yang bisa diklik dan membuka Detail Pasien; Tgl.Kunjungan membuka Detail Kunjungan (K3).
- Tujuan dan Status tampil sebagai badge dengan label Indonesia:
  - Tujuan: `proposal` Usulan, `plan` Rencana, `order` Perintah, `option` Pilihan.
  - Status: `draft` Draf, `active` Aktif, `on-hold` Ditunda, `revoked` Dicabut, `completed` Selesai, `entered-in-error` Salah Input, `unknown` Tidak Diketahui.
- ID Care Plan: kosong → badge warning `Kirim` (ikon `bi-send`) yang membuka Modal Kirim; terisi → teks hijau yang membuka Detail Care Plan (SATUSEHAT). Pola ini sama dengan fitur Resume lain dan menjadi jalan masuk ke kedua modal SATUSEHAT pada spesifikasi.
- Opsi: dropdown Detail (`bi-info-circle`), Edit (`bi-pencil-square`), Hapus (`bi-trash3`), sesuai izin.
- Filter (mengikuti kolom yang tampil, pola fitur Resume lain): jumlah baris, dasar urutan, tipe urutan, kata kunci per kolom (No.RM, Nama Pasien, Nama Nakes, Rencana Perawatan, ID Care Plan, Kode Care Plan) atau semua kolom, Tujuan, Status, status kirim SATUSEHAT (sudah/belum), rentang tanggal kunjungan.

## E. Form Tambah / Edit (vertikal)
Urutan isian sesuai spesifikasi:
1. Pasien (Select2, wajib). Setelah dipilih: alert-success berisi No.RM, nama, NIK (disensor 3 digit terakhir, sama dengan fitur lain), tanggal lahir, jenis kelamin, ID IHS.
2. Kunjungan (select, wajib; kunjungan milik pasien terpilih, terbaru di atas). Setelah dipilih: alert-success berisi kode kunjungan, tanggal, poli/tujuan, status, ID Encounter.
3. Tenaga Kesehatan (Select2, wajib; tenaga medis berstatus dihapus tidak ditampilkan, kecuali nilai lama saat edit). Setelah dipilih: alert-secondary berisi nama, NIK (disensor), profesi/spesialis bila ada, ID Practitioner.
4. Judul Rencana Perawatan (text, wajib, maksimal 255 karakter).
5. Referensi Rencana Perawatan (Select2, opsional, K4; bisa dikosongkan kembali). Setelah dipilih: Display, Code, System terisi otomatis dari referensi.
6. Display, Code, System (text, opsional, tetap bisa diubah walau berbeda dengan referensi, K5). Klik 2x pada System menampilkan pilihan `http://snomed.info/sct` (pola fitur Referensi Rencana Perawatan).
7. Tujuan (select, default `plan`).
8. Status (select, default `active`; `entered-in-error` hanya tersedia saat edit, K9).
9. Deskripsi (textarea, opsional, maksimal 5.000 karakter).
10. ID Care Plan (`SatuSehatCode`) dan checkbox "Kirim ke SATUSEHAT" di bawahnya. Bila dicentang, isian ID dikosongkan dan menjadi readonly.

Edit: pasien dan kunjungan tampil readonly (K8). Isian lain sama dengan Tambah. Checkbox kirim: ID sudah ada → PUT, belum ada → POST (K10).

## F. Validasi (server)
- Token CSRF, izin, isian wajib (pasien, kunjungan, tenaga medis, judul, tujuan, status).
- Pasien ada; kunjungan milik pasien; tenaga medis ada dan tidak berstatus dihapus (kecuali nilai lama saat edit); referensi ada bila diisi.
- Tujuan dan Status harus salah satu nilai enum; `entered-in-error` ditolak saat tambah.
- Kategori (K4, K5): semua opsional saat simpan. Bila diisi, Code maksimal 20 karakter (huruf, angka, titik, tanda hubung), Display maksimal 266 karakter, System harus URL http(s).
- Judul maksimal 255 karakter; deskripsi maksimal 5.000 karakter; karakter kontrol ditolak; spasi berlebih dirapikan.
- ID Care Plan manual: huruf, angka, tanda hubung, maksimal 255 karakter, unik.
- Duplikat (K11): satu kunjungan tidak boleh punya dua rencana perawatan dengan referensi yang sama. Hanya diperiksa bila referensi dipilih.
- Saat simpan (dalam satu transaksi):
  - `CarePlanCode` dibuat otomatis saat tambah berupa UUID v4 acak (36 karakter, `random_bytes`), diperiksa unik, dan tidak berubah saat edit (K6).
  - `CarePlanCategoryName` diisi nama referensi terpilih (kosong bila tanpa referensi). `Code`, `Display`, `System` disimpan dari isian form (K5).
  - `createAt`, `updateAt` (UTC), `createBy`, `updateBy` diisi; edit memperbarui `updateAt` dan `updateBy`.
  - Bila kirim dicentang tetapi data belum lengkap (bagian L), data lokal tetap tersimpan dan daftar kekurangan ditampilkan. Bila pengiriman gagal, data lokal tetap tersimpan dan pesan gagal beserta respons ditampilkan (pola fitur sebelumnya).

## G. Detail (izin `Detail Care Plan`)
Bagian sesuai spesifikasi: Pasien, Kunjungan, Tenaga Kesehatan, Referensi Rencana Perawatan (nama referensi, display, code, system), Rencana Perawatan (kode, judul, tujuan, status, deskripsi, ID Care Plan SATUSEHAT), Metadata (dibuat/diubah oleh dan waktu dalam zona waktu pengguna).

## H. Hapus (hard, izin `Delete Care Plan`)
- Pratinjau detail rencana perawatan, lalu kalimat "Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?"
- Bila punya `SatuSehatCode`: GET resource, ubah status menjadi `entered-in-error` (K12), PUT; bila gagal, penghapusan dibatalkan dan respons ditampilkan.
- Hapus baris dengan `DELETE`.

## I. Export (izin `Export Care Plan`)
- Modal menampilkan "Jumlah Data" dan angka `<h3>` di tengah (semua baris `care_plan`, teks biasa, bukan form).
- Excel berisi semua baris tanpa batas: ID, kode care plan, ID Care Plan, pasien (No.RM, nama, IHS), kunjungan (kode, tanggal, ID Encounter), tenaga medis (nama, ID Practitioner), judul, kategori (nama referensi, display, code, system), tujuan, status, deskripsi, metadata. Kolom kode ditulis sebagai teks.

## J. Resource SATUSEHAT
```json
{
  "resourceType": "CarePlan",
  "identifier": [{ "system": "http://sys-ids.kemkes.go.id/careplan/{org}", "use": "official", "value": "{CarePlanCode}" }],
  "status": "{CarePlanStatus}",
  "intent": "{CarePlanIntent}",
  "category": [{ "coding": [{ "system": "{CarePlanCategorySystem}", "code": "{CarePlanCategoryCode}", "display": "{CarePlanCategoryDisplay}" }] }],
  "title": "{CarePlanTitle}",
  "description": "{CarePlanDescription, bila diisi}",
  "subject": { "reference": "Patient/{IHS pasien}", "display": "{nama pasien}" },
  "encounter": { "reference": "Encounter/{ID Encounter}" },
  "created": "{createAt, dateTime UTC YYYY-MM-DDThh:mm:ss+00:00}",
  "author": { "reference": "Practitioner/{id_practitioner}", "display": "{nama nakes}" }
}
```
- `identifier.value` memakai `CarePlanCode` (K6); `created` memakai `createAt` (K7).
- `description` hanya dikirim bila diisi.
- Tambah: POST. Edit dengan checkbox dicentang: PUT bila ID sudah ada, POST bila belum (K10).
- Detail Care Plan (SATUSEHAT): GET `/CarePlan/{id}`, ringkasan parameter dan JSON mentah.

## K. Modal Kirim Care Plan (izin `Update Care Plan`)
- Menampilkan parameter yang akan dikirim (tabel ringkasan dan JSON).
- Bila lengkap: alert-success "data siap dikirim".
- Bila belum lengkap: alert-danger berisi daftar kekurangan (bagian L) dan tombol kirim nonaktif.

## L. Syarat Kelengkapan Kirim
- Organisasi aktif SATUSEHAT tersedia.
- IHS pasien terisi (wajib `subject`).
- ID Encounter kunjungan terisi (K13).
- `id_practitioner` tenaga medis terisi (K13).
- Kategori lengkap: Display, Code, dan System terisi (K4). Kategori boleh kosong saat simpan, tetapi wajib dilengkapi sebelum kirim.
- Data berstatus `entered-in-error` tanpa ID tidak bisa dikirim.

### Catatan Saat Pembuatan
- Bila checkbox kirim dicentang tetapi data belum lengkap (bagian L), data tetap disimpan lalu kekurangan ditampilkan pada modal Pengiriman SATUSEHAT. Ini berbeda dengan fitur EOC yang membatalkan penyimpanan, sesuai bagian F rencana ini dan K4 (kategori boleh kosong saat simpan).
- Alert informasi pasien, kunjungan, dan tenaga kesehatan memakai satu file `InfoCarePlanResume.php` (parameter `type`). Pada form edit, ketiganya langsung dimuat saat form dibuka.
- Select2 referensi mengirim display, code, dan system bersama hasil pencarian, sehingga isian kategori terisi tanpa permintaan tambahan. Mengosongkan referensi tidak menghapus isian kategori (K5).
- Tidak ada pengiriman (POST/PUT) ke SATUSEHAT selama uji. Uji SATUSEHAT hanya GET dengan ID palsu: Detail Care Plan (SATUSEHAT) menampilkan HTTP 404, dan hapus data ber-ID palsu dibatalkan sebelum PUT.

## M. Ringkasan Keputusan
| No | Pertanyaan | Keputusan |
|---|---|---|
| K1 | Folder `_Page/CarePlan` (spesifikasi) atau `CarePlanResume` (menu dan pola fitur Resume)? | `_Page/CarePlanResume`; spesifikasi sudah diperbarui. |
| K2 | Tidak ada izin Export Care Plan. | Pengguna menambahkan `Export Care Plan` ke `DB/service_feature.json`. |
| K3 | Detail Pasien dan Detail Kunjungan dari tabel. | Ditambahkan: No.RM membuka Detail Pasien, Tgl.Kunjungan membuka Detail Kunjungan; spesifikasi sudah diperbarui. |
| K4 | Referensi wajib atau opsional? | Opsional saat simpan, agar tidak menghambat pengisian. Kategori wajib lengkap sebelum kirim (peringatan kelengkapan di Modal Kirim). |
| K5 | Display, Code, System readonly atau bisa diubah? | Tetap bisa diubah, boleh berbeda dengan referensi. |
| K6 | Nilai `identifier.value`. | Kolom baru `CarePlanCode`, dibuat otomatis berupa UUID acak. |
| K7 | Nilai `created`. | `createAt` dalam format dateTime UTC. |
| K8 | Pasien dan kunjungan saat edit. | Tidak bisa diubah. |
| K9 | Status saat tambah. | Semua kecuali `entered-in-error` (hanya saat edit). |
| K10 | Checkbox kirim pada edit. | ID sudah ada → PUT; belum ada → POST. |
| K11 | Aturan duplikat. | Satu kunjungan tidak boleh punya dua rencana perawatan dengan referensi yang sama (hanya bila referensi dipilih). |
| K12 | Status saat data ber-ID SATUSEHAT dihapus. | PUT `entered-in-error`; batalkan hapus bila gagal. |
| K13 | `encounter` dan `author` wajib untuk kirim? | Wajib: ID Encounter dan ID Practitioner harus ada. |
| K14 | Salah tulis pada spesifikasi ("Menampilkan Submit Kirim Care Plan", "Modal kirim"). | Sudah diperbaiki. |

# Jawaban Atas Keputusan
K1 : Gunakan `CarePlanResume` (Perbaharui dokumen ini)
K2 : Saya telah memperbaharui `service_feature.json`
K3 : Tambahkan detail pasien dan detail kunjungan (Perbaharui dokumen ini)
K4 : Tidak, biarkan jika user belum tahu referensinya agar tidak menjadi kendala pada saat pengisian. Namun nanti ketika akan dikirim, sistem memberikan peringatan kelengkapan.
K5 : Form tetap bisa diubah, memungkinkan berbeda dengan referensi.
K6 : Saya telah memperbaharui database, gunakan atribut `CarePlanCode` yang akan di generate otomatis menggunakan karakter acak (UID).
K7 : Ya, setuju
K8 : Ya, setuju
K9 : Ya, setuju
K10 : Ya, setuju
K11 : Ya, setuju
K12 : Ya, Setuju
K13 : Ya, Setuju
K14 : Ya, Setuju Perbaiki