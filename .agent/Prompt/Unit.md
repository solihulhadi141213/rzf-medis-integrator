# Unit/Satuan
Merupakan fitur untuk mengelola data referensi Unit/Satuan pada tabel `unit_reference`.

## Instruksi Penting
Jujur, Tidak Mengira-ngira, Akurat, Presisi.

## Tahapan Pengembangan
Jika menemukan perubahan pada beberap file ini maka baca ulang dan pelajari.
- `.agentrules`                   : sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- `DB/service_feature.json`       : Untuk memahami referensi ijin akses fitur.
- `.agent/Allergen.CodingRules.md`: Sebagai contoh untuk memahami aturan penulisan coding.
- `.agent/Allergen.CodingSkill.md`: Sebagai contoh untuk memahami kemampuan penulisan script yang benar.
- `DB/schema.sql`                 : Untuk memahami struktur tabel pada database.

## Persiapan
- Pastikan fitur ditulis di `_Page/Unit`
- Membuat halaman utama di `_Page/Unit/Unit.php` yang berisikan :
  - Tombol Export/Import
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data `Referensi Unit/Satuan`
  - Pagging

- Membuat tampilan modal `_Page/Unit/ModalUnit.php` yang berisikan :
  - Form Export
  - Form Import
  - Form Filter
  - Tambah `Referensi Unit/Satuan`
  - Detail `Referensi Unit/Satuan`
  - Edit/Ubah `Referensi Unit/Satuan`
  - Hapus `Referensi Unit/Satuan`

- Membuat script Jquery/Javascript `_Page\Unit\Unit.js` yang berfungsi :
  - Handle menampilkan modal export.
  - Handle menampilkan modal import.
  - Handle proses export.
  - Handle proses import.
  - Handle tampilan tabel, filter dan pagging.
  - Handle menampilkan modal form tambah data 
  - Handle proses submit tambah data.
  - Handle menampilkan modal form edit data 
  - Handle proses submit edit data.
  - Handle modal delete/hapus 
  - Handle proses submit hapus.
  - Handle notifikasi toast setiap proses berhasil.

- Membuat Script PHP untuk : 
  - Menampilkan baris tabel data.
  - Menampilkan form edit
  - Menampilkan form delete
  - Proses submit tambah, 
  - Proses submit edit
  - Proses submit delete.

**Keamanan :**
- Lakukann sanitasi data baik pada saat select, insert, update.

**Style :**
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

**Cara Menampilkan Data Tabel**
Secara default, urutkan data berdasarkan ID primary key secara descanding. 
Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.

**Validasi**
- Validasi `unitDisplay` tidak boleh duplikat.
- Validasi `unitSystem` merupakan url yang valid

## Tabel Data 
- Tabel Data menampilkan kolom `No, Unit/Satuan, Display, Kode, Opsi`
- Filter data secara dinamis berdasarkan form filter.

## Export/Import
- Tambahkan tombol Export/Import di sebelah kiri tombol Filter.
- Buat modal export dan import.

**Import :**
- Pada modal export akan menampilkan jumlah total baris data. 
- Tampilkan redaksi setelah informasi jumlah baris data.
- keterangan Redaksi berisi "Semakin Banyak Data Yang Di Eksport Maka Sistem Membutuhkan Waktu Lebih Lama".
- Buat hanndle proses export dari database ke file excel menggunakan pustaka PHPoffice.

**Export :**
- Pada modal import, tampilkan redaksi tata cara melakukan import.
- Sarankan pengguna untuk menggunakan file excel template `_Page\Unit\UnitSatuan.xlsx`
- Form input file dibuat dalam bentuk DROPZONE.
- Setelah submit import dijalankan, sistem menampilkan notifikasi dalam bentuk baris data berikut keterangannya.
- Sistem akan menyimpan data baris per baris.
- Notifikasi proses submit import dibuat scroll.
- Batasi Filesize maksimal 2 Mb.
- Beri saran kepada pengguna dalam bentuk keterangan tertulis, jika data terlalu besar lakukan split.

**Keterangan :**
Jika ada yang tidak jelas, atau ada yang perlu dikonfirmasi silahkan ajukan pertanyaan!

