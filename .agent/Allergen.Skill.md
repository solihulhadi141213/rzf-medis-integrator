# Allergen Skill — Dokumentasi Fitur Referensi Alergen

Dokumen ini menjelaskan arsitektur, alur proses, aturan bisnis, dan konvensi penulisan kode untuk fitur **Referensi Alergen** (`_Page\Allergen`). Disediakan agar agent coding dapat memahami dan menambahkan fitur baru dengan cepat dan konsisten.

---

## 1. Ringkasan Fitur

Fitur Referensi Alergen mengelola daftar referensi alergen yang digunakan dalam riwayat alergi pasien. Setiap alergen memiliki:
- Kategori (Makanan, Obat, Lingkungan, Biologis)
- Nama alergen
- Code (kode alergen)
- Display (deskripsi tampilan)
- System (referensi sistem, default `http://snomed.info/sct`)
- Waktu dibuat dan diperbarui (UTC di database, dikonversi ke zona waktu user saat ditampilkan)

---

## 2. Struktur Direktori

```
_Page/Allergen/
├── Allergen.php          # Halaman utama (wrapper)
├── Common.php            # Helper shared (escape, akses, JSON, input, getRecord)
├── ModalAllergen.php     # Semua modal HTML (Filter, Tambah, Detail, Edit, Hapus, Upload, Download)
├── Allergen.js           # JavaScript interaktif (jQuery)
├── FormDetail.php        # HTML detail data (dipanggil via AJAX)
├── FormEdit.php          # HTML form edit (dipanggil via AJAX)
├── FormFilter.php        # HTML input filter dinamis (dipanggil via AJAX)
├── FormHapus.php         # HTML konfirmasi hapus + detail data (dipanggil via AJAX)
├── ProsesTambah.php      # Proses INSERT (AJAX JSON)
├── ProsesEdit.php        # Proses UPDATE (AJAX JSON)
├── ProsesHapus.php       # Proses DELETE (AJAX JSON)
├── ProsesUpload.php      # Proses impor Excel (AJAX JSON)
└── ProsesExport.php      # Proses ekspor Excel (GET, download file)

---

## 3. Routing

### 3.1 `_partial\RoutingPage.php` — Halaman Utama

File ini memuat halaman utama berdasarkan parameter `?Page=Allergen`:

```php
'Allergen' => '_Page/Allergen/Allergen.php',
```

Alur:
1. Baca `$_GET['Page']`
2. Jika `Allergen`, include `_Page/Allergen/Allergen.php`
3. Jika tidak dikenal, include `_Page/Error/PageNotFound.php`

### 3.2 `_partial\RoutingJs.php` — JavaScript per Halaman

File ini memuat file JS khusus halaman yang aktif:

```php
'Allergen' => '_Page/Allergen/Allergen.js',
```

Cara kerja:
- Deteksi `$activePage` dari `$_GET['Page']` atau variabel `$Page`
- Jika cocok, output `<script src="_Page/Allergen/Allergen.js?v=..."></script>`
- Cache-busting aktif hanya di `APP_ENV=development`

### 3.3 `_partial\Modal.php` — Modal HTML per Halaman

File ini memuat semua modal untuk halaman yang aktif:

```php
'Allergen' => '_Page/Allergen/ModalAllergen.php',
```


---

## 4. Alur Proses (Workflow)

### 4.1 Tampilan Daftar Alergen (Tabel)

1. Halaman `Allergen.php` dimuat, menampilkan tabel kosong
2. `Allergen.js` memanggil `TabelAlergen()` saat `$(document).ready()`
3. AJAX POST ke `_Page/Allergen/TabelReferensiAlergen.php` dengan parameter filter (seri dari `#ProsesFilter`)
4. Respons HTML berisi baris tabel + metadata pagination (`data-page-count`, `data-current-page`)
5. JavaScript menyisipkan baris ke `#tabel_alergen`, mengupdate pagination, dan menampilkan `currentPage / pageCount`

### 4.2 Filter Data

1. User klik tombol filter → modal `#ModalFilter` terbuka
2. Pilih `keyword_by` → `change` event memanggil `FormFilter.php` via AJAX untuk mengganti input kata kunci (select untuk kategori, text untuk yang lain)
3. Klik "Tampilkan" → `#ProsesFilter` submit → reset halaman ke 1, sembunyi modal, panggil `TabelAlergen()`

### 4.3 Detail Data

1. User klik tombol `.modal_detail` pada baris tabel
2. JavaScript ambil `data-id` dan `data-kategori`
3. Tampilkan `#ModalDetail`, isi `#FormDetail` dengan "Loading..."
4. AJAX POST ke `FormDetail.php` dengan `{id_alergi_alergen: id}`
5. `FormDetail.php`:
   - Cek akses `List Allergen`
   - Validasi ID integer
   - Ambil data via `allergenGetRecord()`
   - Konversi `createAt`/`updateAt` dari UTC ke zona waktu user (`$_SESSION['SessionUserTimezone']`)
   - Output HTML baris detail (label + nilai)
6. JavaScript sisipkan HTML ke `#FormDetail`

### 4.4 Tambah Data

1. User klik tombol Tambah → modal `#ModalTambah` terbuka, autofocus pada `#kategori_alergen`
2. Isi form → klik "Simpan"
3. `#ProsesTambah` submit → `FormData` dikirim via AJAX ke `ProsesTambah.php`
4. `ProsesTambah.php`:
   - Cek akses `Create Allergen`
   - Validasi kategori dan nama wajib diisi
   - Cek duplikasi (kategori + nama)
   - INSERT ke tabel `allergen`
   - Respons JSON `{status: 'success'|'error', message: '...'}`
5. Jika sukses: reset form, tutup modal, tampilkan toast, refresh tabel

### 4.5 Edit Data

1. User klik `.modal_edit` → ambil `data-id`
2. Tampilkan `#ModalEdit`, isi `#FormEdit` dengan "Loading..."
3. AJAX POST ke `FormEdit.php` dengan ID
4. `FormEdit.php` output HTML form input yang sudah diisi data saat ini
5. User ubah data → klik "Simpan"
6. `#ProsesEdit` submit → AJAX ke `ProsesEdit.php`
7. `ProsesEdit.php`:
   - Cek akses `Update Allergen`
   - Validasi ID, kategori, nama
   - Cek duplikasi (kecuali ID yang diedit)
   - UPDATE dengan `updateAt` dan `updateBy`
   - Respons JSON

---

## 5. Helper Shared (`Common.php`)

Semua file PHP di `_Page\Allergen\` memanggil `require_once __DIR__ . '/Common.php'`.

| Fungsi | Deskripsi |
|--------|-----------|
| `allergenEscape($value)` | `htmlspecialchars` untuk output XSS-safe |
| `allergenHasAccess($feature)` | Cek akses fitur via `GetStatusAccess($Conn, $SessionIdAkses, $feature)` |
| `allergenJson($payload)` | Output JSON, `ob_clean()`, header `application/json`, `exit` |
| `allergenInput($key)` | Ambil `$_POST[$key]`, trim, cast ke string |
| `allergenGetRecord($id)` | Ambil 1 baris dari `allergen` berdasarkan `AllergenId` |

Fitur akses yang digunakan:
- `List Allergen` — detail, filter, export
- `Create Allergen` — tambah, upload
- `Update Allergen` — edit
- `Delete Allergen` — hapus

### 4.6 Hapus Data

1. User klik `.modal_hapus` → ambil `data-id`
2. Tampilkan `#ModalHapus`, isi `#FormHapus` dengan "Loading..."
3. AJAX POST ke `FormHapus.php` dengan ID
4. `FormHapus.php` output HTML konfirmasi + detail lengkap data yang akan dihapus
5. User klik "Hapus Referensi" → `#ProsesHapus` submit → AJAX ke `ProsesHapus.php`
6. `ProsesHapus.php`:
   - Cek akses `Delete Allergen`
   - Validasi ID
   - DELETE dari tabel `allergen`
   - Jika PDOException code `23000` (foreign key) → pesan "sudah digunakan pada riwayat pasien"
   - Respons JSON

### 4.7 Upload / Impor Excel

1. User buka `#ModalUpload`, seret/klik file Excel ke dropzone

---

## 6. Aturan Bisnis & Validasi

### 6.1 Kategori yang Diizinkan
```php
['Food', 'Medication', 'Environment', 'Biologic']
```
Label tampilan: Makanan, Obat, Lingkungan, Biologis.

### 6.2 Validasi Input (Tambah & Edit)
- Kategori wajib ada dalam daftar di atas
- Nama alergen wajib diisi, maksimal 255 karakter
- Code maksimal 20 karakter
- Display maksimal 255 karakter
- Duplikasi dicek pada kombinasi `allergenCategory + allergenName`

### 6.3 Zona Waktu
- Database menyimpan waktu dalam **UTC** (`gmdate('Y-m-d H:i:s')`)
- `FormDetail.php` membaca `$_SESSION['SessionUserTimezone']` dan mengonversi UTC → zona waktu user dengan format `d/m/Y H:i T` (contoh: `04/12/2026 14:30 WIB`)
- Jika zona waktu tidak valid atau kosong, fallback ke `UTC`

### 6.4 Hapus Data
- Data alergen yang sudah digunakan dalam riwayat pasien **tidak dapat dihapus** (terdeteksi via PDOException code `23000` foreign key constraint)
- Peringatan ditampilkan: "Data riwayat alergi pasien yang sudah tersimpan tidak ikut dihapus."

### 6.5 Upload Excel
- File yang diizinkan: `.xlsx`, `.xls`
- Baris kosong diabaikan (tidak dihitung sebagai gagal)
- Semua impor dalam satu transaksi database
- Respons menyertakan daftar detail per baris (baris Excel, status, keterangan)
2. File disimpan di input hidden `#file_alergen`
3. Klik "Upload / Import" → `#ProsesUpload` submit → AJAX `FormData` ke `ProsesUpload.php`
4. `ProsesUpload.php`:
   - Cek akses `Create Allergen`
   - Validasi file (harus `.xlsx` atau `.xls`, tidak kosong)
   - Baca Excel dengan PhpSpreadsheet `IOFactory`

---

## 7. Konvensi Tampilan (UI)

### 7.1 Modal
Semua modal menggunakan Bootstrap 5:
- Class: `modal fade`, `modal-dialog`, `modal-content`
- `data-bs-backdrop="static"` untuk mencegah klik di luar menutup
- Footer dengan tombol `btn-simpan` (primary) dan `btn-batal` (secondary)

### 7.2 Tombol Simpan
- Class: `btn btn-simpan` (atau `btn btn-md btn-simpan`)
- Menggunakan icon Bootstrap Icons: `bi-save`, `bi-floppy`, `bi-check`, `bi-upload`, `bi-download`
- Icon dan teks dipisahkan spasi, tidak menggunakan `<small>`
- Jarak icon-teks diatur via CSS `.btn-simpan { gap: 0.5rem; }`

### 7.3 Label Input
- Tidak menggunakan tag `<small>` pada label
- Label ditulis langsung, opsional dengan `<i>` untuk keterangan tambahan (contoh: `Kode Alergen (<i>Code</i>)`)
- Class `form-label` pada label, `form-control`/`form-select` pada input

### 7.4 Dropzone Upload (File)
- Input file disembunyikan: `class="d-none"`
- Div dropzone: `class="dropzone-alergen"` dengan id `dropzoneAlergen`
- Icon: `bi bi-cloud-upload` berwarna biru muda (`--login-primary`)
- Garis pinggir: `2px dashed`, persegi panjang dengan `border-radius: 10px`
- Teks di tengah: `#dropzoneTextAlergen`
- Event: klik → buka dialog file, drag-over → highlight, drop → set file

### 7.5 Notifikasi
- Sukses: `alert alert-success`
- Error: `alert alert-danger`
- Warning: `alert alert-warning`
- Ditampilkan di div `#NotifikasiTambah`, `#NotifikasiEdit`, `#NotifikasiHapus`, `#NotifikasiUpload`
   - Loop baris (lewati header), validasi kategori/nama/panjang
   - Cek duplikasi per baris
   - INSERT dalam transaksi
   - Respons JSON dengan ringkasan sukses/gagal dan detail per baris
5. JavaScript tampilkan notifikasi + tabel hasil impor, reset dropzone, refresh tabel

### 4.8 Export / Download Excel

1. User buka `#ModalDownload`, klik "Download"
2. Form GET ke `ProsesExport.php` dengan `target="_blank"`
3. `ProsesExport.php`:
   - Cek akses `List Allergen`
   - Query semua data alergen
   - Buat file XLSX dengan PhpSpreadsheet
   - Header kolom: No, Kategori, Nama Alergen, Code, Display, System, Dibuat

---

## 8. JavaScript Event (`Allergen.js`)

Struktur file:
- `$(document).ready(function() { ... })`
- IIFE untuk dropzone di akhir

| Event | Selektor | Target | Aksi |
|-------|----------|--------|------|
| `ready` | — | — | Panggil `TabelAlergen()` |
| `show.bs.dropdown` | `.app-table-wrap .dropdown` | Dropdown menu | Pindahkan ke `<body>` agar tidak terpotong overflow |
| `hidden.bs.dropdown` | `.app-table-wrap .dropdown` | Dropdown menu | Kembalikan ke baris tabel asli |
| `click` | `#next_page`, `#previous_page` | Pagination | Update `#page_filter`, panggil `TabelAlergen()` |
| `shown.bs.modal` | `#ModalFilter` | Modal filter | Autofocus `#keyword_form` |
| `change` | `#keyword_by` | Filter | AJAX ke `FormFilter.php`, ganti input kata kunci |
| `submit` | `#ProsesFilter` | Form filter | Reset halaman ke 1, sembunyi modal, refresh tabel |
| `shown.bs.modal` | `#ModalTambah` | Modal tambah | Autofocus `#kategori_alergen` |
| `submit` | `#ProsesTambah` | Form tambah | AJAX ke `ProsesTambah.php`, toast sukses, refresh tabel |
| `click` | `.modal_detail` | Tabel baris | AJAX ke `FormDetail.php`, tampilkan `#ModalDetail` |
| `click` | `.modal_edit` | Tabel baris | AJAX ke `FormEdit.php`, tampilkan `#ModalEdit` |
| `submit` | `#ProsesEdit` | Form edit | AJAX ke `ProsesEdit.php`, toast sukses, refresh tabel |
| `click` | `.modal_hapus` | Tabel baris | AJAX ke `FormHapus.php`, tampilkan `#ModalHapus` |
| `submit` | `#ProsesHapus` | Form hapus | AJAX ke `ProsesHapus.php`, toast sukses, refresh tabel |
| `submit` | `#ProsesUpload` | Form upload | AJAX ke `ProsesUpload.php`, tampilkan hasil per baris, refresh tabel |
| `dragover`/`dragleave`/`drop` | `#dropzoneAlergen` | Dropzone | Highlight, set file ke input hidden |
| `change` | `#file_alergen` | Input file | Update teks dropzone dengan nama file |

Fungsi helper JS:
- `tampilkanToastSukses(pesan)` — tampilkan Bootstrap Toast dari `#toastSuccess`
- `TabelAlergen()` — muat data tabel via AJAX dengan blur-loading effect
   - Output file sebagai download (Content-Disposition attachment)
Cara kerja:
- Global modal (misal Logout) selalu dimuat
- Modal spesifik halaman dimuat jika file ada
- Semua modal disertakan dalam halaman utama siap digunakan oleh JavaScript

---

## 9. Contoh Penambahan Fitur Baru

Jika ingin menambah fitur (misal: "Cetak Kartu Alergen"):

1. **Buat file PHP** di `_Page\Allergen\ProsesCetak.php`:
   - `require_once 'Common.php'`
   - Cek `allergenHasAccess('List Allergen')`
   - Proses dan output sesuai kebutuhan

2. **Tambahkan modal** di `ModalAllergen.php`:
   - Modal baru dengan id `#ModalCetak`
   - Form dengan `action="javascript:void(0);" id="ProsesCetak"`

3. **Tambahkan event JS** di `Allergen.js`:
   - `$(document).on('click', '.modal_cetak', function(){ ... })`
   - `$(document).on('submit', '#ProsesCetak', function(e){ ... })`

4. **Pastikan tombol di tabel** memiliki class `.modal_cetak` dan atribut `data-id`


---

## 10. Aturan Penulisan Kode (dari `.agentrules`)

| Aturan | Implementasi |
|--------|-------------|
| Comment-Based Sectioning | Setiap blok diberi komentar `// ---------- Nama Bagian ----------` dalam Bahasa Indonesia |
| Indentation | 4 spasi (PHP), 2 spasi (JS dalam Allergen.js legacy), rapi dan konsisten |
| Alur Prosedural | Akses → Ambil Data → Validasi → Proses Database → Response |
| Helper | Gunakan `allergenEscape`, `allergenHasAccess`, `allergenJson`, `allergenInput`, `allergenGetRecord` |
| Komentar | Bahasa Indonesia |
| Response API | Bahasa Inggris (status/message dalam JSON) |
| Tanpa Inline JS | Semua JS diisolasi di `Allergen.js`, tidak ada `<script>` inline di PHP/HTML |
| Output HTML | Short echo `<?=`, escape via `allergenEscape()` |
| Tanggal | Database UTC, tampilkan zona waktu user via `$_SESSION['SessionUserTimezone']` |
5. **Jika perlu halaman terpisah**, tambahkan ke `RoutingPage.php`, `RoutingJs.php`, dan `Modal.php`

---

## 11. Catatan Penting

- `ModalAllergen.php` baris 1 memiliki `<?php echo "<i></i>"; ?>` (BOM/artifact, tidak dihapus untuk menghindari kerusakan)
- Tabel data dipanggil via `_Page/Allergen/TabelReferensiAlergen.php` (tidak termasuk dalam daftar file di atas, tetapi disebutkan di `Allergen.js`)
- Semua respons proses (Tambah/Edit/Hapus/Upload) berupa JSON dengan kunci `status` dan `message`
- Export menggunakan PhpSpreadsheet, membutuhkan `vendor/autoload.php`
- Zona waktu user diset saat login via `Login.js` (`Intl.DateTimeFormat().resolvedOptions().timeZone`) dan disimpan di `$_SESSION['SessionUserTimezone']`