# Referensi Episode Perawatan
Merupakan fitur untuk mengelola data Episode Perawatan pada tabel `episode_of_care_reference`.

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
- Pastikan fitur ditulis di `_Page/EpisodeOfCare`
- Membuat halaman utama di `_Page/EpisodeOfCare/EpisodeOfCare.php` yang berisikan :
  - Tombol Export/Import (Dropdown):
    - Export
    - Import
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data `Referensi Episode Perawatan`
  - Pagging
- Membuat tampilan modal `_Page/EpisodeOfCare/ModalEpisodeOfCare.php` yang berisikan :
  - Form Filter
  - Tambah `Referensi Episode Perawatan`
  - Detail `Referensi Episode Perawatan`
  - Edit/Ubah `Referensi Episode Perawatan`
  - Hapus `Referensi Episode Perawatan`
  - Export `Referensi Episode Perawatan`
  - Import `Referensi Episode Perawatan`
- Membuat script Jquery/Javascript `_Page\EpisodeOfCare\EpisodeOfCare.js` yang berfungsi :
  - Handdle tampilan tabel, filter dan pagging.
  - Handdle form tambah data dan submit data.
  - Handdle form edit data dan submit edit data.
  - Handdle form delete dan submit delete.
  - Handdle notifikasi toast setiap proses berhasil.
  - Handdle Form export dan Proses Export data.
  - Handdle Form import dan Proses import data.
- Membuat Script PHP untuk : 
  - Menampilkan baris tabel data.
  - Proses submit tambah, edit dan delete data.
  - Proses Export data ke excel menggunakan pustakan PHPOffice.
  - Proses Import data ke excel menggunakan pustakan PHPOffice.

**Keamanan :**
- Lakukann sanitasi data baik pada saat select, insert, update.

**Style :**
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

**Validasi**
- Lakukan Validasi pada saat tambah atau edit data `episodeOfCareTypeCode` tidak boleh duplikat.
- Lakukan validasi pada saat tambah atau edit untuk atribut `episodeOfCareTypeSystem` harus berbentuk URL yang valid 
  
## Tabel Data 
- Secara default, urutkan data berdasarkan ID primary key secara descanding. 
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.
- Berikut ini kolom yang ditampilkan :
  - No       : Nomor Urut Data
  - Kategori : Menampilkan `procedureCategoryName`
  - Tindakan : Menampilkan `procedureName`
  - Body Site: Menampilkan `bodySiteName`
  - ICD9     : Menampilkan `icd9Description`
  - Status   : Menampilkan `status` Inactiver | Active
  - Opsi     : Menampilkan Dropdown Detail, Edit, Hapus
- Batasi jumlah karakter yang ditampilkan maksimal 30 karakter untuk kolom `procedureCategoryName`, `procedureName`, `bodySiteName` dan `icd9Description`.
- Tampilkan karakter lengkap dalam atribut title.

## Tambah Data
Form tambah data terdiri dari beberapa segment.
- Form kategori Tindakan, Terdiri dari :
  - Kategori Tindakan        : Seletc2 
    - Menampilkan 10 data terbaru dari tabel `procedure_reference`, 
    - Infinite Scroll
    - Pencarian
    - Bisa Input Manual
    - Jika memilih dari database maka form selanjutnya terisi otomatis.
  - Kode Kategori            : Input text
  - Display Kategori         : Input text
  - Sistem Referensi Kategori: Input text
- Form Tindakan, Terdiri dari :
  - Nama Tindakan            : Input text
  - Kode Tindakan            : Input text
  - Display Tindakan         : Input text
  - Sistem Referensi Tindakan: Input text
- Lokasi Tubuh/Body Site, terdiri dari :
  - Nama Body Site            : Seletc2
    - Menampilkan 10 data terbaru dari tabel `body_site`
    - Infinite Scroll
    - Pencarian
    - Tidak Bisa Input Manual
    - Setelah memillih dari database maka form selanjutnya terisi otomatis.
  - Kode Body Site            : Input text (Readonly)
  - Display Body Site         : Input text (Readonly)
  - Sistem Referensi Body Site: Input text (Readonly)
- ICD9, terdiri dari :
  - Deskripsi ICD9: Seletc2
    - Menampilkan 10 data terbaru dari tabel `icd` dengan filter ICD=ICD9
    - Infinite Scroll
    - Pencarian
    - Tidak Bisa Input Manual
    - Setelah memillih dari database maka form selanjutnya terisi otomatis.
  - Kode ICD9     : Input text (Readonly)

## Edit Data
- Form Edit tidak jauh berbeda dengan form tambah.
- Tetap menggunakan select2 untuk mempermudah perubahan.
- Untuk form kategori tindakan, Nama Tindakan, Body Site dan ICD9 otomatis terisi sesuai data yang dipilig.

## Detail Data
- Menampilkan modal detail
- Menampilkan informasi tindakan berdasarkan database

## Hapus Data
- Modal hapus data menampilkan detail informasi Referensi Tindakan
- Dibawahnya kemudian terdapat redaksi konfirmasi hapus "Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakun akan menghapus data ini"
- Redaksi konfirmasi hapus dibungkus oleh alert-warning.

**Keterangan :**
Jika ada yang tidak jelas, atau ada yang perlu dikonfirmasi silahkan ajukan pertanyaan!

**Export/Import :**
- Ubah tombol export menjadi Export/Import.
- Ketika di click akan menampilkan dropdown yang terdiri dari Export dan Import.

**Export :**
- Pada Tombol Export, informasi total baris data dalam bentuk text bold biasa (Bukan Form) dan menampilkan jumlah baris data dari tabel `procedure_reference`.
- Saat ini masih belum terisi atau menampilkan jumlah yang benar.
- File hasil export berformat excel.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan :
  - No                          : Nomor Urut Data
  - Kategori Pemeriksaan        : `procedureCategoryName`
  - Kode Kategori               : `procedureCategoryCode`
  - Display Kategori            : `procedureCategoryDipsplay`
  - Sistem Referensi Kategori   : `procedureCategorySystem`
  - Nama Pemeriksaan            : `procedureName`
  - Kode Pemeriksaan            : `procedureCode`
  - Display Pemeriksaan         : `procedureDisplay`
  - Sistem Referensi Pemeriksaan: `procedureSystem`
  - Nama Body Site              : `bodySiteName`
  - Kode Body Site              : `bodySiteCode`
  - Display Body Site           : `bodySiteDisplay`
  - Sistem Referensi Bodysite   : `bodySiteSystem`
  - Kode ICD9                   : `icd9Code`
  - Deskripsi ICD9              : `icd9Description`

**Import :**
- pada saat user click tombol import, maka sistem akan menampilkn form modal import.
- Pada modal import akan menampilkan text petunjuk cara import berikut dengan link template file excel `_Page\Procedure\TemplateProcedure.xlsx`.
- Form input type file import dalam bentuk DropZone (Lihat Contohnya di `_Page\Allergen\ModalAllergen.php`).
- File Template berisikan tabel siap diisi yang menampilkan kolom :
  - No                          : Nomor Urut Data
  - Kategori Pemeriksaan        : `procedureCategoryName`
  - Kode Kategori               : `procedureCategoryCode`
  - Display Kategori            : `procedureCategoryDipsplay`
  - Sistem Referensi Kategori   : `procedureCategorySystem`
  - Nama Pemeriksaan            : `procedureName`
  - Kode Pemeriksaan            : `procedureCode`
  - Display Pemeriksaan         : `procedureDisplay`
  - Sistem Referensi Pemeriksaan: `procedureSystem`
  - Nama Body Site              : `bodySiteName`
  - Kode Body Site              : `bodySiteCode`
  - Display Body Site           : `bodySiteDisplay`
  - Sistem Referensi Bodysite   : `bodySiteSystem`
  - Kode ICD9                   : `icd9Code`
  - Deskripsi ICD9              : `icd9Description`
- Proses Import meliputi :
  - Lakukan Validasi Mandatory pada setiap baris data yang akan diinput.
  - Lakukan validasi `procedureCode` tidak boleh duplikat pada setiap baris data yang akan diinput.
  - Lakukan validasi jumlah karakter pada masing-masing kolom setiap barisnya sesuai struktur tabel.
  - Apabila terdapat `bodySiteCode` baru yang tidak terdaftar pada tabel `body_site` maka sistem akan melakukan insert pada tabel tersebut.
  - Tampilkan tabel hasil proses import, beri keterangan apakah data berhasil atau tidak.
  - Tabel notifikasi proses import tersebut dibungkus komponen scroll.