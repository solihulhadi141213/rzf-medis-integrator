# Style Rules
Berikut ini adalah aturan penting yang harus dipatuhi dalam membuat tampilan pada project ini.
Aturan ini berlaku secara global tanpa terkecuali, dengan tujuan untuk membuat tampilan yang konsisten dan mudah dikembangkan.

## Pilot Project
Jadikan `_Page\Allergen` sebagai contoh acuan atau Pilot Project untuk fitur lainnya.

## Aturan Global
- Tombol menyertakan title jika membutuhkan keterangan lebih terkait tujuan dan fungsi tombol tersebut.
- Gunakan tag i `<i>Text</i>` untuk semua parameter, label dan text dengan istilah asing.

## Halaman Feature
Halaman feature umumnya diawali dengan menampilkan judul fitur, breadcrumb, Tombol Filter, Tombol Tambah dan Card yang menampilkan data.

### Judul Feature
Judul Feature dibuat dengan tampilan cetak tebal agar user mengetahui posisi dirinya sekarang.
Berikut ini cara menampilkan judul feature.
```
<h1 class="page-title">
    <a href="">Judul Feature</a>
</h1>
```
**Keterangan :** Komponen `<a></a>` pada judul feature bertujuan agar judul feature dapat di click sebagai perilaku kebiasaan user melakukan reload halaman.

### Breadcrumb
Bertujuan agar user mengetahui fitur induk yang digunakan. 
Berikut ini format script standar yang digunakan untuk tampilan **Breadcrumb**.
```
<nav class="page-breadcrumb" aria-label="Breadcrumb">
    <span>Fitur Induk</span>
    <i class="bi bi-chevron-right" aria-hidden="true"></i>
    <span class="current">Fitur Anak</span>
</nav>
```

### Tombol Tambah, Filter, Export/Import
Tombol tambah, filter dan export/import pada umumnya diletakan sejajar Breadcrumb atau di atas card yang menampilkan data.
Masing-masing tombol dibedakan tampilannya agar user memahami dengan cepat apa fungsi dan kegunaannya.
Selain Tombol Tambah, Filter, Export/Import memungkin sebuah halaman memiliki tombol lain dengan tujuan lain, namun secara umum tampilannya konsisten :
```
<div class="d-flex align-items-center gap-2 flex-wrap">
    <div class="dropdown">
        <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="dropdown" aria-label="Impor atau ekspor data">
            <i class="bi bi-filetype-xlsx me-1" aria-hidden="true"></i>Impor / Ekspor
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li>
                <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#ModalDownload">
                    <i class="bi bi-download me-2" aria-hidden="true"></i>Ekspor data
                </button>
            </li>
            <li>
                <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#ModalUpload">
                    <i class="bi bi-upload me-2" aria-hidden="true"></i>Impor data
                </button>
            </li>
        </ul>
    </div>
    <button type="button" class="btn toolbar-btn toolbar-btn-muted" data-bs-toggle="modal" data-bs-target="#ModalFilter" title="Filter data">
        <i class="bi bi-search me-1" aria-hidden="true"></i>Filter
    </button>
    <button type="button" class="btn toolbar-btn toolbar-btn-primary" data-bs-toggle="modal" data-bs-target="#ModalTambah" title="Tambah data">
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Allergen
    </button>
</div>
```
**Keterangan :** 
- Setiap tombol yang memerlukan keterangan lebih, disertakan pada title agar user memahami apa fungsinya.
- Tombol tambah disesuaikan dengan nama fitur, misalnya fitur pasien maka tulisan pada tombolnya adalah "Tambah pasien".

## Card Tabel Data
Card table berfungsi sebagai pembungkus data yang menampilkan judul data, struktur tabel dan pagging.
Berikut ini adalah struktur umum card tabel tersebut :
```
    <div class="card app-card allergen-card">
        <div class="card-header app-card-header">
            <h2 class="card-title app-card-title mb-0">Judul Data(Misalnya : Data Allergen)</h2>
        </div>
        <div class="card-body app-card-body">
            <div class="table-responsive app-table-wrap">
                <table class="table table-hover table-sm align-middle mb-0 app-table">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="text-center"><b>No</b></th>
                            <th scope="col"><b>Nama</b></th>
                            <th scope="col"><b>Alamat</b></th>
                            <th scope="col" class="text-center"><b><i>Status</i></b></th>
                            <th scope="col" class="text-center"><b>Opsi</b></th>
                        </tr>
                    </thead>
                    <tbody id="tabel_data">
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Memuat data...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer app-card-footer">
            <div class="row align-items-center g-2">
                <div class="col-6">
                    <small id="page_info" class="text-muted">0 / 0</small>
                </div>
                <div class="col-6 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-page-nav" id="previous_page" aria-label="Halaman sebelumnya">
                        <i class="bi bi-chevron-left" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn btn-page-nav" id="next_page" aria-label="Halaman berikutnya">
                        <i class="bi bi-chevron-right" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
``` 
**Keterangan :**
- Judul data merepresentasikan data tabel yang akan ditampilkan.
- Bagian thead menampilkan header tabel, posisi text menyesuaikan fungsional informasi. Misalnya untuk Status dan Opsi akan diletakan di tengah.
- tbody akan menampilkan row data,
- colspan menyesuaikan jumlah kolom

## Modal
- Modal difungsikan untuk menampilkan form, menampilkan data optional dan berbagai informasi yang akan diproses pada halaman yang sama.
- Semua modal wajib menyertakan atribut `data-bs-backdrop="static"`.

### Ukuran Modal
Ukuran modal mengikuti fungsional konten yang akan ditampilkan didalamnya.
- `modal-md` : Digunakan untuk menampilkan data ringkas (singkat), Menampilkan Form singkat (<= 5 parameter)
- `modal-lg` : Berfungsi menampilkan form besar (banyak), dan data besar.
- `modal-xl` : Berfungsi menampilkan tabel, form besar (banyak), dan data besar.
- `modal-fullscreen` : Berfungsi menampilkan tabel dan data besar.

### Tombol Modal
- Tombol submit, konfirmasi atau proses diletakan di sebelah kiri.
- Tombol Batal, Tutup, atau Reset diletakan di Kanan.
Contoh :
```
    <div class="modal-footer">
        <button type="submit" class="btn btn-simpan btn-rounded">
            <i class="bi bi-check"></i> Tampilkan
        </button>
        <button type="button" class="btn btn-batal btn-rounded" data-bs-dismiss="modal">
            <i class="bi bi-x-circle"></i> Tutup
        </button>
    </div>
```
**Modal Berdasarkan Fungsinya :**
- Modal Tambah Data : Modal yang menampilkan form untuk menambah data.
  - Apabila form banyak dan memerlukan input yang banyak, maka gunakan modal-md, modal-lg atau modal-xl
  - Apabila form sedikit, gunakan modal-md
  - Setiap kali proses berhasil, sistem akan menutup modal ini.
- Modal Edit Data : Modal yang menampilkan form untuk edit data
  - Apabila form banyak dan memerlukan input yang banyak, maka gunakan modal-md, modal-lg atau modal-xl
  - Apabila form sedikit, gunakan modal-md
  - Setiap kali proses berhasil, sistem akan menutup modal ini.
- Modal Detail Data : Modal yang menampilkan informasi detail data
- Modal Delete Data : 
  ` Modal yang menampilkan detail data yang akan dihapus beserta redaksi konfirmasi "Apakah Anda Yakin Akan Menghapus Data Ini?"
  - Sebelum redaksi konfirmasi hapus, sertakan preview informasi detail data (tidak perlu semua ditampilkan)
- Modal Tabel Data : Modal yang menampilkan tabel data.

## Form
Aturan tampilan form meliputi penggunaan posisi form, label, dan tipe form.

### Penggunaan Posisi Form
- Untuk Form singkat (<= 5 Parameter) gunakan label dan form secara vertikal. Contohnya :
```
<div class="row mb-3">
    <div class="col-12">
        <label for="nama_alergen">Nama/Jenis Alergen</label>
        <input type="text" name="nama_alergen" id="nama_alergen" class="form-control" required>
    </div>
</div>
<div class="row mb-3">
    <div class="col-12">
        <label for="code_alergen">Kode Alergen (<i>Code</i>)</label>
        <input type="text" name="code_alergen" id="code_alergen" class="form-control">
    </div>
</div>
<div class="row mb-3">
    <div class="col-12">
        <label for="display_alergen">Deskripsi (<i>Display</i>)</label>
        <input type="text" name="display_alergen" id="display_alergen" class="form-control">
    </div>
</div>
<div class="row mb-3">
    <div class="col-12">
        <label for="system_alergen">Referensi (<i>System</i>)</label>
        <input type="text" name="system_alergen" id="system_alergen" class="form-control" value="http://snomed.info/sct">
    </div>
</div>
```

- Untuk Form Besar (>5 Parameter) gunakan label dan form secara horizontal. Contohnya :
```
<div class="row mb-3">
    <div class="col-4">
        <label for="batas">Limit</label>
    </div>
    <div class="col-8">
        <select name="batas" id="batas" class="form-control">
            <option value="5">5</option>
            <option selected value="10">10</option>
            <option value="25">25</option>
            <option value="50">50</option>
            <option value="100">100</option>
            <option value="250">250</option>
            <option value="500">500</option>
        </select>
    </div>
</div>
<div class="row mb-3">
    <div class="col-4">
        <label for="OrderBy">Dasar Urutan</label>
    </div>
    <div class="col-8">
        <select name="OrderBy" id="OrderBy" class="form-control">
            <option value="">Pilih</option>
            <option value="allergenCategory">Kategori</option>
            <option value="allergenName">Alergen</option>
            <option value="allergenCode">Code</option>
            <option value="allergenDisplay">Display</option>
        </select>
    </div>
</div>
<div class="row mb-3">
    <div class="col-4">
        <label for="ShortBy">Tipe Urutan</label>
    </div>
    <div class="col-8">
        <select name="ShortBy" id="ShortBy" class="form-control">
            <option value="ASC">A To Z</option>
            <option selected value="DESC">Z To A</option>
        </select>
    </div>
</div>
<div class="row mb-3">
    <div class="col-4">
        <label for="keyword_by">Dasar Pencarian</label>
    </div>
    <div class="col-8">
        <select name="keyword_by" id="keyword_by" class="form-control">
            <option value="">Pilih</option>
            <option value="allergenCategory">Kategori</option>
            <option value="allergenName">Alergen</option>
            <option value="allergenCode">Code</option>
            <option value="allergenDisplay">Display</option>
        </select>
    </div>
</div>
Seterusnya sampai lebih dari 5 Form
```

### Label Form
- Label form selalu menggunakan atribut "for" dengan nilai atribut menyesuaikan id form.
- Untuk Form Mandatory, maka selalu menyertakan `<span class="text-danger">*</span>` pada bagian akhir label nya.

### Tipe Form
- Tipe text berfungsi menyimpan data text, sertakan placeholder untuk mempermudah user mengetahui cara pengisian.
- Tipe number, berfungsi menyimpan data decimal atau angka bilangan bulat, sertakan atribut min, step dan max (jika diperlukan)
- Gunakan pustaka Select2 dalam kondisi tertentu.
- Untuk form type file, gunakan DROPZONE.