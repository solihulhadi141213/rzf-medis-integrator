# Poliklinik
Merupakan fitur untuk mengelola data master poliklinik pada tabel `polyclinic`.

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
- Pastikan fitur ditulis di `_Page/Polyclinic`
- Membuat halaman utama di `_Page/Polyclinic/Polyclinic.php` yang berisikan :
  - Tombol Export/Import
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data `Referensi Poliklinik`
  - Pagging

- Membuat tampilan modal `_Page/Polyclinic/ModalPolyclinic.php` yang berisikan :
  - Form Export
  - Form Filter
  - Tambah `Referensi Poliklinik`
  - Detail `Referensi Poliklinik`
  - Edit/Ubah `Referensi Poliklinik`
  - Hapus `Referensi Poliklinik`

- Membuat script Jquery/Javascript `_Page\Polyclinic\Polyclinic.js` yang berfungsi :
  - Handle menampilkan modal export.
  - Handle proses export.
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
- Validasi tidak boleh duplikat :
  - `satuSehatCode`
  - `polyclinicCode`
  - `polyclinicName`

## Tabel Data 
- Tabel Data menampilkan kolom `No, Kode, Nama Poli, ID Location, Status, Opsi`
- Filter data secara dinamis berdasarkan form filter.
- Kode dapat di click untuk menampilkan detail poliklinik.

## Form Tambah
Form tambah data terdiri dari :
- Kode Poliklinik : `polyclinicCode` (input type text) Tersedia tombol untuk generate otomatis randome text.
- Nama Poliklinik : `polyclinicName` (input type text)
- ID Location : `satuSehatCode` (input type text) tersedia checkbox untuk generate id location dari SATUSEHAT. Jika diclick maka form ID Location akan menjadi kosong dan readonly.
- Status : `polyclinicStatus` (Radio Button : Active (Default) | Inactive)

## Form Edit
- Tidak jauh berbeda dari form tambah
- Kode Poliklinik : `polyclinicCode` (input type text) dapat diubah manual oleh user
- ID Location : `satuSehatCode` (input type text) :
  - Apabila sebelumnya terisi terdapat checkbox apakah user ingin update ke resource SATUSEHAT atau tidak.
  - Apabila sebelumnya kosong, terdapat checkbox apakah user akan melakukan generate ke satusehat atau tidak.

## Modal Detail
- Menampilkan Kode Poliklinik
- Menampilkan Nama Poliklinik
- Menampilkan ID Location
- Menampilkan Status Poliklinik
- Menampilkan Metadata :
  - Dibuat Pada : dd/mm/YYYY H:i T
  - Dibuat Oleh : [Nama User]
  - Update Pada : dd/mm/YYYY H:i T
  - Update Oleh : [Nama User]

## Modal Delete
- Ukuran Modal : modal-md
- Menampilkan Detail Poliklinik
  - Kode Poliklinik: `polyclinicCode`
  - Nama Poliklinik: `polyclinicName`
  - ID Location    : `satuSehatCode`
  - Status         : `polyclinicStatus`
- Alert Warning : Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?

## Export
- Pada saat modal export tampil, akan menampilkan jumlah total baris data. 
- Tampilkan redaksi setelah informasi jumlah baris data.
- keterangan Redaksi berisi "Semakin Banyak Data Yang Di Eksport Maka Sistem Membutuhkan Waktu Lebih Lama".
- Buat hanndle proses export dari database ke file excel menggunakan pustaka PHPoffice.

**Keterangan :**
Jika ada yang tidak jelas, atau ada yang perlu dikonfirmasi silahkan ajukan pertanyaan!

