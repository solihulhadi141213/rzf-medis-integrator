# Laporan Pemeriksaan `DB/service_feature.json`

Tanggal pemeriksaan: 10 Desember 2026

## Ringkasan

- Data diperiksa secara rekursif, termasuk subkategori di dalam `service_feature`.
- Jumlah entri yang memiliki `endpoint`: **173**.
- Endpoint yang cocok dengan file di repositori: **152**.
- Endpoint yang tidak ditemukan: **21**.
- Pencocokan path mengabaikan perbedaan kapitalisasi huruf, tetapi nama dan susunan folder harus cocok.

## Pemeriksaan istilah

### Temuan yang disarankan untuk diperbaiki

| Nilai saat ini | Saran | Catatan |
|---|---|---|
| `Aplication Credential` | `Application Credential` | Ejaan bahasa Inggris `Application` memakai dua huruf `p`. Nilai ini muncul di kategori utama dan berulang pada item `List Credential`. Item tersebut juga memiliki `feature_category` sendiri yang sebaiknya tidak diperlukan bila kategori induk sudah dipakai. |
| `Vilage`, `List Vilage`, `Create Vilage`, `Update Vilage`, `Delete Vilage` | `Village`, `List Village`, `Create Village`, `Update Village`, `Delete Village` | Ejaan `Vilage` tidak baku dalam bahasa Inggris. Nama folder dan file endpoint saat ini juga memakai `Vilage`; jika penamaan dibetulkan, endpoint dan nama file perlu diselaraskan. |
| `Care Plane` dan nama fitur terkait | `Care Plan` dan nama fitur terkait | Istilah layanan adalah *Care Plan*; `Plane` berarti pesawat/bidang, bukan rencana. Nama endpoint yang mengarah ke `_API/CarePlan/` sudah memakai ejaan `Plan`. |
| `Create Account`: `Membuat, Menambah Akun Pengguna Baru` | `Membuat akun pengguna baru` atau `Menambahkan akun pengguna baru` | “Membuat” dan “menambah” menyampaikan tindakan yang berulang. Pilih satu kata kerja agar deskripsi ringkas. |
| Beragam deskripsi memakai `Mengupdate`, `Memperbaharui`, serta sisipan `(INSERT)`, `(Update)`, `(Delete)` | Gunakan pola konsisten, misalnya `Memperbarui`, `Membuat`, dan `Menghapus` | Campuran ejaan, kapitalisasi, dan istilah teknis Inggris membuat gaya deskripsi tidak seragam. Istilah CRUD dapat dihilangkan bila tidak diperlukan pengguna. |
| Deskripsi memakai `List` atau nama resource Inggris tanpa padanan Indonesia | Gunakan istilah Indonesia atau tetapkan gaya bilingual secara konsisten | Contoh: `Menampilkan List Daftar Nakes Dari Database` redundan (`List` dan `Daftar`) serta kapitalisasi kata tidak konsisten. |

### Catatan konsistensi nama

- Nama kategori, fitur, dan deskripsi mencampur bahasa Indonesia dan Inggris. Ini dapat dipertahankan, tetapi sebaiknya ada pola tetap: misalnya nama fitur/kategori menggunakan istilah API Inggris, sedangkan deskripsi menggunakan bahasa Indonesia.
- Ejaan seperti `Medical Personel` dipakai konsisten pada beberapa nama, path, serta nama file proyek. Jika ingin mengikuti bahasa Inggris baku (`Personnel`), perubahan perlu dilakukan serentak pada data dan file terkait. Ini bukan penyebab endpoint dianggap hilang karena pemeriksaan path tidak membedakan kapitalisasi.
- Istilah `Satusehat` dan `SATUSEHAT` memiliki kapitalisasi berbeda dalam deskripsi. Tetapkan satu bentuk resmi.
- `Ijin` pada deskripsi `Update Account Level Reference` sebaiknya ditulis `Izin`.
- Deskripsi `Update Body Site` menyebut “Mengupdate Daftar Referensi” sementara aksi fiturnya memperbarui data; sesuaikan objek deskripsi dengan perilaku endpoint.

## Pemeriksaan endpoint yang tidak cocok

### Path kemungkinan salah nama atau lokasi

| Kategori / fitur | Endpoint di JSON | Temuan / saran |
|---|---|---|
| Account / Update Password Account | `_API/Account/UpdatePasswordAccount.php` | Tidak ada. File yang tersedia: `_API/Account/UpdateAccountPassword.php`; kemungkinan endpoint perlu diarahkan ke file tersebut. |
| Account / Update Foto Account | `_API/Account/UpdateFotoAccount.php` | Tidak ada. File yang tersedia: `_API/Account/UpdateAccountPhoto.php`; kemungkinan endpoint perlu diarahkan ke file tersebut. |
| Reference / Observation / Coded / List Coded Reference | `_API/Reference/Observation/Coded/AgeGroup.php` | Tidak ada. File dengan nama yang sama ditemukan di `_API/Reference/Observation/AgeGroup/AgeGroup.php`; periksa apakah endpoint memang merujuk ke kelompok umur atau resource coded lain. |
| Episode Of Care / List Episode Of Care | `_API/EpisodeOfCare/ListEpisodeOfCare.php` | Tidak ada. File daftar yang tersedia adalah `_API/EpisodeOfCare/EpisodeOfCare.php`; kemungkinan endpoint perlu diarahkan ke file tersebut. |

### File endpoint tidak ditemukan di repositori

Path berikut tidak memiliki file yang cocok, termasuk file dengan nama dasar yang sama di lokasi lain. Pastikan fitur memang tersedia; jika tersedia, koreksi path sesuai lokasi implementasi, dan jika belum, tandai sebagai belum diimplementasikan.

| Kategori / fitur | Endpoint di JSON |
|---|---|
| Reference / City / Create City | `_API/Reference/Region/City/CreateCity.php` |
| Reference / City / Update City | `_API/Reference/Region/City/UpdateCity.php` |
| Reference / City / Delete City | `_API/Reference/Region/City/DeleteCity.php` |
| Reference / District / Create District | `_API/Reference/Region/District/CreateDistrict.php` |
| Reference / District / Update District | `_API/Reference/Region/District/UpdateDistrict.php` |
| Reference / District / Delete District | `_API/Reference/Region/District/DeleteDistrict.php` |
| Reference / Vilage / Create Vilage | `_API/Reference/Region/Vilage/CreateVilage.php` |
| Reference / Vilage / Update Vilage | `_API/Reference/Region/Vilage/UpdateVilage.php` |
| Reference / Vilage / Delete Vilage | `_API/Reference/Region/Vilage/DeleteVilage.php` |
| Reference / Body Site / Create Body Site | `_API/Reference/BodySite/CreateBodySite.php` |
| Reference / Body Site / Update Body Site | `_API/Reference/BodySite/UpdateBodySite.php` |
| Reference / Body Site / Delete Body Site | `_API/Reference/BodySite/DeleteBodySite.php` |
| Reference / ICD / Create ICD | `_API/Reference/ICD/CreateICD.php` |
| Reference / ICD / Update ICD | `_API/Reference/ICD/UpdateICD.php` |
| Reference / ICD / Delete ICD | `_API/Reference/ICD/DeleteICD.php` |
| Reference / Medical Personel / Search Medical Personel By NIK | `_API/Reference/MedicalPersonel/SearchMedicalPersonelByNIK.php` |
| Reference / Observation / Range / List Range Reference | `_API/Reference/Observation/Range/ListRange.php` |

## Kesimpulan

Sebagian besar endpoint terdaftar mengarah ke file yang tersedia. Sebelum JSON dipakai sebagai daftar akses fitur, perbaiki empat path yang kemungkinan hanya berbeda nama dari file aktual, lalu verifikasi 17 path yang file implementasinya tidak ditemukan. Rapikan pula ejaan `Application`, `Village`, dan `Care Plan`, serta samakan pola penulisan nama dan deskripsi.
