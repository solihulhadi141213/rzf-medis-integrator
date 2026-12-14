# Pengaturan Google API
Fitur Google API berfungsi untuk mengelola parameter yang nantinya digunkan untuk fitur login dengan google.

## Rincian
**Directory Feature :** `_Page\GoogleApi`
**Ijin Akses :** true
**Sub Features :** 
- Tombol Filter
- Tombol Tambah
- Card Tabel Data
  - Detail
  - Edit
  - Hapus
- Pagging

**Aturan Khusus :**
- Hanya boleh 1 data yang aktif (status=1).
- Jika salah satu diaktifkan maka yang lain di non aktifkan
- Berkaitan dengan tabel `setting_google`

**Keamanan :**
- Lakukann sanitasi data baik pada saat select, insert, update.

## Langkah-langkah
- Pelajari dan pahami `.agentrules`
- Pelajari `.agent\style.rules.md`.
- Pelajari cara penulisan script melalui`.agent\Allergen.CodingRules.md` dan `.agent\Allergen.CodingSkill.md`
- Pelajari `.agent\Allergen.Skill.md` dan pahami cara kerjanya
- Konsiten cara dan gaya penulisan code seperti pada fitur Allergen.
- Buat script untuk `_Page\GoogleApi\GoogleApi.php` mengikuti pola yang sama.
- Buat script untuk `_Page\GoogleApi\ModalGoogleApi.php` mengikuti pola dan menyesuaikan sub fitur apa saja yang diperlukan.
- Buat script untuk `_Page\GoogleApi\GoogleApi.js` sebagai handdler proses sub fitur yang dibutuhkan.
- Buat script lainnya yang dibutuhkan untuk memenuhi proses yang ada.
- Buat Tombol Login Dengan Google pada halaman Login.php dan implementasikan.
