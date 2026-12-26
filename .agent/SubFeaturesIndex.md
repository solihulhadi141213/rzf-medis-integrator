# Index Sub Fitur
Berikut ini adalah catatan index sub fitur untuk memetakan lokasi penulisan kode sub fitur yang digunakan, tujuannya untuk mempermudah memahami dimana lokasi file sebuah sub fitur ditulis.

## Form Filter
**Keterangan :** Berfungsi untuk melakukan pencarian pada tabel secara dinamis.
| Features | Information | Directory | ID/CLASS |
| ----------- | ----------- | --------- | --------- |
| Account | Filter Data Account Dinamis | `_Page\Account\ModalAccount.php` | `ModalFilterAccount` |
| Account Level | Filter Data Level Account Dinamis | `_Page\AccountLevel\ModalAccountLevel.php` | `ModalFilterAccountLevel` |
| Account Request | Filter data permintaan akses | `_Page\AccountRequest\ModalAccountRequest.php` dan `_Page\AccountRequest\FormFilter.php` | `ModalFilter`, `ProsesFilter`, `FormFilter`, `keyword_form` |
| Allergen | Filter data referensi alergen | `_Page\Allergen\ModalAllergen.php` dan `_Page\Allergen\FormFilter.php` | `ModalFilter`, `ProsesFilter`, `FormFilter`, `keyword_form` |
| API Key | Filter data API Key | `_Page\ApiKey\ModalApiKey.php` | `ModalFilterApiKey`, `FormFilterApiKey` |
| Body Site | Filter data referensi Body Site | `_Page\BodySite\ModalBodySite.php` dan `_Page\BodySite\FormFilter.php` | `ModalFilter`, `ProsesFilter`, `FormFilter`, `keyword_form` |
| Denominator | Filter data denominator obat | `_Page\Denominator\ModalDenominator.php` dan `_Page\Denominator\FormFilter.php` | `ModalFilter`, `ProsesFilter`, `FormFilter`, `keyword_form` |
| Email Gateway | Filter data email gateway | `_Page\EmailGateway\ModalEmailGateway.php` | `ModalFilterEmailGateway`, `ProsesFilterEmailGateway` |
| Episode of Care | Filter data referensi Episode of Care | `_Page\EpisodeOfCare\ModalEpisodeOfCare.php` dan `_Page\EpisodeOfCare\FormFilter.php` | `ModalFilter`, `ProsesFilter`, `FormFilter`, `keyword_form` |
| Features | Filter data kode fitur | `_Page\Features\ModalFeatures.php` | `ModalFilterFeatures`, `FormFilterFeatures` |
| Google API | Filter data konfigurasi Google API | `_Page\GoogleApi\ModalGoogleApi.php` | `ModalFilterGoogleApi`, `FormFilterGoogleApi` |
| ICD | Filter data referensi ICD | `_Page\Icd\ModalIcd.php` | `ModalFilterIcd`, `FormFilterIcd` |
| Inpatient | Pencarian kelas, ruangan, atau tempat tidur rawat inap | `_Page\Inpatient\ModalInpatient.php` | `ModalCariInpatient`, `FormCariInpatient` |
| Kunjungan | Filter data kunjungan | `_Page\Kunjungan\ModalKunjungan.php` | `ModalFilter`, `ProsesFilter` |
| Medical Personel | Filter data tenaga medis | `_Page\MedicalPersonel\ModalMedicalPersonel.php` | `ModalFilter`, `ProsesFilter` |
| Medication | Filter data obat | `_Page\Medication\ModalMedication.php` | `ModalFilter`, `ProsesFilter` |
| Medication Form | Filter data referensi sediaan obat | `_Page\MedicationForm\ModalMedicationForm.php` dan `_Page\MedicationForm\FormFilter.php` | `ModalFilter`, `ProsesFilter`, `FormFilter`, `keyword_form` |
| Numerator | Filter data numerator obat | `_Page\Numerator\ModalNumerator.php` dan `_Page\Numerator\FormFilter.php` | `ModalFilter`, `ProsesFilter`, `FormFilter`, `keyword_form` |
| Pasien | Filter data pasien | `_Page\Pasien\ModalPasien.php` | `ModalFilter`, `ProsesFilter` |
| Polyclinic | Filter data poliklinik | `_Page\Polyclinic\ModalPolyclinic.php` | `ModalFilter`, `ProsesFilter` |
| Procedure | Filter data referensi prosedur | `_Page\Procedure\ModalProcedure.php` dan `_Page\Procedure\FormFilter.php` | `ModalFilter`, `ProsesFilter`, `FormFilter`, `keyword_form` |
| Schedule | Filter data jadwal | `_Page\Schedule\ModalSchedule.php` | `ModalFilter`, `ProsesFilter` |
| SatuSehat | Filter data kredensial SATUSEHAT | `_Page\SatuSehat\ModalSatuSehat.php` | `ModalFilterSatuSehat`, `FormFilterSatuSehat` |
| Setting General | Filter data pengaturan umum | `_Page\SettingGeneral\ModalSettingGeneral.php` | `ModalFilterSetting`, `FormFilterSetting` |
| Supplier | Filter data supplier | `_Page\Supplier\ModalSupplier.php` dan `_Page\Supplier\FormFilter.php` | `ModalFilter`, `ProsesFilter`, `FormFilter`, `keyword_form` |
| Unit | Filter data unit dan satuan | `_Page\Unit\ModalUnit.php` | `ModalFilter`, `ProsesFilter` |
| Wilayah | Pencarian nama atau kode BPS wilayah | `_Page\Wilayah\ModalWilayah.php` | `ModalCariWilayah`, `FormCariWilayah`, `wilayah_search_keyword` |

## Data Tabel
**Keterangan :** Berfungsi menampilkan baris record data pada tabel berdasarkan filter.
| Features | Information | Directory | ID/CLASS |
| ----------- | ----------- | --------- | --------- |
| Account | Menampilkan data dari tabel `account` sesuai filter | `_Page\Account\TabelAccount.php` | Ditampilkan pada `Id="tabel_account"` `_Page\Account\Account.php` |
| Account Level | Menampilkan data dari tabel `account_level` sesuai filter | `_Page\AccountLevel\TabelAccountLevel.php` | Ditampilkan pada `Id="tabel_account_level"` di `_Page\AccountLevel\AccountLevel.php` |
| Account Request | Menampilkan data dari tabel `account_request` sesuai filter | `_Page\AccountRequest\TabelAccountRequest.php` | Ditampilkan pada `Id="tabel_account_request"` di `_Page\AccountRequest\AccountRequest.php` |
| Allergen | Menampilkan data dari tabel `allergen` sesuai filter | `_Page\Allergen\TabelReferensiAlergen.php` | Ditampilkan pada `Id="tabel_alergen"` di `_Page\Allergen\Allergen.php` |
| API Key | Menampilkan data dari tabel `api_key` sesuai filter | `_Page\ApiKey\TabelApiKey.php` | Ditampilkan pada `Id="tabel_api_key"` di `_Page\ApiKey\ApiKey.php` |
| Body Site | Menampilkan data dari tabel `body_site` sesuai filter | `_Page\BodySite\TabelBodySite.php` | Ditampilkan pada `Id="tabel_body_site"` di `_Page\BodySite\BodySite.php` |
| Denominator | Menampilkan data dari tabel `medication_denominator` sesuai filter | `_Page\Denominator\TabelDenominator.php` | Ditampilkan pada `Id="tabel_denominator"` di `_Page\Denominator\Denominator.php` |
| Email Gateway | Menampilkan data dari tabel `setting_email_gateway` sesuai filter | `_Page\EmailGateway\TabelEmailGateway.php` | Ditampilkan pada `Id="tabel_email_gateway"` di `_Page\EmailGateway\EmailGateway.php` |
| Episode of Care | Menampilkan data dari tabel `episode_of_care_reference` sesuai filter | `_Page\EpisodeOfCare\TabelEpisodeOfCare.php` | Ditampilkan pada `Id="tabel_episode_of_care"` di `_Page\EpisodeOfCare\EpisodeOfCare.php` |
| Features | Menampilkan data dari tabel `service_feature` sesuai filter | `_Page\Features\TabelFeatures.php` | Ditampilkan pada `Id="tabel_features"` di `_Page\Features\Features.php` |
| Google API | Menampilkan data dari tabel `setting_google` sesuai filter | `_Page\GoogleApi\TabelGoogleApi.php` | Ditampilkan pada `Id="tabel_google_api"` di `_Page\GoogleApi\GoogleApi.php` |
| ICD | Menampilkan data dari tabel `icd` sesuai filter | `_Page\Icd\TabelIcd.php` | Ditampilkan pada `Id="tabel_icd"` di `_Page\Icd\Icd.php` |
| Inpatient | Menampilkan data kelas, ruangan, atau tempat tidur dari tabel `inpatient_class`, `inpatient_room`, dan `inpatient_bed` sesuai tingkat dan filter | `_Page\Inpatient\TabelInpatient.php` | Ditampilkan pada `Id="tabel_inpatient"` di `_Page\Inpatient\Inpatient.php` |
| Kunjungan | Menampilkan data dari tabel `encounter` beserta data pasien, poliklinik, kelas, dan ruangan terkait sesuai filter | `_Page\Kunjungan\TabelKunjungan.php` | Ditampilkan pada `Id="tabel_kunjungan"` di `_Page\Kunjungan\Kunjungan.php` |
| Medical Personel | Menampilkan data dari tabel `medical_personel` sesuai filter | `_Page\MedicalPersonel\TabelMedicalPersonel.php` | Ditampilkan pada `Id="tabel_medical_personel"` di `_Page\MedicalPersonel\MedicalPersonel.php` |
| Medication | Menampilkan data dari tabel `medication` sesuai filter | `_Page\Medication\TabelMedication.php` | Ditampilkan pada `Id="tabel_medication"` di `_Page\Medication\Medication.php` |
| Medication Form | Menampilkan data dari tabel `medication_form_reference` sesuai filter | `_Page\MedicationForm\TabelMedicationForm.php` | Ditampilkan pada `Id="tabel_medication_form"` di `_Page\MedicationForm\MedicationForm.php` |
| Numerator | Menampilkan data dari tabel `medication_numerator` sesuai filter | `_Page\Numerator\TabelNumerator.php` | Ditampilkan pada `Id="tabel_numerator"` di `_Page\Numerator\Numerator.php` |
| Pasien | Menampilkan data dari tabel `patient` sesuai filter | `_Page\Pasien\TabelPasien.php` | Ditampilkan pada `Id="tabel_pasien"` di `_Page\Pasien\Pasien.php` |
| Polyclinic | Menampilkan data dari tabel `polyclinic` sesuai filter | `_Page\Polyclinic\TabelPolyclinic.php` | Ditampilkan pada `Id="tabel_polyclinic"` di `_Page\Polyclinic\Polyclinic.php` |
| Procedure | Menampilkan data dari tabel `procedure_reference` sesuai filter | `_Page\Procedure\TabelProcedure.php` | Ditampilkan pada `Id="tabel_procedure"` di `_Page\Procedure\Procedure.php` |
| Schedule | Menampilkan data jadwal dari tabel `schedule` beserta data poliklinik dan tenaga medis sesuai filter | `_Page\Schedule\TabelSchedule.php` | Ditampilkan pada `Id="tabel_schedule"` di `_Page\Schedule\Schedule.php` |
| SatuSehat | Menampilkan data dari tabel `satusehat` sesuai filter | `_Page\SatuSehat\TabelSatuSehat.php` | Ditampilkan pada `Id="tabel_satusehat"` di `_Page\SatuSehat\SatuSehat.php` |
| Setting General | Menampilkan data dari tabel `setting` sesuai filter | `_Page\SettingGeneral\TabelSettingGeneral.php` | Ditampilkan pada `Id="tabel_setting_general"` di `_Page\SettingGeneral\SettingGeneral.php` |
| Supplier | Menampilkan data dari tabel `supplier` sesuai filter | `_Page\Supplier\TabelSupplier.php` | Ditampilkan pada `Id="tabel_supplier"` di `_Page\Supplier\Supplier.php` |
| Unit | Menampilkan data dari tabel `unit_reference` sesuai filter | `_Page\Unit\TabelUnit.php` | Ditampilkan pada `Id="tabel_unit"` di `_Page\Unit\Unit.php` |
| Wilayah | Menampilkan data wilayah sesuai tingkat dari tabel `region_province`, `region_city`, `region_district`, atau `region_village` | `_Page\Wilayah\TabelWilayah.php` | Ditampilkan pada `Id="tabel_wilayah"` di `_Page\Wilayah\Wilayah.php` |

## Modal Export
**Keterangan :** Berfungsi menampilkan informasi jumlah data yang akan di export dan tombol tautan export.
| Features | Information | Directory | ID/CLASS |
| ----------- | ----------- | --------- | --------- |
| Allergen | Menampilkan jumlah data yang akan di export dari tabel `allergen` | `_Page\Allergen\ModalAllergen.php` | `ModalDownload` |
| Allergy Intolerance Resume | Menampilkan jumlah data yang akan di export dari `allergy` | `_Page\AllergyIntoleranceResume\ModalAllergyIntoleranceResume.php` | `ModalDownload` |

## Modal Import
**Keterangan :** Berfungsi menampilkan form import.
| Features | Information | Directory | ID/CLASS |
| ----------- | ----------- | --------- | --------- |
| Allergen | Menampilkan form import | `_Page\Allergen\ModalAllergen.php` | `ModalUpload` |
| BodySite | Menampilkan form import | `_Page\BodySite\ModalBodySite.php` | `ModalUpload` |

## Modal Tambah
**Keterangan :** Berfungsi menampilkan form tambah data untuk menambahkan record pada tabel yang digunakan pada features.
| Features | Information | Directory | ID/CLASS |
| ----------- | ----------- | --------- | --------- |
| Account | Menampilkan form tambah account | `_Page\Account\ModalAccount.php` | `ModalTambahAccount` |
| Account Level | Menampilkan form tambah account Level | `_Page\AccountLevel\ModalAccountLevel.php` | `ModalTambahAccountLevel` |

## Modal Detail
**Keterangan :** Berfungsi menampilkan detail data pada features dari tabel yang digunakan.
| Features | Information | Directory | ID/CLASS |
| ----------- | ----------- | --------- | --------- |
| Account | Menampilkan Detail account | `_Page\Account\ModalAccount.php` | `ModalDetailAccount` |
| Account Level | Menampilkan Detail account level | `_Page\AccountLevel\ModalAccountLevel.php` | `ModalDetailAccountLevel` |