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
  - Data Referensi `EpisodeOfCareReferenceCategory` untuk select2.
  - Proses Export data ke excel menggunakan pustakan PHPOffice.
  - Proses Import data ke excel menggunakan pustakan PHPOffice.

**Keamanan :**
- Lakukann sanitasi data baik pada saat select, insert, update.

**Style :**
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

**Validasi**
- Lakukan Validasi pada saat tambah atau edit data `EpisodeOfCareReferenseCode` tidak boleh duplikat.
- Lakukan validasi pada saat tambah atau edit untuk atribut `EpisodeOfCareTypeSystem` harus berbentuk URL yang valid 
  
## Tabel Data 
- Secara default, urutkan data berdasarkan ID primary key secara descanding. 
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.
- Berikut ini kolom yang ditampilkan :
  - No      : Nomor Urut Data
  - Kategori: `EpisodeOfCareReferenceCategory`
  - Nama    : `EpisodeOfCareReferenceName`
  - Display : `EpisodeOfCareReferenceDisplay`
  - Kode    : `EpisodeOfCareReferenceCode`
  - Opsi    : Menampilkan Dropdown Detail, Edit, Hapus

## Tambah Data
Form tambah data terdiri :
- Kategori Episode Perawatan: `EpisodeOfCareReferenceCategory` (Select2)
  - Theme bootstrap5, 
  - pagging, 
  - infinity Scroll, 
  - Tags true, 
  - Manual Entry
- Nama Episode Perawatan    : `EpisodeOfCareReferenceName` (Input Text)
- Display Episode Perawatan : `EpisodeOfCareReferenceDisplay` (Input Text)
- Kode Episode Perawatan    : `EpisodeOfCareReferenceCode` (Input Text)
- Sistem Referensi          : `EpisodeOfCareReferenceSystem` (Input URL)
## Edit Data
- Form Edit tidak jauh berbeda dengan form tambah.
- Tetap menggunakan select2 pada "kategori Episode Perawatan" untuk mempermudah perubahan.

## Detail Data
- Menampilkan modal detail
- Menampilkan informasi Referensi episode perawatan berdasarkan database

## Hapus Data
- Modal hapus data menampilkan detail informasi Referensi episode perawatan.
- Dibawahnya kemudian terdapat redaksi konfirmasi hapus "Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakun akan menghapus data ini"
- Redaksi konfirmasi hapus dibungkus oleh alert-warning.

**Keterangan :**
Jika ada yang tidak jelas, atau ada yang perlu dikonfirmasi silahkan ajukan pertanyaan!

**Export/Import :**
- Terdapat tombol  Export/Import disebelah kiri filter.
- Ketika di click akan menampilkan dropdown yang terdiri dari Export dan Import.

**Export :**
- Pada Tombol Export, informasi total baris data dalam bentuk text bold biasa (Bukan Form) dan menampilkan jumlah baris data dari tabel `procedure_reference`.
- File hasil export berformat excel menggunakan pustaka PHPoffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan :
    - No                          : Nomor Urut Data
    - Nama Episode Perawatan    : `EpisodeOfCareReferenceName`
    - Display Episode Perawatan : `EpisodeOfCareReferenceDisplay`
    - Kode Episode Perawatan    : `EpisodeOfCareReferenceCode`
    - Sistem Referensi          : `EpisodeOfCareReferenceSystem`

**Import :**
- pada saat user click tombol import, maka sistem akan menampilkn form modal import.
- Pada modal import akan menampilkan text petunjuk cara import 
- Sertakan link template file excel `_Page\EpisodeOfCare\TemplateEpisodeOfCare.xlxs`.
- Form input type file import dalam bentuk DropZone (Lihat Contohnya di `_Page\Allergen\ModalAllergen.php`).
- File Template berisikan tabel siap diisi yang menampilkan kolom :
    - No                          : Nomor Urut Data
    - Nama Episode Perawatan    : `EpisodeOfCareReferenceName`
    - Display Episode Perawatan : `EpisodeOfCareReferenceDisplay`
    - Kode Episode Perawatan    : `EpisodeOfCareReferenceCode`
    - Sistem Referensi          : `EpisodeOfCareReferenceSystem`
- Proses Import meliputi :
  - Lakukan Validasi Mandatory pada setiap baris data yang akan diinput.
  - Lakukan validasi `EpisodeOfCareReferenceCode` tidak boleh duplikat pada setiap baris data yang akan diinput.
  - Lakukan validasi jumlah karakter pada masing-masing kolom setiap barisnya sesuai struktur tabel.
  - Tampilkan tabel hasil proses import, beri keterangan apakah data berhasil atau tidak.
  - Tabel notifikasi proses import tersebut dibungkus komponen scroll.