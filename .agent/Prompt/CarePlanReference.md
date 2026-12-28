# Care Plan Reference (Referensi Rencana Perawatan)
Merupakan fitur yang berfungsi untuk mengelola referensi rencana perawatan pada tabel `care_plan_reference`.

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
Ijin Akses fitur ini menggunakan `feature_category: Care Plan Reference` sesuai yang tertulis pada `DB/service_feature.json`

### Tabel Yang Terlibat
- `care_plan_reference`
- `account`

### Style
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

### Halaman Utama
- Pastikan fitur ditulis di `_Page/CarePlanReference`
- Membuat halaman utama di `_Page/CarePlanReference/CarePlanReference.php` yang berisikan :
  - Tombol Dropdown Export & Import
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data
  - Paging

### Modal
- Membuat tampilan modal `_Page/CarePlanReference/ModalCarePlanReference.php` yang berisikan :
    - Modal Form Filter
    - Modal Form Tambah 
    - Modal Detail 
    - Modal Form Edit
    - Modal Form Hapus
    - Modal Export
    - Modal Import

### Jquery/Javascript
- Membuat script Jquery/Javascript `_Page\CarePlanReference\CarePlanReference.js` yang berfungsi untuk handle proses berikut:
  - Handle Row Tabel, Filter dan Paging.
  - Handle Modal Export
  - Handle Submit Export
  - Handle Modal Form Import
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
  - Proses Import Data dari Excel
  - Proses Submit Tambah Data
  - Menampilkan Detail data.
  - Proses Submit Edit Data
  - Proses Submit Hapus Data

### Tabel Data
- Secara default, data diurutkan berdasarkan `CarePlanReferenceId` dengan cara `descending`. 
- Sehingga data yang ditampilkan secara default adalah dari data terbaru ke data yang paling lama.

**Kolom Tabel Yang Ditampilkan :**
- No               : Nomor Urut Data
- Rencana Perawatan: `CarePlanCategoryName`
- Display          : `CarePlanCategoryDisplay`
- Code             : `CarePlanCategoryCode`
- System           : `CarePlanCategorySystem`
- Opsi             : Menampilkan Dropdown Detail, Edit, Hapus (Setiap opsi disertai icon bootstrap yang relevan)

**Cara Text Record Ditampilkan :**
- Panjang text yang ditampilkan maksimal 20 karakter. 
- Jika lebih, potong dan tambahkan titik tiga (...) di belakang. 
- Tampilkan record lengkapnya pada atribut `title`.

## Rincian Sub-fiture
### Modal Tambah
Berikut ini adalah isi dari form modal tambah :
- Form input nama rencana perawatan untuk istilah lokal
- Form input display sesuai FHIR
- Form input code sesuai FHIR
- Form input system sesuai FHIR (Click 2 kali menampilkan datalist alternatif)

### Proses Tambah
- Sistem melakukan validasi mandatory
- Validasi duplikat data `CarePlanCategoryCode` dan `CarePlanCategoryName`
- Sistem melakukan validasi format dan tipe data
- Sanitasi
- Simpan di database

### Modal Edit
Form Edit hampir sama dengan form tambah.

### Proses Edit
Mencatat waktu dan user yang melakukan perubahan.

### Modal Detail
Modal detail menampilkan informasi referensi rencana perawatan berikut dengan metadata

### Modal Hapus
- Modal hapus menampilkan preview detail referensi rencana perawatan
- Redaksi konfirmasi hapus : Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?

### Proses Hapus
 Delete record dari database. Fitur ini hanya lokal, tanpa proses pengiriman ke SATUSEHAT (K1).

## Modal Export
- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel `care_plan_reference`.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan memuat semua informasi referensi rencana perawatan beserta metadata.

## Modal Import
- Menampilkan redaksi petunjuk import
- Sarankan untuk link download untuk template excel
- Form upload menggunakan dropzone

---

# Rencana Pengembangan (diperbarui sesuai Jawaban Atas Keputusan)

Rencana ini disusun dari isi dokumen di atas, `DB/schema.sql`, struktur tabel di database lokal, `DB/service_feature.json`, dan dokumentasi resource CarePlan SATUSEHAT. Pola kode mengikuti fitur referensi yang sudah ada (Imunisasi Reference dan Episode Perawatan).

## A. Temuan Awal
1. **Tabel `care_plan_reference`** (schema dan database lokal sama): `CarePlanReferenceId`, `CarePlanCategoryName` (varchar 255), `CarePlanCategoryCode` (varchar 255), `CarePlanCategoryDisplay` (varchar 255), `CarePlanCategorySystem` (text), `CreateAt`, `CreateBy`, `UpdateAt`, `UpdateBy`. FK `CreateBy`/`UpdateBy` ke `account` dengan `ON DELETE SET NULL`. Tidak ada kolom status, dan **tidak ada kolom `satuSehatCode`**. Tabel masih kosong.
2. **Nama kolom memakai huruf besar di awal** (`CreateAt`, `UpdateBy`, `CarePlanReferenceId`), berbeda dengan tabel lain yang memakai `createAt`. Query akan memakai nama kolom persis seperti di tabel.
3. **Relasi ke `care_plan`:** `care_plan.CarePlanReferenceId` memakai FK `careplan_to_reference` dengan `ON DELETE SET NULL`. Tabel `care_plan` juga menyalin nama, code, display, dan system kategori. Jadi menghapus referensi tidak merusak data Care Plan: ID referensinya menjadi NULL, salinan kategorinya tetap ada.
4. **Panjang kode berbeda:** `care_plan.CarePlanCategoryCode` hanya **varchar(20)**, sedangkan di referensi varchar(255). Kode referensi yang lebih dari 20 karakter akan gagal disalin ke Care Plan nanti.
5. **Terminologi SATUSEHAT:** dokumentasi CarePlan menyebut `CarePlan.category.coding` mengacu pada **SNOMED CT** (`http://snomed.info/sct`), dengan contoh `736372004` "Discharge care plan".
6. **Izin akses** (`feature_category: Care Plan Reference` di `DB/service_feature.json`): `List`, `Detail`, `Create`, `Update`, `Delete`, `Export`, dan `Import Care Plan Reference`. **Ketujuh izin ini belum ada di tabel `service_feature` database lokal** (yang ada baru izin `Care Plan`). Halaman belum bisa dibuka sebelum izin ditambahkan.
7. **Menu** "Rencana Perawatan" (`Page=CarePlanReference`) sudah ada di `_partial/Menu.php`.

## B. Struktur File (`_Page/CarePlanReference`, prefix fungsi `carePlanReference*`, CSRF `csrf_care_plan_reference`)
| File | Fungsi |
|---|---|
| `CarePlanReference.php` | Halaman utama: dropdown Export/Import, tombol Filter, tombol Tambah, card tabel (tanpa garis pemisah header/body/footer), dan paging |
| `ModalCarePlanReference.php` | Modal Filter, Tambah, Detail, Edit, Hapus, Export, dan Import |
| `CarePlanReference.js` | Tabel, filter, paging, dan semua modal beserta submitnya; klik 2x pada isian System untuk daftar alternatif |
| `Common.php` | Helper bersama: akses, escape, CSRF, JSON, potong teks 20 karakter, format waktu, ambil data, filter, validasi, dan daftar URL system |
| `TabelCarePlanReference.php` | Baris tabel sesuai filter dan paging |
| `FormFields.php` | Field form vertikal yang dipakai bersama form tambah dan edit |
| `DetailCarePlanReference.php` | Isi modal detail |
| `FormEditCarePlanReference.php`, `FormHapusCarePlanReference.php` | Isi modal edit dan modal hapus (preview) |
| `ProsesTambahCarePlanReference.php`, `ProsesEditCarePlanReference.php`, `ProsesHapusCarePlanReference.php` | Proses simpan, ubah, dan hapus |
| `CountExport.php`, `ProsesExportCarePlanReference.php` | Jumlah data dan file Excel (PhpSpreadsheet) |
| `ProsesImportCarePlanReference.php`, `TemplateCarePlanReference.xlsx` | Proses import dan template Excel berisi baris contoh |

Pendaftaran: `_partial/RoutingPage.php`, `_partial/Modal.php`, `_partial/RoutingJs.php`, dan judul halaman di `_partial/Head.php`. README diperbarui.

## C. Izin Akses
| Bagian | Izin |
|---|---|
| Halaman, tabel, filter, paging | `List Care Plan Reference` |
| Opsi Detail | `Detail Care Plan Reference` |
| Tombol Tambah, proses tambah | `Create Care Plan Reference` |
| Opsi Edit, proses edit | `Update Care Plan Reference` |
| Opsi Hapus, proses hapus | `Delete Care Plan Reference` |
| Export (menu dan proses) | `Export Care Plan Reference` |
| Import (menu dan proses) | `Import Care Plan Reference` |

Menu dropdown Export/Import hanya tampil bila pengguna punya salah satu izin tersebut. Opsi yang tidak diizinkan tidak ditampilkan, dan setiap proses PHP memeriksa izinnya lagi.

## D. Tabel Data
- Default diurutkan `CarePlanReferenceId DESC` (terbaru di atas), 10 baris per halaman.
- Kolom: No, Rencana Perawatan (`CarePlanCategoryName`), Display, Code, System, dan Opsi (dropdown Detail `bi-info-circle`, Edit `bi-pencil-square`, Hapus `bi-trash`).
- Teks lebih dari 20 karakter dipotong dengan `...`, dan teks lengkap ditaruh pada atribut `title`.
- Bila data kosong, tampil satu baris "Belum ada data".

## E. Filter
Mengikuti fitur referensi lain, misalnya Imunisasi Reference (K7):
- **Jumlah Baris:** 5, 10 (default), 25, 50, 100, 250, 500.
- **Dasar Urutan:** Data Terbaru (`CarePlanReferenceId`), Rencana Perawatan, Display, Code, System.
- **Tipe Urutan:** A To Z (`ASC`) atau Z To A (`DESC`, default).
- **Dasar Pencarian:** Semua, Rencana Perawatan, Display, Code, System.
- **Kata Kunci:** teks bebas.

Tidak ada pilihan "tampilkan data yang dihapus", karena tabel tidak punya status dan hapus bersifat permanen.

## F. Form Tambah / Edit (vertikal)
1. **Rencana Perawatan** (nama lokal), wajib, maksimal 255 karakter.
2. **Display** (sesuai FHIR), wajib, maksimal 255 karakter.
3. **Code** (sesuai FHIR), wajib, maksimal 20 karakter (temuan A4), hanya huruf, angka, titik, dan tanda hubung.
4. **System** (sesuai FHIR), wajib, harus berupa URL `http://` atau `https://`. **Klik 2x** menampilkan list group alternatif di bawah isian (pola yang sama dengan isian System nilai coded di fitur Pemeriksaan). Pada form tambah, isian ini **langsung berisi `http://snomed.info/sct`** (SNOMED CT, sesuai dokumentasi SATUSEHAT) dan tetap dapat diubah (K6). Daftar klik 2x berisi `http://snomed.info/sct`. Form edit menampilkan nilai tersimpan.

Form edit memakai field yang sama dengan nilai tersimpan.

## G. Validasi Server (Tambah, Edit, Import)
- Wajib: keempat isian.
- Panjang maksimal dan format (bagian F).
- Sanitasi: `trim`, spasi berlebih dirapikan, karakter kontrol ditolak. Output selalu di-escape saat ditampilkan.
- Duplikat `CarePlanCategoryCode` (dinilai dari Code saja, K4) dan duplikat `CarePlanCategoryName` (tidak membedakan huruf besar/kecil, sesuai collation tabel). Pada edit, data itu sendiri dikecualikan.
- Pesan API dalam bahasa Inggris, query memakai PDO prepared statement.

## H. Proses Tambah dan Edit
- Tambah menyimpan `CreateAt` (UTC) dan `CreateBy` (akun login).
- Edit menyimpan `UpdateAt` (UTC) dan `UpdateBy` (akun login).
- Setelah berhasil: modal ditutup, notifikasi tampil, tabel dimuat ulang.

## I. Modal Detail
Menampilkan Rencana Perawatan, Display, Code, System, lalu metadata: dibuat (waktu dan nama akun) dan diperbarui (waktu dan nama akun). Waktu ditampilkan dalam zona waktu pengguna, dan akun yang sudah dihapus ditampilkan sebagai `-`.

## J. Modal dan Proses Hapus
- Modal menampilkan preview detail dan redaksi: "Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?"
- Proses: `DELETE` dari database (hard delete).
- Bila referensi sudah dipakai di `care_plan`, penghapusan tetap diizinkan, dan modal hapus menampilkan peringatan berisi jumlah Care Plan yang memakainya (K2). Data Care Plan tetap aman (temuan A3).
- Tidak ada proses SATUSEHAT, karena fitur ini hanya lokal (K1).

## K. Export
- Modal menampilkan "Jumlah Data" dan angka total baris tabel `care_plan_reference` dalam `<h3>`, di tengah, sebagai teks (bukan form).
- File Excel (PhpSpreadsheet) berisi semua baris tanpa batas: ID, Rencana Perawatan, Display, Code, System, Dibuat Pada, Dibuat Oleh, Diperbarui Pada, Diperbarui Oleh. Waktu dalam zona waktu pengguna.

## L. Import
- Redaksi petunjuk import dan tautan unduh `TemplateCarePlanReference.xlsx`.
- Upload memakai dropzone (seret atau klik), hanya `.xlsx`, dengan batas ukuran file yang sama seperti fitur referensi lain.
- Kolom template: Rencana Perawatan, Display, Code, System.
- Setiap baris divalidasi sama seperti form tambah, termasuk duplikat terhadap database dan terhadap baris lain di file yang sama.
- Baris valid disimpan, baris tidak valid dilewati. Hasil import menampilkan jumlah berhasil, jumlah gagal, dan daftar baris gagal beserta alasannya.

## M. Ringkasan Keputusan
- **K1:** fitur lokal, tanpa proses SATUSEHAT. Hapus hanya di database lokal.
- **K2:** hapus tetap diizinkan, dengan peringatan jumlah Care Plan yang memakai referensi.
- **K3:** Code maksimal 20 karakter.
- **K4:** duplikat dinilai dari Code saja.
- **K5:** salah tulis di dokumen sudah diperbaiki (dropzone, informasi referensi rencana perawatan pada Export, paging).
- **K6:** isian System pada form tambah langsung berisi `http://snomed.info/sct`.
- **K7:** filter mengikuti fitur referensi lain (bagian E).
- **K8:** izin ditambahkan lewat UI.

### Catatan Saat Pembuatan
- Template import hanya berisi 1 baris contoh (`736372004` Discharge care plan), karena hanya kode itu yang tercantum di dokumentasi CarePlan SATUSEHAT. Kode SNOMED lain tidak ditambahkan agar tidak mengira-ngira.
- Pilihan cepat System memakai kelas CSS `.care-plan-reference-system-suggest` (gaya sama dengan daftar System di fitur Pemeriksaan).
- Form edit menampilkan informasi jumlah data care plan yang memakai referensi: data care plan menyimpan salinan kategori sendiri, sehingga tidak ikut berubah.

### Usulan Awal (arsip)
- **K1 — Hapus dan SATUSEHAT.** Tabel `care_plan_reference` tidak punya `satuSehatCode`, dan referensi kategori bukan resource yang dikirim ke SATUSEHAT. Usulan: bagian ini tidak diterapkan, hapus hanya di database lokal.
- **K2 — Hapus referensi yang sudah dipakai.** Data `care_plan` tetap aman karena FK `SET NULL` dan kategorinya disalin. Usulan: penghapusan tetap diizinkan, tetapi modal hapus menampilkan peringatan berisi jumlah Care Plan yang memakai referensi ini.
- **K3 — Panjang Code.** Usulan: batasi 20 karakter agar bisa disalin ke `care_plan.CarePlanCategoryCode` (varchar 20). Alternatifnya, tetap 255 karakter, dan Care Plan nanti yang menolak kode panjang.
- **K4 — Duplikat Code.** Dokumen meminta Code tidak boleh duplikat. Kode yang sama dari system berbeda (misal SNOMED dan LOINC) juga akan ditolak. Usulan: duplikat dinilai dari Code saja, sesuai dokumen. Alternatifnya, dinilai dari pasangan System + Code.
- **K5 — Salah tulis pada dokumen.** "dropdownzone" → dropzone; "semua informasi EOC" pada Modal Export → semua informasi referensi rencana perawatan; "Pagging" → paging. Boleh saya perbaiki di dokumen ini?
- **K6 — Alternatif System (klik 2x).** Dokumentasi SATUSEHAT hanya menyebut SNOMED CT untuk kategori CarePlan. Usulan: daftar berisi `http://snomed.info/sct` saja. Bila ingin menambah alternatif lain (misal `http://loinc.org`), mohon sebutkan.
- **K7 — Isi Filter.** Usulan seperti bagian E. Mohon konfirmasi atau koreksi.
- **K8 — Izin di database.** Ketujuh izin Care Plan Reference perlu ditambahkan ke tabel `service_feature` (lewat interface) sebelum fitur diuji.

## Jawaban Atas Keputusan
K1 : Ini hanya fitur lokal yang mengelola data referensi rencana perawatan, sehingga tidak ada proses pengiriman ke satusehat
K2 : Ya, Setuju
K3 : Ya, setuju
K4 : Ya, Setuju
K5 : Ya, yang benar dropzone
K6 : Ya, secara default akan langsung berisikan http://snomed.info/sct
K7 : Ikuti fitur referensi lain
K8 : Ijin di database akan ditambahkan melalui UI
