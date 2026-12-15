# ICD
Merupakan fitur untuk mengelola data referensi ICD pada tabel `icd`.

## Instruksi Penting
Jujur, Tidak Mengira-ngira, Akurat, Presisi.

## Tahapan Pengembangan
Jika menemukan perubahan pada beberap file ini maka baca ulang dan pelajari.
- `.agentrules`                   : sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- `DB/service_feature.json`       : untuk memahami referensi ijin akses fitur.
- `.agent/Allergen.CodingRules.md`: untuk memahami aturan penulisan coding.
- `.agent/Allergen.CodingSkill.md`: untuk memahami kemampuan penulisan script yang benar.
- `DB/schema.sql`                 : untuk memahami struktur tabel pada database.

## Persiapan
- Pastikan fitur ditulis di `_Page/Icd`
- Membuat halaman utama di `_Page/Icd/Icd.php` yang berisikan :
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data `Referensi ICD`
  - Pagging
- Membuat tampilan modal `_Page/Icd/ModalIcd.php` yang berisikan :
  - Form Filter
  - Tambah `Referensi ICD`
  - Detail `Referensi ICD`
  - Edit/Ubah `Referensi ICD`
  - Hapus `Referensi ICD`
- Membuat script Jquery/Javascript `_Page\icd\icd.js` yang berfungsi :
  - Handdle tampilan tabel, filter dan pagging.
  - Handdle form tambah data dan submit data.
  - Handdle form edit data dan submit edit data.
  - Handdform delete dan submit delete.
  - Handdle notifikasi toast setiap proses berhasil.
- Membuat Script PHP untuk : 
  - Menampilkan baris tabel data.
  - Proses submit tambah, edit dan delete data.

**Keamanan :**
- Lakukann sanitasi data baik pada saat select, insert, update.

**Style :**
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

**Keterangan :**
Jika ada yang tidak jelas, atau ada yang perlu dikonfirmasi silahkan ajukan pertanyaan!

## Lanjutan

**Cara Menampilkan Data Tabel**
Secara default, urutkan data berdasarkan ID primary key secara descanding. 
Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.

**Validasi**
Validasi `kode` tidak boleh duplikat.

## Tabel Data 
- Tabel Data menampilkan kolom `No, Kode, Long Description, Short Description, ICD`
- Batasi jumlah karakter maksimal 30 yang ditampilkan pada `Logn Description` dan `Short Description`
- Tampilkan karakter lengkap pada atribut title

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
- Sarankan pengguna untuk menggunakan file excel template `_Page\Icd\TemplateIcd.xlsx`
- Form input file dibuat dalam bentuk DROPZONE.
- Setelah submit import dijalankan, sistem menampilkan notifikasi dalam bentuk baris data berikut keterangannya.
- Sistem akan menyimpan data baris per baris.
- Notifikasi proses submit import dibuat scrollable.
- Batasi Filesize maksimal 2 Mb.
- Beri saran kepada pengguna dalam bentuk keterangan tertulis, jika data terlalu besar lakukan split.
