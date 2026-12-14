# Skill: Menulis Kode dengan Gaya Fitur Allergen

Gunakan skill ini saat menambah atau mengubah kode di `_Page/Allergen`, atau saat fitur baru mengikuti pola halaman tabel plus modal dan AJAX.

Dokumen aturan utama: `.agent/Allergen.CodingRules.md`. Dokumen ini adalah ringkasan praktis untuk agent, bukan pengganti aturan.

Sumber lain yang tetap berlaku: `.agentrules`, `.agent/style.rules.md`, `README.md`, dan kode nyata pada fitur yang dijadikan acuan.

---

## 1. Prinsip yang wajib dipatuhi

1. Penulisan prosedural: akses, ambil input, validasi, proses database, response. Alur dari atas ke bawah.
2. Hindari OOP menyeluruh. Kelas hanya untuk kasus kecil seperti exception.
3. Setiap blok logis diberi komentar section dalam Bahasa Indonesia, misalnya `// ---------- Akses ----------`.
4. Indentasi 4 spasi untuk PHP dan JavaScript; HTML 4 spasi per tingkat.
5. Nama file, nama fungsi, dan id mengikuti konvensi fitur yang ada.
6. Jangan menambah fitur, folder, atau file baru tanpa izin developer.
7. Jangan menambahkan perilaku yang tidak diminta.

---

## 2. Pola PHP

### 2.1 File proses

```php
<?php
/**
 * ProsesNama.php
 * Deskripsi singkat fungsi dalam Bahasa Indonesia.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!allergenHasAccess('Create Allergen')) {
    allergenJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
$name = allergenInput('nama_field');

// ---------- Validasi Input ----------
if (!$id || $id < 1 || $name === '') {
    allergenJson(['status' => 'error', 'message' => 'ID dan nama wajib diisi.']);
}

// ---------- Proses Database ----------
try {
    // query prepared, cek duplikat bila perlu
    allergenJson(['status' => 'success', 'message' => 'Data berhasil disimpan.']);
} catch (Throwable $exception) {
    error_log('[Fitur action] ' . $exception->getMessage());
    allergenJson(['status' => 'error', 'message' => 'Gagal menyimpan data.']);
}
```

Ketentuan:
- `Common.php` memuat koneksi, sesi, helper, dan buffer output.
- Selalu cek izin lebih dulu.
- Gunakan `allergenInput()` untuk string, `filter_var(..., FILTER_VALIDATE_INT)` untuk ID.
- Validasi enum dengan daftar eksplisit, panjang dengan `mb_strlen`, dan format dengan filter bawaan.
- Nilai opsional kosong disimpan sebagai `NULL`.
- Gunakan prepared statement. `ORDER BY` memakai peta kolom yang diizinkan, `LIMIT`/`OFFSET` memakai `PDO::PARAM_INT`.
- Transaksi dipakai bila ada beberapa tulisan atau urutan cek-tulis. Lakukan `rollBack()` dan bersihkan file bila gagal.
- Simpan waktu UTC dengan `gmdate('Y-m-d H:i:s')`, isi `createAt`/`updateAt` dan `*By` sesuai jenis operasi.
- Tampilkan waktu dengan konversi UTC ke `$_SESSION['SessionUserTimezone']`, format `d/m/Y H:i T`, fallback `UTC`, dan `-` bila kosong.
- Escape semua output HTML dengan `allergenEscape()`; teks multiline memakai `nl2br` setelah escape.
- ID di-cast integer sebelum dipakai di atribut HTML.
- JSON hanya melalui `allergenJson()` dengan kunci `status` dan `message`.
- Log error dengan `error_log()` dan prefix fitur; jangan kirim detail exception ke klien.

### 2.2 File HTML AJAX

- `FormNama.php` dan `TabelNama.php` hanya menghasilkan fragmen HTML, lalu `exit`.
- Ambil data dengan helper, validasi ID, dan cek izin.
- Gunakan short echo `<?= allergenEscape($value) ?>`.
- Tabel harus bisa membawa metadata paging pada baris pertama: `data-page-count` dan `data-current-page`.
- Form edit dan detail memakai hidden input ID yang di-cast integer.
- Jangan memuat JavaScript di dalam file PHP/HTML.

---

## 3. Pola JavaScript

### 3.1 Struktur

- Bungkus dengan `$(document).ready(function () { ... });`.
- Gunakan fungsi bernama untuk alur utama dan toast.
- Bagi blok dengan banner komentar, misalnya fitur tambah, edit, hapus, unggah.
- Delegasi untuk elemen hasil AJAX: `$(document).on('click', '.modal_edit', handler)`.
- Binding langsung untuk elemen statis halaman.
- Gunakan `const`/`let` secara konsisten; hindari `var` di kode baru.
- Indentasi 4 spasi dan titik koma.

### 3.2 Pola AJAX

```js
$(document).on('submit', '#ProsesNama', function (event) {
    event.preventDefault();

    const button = $('#ButtonNama');
    const modal = $('#ModalNama');
    const notifikasi = $('#NotifikasiNama');
    const buttonText = button.html();
    const formData = new FormData(this);

    notifikasi.html('');
    button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Loading...');

    $.ajax({
        url: '_Page/Allergen/ProsesNama.php',
        type: 'POST',
        data: formData,
        dataType: 'json',
        processData: false,
        contentType: false,
        success: function (response) {
            button.prop('disabled', false).html(buttonText);

            if (response.status === 'success') {
                notifikasi.html('');
                modal.modal('hide');
                tampilkanToastSukses(response.message);
                TabelNama();
            } else {
                notifikasi.append($('<div>').addClass('alert alert-danger').text(response.message));
            }
        },
        error: function () {
            button.prop('disabled', false).html(buttonText);
            notifikasi.append($('<div>').addClass('alert alert-danger').text('Terjadi kesalahan pada server.'));
        }
    });
});
```

Ketentuan:
- Simpan HTML tombol asli, nonaktifkan tombol, dan tampilkan indikator loading.
- Kembalikan tombol di jalur sukses maupun gagal. Idealnya gunakan `complete` agar tidak duplikat.
- Untuk form tanpa file, `data: $(this).serialize()` dapat dipakai.
- Jangan menyisipkan pesan server ke `innerHTML`; gunakan objek DOM dan `.text()`.
- Tambahkan penanganan gagal untuk permintaan HTML seperti detail, edit, dan hapus.
- Setelah berhasil: reset form, tutup modal, toast, dan muat ulang tabel. Untuk tambah, reset filter dan halaman ke 1.
- Untuk filter, reset halaman ke 1, sembunyikan modal, lalu muat ulang tabel.

### 3.3 Tabel dan paginasi

- Tambahkan kelas `blur-loading` dan beri transisi opacity saat memuat.
- Parsip `data-page-count` dan `data-current-page` dari baris pertama respons.
- Perbarui teks info halaman, nilai input halaman, dan estado tombol sebelumnya/berikutnya.
- Tangani nilai `NaN` dan kembalikan ke 0 bila metadata tidak valid.
- Hapus pemanggilan argumen yang tidak dipakai, seperti `TabelAlergen(0)`.

### 3.4 Dropdown dan dropzone

- Pindahkan menu dropdown ke `<body>` pada `show.bs.dropdown`, simpan placeholder comment, dan kembalikan pada `hidden.bs.dropdown`.
- Cegah pemindahan ganda dengan key data unik.
- Dropzone memakai input tersembunyi, klik dropzone membuka dialog file, `dragover`/`dragleave` memberi tanda, dan `drop` memakai `DataTransfer`.
- Perbarui teks dropzone dengan nama file dan kembalikan teks awal bila input dikosongkan.
- Jangan memakai `onclick` di HTML; ikat lewat JavaScript.

---

## 4. Pola HTML

### 4.1 Halaman

- Gunakan `<section id="ViewNoun" data-feature-view="slug">`.
- Header memuat judul dengan tautan, breadcrumb, dan toolbar.
- Toolbar memuat dropdown impor/ekspor bila perlu, filter, dan tambah.
- Data memakai card dengan header, body berisi tabel yang bisa scroll, dan footer berisi informasi halaman serta paginasi.
- Header tabel memakai `thead.table-light`; kolom aksi di tengah.
- Badan tabel memakai id dan baris pengantrian "Memuat data...".

### 4.2 Modal dan form

- Gunakan Bootstrap 5 dan `data-bs-backdrop="static"` bila perlu.
- Pilih ukuran modal sesuai isi: `modal-md`, `modal-lg`, `modal-xl`, atau `modal-fullscreen`.
- Form modal memakai id `ProsesNama`, `action="javascript:void(0);"`, dan `autocomplete="off"`.
- Label memakai `form-label` dan `for` yang sama dengan `id`.
- Field wajib memakai `required` dan tanda bintang merah.
- Form singkat memakai kolom penuh; form banyak memakai label `col-4` dan kontrol `col-8`.
- Sediakan teks bantuan dan `maxlength` sesuai batas data.
- Input file memakai input tersembunyi dan dropzone, tanpa `onclick` inline.
- Footer memuat tombol proses di kiri dan batal/tutup di kanan, dengan ikon dan teks dipisahkan spasi.
- Sediakan div notifikasi terpisah per form dan kosongkan saat modal dibuka atau sebelum request.

### 4.3 Larangan

- Tanpa JavaScript inline, termasuk `onclick`, `onchange`, dan string script di dalam PHP/HTML.
- Tanpa keluaran HTML tanpa escape.
- Tanpa logika bisnis yang kompleks di dalam markup.
- Tanpa duplikasi peta label atau format tanggal yang bisa ditangani helper.

---

## 5. Yang harus dihindari

1. `onclick` inline pada dropzone atau elemen lain.
2. Form tanpa CSRF bila kebijakan proyek mewajibkan CSRF. Allergen saat ini belum memakai CSRF; ini harus diputuskan dan konsisten.
3. Duplikasi peta label kategori di banyak file.
4. `FormHapus` yang menampilkan waktu mentah sementara `FormDetail` mengonversi zona waktu.
5. Docblock yang hanya ada pada file proses.
6. Indentasi dan spasi trailing yang tidak konsisten.
7. Campur `var`, `let`, dan `const`.
8. Pesan server yang disuntikkan ke `innerHTML`.
9. Permintaan HTML tanpa penanganan `fail`/`error`.
10. Upload yang hanya mengecek ekstensi tanpa ukuran dan MIME yang memadai.
11. Cek duplikat dan update tanpa transaksi.
12. Argumen fungsi yang tidak dipakai.
13. Komentar typo atau konteks lama.
14. Respons teks biasa pada saat sistem lain memakai JSON.

---

## 6. Urutan kerja agent

1. Baca `.agent/Allergen.CodingRules.md`, `.agentrules`, `.agent/style.rules.md`, dan file fitur yang tersedia.
2. Tentukan jenis file yang dibutuhkan: halaman, modal, form HTML, tabel, proses, atau helper.
3. Tulisan dulu daftar field, nama id, nama file, dan alur permintaan.
4. Terapkan pola PHP, lalu HTML, lalu JavaScript.
5. Uji skenario: sukses, validasi gagal, duplikat, data tidak ditemukan, gagal database, dan bila relevan unggah/ekspor atau data yang terkait foreign key.
6. Jalankan checklist di bawah.
7. Perbarui README bila ada perubahan fitur atau perilaku pengguna.

---

## 7. Checklist singkat

- [ ] Izin fitur diperiksa di sisi server.
- [ ] Input dibaca, di-cast, dan divalidasi; enum dan panjang sesuai skema.
- [ ] Query prepared; `ORDER BY` dan `LIMIT` aman dari input mentah.
- [ ] Transaksi dan pembersihan file bila gagal.
- [ ] Waktu UTC saat simpan dan zona waktu pengguna saat tampil.
- [ ] Output HTML di-escape; JSON memakai helper.
- [ ] Respons konsisten dan tidak membocorkan detail internal.
- [ ] JS memakai pola AJAX konsisten, tombol pulih, dan penanganan gagal.
- [ ] Tidak ada JavaScript inline.
- [ ] Nama file dan id mengikuti konvensi.
- [ ] Komentar section dan blok sesuai isi, dalam Bahasa Indonesia.
- [ ] Dokumentasi diperbarui bila perilaku berubah.
