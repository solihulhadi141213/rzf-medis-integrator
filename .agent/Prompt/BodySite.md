# Body Site
Merupakan fitur untuk mengelola data Organ Tubuh/Lokasi Tubuh pada tabel `body_site`.

## Instruksi Penting
Jujur, Tidak Mengira-ngira, Akurat, Presisi.

## Tahapan Pengembangan
- Pelajari `.agentrules` sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- Pelajari `DB/service_feature.json` untuk memahami referensi ijin akses fitur.
- Pelajari `.agent/Allergen.CodingRules.md` untuk memahami aturan penulisan coding.
- Pelajari `.agent/Allergen.CodingSkill.md` untuk memahami kemampuan penulisan script yang benar.
- Palajari `DB/schema.sql` untuk memahami struktur tabel pada database.

## Persiapan
- Pastikan fitur ditulis di `_Page/BodySite`
- Membuat halaman utama di `_Page/BodySite/BodySite.php` yang berisikan :
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data `Body Site`
  - Pagging
- Membuat tampilan modal `_Page/BodySite/ModalBodySite.php` yang berisikan :
  - Form Filter
  - Tambah `BodySite`
  - Detail `BodySite`
  - Edit/Ubah `BodySite`
  - Hapus `BodySite`
- Membuat script Jquery/Javascript `_Page\BodySite\BodySite.js` yang berfungsi :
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
Validasi `body_site_code` tidak boleh duplikat.

## Perbaikan Lanjutan
- Tambahkan tombol Export/Import di sebelah kiri tombol Filter.
- Buat modal export dan import.
- Pada modal export akan menampilkan jumlah total baris data. Kemudian menampilkan redaksi keterangan bahwa "Semakin Banyak Data Yang Di Eksport Maka Sistem Membutuhkan Waktu Lebih Lama".
- Buat hanndle proses export dari database ke file excel menggunakan pustaka PHPoffice.
- Pada modal import, tampilkan redaksi tata cara melakukan import.
- Sarankan pengguna untuk menggunakan file excel template `_Page\BodySite\TemplateBodySite.xlsx`
- Form input file dibuat dalam bentuk DROPZONE.
- Setelah submit import dijalankan, sistem menampilkan notifikasi dalam bentuk baris data berikut keterangannya.
- Sistem akan menyimpan data baris per baris.
- Notifikasi proses submit import dibuat scrollable.  
