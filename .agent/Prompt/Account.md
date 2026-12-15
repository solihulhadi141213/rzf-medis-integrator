# Buat sebuah Fitur Dengan Ketentuan Sebagai Berikut

## Nama Fitur
Nama Fiturnya adalah **Account**
Merupakan fitur untuk mengelola data `Akun Akses` pengguna pada tabel `account_level`.

## Instruksi Penting
Jujur, Tidak Mengira-ngira, Akurat, Presisi.

## Tahapan Pengembangan
- Pelajari `.agentrules` sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- Pelajari `DB/service_feature.json` untuk memahami referensi ijin akses fitur.
- Pelajari `.agent/Allergen.CodingRules.md` untuk memahami aturan penulisan coding.
- Pelajari `.agent/Allergen.CodingSkill.md` untuk memahami kemampuan penulisan script yang benar.
- Palajari `DB/schema.sql` untuk memahami struktur tabel pada database.

## Persiapan
- Base URL fitur :`index.php?Page=Account`
- Tulis index fitur pada :
  - `_partial/RoutingPage.php`
  -` _partial/RoutingJs.php`
  - `_partial/Modal.php`
- Pastikan fitur ditulis di `_Page/Account`
- Membuat halaman utama fitur `_Page/Account/Account.php` yang berisikan :
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data Account
  - Pagging
- Membuat tampilan modal `_Page/Account/ModalAccount.php` yang berisikan :
  - Form Filter
  - Tambah `Akun Akses`
  - Detail `Akun Akses` : Menampilkan detail informasi akun pengguna, sertakan list group `account_permission`.
  - Edit/Ubah `Akun Akses`
  - Edit/Ubah Ijin Akses `Akun Akses` : Berfungsi untuk mengubah tabel `account_permission`
  - Hapus `Akun Akses` 
- Membuat script Jquery/Javascript `_Page/Account/Account.js` yang berfungsi :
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
- **Form :** Gunakan style tampilan form yang berjajar secara vertikal.
- **Card Tabel Data :** Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

## Lanjutan

**Card Data Tabel**
- Secara default, urutkan data berdasarkan ID primary key secara descanding. 
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.

**Modal Edit**
- Pada form edit tidak jauh berbeda dengan form tambah.
- Perbedaannya pada proses submit.
- Apabila user upload foto profile, berarti ubah foto profile lama.
- Tambahkan checklist untuk mengahpus foto profile tanpa upload foto profile baru.
- Gunakan dropzone pada form upload file foto.

**Modal Ubah Ijin Akses**
- Menampilkan list group `service_feature` yang dikelompokan bertingkat berdasarkan `feature_category`.
- Data `service_feature` yang terdaftar pada `account_permission` otomatis checked
- Bungkus dalam list group yang rapih dengan scroll.
- Tambahkan Check All, untuk tingkat `feature_category` dan untuk tingkat global.
- Apabila user click check all pada tingkap `feature_category` maka semua anggota `service_feature` miliknya di check.
- Apabila user check all pada tingkat global maka semua `service_feature` di check.
- Ketika submit, lakukan validasi bahwa setidaknya sebuah `Akun pengguna` yang dibuat harus memiliki sebuah `account_permission`.
- Simpan semua `service_feature` yang dipilih pada `account_permission`

**Modal Detail**
- Menampilkan informasi `Akun pengguna`
- Menampilkan `foto profile`
- Menampilkan list group `account_level_reference`.
- Buat scroll pada list group.

**Modal Hapus**
- Pada modal hapus, tidak perlu ada daftar `account_permission`. 
- Hanya menampilkan informasi detail `akun pengguna` (tanpa foto profile). 
- Redaksi konfirmasi hapus dibawahnya dibungkus dengan alert-warning.
- Cegah menghapus akun sendiri

**Keterangan :**
Jika ada yang tidak jelas, atau ada yang perlu dikonfirmasi silahkan ajukan pertanyaan!