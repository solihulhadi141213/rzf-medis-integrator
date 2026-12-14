# Aturan Penulisan Kode — Pola Fitur Allergen

Dokumen ini merangkum cara penulisan PHP, JavaScript, dan HTML yang dipakai pada fitur Allergen di `_Page/Allergen`. Tujuannya agar agent coding menghasilkan script dengan struktur, penamaan, dan pola yang konsisten.

Sumber yang dipelajari: `Allergen.php`, `Common.php`, `FormDetail.php`, `FormEdit.php`, `FormFilter.php`, `FormHapus.php`, `TabelReferensiAlergen.php`, `ProsesTambah.php`, `ProsesEdit.php`, `ProsesHapus.php`, `ProsesUpload.php`, `ProsesExport.php`, `ModalAllergen.php`, dan `Allergen.js`.

Bila ada pertentangan, urutan prioritas: `.agentrules` dan `.agent/style.rules.md` lebih tinggi, lalu README, lalu dokumen ini, lalu kebiasaan kode yang ada.

---

## 1. Prinsip dasar

1. Penulisan prosedural, alur dari atas ke bawah: akses, ambil input, validasi, proses database, response.
2. Hindari pendekatan OOP secara menyeluruh. Kelas hanya boleh untuk kasus kecil seperti kelas exception.
3. Setiap blok logis wajib beri komentar section dalam Bahasa Indonesia, misalnya `// ---------- Akses ----------`.
4. Indentasi 4 spasi untuk PHP dan JavaScript. HTML memakai 4 spasi per tingkat. Catatan: `Allergen.js` memakai 4 spasi, bukan 2 seperti yang ditulis pada dokumentasi lama.
5. Nama file, nama fungsi, dan id mengikuti konvensi yang sudah ada. Jangan menciptakan pola nama baru tanpa alasan.
6. Jangan menambah fitur, folder, atau file baru tanpa izin developer.

---

## 2. PHP — jenis file dan batas tugas

| Jenis file | Tugas | Output |
|------------|-------|--------|
| `{Noun}.php` | Halaman utama: izin, CSRF bila perlu, markup halaman | HTML halaman |
| `Common.php` | Bootstrap, helper ber-prefix fitur, kelas exception bila perlu | Tidak langsung output |
| `Form{Noun}.php` | Potongan HTML untuk AJAX (detail, form, filter, konfirmasi) | HTML fragmen |
| `Tabel{Noun}.php` | Baris tabel plus metadata paging | HTML fragmen `<tr>` |
| `Proses{Noun}.php` | Aksi tulis, impor, ekspor, hapus | JSON atau file unduh |
| `Modal{Noun}.php` | Markup modal | HTML fragmen modal |
| `{Noun}.js` | Semua interaksi halaman | JavaScript |

Ketentuan:
- `Proses{Noun}.php` wajib punya docblock dua baris: nama file dan fungsi singkat dalam Bahasa Indonesia.
- `Common.php` memuat `ob_start()` bila belum ada buffer, lalu memakai `require_once` untuk `_Config/Connection.php`, `_Config/Session.php`, dan `_Config/Helper.php`.
- `Form{Noun}.php` dan `Tabel{Noun}.php` hanya menghasilkan fragmen, bukan halaman penuh.
- File yang menghasilkan HTML ditutup dengan `?>`; file murni PHP sebaiknya tidak ditutup `?>` untuk menghindari spasi di akhir file. Kode Allergen saat ini memakai `?>` di banyak file; perbaiki saat menyentuh file tersebut.
- Jangan menyimpan logika bisnis di markup. `Form{Noun}.php` hanya mengambil data dan menampilkan.

Pola header file proses:

```php
<?php
/**
 * ProsesTambah.php
 * Memproses penambahan data referensi alergen baru.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!allergenHasAccess('Create Allergen')) {
    allergenJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}
```

---

## 3. PHP — akses, input, dan helper

3.1 Akses
- Periksa izin lebih dahulu, sebelum parsing input yang rumit.
- Gunakan helper `allergenHasAccess('Nama Fitur')`. Nama fitur memakai Bahasa Inggris, misalnya `List Allergen`, `Create Allergen`, `Update Allergen`, `Delete Allergen`.
- Gagal akses memakai `allergenJson(['status' => 'error', ...])`. Helper ini menghentikan proses dengan `exit`, sehingga tidak perlu `exit` tambahan.
- Halaman yang menampilkan HTML bisa memeriksa izin dan memuat `_Page/Error/NoAccess.php`, seperti `Allergen.php`.

3.2 Helper di `Common.php`
- `allergenEscape($value)` : `htmlspecialchars` dengan `ENT_QUOTES | ENT_SUBSTITUTE` dan charset UTF-8.
- `allergenHasAccess(string $feature): bool` : memeriksa `$SessionIdAkses` dan `GetStatusAccess`.
- `allergenJson(array $payload): void` : membersihkan buffer, set header JSON, `json_encode`, lalu `exit`.
- `allergenInput(string $key): string` : ambil `$_POST`, cast string, lalu trim.
- `allergenGetRecord(int $id): ?array` : prepared `SELECT *` satu baris berdasarkan primary key.
- Tambahkan helper baru dengan prefix fitur yang sama. Jangan menduplikasi logika escaping, izin, atau JSON di setiap file.

3.3 Pembacaan input
- String teks: `allergenInput('nama_field')`.
- ID: `filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT)`, lalu cek `> 0`.
- Jangan pernah memakai `$_POST` langsung di luar helper atau validasi.
- Enum dan nilai terbuka selalu diperiksa terhadap daftar eksplisit, bukan dipercaya dari klien.
- Nilai opsional yang kosong dikonversi menjadi `NULL` sebelum insert atau update.
- Cast ID ke `int` sebelum dipakai di atribut HTML atau query.

---

## 4. PHP — validasi

4.1 Urutan
1. Pastikan izin.
2. Ambil dan cast input.
3. Validasi wajib, enum, panjang, dan format.
4. Cek keberadaan data atau duplikat bila diperlukan.
5. Proses database.
6. Kirim respons.

4.2 Aturan validasi
- Wajib: cek kosong dan tipe/format.
- Enum: cocokkan persis dengan daftar yang diizinkan, menggunakan `in_array(..., true)`.
- Panjang: gunakan `mb_strlen($value, 'UTF-8')` dan batas sesuai skema database.
- Format: gunakan filter bawaan seperti `FILTER_VALIDATE_EMAIL`, `FILTER_VALIDATE_URL`, atau `FILTER_VALIDATE_INT`.
- ID harus integer dan minimal 1.
- Duplikat: gunakan `SELECT 1 ... LIMIT 1` dengan prepared statement. Pada edit, kecualikan ID yang sedang diedit.
- Bila validasi gagal, hentikan dengan respons error. Jangan melanjutkan ke proses database.
- Bisa mengembalikan pesan pertama yang gagal. Tidak perlu mengumpulkan semua error, namun pesan harus jelas bagi pengguna.

4.3 Catatan bahasa pesan
- Praktik Allergen memakai pesan bahasa Indonesia untuk JSON dan notifikasi, misalnya "Kategori dan nama alergen wajib diisi dengan benar.".
- Ini bertentangan dengan `.agentrules` yang menetapkan respons API dan pesan error dalam Bahasa Inggris.
- Pilih satu kebijakan dan konsisten. Rekomendasi: kode status ASCII dan pesan teks tetap jelas; bila mengikuti `.agentrules`, gunakan Bahasa Inggris di respons dan biarkan teks Indonesia di tampilan bila perlu. Jangan mencampur gaya dalam satu fitur.

---

## 5. PHP — database, transaksi, dan waktu

5.1 Query
- Selalu prepared statement PDO. Jangan menyusun nilai di dalam query.
- Untuk `LIMIT` dan `OFFSET`, gunakan `bindValue` dengan `PDO::PARAM_INT`.
- Untuk `ORDER BY`, jangan pakai input mentah. Pakai peta kolom yang diizinkan, seperti `$columns[$orderBy] ?? 'AllergenId'`.
- Batasi `limit` dengan rentang, misalnya 1 sampai 500, dan batasi halaman minimal 1 serta dijeda ke jumlah halaman.
- Untuk filter teks, gunakan `LIKE` dengan parameter terikat dan lowercase konsisten bila kolom bersifat case-insensitive.

5.2 Transaksi
- Gunakan transaksi bila ada lebih dari satu tulisan atau bila ada urutan cek lalu tulis yang harus konsisten.
- `ProsesUpload.php` memakai transaksi dan `rollBack()` bila `Throwable` terjadi.
- Untuk edit yang melakukan cek duplikat lalu update, gunakan transaksi atau pastikan ada kendali unik di database. Kode Allergen saat ini melakukan cek dan update tanpa transaksi.
- Bersihkan file sementara atau logo yang sudah terunggah bila proses gagal.
- Log error dengan `error_log()` dan prefix fitur, misalnya `[Allergen create]`. Jangan kirim detail exception kepada klien.

5.3 Waktu
- Simpan waktu dalam UTC dengan `gmdate('Y-m-d H:i:s')`.
- Insert mengisi `createAt`, `updateAt`, `createBy`, dan `updateBy`.
- Update mengisi `updateAt` dan `updateBy`, bukan `createAt`.
- Saat menampilkan waktu, konversi dari UTC ke `$_SESSION['SessionUserTimezone']` dengan `DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $value, new DateTimeZone('UTC'))`, lalu `setTimezone()` dan format `d/m/Y H:i T`.
- Bila zona waktu tidak valid atau kosong, fallback ke `UTC`. Bila nilai kosong, tampilkan `-`.
- Terapkan konversi yang sama di semua tampilan yang menampilkan waktu. `FormHapus.php` saat ini menampilkan waktu mentah dan tidak konsisten dengan `FormDetail.php`.
- Ekspor boleh menampilkan UTC, namun beri label atau keterangan agar jelas.

---

## 6. PHP — escaping dan respons

6.1 HTML
- Selalu escape nilai dinamis dengan `allergenEscape()` sebelum menempatkan di HTML.
- Untuk teks yang boleh punya baris baru, gunakan `nl2br(allergenEscape($value))`.
- Cast ID ke integer sebelum dipakai di atribut `data-id` atau value input.
- Jangan menampilkan nilai database tanpa escape, termasuk di modal dan tabel.
- Respons AJAX berbasis HTML (`Form*`, `Tabel*`) mengakhiri dengan `exit` setelah output.

6.2 JSON
- Gunakan `allergenJson()` sebagai satu-satunya cara keluar JSON.
- Format umum: `['status' => 'success'|'error', 'message' => '...']`.
- Impor boleh menambah `summary` dan `results` untuk detail per baris.
- Jangan mengembalikan exception, stack trace, atau nama file intern kepada klien.

6.3 Unduhan
- Bersihkan buffer dengan `while (ob_get_level() > 0) { ob_end_clean(); }`.
- Set header konten, `Content-Disposition` dengan nama file, dan `Cache-Control` sesuai kebutuhan.
- Tulis ke `php://output` dengan writer library.
- Tangkap `Throwable`, log, kirim HTTP 500, dan pesan generik.
- Gagal akses unduhan sebaiknya memakai HTTP 403. `ProsesExport.php` memakai pola ini; proses JSON lain memakai respons JSON dengan status error.

6.4 JavaScript inline
- Jangan menulis JavaScript di dalam PHP atau HTML, termasuk `onclick`, `onchange`, atau string JavaScript di dalam atribut.
- Event ditangani di file JS dengan delegation atau binding yang jelas.
- Kode Allergen masih memiliki satu `onclick` pada dropzone unggah. Ini melanggar ketentuan tanpa inline JS; ganti saat menyentuh bagian tersebut.

---

## 7. JavaScript — struktur dan gaya

7.1 Struktur
- Bungkus dengan `$(document).ready(function () { ... });` atau `$(function () { ... });`.
- Gunakan fungsi bernama untuk alur utama, misalnya `TabelAlergen()` dan `tampilkanToastSukses(pesan)`.
- Bagi file dengan banner block, misalnya `// FUNCTION BLOCK`, `// EVENT BLOCK`, dan banner fitur seperti `// TAMBAH REFERENSI ALERGEN`.
- Pisahkan fungsi helper, event, dan inisialisasi. Inisialisasi tabel biasanya di akhir blok event atau setelah fungsi didefinisikan.
- Indentasi 4 spasi, kurung kurawal gaya K&R, titik koma, dan pemakaian `const`/`let` yang konsisten. Hindari `var` di kode baru.

7.2 Binding event
- Untuk elemen statis halaman, binding langsung dengan `$('#id').on(...)` diterima.
- Untuk elemen yang dihasilkan AJAX atau dimasukkan ke modal, pakai delegasi `$(document).on('event', 'selector', handler)`.
- Gunakan selector yang semispesifik mungkin, tetapi tetap menargetkan kontributor fitur, bukan kelas generik global.
- Bersihkan atau reset state modal saat dibuka dan ditutup agar data lama tidak tertinggal.

7.3 AJAX
- Gunakan `$.ajax` dengan `url`, `type`, `data`, `dataType: 'json'`, dan bila mengirim file, `data: new FormData(form)` plus `processData: false` dan `contentType: false`.
- Untuk form biasa tanpa file, `$(this).serialize()` dapat dipakai.
- Sebelum request: kosongkan area notifikasi, simpan HTML tombol asli, nonaktifkan tombol, dan tampilkan indikator loading.
- Saat berhasil: kembalikan tombol. Jika `response.status === 'success'`, bersihkan notifikasi, reset form, tutup modal, tampilkan toast, dan muat ulang tabel.
- Saat gagal aplikasi: tampilkan `response.message` dalam alert danger.
- Saat error jaringan/server: kembalikan tombol dan tampilkan pesan generik.
- Kembalikan tombol di jalur sukses maupun gagal. Preferred: gunakan callback `complete` agar tidak duplikat.
- Tambahkan penanganan gagal (`fail` atau `error`) untuk permintaan yang menampilkan HTML, seperti detail dan edit. Kode Allergen saat ini belum memakainya.
- Jangan menyisipkan pesan server ke HTML dengan template literal lalu `innerHTML`. Gunakan objek DOM dan `.text()`.

7.4 Tabel dan paging
- Tampilkan `blur-loading` saat request dan kembalikan setelah selesai.
- Parsip metadata `data-page-count` dan `data-current-page` dari baris pertama respons.
- Perbarui teks info halaman, nilai input halaman, dan estado tombol sebelumnya/berikutnya.
- Reset halaman ke 1 saat filter submit atau data baru berhasil disimpan.
- Jangan menerima argumen fungsi yang tidak dipakai. `TabelAlergen(0)` di pagination memanggil fungsi tanpa argumen; hapus angka tersebut.

7.5 Dropdown dan dropzone
- Pindahkan `.dropdown-menu` ke `<body>` saat `show.bs.dropdown` agar tidak terpotong overflow, simpan placeholder sebagai comment node, dan kembalikan pada `hidden.bs.dropdown`.
- Gunakan key data unik untuk menandai menu yang sedang dipindah, dan cek duplikat agar tidak memindahkan dua kali.
- Dropzone: input file tersembunyi, dropzone bisa diklik, `dragover`/`dragleave` menandai area, `drop` memakai `DataTransfer` untuk memasukan file, dan `change` memperbarui teks nama file.
- Bila dropzone diklik lewat JavaScript, jangan memakai `onclick` di HTML.

7.6 Notifikasi dan toast
- Gunakan toast halaman utama untuk keberhasilan, dengan helper yang membaca `#toastSuccess` dan `#toastMessage`.
- Gunakan div notifikasi per form untuk error, misalnya `#NotifikasiTambah`, `#NotifikasiEdit`, `#NotifikasiHapus`, dan `#NotifikasiUpload`.
- Alert berhasil memakai `alert-success`, alert gagal `alert-danger`, dan peringatan `alert-warning`.
- Isi notifikasi dengan `.text()` atau pembuatan elemen, bukan HTML string yang berisi data server.

---

## 8. HTML — halaman, modal, dan form

8.1 Halaman
- Gunakan `<section id="ViewNoun" data-feature-view="slug">` sebagai pembungkus.
- Header halaman memuat judul `h1.page-title` dengan tautan, breadcrumb, dan toolbar.
- Toolbar memuat dropdown Impor/Ekspor bila relevan, tombol Filter, dan tombol Tambah.
- Data dibungkus card dengan header, body berisi tabel yang bisa scroll, dan footer berisi informasi halaman serta tombol paginasi.
- Header tabel memakai `thead.table-light`, kolom teks diarahkan sesuai fungsi, dan kolom aksi di tengah.
- Badan tabel memakai `tbody` dengan id yang dipakai JavaScript, dan baris pengantrian "Memuat data...".

8.2 Modal
- Gunakan Bootstrap 5: `modal fade`, `modal-dialog` sesuai ukuran, `modal-content`.
- Gunakan `data-bs-backdrop="static"` bila modal tidak boleh ditutup dengan klik luar.
- Judul memakai ikon dan teks yang jelas. Tombol tutup memakai `btn-close` dan `aria-label`.
- Form modal memakai id unik dengan awalan `Proses`, `action="javascript:void(0);"`, dan `autocomplete="off"`.
- Body memuat field, area notifikasi, dan placeholder loading.
- Footer memuat tombol proses dan tombol batal/tutup. Ikon dan teks dipisahkan spasi; tombol proses di kiri, batal di kanan.
- Ukuran modal mengikuti isi: `modal-md` untuk ringkas, `modal-lg` untuk form/data sedang, `modal-xl` atau `modal-fullscreen` untuk data besar/tabel.

8.3 Form
- Form singkat sampai sekitar 5 parameter memakai label dan input vertikal (`.col-12`).
- Form banyak memakai posisi horizontal dengan label `.col-4` dan kontrol `.col-8`.
- Label memakai `form-label` dan `for` yang sama dengan `id` kontrol.
- Field wajib memakai `required` dan tanda `<span class="text-danger">*</span>` pada label.
- Sediakan `maxlength` sesuai batas data, placeholder bila membantu, dan teks bantuan dengan `small.form-text.text-muted`.
- Input file memakai input tersembunyi dan dropzone khusus; jangan memakai `onclick` di markup.
- Notifikasi dibungkus div terpisah dan dikosongkan saat modal dibuka atau sebelum request.

8.4 Pemisahan concerns
- Markup tidak memuat logika bisnis. Data diambil lewat AJAX atau server-side yang jelas.
- JavaScript tidak disisipkan dalam PHP/HTML.
- CSS kelas mengikuti konvensi Bootstrap plus kelas fitur, misalnya `app-card`, `app-card-header`, `app-table-wrap`, `dropzone-alergen`.
- Hindari duplikasi besar antar file. Peta label kategori, format tanggal, dan teks yang sama sebaiknya diletakkan di `Common.php` atau satu helper.

---

## 9. Konvensi nama dan id

| Kategori | Pola | Contoh |
|----------|------|--------|
| File proses | `Proses{Noun}.php` | `ProsesTambah.php` |
| File form HTML | `Form{Noun}.php` | `FormDetail.php` |
| File tabel | `Tabel{Noun}.php` | `TabelReferensiAlergen.php` |
| File modal | `Modal{Noun}.php` | `ModalAllergen.php` |
| File JavaScript | `{Noun}.js` | `Allergen.js` |
| ID form proses | `Proses{Noun}` | `ProsesTambah` |
| ID tombol | `Button{Noun}` | `ButtonTambah` |
| ID wadah form AJAX | `Form{Noun}` | `FormDetail` |
| ID notifikasi | `Notifikasi{Noun}` | `NotifikasiEdit` |
| ID tabel | `tabel_{noun}` | `tabel_alergen` |
| ID paginasi | `{prefix}_page_info`, `{prefix}_page_filter`, `{prefix}_previous_page`, `{prefix}_next_page` | `page_info`, `page_filter` |
| ID modal | `Modal{Noun}` | `ModalDetail` |
| Field PHP | `snake_case` | `id_alergi_alergen`, `kategori_alergen` |
| Kolom database | Sesuai skema, sering camelCase | `AllergenId`, `allergenCategory` |
| Nama fitur izin | Bahasa Inggris | `List Allergen` |

Perhatikan pemisahan: field form dan nama fungsi memakai `snake_case`, kolom database bisa `camelCase`. Peta ini harus eksplisit di dalam kode, bukan diasumsikan.

---

## 10. Anti-pola pada kode Allergen yang tidak sebaiknya diwarisi

1. `onclick` inline pada dropzone unggah di `ModalAllergen.php`.
2. Tidak ada token CSRF di form Allergen, berbeda dengan pola CSRF di fitur lain. Jika kebijakan proyek mewajibkan CSRF, semua POST wajib membawa token dan server memverifikasinya.
3. Peta label kategori ditulis ulang di `FormDetail`, `FormHapus`, `TabelReferensiAlergen`, dan `ProsesExport`.
4. `FormHapus` menampilkan `createAt`/`updateAt` tanpa konversi zona waktu, sedangkan `FormDetail` melakukan konversi.
5. Docblock hanya ada di `Proses*.php`, sedangkan `Form*`, `Tabel*`, dan `Common.php` tidak.
6. `Allergen.php` memakai indentasi 4 spasi di dalam blok PHP dan spasi trailing, tidak konsisten dengan halaman lain.
7. Pemakaian `var`, `let`, dan `const` bercampur di `Allergen.js`.
8. Pesan error server disisipkan lewat template literal ke `innerHTML`.
9. Permintaan detail, edit, dan hapus tidak memakai penanganan `fail`/`error`.
10. `ProsesUpload` memakai indeks kolom berbasis posisi template dan hanya mengecek ekstensi, tanpa ukuran/MIME yang kuat.
11. Cek duplikat dan update dilakukan tanpa transaksi pada `ProsesEdit`.
12. Nama fungsi `TabelAlergen(0)` memakai argumen yang tidak dipakai.
13. Komentar masih menyimpan typo dan konteks lama, seperti "Handdle", "Pagging", "Belulum", dan "Submit Pencarian Kunjungan".
14. `ProsesExport` mengembalikan teks biasa saat akses ditolak, sedangkan alur lain memakai JSON.

---

## 11. Checklist sebelum menyelesaikan pekerjaan

- [ ] Izin fitur diperiksa di sisi server dengan nama fitur yang benar.
- [ ] Semua input dibaca lewat helper atau di-cast dan divalidasi.
- [ ] Enum, panjang, dan format divalidasi; ID valid dan minimal 1.
- [ ] Seluruh query memakai prepared statement; `ORDER BY` dan `LIMIT` tidak berasal dari input mentah.
- [ ] Transaksi dipakai bila perlu, dengan `rollBack()` dan pembersihan file bila gagal.
- [ ] Waktu disimpan UTC dan ditampilkan dengan zona waktu pengguna secara konsisten.
- [ ] Seluruh output HTML di-escape; ID di-cast integer; JSON memakai helper.
- [ ] Respons mengikuti format `status` dan `message`; detail import menyertakan ringkasan dan per baris bila relevan.
- [ ] JS memakai `$(document).ready`, delegation untuk elemen dinamis, pola AJAX konsisten, dan tombol pulih setelah request.
- [ ] Tidak ada JavaScript inline di PHP/HTML.
- [ ] Nama file, id form, id tombol, dan id notifikasi mengikuti konvensi.
- [ ] Komentar section dan komentar blok ditulis dalam Bahasa Indonesia dan sesuai isi.
- [ ] Dokumentasi fitur diperbarui bila ada perubahan perilaku atau antrean.
