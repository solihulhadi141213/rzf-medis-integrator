# Episode Of Care Resume
Merupakan fitur untuk mengelola data episode of care pasien pada tabel `episode_of_care`.

**Sekenario :**
- Pada saat pasien melakukan kunjungan awal, nakes dapat memutuskan bahwa diperlukan episode perawatan atau tidak.
- Jika ya, kemudian nakes membuat record episode of care baru.
- Menggunakan ID kunjungan tersebut sebagai kunjungan awal (referensi `encounterId` pada tabel `episode_of_care`) 
- Sistem juga kemudian menyertakan `episodeOfCareId` pada tabel `encounter` yang menunjukan bahwa kunjungan tersebut adalah bagian dari episode perawatan.
- Pada kunjungan berikutnya, nakes memutuskan apakah kunjungan tersebut bagian dari `episode_of_care`.
- Jika ya, maka pada data kunjungan tinggal memilih `episodeOfCareId` tersebut tanpa membuat `episode_of_care` baru.
- Jika bukan, apakah perlu episode perawatan baru atau tidak.
- Jika diperlukan maka nakes tinggal membuat episode of care baru lagi, dan begitu seterusnya.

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
Ijin Akses fitur ini menggunakan `feature_category: Episode Of Care` sesuai yang tertulis pada `DB/service_feature.json`

## Tabel Yang Terlibat
- `patient`
- `encounter`
- `diagnosis`
- `episode_of_care_reference`
- `episode_of_care`
- `medical_personel`
- `account`

## Style
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

## Halaman Utama
- Pastikan fitur ditulis di `_Page/EpisodeOfCareResume`
- Membuat halaman utama di `_Page/EpisodeOfCareResume/EpisodeOfCareResume.php` yang berisikan :
  - Tombol Export
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data
  - Pagging

## Modal
- Membuat tampilan modal `_Page/EpisodeOfCareResume/ModalEpisodeOfCareResume.php` yang berisikan :
  - Modal Export
  - Modal Form Filter
  - Modal Tambah 
  - Modal Detail 
  - Modal Kelola Encounter
  - Modal Edit/Ubah 
  - Modal Hapus (Hard Delete)
  - Detail Episode Of Care (Satusehat)
  - Modal Kirim Episode Of Care (Satusehat)

## Jquery/Javascript
- Membuat script Jquery/Javascript `_Page\EpisodeOfCareResume\EpisodeOfCareResume.js` yang berfungsi untuk handle proses berikut:
  - Handle Row Tabel, Filter dan Pagging.
  - Handle Modal Export
  - Handle Submit Export
  - Handle Modal Tambah Data.
    - Handle select2 pasien
    - Handle select option kunjungan
    - Handle Select2 Episode Of Care Reference
    - Handle select2 Diagnosis
    - Handle select2 medical personel
  - Handle Submit Tambah Data.
  - Handle Modal Form Edit
  - Handle Submit Edit
  - Handle Modal Detail
  - Handle Form Hapus (Hard)
  - Handle Submit Hapus (Hard)
  - Handle Modal Detail Pasien
  - Handle Modal Detail Kunjungan
  - Handle Modal Detail Episode Of Care Reference
  - Handle Modal Detail Episode Of Care (Satusehat)
  - Handle Kirim Episode Of Care (Satusehat)
  - Handle Kelola Kunjungan: 
    - Menampilkan list group kunjungan yang menggunakan EOC tersebut
    - Tambah Encounter (select2 + Submit)
    - Tombol Opsi Detail dan Hapus kunjungan
    - Detail : Menampilkan detail kunjungan
    - Hapus : Menghapus hubungan encounter - EOC (Kecuali encounter pertama yang dijadikan dasar `episode_of_care`)

## PHP
- Membuat Script PHP untuk handle proses berikut:
  - Menampilkan baris tabel data berdasarkan filter dan pagging.
  - Proses Export Data Ke Excel
  - Proses Submit Tambah Data
  - Menampilkan detail data.
  - Proses Submit Edit Data
  - Proses Submit Hapus Data (Hard)
  - Menampilkan list data patient
  - Menampilkan list data encounter berdasarkan patient
  - Menampilkan list Episode Of Care referensi (Hanya yang aktif)
  - Menampilkan list Diagnosis
  - Menampilkan list medical personel
  - Menampilkan Detail Episode Of Care (Satusehat)
  - Proses Kirim Episode Of Care (Satusehat)

## Tabel Data
- Secara default, data diurutkan berdasarkan `episodeOfCareId` dengan cara `descending`. Sehingga data yang ditampilkan secara default adalah dari data terbaru ke data yang paling lama.

**Kolom Tabel Yang Ditampilkan :**
- No               : Nomor Urut Data
- No.RM            : `noMedicalRecord  ` dari tabel `patient`
- Nama Pasien      : `name  ` dari tabel `patient`
- Tanggal Kunjungan: Tanggal kunjungan awal yang menjadi dasar episode of care`registrationDatetime ` dari tabel `encounter` (dd/mm/YYYY H:i T)
- Diagnosis        : `icdDescription ` dari tabel `diagnosis`
- Episode Of Care  : `EpisodeOfCareReferenceName` dari tabel `episode_of_care_reference`
- Tenaga Medis     : `name` dari tabel `medical_personel`
- ID EOC           : `satuSehatCode` dari tabel `episode_of_care`
- Status           : `episodeOfCareStatus ` dari tabel `episode_of_care`
- Opsi             : Menampilkan Dropdown Detail, Edit, Hapus, Encounter (Setiap opsi disertai icon bootstrap yang relevan)

**Cara Text Record Ditampilkan :**
- Panjang text yang ditampilkan maksimal 20 karakter. 
- Jika lebih, potong dan tambahkan titik tiga (...) di belakang. 
- Tampilkan record lengkapnya pada atribut `title`.

**No.RM :**
- Text primary dapat di click
- Jika di click Menampilkan modal detail pasien

**Tanggal Kunjungan :**
- Text primary dapat di click
- Jika di click Menampilkan modal detail kunjungan

**Episode Of Care :**
- Text primary dapat di click
- Jika di click Menampilkan modal detail episode of care reference

**ID EOC :**
- Jika belum punya `satuSehatCode` maka buat dalam badge warning "Kirim"
- Jika sudah punya `satuSehatCode` maka buat dalam text success dapat di click menampilkan detail EOC dari satu sehat.

## Modal Tambah
- Memilih/Mencari Pasien
- Memilih Kunjungan
- Memilih Diagnosis yang berkaitan dengan kunjungan
- Memilih/Mencari medical personel
- Memilih/Mencari episode_of_care_reference
- Memilih status (default `active`)
- Mengisi Tanggal start (Default tanggal kunjungan)
- Mengisi Tanggal end (Default kosong)
- Mengisi Form ID Episode Of Care (`satuSehatCode`)
- Ada checkbox Kirim ke satusehat; bila dicentang, maka form tersebut menjadi kosong dan readonly.

## Proses Tambah
- Sistem melakukan validasi mandatory
- Validasi duplikat data EOC tidak menggunakan kunjungan yang sama.
- Sistem melakukan validasi format dan tipe data
- Sanitasi
- Simpan di database
## Modal Edit
Form Edit hampir sama dengan form tambah.
- Ketika user mengubah status EOC menjadi finished maka `episodeOfCareEnd` wajib diisi.
## Proses Edit
Mencatat waktu dan user yang melakukan perubahan.
## Modal Detail
Modal detail menampilkan informasi
- Informasi Pasien
- Informasi Kunjungan
- Informasi Diagnosis
- Informasi Referensi EOC
- Informasi Medical Personel
- Informasi Tanggal Start dan End EOC
- Informasi Status EOC
- Informasi ID EOC Satusehat
- Metadata
## Modal Hapus
Modal hapus menampilkan preview detail :
- Informasi Referensi EOC
- Informasi EOC
- Redaksi konfirmasi hapus : Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?
## Proses Hapus
 Delete record dari database, update data satusehat jika `satuSehatCode` ada

## Modal Export
- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel `episode_of_care`.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan memuat semua informasi EOC beserta metadata.

## Modal Detail EOC (Satusehat)
- Jika data tabel sudah memiliki `satuSehatCode` maka tampilkan dalam bentuk text hijau dan dapat di click
- Ketika di click menampilkan modal Detail EOC (Satusehat)
- Menampilkan semua parameter dari satusehat

## Modal Kirim EOC (Satusehat)
- Jika data table belum memiliki `satuSehatCode` maka tampilkan badge warning "Kirim".
- Ketika di click akan menampilkan modal informasi parameter yang akan dikirim ke satusehat.
- Tampilkan `alert-danger` jika data tidak lengkap (tidak layak satusehat)
- Tampilkan `alert-success` jika data sudah lengkap (layak satusehat)
- Click submit, maka sistem akan mengirim data ke satusehat

## Modal Kelola Kunjungan
Ketika user click Encounter pada opsi dropdown di baris data tabel, sistem akan menampilkan modal kelola kunjungan yang terikat dengan EOC tersebut :
- Menampilkan list group kunjungan yang menggunakan EOC tersebut
- Tambah Encounter (select2 + Submit)
- Tombol Opsi Detail dan Hapus kunjungan
- Detail : Menampilkan detail kunjungan
- Hapus : Menghapus hubungan encounter - EOC (Kecuali encounter pertama yang dijadikan dasar `episode_of_care`)

# Perbaikan Fitur Kunjungan
- Pada modal tambah dan edit, tambahkan form select2 untuk memilih EOC (Tidak wajib, hanya jika berkaitan dengan episode perawatan saja).
- Data EOC yang ditampilkan berkaitan dengan `patientId` bersangkutan.
- Lakukan validasi apakah tanggal kunjungan berada pada rentang start-end EOC.


---

# Rencana Pengembangan (diperbarui sesuai jawaban K1–K20)

## A. Temuan Awal
Hasil pemeriksaan `DB/schema.sql`, database lokal, `DB/service_feature.json`, fitur Kunjungan, dan dokumentasi SATUSEHAT EpisodeOfCare (halaman resource dan API catalogue):

1. **Database lokal berbeda dengan `DB/schema.sql`.** Tabel `episode_of_care` di database lokal punya dua kolom wajib (`NOT NULL`) yang tidak ada di `schema.sql`: `medicalPersonelName varchar(255)` dan `episodeOfCareTypeName varchar(255)`. Database lokal juga punya relasi `eoc_to_reference` (`EpisodeOfCareReferenceId` → `episode_of_care_reference`, `ON DELETE SET NULL`) yang tidak tercatat di `schema.sql`. Diputuskan pada K1: kedua kolom diisi salinan nama.
2. **Referensi EOC tidak punya kolom status.** Tabel `episode_of_care_reference` tidak memiliki kolom aktif/nonaktif, jadi permintaan "hanya yang aktif" belum bisa diterapkan. Diputuskan pada K2: semua referensi ditampilkan.
3. **Izin `Detail Episode Of Care`** sudah ditambahkan ke `DB/service_feature.json` (K3). Di database lokal, `Detail Episode Of Care` dan `Export Episode Of Care` belum ada di tabel `service_feature`.
4. **Kolom `encounter.episodeOfCareId` sudah ada** di database lokal dengan relasi `encounter_to_eoc` `ON DELETE SET NULL`. Bila EOC dihapus, kunjungan yang terikat otomatis lepas (bukan ikut terhapus).
5. **Relasi `episode_of_care` ke `encounter` dan `diagnosis` memakai `ON DELETE CASCADE`.** Menghapus kunjungan awal di fitur Kunjungan akan ikut menghapus EOC tanpa memberi tahu SATUSEHAT. Penghapusan diagnosis sudah dicegah oleh fitur Condition Resume (ia memeriksa pemakaian di `episode_of_care`). Lihat K16.
6. **Fitur Kunjungan membolehkan pasien diubah saat edit.** Bila kunjungan sudah terikat EOC, pasien kunjungan bisa berbeda dengan pasien EOC. Lihat K15.
7. **Dokumentasi SATUSEHAT EpisodeOfCare:**
   - Endpoint `/fhir-r4/v1/EpisodeOfCare`: `GET` (by id dan `?subject=`), `POST`, `PUT /:id`, `PATCH /:id`.
   - Wajib: `status`, `patient`; bila `statusHistory` dikirim, `statusHistory.status` dan `statusHistory.period` wajib; bila `diagnosis` dikirim, `diagnosis.condition` wajib.
   - Opsional: `identifier`, `type`, `diagnosis.role` (system `http://terminology.hl7.org/CodeSystem/diagnosis-role`), `diagnosis.rank`, `managingOrganization`, `period`, `careManager` (Practitioner), `referralRequest`, `team`, `account`.
   - Format tanggal `period` dan `statusHistory.period`: `YYYY-MM-DD`.
   - **Tidak konsisten:** teks menyebut system identifier `http://sys-ids.kemkes.go.id/episodeofcare/{org}`, tetapi contoh JSON memakai `http://sys-ids.kemkes.go.id/episode-of-care/{org}`. Lihat K6.
   - Contoh `type` memakai system `https://terminology.kemkes.go.id/CodeSystem/episodeofcare-type` (kode TB-SO), sedangkan referensi lokal memakai `http://terminology.hl7.org/CodeSystem/episodeofcare-type` (IMP, hacc, pac, diab, da, cacp). Lihat K7.
   - Dokumentasi tidak menyebut aturan validasi lain (misalnya wajib `type` atau `careManager`), jadi kelengkapan di bawah adalah usulan dan bisa berubah setelah uji kirim pertama.
   - **Contoh payload lengkap** (ditempel pengguna pada Jawaban Atas Keputusan) memakai system identifier `episode-of-care`, `statusHistory` lebih dari satu entri, `diagnosis.condition.display`, dan `diagnosis.role` `DD`.
8. **Menu sudah ada** (`Episode Of Care` → `EpisodeOfCareResume` di `_partial/Menu.php`), tetapi halaman belum terdaftar di `_partial/RoutingPage.php`.
9. **Data lokal saat ini:** 0 EOC, 6 referensi EOC, 2 kunjungan, 1 diagnosis (sudah punya ID Condition).
10. Folder `_API/EpisodeOfCare` (endpoint pada `service_feature.json`) memakai tabel `episode_of_care_details` yang tidak ada lagi. Folder itu tidak disentuh dalam fitur ini.

## B. Struktur File (`_Page/EpisodeOfCareResume`, prefix `eocResume*`, CSRF `csrf_eoc_resume`)
| File | Fungsi |
|---|---|
| `EpisodeOfCareResume.php` | Halaman utama: tombol Export, Filter, Tambah; card tabel tanpa garis pemisah header/body/footer; paging |
| `ModalEpisodeOfCareResume.php` | Modal Export, Filter, Tambah, Edit, Detail, Hapus, Kelola Kunjungan, Kirim, Respon SATUSEHAT, Detail EOC (SATUSEHAT), Detail Pasien, Detail Kunjungan, Detail Referensi EOC |
| `EpisodeOfCareResume.js` | Semua handler pada spesifikasi (tabel, filter, paging, Select2, submit, fragmen modal, kelola kunjungan) |
| `Common.php` | Helper bersama: akses, CSRF, validasi, query, render, SATUSEHAT |
| `FormFields.php` | Isian form Tambah/Edit (vertikal) |
| `FormTambahEpisodeOfCareResume.php`, `FormEditEpisodeOfCareResume.php` | Fragmen form |
| `TabelEpisodeOfCareResume.php` | Baris tabel sesuai filter dan paging |
| `ListKunjungan.php` | Opsi kunjungan milik pasien terpilih |
| `Select2EpisodeOfCareResume.php` | Select2 `pasien`, `referensi`, `diagnosis` (per kunjungan), `nakes`, `kunjungan` (untuk Kelola Kunjungan); 10 data per halaman |
| `ProsesTambah…`, `ProsesEdit…`, `ProsesHapus…`, `ProsesKirim…` | Proses simpan, ubah, hapus, kirim |
| `DetailEpisodeOfCareResume.php`, `DetailSatuSehatEpisodeOfCareResume.php` | Detail lokal dan detail dari SATUSEHAT (GET) |
| `FormHapusEpisodeOfCareResume.php`, `FormKirimEpisodeOfCareResume.php` | Pratinjau hapus dan pratinjau kirim |
| `KelolaKunjungan.php`, `ProsesTambahKunjunganEoc.php`, `ProsesLepasKunjunganEoc.php` | Kelola kunjungan yang terikat EOC |
| `CountExport.php`, `ProsesExportEpisodeOfCareResume.php` | Jumlah data dan file Excel (PhpSpreadsheet) |

Pendaftaran: `_partial/RoutingPage.php`, `_partial/Modal.php`, `_partial/RoutingJs.php` (termasuk daftar halaman Select2), judul pada `_partial/Head.php`, dan grup Select2 pada `assets/css/main.css`. README diperbarui.

Detail Pasien, Detail Kunjungan, dan Detail Referensi EOC memakai ulang fragmen fitur yang sudah ada (Pasien, Kunjungan, EpisodeOfCare).

File baru di fitur Kunjungan: `_Page/Kunjungan/Select2EpisodeOfCare.php` (Select2 EOC milik pasien terpilih, tanpa status `cancelled`/`entered-in-error` kecuali yang sedang terpilih).

## C. Izin Akses (K3)
| Aksi | Izin |
|---|---|
| Halaman, tabel, filter | `List Episode Of Care` |
| Detail, Detail EOC (SATUSEHAT) | `Detail Episode Of Care` |
| Tambah (termasuk Select2 dan daftar kunjungan) | `Create Episode Of Care` |
| Edit, badge Kirim dan proses kirim, Kelola Kunjungan | `Update Episode Of Care` |
| Hapus | `Delete Episode Of Care` |
| Export | `Export Episode Of Care` |
| Detail Pasien / Detail Kunjungan / Detail Referensi EOC | `List Patient` / `Detail Encounter` / `List Episode Of Care Reference` |

## D. Tabel Data
- Default `ORDER BY episodeOfCareId DESC`; teks dipotong 20 karakter dengan `...` dan teks lengkap pada `title`.
- Kolom: No, No.RM, Nama Pasien, Tanggal Kunjungan (kunjungan awal, `dd/mm/YYYY H:i T` dalam zona waktu pengguna), Diagnosis (`icdDescription`), Episode Of Care (`EpisodeOfCareReferenceName`), Tenaga Medis, ID EOC, Status, Opsi.
- No.RM, Tanggal Kunjungan, dan Episode Of Care berupa teks primary yang bisa diklik (detail pasien, detail kunjungan, detail referensi).
- ID EOC: kosong → badge warning `Kirim` (ikon paperplane); terisi → teks hijau yang membuka Detail EOC (SATUSEHAT).
- Status: badge per status (`planned`, `waitlist`, `active`, `onhold`, `finished`, `cancelled`, `entered-in-error`) dengan label Indonesia.
- Opsi: dropdown Detail (`bi-info-circle`), Edit (`bi-pencil`), Kunjungan (`bi-link-45deg`), Hapus (`bi-trash`).
- Filter (mengikuti kolom yang tampil): kata kunci per kolom (No.RM, Nama Pasien, Diagnosis, Referensi EOC, Tenaga Medis, Kode EOC), status, status kirim SATUSEHAT (sudah/belum), rentang tanggal kunjungan awal.

## E. Form Tambah / Edit (vertikal)
Urutan isian:
1. Pasien (Select2, wajib).
2. Kunjungan awal (select, wajib; daftar kunjungan pasien terpilih, terbaru di atas).
3. Diagnosis (Select2, wajib; hanya diagnosis dari kunjungan terpilih, teks `ICD - deskripsi (kategori)`).
4. Tenaga Medis (Select2, wajib; lihat K1).
5. Referensi Episode Of Care (Select2, wajib; lihat K2).
6. Status (select, default `active`).
7. Tanggal Mulai (date, default tanggal kunjungan awal pada zona waktu pengguna).
8. Tanggal Selesai (date, default kosong; wajib bila status `finished`).
9. ID Episode Of Care (`satuSehatCode`) dan checkbox "Kirim ke SATUSEHAT". Bila dicentang, isian ID dikosongkan dan menjadi readonly.

Edit: pasien dan kunjungan awal tampil readonly (K10). Isian lain sama dengan Tambah. Checkbox kirim pada Edit memakai ID yang sudah ada (PUT) bila ada (K11).

## F. Validasi (server)
- Token CSRF, izin, dan semua isian wajib.
- Pasien ada; kunjungan milik pasien; diagnosis milik kunjungan tersebut; tenaga medis ada dan tidak berstatus dihapus (kecuali nilai lama saat edit); referensi EOC ada.
- Status salah satu dari 7 nilai enum (`entered-in-error` hanya saat edit, K19).
- Tanggal format `Y-m-d`; Tanggal Mulai tidak sebelum tanggal kunjungan awal (K9); Tanggal Selesai tidak sebelum Tanggal Mulai; Tanggal Selesai wajib bila status `finished`.
- Duplikat (K17): satu kunjungan hanya boleh menjadi kunjungan awal satu EOC, dan kunjungan awal tidak boleh sudah terikat EOC lain (`encounter.episodeOfCareId`).
- ID EOC manual: huruf, angka, tanda hubung, maksimal 255 karakter, unik.
- Saat simpan (dalam satu transaksi dan `GET_LOCK`):
  - `episodeOfCareCode` dibuat otomatis (K18).
  - `episodeOfCareTypeSystem`, `Code`, `Display` disalin dari referensi; `episodeOfCareTypeName` dan `medicalPersonelName` disalin bila K1 disetujui.
  - `encounter.episodeOfCareId` kunjungan awal diisi ID EOC baru.
  - `createAt`, `updateAt` (UTC), `createBy`, `updateBy` diisi; edit memperbarui `updateAt` dan `updateBy`.
  - Bila kirim dicentang dan pengiriman gagal, data lokal tetap tersimpan dan pesan gagal ditampilkan (pola fitur sebelumnya).

## G. Kelola Kunjungan (izin `Update Episode Of Care`)
- List group kunjungan yang memakai EOC (kode kunjungan, tanggal, tujuan, status). Kunjungan awal diberi label "Kunjungan Awal" dan tidak punya tombol Lepas.
- Tambah kunjungan: Select2 berisi kunjungan pasien yang sama, belum terikat EOC mana pun, dan tanggalnya berada dalam rentang Tanggal Mulai–Tanggal Selesai (Tanggal Selesai kosong berarti terbuka). Lihat K13.
- Opsi per kunjungan: Detail (fragmen detail kunjungan) dan Lepas (mengosongkan `encounter.episodeOfCareId`, dengan konfirmasi).
- Validasi server mengulang semua syarat di atas di dalam transaksi.

## H. Detail (izin `Detail Episode Of Care`)
Bagian: Pasien, Kunjungan Awal, Diagnosis, Referensi EOC, Tenaga Medis, Periode (mulai–selesai), Status, ID EOC SATUSEHAT, Jumlah kunjungan terikat, Metadata (kode lokal, dibuat/diubah oleh dan waktu dalam zona waktu pengguna).

## I. Hapus (hard, izin `Delete Episode Of Care`)
- Pratinjau: informasi referensi EOC dan EOC, lalu kalimat "Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?"
- Bila punya ID SATUSEHAT: GET resource, ubah status menjadi `entered-in-error`, PUT; bila gagal, penghapusan dibatalkan (K12).
- Hapus baris; kunjungan yang terikat otomatis lepas oleh relasi `ON DELETE SET NULL`.

## J. Export (izin `Export Episode Of Care`)
- Modal menampilkan "Jumlah Data" dan angka `<h3>` di tengah (semua baris `episode_of_care`).
- Excel berisi semua baris: kode EOC, ID EOC, pasien (No.RM, nama, IHS), kunjungan awal (kode, tanggal, ID Encounter), diagnosis (ICD, deskripsi, ID Condition), tenaga medis, referensi dan tipe (system/code/display/name), status, mulai, selesai, jumlah kunjungan terikat, metadata. Kolom kode ditulis sebagai teks.

## K. Resource SATUSEHAT (K5–K8, K11)
```json
{
  "resourceType": "EpisodeOfCare",
  "identifier": [{ "system": "http://sys-ids.kemkes.go.id/episode-of-care/{org}", "use": "official", "value": "{episodeOfCareCode}" }],
  "status": "{episodeOfCareStatus}",
  "statusHistory": [{ "status": "{episodeOfCareStatus}", "period": { "start": "{episodeOfCareStart}", "end": "{episodeOfCareEnd jika ada}" } }],
  "type": [{ "coding": [{ "system": "{episodeOfCareTypeSystem}", "code": "{episodeOfCareTypeCode}", "display": "{episodeOfCareTypeDisplay}" }] }],
  "diagnosis": [{ "condition": { "reference": "Condition/{idCondition}", "display": "{icdDescription}" }, "rank": 1 }],
  "patient": { "reference": "Patient/{patient IHS}", "display": "{nama pasien}" },
  "managingOrganization": { "reference": "Organization/{org}" },
  "period": { "start": "{episodeOfCareStart}", "end": "{episodeOfCareEnd jika ada}" },
  "careManager": { "reference": "Practitioner/{id_practitioner}", "display": "{nama nakes}" }
}
```
- System identifier memakai `episode-of-care` sesuai contoh payload (keputusan setelah K6; teks dokumentasi menulis `episodeofcare`).
- `diagnosis.role` tidak dikirim (K5, ditegaskan ulang setelah melihat contoh payload).
- `statusHistory` berisi satu entri status saat ini, karena riwayat status tidak disimpan lokal (K8).
- `type` dikirim apa adanya dari referensi (K7).
- Kelengkapan kirim (alert-danger bila ada yang kurang): IHS pasien, ID Condition diagnosis, `id_practitioner` tenaga medis, organisasi aktif SATUSEHAT, Tanggal Selesai bila `finished`, dan data `entered-in-error` tanpa ID tidak bisa dikirim.
- Tambah: POST. Edit dengan checkbox dicentang: PUT dengan `id` bila ID sudah ada, POST bila belum (K11). Respons lengkap ditampilkan bila gagal (pola fitur sebelumnya).
- Detail EOC (SATUSEHAT): GET `/EpisodeOfCare/{id}`, ringkasan semua parameter dan JSON mentah.

## L. Perubahan Fitur Kunjungan (`_Page/Kunjungan`)
- Form Tambah/Edit: Select2 "Episode Of Care" (opsional) setelah pasien dipilih; hanya menampilkan EOC milik pasien itu (teks: referensi, tanggal mulai–selesai, status). Daftar dikosongkan saat pasien diganti.
- Validasi server: EOC milik pasien yang sama, dan tanggal kunjungan (lokal) berada dalam rentang Tanggal Mulai–Tanggal Selesai EOC.
- Bila kunjungan adalah kunjungan awal suatu EOC: pilihan EOC dan pasien dikunci (K15).
- Hapus kunjungan awal ditolak dengan pesan untuk menghapus EOC lebih dulu (K16).
- Detail kunjungan menampilkan EOC yang terikat.
- Payload Encounter SATUSEHAT: tambah `episodeOfCare` bila EOC sudah punya ID (K14).

### Catatan Saat Pembuatan
- Kunjungan dasar tidak ikut diperiksa terhadap rentang periode EOC (karena aturan mulai >= tanggal kunjungan dasar). Sebaliknya, pada fitur Kunjungan, tanggal kunjungan dasar tidak boleh melewati tanggal mulai EOC.
- Pada fitur Kunjungan, kunjungan dasar tidak dapat berganti pasien atau dilepas dari EOC-nya, dan tidak dapat dihapus selama EOC masih ada.
- Hasil uji kirim SATUSEHAT: tanggal masa depan ditolak (Rule 10404, 10406, 10407), dan `period.end` hanya boleh untuk status `cancelled`/`finished` (Rule 10405). Validasi: tanggal mulai/selesai tidak boleh melewati hari ini; tanggal selesai hanya untuk `finished` (wajib) dan `cancelled`; isian tanggal selesai nonaktif untuk status lain.
- Tanggal berformat `YYYY-MM-DD` (sesuai dokumentasi) tetap ditolak sebagai "Invalid date time value" walau sudah lampau (uji 22/12/2026). Tanggal kini dikirim sebagai dateTime pukul 00:00 zona waktu pengguna (`2026-12-22T00:00:00+07:00`), mengikuti format fitur Kunjungan yang sudah berhasil terkirim.
- Riwayat EOC SATUSEHAT di form tambah/edit (`RiwayatEpisodeOfCare.php`): `GET /EpisodeOfCare?patient={IHS}&_sort=-date&_count=10`. Parameter `subject` pada dokumentasi ditolak ("Missing query parameters: patient"). Tanpa `_sort=-date`, halaman pertama tidak berisi data terbaru.
- Database lokal memiliki kolom `medicalPersonelName`, `episodeOfCareTypeName`, dan FK `eoc_to_reference` yang belum tercatat di `DB/schema.sql`.

## M. Ringkasan Keputusan
| No | Pertanyaan | Keputusan |
|---|---|---|
| K1 | Kolom `medicalPersonelName` dan `episodeOfCareTypeName` (wajib) ada di database lokal tetapi tidak di `schema.sql`. Apakah dipakai? | `episodeOfCareTypeName` diisi `EpisodeOfCareReferenceName` referensi terpilih; `medicalPersonelName` diisi nama tenaga medis terpilih. Tenaga medis wajib. |
| K2 | Referensi EOC tidak punya kolom status. | Tampilkan semua referensi. |
| K3 | Tidak ada izin Detail. | Izin `Detail Episode Of Care` ditambahkan pengguna; lihat bagian C. |
| K4 | Diagnosis yang bisa dipilih. | Hanya diagnosis dari kunjungan awal; satu diagnosis per EOC. Diagnosis tanpa ID Condition boleh disimpan tetapi belum layak kirim. |
| K5 | `diagnosis.role` (opsional). | Tidak dikirim; hanya `condition` dan `rank: 1`. |
| K6 | System identifier tidak konsisten di dokumentasi. | `http://sys-ids.kemkes.go.id/episode-of-care/{org}`, sesuai contoh payload (direvisi dari usulan awal `episodeofcare`). |
| K7 | System tipe pada referensi (HL7) berbeda dengan contoh dokumentasi (Kemkes). | Kirim apa adanya dari referensi. |
| K8 | `statusHistory` (opsional, tetapi isi wajib bila dikirim). Riwayat status tidak disimpan lokal. | Kirim satu entri: status saat ini dengan periode mulai/selesai EOC. |
| K9 | Batas Tanggal Mulai. | Tidak sebelum tanggal kunjungan awal; boleh di masa depan (status `planned`/`waitlist`). |
| K10 | Pasien dan kunjungan awal saat edit. | Tidak bisa diubah. |
| K11 | Modal Edit tidak menyebut kirim SATUSEHAT. | Edit punya checkbox kirim; dicentang dan ID sudah ada → PUT, belum ada → POST. |
| K12 | Hapus data yang punya ID SATUSEHAT. | PUT `entered-in-error`, batalkan hapus bila gagal. |
| K13 | Kunjungan yang bisa ditambahkan ke EOC. | Pasien sama, belum terikat EOC, tanggal dalam rentang; EOC berstatus `cancelled`/`entered-in-error` tidak bisa ditambah kunjungan. |
| K14 | Encounter yang sudah dikirim lalu diikat ke EOC. | Payload Encounter di fitur Kunjungan menyertakan `episodeOfCare`; tidak ada kirim ulang otomatis saat mengikat dari Kelola Kunjungan. |
| K15 | Edit kunjungan yang terikat EOC. | Pasien tidak bisa diganti selama kunjungan terikat EOC; kunjungan awal tidak bisa dilepas dari EOC-nya. |
| K16 | Hapus kunjungan awal (relasi CASCADE menghapus EOC). | Ditolak dengan pesan untuk menghapus EOC lebih dulu. |
| K17 | Duplikat. | Satu kunjungan hanya menjadi kunjungan awal satu EOC dan belum terikat EOC lain. |
| K18 | Format `episodeOfCareCode`. | `EOC` + `YmdHis` + 6 digit acak (sama pola kode kunjungan). |
| K19 | Status saat tambah. | Semua kecuali `entered-in-error` (hanya saat edit). |
| K20 | Salah tulis pada spesifikasi: "juaga", "nakse", "Handdle", "finishd", "episode_of_care_referense", "Pebaikan", dan "Proses Kirim … ke satusehat" tertulis dua kali di bagian PHP. | Sudah diperbaiki. |

# Jawaban Atas Keputusan
K1 : Atribut `episodeOfCareTypeName` diisi dengan `EpisodeOfCareReferenceName` yang dipilih dan `medicalPersonelName` diisi dari `medical_personel` yang dipilih
K2 : Ya, tampilkan semua referensi
K3 : Saya telah menambahkan ijin `Detail Episode Of Care`
K4 : Ya, setuju
K5 : Ya, setuju
K6 : Ya, setuju
K7 : Ya, setuju
K8 : Ya, setuju
K9 : Ya, setuju
K10 : Ya, setuju
K11 : Ya, setuju. Pada Edit, jika sudah punya dan checkbox di check maka update (PUT). Jika belum maka POST.
K12 : Ya, setuju
K13 : Ya, setuju
K14 : Ya, setuju
K15 : Ya, setuju
K16 : Ya, setuju
K17 : Ya, setuju
K18 : Ya, setuju
K19 : Ya, setuju
K20 : Ya, Bantu perbaiki

## Tambahan
Berikut ini contoh payload pada dokumentasi satusehat :
```
{
    "resourceType": "EpisodeOfCare",
    "identifier": [
        {
            "system": "http://sys-ids.kemkes.go.id/episode-of-care/{{Org_id}}",
            "value": "EOC12345"
        }
    ],
    "status": "finished",
    "statusHistory": [
        {
            "status": "active",
            "period": {
                "start": "2022-01-01",
                "end": "2022-06-30"
            }
        },
        {
            "status": "finished",
            "period": {
                "start": "2022-06-30",
                "end": "2022-06-30"
            }
        }
    ],
    "type": [
        {
            "coding": [
                {
                    "system": "http://terminology.kemkes.go.id/CodeSystem/episodeofcare-type",
                    "code": "TB-SO",
                    "display": "Tuberkulosis Sensitif Obat"
                }
            ]
        }
    ],
    "diagnosis": [
        {
            "condition": {
                "reference": "Condition/f51d6f8b-0508-4286-9942-0dc196cca59a",
                "display": "Tuberculosis of lung, confirmed by sputum microscopy with or without culture"
            },
            "role": {
                "coding": [
                    {
                        "system": "http://terminology.hl7.org/CodeSystem/diagnosis-role",
                        "code": "DD",
                        "display": "Discharged Diagnosis"
                    }
                ]
            },
            "rank": 1
        }
    ],
    "patient": {
        "reference": "Patient/100000030009",
        "display": "Budi Santoso"
    },
    "managingOrganization": {
        "reference": "Organization/{{Org_id}}"
    },
    "period": {
        "start": "2012-01-01",
        "end": "2012-06-30"
    },
    "careManager": {
        "reference": "Practitioner/N10000001",
        "display": "Dokter Bronsig"
    }
}
```
