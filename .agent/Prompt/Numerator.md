# Numerator
Merupakan fitur untuk mengelola data referensi **Numerator** pada tabel `medication_numerator`.

## Instruksi Penting
Jujur, Tidak Mengira-ngira, Akurat, Presisi.

## Tahapan Pengembangan
Jika menemukan perubahan atau anda belum membacanya sama skelai pada beberap file ini maka baca ulang dan pelajari.
- `.agentrules` : sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- `DB/service_feature.json` : untuk memahami referensi ijin akses fitur.
- `.agent/Allergen.CodingRules.md`: untuk memahami aturan penulisan coding.
- `.agent/Allergen.CodingSkill.md`: untuk memahami kemampuan penulisan script yang benar.
- `DB/schema.sql` : untuk memahami struktur tabel pada database.

## Persiapan
- Pastikan fitur ditulis di `_Page/Numerator`
- Membuat halaman utama di `_Page/Numerator/Numerator.php` yang berisikan :
  - Tombol Export/Import
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data `Referensi Numerator`
  - Pagging

- Membuat tampilan modal `_Page/Numerator/ModalNumerator.php` yang berisikan :
  - Form Filter
  - Tambah `Referensi Numerator`
  - Detail `Referensi Numerator`
  - Edit/Ubah `Referensi Numerator`
  - Hapus `Referensi Numerator`
  - Export `Data Referensi Numerator`
  - Import `Data Numerator` dari excel ke database.

- Membuat script Jquery/Javascript `_Page\Numerator\Numerator.js` yang berfungsi :
  - Handdle tampilan tabel, filter dan pagging.
  - Handdle form tambah data dan submit data.
  - Handdle form edit data dan submit edit data.
  - Handdform delete dan submit delete.
  - Handdle notifikasi toast setiap proses berhasil.
  - Handdle Proses Import

- Membuat Script PHP untuk :
  - Menampilkan baris tabel data.
  - Proses submit tambah, edit dan delete data.
  - Proses Export data ke excel
  - Proses Import Data dari Excel Ke database

**Keamanan :**
- Lakukann sanitasi data baik pada saat select, insert, update.

**Style :**
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

**Validasi**
- Lakukan Validasi pada saat tambah atau edit `medicationNumeratorCode` tidak boleh duplikat.
- Lakukan validasi pada saat tambah atau edit untuk atribut `medicationNumeratorSystem` harus berbentuk URL yang valid

## Tabel Data
- Secara default, urutkan data berdasarkan ID primary key secara descanding.
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.
- Berikut ini kolom yang ditampilkan :
  - No            : Nomor Urut Data
  - Nama Numerator: `medicationNumeratorName`
  - Unit          : `medicationNumeratorUnit`
  - Code          : `medicationNumeratorCode`
  - System        : `medicationNumeratorSystem`
  - Opsi          : Menampilkan Dropdown Detail, Edit, Hapus (Setiap opsi disertai icon bootstrap icon yang relevan)

## Tambah Data
Form tambah data terdiri dari beberapa segment.
- Nama Numerator: `medicationNumeratorName` (Input Text)
- Unit          : `medicationNumeratorUnit` (Input Text)
- Code          : `medicationNumeratorCode` (Input Text)
- System        : `medicationNumeratorSystem` (Input Text dengan Validasi URL)

## Edit Data
- Form Edit tidak jauh berbeda dengan form tambah.

## Detail Data

- Menampilkan modal detail
- Menampilkan informasi `Numerator` berdasarkan database lengkap dengan metadata

## Hapus Data
- Modal hapus data menampilkan detail informasi referensi **Numerator**.
- Dibawahnya kemudian terdapat redaksi konfirmasi hapus 
- Redaksi konfirmasi hapus : "Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakun akan menghapus data ini"
- Redaksi konfirmasi hapus dibungkus oleh `alert-warning`.

## Export/Import
- Ketika di click tombol Export/Import akan menampilkan dropdown yang terdiri dari Export dan Import.

**Export :**
- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel `medication_numerator`.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan :
    - Nama Numerator: Dari kolom `medicationNumeratorName`
    - Unit          : Dari kolom `medicationNumeratorUnit`
    - Code          : Dari kolom `medicationNumeratorCode`
    - System        : Dari kolom `medicationNumeratorSystem`

**Import :**
- pada saat user click tombol import, maka sistem akan menampilkn form modal import.
- Pada modal import akan menampilkan text petunjuk cara import
- Pada Petunjuk tersebut berikan link template file excel `_Page\Numerator\TemplateNumerator.xlsx`.
- Form input type file import dalam bentuk DropZone (Lihat Contohnya di `_Page\Allergen\ModalAllergen.php`).
- File Template berisikan tabel siap diisi yang menampilkan kolom :
    - No            : Nomor Urut Data
    - Nama Numerator: Akan import ke `medicationNumeratorName`
    - Unit          : Akan import ke `medicationNumeratorUnit`
    - Code          : Akan import ke `medicationNumeratorCode`
    - System        : Akan import ke `medicationNumeratorSystem`

- Proses Import meliputi :
  - Lakukan Validasi Mandatory pada setiap baris data yang akan diinput.
  - Lakukan validasi `medicationNumeratorCode` tidak boleh duplikat pada setiap baris data yang akan diinput.
  - Lakukan validasi jumlah karakter pada masing-masing kolom setiap barisnya sesuai struktur tabel.
  - Tampilkan tabel hasil proses import, beri keterangan apakah data berhasil atau tidak.
  - Tabel notifikasi proses import tersebut dibungkus komponen scroll.

## Keterangan
Jika ada yang tidak jelas, atau ada yang perlu dikonfirmasi silahkan ajukan pertanyaan!
