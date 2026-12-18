# Inpatient
Merupakan fitur untuk mengelola data master **Kelas Ruang Inap** pada tabel :
- `inpatient_class`
- `inpatient_room`
- `inpatient_bed`

## Instruksi Penting
Jujur, Tidak Mengira-ngira, Akurat, Presisi.

## Tahapan Pengembangan
Referensi Yang Dapat Digunakan :
- `.agentrules`                   : sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- `DB/service_feature.json`       : untuk memahami referensi ijin akses fitur.
- `.agent/Allergen.CodingRules.md`: untuk memahami aturan penulisan coding.
- `.agent/Allergen.CodingSkill.md`: untuk memahami kemampuan penulisan script yang benar.
- `DB/schema.sql`                 : untuk memahami struktur tabel pada database.
- `_Page\Wilayah`                 : Fitur dengan model yang hampir sama.

## Persiapan
- Pastikan fitur ditulis di `_Page/Inpatient`
- Membuat halaman utama di `_Page/Inpatient/Inpatient.php` yang berisikan :
  - Tombol Export
  - Tombol Pencarian : Berfungsi melakukan pencarian kelas, ruangan atau tempat tidur
  - Tabs Kelas Rawat Inap
    - Muncul sebagai Tabs default pada saat halaman pertama kali ditampilkan.
    - Menampilkan Card Tabel Data dari `inpatient_class`
    - Tombol Tambah Kelas Inap
  - Tabs Ruang Rawat
    - Hanya muncul jika kelas rawat inap dipilih
    - Menampilkan Card Tabel Data dari `inpatient_room` Berdasarkan Kelas Rawat Inap yang Dipilih
    - Tombol Tambah Ruang Inap
  - Tabs Tempat Tidur (Bed)
    - Hanya muncul jika Ruang Rawat dipilih
    - Menampilkan Card Tabel Data dari `inpatient_bed` Berdasarkan Ruang Rawat yang Dipilih
    - Tombol Tambah Tempat Tidur

- Membuat tampilan modal `_Page/Inpatient/ModalInpatient.php` yang berisikan :
  - Modal Form Pencarian
  - Modal Form Tambah :
    - Tambah Kelas
    - Tambah Rungan
    - Tambah Tempat Tidur
  - Modal Detail :
    - Detail Kelas
    - Detail Ruangan
    - Detail Tempat Tidur
  - Modal Edit :
    - Edit Kelas
    - Edit Rungan
    - Edit Tempat Tidur
  - Modal Hapus :
    - Hapus Kelas
    - Hapus Rungan
    - Hapus Tempat Tidur
  - Export Data Inpatient dari database ke file excel

- Membuat script Jquery/Javascript `_Page\Inpatient\Inpatient.js` yang berfungsi :
  - Handdle Perpindahan Tabs.
  - Handdle tombol Generate Kode Otomatis untuk menghasilkan kode acak pada atribut kode.
  - Handdle checkbox Generate ID Location dari SatuSehat: jika dicentang maka input ID Location menjadi kosong dan readonly.
  - Handdle menampilkan modal tambah kelas, ruangan atau tempat tidur.
  - Handdle proses submit tambah kelas, ruangan atau tempat tidur.
  - Handdle menampilkan modal edit kelas, ruangan atau tempat tidur.
  - Handdle proses submit edit kelas, ruangan atau tempat tidur.
  - Handdle menampilkan modal hapus kelas, ruangan atau tempat tidur.
  - Handdle proses submit hapus kelas, ruangan atau tempat tidur.
  - Handdle notifikasi toast setiap proses berhasil.
  - Handdle Proses Export
  - Handdle Proses Pencarian.

- Membuat Script PHP untuk :
  - Menampilkan baris tabel data kelas, ruangan atau tempat tidur.
  - Proses submit tambah, edit dan delete data.
  - Proses Export data ke excel
  - Proses pencarian data kelas, ruangan atau tempat tidur

**Keamanan :**
- Lakukann sanitasi data baik pada saat select, insert, update.

**Style :**
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

**Validasi**
- Lakukan Validasi duplikat pada tabel `inpatient_class` untuk atribut berikut :
  - `inpatientClassCode`
  - `satuSehatCode`
  - `inpatientClassName`

- Lakukan Validasi duplikat pada tabel `inpatient_room` untuk atribut berikut :
  - `inpatientRoomCode`
  - `satuSehatCode`
  - `inpatientRoomName`

- Lakukan Validasi duplikat pada tabel `inpatient_bed` untuk atribut berikut :
  - `inpatientBedCode`
  - `satuSehatCode`

- Lakukan validasi tipe data dan panjang karakter sesuai struktur database.
- Atribut `genderPolicy` pada tabel `inpatient_bed` wajib diisi dan divalidasi sesuai enum yang tersedia.

## Tabel Data
- Secara default, urutkan data berdasarkan ID primary key secara descanding.
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.

- Tabel Pada tabs Kelas :
  - No         : Nomor Urut Data
  - Kode Kelas : `inpatientClassCode`
  - Nama Kelas : `inpatientClassName`
  - ID Location: `satuSehatCode`
  - Status     : `status`
  - Opsi       : Menampilkan Dropdown Detail, Edit, Hapus (Setiap opsi disertai icon bootstrap icon yang relevan)

- Tabel Pada tabs Ruangan Rawat :
  - No         : Nomor Urut Data
  - Kode Kelas : `inpatientClassCode`
  - Nama Kelas : `inpatientClassName`
  - ID Location: `satuSehatCode`
  - Status     : `status`
  - Opsi       : Menampilkan Dropdown Detail, Edit, Hapus (Setiap opsi disertai icon bootstrap icon yang relevan)

- Tabel Pada tabs Tempat Tidur :
  - No             : Nomor Urut Data
  - Kode Tempat Tidur : `inpatientBedCode`
  - Nama Tempat Tidur : `inpatientBedName`
  - Gender         : `genderPolicy`
  - ID Location    : `satuSehatCode`
  - Status         : `status`
  - Opsi           : Menampilkan Dropdown Detail, Edit, Hapus (Setiap opsi disertai icon bootstrap icon yang relevan)

## Tambah Data
- Setiap form tambah memiliki tombol "Generate Kode Otomatis" yang menghasilkan kode acak untuk atribut kode (Kode Kelas, Kode Ruangan, atau Kode Tempat Tidur).

- Pada atribut ID Location (`satuSehatCode`) terdapat checkbox "Generate ID Location dari SatuSehat". Jika checkbox dicentang, maka nilai ID Location menjadi kosong dan readonly (dikirimkan kosong saat submit untuk menghasilkan ID baru dari SatuSehat).

- Form Tambah Kelas Rawat Inap terdiri dari :
  - Kode Kelas         : `inpatientClassCode` (Input Text + tombol Generate Kode Otomatis)
  - Nama Kelas         : `inpatientClassName` (Input Text)
  - ID Location        : `satuSehatCode` (Input Text + checkbox Generate ID Location dari SatuSehat)
  - Status             : `status` (Radio Button / Select Option, Default Aktif)

- Form Tambah Ruang Rawat terdiri dari :
  - Kelas Rawat Inap   : `inpatientClassId` (Select Option dari `inpatient_class`)
  - Kode Ruangan       : `inpatientRoomCode` (Input Text + tombol Generate Kode Otomatis)
  - Nama Ruangan       : `inpatientRoomName` (Input Text)
  - ID Location        : `satuSehatCode` (Input Text + checkbox Generate ID Location dari SatuSehat)
  - Status             : `status` (Radio Button / Select Option, Default Aktif)

- Form Tambah Tempat Tidur terdiri dari :
  - Ruang Rawat        : `inpatientRoomId` (Select Option dari `inpatient_room`)
  - Kode Tempat Tidur  : `inpatientBedCode` (Input Text + tombol Generate Kode Otomatis)
  - Nama Tempat Tidur  : `inpatientBedName` (Input Text)
  - Gender Policy      : `genderPolicy` (Select Option / Radio Button)
  - ID Location        : `satuSehatCode` (Input Text + checkbox Generate ID Location dari SatuSehat)
  - Status             : `status` (Radio Button / Select Option, Default Aktif)

## Edit Data
- Form Edit tidak jauh berbeda dengan form tambah.
- Edit Kelas mengedit data `inpatient_class`.
- Edit Ruangan mengedit data `inpatient_room`.
- Edit Tempat Tidur mengedit data `inpatient_bed`.

## Detail Data
- Menampilkan modal detail untuk Kelas, Ruangan, atau Tempat Tidur yang dipilih.
- Menampilkan informasi lengkap beserta metadata dari masing-masing tabel.

## Hapus Data
- Modal hapus data menampilkan detail informasi master yang akan dihapus.
- Dibawahnya kemudian terdapat redaksi konfirmasi hapus :
  - Redaksi konfirmasi hapus : "Data yang sudah Dihapus Tidak Bisa Dikembalikan Lagi. Apakah Anda Yakin Akan Menghapus Data Ini?"
  - Redaksi konfirmasi hapus dibungkus oleh `alert-danger`.
- Hapus Kelas hanya diperbolehkan jika belum ada ruangan yang terhubung.
- Hapus Ruangan hanya diperbolehkan jika belum ada tempat tidur yang terhubung.
- Hapus Tempat Tidur dapat dilakukan langsung.

## Export
- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris.
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel yang sedang ditampilkan.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan menyesuaikan tab yang aktif (Kelas, Ruangan, atau Tempat Tidur).

## Keterangan
Jika ada yang tidak jelas, atau ada yang perlu dikonfirmasi silahkan ajukan pertanyaan!
