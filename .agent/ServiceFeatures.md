# Ketentuan Pengelolaan Service Features Pada Instaler
Pelajari  `DB\service_feature.json` yang sudah saya perbaharui.
File `DB\service_feature.json` hanya digunakan untuk insert data ke tabel `service_feature` pada saat pertama kali melakukan instal `_Config\Installer.php`.

## Keterangan
File `DB\service_feature.json` merupakan referensi standar fitur (API Service) yang tersedia (`service_feature`).
Pada saat instalasi awal, sistem akan melakukan insert pada database `service_feature` berdasarkan `DB\service_feature.json` ini.

## Penjelasan Parameter Data
- `feature_category`   : kelompok fitur
- `feature_name`       : nama fitur
- `feature_description`: informasi fungsi dan penjelasan fitur
- `endpoint`           : endpoint yang digunakan.
- `permission_access`  : Menunjukan bahwa service API memerlukan validasi ijin akses pengguna atau tidak (jika true maka service API memerlukan validasi ijin akses).

## Cara menentukan `feature_category`
Beberapa fitur memeiliki sub kategori hingga beberapa tingkatan.
Untuk menentukan nilai `feature_category` pada sebuah fitur, dilakukan dengan cara menggabungkan beberapa `feature_category`.
**Contoh :**
```
{
    "feature_category": "Reference",
    "service_feature" : [
        {
            "feature_category": "Allergen",
            "service_feature" : [
                {
                    "feature_name"       : "List Allergen",
                    "feature_description": "Menampilkan Daftar Allergen",
                    "endpoint"           : "_API/Reference/Allergen/Allergen.php"
                },
                {
                    "feature_name"       : "Create Allergen",
                    "feature_description": "Membuat/menambah Data Allergen",
                    "endpoint"           : "_API/Reference/Allergen/CreateAllergen.php"
                },
                {
                    "feature_name"       : "Update Allergen",
                    "feature_description": "Mengupdate Data Allergen",
                    "endpoint"           : "_API/Reference/Allergen/UpdateAllergen.php"
                },
                {
                    "feature_name"       : "Delete Allergen",
                    "feature_description": "Menghapus Data Allergen",
                    "endpoint"           : "_API/Reference/Allergen/DeleteAllergen.php"
                }
            ]
        },
        {
            "feature_category": "Observation",
            "service_feature" : [
                {
                    "feature_name"       : "List Observation Reference",
                    "feature_description": "Menampilkan List Daftar Referensi Observation Dari Database",
                    "endpoint"           : "_API/Reference/Observation/Observation.php"
                },
                {
                    "feature_name"       : "Detail Observation Reference",
                    "feature_description": "Menampilkan Detail Referensi Observation Dari Database",
                    "endpoint"           : "_API/Reference/Observation/DetailObservation.php"
                },
                {
                    "feature_name"       : "Create Observation Reference",
                    "feature_description": "Menambah (Insert) Data Referensi Observation Baru",
                    "endpoint"           : "_API/Reference/Observation/CreateObservation.php"
                },
                {
                    "feature_name"       : "Update Observation Reference",
                    "feature_description": "Mengubah (Update) Data Referensi Observation Baru",
                    "endpoint"           : "_API/Reference/Observation/UpdateObservation.php"
                },
                {
                    "feature_name"       : "Delete Observation Reference",
                    "feature_description": "Menghapus Data Referensi Observation",
                    "endpoint"           : "_API/Reference/Observation/DeleteObservation.php"
                },
                {
                    "feature_category": "Age Group",
                    "service_feature" : [
                        {
                            "feature_name"       : "List Age Group Reference",
                            "feature_description": "Menampilkan List Daftar Referensi Age Group Dari Database",
                            "endpoint"           : "_API/Reference/Observation/AgeGroup/AgeGroup.php"
                        },
                        {
                            "feature_name"       : "Create Age Group Reference",
                            "feature_description": "Menambah (Insert) Data Referensi Age Group Baru",
                            "endpoint"           : "_API/Reference/Observation/AgeGroup/CreateAgeGroup.php"
                        },
                        {
                            "feature_name"       : "Update Age Group Reference",
                            "feature_description": "Mengubah (Update) Data Referensi Age Group Baru",
                            "endpoint"           : "_API/Reference/Observation/AgeGroup/UpdateAgeGroup.php"
                        },
                        {
                            "feature_name"       : "Delete Age Group Reference",
                            "feature_description": "Menghapus Data Referensi Age Group",
                            "endpoint"           : "_API/Reference/Observation/AgeGroup/DeleteAgeGroup.php"
                        }
                    ]
                }
            ]
        }
    ]
}
```
**Keterangan :**
Berdasarkan contoh tersebut, maka fitur "List Allergen", "Create Allergen", "Update Allergen", dan "Delete Allergen" memiliki feature_category = "Reference Allergen".
Begitu juga untuk fitur "List Age Group Reference", "Create Age Group Reference", "Update Age Group Reference", "Delete Age Group Reference", memiliki feature_category = "Reference Observation Age Group".

## Keamanan
Demi keamanan sistem, file `DB\service_feature.json` tidak boleh dijadikan acuan atau digunakan untuk validasi ijin akses secara dinamis.
File `DB\service_feature.json` hanya digunakan oleh agent Ai untuk menentukan apakah sebuah service API memerlukan validasi ijin akses pengguna atau tidak.
Validasi ijin akses tetap menggunakan script pada masing-masing Service API.