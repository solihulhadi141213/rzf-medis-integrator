# Medication Form

Merupakan fitur untuk mengelola data Medication Form pada tabel `medication_form_reference`.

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

- Pastikan fitur ditulis di `_Page/MedicationForm`
- Membuat halaman utama di `_Page/MedicationForm/MedicationForm.php` yang berisikan :
  - Tombol Export/Import
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data `Referensi Medication Form`
  - Pagging
- Membuat tampilan modal `_Page/MedicationForm/ModalMedicationForm.php` yang berisikan :
  - Form Filter
  - Tambah `Referensi Medication Form`
  - Detail `Referensi Medication Form`
  - Edit/Ubah `Referensi Medication Form`
  - Hapus `Referensi Medication Form`
  - Export `Data Referensi Medication Form`
  - Import `Data Referensi Medication Form` dari excel ke database.
- Membuat script Jquery/Javascript `_Page\MedicationForm\MedicationForm.js` yang berfungsi :
  - Handdle tampilan tabel, filter dan pagging.
  - Handdle form tambah data dan submit data.
  - Handdle form edit data dan submit edit data.
  - Handdform delete dan submit delete.
  - Handdle notifikasi toast setiap proses berhasil.
  - Handdle Proses Import
  - Hanndle tampilan select2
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

- Lakukan Validasi pada saat tambah atau edit `medicationFormCode` tidak boleh duplikat.
- Lakukan validasi pada saat tambah atau edit untuk atribut `medicationFormSystem` harus berbentuk URL yang valid

## Tabel Data

- Secara default, urutkan data berdasarkan ID primary key secara descanding.
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.
- Berikut ini kolom yang ditampilkan :
  - No : Nomor Urut Data
  - Kategori : `medicationFormCategory`
  - Nama Sediaan : `medicationFormName`
  - Display : `medicationFormDisplay`
  - Code : `medicationFormCode`
  - Opsi : Menampilkan Dropdown Detail, Edit, Hapus

## Tambah Data

Form tambah data terdiri dari beberapa segment.

- Kategori Sediaan : `medicationFormCategory` (Select2, menampilkan 10 kategori secara distinct dari tabel `medication_form_reference`)
- Group Sediaan : `medicationFormGroup` (Select Option Obat/Alkes)
- Nama Sediaan : `medicationFormName` (Input text)
- Display Sediaan : `medicationFormDisplay` (Input text)
- Code Sediaan : `medicationFormCode` (Input text)
- Sistem Referensi `medicationFormSystem` (Input text dengan validasi URL)

## Edit Data

- Form Edit tidak jauh berbeda dengan form tambah.
- Tetap menggunakan select2 untuk mempermudah perubahan.

## Detail Data

- Menampilkan modal detail
- Menampilkan informasi satuan sediaan berdasarkan database

## Hapus Data

- Modal hapus data menampilkan detail informasi referensi satuan sediaan.
- Dibawahnya kemudian terdapat redaksi konfirmasi hapus "Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakun akan menghapus data ini"
- Redaksi konfirmasi hapus dibungkus oleh alert-warning.

## Export/Import

- Ubah tombol export menjadi Export/Import.
- Ketika di click akan menampilkan dropdown yang terdiri dari Export dan Import.

**Export :**

- Pada Tombol Export, informasi total baris data dalam bentuk text bold biasa (Bukan Form) dan menampilkan jumlah baris data dari tabel `medication_form_reference`.
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan :
  - No : Nomor Urut Data
  - Kategori : `medicationFormCategory`
  - Group Sediaan : `medicationFormGroup`
  - Nama Sediaan : `medicationFormName`
  - Display Sediaan : `medicationFormDisplay`
  - Kode Sediaan : `medicationFormCode`
  - Sistem Referensi: `medicationFormSystem`

**Import :**

- pada saat user click tombol import, maka sistem akan menampilkn form modal import.
- Pada modal import akan menampilkan text petunjuk cara import berikut dengan link template file excel `_Page\MedicationForm\TemplateMedicationForm.xlsx`.
- Form input type file import dalam bentuk DropZone (Lihat Contohnya di `_Page\Allergen\ModalAllergen.php`).
- File Template berisikan tabel siap diisi yang menampilkan kolom :
  - No : Nomor Urut Data
  - Kategori : Kategori medication form
  - Group : Alkes/Obat
  - Nama Sediaan : Nama Medication Form
  - Display : Display Medication Form
  - Code : Code Medication Form
  - System : Sistem Referensi Medication Form

- Proses Import meliputi :
  - Lakukan Validasi Mandatory pada setiap baris data yang akan diinput.
  - Lakukan validasi `medicationFormCode` tidak boleh duplikat pada setiap baris data yang akan diinput.
  - Lakukan validasi jumlah karakter pada masing-masing kolom setiap barisnya sesuai struktur tabel.
  - Tampilkan tabel hasil proses import, beri keterangan apakah data berhasil atau tidak.
  - Tabel notifikasi proses import tersebut dibungkus komponen scroll.

## Keterangan

Jika ada yang tidak jelas, atau ada yang perlu dikonfirmasi silahkan ajukan pertanyaan!
