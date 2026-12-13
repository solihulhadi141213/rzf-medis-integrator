# Laporan Pemeriksaan `DB/service_feature.json`

Tanggal pemeriksaan: 12 Desember 2026

## Cakupan dan metode

- Membaca `.agent/.agentrules` terlebih dahulu. Pemeriksaan mengikuti ketentuan bahwa JSON ini merupakan referensi saat instalasi awal, bukan mekanisme validasi izin runtime.
- Memuat dan menelusuri struktur JSON secara rekursif, termasuk `service_feature` bertingkat.
- Mencocokkan path `endpoint` dengan file PHP di repositori (pencocokan path tidak membedakan kapitalisasi).
- Memeriksa nama fitur duplikat, nilai `permission_access`, dan keberadaan pemanggilan `ValidatePermission()` pada endpoint yang terdaftar.
- Pemeriksaan izin bersifat statis. Endpoint yang tidak menggunakan helper tersebut tetap perlu pemeriksaan manual untuk memastikan tidak ada pemeriksaan izin khusus dengan mekanisme lain.

## Ringkasan

| Pemeriksaan | Hasil |
|---|---:|
| Entri fitur dengan endpoint | 176 |
| Entri dengan `permission_access: true` | 176 |
| Path endpoint ditemukan | 172 |
| Path endpoint tidak ditemukan | 4 |
| Nama fitur yang terduplikasi | 1 nama (muncul 2 kali) |
| Endpoint terdaftar tanpa pemanggilan eksplisit `ValidatePermission()` | 35 dari 172 endpoint yang ditemukan |
| File PHP di `_API` yang tidak tercantum sebagai endpoint fitur | 12 |

Struktur JSON dapat dibaca dan seluruh entri memiliki `feature_name`, `endpoint`, serta nilai boolean untuk `permission_access`. Tidak ditemukan endpoint duplikat.

## Temuan yang perlu ditindaklanjuti

### 1. Path endpoint tidak ditemukan

| Fitur | Path pada JSON | Temuan |
|---|---|---|
| Search Medical Personel By NIK | `_API/Reference/MedicalPersonel/SearchMedicalPersonelByNIK.php` | File yang ada bernama `SearchPractitionerByNik.php`; verifikasi apakah ini endpoint yang dimaksud, lalu samakan nama/path. |
| List Coded Reference | `_API/Reference/Observation/Coded/Coded.php` | File `Coded.php` tidak ditemukan. Direktori tersebut hanya memiliki endpoint Create, Update, dan Delete Coded. Pastikan endpoint daftar memang belum dibuat atau path-nya keliru. |
| List Range Reference | `_API/Reference/Observation/Range/ListRange.php` | File `ListRange.php` tidak ditemukan. Direktori Range hanya memiliki endpoint Create, Update, dan Delete Range. Pastikan endpoint daftar memang belum dibuat atau path-nya keliru. |
| List Episode Of Care | `_API/EpisodeOfCare/ListEpisodeOfCare.php` | File daftar yang ada adalah `_API/EpisodeOfCare/EpisodeOfCare.php`; kemungkinan path pada JSON perlu disesuaikan. |

### 2. Nama fitur duplikat

`Update Account Level` digunakan oleh dua endpoint berbeda:

- `_API/Account/UpdateAccountLevel.php`
- `_API/AccountLevel/UpdateAccountLevel.php`

Karena endpoint mengidentifikasi izin melalui nama fitur atau `id_service_feature`, nama yang sama berisiko membuat pemetaan izin ambigu, khususnya bila kode mencari `feature_name` dengan `LIMIT 1`. Berikan nama fitur yang unik dan konsisten dengan fungsi masing-masing setelah memastikan maksud kedua endpoint.

### 3. Pemeriksaan izin pada endpoint

Semua entri menyatakan `permission_access: true`, tetapi pada 35 endpoint yang file-nya tersedia tidak ditemukan pemanggilan eksplisit `ValidatePermission()`. Temuan ini bukan bukti otomatis bahwa endpoint tidak memiliki pemeriksaan izin: sebagian mungkin memiliki validasi khusus. Namun, deklarasi JSON perlu dicocokkan dengan implementasi aktual sesuai aturan `.agent/.agentrules`.

Contoh yang terlihat hanya memvalidasi token aplikasi dan tidak terlihat memeriksa `account_token` atau permission pengguna:

- `_API/Account/ListAccount.php`
- `_API/AccountLevel/ListAccountLevel.php`
- `_API/Reference/Region/Province/Province.php`
- `_API/Reference/Region/City/City.php`
- `_API/Reference/BodySite/BodySite.php`
- `_API/Reference/ICD/icd.php`
- `_Proxy/ImageProxy/AccountImage.php`

35 endpoint tanpa pemanggilan helper eksplisit (pemeriksaan manual diperlukan):

- `_API/Account/ListAccount.php`
- `_API/Account/UpdateAccountLevel.php`
- `_API/AccountLevel/ListAccountLevel.php`
- `_API/AccountLevel/DetailAccountLevel.php`
- `_API/Reference/Region/ExportRegion.php`
- `_API/Reference/Region/ImportRegion.php`
- `_API/Reference/Region/Province/Province.php`
- `_API/Reference/Region/Province/CreateProvince.php`
- `_API/Reference/Region/Province/UpdateProvince.php`
- `_API/Reference/Region/Province/DeleteProvince.php`
- `_API/Reference/Region/City/City.php`
- `_API/Reference/Region/City/CreateCity.php`
- `_API/Reference/Region/City/UpdateCity.php`
- `_API/Reference/Region/City/DeleteCity.php`
- `_API/Reference/Region/District/District.php`
- `_API/Reference/Region/District/CreateDistrict.php`
- `_API/Reference/Region/District/UpdateDistrict.php`
- `_API/Reference/Region/District/DeleteDistrict.php`
- `_API/Reference/Region/Village/Village.php`
- `_API/Reference/Region/Village/CreateVillage.php`
- `_API/Reference/Region/Village/UpdateVillage.php`
- `_API/Reference/Region/Village/DeleteVillage.php`
- `_API/Reference/BodySite/BodySite.php`
- `_API/Reference/BodySite/CreateBodySite.php`
- `_API/Reference/BodySite/UpdateBodySite.php`
- `_API/Reference/BodySite/DeleteBodySite.php`
- `_API/Reference/ICD/icd.php`
- `_API/Reference/ICD/CreateICD.php`
- `_API/Reference/ICD/UpdateICD.php`
- `_API/Reference/ICD/DeleteICD.php`
- `_API/Reference/MedicalPersonel/MedicalPersonel.php`
- `_API/Reference/Observation/AgeGroup/AgeGroup.php`
- `_Proxy/ImageProxy/AccountImage.php`
- `_Proxy/ImageProxy/MedicalPersonelImage.php`
- `_Proxy/ImageProxy/PatientImage.php`

### 4. Endpoint PHP yang belum terdaftar dalam JSON

File berikut ditemukan di `_API`, tetapi tidak tercantum sebagai endpoint pada `service_feature.json`:

- `_API/Account/ListServiceFeature.php`
- `_API/Account/Login.php`
- `_API/Account/Logout.php`
- `_API/EpisodeOfCare/EpisodeOfCare.php`
- `_API/Profile/DetailProfile.php`
- `_API/Profile/ListFeaturesPermission.php`
- `_API/Profile/UpdateFoto.php`
- `_API/Profile/UpdatePassword.php`
- `_API/Profile/UpdateProfile.php`
- `_API/Reference/MedicalPersonel/SearchPractitionerByNik.php`
- `_API/Reference/Polyclinic/SearchPolyclinicCode.php`
- `_API/Token/get_token.php`

Sebagian file tampak sebagai endpoint autentikasi atau utilitas yang mungkin memang tidak dikelola sebagai permission feature. Tetap verifikasi `EpisodeOfCare.php`, `SearchPractitionerByNik.php`, dan `SearchPolyclinicCode.php` karena fungsinya berdekatan dengan fitur referensi yang tercatat atau path yang tidak cocok.

## Kesimpulan

Temuan utama adalah empat path endpoint yang tidak cocok dengan file aktual, duplikasi nama `Update Account Level`, serta ketidaksesuaian yang perlu diverifikasi antara `permission_access: true` dan implementasi validasi izin pada 35 endpoint. JSON sendiri berhasil dibaca dan seluruh entri memenuhi pemeriksaan bentuk dasar. Pemeriksaan ini hanya menghasilkan laporan; tidak ada perubahan pada JSON atau script endpoint.
