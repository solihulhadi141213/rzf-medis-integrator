# Imunisasi Referensi
Merupakan fitur untuk mengelola referensi imunisasi (Vaksin) pada tabel `imunisasi_referensi`.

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
Ijin Akses fitur ini menggunakan `feature_category: Imunisasi Reference` sesuai yang tertulis pada `DB/service_feature.json`

## Tabel Yang Terlibat
- `imunisasi_referensi`
- `account`

## Style
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

## Halaman Utama
- Pastikan fitur ditulis di `_Page/ImunisasiReference`
- Membuat halaman utama di `_Page/ImunisasiReference/ImunisasiReference.php` yang berisikan :
  - Tombol Drop Down Export & Import
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data
  - Pagging

## Modal
- Membuat tampilan modal `_Page/ImunisasiReference/ModalImunisasiReference.php` yang berisikan :
  - Modal Export
  - Modal Form Import
  - Modal Form Filter
  - Modal Tambah 
  - Modal Detail 
  - Modal Edit/Ubah 
  - Modal Hapus Soft
  - Modal Hapus Hard

## Jquery/Javascript
- Membuat script Jquery/Javascript `_Page\ImunisasiReference\ImunisasiReference.js` yang berfungsi untuk handle proses berikut:
  - Handle Row Tabel, Filter dan Pagging.
  - Handle Modal Export
  - Handle Submit Export
  - Handle Modal Form Import
  - Handle Submit Import
  - Handle Submit Tambah Data.
  - Handle Modal Form Edit
  - Handle Submit Edit
  - Handle Modal Detail
  - Handle Form Hapus Soft
  - Handle Form Hapus Hard
  - Handle Submit Hapus Soft
  - Handle Submit Hapus Hard

## PHP
- Membuat Script PHP untuk handle proses berikut:
  - Menampilkan baris tabel data berdasarkan filter dan pagging.
  - Proses Export Data Ke Excel
  - Proses Submit Import Data
  - Proses Submit Tambah Data
  - Menampilkan detail data.
  - Proses Submit Edit Data
  - Proses Submit Hapus Data (Soft)
  - Proses Submit Hapus Data (Hard)
## Tabel Data
- Secara default, data diurutkan berdasarkan `id_imunisasi_referensi` dengan cara `descending`. Sehingga data yang ditampilkan secara default adalah dari data terbaru ke data yang paling lama.
- Data yang sudah dihapus secara soft delete tidak akan ditampilkan pada tabel. Namun, dapat ditampilkan dengan cara memilih checkbox pada form filter.
- Data yang dihapus secara soft dapat diubah, dan dikembalikan lagi.

**Kolom Tabel Yang Ditampilkan :**
- No             : Nomor Urut Data
- Nama Vaksin    : `nama_vaksin ` dari tabel `imunisasi_referensi`
- Kode Vaksin    : `kode_cvx ` dari tabel `imunisasi_referensi`
- Display Vaksin : `display_vaksin ` dari tabel `imunisasi_referensi`
- Target Penyakit: `target_penyakit ` dari tabel `imunisasi_referensi`
- Status         : `status ` dari tabel `imunisasi_referensi`
- Opsi           : Menampilkan Dropdown Detail, Edit, Hapus (Soft), Hapus (Hard) (Setiap opsi disertai icon bootstrap yang relevan)

**Cara Text Record Ditampilkan :**
- Panjang text yang ditampilkan maksimal 20 karakter. 
- Jika lebih, potong dan tambahkan titik tiga (...) di belakang. 
- Tampilkan record lengkapnya pada atribut `title`.

**Status  :**
- Menampilkan apakah referensi imunisasi sudah dihapus atau belum
- Jika Deleted maka gunakan badge-danger
- Jika Active maka gunakan badge-success

## Modal Tambah Imunisasi Reference
- Mengisi Nama Vaksin
- Mengisi Kode CVX 
- Mengisi Kode Kemenkes (Jika Ada)
- Mengisi Display
- Mengisi System
- Mengisi Target Penyakit

## Proses Tambah
- Sistem melakukan validasi mandatory
- Validasi duplikat data `nama_vaksin` , `kode_cvx`, `kode_kemenkes`
- Sistem melakukan validasi format dan tipe data
- Sanitasi
- Simpan di database
## Modal Edit
Form Edit hampir sama dengan form tambah.
## Proses Edit
Mencatat waktu dan user yang melakukan perubahan.
## Modal Detail
Modal detail menampilkan informasi
- Informasi Referensi Imunisasi
- Informasi Status
- Metadata
## Modal Hapus
Modal hapus menampilkan preview detail :
- Informasi Referensi Imunisasi
- Redaksi konfirmasi hapus :
  - Hapus (Soft) : Data yang anda hapus dengan mode ini dapat dikembalikan lagi. 
  - Hapus (Hard) : Data yang anda hapus dengan mode ini tidak dapat dikembalikan lagi. 
## Proses Hapus
- Hapus Soft : Mengubah status jadi 0
- Hapus Hard : Delete record dari database

## Modal Export
- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel `imunisasi_referensi`.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan memuat semua informasi referensi imunisasi termasuk metadata.

## Modal Import
- Pada modal import, tampilkan redaksi tata cara melakukan import.
- Sarankan pengguna untuk menggunakan file excel template `_Page\ImunisasiReference\TemplateImunisasiReference.xlsx`
- File template memiliki 5 record dummy untuk contoh
- Form input file dibuat dalam bentuk DROPZONE.
- Setelah submit import dijalankan, sistem menampilkan notifikasi dalam bentuk baris data berikut keterangannya.
- Sistem akan menyimpan data baris per baris.
- Notifikasi proses submit import dibuat scrollable.
- Batasi Filesize maksimal 2 Mb.
- Beri saran kepada pengguna dalam bentuk keterangan tertulis, jika data terlalu besar lakukan split.

---

# Rencana Pengembangan (diperbarui sesuai jawaban K1–K13)

Catatan: rencana ini disusun dari `DB/schema.sql`, `DB/service_feature.json`, database lokal, pola fitur referensi yang sudah ada (Icd untuk import dropzone, Medication untuk hapus soft/hard, Procedure untuk tombol dropdown Export/Import), [dokumentasi SATUSEHAT Immunization](https://satusehat.kemkes.go.id/platform/docs/id/fhir/resources/immunization/), dan [tabel CVX CDC](https://www2a.cdc.gov/vaccines/iis/iisstandards/vaccines.asp?rpt=cvx). Hal yang tidak tertulis di sumber-sumber itu ditandai sebagai keputusan (K); semua keputusan sudah dijawab dan diringkas di bagian K.

## A. Temuan Awal
1. **Izin akses** (`feature_category: Imunisasi Reference`, `service_feature.json`): `List`, `Tambah`, `Detail`, `Edit`, `Hapus`, `Export`, dan `Import Imunisasi Reference`.
   - **Belum ada satu pun yang diimpor ke database lokal.** Tanpa itu halaman tidak bisa dibuka siapa pun.
   - Hanya ada satu izin hapus untuk dua mode hapus (soft dan hard), lihat K1.
   - Deskripsi izin Export dan Import tertulis "Export/Import Data Observation Resume" (salin-tempel). Sudah diperbaiki menjadi "Export/Import Data Imunisasi Reference" (K13).
2. **Tabel `imunisasi_referensi`** (belum ada data):
   - `nama_vaksin` varchar(255) **wajib dan UNIQUE** (collation `utf8mb4_0900_ai_ci`, jadi huruf besar/kecil dan aksen dianggap sama).
   - `kode_cvx` varchar(50), `kode_kemenkes` varchar(50), `display_vaksin` varchar(255), `system_vaksin` text, `target_penyakit` varchar(255): semuanya boleh NULL dan **tidak** unik di database.
   - `status` tinyint (1 Active, 0 Deleted, default 1); metadata `CreateAt/CreateBy/UpdateAt/UpdateBy` (huruf besar di awal; `UpdateAt` boleh NULL).
3. **Relasi dengan tabel `imunisasi`** (transaksi imunisasi pasien, fitur Rekam Medis → Immunization yang belum dibuat; saat ini 0 data):
   - `imunisasi.id_imunisasi_referensi` → `ON DELETE SET NULL`.
   - `imunisasi.nama_vaksin` → `imunisasi_referensi.nama_vaksin` dengan **`ON DELETE RESTRICT` dan `ON UPDATE CASCADE`**. Akibatnya:
     - hapus hard referensi yang sudah dipakai akan **ditolak database** (lihat K7);
     - mengganti `nama_vaksin` akan **ikut mengubah nama vaksin pada riwayat imunisasi pasien** (lihat K6).
4. **Dokumentasi SATUSEHAT Immunization** (`vaccineCode`) memakai **lebih dari satu kode** untuk satu vaksin:
   - kode produk **KFA** (format `93xxxxxx`);
   - **CVX group**, contoh di dokumentasi: system `http://sys-ids.kemkes.go.id/kfa`, code `VG45`, display `HepB`;
   - **CVX name**, contoh: system `http://hl7.org/fhir/sid/cvx`, code `198`, display `DTP-hepB-Hib Pentavalent Non-US` (wajib untuk DPT-HB-Hib, OPV, IPV, MR, dan MMR).
   - Tabel referensi hanya punya satu `system_vaksin` dan dua kolom kode. Keputusan K9: `kode_kemenkes` menyimpan kode produk KFA, `kode_cvx` menyimpan CVX name bersama `system_vaksin`. CVX group tidak disimpan.
   - Target penyakit (`protocolApplied.targetDisease`) menurut ringkasan halaman memakai ICD-10 (contoh `B05.9`). Bagian ini tidak terbaca utuh dari halaman, jadi perlu dicek ulang saat membuat fitur Immunization. Kolom `target_penyakit` hanya teks bebas.
5. **Pola yang dipakai ulang:** dropdown Export/Import seperti `_Page/Procedure/Procedure.php`; import dropzone (batas 2 MB, hasil per baris dalam area scroll) seperti `_Page/Icd`; hapus soft/hard seperti `_Page/Medication`.
6. **Menu** Referensi → Imunisasi sudah mengarah ke `Page=ImunisasiReference`; halamannya belum ada.

## B. Struktur File (`_Page/ImunisasiReference`)
| File | Fungsi |
|---|---|
| `ImunisasiReference.php` | Halaman: dropdown Export/Import, Filter, Tambah; card tabel tanpa garis pemisah; paging |
| `ModalImunisasiReference.php` | Modal Filter, Tambah, Edit, Detail, Hapus Soft, Hapus Hard, (Pulihkan, K2), Export, Import |
| `ImunisasiReference.js` | Tabel, filter, paging, submit form, modal, dropzone import |
| `Common.php` | Helper (prefix `imunisasiReference*`), CSRF `csrf_imunisasi_reference`, validasi bersama, hitung pemakaian di tabel `imunisasi` |
| `TabelImunisasiReference.php` | Baris tabel + metadata paging |
| `FormFields.php`, `FormEditImunisasiReference.php` | Form vertikal (form Tambah dirender langsung di modal dari `FormFields.php`) |
| `ProsesTambahImunisasiReference.php`, `ProsesEditImunisasiReference.php` | Validasi dan simpan |
| `DetailImunisasiReference.php` | Detail |
| `FormHapusImunisasiReference.php`, `ProsesHapusImunisasiReference.php`, `ProsesPulihkanImunisasiReference.php` | Preview (parameter `mode=soft|hard|restore`), proses hapus, dan proses pulihkan |
| `CountExport.php`, `ProsesExportImunisasiReference.php` | Export Excel |
| `ProsesImportImunisasiReference.php`, `TemplateImunisasiReference.xlsx` | Import dan template (5 baris contoh) |

Wiring: `_partial/RoutingPage.php`, `Modal.php`, `RoutingJs.php` (Dropzone bila dibutuhkan), `Head.php` (judul "Referensi Imunisasi"), dan README.

## C. Izin Akses
| Aksi | Izin |
|---|---|
| Halaman, tabel, filter | `List Imunisasi Reference` |
| Detail | `Detail Imunisasi Reference` |
| Tambah | `Tambah Imunisasi Reference` |
| Edit (termasuk data berstatus Deleted) | `Edit Imunisasi Reference` |
| Pulihkan (K2) | `Edit Imunisasi Reference` |
| Hapus Soft dan Hapus Hard | `Hapus Imunisasi Reference` (K1) |
| Export (opsi dropdown, modal, proses) | `Export Imunisasi Reference` |
| Import (opsi dropdown, modal, proses) | `Import Imunisasi Reference` |

Tombol dropdown Export/Import hanya tampil bila pengguna punya salah satu izinnya; setiap opsi tampil sesuai izinnya.

## D. Tabel Data
- Default `ORDER BY id_imunisasi_referensi DESC`; teks dipotong 20 karakter dengan `...` di belakang dan teks lengkap pada `title`.
- Kolom: No, Nama Vaksin, Kode Vaksin (`kode_cvx`), Display Vaksin, Target Penyakit, Status (badge success "Active" / badge danger "Deleted"), Opsi.
- Opsi (dropdown, sesuai izin): Detail (`bi-eye`), Edit (`bi-pencil-square`), Hapus (Soft) (`bi-trash3`, hanya untuk data Active), Pulihkan (`bi-arrow-counterclockwise`, hanya untuk data Deleted, K2), Hapus (Hard) (`bi-x-octagon`).
- Data berstatus Deleted disembunyikan secara default; checkbox "Tampilkan data yang dihapus" pada filter menampilkannya.
- Filter (K12): jumlah baris, dasar urutan (kolom tabel), tipe urutan, checkbox tampilkan data terhapus, dasar pencarian (Nama, Kode CVX, Kode Kemenkes, Display, Target Penyakit, atau semua), dan kata kunci.

## E. Form Tambah / Edit (vertikal)
1. Nama Vaksin (wajib, maks. 255).
2. Kode CVX (opsional, maks. 50; dipakai sebagai CVX name).
3. Kode Kemenkes / KFA (opsional, maks. 50; kode produk KFA, K9).
4. Display (opsional, maks. 255).
5. System (opsional, URL `http://`/`https://`; default terisi `http://hl7.org/fhir/sid/cvx` dan tetap dapat diubah, K4).
6. Target Penyakit (opsional, teks bebas, maks. 255, K10).

Hanya Nama Vaksin yang wajib (K3). Form menampilkan keterangan bahwa Kode CVX, Kode KFA, Display, dan System disarankan diisi agar data imunisasi pasien dapat dikirim ke SATUSEHAT.

Edit:
- Sama dengan form tambah; data berstatus Deleted tetap dapat diedit (status tidak berubah karena edit).
- Mencatat `UpdateAt` (UTC) dan `UpdateBy`.
- Bila referensi sudah dipakai pada tabel `imunisasi`, form menampilkan peringatan (alert-warning) berisi jumlah pemakaiannya: mengganti Nama Vaksin akan ikut memperbarui nama vaksin pada riwayat imunisasi pasien tersebut (`ON UPDATE CASCADE`). Nama Vaksin tetap dapat diubah (K6).

## F. Validasi (server)
- CSRF; trim semua input; hanya Nama Vaksin yang wajib (K3); teks kosong disimpan sebagai NULL.
- Panjang sesuai kolom; System harus URL valid (`FILTER_VALIDATE_URL`, skema http/https).
- Kode CVX: hanya huruf, angka, titik, dan tanda hubung (contoh resmi: `19`, `08`, `198`).
- Kode Kemenkes (KFA, K9): hanya angka (dokumentasi SATUSEHAT menyebut format kode produk KFA `93xxxxxx`; awalan tidak dipaksakan).
- Duplikat (K5):
  - `nama_vaksin`: tidak boleh sama dengan data lain, **termasuk data Deleted** (wajib karena UNIQUE di database; perbandingan tidak membedakan huruf besar/kecil).
  - `kode_cvx` dan `kode_kemenkes` (bila diisi): tidak boleh sama dengan data lain sesuai spesifikasi.
  - Pesan menyebut data yang bentrok dan statusnya (Active/Deleted).
- Edit mengecualikan baris sendiri saat cek duplikat.

## G. Detail (izin `Detail Imunisasi Reference`)
- Informasi Referensi Imunisasi: Nama, Kode CVX, Kode Kemenkes (KFA), Display, System, Target Penyakit.
- Informasi Status: badge Active/Deleted dan jumlah pemakaian pada data imunisasi pasien.
- Metadata: dibuat dan diubah (waktu dalam zona waktu pengguna, nama akun).

## H. Hapus dan Pulihkan
- **Modal Hapus Soft:** preview informasi referensi + redaksi "Data yang anda hapus dengan mode ini dapat dikembalikan lagi." Proses: `status = 0`, `UpdateAt/UpdateBy` dicatat.
- **Modal Hapus Hard:** preview + redaksi "Data yang anda hapus dengan mode ini tidak dapat dikembalikan lagi." Proses: `DELETE`. Bila referensi sudah dipakai data imunisasi pasien, hapus hard ditolak dengan jumlah pemakaiannya (K7).
- **Pulihkan (K2):** konfirmasi lalu `status = 1`, `UpdateAt/UpdateBy` dicatat.

## I. Export Excel (izin `Export Imunisasi Reference`)
- Modal menampilkan "Jumlah Data" dan angka total baris (`<h3>`) di tengah, bukan form.
- Seluruh baris (Active dan Deleted) tanpa batas: No, ID, Nama Vaksin, Kode CVX, Kode Kemenkes, Display, System, Target Penyakit, Status, Dibuat Pada, Dibuat Oleh, Diubah Pada, Diubah Oleh; waktu dalam zona waktu pengguna; PhpSpreadsheet.

## J. Import Excel (izin `Import Imunisasi Reference`)
- Modal berisi tata cara import, tautan unduh `TemplateImunisasiReference.xlsx`, saran split bila data besar, dan dropzone (`.xlsx`/`.xls`, maks. 2 MB).
- Kolom template: No, Nama Vaksin, Kode CVX, Kode Kemenkes, Display, System, Target Penyakit. Data hasil import berstatus Active.
- Diproses baris per baris dengan validasi yang sama seperti form (termasuk duplikat terhadap database dan terhadap baris sebelumnya di file). Hasil tiap baris (berhasil/gagal + alasan) ditampilkan dalam area scroll.
- 5 baris contoh (K11), kode CVX dari tabel CVX CDC:

  | Nama Vaksin | Kode CVX | Display | System | Target Penyakit |
  |---|---|---|---|---|
  | BCG | 19 | Bacillus Calmette-Guerin vaccine | http://hl7.org/fhir/sid/cvx | Tuberculosis |
  | Hepatitis B | 08 | Hep B, adolescent or pediatric | http://hl7.org/fhir/sid/cvx | Hepatitis B |
  | Polio Tetes (bOPV) | 178 | OPV bivalent | http://hl7.org/fhir/sid/cvx | Poliomyelitis |
  | Polio Suntik (IPV) | 10 | IPV | http://hl7.org/fhir/sid/cvx | Poliomyelitis |
  | DPT-HB-Hib | 198 | DTP-hepB-Hib Pentavalent Non-US | http://hl7.org/fhir/sid/cvx | Difteri, Pertusis, Tetanus, Hepatitis B, Hib |

  Kode Kemenkes (KFA) dikosongkan pada contoh karena belum ada kode KFA vaksin resmi yang dibaca dari sumbernya; pengguna dapat mengisinya sendiri.

## K. Ringkasan Keputusan
| Kode | Keputusan | Diterapkan di |
|---|---|---|
| K1 | Hapus Soft dan Hapus Hard memakai izin yang sama, `Hapus Imunisasi Reference` | C, H |
| K2 | Data Deleted dikembalikan lewat opsi **Pulihkan** pada dropdown (izin `Edit Imunisasi Reference`) | C, D, H |
| K3 | Hanya Nama Vaksin yang wajib; field lain disarankan diisi untuk kebutuhan pengiriman Immunization | E, F |
| K4 | System default `http://hl7.org/fhir/sid/cvx`, tetap dapat diubah | E |
| K5 | `nama_vaksin`, `kode_cvx`, dan `kode_kemenkes` (bila diisi) tidak boleh duplikat, termasuk terhadap data Deleted | F |
| K6 | Nama Vaksin tetap dapat diubah walau sudah dipakai, dengan peringatan bahwa riwayat imunisasi pasien ikut diperbarui | E |
| K7 | Hapus Hard ditolak (tombol nonaktif, HTTP 409) bila referensi sudah dipakai; diarahkan ke Hapus Soft | H |
| K8 | (Untuk fitur Immunization) hanya referensi Active yang dapat dipilih; data lama tetap menampilkan referensi Deleted | — |
| K9 | `kode_kemenkes` = kode produk **KFA**; `kode_cvx` = CVX name dengan `system_vaksin` | E, F |
| K10 | Target Penyakit tetap teks bebas | E |
| K11 | Template memakai 5 baris contoh pada bagian J | J |
| K12 | Isi filter seperti bagian D | D |
| K13 | Salah tulis di spesifikasi dan deskripsi izin Export/Import pada `DB/service_feature.json` sudah diperbaiki | Spesifikasi |

## L. Tambahan Perubahan (sudah diterapkan)
- Input readonly/disabled (`.form-control[readonly]`, `.form-control:disabled`, `.form-select:disabled`, Select2 nonaktif) berlatar abu-abu (`--bs-secondary-bg-subtle`) dengan border dan teks abu-abu, berlaku global di `assets/css/main.css` (versi v=39).

## M. Catatan di Luar Fitur Ini
- Pada `DB/service_feature.json` kategori **Imunisasi** (fitur Rekam Medis → Immunization), izin `Hapus Imunisasi Reference`, `Export Imunisasi Reference`, dan `Import Imunisasi Reference` memakai **nama yang sama** dengan izin kategori Imunisasi Reference. Karena izin dicek berdasarkan nama, pengguna yang diberi izin hapus/export/import pada salah satu fitur otomatis mendapatkannya juga pada fitur lain. Deskripsi `Edit Imunisasi` juga menyebut "Imunisasi Reference". **Sudah teratasi:** `DB/service_feature.json` kategori Imunisasi kini memakai `Hapus/Export Imunisasi` dan deskripsi `Edit Imunisasi` sudah benar.

## Jawaban Atas Keputusan
- K1 : Kedua mode hapus menggunakan ijin akses yang sama yaitu `Hapus Imunisasi Reference`.
- K2 : Ya, saya setuju
- K3 : Hanya nama vaksin yang wajib, selebihnya untuk pengiriman data imunization nanti akan disarankan untuk melengkapi informasi vaksin jika diperlukan.
- K4 : Ya, tetap dapat diubah, itu hanya nilai default
- K5 : Ya, saya setuju
- K6 : Tetap dapat diubah dengan peringatan, hal ini berfungsi jika ada kesalahan penulisan nama vaksin di masa lalu dan jika ingin diubah akan memperbaiki record yang sudah ada sebelumnya akan sangat cepat dan praktis.
- K7 : Ya, saya setuju
- K8 : Ya, saya setuju 
- K9 : Kode kode_kemenkes yang dimaksud adalah KFA.
- K10 : Tetap text bebas.
- K11 : Ya saya setuju
- K12 : Ya, saya setuju
- K13 : Ya, saya salah tulus. tolong perbaiki

## Tambahan Perubahan
- Saya ingin agar form input yang readonly memiliki warna yang berbeda dengan form enable.
- Hal ini dapat membantu pengguna membedakan mana form yang editable dan yang tidak.
- Gunakan warna abu-abu yang sesuai.