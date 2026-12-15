# Account Level
Merupakan fitur untuk mengelola data level/entitas akses pada tabel `account_level`.

## Instruksi Penting
Jujur, Tidak Mengira-ngira, Akurat, Presisi.

## Tahapan Pengembangan
- Pelajari `.agentrules` sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- Pelajari `DB\service_feature.json` untuk memahami referensi ijin akses fitur.
- Pelajari `.agent\Allergen.CodingRules.md` untuk memahami aturan penulisan coding.
- Pelajari `.agent\Allergen.CodingSkill.md` untuk memahami kemampuan penulisan script yang benar.
- Palajari `DB\schema.sql` untuk memahami struktur tabel pada database.

## Persiapan
- Pastikan fitur ditulis di `_Page/AccountLevel`
- Membuat halaman utama fitur `_Page\AccountLevel\AccountLevel.php` yang berisikan :
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data Account Level
  - Pagging
- Membuat tampilan modal `_Page\AccountLevel\ModalAccountLevel.php` yang berisikan :
  - Form Filter
  - Tambah Level Akses
  - Detail Level Akses
  - Edit/Ubah Level Akses
  - Hapus Level Akses
- Membuat script Jquery/Javascript `_Page\AccountLevel\AccountLevel.js` yang berfungsi :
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

**Perbaikan Data Tabel**
Secara default, urutkan data berdasarkan ID primary key secara descanding. 
Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.

**Perbaikan Modal Tambah**
- Pada form tambah level/entitas akses perlu ditambahkan form multiple checkbox berisikan daftar `service_feature`
- Buat daftar `service_feature` bertingkat sesuai `feature_category`.
- Bungkus dalam list group yang rapih.
- Tambahkan Check All, untuk tingkat `feature_category` dan untuk tingkat global.
- Apabila user click check all pada tingkap `feature_category` maka semua anggota `service_feature` miliknya di check.
- Apabila user check all pada tingkat global maka semua `service_feature` di check.
- Ketika submit, lakukan validasi bahwa setidaknya sebuah level/entitas yang dibuat harus memiliki sebuah `account_level_reference`.
- Simpan semua `service_feature` yang dipilih pada `account_level_reference`

**Perbaikan Modal Edit**
- Pada form edit tidak jauh berbeda dengan form tambah.
- Perbedaannya pada proses submit.
- Sistem perlu melakukan balancing mana `service_feature` yang harus di hapus dan mana yang harus ditambahkan.

**Perbaikan Modal Detail**
- Pada modal detail, daftar fitur yang dirujuk perlu dirapihkan. 
- Tampilkan semua daftar fitur dari tabel `service_feature`.
- Bungkus dalam list group, dan masing-masing fitur diberi tanda checlist jika terdaftar pada tabel `account_level_reference`.
- Agar ketinggian modal terkontrol, pada pembungkus daftar `service_feature` (List Group) tersebut perlu dibuat scroll.

**Perbaikan Modal Hapus**
Pada modal hapus, tidak perlu ada daftar `account_level_reference`. Hanya menampilkan nama level akses dan deskripsi saja. Kemudian redaksi konfirmasi hapus dibawahnya.