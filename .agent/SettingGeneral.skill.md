# Setting General — Dokumentasi Fitur Pengaturan Umum

Dokumen ini menjelaskan arsitektur, alur proses, aturan bisnis, dan konvensi penulisan kode untuk fitur **Pengaturan Umum** (`_Page\SettingGeneral`). Disediakan agar agent coding dapat memahami dan menambahkan fitur baru dengan cepat dan konsisten, mengikuti pola yang sama dengan `.agent\Allergen.Skill.md`.

---

## 1. Ringkasan Fitur

Fitur Pengaturan Umum mengelola konfigurasi dasar aplikasi pada tabel `setting`, meliputi environment, base URL, profil fasilitas kesehatan, dua logo, dan status aktif. Setiap baris data merepresentasikan satu lingkungan dengan satu profil fasilitas.

- Environment (`setting_name`): `Development`, `Staging`, atau `Production`.
- Base URL (`base_url`): alamat aplikasi, harus memakai skema `http` atau `https`.
- Profil fasilitas: nama, alamat, kontak, email, kode fasilitas (opsional), dan nama pimpinan (opsional).
- Logo: `logo_square` (rasio 1:1, primary) dan `logo_horizontal` (rasio 16:9, secondary). Kolom hanya menyimpan nama file; file disimpan di `Storage/Img/logo`.
- Status (`status`): `1` aktif, `0` tidak aktif. Hanya satu data yang boleh aktif pada satu waktu.

Fitur yang tersedia: filter, paging, detail, tambah, edit, dan hapus.

---

## 2. Struktur Direktori

```
_Page/SettingGeneral/
├── SettingGeneral.php          # Halaman utama: izin, CSRF, header, tabel, dan footer
├── Common.php                  # Helper, validasi upload logo, dan sanitasi SVG
├── ModalSettingGeneral.php     # Semua modal: Filter, Form (tambah/edit), Detail, Hapus
├── TabelSettingGeneral.php     # Respons HTML baris tabel + metadata paging
├── DetailSettingGeneral.php    # JSON satu record untuk detail, edit, dan konfirmasi hapus
├── ProsesSimpan.php            # INSERT/UPDATE, unggah logo, transaksi, dan aturan satu aktif
├── ProsesHapus.php             # DELETE dan pembersihan logo
└── SettingGeneral.js           # JavaScript interaktif (jQuery)
```

---

## 3. Routing

### 3.1 `_partial\RoutingPage.php` — Halaman Utama

File ini memuat halaman utama berdasarkan parameter `?Page=`:

```php
'SettingGeneral' => '_Page/SettingGeneral/SettingGeneral.php',
```

Alur:
1. Baca `$_GET['Page']`.
2. Jika `SettingGeneral`, include `_Page/SettingGeneral/SettingGeneral.php`.
3. Jika tidak dikenal, include `_Page/Error/PageNotFound.php`.

`SettingGeneral.php` memeriksa izin fitur `Pengaturan Umum` melalui `GetStatusAccess($Conn, $SessionIdAkses, 'Pengaturan Umum')`. Bila tidak berizin, halaman `_Page/Error/NoAccess.php` dimuat. Untuk pengunjung berizin, token CSRF disimpan di `$_SESSION['csrf_setting_general']` bila belum ada.

### 3.2 `_partial\RoutingJs.php` — JavaScript per Halaman

```php
'SettingGeneral' => '_Page/SettingGeneral/SettingGeneral.js',
```

Cara kerja: mendeteksi halaman aktif dari `$_GET['Page']` atau variabel `$Page`, lalu memuat `SettingGeneral.js`. Cache-busting hanya aktif pada `APP_ENV=development`.

### 3.3 `_partial\Modal.php` — Modal HTML per Halaman

```php
'SettingGeneral' => '_Page/SettingGeneral/ModalSettingGeneral.php',
```

Semua modal fitur dimuat melalui file ini agar tersedia saat JavaScript menginisialisasi evento.

---

## 4. Alur Proses (Workflow)

### 4.1 Tampilan Daftar Pengaturan

1. `SettingGeneral.php` memuat halaman dengan tabel kosong di `#tabel_setting_general`.
2. `SettingGeneral.js` memanggil `loadSettings()` saat `$(document).ready`.
3. JavaScript mengirim AJAX POST ke `_Page/SettingGeneral/TabelSettingGeneral.php` dengan data form filter yang terseri (`keyword`, `setting_name`, `status`, `limit`, `page_filter`).
4. `TabelSettingGeneral.php` memvalidasi parameter, membangun `WHERE` dinamis, menghitung total, membatasi halaman, lalu mengembalikan baris HTML.
5. Baris pertama respons membawa atribut `data-page-count` dan `data-current-page`; baris selain itu tidak membawa atribut tersebut.
6. JavaScript memisahkan baris, memasukkan ke `#tabel_setting_general`, memperbarui `#setting_page_info` dengan format `currentPage / pageCount`, dan mengatur estado tombol `#setting_previous_page` serta `#setting_next_page`.
7. Bila data kosong, respons berisi satu baris "Data pengaturan tidak ditemukan." yang juga membawa metadata halaman.
8. Bila terjadi error, tabel menampilkan "Data pengaturan gagal dimuat." dan efek `blur-loading` dilepas.

### 4.2 Filter Data

1. User klik tombol Filter, sehingga `#ModalFilterSetting` terbuka.
2. Form filter memuat kata kunci, environment, status, dan jumlah data per halaman.
3. Klik "Tampilkan" mengirim submit `#FormFilterSetting`.
4. JavaScript membatalkan submit default, mengatur `#setting_page_filter` ke `1`, menyembunyikan modal, lalu memanggil `loadSettings()`.
5. Server menerima filter sebagai berikut:
   - `keyword` dicocokkan parsedyal dengan `hospital_name`, `hospital_address`, `hospital_contact`, `hospital_email`, dan `base_url` memakai `LIKE %keyword%`.
   - `setting_name` hanya diterima bila sama persis dengan `Development`, `Staging`, atau `Production`.
   - `status` hanya diterima bila `0` atau `1`.
   - `limit` hanya boleh `5`, `10`, `25`, `50`, atau `100`; nilai lain default `10`.
   - `page_filter` divalidasi sebagai integer dan dijeda minimal `1`; bila lebih besar dari jumlah halaman, halaman dijeda ke `pageCount`.

### 4.3 Detail Pengaturan

1. User klik tombol "Detail" pada dropdown baris, berupa `.setting-detail` dengan atribut `data-id`.
2. JavaScript mengosongkan `#setting_detail_body`, menulis "Memuat data...", lalu membuka `#ModalDetailSetting`.
3. JavaScript mengirim AJAX POST ke `_Page/SettingGeneral/DetailSettingGeneral.php` dengan `id_setting` dan `csrf_token`.
4. Server memeriksa izin fitur, memvalidasi ID sebagai integer minimal 1, mengambil satu baris lewat `settingGeneralGetRecord()`, lalu mengembalikan JSON berisi hanya kolom yang ditampilkan: `id_setting`, `setting_name`, `base_url`, `hospital_name`, `hospital_address`, `hospital_contact`, `hospital_email`, `hospital_code`, `hospital_manager`, `logo_horizontal`, `logo_square`, dan `status`.
5. Nama logo diambil dengan `basename()` agar tidak ada path yang menyusup.
6. JavaScript membangun baris label dan nilai dengan `.text()` sehingga isi database tidak diperlakukan sebagai HTML, serta menambahkan `<img>` bila logo ada.

### 4.4 Tambah dan Edit

1. Klik "Tambah" memanggil `resetSettingForm()`, mengubah judul modal menjadi "Tambah Setting", dan membuka `#ModalFormSetting`.
2. Klik "Edit" memanggil `resetSettingForm()`, mengubah judul menjadi "Edit Setting", menonaktifkan tombol simpan, membuka modal, lalu mengirim AJAX ke `DetailSettingGeneral.php`.
3. Jika data berhasil diambil, JavaScript mengisi `id_setting`, environment, status, base URL, seluruh field fasilitas, serta menampilkan pratinjau logo dan opsi "Hapus logo" bila logo sebelumnya ada.
4. Simpan mengirim AJAX multipart ke `_Page/SettingGeneral/ProsesSimpan.php` menggunakan `FormData`, dengan `processData: false` dan `contentType: false`.
5. `ProsesSimpan.php` memeriksa izin dan CSRF, memvalidasi semua field, mengunggah logo, lalu menjalankan transaksi.
6. Transaksi mencakup kunci baris tabel `setting` dengan `SELECT id_setting FROM setting ORDER BY id_setting FOR UPDATE`, penonaktifan semua data aktif bila yang disimpan aktif, lalu `INSERT` atau `UPDATE`.
7. Setelah commit, file logo lama yang berubah dibersihkan bila tidak lagi dipakai oleh data setting lain.
8. Bila berhasil, JavaScript menutup modal, memuat ulang tabel, dan menampilkan toast "Pengaturan berhasil disimpan.".
9. Bila gagal, pesan bahasa Inggris dari server ditampilkan di `#setting_form_error` dan modal tetap terbuka.

### 4.5 Hapus

1. Klik "Hapus" pada dropdown baris, berupa `.setting-delete` dengan `data-id`.
2. JavaScript menyimpan ID, mengosongkan badan konfirmasi, menonaktifkan tombol hapus, lalu membuka `#ModalHapusSetting`.
3. JavaScript mengambil detail lewat `DetailSettingGeneral.php` dan menampilkan ringkasan: ID, environment, base URL, nama fasilitas, alamat, kontak, email, kode, pimpinan, dan status. Logo tidak dimuat pada modal ini.
4. Redaksi konfirmasi berbunyi "Data yang sudah Dihapus Tidak Bisa Dikembalikan Lagi. Apakah Anda Yakin Akan Menghapus Data Ini?".
5. Submit `#FormHapusSetting` mengirim AJAX ke `_Page/SettingGeneral/ProsesHapus.php`.
6. Server memeriksa izin dan CSRF, memvalidasi ID, mengambil record, menjalankan `DELETE`, dan memastikan tepat satu baris terpengaruh.
7. Setelah delete, logo yang tidak terpakai dibersihkan.
8. Bila berhasil, JavaScript menutup modal, memuat ulang tabel, dan menampilkan toast "Pengaturan berhasil dihapus.".
9. Bila gagal, pesan ditampilkan di `#setting_delete_error`.

### 4.6 Logo, Pratinjau, dan Hapus Logo

1. Input file sebenarnya bersembunyi dengan class `d-none setting-logo-input`; area pengguna adalah `.dropzone-setting` dengan id `#dropzoneLogoSquare` dan `#dropzoneLogoHorizontal`.
2. Klik dropzone membuka dialog file melalui `input.click()`.
3. `dragover` menambahkan kelas `drag-over`; `dragleave` mencabutnya; `drop` membatalkan perilaku default, memakai `DataTransfer` untuk memasukan file ke input, lalu mengirim event `change`.
4. Saat input berubah, JavaScript memeriksa batas 2 MB di sisi browser, membuat object URL, menampilkan pratinjau, dan memperbarui teks dropzone dengan nama file.
5. Bila file lebih dari 2 MB, input dikosongkan, teks dropzone dikembalikan, dan pesan error ditampilkan.
6. Centang `#remove_logo_square` atau `#remove_logo_horizontal` menonaktifkan input dan dropzone yang bersangkutan.
7. Saat modal ditutup atau form direset, semua object URL dicabut dengan `URL.revokeObjectURL()` dan atribut `src` dikosongkan.

### 4.7 Paginasi

1. Tombol `#setting_previous_page` dan `#setting_next_page` mengubah nilai `#setting_page_filter` lalu memanggil `loadSettings()`.
2. Tombol sebelumnya dinonaktifkan bila halaman saat ini adalah halaman pertama; tombol berikutnya dinonaktifkan bila halaman saat ini adalah halaman terakhir atau tidak valid.
3. Filter selalu mengatur halaman kembali ke 1.

---

## 5. Helper Shared (`Common.php`)

Semua file PHP di `_Page\SettingGeneral\` memanggil `require_once __DIR__ . '/Common.php'`. File ini juga memulai output buffering bila belum ada, lalu memuat `_Config/Connection.php`, `_Config/Session.php`, dan `_Config/Helper.php`.

| Fungsi | Deskripsi |
|--------|-----------|
| `settingGeneralEscape($value)` | `htmlspecialchars` dengan flag `ENT_QUOTES \| ENT_SUBSTITUTE` dan charset UTF-8 untuk output aman. |
| `settingGeneralHasAccess()` | Mengecek `$SessionIdAkses` tidak kosong dan `GetStatusAccess($Conn, $SessionIdAkses, 'Pengaturan Umum')`. |
| `settingGeneralJson($payload)` | Membersihkan buffer, mengirim header JSON, `Cache-Control: no-store`, `X-Content-Type-Options: nosniff`, lalu `json_encode` dengan flag Unicode dan slash tanpa escape, serta `exit`. |
| `settingGeneralRequireAccess()` | Menghentikan proses dengan JSON error "Access denied." bila tidak berizin. |
| `settingGeneralRequireCsrf()` | Membandingkan `$_POST['csrf_token']` dengan token sesi menggunakan `hash_equals`; bila tidak cocok, mengirim pesan "The request token is invalid. Reload the page and try again.". |
| `settingGeneralGetRecord($id)` | Query prepared `SELECT * FROM setting WHERE id_setting = :id LIMIT 1` dan mengembalikan baris atau `null`. |
| `settingGeneralUploadLogo($field)` | Memproses unggahan logo: memvalidasi error upload, ukuran maksimal 2 MB, ekstensi, MIME sebagai bukti isi file, menyanitasi SVG, menulis ke `Storage/Img/logo`, lalu mengembalikan nama file acak. |
| `settingGeneralSanitizeSvg($contents)` | Menolak SVG yang memuat `DOCTYPE` atau `ENTITY`, memparse dengan `DOMDocument` tanpa eksternal dan tanpa substitusi entitas, membatasi elemen dan atribut, serta menghapus nilai berbahaya seperti `javascript:`, `data:`, `http:`, dan `url(...)` eksternal. |
| `settingGeneralRemoveLogo($filename)` | Menghapus file logo setelah memastikan nama benar dan bukan `Default.png` atau `Default-Landscape.png`. |
| `settingGeneralCleanupIfUnused($filename)` | Menghitung pemakaian nama file pada `logo_horizontal` dan `logo_square`, lalu menghapus file bila tidak ada pemakaian. |

`SettingGeneralValidationException` adalah kelas `RuntimeException` milik fitur untuk membawa pesan validasi bahasa Inggris.

Aturan unggah logo:
- Ekstensi yang diterima: `jpg`, `jpeg`, `png`, `gif`, `bmp`, `webp`, `svg`.
- MIME yang diterima disamakan per ekstensi; SVG mengizinkan `image/svg+xml`, `application/xml`, dan `text/xml`.
- Ukuran maksimal 2 MB per file.
- SVG disanitasi sebelum disimpan; format lain disimpan langsung dengan `move_uploaded_file`.
- Nama file hasil: 32 karakter hex acak dari `random_bytes(16)` ditambah ekstensi rendah huruf.
- Direktori `Storage/Img/logo` harus ada dan bisa ditulis.

Izin akses yang digunakan satu saja: `Pengaturan Umum`, berlaku untuk daftar, detail, simpan, dan hapus.

---

## 6. Aturan Bisnis & Validasi

### 6.1 Environment dan Status

- `setting_name` hanya boleh `Development`, `Staging`, atau `Production`, mengikuti `ENUM` pada skema.
- `status` hanya boleh `0` atau `1`.
- Bila data yang disimpan berstatus aktif, seluruh baris dengan status `1` ditonaktifkan lebih dahulu dalam transaksi yang sama, sehingga pada akhir proses hanya satu data aktif.
- Kunci `SELECT ... FOR UPDATE` atas seluruh baris `setting` dipakai agar perubahan status tidak berjalan bergantian secara tidak teratur.

### 6.2 Validasi Input (`ProsesSimpan.php`)

- `id_setting` boleh kosong untuk create; bila diisi, harus integer minimal 1.
- `setting_name` wajib valid dan maksimal 20 karakter.
- `status` wajib `0` atau `1`.
- `base_url` wajib, harus URL valid dengan skema `http` atau `https`, dan maksimal 255 karakter.
- `hospital_name`, `hospital_address`, `hospital_contact`, dan `hospital_email` wajib, maksimal 255 karakter; email juga divalidasi dengan `FILTER_VALIDATE_EMAIL`.
- `hospital_code` dan `hospital_manager` opsional, maksimal 255 karakter; nilai kosong disimpan sebagai `NULL`.
- Panjang field dihitung dengan `mb_strlen` dalam UTF-8.
- Bila validasi gagal, respons berupa JSON error dengan pesan bahasa Inggris dan tidak ada data yang ditulis.

### 6.3 Logo dan Penggantian

- File baru mengambil prioritas atas checkbox hapus: bila ada unggahan berhasil, nilai file baru dipakai dan flag hapus diabaikan.
- Bila tidak ada file baru dan flag hapus aktif, nilai logo dijadikan `NULL`.
- Bila tidak ada file baru dan flag hapus tidak aktif, nilai logo lama dipertahankan.
- File logo yang diganti dihapus setelah proses commit, dan hanya bila tidak dipakai lagi oleh baris data setting lain.
- Bila unggahan gagal, file sementara yang sudah terisi dibersihkan dan respons berupa error.

### 6.4 Hapus Data

- Data dihapus permanen tanpa mekanisme pemulihan.
- Tidak ada constraint foreign key yang menghalangi penghapusan pada tabel `setting`.
- Logo yang terhubung dibersihkan bila tidak dipakai lagi oleh baris data setting lain.

### 6.5 Zona Waktu

- Tabel `setting` tidak memiliki kolom waktu seperti `createdAt` atau `updatedAt`.
- Karena itu fitur ini tidak melakukan konversi zona waktu dan tidak menyimpan nilai UTC untuk baris data.
- Aturan zona waktu pada `.agentrules` masih berlaku bagi modul lain yang menyimpan waktu.

### 6.6 Keamanan

- Selalu ada pemeriksaan izin fitur `Pengaturan Umum` di sisi server, bukan hanya di JavaScript.
- Simpan dan hapus memeriksa token CSRF; permintaan detail hanya memeriksa izin.
- Seluruh query memakai prepared statement PDO.
- Nilai yang ditampilkan di HTML di-escape; detail dan konfirmasi dibangun sebagai teks DOM, bukan HTML dari database.
- Nama logo diambil dengan `basename()` dan divalidasi pola sebelum dihapus.
- Unggahan logo memvalidasi ekstensi, MIME isi file, ukuran, dan sanitasi SVG.
- Respon proses tidak mencantumkan kredensial atau token ke dalam payload.

---

## 7. Konvensi Tampilan (UI)

### 7.1 Modal

Semua modal memakai Bootstrap 5 dengan class `modal fade`, `modal-dialog`, dan `modal-content`, serta `data-bs-backdrop="static"` agar klik di luar tidak menutup.

- Filter: `modal-md`.
- Form tambah/edit: `modal-xl modal-dialog-scrollable`.
- Detail: `modal-lg modal-dialog-scrollable`.
- Hapus: `modal-md`.

Footer memakai tombol `btn-simpan` untuk proses dan `btn-batal` untuk batal atau tutup; modal hapus memakai `btn-danger` pada tombol konfirmasi.

### 7.2 Form

- Environment dan status memakai `select.form-select`; environment wajib dengan tanda `<span class="text-danger">*</span>`.
- Base URL memakai `input.type=url` dengan `maxlength="255"` dan placeholder contoh.
- Nama, alamat, kontak, dan email fasilitas wajib; kode dan pimpinan bersifat opsional tanpa tanda bintang.
- Alamat memakai `textarea` dengan `rows="2"` dan `maxlength="255"`.
- Setiap label memakai `for` yang sama dengan `id` field, dan class `form-label`.
- Pesan batas dan penjelasan disimpan pada `small.form-text.text-muted`.
- Error formulir ditampilkan di `#setting_form_error` dengan `alert alert-danger` dan kelas `d-none` saat kosong.

### 7.3 Dropzone Logo

- Input file disembunyikan dengan `class="d-none setting-logo-input"`.
- Dropzone memakai class `dropzone-setting`, id `#dropzoneLogoSquare` dan `#dropzoneLogoHorizontal`, atribut `data-input` yang menunjuk nama field, serta `aria-describedby` ke teks bantuan.
- Ikon `bi bi-cloud-upload`, teks di `#dropzoneLogoSquareText` dan `#dropzoneLogoHorizontalText`.
- Teks bantuan mencantumkan format dan maksimal 2 MB.
- Pratinjau memakai `img.setting-logo-preview` dalam wrapper `#preview_square_wrap` dan `#preview_horizontal_wrap`.
- Opsi hapus logo berupa checkbox `#remove_logo_square` dan `#remove_logo_horizontal` di dalam wrapper yang awalnya `d-none`.

### 7.4 Tabel Data

Card memakai kelas `card app-card allergen-card` dengan header `.app-card-header` dan `h2.card-title.app-card-title`, body `.app-card-body`, lalu `.table-responsive.app-table-wrap` dan `table.table.table-hover.table-sm`.

Kolom: No, Environment, Nama Fasilitas, Base URL, Status, dan Opsi. Status ditampilkan sebagai badge `text-bg-success` untuk aktif dan `text-bg-secondary` untuk tidak aktif. Kolom Opsi berisi dropdown tiga titik dengan item Detail, Edit, dan Hapus; item hapus memakai teks `text-danger`.

Footer memakai `#setting_page_info` dan tombol `#setting_previous_page` serta `#setting_next_page` dengan ikon chevron.

### 7.5 Notifikasi

- Sukses menggunakan toast halaman utama: `#toastSuccess` dan `#toastMessage`, ditampilkan selama 2,5 detik.
- Error formulir ditampilkan di dalam modal pada `#setting_form_error`.
- Error proses hapus ditampilkan pada `#setting_delete_error`.

---

## 8. JavaScript Event (`SettingGeneral.js`)

Struktur file: satu fungsi `$(function () { ... })`, tanpa IIFE. Fungsi bantu meliputi `showSuccessToast`, `loadSettings`, `resetSettingForm`, `appendDetail`, dan `appendDetailLogo`.

| Event | Selektor | Target | Aksi |
|-------|---------|--------|------|
| `ready` | — | — | Memanggil `loadSettings()` |
| `click` | `[data-bs-target="#ModalFormSetting"]` | Tombol tambah | Mereset form dan membuka modal |
| `hidden.bs.modal` | `#ModalFormSetting` | Modal form | Mereset form setelah modal ditutup |
| `change` | `.setting-logo-input` | Input logo | Memeriksa 2 MB, membuat pratinjau, dan memperbarui teks dropzone |
| `click` | `.dropzone-setting` | Dropzone logo | Membuka dialog file |
| `dragover` / `dragleave` / `drop` | `.dropzone-setting` | Dropzone logo | Menandai area, memasukan file lewat `DataTransfer`, dan memicu `change` |
| `change` | `#remove_logo_square`, `#remove_logo_horizontal` | Centang hapus logo | Menonaktifkan input dan dropzone terkait |
| `submit` | `#FormSettingGeneral` | Form simpan | AJAX multipart ke `ProsesSimpan.php`, menutup modal, memuat ulang tabel, dan menampilkan toast |
| `click` | `.setting-detail` | Baris tabel | AJAX ke `DetailSettingGeneral.php` dan merender modal detail |
| `click` | `.setting-edit` | Baris tabel | Mereset form, memuat data, mengisi field, dan menampilkan pratinjau logo |
| `click` | `.setting-delete` | Baris tabel | Memuat ringkasan data ke modal hapus dan mengaktifkan tombol konfirmasi |
| `submit` | `#FormHapusSetting` | Form hapus | AJAX ke `ProsesHapus.php`, menutup modal, memuat ulang tabel, dan menampilkan toast |
| `submit` | `#FormFilterSetting` | Form filter | Mengatur halaman ke 1, menyembunyikan modal, dan memuat ulang tabel |
| `click` | `#setting_previous_page`, `#setting_next_page` | Paginasi | Mengubah `#setting_page_filter` dan memuat ulang tabel |
| `show.bs.dropdown` / `hidden.bs.dropdown` | `.setting-table-wrap .dropdown` | Menu opsi | Memindahkan menu ke `<body>` saat terbuka dan mengembalikannya saat ditutup |

Perilaku tambahan:
- `loadSettings()` menambahkan kelas `blur-loading` saat request, memecahkan HTML respons, membaca metadata dari baris pertama, dan memulihkan state tombol paginasi.
- `resetSettingForm()` mereset form, mengosongkan ID, mengubah judul kembali ke "Tambah Setting", membatalkan pratinjau logo, memulihkan teks dropzone, dan memulihkan label tombol simpan.
- `appendDetail()` selalu memakai `.text()` sehingga nilai database tidak mengeksekusi HTML.
- `appendDetailLogo()` membangun gambar dari nama file dengan `encodeURIComponent()` dan menampilkan "-" bila logo kosong.
- Setiap request berhasil menonaktifkan tombol proses; bila gagal, tombol diaktifkan kembali dan pesan ditampilkan di alamat yang sesuai.

---

## 9. Contoh Penambahan Fitur Baru

Jika ingin menambah fitur, misalnya "Unduh ringkasan pengaturan":

1. **Buat file PHP** di `_Page\SettingGeneral\ProsesUnduh.php`:
   - `require_once 'Common.php';`
   - Panggil `settingGeneralRequireAccess()`.
   - Untuk operasi yang mengubah data, panggil `settingGeneralRequireCsrf()`.
   - Validasi input, jalankan proses, dan kirim respons memakai `settingGeneralJson()`.

2. **Tambahkan modal** di `ModalSettingGeneral.php`:
   - Modal baru dengan id seperti `#ModalUnduh`.
   - Form dengan id unik, misalnya `#FormUnduh`, dan hidden `csrf_token` bila prosesnya menulis data.

3. **Tambahkan event JavaScript** di `SettingGeneral.js`:
   - `$(document).on('click', '.modal_unduh', function () { ... });` untuk tombol pada baris.
   - `$(document).on('submit', '#FormUnduh', function (event) { event.preventDefault(); ... });` untuk proses.
   - Nonaktifkan tombol selama request, aktifkan kembali di `complete`, dan tampilkan hasil di alert yang ada.

4. **Tambahkan tombol pada `TabelSettingGeneral.php`** dengan class `.modal_unduh` dan atribut `data-id` bila perlu identitas data.

5. **Jika perlu halaman terpisah**, tambahkan entri di `RoutingPage.php`, `RoutingJs.php`, dan `Modal.php`, lalu sesuaikan parameter `?Page=`.

Penambahan file baru tetap memerlukan izin developer sesuai aturan pada `.agentrules`.

---

## 10. Aturan Penulisan Kode (dari `.agentrules`)

| Aturan | Implementasi |
|--------|-------------|
| Comment-Based Sectioning | Setiap blok diberi komentar `// ---------- Nama Bagian ----------` dalam Bahasa Indonesia. |
| Indentation | 4 spasi untuk PHP dan 2 spasi untuk JavaScript, konsisten dan rapi. |
| Alur Prosedural | Akses → Validasi → Proses Database → Response. |
| Helper | Gunakan fungsi `settingGeneral*` di `Common.php`, bukan logika berulang. |
| Komentar | Bahasa Indonesia. |
| Response API | Bahasa Inggris untuk pesan dan status JSON. |
| Tanpa Inline JS | Semua JavaScript berada di `SettingGeneral.js`; tidak ada `<script>` inline di PHP atau HTML. |
| Output HTML | Short echo `<?=` pada modal, dengan escape melalui `settingGeneralEscape()`. |
| Tanggal | Tidak ada kolom waktu pada tabel `setting`; aturan UTC hanya berlaku bagi modul lain. |

---

## 11. Catatan Penting

- Halaman memakai class `card app-card allergen-card` dan `setting-table-wrap`; nama `allergen` merupakan warisan dari halaman acuan dan dapat disesuaikan menjadi `setting-card` bila diperlukan.
- Tidak ada `ProsesUpload`, `ProsesExport`, `FormDetail`, `FormEdit`, atau `FormHapus` di fitur ini. Form tambah/edit dan hapus berada langsung di `ModalSettingGeneral.php`, sementara data dinamis diambil dari `DetailSettingGeneral.php`.
- Tabel `setting` tidak memiliki kolom waktu, sehingga tidak ada konversi zona waktu dan tidak ada penulisan timestamp UTC.
- Modal detail menampilkan logo, sedangkan modal konfirmasi hapus hanya menampilkan ringkasan teks sesuai keterangan di README.
- Nama izin akses berbahasa Indonesia, `Pengaturan Umum`, berbeda gaya dengan gaya `List Allergen` pada fitur alergen.
- Token CSRF disimpan per sesi dan dibagikan oleh form filter, form simpan, dan form hapus.
- SVG ditolak bila memuat `DOCTYPE` atau `ENTITY`; elemen dan atribut di luar daftar izin dibersihkan, termasuk nilai yang memuat `javascript:`, `data:`, `http:`, atau `url(...)` eksternal.
- Logo `Default.png` dan `Default-Landscape.png` tidak pernah dihapus oleh helper.
- Tidak ada pemeriksaan duplikat environment di level aplikasi; skema tidak mencantumkan kendali unik pada `setting_name`, sehingga pengguna dapat membuat baris lingkungan yang sama bila perlu.
- Error ditangkap dengan `Throwable`, dicatat melalui `error_log()` dengan prefix fitur, dan pengguna menerima pesan umum yang tidak membocorkan detail internal.
