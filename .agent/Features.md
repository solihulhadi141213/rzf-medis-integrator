# Spesifikasi dan Catatan Implementasi Kode Fitur (`?Page=Features`)

> Spesifikasi awal disusun pada 15 Desember 2026. Implementasi halaman dan
> proses internal sudah tersedia; provisioning izin untuk instalasi yang
> sudah berjalan masih menunggu keputusan terpisah.
> Status dokumen ini mencatat spesifikasi dan implementasi fitur `Kode Fitur` di
> `http://localhost/rzf-medis-integrator/index.php?Page=Features`.

## 1. Ringkasan

Tujuan fitur ini adalah menyediakan halaman admin **Kode Fitur** untuk melihat
dan mengelola katalog fitur pada tabel `service_feature`. Halaman tersedia di
menu **Sistem > Kode Fitur** melalui `?Page=Features`.

Rencana yang disarankan adalah pendekatan bertahap:

1. **Fase 1 — read-only:** daftar, pencarian/filter, sorting, paginasi, dan
   detail kode fitur.
2. **Fase 2 — create/edit metadata:** menambahkan kode fitur baru dan mengubah
   kategori/deskripsi. Nama fitur (`feature_name`) diperlakukan sebagai kunci
   izin dan tidak diubah lewat halaman ini.
3. **Fase 3 — delete terjaga:** menghapus hanya kode fitur yang tidak dirujuk
   oleh `account_level_reference` atau `account_permission`. Kode fitur yang
   masih dirujuk diblokir dengan menampilkan dampaknya.
4. **Fase 4 — hardening dan dokumentasi:** pengujian keamanan, konsistensi
   data, README, dan rencana rollout/rollback.

Implementasi mengikuti tahapan tersebut karena `service_feature` adalah master data yang
menopang sistem izin. Menghapus atau mengubah nama fitur tanpa jeda dapat
merevoke akses atau merusak pencarian fitur di API.

## 2. Kondisi Saat Ini

### 2.1 Menu, judul, dan routing

Kondisi di bawah ini adalah baseline saat spesifikasi ditulis. Routing,
halaman, JavaScript, dan modal kini sudah ditambahkan.

- Menu **Sistem > Kode Fitur** ada di `_partial/Menu.php` dengan
  `page => 'Features'`.
- Judul halaman **Kode Fitur** sudah ada di `_partial/Head.php`.
- `_partial/RoutingPage.php` belum memetakan `Features` ke file halaman.
  Karena itu `?Page=Features` saat ini akan memuat
  `_Page/Error/PageNotFound.php`.
- `_partial/RoutingJs.php` belum memuat JavaScript khusus `Features`.
- `_partial/Modal.php` belum memuat modal khusus `Features`.
- Folder `_Page/Features` dan file `_Page/Features/Features.php` belum ada.

### 2.2 Tabel data

Tabel `service_feature` saat ini memiliki kolom:

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_service_feature` | int UNSIGNED AUTO_INCREMENT | Primary key |
| `feature_name` | varchar(255) NOT NULL | Nama/kunci fitur |
| `feature_category` | varchar(255) NOT NULL | Kategori fitur |
| `feature_description` | text NULL | Deskripsi opsional |

Tidak ada kolom `datetime_create`, `datetime_update`, status/aktif, atau
unique index pada `feature_name`. Tabel saat ini memiliki 181 baris.

Tabel `account_level_reference` dan `account_permission` memiliki foreign key
ke `service_feature` dengan `ON DELETE CASCADE ON UPDATE CASCADE`. Artinya,
menghapus satu baris fitur akan menghapus referensi izin pada level akun dan
akun. Perubahan ini berdampak langsung pada hak akses.

### 2.3 Data installer dan JSON

`DB/service_feature.json` berisi 18 kategori dan daftar entri fitur. Setiap
entri memuat `feature_name`, `feature_description`, `endpoint`, dan
`permission_access`. Kolom `endpoint` dan `permission_access` **tidak**
disimpan pada tabel `service_feature`; tabel hanya menyimpan nama, kategori,
dan deskripsi.

JSON tersebut berperan sebagai referensi/installer untuk pemasangan baru.
Edit langsung pada tabel tidak otomatis menyinergikan JSON, dan JSON tidak
otomatis menyinergikan tabel. Karena itu, halaman ini perlu secara eksplisit
menyatakan bahwa ia mengelola data runtime `service_feature`, bukan sumber
JSON installer.

`DB/service_feature.json` memuat lima permission pada kategori Kode Fitur:
`List Kode Fitur`, `Detail Kode Fitur`, `Create Kode Fitur`,
`Update Kode Fitur`, dan `Delete Kode Fitur`. Tabel runtime tetap menyimpan
permission tersebut sebagai baris `service_feature`.

### 2.4 API existing

`_API/Account/ListServiceFeature.php` adalah API read-only dengan
pemisahan `limit`, `page`, `order_by`, `short_by`, `keyword_by`, dan
`keyword`. API ini tidak memiliki endpoint create/update/delete.

Temuan existing yang perlu dipisahkan dari cakupan fitur:

- `allowedColumns` API memuat `datetime_create`, padahal kolom tersebut tidak
  ada pada tabel. Jika `order_by=datetime_create` digunakan, query akan
  gagal. Ini bug existing dan tidak diubah dalam rencana ini kecuali
  diminta.
- Pesan API masih berbahasa Indonesia, sedangkan `.agentrules` mensyaratkan
  pesan error API dalam bahasa Inggris. Ini juga temuan existing dan tidak
  menjadi bagian dari cakupan halaman Kode Fitur.

## 3. Tujuan dan Cakupan

### 3.1 Tujuan

- Menyediakan halaman admin **Kode Fitur** yang mudah dipakai, responsif, dan
  konsisten dengan pola halaman lain.
- Menampilkan katalog fitur dengan pencarian/filter, sorting, paginasi, dan
  detail.
- Mengizinkan penambahan dan pengeditan metadata kode fitur dengan validasi
  server-side.
- Menghapus kode fitur hanya jika aman bagi sistem izin.
- Menjaga konsistensi izin, kunci fitur, dan data installer.

### 3.2 Cakupan yang disarankan

- Halaman dan UI daftar/detail/filter/paginasi.
- Form tambah/edit untuk `feature_name`, `feature_category`, dan
  `feature_description`.
- Validasi server-side, CSRF, pemeriksaan izin, prepared statements, dan
  transaksi.
- Pemeriksaan referensi sebelum delete.
- Dokumentasi README dan catatan implementasi pada dokumen ini.

### 3.3 Di luar cakupan awal

- Perubahan `DB/schema.sql` atau penambahan kolom/status/unique index.
  Jika diperlukan, itu merupakan permintaan perubahan schema terpisah dan
  perlu persetujuan eksplisit.
- Penambahan kolom `endpoint` dan `permission_access` pada tabel runtime.
- Sinkronisasi otomatis antara tabel dan `DB/service_feature.json`.
- Perubahan izin existing atau data akun/level tanpa persetujuan terpisah.
- API create/update/delete baru untuk klien eksternal, kecuali diminta
  terpisah. Halaman dapat memakai proses internal halaman.
- Perbaikan bug API existing `datetime_create` dan pesan bahasa Indonesia,
  kecuali dipisahkan menjadi tugas tersendiri.

### 3.4 Asumsi

- "Fitur" yang dimaksud adalah katalog `service_feature`, bukan modul
  halaman baru bernama Features.
- Halaman ini hanya digunakan admin/system owner, bukan pengguna akhir.
- Permission halaman dan aksi mengacu pada entri yang tersedia di
  `DB/service_feature.json` dan `service_feature`.

## 4. Keputusan yang Perlu Diambil

Rencana ini memakai rekomendasi berikut. Jika Anda memilih opsi lain,
bagian Cakupan, Permission, dan Tahap perlu disesuaikan.

1. **Cakupan:** Fase 1 read-only lebih dulu, lalu create/edit metadata, lalu
   delete terjaga. Ini lebih aman daripada CRUD penuh sekaligus.
2. **Nama fitur:** `feature_name` dianggap immutable melalui halaman ini.
   Perubahan nama hanya boleh dilakukan melalui prosedur migrasi terkendali
   setelah memastikan tidak ada lookup API lama dan data JSON/referensi
   diperbarui.
3. **Delete:** blokir jika ada referensi pada `account_level_reference` atau
   `account_permission`. Delete tanpa referensi tetap diizinkan setelah
   konfirmasi. Delete paksa/bahaya ditunda kecuali diminta dan memiliki
   backup.
4. **Izin:** gunakan permission terpisah yang sudah tercantum di
   `DB/service_feature.json`; setiap aksi memeriksa permission terkait.
5. **Arsitektur:** gunakan proses internal halaman
   (`_Page/Features/Proses*.php`) dan query langsung dengan PDO prepared
   statement, mengikuti pola halaman lain. API baru untuk klien eksternal
   tidak dimasukkan pada tahap awal.
6. **Tanggal:** tidak menampilkan tanggal create/update karena tabel tidak
   memiliki kolom tersebut. Jika diperlukan, itu menjadi perubahan schema
   terpisah.
7. **Deskripsi:** plain text, maksimal 5.000 karakter pada form, disimpan
   sebagai text, dan di-escape saat ditampilkan. HTML tidak diperbolehkan.
8. **JSON:** halaman mengelola tabel runtime; JSON installer diperlakukan
   sebagai referensi pemasangan. Sinkronisasi dua arah tidak dimasukkan
   pada tahap awal.

## 5. Arsitektur dan File

### 5.1 Rute dan aset global

Tambahkan entri berikut:

- `_partial/RoutingPage.php`:
  `'Features' => '_Page/Features/Features.php'`.
- `_partial/RoutingJs.php`:
  `'Features' => '_Page/Features/Features.js'`.
- `_partial/Modal.php`:
  `'Features' => '_Page/Features/ModalFeatures.php'`.

Pastikan `_partial/Head.php` sudah memuat judul **Kode Fitur** (sudah ada).
Jangan mengubah halaman lain kecuali bagian yang memang berhubungan.

### 5.2 Struktur file halaman

| File | Fungsi |
|---|---|
| `_Page/Features/Features.php` | Shell halaman, cek izin, header, breadcrumb, toolbar, card tabel, footer paginasi |
| `_Page/Features/Common.php` | Helper izin, CSRF, input, validasi, ambil data, hitung referensi, proses CRUD, response JSON |
| `_Page/Features/TabelFeatures.php` | AJAX daftar/filter/sort/paginasi |
| `_Page/Features/ModalFeatures.php` | Modal filter, tambah, edit, detail, dan hapus |
| `_Page/Features/FormAddFeatures.php` | Form tambah |
| `_Page/Features/FormEditFeatures.php` | Form edit |
| `_Page/Features/FormDetailFeatures.php` | Tampilan detail |
| `_Page/Features/FormHapusFeatures.php` | Pratinjau dan konfirmasi hapus |
| `_Page/Features/ProsesDetail.php` | Ambil data detail dan jumlah referensi |
| `_Page/Features/ProsesTambah.php` | Simpan data baru |
| `_Page/Features/ProsesEdit.php` | Perbarui metadata |
| `_Page/Features/ProsesHapus.php` | Cek referensi dan hapus |
| `_Page/Features/Features.js` | AJAX, modal, form, tabel, toast, validasi klien |

Nama file dapat disesuaikan dengan pola existing, tetapi fungsi dan
pembagian tanggung jawab tetap seperti tabel di atas.

### 5.3 Alur data

- Halaman memuat `Features.php`, memeriksa izin, lalu menampilkan shell.
- `TabelFeatures.php` membaca filter/limit/page/sort, menjalankan query
  count dan data, lalu mengembalikan JSON untuk `Features.js`.
- Tombol Detail/Edit/Hapus membuka modal. Modal memanggil proses terkait
  untuk data/pratinjau, lalu form dikirim ke `Proses*` via AJAX.
- Setiap proses memverifikasi izin, CSRF, input, dan konteks database sebelum
  menulis. Response JSON memuat status, pesan, dan error validation bila
  perlu.
- Setelah berhasil, JS menutup modal, menampilkan toast, dan memuat ulang
  tabel pada filter/halaman yang relevan.

Gunakan prepared statements PDO untuk semua query. `order_by` dan
`keyword_by` hanya dari daftar kolom yang diizinkan; `limit`/`page` dipaksa
integer. Jangan menyatukan input pengguna langsung ke SQL.

### 5.4 API external

Tahap awal tidak menambahkan endpoint `_API`. Bila nanti klien eksternal
membutuhkan CRUD, buat API terpisah dengan izin, validasi, logging, dan
dokumentasi yang sama. Jangan menduplikasi logika halaman tanpa alasan.

## 6. Data Model, Validasi, dan Integritas

### 6.1 Aturan field

- `feature_name`
  - Wajib, trim, panjang 1–255 karakter.
  - Hanya karakter aman: huruf, angka, spasi, tanda hubung, garis bawah.
  - Maksimal satu spasi berurutan; tidak boleh diawali/berakhiri spasi.
  - Unik secara kasus-insensitive (kolaksasi database `utf8mb4_0900_ai_ci`).
  - Dianggap kunci izin. Edit nama diblokir pada tahap ini.
- `feature_category`
  - Wajib, trim, panjang 1–255 karakter.
  - Tanpa baris baru; boleh huruf, angka, spasi, dan tanda pembatas umum.
  - Gunakan daftar kategori existing sebagai panduan/datalist, tetapi tetap
    izinkan kategori baru bila diminta.
- `feature_description`
  - Opsional, trim, maksimal 5.000 karakter pada form.
  - Plain text; tidak HTML, script, atau CSS.
  - Di-escape saat ditampilkan; gunakan `textContent`/escaping di JS.
  - Toleransi karakter Unicode; validasi panjang setelah trim.

Untuk data existing yang tidak memenuhi pola, validasi diterapkan pada input
baru/edit; jangan mengubah data existing tanpa persetujuan.

### 6.2 Unique dan concurrency

Tabel tidak memiliki unique index pada `feature_name`. Aplikasi akan melakukan
pemeriksaan duplikat sebelum insert/update. Karena tidak ada unique index,
dua request konkuren bisa lolos pemeriksaan bersamaan. Mitigasi:

- Gunakan transaksi dan `SELECT ... FOR UPDATE` pada baris yang relevan
  bila memungkinkan.
- Bila nanti unik index ditambahkan (perubahan schema terpisah), tangkap
  error duplikat dan tampilkan pesan yang jelas.
- Sampaikan sisa risiko konkurensi pada dokumen/rencananya sampai unique
  index disetujui.

Jangan mengklaim keunikan database penuh tanpa unique index.

### 6.3 Referensi dan delete

Sebelum delete, hitung:

- Jumlah baris `account_level_reference` dengan `id_service_feature = :id`.
- Jumlah baris `account_permission` dengan `id_service_feature = :id`.

Bila jumlah > 0:

- Blokir delete.
- Tampilkan jumlah referensi dan, bila aman, ringkasan level/akun yang
  terpengaruh.
- Jelaskan bahwa pemuliaan perlu dilakukan melalui halaman Level Akses/Akses
  Pengguna terlebih dahulu, atau prosedur khusus yang disetujui.

Bila jumlah = 0:

- Jalankan delete dalam transaksi.
- Cek ulang referensi segera sebelum commit untuk mencegah perubahan
  konkuren.
- Jika FK cascade terpicu secara tidak terduga, batalkan dan tampilkan error;
  jangan biarkan revoke izin tanpa kendali.

Soft delete belum tersedia karena kolom status tidak ada. Menambah kolom
status merupakan perubahan schema terpisah.

### 6.4 Rename dan kunci izin

`feature_name` dipakai sebagai kunci pada `GetStatusAccess` dan pencarian fitur
di API. Mengubah nama dapat:

- menggagalkan pemeriksaan izin dengan nama lama,
- merusak lookup API yang mencari `feature_name` lama,
- membuat JSON/installer tidak sinkron dengan tabel.

Karena itu, halaman ini tidak mengedit `feature_name`. Bila rename benar-benar
diperlukan, lakukan prosedur terpisah: backup, perbarui JSON/API/lookup,
perbarui referensi bila perlu, uji izin, lalu rollback plan. Jangan memakai
halaman ini untuk rename.

### 6.5 Validasi dan error

- Validasi sisi server wajib; validasi klien hanya untuk kenyamanan.
- Pesan validasi bahasa Indonesia pada UI; respons JSON/proses memakai pesan
  Inggris sesuai `.agentrules`.
- Error umum 500 tidak menampilkan detail SQL/koneksi ke pengguna; detail
  hanya di log server.
- CSRF wajib pada semua POST; token tidak boleh disimpan di URL.
- Jangan menampilkan data sensitif atau kredensial pada response/log.
- Tangani duplicate, required, terlalu panjang, invalid input, data tidak
  ditemukan, akses ditolak, dan referensi terblokir dengan pesan yang
  spesifik tapi aman.

## 7. Permission dan Akses

### 7.1 Permission granular

Nama permission harus sama persis dengan `DB/service_feature.json`:

| Aksi | Permission |
|---|---|
| Membuka halaman, daftar, dan filter | `List Kode Fitur` |
| Menampilkan detail | `Detail Kode Fitur` |
| Menambah kode fitur | `Create Kode Fitur` |
| Menampilkan form dan menyimpan edit | `Update Kode Fitur` |
| Menampilkan pratinjau dan menghapus | `Delete Kode Fitur` |

Tombol aksi hanya ditampilkan bila akun memiliki permission yang sesuai.
Endpoint server tetap memeriksa permission yang sama; menyembunyikan tombol
tidak menggantikan pemeriksaan akses.

### 7.2 Pemeriksaan halaman

Gunakan pola existing:

```php
if (!GetStatusAccess($Conn, (int) ($SessionIdAkses ?? 0), 'List Kode Fitur')) {
    include '_Page/Error/NoAccess.php';
    exit;
}
```

Pemeriksaan ini wajib di `Features.php` dan di setiap proses yang menulis/
membaca data, bukan hanya pada tampilan. Menu bersifat statis; pemeriksaan
server-side tetap menjadi otoritas akhir.

Opsional: menyembunyikan menu item bagi pengguna yang tidak berizin. Ini
bukan pengganti pemeriksaan server-side dan bisa ditambahkan kemudian.

### 7.3 Pemeriksaan per aksi

Form tambah, edit, detail, dan hapus serta proses servernya memeriksa
permission masing-masing. Pratinjau hapus memakai `Delete Kode Fitur` karena
data ditampilkan sebagai bagian dari proses penghapusan.

## 8. Tampilan dan Alur UI

### 8.1 Kerangka halaman

- Judul: `<h1 class="page-title"><a href="">Kode Fitur</a></a>`.
- Breadcrumb: `Sistem` > `Kode Fitur`, dengan ikon chevron.
- Toolbar: tombol **Filter** dan **Tambah Kode Fitur**.
- Card: `.card.app-card`, header `.app-card-header` + `h2.card-title`, body
  `.table-responsive.app-table-wrap` → `table.table.table-hover.table-sm`.
- Footer: informasi jumlah/halaman dan tombol sebelumnya/berikutnya.
- Baris kosong memakai `colspan` sesuai jumlah kolom.
- Tombol yang memerlukan penjelasan memakai `title`.
- Istilah asing dibungkus `<i>...</i>` sesuai kebiasaan project.

### 8.2 Kolom tabel

Saran kolom:

1. No
2. Kode Fitur (`feature_name`, truncate dengan `title` bila panjang)
3. Kategori (`feature_category`)
4. Deskripsi (truncate; tombol/detail untuk nilai penuh)
5. Opsi (Detail, Edit, Hapus)

Bila jumlah kolom berubah, sesuaikan `colspan` dan jumlah data. Jangan
menampilkan `id_service_feature` sebagai kolom utama; ID dapat muncul di
detail untuk kebutuhan operasional.

### 8.3 Modal filter

Isi yang disarankan:

- Kata kunci pencarian (nama, kategori, deskripsi).
- Filter kategori (pilihan dari data distinct, plus "Semua").
- Sorting: `id_service_feature`, `feature_name`, `feature_category`.
- Arah sorting: ASC/DESC.
- Jumlah data per halaman: 10/25/50/100, default 10.
- Tombol Terapkan dan Reset.

Filter tidak harus mengubah URL; state dapat disimpan di JS dan dikirim ke
`TabelFeatures.php`. Bila dipakai, gunakan parameter GET yang aman dan
validasi sisi server.

### 8.4 Modal tambah/edit

- Ukuran modal menyesuaikan isi; form 3 field umumnya vertikal karena ≤5
  parameter sesuai `.agent\style.rules.md`.
- Label di atas input, `for` sama dengan `id`, tanda wajib
  `<span class="text-danger">*</span>`.
- Placeholder untuk teks; `maxlength` sesuai batas; deskripsi memakai
  textarea.
- Tombol proses di kiri, cancel/close di kanan.
- Menampilkan error validasi secara jelas, tanpa menimbulkan scroll di dalam
  modal.
- Tidak ada field nama yang dapat diedit pada tahap edit; tampilkan nama
  sebagai teks read-only atau sembunyikan dari form dan pertahankan nilai
  existing.
- CSRF hidden; token diambil dari halaman/JS sesuai pola existing.

### 8.5 Modal detail

- Menampilkan ID, nama, kategori, dan deskripsi.
- Nilai panjang di-truncate dengan `title`/tooltip; deskripsi panjang dapat
  memakai tombol "Lihat selengkapnya" yang memexpandasi isinya, bukan
  membuat scroll di dalam modal.
- Bila jumlah referensi tersedia, tampilkan ringkasan level/akun yang
  terpengaruh untuk mempersiapkan delete.
- Tidak ada tombol aksi yang tidak relevan; detail bersifat read-only.

### 8.6 Modal hapus

- Menampilkan pratinjau data yang akan dihapus (nama, kategori, deskripsi
  terpotong).
- Menampilkan jumlah referensi. Bila ada referensi, tampilkan peringatan dan
  tombol hapus dinonaktifkan, dengan penjelasan alasan.
- Konfirmasi persis: **Apakah Anda Yakin Akan Menghapus Data Ini?**
- Tombol proses di kiri, cancel/close di kanan.
- Setelah berhasil: toast, tutup modal, muat ulang tabel.

### 8.7 Tanpa scroll di dalam modal

Terapkan standar yang sudah dipakai pada Email Gateway:

- Tidak memakai `modal-dialog-scrollable`.
- Body modal tidak memakai `overflow-y: auto`.
- Memakai `modal-dialog-centered` dan ukuran modal sesuai isi.
- Untuk form yang tinggi, gunakan grid dua kolom pada layar sedang dan
  satu kolom pada layar kecil.
- Nilai panjang di-truncate; deskripsi panjang memakai ekspansi, bukan scroll
  modal.
- Tambahkan media query ketinggian/lebar dan naikkan cache-buster CSS di
  `_partial/Head.php`.
- Uji pada ukuran viewport bervariasi, termasuk layar kecil dan tinggi
  terbatas.

### 8.8 Responsif dan aksesibilitas

- Grid form: satu kolom pada ≤575.98px, dua kolom pada layar lebih lebar
  bila perlu.
- Modal dan tombol mudah ditekan; teks tidak bertumpuk.
- Label, `aria`, focus, keyboard, dan status dibaca jelas.
- Jangan mengandalkan warna saja untuk status.
- Uji 1920×1080 hingga 320×568, termasuk tinggi 700–800px.

## 9. Proses dan Respons

### 9.1 `TabelFeatures.php`

Menerima `keyword`, `keyword_by` (kolom yang diizinkan), `category`,
`order_by`, `short_by`, `limit`, `page`. Membangun WHERE aman, menghitung
total, mengambil data dengan `LIMIT/OFFSET`, dan mengembalikan metadata
total/page/limit/keyword/filter serta baris data.

Gunakan `LIMIT` dan `OFFSET` yang dihitung dari integer; jangan memakai
input langsung. Bila `page` melebihi total, kembalikan baris kosong dan
metadata yang konsisten. Filter kategori bila dipakai menggunakan parameter
terpisah, bukan menyisipkan nilai ke SQL.

### 9.2 `ProsesDetail.php`

Menerima id, memverifikasi izin/CSRF bila perlu, mengambil data by id, dan
menghitung referensi. Mengembalikan data dan jumlah referensi. Bila id tidak
valid/tidak ditemukan, kembalikan error 404/422 yang konsisten.

### 9.3 `ProsesTambah.php`

Alur:

1. Cek izin dan CSRF.
2. Parse dan validasi input.
3. Cek duplikat nama (case-insensitive).
4. Jalankan transaksi; insert.
5. Commit; kembalikan data/baru dan pesan sukses.
6. Pada gagal, rollback dan kembalikan error yang aman.

Gunakan `SELECT ... FOR UPDATE`/transaksi sesuai kebutuhan. Jangan menulis
tanpa transaksi bila ada pemeriksaan duplikat.

### 9.4 `ProsesEdit.php`

Alur:

1. Cek izin dan CSRF.
2. Validasi input.
3. Pastikan data exists.
4. Perbarui `feature_category` dan `feature_description`; `feature_name`
   tidak diubah.
5. Transaksi/commit.
6. Kembalikan data terbaru.

Bila opsi rename diaktifkan nanti, gunakan prosedur terpisah dan pemeriksaan
referensi/lookup API; jangan ada jalur rename pada form ini.

### 9.5 `ProsesHapus.php`

Alur:

1. Cek izin dan CSRF.
2. Ambil id dan data.
3. Hitung referensi.
4. Bila referensi > 0, kembalikan error konflik dengan jumlah referensi;
   jangan hapus.
5. Bila nol, transaksi: cek ulang referensi, hapus, commit.
6. Kembalikan pesan sukses.

Jangan mengandalkan FK cascade untuk mencegah revoke izin; pemeriksaan
aplikasi adalah lapisan pertama, dan transaksi/cek ulang adalah lapisan
kedua.

### 9.6 Format respons

Gunakan bentuk konsisten, misalnya:

```json
{
  "status": "success",
  "message": "The feature code was created successfully.",
  "data": {}
}
```

Untuk error:

```json
{
  "status": "error",
  "message": "The feature code already exists.",
  "errors": {}
}
```

Pesan English pada respons; toast UI dapat berbahasa Indonesia. Kode HTTP
yang relevan: 200/201 untuk sukses, 400/422 untuk validasi, 401/403 untuk
akses/CSRF, 404 untuk data tidak ditemukan, 409 untuk konflik/duplikat/
referensi, 500 untuk error server.

## 10. Keamanan dan Kualitas Kode

- Procedural, top-down: akses → input → validasi → database → response.
- PDO prepared statements; tidak ada query string interpolasi input.
- JOIN untuk relasi yang dibutuhkan; hindari query N+1 pada tabel.
- CSRF pada semua POST; cek sesi dan izin di setiap proses.
- Escape output; jangan menganggap input aman.
- Validasi server-side selalu, meskipun klien sudah memvalidasi.
- Gunakan helper existing (`_Config/Helper.php`, sesi, konfigurasi) sesuai
  kebutuhan; jangan duplikasi logika tanpa alasan.
- Komentar pada setiap blok; indentasi konsisten; tanpa JavaScript/jQuery
  di dalam PHP/HTML; JS eksternal di `Features.js`.
- Tanpa CDN; gunakan `node_modules`/`vendor`/`assets\lib` bila butuh library.
- Prepared statements, transaksi, dan penguncian baris bila relevan.
- Jangan menambahkan fitur di luar permintaan.
- Perubahan harus diuji dengan `php -l`, PHPCS, PHPStan, dan `node --check`
  untuk JS. Composer rusak di environment ini; gunakan `vendor/bin/...`
  sesuai konfigurasi yang ada.
- PHPStan project tetap harus bersih; jangan menambah baseline/`@phpstan-ignore`
  tanpa alasan.

## 11. Tahapan Pengerjaan

### Fase 0 — Persiapan dan keputusan

- Konfirmasi cakupan, kode izin, kebijakan rename/delete, dan peran JSON.
- Backup data izin dan `service_feature`.
- Buat branch/worktree terpisah bila memakai git; jangan mencampur dengan
  perubahan lain.
- Siapkan migrasi data idempoten untuk kode fitur dan grant level admin;
  verifikasi nama level/admin dan cara grant yang dipakai.
- Tetapkan kriteria stop: tidak lanjut jika izin/data tidak dapat diverifikasi.

### Fase 1 — Read-only

- Tambah rute, JS, modal, halaman, tabel, detail, CSS/responsive.
- Implementasi list/filter/sort/paginasi dan detail.
- Uji akses admin/non-admin, data 181 baris, filter, paginasi, empty state,
  modal tanpa scroll, responsive.
- Uji regresi halaman/API existing.
- Perbarui README setelah fase ini selesai.

### Fase 2 — Create/edit metadata

- Tambah form tambah/edit dan proses validasi/insert/update.
- Terapkan aturan nama immutable, duplikat, panjang, dan pesan error.
- Uji create/edit valid, duplikat, input invalid, CSRF, akses ditolak,
  konkurensi, dan rollback.
- Uji bahwa edit tidak mengubah nama fitur.
- Perbarui README dan catatan implementasi.

### Fase 3 — Delete terjaga

- Tambah pratinjau/hitung referensi dan proses hapus dengan guard.
- Uji delete tanpa referensi, delete dengan referensi (diblokir), id tidak
  valid, CSRF, akses ditolak, dan konkurensi.
- Pastikan FK cascade tidak menghapus izin tanpa kendali.
- Perbarui README dan dokumentasi dampak.

### Fase 4 — Hardening dan rollout

- Uji keamanan, performa, dan skenario berverenama.
- Perbaiki temuan; jangan tambah fitur baru.
- Finalisasi README, `.agent/Features.md`, dan opsional skill/coding rules.
- Rollout bertahap: deploy file, migrasi data/grant, uji akun admin/non-admin,
  monitor.
- Siapkan rollback: hapus entri rute/JS/modal, hapus file halaman, restore
  data dari backup, batalkan grant bila perlu.
- Bersihkan data uji dan scratch/artifact.

Setiap fase selesai hanya bila kriteria penerimaan terpenuhi dan perubahan
tidak mengganggu fitur existing.

## 12. Pengujian dan Kriteria Penerimaan

### 12.1 Statis

- `php -l` semua file PHP baru/berubah.
- PHPCS dengan standard project.
- PHPStan dengan konfigurasi project; tidak boleh ada error baru.
- `node --check` untuk `Features.js`.
- Cek tidak ada CDN, inline JavaScript di PHP/HTML, query string SQL, dan
  `modal-dialog-scrollable`.
- Cek rute/JS/modal terdaftar dan file referensi ada.

### 12.2 Fungsional

- Akses: admin dengan izin dapat masuk; non-admin tanpa izin mendapat
  NoAccess; sesi habis mengarah ke login.
- Daftar: menampilkan data, pagination, page info, tombol navigasi, state
  loading/empty/error.
- Filter: kata kunci nama/kategori/desripsi, kategori, sort, limit; reset
  filter; kombinasi filter; hasil konsisten dengan query.
- Detail: semua field, nilai panjang, referensi, dan tampilan responsif.
- Tambah: valid data; duplikat kasus-insensitive; field wajib kosong; terlalu
  panjang; karakter tidak valid; CSRF salah/tidak ada; akses ditolak;
  rollback bila gagal.
- Edit: ubah kategori/deskripsi; nama tidak berubah; duplikat; data tidak
  ditemukan; CSRF/akses; konkurensi.
- Hapus: tanpa referensi berhasil; dengan referensi diblokir dan menunjukkan
  dampak; id tidak valid; CSRF/akses; data tidak berubah setelah gagal.
- UI: modal Tambah/Edit/Detail/Hapus tanpa scroll internal di banyak ukuran
  viewport; form responsif; toast dan reload tabel benar.
- Keamanan: prepared statement, escaping output, CSRF, authorization, tidak
  ada kredensial/log sensitif, error tidak membocorkan detail.
- Regresi: halaman/API lain tetap berjalan; `ListServiceFeature` tetap
  berfungsi; tidak ada perubahan schema/JSON kecuali persetujuan; tidak ada
  data uji yang tertinggal.

### 12.3 Kriteria penerimaan

- Halaman `?Page=Features` dapat diakses oleh pengguna berizin dan menampilkan
  daftar kode fitur.
- Filter/paginasi/sorting berfungsi sesuai kebutuhan.
- Create/edit metadata berhasil dengan validasi dan keamanan yang sesuai.
- Delete hanya dilakukan untuk data tanpa referensi; data dengan referensi
  diblokir dengan penjelasan.
- Tidak ada perubahan `DB/schema.sql`; perubahan data/izin hanya dengan
  persetujuan dan backup.
- Semua pemeriksaan statis dan fungsional lulus; README diperbarui.
- Tidak ada data uji/sisa scratch; rencana rollout/rollback terdokumentasi.

## 13. Dokumentasi, Rollout, dan Rollback

- `README.md`: tambahkan fitur Kode Fitur, permintaan izin, kode fitur,
  dependensi (tidak ada library baru), catatan instalasi/migrasi data, dan
  daftar API bila ada. Dokumentasi dalam Bahasa Indonesia.
- `.agent/Features.md`: perbarui keputusan, catatan implementasi, dan status
  setelah pengerjaan.
- `.agent/ServiceFeatures.md`: perbarui bila ada perubahan JSON/seed atau
  penjelasan hubungan JSON/tabel.
- Opsional: buat `.agent/Features.skill.md` atau coding rules bila pola
  halaman perlu dijadikan referensi berulang.
- Deployment: urutkan file baru, rute/JS/modal, migrasi data/grant, lalu uji.
  Lakukan pada environment staging bila tersedia.
- Rollback: hapus entri rute/JS/modal, hapus/mengembalikan file halaman,
  restore data/backup, dan batalkan grant baru bila diperlukan. Karena tidak
  ada perubahan schema, rollback relatif sederhana.
- Jangan menambah data/izin tanpa backup dan verifikasi jumlah baris sebelum
  sesudah.

## 14. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Rename `feature_name` merusak izin/lookup API | Akses rusak, error API | Blokir rename di halaman; migrasi terpisah dan uji |
| Delete merujuk FK cascade | Izin level/akun terhapus | Cek referensi dan blokir; transaksi/cek ulang; backup |
| Tidak ada unique index | Duplikat konkuren | Pemeriksaan aplikasi/transaksi; usulkan unique index sebagai perubahan schema terpisah |
| JSON tidak sinkron dengan tabel | Instalasi baru beda dari runtime | Dokumentasikan peran JSON; pertimbangkan sync/compare sebagai tahap terpisah |
| Kode izin belum ada/granted | Halaman NoAccess | Tambah/grant dengan migrasi dan uji; backup |
| API existing `datetime_create` | Error saat order_by tertentu | Perbaiki sebagai tugas terpisah; halaman tidak memakai kolom yang tidak ada |
| Cakupan melebar | Perubahan besar/risiko | Fase terpisah, gate kriteria, persetujuan untuk schema/JSON/izin |
| Tampilan modal scroll | Pengguna sulit pakai form | Standar tanpa scroll, responsive, uji banyak viewport |
| Data existing bermasalah | Validasi/UX tidak konsisten | Validasi input baru; rapikan data existing terpisah dengan persetujuan |

## 15. Keputusan dan Catatan Rollout

Implementasi menggunakan cakupan katalog runtime, nama immutable, delete
terjaga, proses internal halaman, dan deskripsi plain text maksimal 5.000
karakter. Tidak ada perubahan schema atau sinkronisasi JSON.

Permission sudah didefinisikan di `DB/service_feature.json`. Runtime memeriksa
grant akun melalui `account_permission`; grant tiap permission harus tersedia
pada akun agar halaman atau aksi yang bersangkutan dapat digunakan.

File implementasi: `_Page/Features/` (halaman, helper, modal, formulir, proses
daftar/detail/tambah/edit/hapus, dan JavaScript), serta entri routing di
`_partial/RoutingPage.php`, `_partial/RoutingJs.php`, dan `_partial/Modal.php`.
