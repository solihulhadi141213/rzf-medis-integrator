# Pengaturan API Key
Fitur API Key berfungsi untuk membuat kredensial akses aplikasi eksternal menuju backend aplikasi ini.
Setiap request akan melalui mekanisme otentifikasi keamanan berdasarkan data API Key.

## Rincian
**Directory Feature :** `_Page\ApiKey`
**Ijin Akses :** true
**Sub Features :** 
- Tombol Filter
- Tombol Tambah API Key
- Card Tabel Data API Key
  - Detail API Key
  - Edit API Key
  - Hapus API Key
- Pagging

**Aturan Khusus :**
- Bisa lebih dari 1 data yang aktif.
- Berkaitan dengan tabel `api_key`
- String asli `client_id` dan `client_key` ditampilkan.
- Terdapat tomboll copy pada informasi `client_id` dan `client_key` di Modal Detail Api Key
- Terdapat tombol untuk generate pada form input `client_id` dan `client_key` pada form tambah API key

**Keamanan :**
- Lakukann sanitasi data baik pada saat select, insert, update.

## Langkah-langkah
- Pelajari `.agentrules`
- Pelajari `.agent\style.rules.md`
- Pelajari `.agent\Allergen.Skill.md` dan pahami cara kerjanya
- Konsiten cara dan gaya penulisan code seperti pada fitur Allergen.
- Buat script untuk `_Page\ApiKey\ApiKey.php` mengikuti pola yang sama.
- Buat script untuk `_Page\ApiKey\ModalApiKey.php` mengikuti pola dan menyesuaikan sub fitur apa saja yang diperlukan.
- Buat script untuk `_Page\ApiKey\ApiKey.js` sebagai handdler proses sub fitur yang dibutuhkan.
- Buat script lainnya yang dibutuhkan untuk memenuhi proses yang ada.
