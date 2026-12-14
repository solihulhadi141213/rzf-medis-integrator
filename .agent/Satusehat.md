# Pengaturan Kredensial Satusehat
Fitur satusehat berfungsi untuk mengelola pengaturan kredensial koneksi dengan satusehat sesuai tabel satusehat.

## Rincian
**Directory Feature :** `_Page\SatuSehat`
**Ijin Akses :** true
**Sub Features :** 
- Tombol Filter
- Tombol Tambah Setting
- Card Tabel Data Setting
  - Detail Setting
  - Edit Setting
  - Hapus Setting
  - Uji Koneksi
- Pagging

**Aturan Khusus :**
- Hanya boleh ada 1 data setting yang aktif
- Jika ada satu yang di aktifkan maka yang lainnya jadi inactive

**Keamanan :**
- Lakukann sanitasi data baik pada saat select, insert, update.

## Langkah-langkah
- Pelajari `.agentrules`
- Pelajari `.agent\style.rules.md`
- Pelajari `.agent\Allergen.Skill.md`
- Buat script untuk `_Page\SatuSehat\SatuSehat.php` mengikuti pola yang sama.
- Buat script untuk `_Page\SatuSehat\ModalSatuSehat.php` mengikuti pola dan menyesuaikan sub fitur apa saja yang diperlukan.
- Buat script untuk `_Page\SatuSehat\SatuSehat.js` sebagai handdler proses sub fitur yang dibutuhkan.
- Buat script lainnya yang dibutuhkan.