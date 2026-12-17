# Denominator

Merupakan fitur untuk mengelola data referensi Denominator pada tabel `medication_denominator`.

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

- Pastikan fitur ditulis di `_Page/Denominator`
- Membuat halaman utama di `_Page/Denominator/Denominator.php` yang berisikan :
  - Tombol Export/Import
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data `Referensi Denominator`
  - Pagging

- Membuat tampilan modal `_Page/Denominator/ModalDenominator.php` yang berisikan :
  - Form Filter
  - Tambah `Referensi Denominator`
  - Detail `Referensi Denominator`
  - Edit/Ubah `Referensi Denominator`
  - Hapus `Referensi Denominator`
  - Export `Data Referensi Denominator`
  - Import `Data ReferensiDenominator` dari excel ke database.

- Membuat script Jquery/Javascript `_Page\Denominator\Denominator.js` yang berfungsi :
  - Handdle tampilan tabel, filter dan pagging.
  - Handdle form tambah data dan submit data.
  - Handdle form edit data dan submit edit data.
  - Handdform delete dan submit delete.
  - Handdle notifikasi toast setiap proses berhasil.
  - Handdle Proses Import

- Membuat Script PHP untuk :
  - Menampilkan baris tabel data.
  - Proses submit tambah, edit dan delete data.
  - Referensi data untuk select2.
  - Proses Export data ke excel
  - Proses Import Data dari Excel Ke database

**Keamanan :**

- Lakukann sanitasi data baik pada saat select, insert, update.

**Style :**

- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

**Validasi**

- Lakukan Validasi pada saat tambah atau edit `medicationDenominatorCode` tidak boleh duplikat.
- Lakukan validasi pada saat tambah atau edit untuk atribut `medicationDenominatorSystem` harus berbentuk URL yang valid

## Tabel Data

- Secara default, urutkan data berdasarkan ID primary key secara descanding.
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.
- Berikut ini kolom yang ditampilkan :
  - No : Nomor Urut Data
  - Nama Denominator : `medicationDenominatorName`
  - Display : `medicationDenominatorDisplay`
  - Code : `medicationDenominatorCode`
  - System : `medicationDenominatorSystem`
  - Opsi : Menampilkan Dropdown Detail, Edit, Hapus

## Tambah Data

Form tambah data terdiri dari beberapa segment.

- Nama Denominator : `medicationDenominatorName` (Input Text)
- Display : `medicationDenominatorDisplay` (Input Text)
- Code : `medicationDenominatorCode` (Input Text)
- System : `medicationDenominatorSystem` (Input Text dengan Validasi URL)

## Edit Data

- Form Edit tidak jauh berbeda dengan form tambah.

## Detail Data

- Menampilkan modal detail
- Menampilkan informasi `Denominator` berdasarkan database lengkap dengan metadata

## Hapus Data

- Modal hapus data menampilkan detail informasi referensi Denominator.
- Dibawahnya kemudian terdapat redaksi konfirmasi hapus "Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakun akan menghapus data ini"
- Redaksi konfirmasi hapus dibungkus oleh alert-warning.

## Export/Import

- Ketika di click tomvol Export/Import akan menampilkan dropdown yang terdiri dari Export dan Import.

**Export :**

- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel `medication_denominator`.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan :
  - No : Nomor Urut Data
  - Nama Denominator: `medicationDenominatorName`
  - Display : `medicationDenominatorDisplay`
  - Code : `medicationDenominatorCode`
  - Sistem Referensi: `medicationDenominatorSystem`

**Import :**

- pada saat user click tombol import, maka sistem akan menampilkn form modal import.
- Pada modal import akan menampilkan text petunjuk cara import
- Pada Petunjuk tersebut berikan link template file excel `_Page\Denumerator\TemplateDenominator.xlsx`.
- Form input type file import dalam bentuk DropZone (Lihat Contohnya di `_Page\Allergen\ModalAllergen.php`).
- File Template berisikan tabel siap diisi yang menampilkan kolom :
  - No : Nomor Urut Data
  - Nama Denominator: `medicationDenominatorName`
  - Display : `medicationDenominatorDisplay`
  - Code : `medicationDenominatorCode`
  - Sistem Referensi: `medicationDenominatorSystem`

- Proses Import meliputi :
  - Lakukan Validasi Mandatory pada setiap baris data yang akan diinput.
  - Lakukan validasi `medicationDenominatorCode` tidak boleh duplikat pada setiap baris data yang akan diinput.
  - Lakukan validasi jumlah karakter pada masing-masing kolom setiap barisnya sesuai struktur tabel.
  - Tampilkan tabel hasil proses import, beri keterangan apakah data berhasil atau tidak.
  - Tabel notifikasi proses import tersebut dibungkus komponen scroll.

## Keterangan

Jika ada yang tidak jelas, atau ada yang perlu dikonfirmasi silahkan ajukan pertanyaan!
