# RZF Medis Integrator v1.0

Backend API untuk integrasi Sistem Informasi Manajemen Rumah Sakit (SIMRS), Klinik, dan Puskesmas dengan Platform SATUSEHAT Kementerian Kesehatan Republik Indonesia.

---

## Tentang Project

**RZF Medis Integrator** merupakan aplikasi backend berbasis PHP yang berfungsi sebagai middleware antara aplikasi SIMRS dengan berbagai layanan eksternal, khususnya **SATUSEHAT Platform**.

Aplikasi ini dibuat agar sistem informasi rumah sakit, klinik, maupun puskesmas dapat melakukan integrasi tanpa harus mengimplementasikan seluruh API SATUSEHAT secara langsung pada aplikasi utama.

Selain integrasi SATUSEHAT, aplikasi ini juga dirancang sebagai pusat layanan (service layer) yang dapat menangani:

- REST API
- Autentikasi pengguna
- API Key Management
- Token Management
- Upload dan Proxy File
- Penyimpanan Dokumen Medis
- Penyimpanan Citra Medis
- DICOM Storage
- Logging
- Rate Limiting
- Integrasi sistem pihak ketiga

## Definition

Berikut istilah SATUSEHAT yang digunakan pada project ini:

- `Authentication`: proses otentikasi untuk mendapatkan akses ke API SATUSEHAT.
- `Organization`: data fasilitas kesehatan atau organisasi layanan.
- `Practitioner`: data tenaga kesehatan atau petugas medis.
- `Patient`: data pasien.
- `Encounter`: data kunjungan atau perawatan pasien.
- `Observation`: data hasil observasi klinis atau pemeriksaan.
- `Condition`: data diagnosa atau kondisi klinis pasien.
- `Medication`: data obat atau terapi yang diberikan.
- `Procedure`: data tindakan medis.
- `DiagnosticReport`: data laporan hasil pemeriksaan diagnostik.
- `ImagingStudy`: data pemeriksaan pencitraan medis.
- `Binary`: data file biner yang terkait dengan dokumen atau lampiran.
- `DocumentReference`: data referensi dokumen medis.
- `Location`: data lokasi fasilitas, ruangan, kelas, atau bed.
- `Credential`: data konfigurasi akses ke SATUSEHAT pada sistem ini.

---

# Fitur Aktif

Saat ini aplikasi telah memiliki fitur berikut.

## Navigasi Menu

Sidebar disusun di `_partial/Menu.php` mengikuti `.agent/Menu.md`: Dashboard, Referensi, Master, Rekam Medis, Apotek, Pemeriksaan, Keuangan, Transaksi, Laporan, Setting, dan Sistem. Referensi kini memuat Imunisasi (`ImunisasiReference`), Rencana Perawatan (`CarePlanReference`), dan Kuesioner (`QuestionnaireReference`); grup Keuangan berisi Kas (`CashReference`), Operasional (`OperationalReferense`), dan Tarif Tindakan (`ServicePriceReference`); Transaksi diawali Operasional (`Operasional`); menu Pemeriksaan memakai IGD (`IGD`); dan Immunization pada Rekam Medis mengarah ke `Page=Imunisasi`. Halaman-halaman baru tersebut belum dibuat. Ikon Bootstrap Icons hanya dipakai pada induk menu, dan menu beserta induknya aktif (terbuka) saat parameter `Page` sesuai. Menu Rekam Medis berisi ringkasan resource SATUSEHAT (Encounter, General Consent, Observation, Condition, Procedure, Allergy Intolerance, Immunization, Episode Of Care, Care Plan, Service Request, Specimen, Imaging Study, Medication Statement, Medication Request, Medication Dispense, Questionnaire Response, Composition); halaman yang belum dibuat tetap tampil sebagai menu.

## Authentication

- Login User: melakukan autentikasi akun dan menghasilkan token untuk akses API.
- JWT/Token Authentication: validasi token API pada setiap request yang memerlukan hak akses.
- Account Management: halaman `index.php?Page=Account` menyediakan filter, paging, tambah, detail, edit, pengelolaan izin langsung pada `account_permission`, dan hapus akun; daftar ditampilkan berdasarkan ID terbaru. Detail akun menampilkan semua `service_feature` berdasarkan kategori dan checklist status izin akun. Saat akun dibuat, fitur dari `account_level_reference` level terpilih disalin ke `account_permission`. Aksi memeriksa izin pada `DB/service_feature.json`, upload foto memakai dropzone, dan akun sendiri tidak dapat dihapus.
- Permission Management: pengaturan hak akses fitur berdasarkan akun.
- Account Level: pengelolaan level akses melalui filter, paging, detail, tambah, edit, dan hapus; setiap aksi memeriksa permission terkait. Hak fitur dipilih berdasarkan kategori dan disimpan pada `account_level_reference`; pengeditan menyelaraskan referensi yang ditambah atau dihapus. Pengurutan awal menggunakan ID terbaru, dan penghapusan level sendiri dilarang. Dialog konfirmasi hapus menggunakan ukuran ringkas, tombol aksi seragam, dan peringatan `alert-warning`.
- Account Request: pengelolaan permintaan akses pengguna (`account_request`) melalui halaman `index.php?Page=AccountRequest` dengan filter, paging, detail (termasuk metadata `create_at` dan `update_at` sesuai zona waktu pengguna), penerimaan/penolakan permintaan akses, edit, hapus, dan export Excel (`.xlsx`). Data yang sudah berstatus `Diterima` tidak dapat diubah atau dihapus. Saat diterima, sistem membuat password acak alfanumerik (12 karakter), menyimpannya dalam bentuk hash ke tabel `account`, memperbarui `account_request`, dan mengirimkan rincian akses melalui Email Gateway aktif; saat ditolak, alasan penolakan wajib diisi dan dikirimkan melalui Email Gateway aktif. Validasi edit memastikan format email & kontak valid serta tidak duplikat. Modal export menampilkan jumlah baris data terbaru secara dinamis saat dibuka.
- Lupa / Reset Password: tautan "Lupa password?" di halaman login membuka modal email dan captcha. Sistem memvalidasi captcha, memastikan email terdaftar di `account`, dan menolak permintaan baru selama masih ada token yang belum kedaluwarsa dan belum digunakan di `account_reset_password`. Token acak 16 karakter berlaku 24 jam dan dikirim lewat Email Gateway aktif sebagai tautan `base_url/ResetPassword.php?token=...` (`base_url` dari tabel `setting`). Jika email gagal terkirim, token dihapus agar pengguna dapat mencoba lagi. Halaman `ResetPassword.php` memvalidasi token (ada, masih berlaku, belum digunakan) sebelum menampilkan form password baru (6–20 karakter, disimpan sebagai hash). Token ditandai `usedAt` dalam transaksi yang sama, lalu pengguna diarahkan kembali ke halaman login.
- Logout: mengakhiri sesi dan menonaktifkan token jika diperlukan.
![Authentication & Credential Lifecycle Workflow](Storage\Documentation\workflow-credential.svg)

## API Key Management

- Pengelolaan melalui halaman menyediakan filter, paging, detail, tambah, edit, dan hapus API Key.
- Maksimal 10 API Key dapat terdaftar dan beberapa API Key dapat aktif secara bersamaan. Penghapusan API Key turut mencabut token yang terkait.
- `client_id` ditampilkan pada detail dan dapat disalin. `client_key` disimpan sebagai hash autentikasi sehingga hanya ditampilkan satu kali setelah dibuat atau diganti; setelah halaman dimuat ulang nilainya tidak dapat dipulihkan dan harus diganti untuk memperoleh key baru.
- Pembuatan API Key awal tetap tersedia melalui `index.php` setelah `.env` dan skema database siap.
- Token Issuance: endpoint token untuk mendapatkan akses token dari API Key.
- Token Issuance: endpoint token untuk mendapatkan akses token dari API Key.

## Reference Data

Menangani data master referensi yang sering digunakan dalam sistem kesehatan, seperti kode ICD dan lokasi tubuh.

- Body Site Reference: mengelola data referensi lokasi tubuh (`body_site`) melalui halaman `index.php?Page=BodySite` dengan filter, paging, tambah, detail, edit, hapus, ekspor, dan impor. Setiap aksi memeriksa izin terkait (`List Body Site`, `Create Body Site`, `Update Body Site`, `Delete Body Site`). Data diurutkan berdasarkan ID terbaru ke terlama. Kode body site divalidasi agar tidak duplikat. Ekspor dihasilkan ke file Excel (.xlsx) melalui PHPOffice PhpSpreadsheet. Impor menerima file Excel (.xlsx/.xls) melalui dropzone, menyimpan data baris per baris, dan menampilkan notifikasi hasil per baris dengan keterangannya.
- Unit/Satuan Reference: mengelola referensi satuan (`unit_reference`) melalui halaman `index.php?Page=Unit` dengan filter, paging, tambah, detail, edit, hapus, ekspor, dan impor. Setiap aksi memeriksa izin terkait (`List Unit Reference`, `Create Unit Reference`, `Update Unit Reference`, `Delete Unit Reference`). Data diurutkan berdasarkan ID terbaru ke terlama. Kolom `Display` wajib unik dan kolom `System` wajib berupa URL `http://` atau `https://`. Metadata disimpan pada kolom `CreateAt`/`CreateBy` (saat dibuat) dan `UpdateAt`/`UpdateBy` (saat diperbarui) dalam UTC dan ID akun; modal detail menampilkan waktu dalam zona waktu pengguna beserta nama pembuat dan pembaru. Ekspor menghasilkan file Excel (.xlsx) sesuai filter aktif, dengan total baris yang dihitung dari data nyata. Impor menerima file Excel (.xlsx/.xls) maksimal 2 MB melalui dropzone dengan template `_Page/Unit/UnitSatuan.xlsx`, menyimpan data baris per baris, dan menampilkan hasil per baris.
- Poliklinik Reference: mengelola master poliklinik (`polyclinic`) melalui halaman `index.php?Page=Polyclinic` dengan filter, paging, tambah, detail, edit, hapus, dan ekspor Excel (.xlsx) sesuai filter aktif. Setiap aksi memeriksa izin (`List Polyclinic`, `Create Polyclinic`, `Update Polyclinic`, `Delete Polyclinic`). Data diurutkan dari ID terbaru. `polyclinicCode`, `polyclinicName`, dan `satuSehatCode` (jika terisi) wajib unik. Tombol Generate pada form tambah/edit membuat kode acak. Checkbox generate membuat Location baru di SATUSEHAT dan mengisi ID Location dari respons; pada data yang sudah memiliki ID Location, checkbox update mengirim `PUT` ke Location SATUSEHAT. SATUSEHAT dipanggil sebelum database diubah. Hapus hanya menghapus data lokal. Detail menampilkan metadata pembuatan dan pembaruan dalam zona waktu pengguna.
- Jadwal Dokter (Schedule): mengelola jadwal praktek dokter (`schedule`) melalui halaman `index.php?Page=Schedule` dengan filter, paging, tambah, detail, edit, dan hapus. Setiap aksi memeriksa izin (`List Schedule`, `Create Schedule`, `Update Schedule`, `Delete Schedule`). Tabel menampilkan satu baris per pasangan poliklinik dan dokter, diurutkan dari jadwal terbaru, dengan kolom hari SN–MG berisi jam mulai. Jam mulai yang diklik membuka dropdown Detail/Edit/Hapus. Hari tanpa jadwal menampilkan tombol "+ Tambah" yang membuka form tambah dengan poliklinik, dokter, dan hari sudah terisi. Nama poliklinik dan dokter dibatasi 30 karakter dengan teks lengkap pada atribut `title`. Poliklinik (aktif) dan dokter (kategori Dokter, terdaftar) dipilih melalui Select2 dengan pencarian dan paging. Validasi: jam mulai harus lebih kecil dari jam selesai, dan jadwal seorang dokter tidak boleh beririsan pada hari yang sama di poliklinik mana pun. Kuota asuransi dan umum boleh kosong atau bilangan bulat ≥ 0.
- ICD Reference: halaman `index.php?Page=icd` mengelola referensi ICD (`icd`) dengan filter, paging, detail, tambah, edit, dan hapus sesuai izin `List ICD`, `Create ICD`, `Update ICD`, dan `Delete ICD`. Urutan awal berdasarkan `id_icd` terbaru ke terlama dan kode ICD harus unik. Deskripsi panjang dan pendek ditampilkan maksimal 30 karakter pada tabel dengan teks lengkap pada atribut judul. Data dapat diekspor ke Excel serta diimpor dari template `_Page/Icd/TemplateIcd.xlsx`; impor memproses setiap baris, melaporkan hasil dan penyebab kegagalan, serta membatasi ukuran file hingga 2 MB.
- Allergen Reference: mengelola referensi alergen serta mengimpor data Excel dengan status dan keterangan untuk setiap baris.
- Medication Form Reference: mengelola referensi sediaan obat/alkes (`medication_form_reference`) melalui halaman `index.php?Page=MedicationForm` dengan filter, paging, tambah, detail, edit, hapus, export, dan import. Setiap aksi memeriksa izin terkait (`List Medication Form`, `Create Medication Form`, `Update Medication Form`, `Delete Medication Form`). Data diurutkan berdasarkan `medicationFormId` terbaru ke terlama dengan kolom No, Kategori, Nama Sediaan, Display, Code, dan Opsi. Form tambah dan edit menggunakan Select2 untuk `medicationFormCategory` (menampilkan hingga 10 kategori unik dengan dukungan input kategori baru), validasi kode sediaan (`medicationFormCode`) agar tidak duplikat, dan validasi URL pada `medicationFormSystem`. Export menghasilkan file Excel (`.xlsx`) melalui PhpSpreadsheet, sedangkan import menerima file Excel (`.xlsx`/`.xls`) melalui dropzone memakai template `_Page/MedicationForm/TemplateMedicationForm.xlsx` dengan validasi mandatory, panjang karakter, URL, dan duplikat kode serta menampilkan hasil per baris pada area scroll.
- Denominator Reference: mengelola referensi satuan denominator (`medication_denominator`) melalui halaman `index.php?Page=Denominator` dengan filter, paging, tambah, detail (beserta metadata waktu & akun), edit, hapus, export, dan import. Setiap aksi memeriksa izin terkait (`List Medication Denominator`, `Create Medication Denominator`, `Update Medication Denominator`, `Delete Medication Denominator`). Data diurutkan berdasarkan `medicationDenominatorId` terbaru ke terlama dengan kolom No, Nama Denominator, Display, Code, System, dan Opsi. Kode denominator (`medicationDenominatorCode`) divalidasi agar tidak duplikat dan `medicationDenominatorSystem` wajib berupa URL yang valid (maksimal 255 karakter). Export menghasilkan file Excel (`.xlsx`) melalui PhpSpreadsheet, sedangkan import menerima file Excel (`.xlsx`/`.xls`) melalui dropzone memakai template `_Page/Denumerator/TemplateDenominator.xlsx` dengan validasi mandatory, panjang karakter, URL, dan duplikat kode serta menampilkan hasil per baris pada area scroll.
- Numerator Reference: mengelola referensi satuan numerator (`medication_numerator`) melalui halaman `index.php?Page=Numerator` dengan filter, paging, tambah, detail (beserta metadata waktu & akun), edit, hapus, export, dan import. Setiap aksi memeriksa izin terkait (`List Medication Numerator`, `Create Medication Numerator`, `Update Medication Numerator`, `Delete Medication Numerator`). Data diurutkan berdasarkan `medicationNumeratorId` terbaru ke terlama dengan kolom No, Nama Numerator, Unit, Code, System, dan Opsi. Kode numerator (`medicationNumeratorCode`) divalidasi agar tidak duplikat dan `medicationNumeratorSystem` wajib berupa URL yang valid (maksimal 255 karakter). Export menghasilkan file Excel (`.xlsx`) melalui PhpSpreadsheet, sedangkan import menerima file Excel (`.xlsx`/`.xls`) melalui dropzone memakai template `_Page/Numerator/TemplateNumerator.xlsx` dengan validasi mandatory, panjang karakter, URL, dan duplikat kode serta menampilkan hasil per baris pada area scroll.
- Procedure Reference: mengelola referensi tindakan medis (`procedure_reference`) melalui halaman `index.php?Page=Procedure` dengan filter, paging, tambah, detail, edit, hapus, dan ekspor ke Excel. Setiap aksi memeriksa izin terkait (`List Procedure Reference`, `Create Procedure Reference`, `Update Procedure Reference`, `Delete Procedure Reference`). Data diurutkan berdasarkan `procedureReferenceId` terbaru ke terlama. Kode tindakan (`procedureCode`) divalidasi agar tidak duplikat. Tabel menampilkan Kategori, Nama Tindakan, Body Site, ICD9, Status, dan opsi Detail/Edit/Hapus. Form tambah/edit menggunakan Select2 dengan pencarian dan infinite scroll untuk Kategori Tindakan, Body Site, dan ICD9. Kolom teks dibatasi maksimal 30 karakter pada tabel dengan teks lengkap pada atribut `title`. Ekspor data dihasilkan ke file Excel (`.xlsx`) melalui PhpSpreadsheet.
- Episode Of Care Reference: mengelola referensi episode perawatan (`episode_of_care_reference`) melalui halaman `index.php?Page=EpisodeOfCare` dengan filter, paging, tambah, detail, edit, hapus, ekspor, dan impor. Setiap aksi memeriksa izin terkait (`List Episode Of Care Reference`, `Create Episode Of Care Reference`, `Update Episode Of Care Reference`, `Delete Episode Of Care Reference`). Data ditampilkan berdasarkan ID terbaru ke terlama dengan kolom No, Kategori, Nama, Display, Kode, dan Opsi. Kategori memakai Select2 (tema bootstrap-5, paging/infinite scroll, pencarian, tags, dan input manual). Kode episode perawatan (`EpisodeOfCareReferenceCode`) divalidasi agar tidak duplikat dan sistem referensi (`EpisodeOfCareReferenceSystem`) harus berbentuk URL yang valid. Ekspor seluruh data ke Excel (`.xlsx`) melalui PhpSpreadsheet dengan kolom No, Nama Episode Perawatan, Display Episode Perawatan, Kode Episode Perawatan, dan Sistem Referensi. Impor menerima file Excel (`.xlsx`/`.xls`) melalui dropzone memakai template `_Page/EpisodeOfCare/TemplateEpisodeOfCare.xlsx` berkolom No, Kategori Episode Perawatan, Nama Episode Perawatan, Display Episode Perawatan, Kode Episode Perawatan, dan Sistem Referensi; validasi meliputi mandatory, duplikat kode antar baris maupun terhadap database, panjang kolom maksimal 255 karakter, dan URL sistem referensi, dengan hasil per baris ditampilkan dalam area scroll.
- Imunisasi Reference (Referensi Imunisasi): halaman `index.php?Page=ImunisasiReference` (`_Page/ImunisasiReference`, menu Referensi → Imunisasi) mengelola master vaksin pada tabel `imunisasi_referensi`. Izin (`feature_category: Imunisasi Reference`): `List/Tambah/Detail/Edit/Hapus/Export/Import Imunisasi Reference`. Seluruh form tulis memakai token CSRF (`csrf_imunisasi_reference`) dan semua pesan JSON berbahasa Inggris. Rencana dan keputusan K1–K13 tercatat di `.agent/Prompt/ImunisasiReference.md`.
  - Tabel (default `id_imunisasi_referensi` terbaru): No, Nama Vaksin (biru, membuka detail), Kode Vaksin (`kode_cvx`), Display Vaksin, Target Penyakit, Status (badge hijau Active / merah Deleted), dan Opsi (Detail, Edit, Pulihkan untuk data Deleted, Hapus (Soft) untuk data Active, Hapus (Hard)). Teks dipotong 20 karakter dengan `...` dan teks lengkap pada atribut `title`. Data Deleted disembunyikan kecuali checkbox "Tampilkan data yang dihapus" pada filter dicentang. Filter: jumlah baris, dasar urutan, tipe urutan, dasar pencarian (semua kolom atau Nama/Kode CVX/Kode KFA/Display/Target Penyakit), dan kata kunci.
  - Form tambah/edit (vertikal): Nama Vaksin (wajib, satu-satunya isian wajib), Kode CVX (huruf, angka, titik, tanda hubung; maks. 50), Kode Kemenkes = kode produk KFA (hanya angka; maks. 50), Display, System (URL http/https; default `http://hl7.org/fhir/sid/cvx` dan tetap dapat diubah), dan Target Penyakit (teks bebas). Nama Vaksin, Kode CVX, dan Kode KFA tidak boleh sama dengan data lain, termasuk data Deleted; pesan duplikat menyebut data yang bentrok dan statusnya. Edit mencatat `UpdateAt` (UTC) dan `UpdateBy` serta tidak mengubah status.
  - Pemakaian dihitung dari tabel `imunisasi` (berdasarkan ID atau nama vaksin). Bila referensi sudah dipakai, form edit menampilkan peringatan karena mengganti Nama Vaksin ikut memperbarui nama vaksin pada riwayat imunisasi pasien (`ON UPDATE CASCADE`), dan Hapus (Hard) ditolak (tombol nonaktif, HTTP 409) dengan saran memakai Hapus (Soft).
  - Hapus (Soft) mengubah `status` menjadi 0; Hapus (Hard) menghapus record. Keduanya memakai izin `Hapus Imunisasi Reference`. Pulihkan mengubah status kembali menjadi 1 dengan izin `Edit Imunisasi Reference`. Ketiga aksi menampilkan ringkasan referensi dan jumlah pemakaian sebelum dikonfirmasi.
  - Export (izin `Export Imunisasi Reference`): modal menampilkan jumlah seluruh baris tabel; file Excel (.xlsx) memuat semua data (Active dan Deleted) tanpa filter beserta metadata, waktu dalam zona waktu pengguna, dan kode disimpan sebagai teks agar angka nol di depan (contoh CVX `08`) tidak hilang.
  - Import (izin `Import Imunisasi Reference`): dropzone `.xlsx`/`.xls` maksimal 2 MB (disarankan split bila data besar) dengan template `_Page/ImunisasiReference/TemplateImunisasiReference.xlsx` (kolom No, Nama Vaksin, Kode CVX, Kode Kemenkes, Display, System, Target Penyakit; 5 baris contoh kode CVX dari tabel CVX CDC, Kode KFA dikosongkan). Setiap baris divalidasi seperti form, disimpan satu per satu dengan status Active, dan hasilnya (baris, nama vaksin, berhasil/gagal, keterangan) tampil dalam area scroll.
- Care Plan Reference (Referensi Rencana Perawatan): halaman `index.php?Page=CarePlanReference` (`_Page/CarePlanReference`, menu Referensi → Rencana Perawatan) mengelola kategori rencana perawatan pada tabel `care_plan_reference`. Fitur ini hanya lokal, tanpa pengiriman ke SATUSEHAT. Izin (`feature_category: Care Plan Reference`): `List/Detail/Create/Update/Delete/Export/Import Care Plan Reference`. Seluruh form tulis memakai token CSRF (`csrf_care_plan_reference`) dan semua pesan JSON berbahasa Inggris. Rencana dan keputusan K1–K8 tercatat di `.agent/Prompt/CarePlanReference.md`.
  - Tabel (default `CarePlanReferenceId` terbaru): No, Rencana Perawatan, Display, Code, System, dan Opsi (dropdown Detail, Edit, Hapus sesuai izin). Teks lebih dari 20 karakter dipotong dengan teks lengkap pada `title`. Filter mengikuti fitur referensi lain: jumlah baris, dasar urutan, tipe urutan, dasar pencarian (semua atau per kolom), dan kata kunci.
  - Form tambah dan edit (vertikal, semua wajib): Rencana Perawatan (nama lokal), Display, Code (maksimal 20 karakter agar dapat disalin ke `care_plan.CarePlanCategoryCode`; huruf, angka, titik, tanda hubung), dan System (URL http/https; pada form tambah langsung berisi `http://snomed.info/sct`, sesuai dokumentasi CarePlan SATUSEHAT yang memakai SNOMED CT; klik 2x menampilkan pilihan cepat). Teks dirapikan (spasi berlebih) dan karakter kontrol ditolak. Code dan Rencana Perawatan tidak boleh duplikat (tanpa membedakan huruf besar/kecil). Tambah mencatat `CreateAt`/`CreateBy`, edit mencatat `UpdateAt`/`UpdateBy` (UTC).
  - Detail menampilkan informasi referensi, jumlah pemakaian pada `care_plan`, dan metadata (waktu dalam zona waktu pengguna). Hapus bersifat permanen dengan preview detail dan konfirmasi; bila referensi dipakai data care plan, tampil peringatan jumlahnya. Data care plan tetap ada beserta salinan kategorinya, dan `CarePlanReferenceId`-nya menjadi NULL (FK `ON DELETE SET NULL`).
  - Export (izin `Export Care Plan Reference`) menampilkan jumlah data lalu mengunduh Excel seluruh baris: No, ID, Rencana Perawatan, Display, Code (teks), System, dan metadata. Import (izin `Import Care Plan Reference`): dropzone `.xlsx`/`.xls` maksimal 2 MB dengan template `_Page/CarePlanReference/TemplateCarePlanReference.xlsx` (kolom No, Rencana Perawatan, Display, Code, System; 1 baris contoh `736372004` Discharge care plan dari dokumentasi SATUSEHAT). Setiap baris divalidasi seperti form (termasuk duplikat terhadap database dan baris sebelumnya), disimpan satu per satu, dan hasil per baris ditampilkan.
- Clinical Impression Reference (Referensi Evaluasi Klinis): halaman `index.php?Page=ClinicalImpressionReference` (`_Page/ClinicalImpressionReference`, menu Referensi → Evaluasi Klinis) mengelola kategori clinical impression pada tabel `clinical_impression_reference`. Fitur ini hanya lokal, tanpa pengiriman ke SATUSEHAT. Izin (`feature_category: Clinical Impression Reference`): `List/Detail/Tambah/Edit/Hapus/Export/Import Clinical Impression Reference`. Seluruh form tulis memakai token CSRF (`csrf_clinical_impression_reference`) dan semua pesan JSON berbahasa Inggris. Rencana dan keputusan K1–K9 tercatat di `.agent/Prompt/ClinicalImpressionReference.md`.
  - Tabel (default `id_clinical_impression_reference` terbaru): No, Nama, Code, Display, System, dan Opsi (dropdown Detail, Edit, Hapus sesuai izin). Teks lebih dari 20 karakter dipotong dengan teks lengkap pada `title`. Filter: jumlah baris, dasar urutan, tipe urutan, dasar pencarian (semua atau per kolom), dan kata kunci.
  - Form tambah dan edit (vertikal, semua wajib dan bertanda `*`): Nama Evaluasi Klinis (nama lokal), Kode (maksimal 255 karakter; huruf, angka, titik, tanda hubung), Display, dan System (URL http/https maksimal 255 karakter agar dapat disalin ke `clinical_impression.clinical_impression_system` varchar(255); pada form tambah langsung berisi `http://snomed.info/sct` dan tetap dapat diubah). Teks dirapikan (spasi berlebih) dan karakter kontrol ditolak. Code dan Nama tidak boleh duplikat (tanpa membedakan huruf besar/kecil). Tambah mencatat `CreateAt`/`CreateBy`, edit mencatat `UpdateAt`/`UpdateBy` (UTC).
  - Detail menampilkan informasi referensi, jumlah pemakaian pada `clinical_impression`, dan metadata (waktu dalam zona waktu pengguna). Hapus bersifat permanen dengan preview detail dan konfirmasi; bila referensi dipakai data clinical impression, tampil peringatan jumlahnya. Data clinical impression tetap ada beserta salinan kategorinya, dan `id_clinical_impression_reference`-nya menjadi NULL (FK `ON DELETE SET NULL`).
  - Export (izin `Export Clinical Impression Reference`) menampilkan jumlah data lalu mengunduh Excel seluruh baris: No, ID, Nama, Code (teks), Display, System, dan metadata. Import (izin `Import Clinical Impression Reference`): dropzone `.xlsx`/`.xls` maksimal 2 MB dengan template `_Page/ClinicalImpressionReference/TemplateClinicalImpressionReference.xlsx` (kolom No, Nama, Code, Display, System; hanya judul kolom, karena dokumentasi SATUSEHAT tidak memberi contoh kode `ClinicalImpression.code`). Setiap baris divalidasi seperti form (termasuk duplikat terhadap database dan baris sebelumnya), disimpan satu per satu, dan hasil per baris ditampilkan.
- Questionnaire Reference (Referensi Kuesioner): halaman `index.php?Page=QuestionnaireReference` (`_Page/QuestionnaireReference`, menu Referensi → Kuesioner) mengelola master kuesioner (`questionnaire`), pertanyaan bertingkat (`questionnaire_item`), dan pilihan jawaban (`questionnaire_item_option`). Fitur ini lokal; jawabannya dikirim melalui fitur Questionnaire Response. Izin (`feature_category: Questionnaire Reference`): `List/Tambah/Detail/Edit/Hapus/Export/Import Questionnaire Reference`; pengelolaan pertanyaan dan pilihan jawaban memakai izin `Edit Questionnaire Reference`. Seluruh form tulis memakai token CSRF (`csrf_questionnaire_reference`) dan pesan galat JSON berbahasa Inggris. Rencana dan keputusan K1–K7 tercatat di `.agent/Prompt/questionnaire.md`.
  - Tabel (default data terbaru): No, Kode, Judul, Sumber (badge Kemenkes/Internal), Versi, Pertanyaan (jumlah, klik membuka Kelola Pertanyaan), Status (Draf/Aktif/Tidak Dipakai), dan Opsi (Detail, Kelola Pertanyaan, Edit, Hapus). Filter: jumlah baris, dasar dan tipe urutan, sumber, status, dan kata kunci (semua kolom atau Kode, Judul, URL).
  - Form tambah/edit: Sumber (`Kemenkes` atau `Internal`), Kode, URL, Judul (wajib), Versi, Keterangan, Status. Kuesioner Kemenkes wajib memiliki Kode (huruf, angka, titik, tanda hubung, garis bawah; maksimal 50) dan URL kanonik; URL dibuat otomatis `https://fhir.kemkes.go.id/Questionnaire/{Kode}` bila kosong. Kuesioner Internal tidak memiliki URL dan kodenya dibuat otomatis (`QI-` + 8 karakter acak). Kode dan URL tidak boleh duplikat. Bila kuesioner sudah dipakai pengisian, Sumber, Kode, dan URL terkunci.
  - Kelola Pertanyaan (modal): pohon pertanyaan dengan dropdown Tambah Sub-pertanyaan, Edit, dan Hapus. Form pertanyaan: linkId (unik per kuesioner), teks, tipe (`group`, `display`, `boolean`, `decimal`, `integer`, `date`, `dateTime`, `time`, `string`, `text`, `url`, `choice`, `open-choice`, `reference`, `quantity`), wajib, berulang, panjang maksimal (`string`/`text`), resource tujuan (`reference`), satuan UCUM (`quantity`), urutan, dan daftar pilihan jawaban (`choice`/`open-choice`, minimal satu). Sub-pertanyaan hanya dapat dibuat di bawah tipe Grup. Pertanyaan yang sudah dijawab tidak dapat diubah linkId dan tipenya, pilihannya yang sudah dipakai tidak dapat dihapus maupun diubah kode dan system-nya, dan pertanyaan (beserta sub-pertanyaannya) yang sudah memiliki jawaban tidak dapat dihapus.
  - Detail menampilkan informasi kuesioner, jumlah pemakaian, pohon pertanyaan beserta pilihan jawaban, dan metadata. Hapus bersifat permanen (pertanyaan dan pilihan ikut terhapus) dan ditolak bila kuesioner sudah dipakai pengisian; ubah statusnya menjadi Tidak Dipakai (`retired`).
  - Export (izin `Export Questionnaire Reference`) mengunduh Excel 3 sheet: Kuesioner, Pertanyaan, Pilihan. Import (izin `Import Questionnaire Reference`): dropzone `.xlsx`/`.xls` maksimal 2 MB dengan template `_Page/QuestionnaireReference/TemplateQuestionnaireReference.xlsx` yang berisi 2 contoh data (kuesioner Internal "Skrining Nyeri" dan kuesioner Kemenkes fiktif `Q9999` berstatus Draf). Ketiga sheet dihubungkan oleh kolom **Kunci**: setiap baris Pertanyaan dan Pilihan menyebut Kunci baris Kuesioner pemiliknya, dan Pilihan juga menyebut LinkId pertanyaannya. Setiap kuesioner divalidasi seperti form dan disimpan dalam satu transaksi (satu baris gagal membatalkan kuesioner tersebut); hasil ditampilkan per baris sheet Kuesioner, termasuk Kunci yang tidak cocok.
- Observation Reference (Referensi Pemeriksaan): halaman `index.php?Page=Observation` (`_Page/Observation`) mengelola `observation_reference` beserta `observation_reference_age` (kelompok usia), `observation_reference_coded` (nilai coded), dan `observation_reference_range` (nilai rujukan). Izin yang diperiksa: `List/Detail/Create/Update/Delete Observation Reference`, serta `List/Create/Update/Delete` untuk `Age Group Reference`, `Coded Reference`, dan `Range Reference`. Ekspor memakai izin `List Observation Reference`. Seluruh form tulis memakai token CSRF dan semua pesan JSON berbahasa Inggris.
  - Tabel diurutkan dari data terbaru (`observationReferenceId DESC`) dengan filter kategori, tipe hasil, interpretasi, status, kata kunci (nama/kode/display), urutan, dan batas data. Kolom: No, Nama Pemeriksaan (biru; klik untuk detail), Kategori, Satuan, Tipe Hasil, Interpretasi, Gender, Kelas Usia, Status, dan Opsi (Detail, Edit, Hapus). Teks dipotong 20 karakter dengan teks lengkap pada `title`.
  - Tanda merah (`text-danger`, alasan pada `title`): tipe hasil Boolean/Coded yang belum memiliki nilai coded atau tidak memakai interpretasi Coded, dan interpretasi Range/Coded yang belum memiliki record. Interpretasi Range/Coded dapat diklik untuk membuka modal referensinya. Kelas Usia tampil `Unclassified`, `No Record` (merah), atau `Classified` (hijau); dua yang terakhir membuka modal kelompok usia.
  - Form tambah/edit (`FormFields.php`) berisi Select2 kategori (10 kategori bawaan HL7 `observation-category` ditambah kategori distinct dari tabel, 10 per halaman, infinite scroll, boleh diketik manual) dan Select2 satuan dari `unit_reference` (mengisi kode, display, dan system). System default: kategori `http://terminology.hl7.org/CodeSystem/observation-category`, pemeriksaan `http://loinc.org`, unit `http://unitsofmeasure.org`; ketiganya wajib URL valid. Kode pemeriksaan (`observationCode`) adalah kode standar FHIR yang diketik manual, tanpa tombol generate. Nama, kode, dan display pemeriksaan dicek duplikat secara langsung (tidak membedakan huruf besar/kecil). Data berstatus Deleted ikut dicek, dan pesannya menyebutkan bahwa data tersebut pernah ada lalu dihapus sehingga dapat dipulihkan lewat form edit.
  - Pasangan tipe hasil dan interpretasi dijaga di form dan server: Numeric/Decimal → Range atau None, Coded/Boolean → Coded, Text → None. Kelas usia, gender, tipe hasil, dan interpretasi tetap boleh diubah lewat form edit walaupun data turunan sudah ada; ketidaksesuaian ditandai merah di tabel dan sebagai peringatan di modal. Status (Active/Deleted) juga dapat diubah lewat form edit. Saat tipe hasil Boolean disimpan (tambah, atau edit menjadi Boolean) dan belum ada nilai coded, otomatis dibuat nilai coded `true`/Ya/Yes dan `false`/Tidak/No (gender `All`); tidak dibuat bila kelas usia aktif karena nilai coded wajib terikat ke kelompok usia.
  - Hapus: data Active diubah menjadi Deleted (soft delete); data Deleted dapat dihapus permanen beserta kelompok usia, coded, dan range-nya. Hapus permanen juga menghapus hasil pemeriksaan pasien (`observation_result`) yang memakai referensi tersebut melalui `ON DELETE CASCADE`; modal hapus menampilkan jumlah hasil yang ikut terhapus dan berapa di antaranya yang sudah memiliki ID Observation (status resource SATUSEHAT-nya tidak ikut diperbarui).
  - Kelompok usia: kategori unik per pemeriksaan, usia minimum/maksimum (minimal salah satu) dalam Tahun/Bulan/Hari, dan rentang tidak boleh tumpang tindih (dibandingkan dalam hari: Tahun = 365, Bulan = 30). Menghapus kelompok usia ikut menghapus coded/range yang terikat.
  - Coded dan Range: kelompok usia wajib bila kelas usia aktif; gender dikunci ke `All` bila gender tidak aktif. Nilai coded unik per kelompok usia + gender, dan tipe Boolean maksimal 2 nilai. Pada form tambah/edit nilai coded, klik 2x input System menampilkan daftar pilihan URL SNOMED CT (`http://snomed.info/sct`) dan LOINC (`http://loinc.org`); daftar tertutup saat dipilih, klik di luar, atau tombol Esc, dan System tetap dapat diketik manual. Range memakai operator Less (maksimum), More (minimum), atau Between (min < maks); dua range Between pada kelompok yang sama tidak boleh berbagi batas; nilai berupa input teks dengan titik ribuan dan koma desimal (boleh negatif; tipe Numeric hanya bilangan bulat) dan tidak boleh tumpang tindih pada kelompok yang sama. Pilihan cepat interpretasi mengisi label, display, kode, dan system `http://terminology.hl7.org/CodeSystem/v3-ObservationInterpretation` (N, L, H, LL, HH, A).
  - Aturan pencocokan nilai hasil `x` terhadap range (dipakai untuk menetapkan interpretasi hasil pemeriksaan): `Less` berarti `x < Batas Atas` (`maxValue`), `More` berarti `x > Batas Bawah` (`minValue`), dan `Between` berarti `Batas Bawah <= x <= Batas Atas` (kedua batas termasuk). Contoh: Rendah `Less` 70, Normal `Between` 70–100, Tinggi `More` 100 → nilai 70 dan 100 termasuk Normal.
  - Ekspor menghasilkan file Excel (.xlsx) sesuai filter aktif dengan 4 sheet: Referensi Pemeriksaan, Kelompok Usia, Coded, dan Range. Waktu dibuat/diperbarui ditampilkan dalam zona waktu pengguna. Select2 memakai class `observation-select2` di `assets/css/main.css` agar tingginya sama dengan `.form-select`.
- Region Reference: halaman `index.php?Page=Wilayah` mengelola referensi provinsi, kabupaten/kota, kecamatan, dan desa secara bertingkat. Navigasi tab hanya maju sesuai induk yang dipilih, nama wilayah diurutkan A-Z, tabel mendukung paging, pencarian global mencari nama maupun kode BPS, serta detail/edit/hapus tersedia sesuai izin per tingkat. Hapus induk mengikuti relasi cascade sampai tingkat desa.
- Inpatient Reference: halaman `index.php?Page=Inpatient` mengelola data master `inpatient_class`, `inpatient_room`, dan `inpatient_bed` melalui tab bertingkat. Tab ruangan hanya tersedia setelah kelas dipilih, dan tab tempat tidur hanya tersedia setelah ruangan dipilih. Tabel diurutkan berdasarkan ID terbaru ke terlama, mendukung pencarian serta paging, dan menampilkan tombol Detail/Edit/Hapus sesuai izin `List`, `Create`, `Update`, atau `Delete` pada Kelas, Ruangan, dan Tempat Tidur. Form memiliki Generate Kode Otomatis, pilihan Generate ID Location dari SatuSehat, status, validasi duplikat kode/nama/ID Location yang berlaku, serta validasi `genderPolicy` pada tempat tidur. Penghapusan kelas diblokir jika masih memiliki ruangan, dan penghapusan ruangan diblokir jika masih memiliki tempat tidur. Export mengikuti tab aktif dan menghasilkan seluruh baris ke Excel (`.xlsx`) melalui PhpSpreadsheet. Hapus induk mengikuti relasi cascade sampai tingkat desa.
- Wilayah dapat diekspor dari data desa/kelurahan ke Excel dan diimpor melalui template Excel berkolom No, Provinsi, BPS Provinsi, Kabupaten, BPS Kabupaten, Kecamatan, BPS Kecamatan, Desa, dan BPS Desa. Import memproses setiap baris, menampilkan status berhasil/gagal beserta penyebab kegagalan, dan aman diulang untuk data yang sudah sama.
- Referensi ini mendukung pencarian, penyaringan, paging, dan pengurutan.

## Master Data

- Medical Personel: halaman `index.php?Page=MedicalPersonel` mengelola data tenaga medis pada tabel `medical_personel`, termasuk filter, paging, detail, tambah, edit, penonaktifan, dan ekspor seluruh data ke Excel. Form mencakup validasi kategori/jenis kelamin/status warga negara, batas kolom dan duplikat kode, ID Practitioner, NIK, email, serta nomor kontak. Alamat memilih provinsi, kabupaten/kota, kecamatan, dan desa secara bertingkat. ID Practitioner dapat dicari ke SATUSEHAT berdasarkan NIK; foto menerima JPG, PNG, GIF, SVG, atau WEBP hingga 5 MB dan disimpan dengan nama acak di `Storage/Img/MedicalPersonel`. Penghapusan menonaktifkan data agar relasi riwayat tetap terjaga. Setiap endpoint memeriksa izin yang sesuai dan form tulis memakai token CSRF.
- Pasien: halaman `index.php?Page=Pasien` (`_Page/Pasien`) mengelola master pasien pada tabel `patient` dengan filter, paging, tambah, detail, edit, hapus, ekspor, dan impor Excel. Izin yang diperiksa: `List Patient` (tabel, detail, foto), `Create Patient` (tambah), `Update Patient` (edit), `Delete Patient` (hapus), `Export Patient` (tombol, modal, dan proses ekspor), `Import Patient` (tombol, modal, dan proses impor), `Riwayat Kunjungan` (menu dan modal riwayat kunjungan), `Search Patient By NIK` (tombol Cari IHS), dan `Search Patient By IHS` (detail IHS). Tombol, menu, dan modal disembunyikan bila pengguna tidak memiliki izinnya. Seluruh form tulis memakai token CSRF.
  - Tabel diurutkan dari `patientId` terbaru dan menampilkan No.RM (klik untuk detail), nama, gender (badge L/P), usia (hari bila < 1 bulan, bulan bila < 1 tahun, selain itu tahun), NIK yang disensor 4 digit terakhir, IHS (klik untuk detail SATUSEHAT), kategori Neonatal/Non-Bayi, dan badge status RM. Menu Opsi berisi Detail, Edit, Hapus, lalu (setelah pemisah) Riwayat Kunjungan dari tabel `encounter` dan IHS Pasien.
  - Form tambah dan edit memakai template yang sama (`FormPasien.php`) dengan segmen Master Rekam Medis, Identitas Pasien, Alamat, Status Rekam Medis, dan Lampiran. Tombol Generate membuat No.RM berikutnya berupa angka urut 8 digit (contoh `00000124`) setelah No.RM numerik tertinggi. Kategori Bayi mengaktifkan Select2 No.RM Ibu (hanya pasien bukan bayi) dan NIK bayi otomatis diisi dari NIK ibu, baik di browser maupun di server. Bila No.RM atau NIK seorang ibu diubah, data bayi yang mengacu kepadanya ikut diperbarui.
  - Tombol Cari IHS aktif setelah NIK 16 digit diisi dan mencari resource `Patient` SATUSEHAT berdasarkan identifier `nik` (atau `nik-ibu` untuk pasien bayi). Bila ditemukan lebih dari satu pasien (misalnya bayi kembar), pengguna memilih salah satunya; kegagalan ditampilkan sebagai `alert-danger` di bawah field.
  - Bahasa dan Etnis memakai Select2 nilai unik (DISTINCT) terbaru, 10 data per halaman dengan infinity scroll; bila data tidak ditemukan, teks yang diketik dapat dipilih sebagai nilai baru (maksimal 50 karakter untuk Bahasa dan 20 untuk Etnis). No.RM Lama memakai Select2 pencarian pasien (10 data per halaman) dengan input manual. Provinsi, kabupaten/kota, kecamatan, dan desa dipilih bertingkat dengan pencarian Select2.
  - Validasi: No.RM, IHS, email, nomor kontak, dan NIK (antar pasien non-bayi) tidak boleh duplikat; NIK dan No.KK 16 digit angka; nomor kontak dan kode pos hanya angka; email harus valid; tanggal lahir tidak boleh di masa depan; wilayah harus berurutan sesuai induknya.
  - Foto pasien: JPG, PNG, GIF, atau WEBP maksimal 2 MB, diperiksa isi (MIME) file, disimpan dengan nama acak unik di `Storage/Img/Patient` (folder dibuat otomatis saat foto pertama diunggah). Di aplikasi, tautan "Lihat Foto" dibuka melalui `_Page/Pasien/Foto.php` yang memeriksa sesi login dan izin `List Patient`; `_Proxy/ImageProxy/PatientImage.php` tetap dipakai untuk klien API berbasis token. Foto lama dihapus saat diganti atau saat pasien dihapus.
  - Hapus pasien bersifat permanen dan, sesuai relasi `ON DELETE CASCADE` di database, ikut menghapus data kunjungan (`encounter`) serta data klinis pasien (diagnosis, alergi, tindakan, care plan, hasil observasi, episode of care).
  - Ekspor menghasilkan file Excel (.xlsx) seluruh baris dengan kolom No, No.RM, Kategori, Nama Pasien, Gender, Status RM, ID IHS Pasien, Email, Kontak, Tempat Lahir, Tanggal Lahir, NIK, Agama, Status Pernikahan, Pendidikan Terakhir, Pekerjaan, Bahasa, Etnik/Suku Bangsa, Warga Negara, Provinsi, Kab/Kota, Kecamatan, Desa, RT, RW, Kode Pos, Alamat Lengkap, RM Lama, RM Ibu, No.KK, Kepala Keluarga, Dibuat Oleh, Dibuat Pada, Diperbaharui Oleh, dan Diperbaharui Pada (waktu dalam zona waktu pengguna). Semua nilai ditulis sebagai teks agar NIK dan No.KK 16 digit tidak berubah. Modal ekspor menampilkan jumlah data terbaru.
  - Impor menerima file .xlsx/.xls maksimal 2 MB memakai template `_Page/Pasien/TemplatePasien.xlsx` (sheet Keterangan berisi ketentuan tiap kolom). Kolom wajib: No.RM, Nama Lengkap, Gender (L/P), dan Tanggal Lahir (YYYY-MM-DD atau DD/MM/YYYY). Setiap baris divalidasi seperti form tambah dan hasilnya ditampilkan per baris. Wilayah dan foto tidak diimpor.
- Kunjungan: halaman `index.php?Page=Kunjungan` (`_Page/Kunjungan`) mengelola data kunjungan pada tabel `encounter` beserta `encounter_status` (riwayat status) dan `encounter_performer` (DPJP). Izin yang diperiksa: `List Encounter` (halaman dan tabel), `Detail Encounter` (modal detail dan section Detail Kunjungan), `Create Encounter`, `Update Encounter`, dan `Delete Encounter`. Tombol tambah pasien memakai `Create Patient`, klik No.RM memakai `List Patient`, dan klik ID Encounter memakai `Search Encounter By satuSehatCode`. Ekspor untuk sementara hanya mensyaratkan login (belum ada izin khusus). Seluruh form tulis memakai token CSRF.
  - Halaman terdiri dari dua section yang diatur `Kunjungan.js`: Data Kunjungan (ekspor, filter, tambah, tabel, paging) dan Detail Kunjungan (default tersembunyi). Tombol Selengkapnya pada modal detail menutup modal lalu menampilkan section Detail Kunjungan dengan judul, breadcrumb Dashboard > Kunjungan > Detail Kunjungan, tombol Kembali, Edit, dan Hapus (setelah hapus kembali ke data kunjungan). Card `col-md-8` memuat detail lengkap (No.RM dapat diklik untuk modal detail pasien; ID Encounter dapat diklik untuk modal Detail Encounter yang mengambil resource `Encounter` dari SATUSEHAT) dan tabel performer (di atas Metadata) berkolom No, Peran, Nama, Kategori, dan Opsi (Detail, Edit, Hapus). Bila kunjungan sudah memiliki ID Encounter, DPJP tidak dapat dihapus maupun diubah perannya, dan perubahan DPJP langsung memperbarui resource Encounter SATUSEHAT (PUT; bila gagal, data lokal tetap tersimpan dan peringatan ditampilkan). Setelah tambah, edit, atau hapus, detail dimuat ulang tanpa mengubah posisi scroll. Tombol Tambah Performer di atas tabel membuka modal pilihan peran (ATND, CON, REF, ADM, DIS) dan tenaga kesehatan; tambah, edit, dan hapus performer memakai izin `Update Encounter`, satu kunjungan hanya boleh memiliki satu DPJP (ATND), dan tenaga kesehatan yang sama tidak boleh tercatat dua kali pada peran yang sama; card `col-md-4` Pemeriksaan, Tindakan, dan Obat masih statis.
  - Tabel diurutkan dari `encounterId` terbaru dan menampilkan No.RM (klik untuk detail pasien), nama pasien, tanggal daftar (`dd/mm/YYYY HH:ii` zona waktu pengguna, klik untuk modal detail kunjungan), tujuan (kode dan artinya), poliklinik, kelas/ruangan, asuransi, dan badge status, dengan menu Opsi Detail, Edit, Hapus.
  - Form tambah dan edit memakai template yang sama (`FormKunjungan.php`): Select2 pasien (cari No.RM, nama, atau NIK; ringkasan No.RM, nama, NIK tersensor, dan kategori tampil di bawahnya), tombol Generate kode kunjungan 20 digit (tanggal-jam lokal `YYYYMMDDHHmmss` + 6 digit acak, unik), tanggal dan jam default saat ini sesuai zona waktu pengguna (disimpan dalam UTC), prioritas, tujuan, poliklinik aktif, kelas-ruang-tempat tidur bertingkat, asuransi (nama asuransi Select2 DISTINCT 10 data per halaman dengan input manual; nama dan nomor dikosongkan bila tidak dicentang), kontak darurat (nomor hanya angka), Tenaga Medis (DPJP) Select2 dari `medical_personel` yang disimpan sebagai performer `ATND`, status (default Tiba/`arrived`), dan ID Encounter.
  - Tombol tambah pasien membuka modal Tambah Master Pasien di lapisan atas, memakai form dan endpoint fitur Pasien (`_Page/Pasien/ProsesTambah.php`, yang kini mengembalikan `patientId`). Setelah tersimpan, modal pasien ditutup dan pasien baru langsung terpilih pada form kunjungan.
  - Centang kirim ke SATUSEHAT mengosongkan dan menonaktifkan ID Encounter. Sebelum disimpan diperiksa bahwa pasien memiliki ID IHS, DPJP memiliki ID Practitioner, dan poliklinik atau tempat tidur memiliki ID Location. Setelah data tersimpan, resource `Encounter` dikirim (POST, atau PUT bila sudah memiliki ID) dan ID dari SATUSEHAT disimpan; bila pengiriman gagal, data tetap tersimpan dan pesan peringatan ditampilkan.
  - Validasi: kode kunjungan dan ID Encounter tidak boleh duplikat; prioritas, tujuan, dan status harus sesuai enum; ruang harus milik kelas dan tempat tidur milik ruang yang dipilih. Perubahan status dicatat ke `encounter_status`.
  - Hapus bersifat permanen (hard delete); performer, riwayat status, dan data klinis kunjungan ikut terhapus melalui relasi `ON DELETE CASCADE`.
  - Ekspor menghasilkan file Excel (.xlsx) seluruh baris dengan kolom sesuai Detail Kunjungan (informasi pasien, informasi kunjungan, DPJP, dan metadata), waktu dalam zona waktu pengguna.
- Obat & Alkes: halaman `index.php?Page=Medication` (`_Page/Medication`) mengelola master obat dan alat kesehatan pada tabel `medication`, beserta `medication_multi_form` (multi satuan) dan `medication_selling_price` (harga jual). Izin yang diperiksa: `List Medication` (halaman, tabel, ekspor), `Detail Medication` (detail, daftar multi satuan, dan harga jual), `Create Medication (Non Racikan)` (tambah dan impor), `Update Medication` (edit serta tambah/edit/hapus multi satuan dan harga jual), `Delete Medication` (hapus dan hapus permanen), `Search KFA`, dan `Search Manufacturer`. Seluruh form tulis memakai token CSRF.
  - Tabel memuat filter (jumlah baris, urutan, kelompok, status, dan kata kunci per kolom) serta paging. Kolom: No, Kode (klik untuk detail), Nama/Merek, Group, Kategori, Stok, Satuan (satuan default dari `medication_multi_form` dengan faktor konversi 1; klik untuk modal multi satuan), Harga (rentang Rupiah terendah–tertinggi; klik untuk modal harga jual; Satuan dan Harga yang kosong tampil sebagai label "+ Tambah" outline merah yang membuka modal terkait), ID Medication (hijau; klik untuk modal berisi preview informasi medication lokal dan detail resource `Medication` dari SATUSEHAT, memakai izin `Detail Medication`), Status, dan Opsi. Teks panjang dipotong 20 karakter dengan teks lengkap pada `title`. Menu Opsi berisi Detail, Multi Satuan, Harga Jual, Edit, Hapus (soft delete, status `Deleted`), dan Hapus Permanen. Data berstatus `Deleted` hanya menampilkan Hapus Permanen.
  - Form tambah dan edit memakai template yang sama (`FormFields.php`). Isinya: kelompok Obat/Alkes, tombol Generate kode (`MED-`/`DEV-` + 12 digit, unik), dan Select2 kategori, sediaan, satuan numerator/denominator, serta pencarian KFA, produsen, dan zat aktif ke SATUSEHAT. Harga pokok, stok aktual, dan stok minimum berupa input teks yang hanya menerima angka, titik, dan koma, dengan titik ribuan otomatis dan koma desimal (maksimal 2 digit); proses tambah dan edit mengubahnya ke format database (`1.234,56` → `1234.56`). Tipe racikan wajib dipilih (validasi form dan server, termasuk impor) walaupun kolom database mengizinkan NULL; pilihan awalnya "Tidak Ditentukan" dan kembali ke pilihan tersebut saat group berpindah dari Alkes. Select2 memiliki tinggi, border, dan radius yang sama dengan `.form-select` di dalam modal (class `medication-select2` di `assets/css/main.css`). Ingredient hanya untuk obat racikan (SD/EP); alkes selalu bertipe NC. Kode, nama, kode KFA, dan ID Medication dicek duplikat secara langsung. Data berstatus `Deleted` tetap dihitung pada pengecekan, kecuali untuk nama.
  - Form tambah memiliki Satuan wajib (Select2 referensi `medication_form_reference`, 10 data per halaman dengan infinite scroll, dapat diketik manual). Satuan disimpan ke `medication_multi_form` dengan faktor konversi 1 sebagai satuan default, dalam satu transaksi dengan data obat; kode/display/system diisi dari referensi bila namanya terdaftar, selain itu dikosongkan (mis. Strip, Dus, Box). Form tambah juga memiliki Harga Jual opsional (input teks, titik ribuan otomatis, koma desimal); bila diisi, disimpan ke `medication_selling_price` dengan nama "Harga Jual" dan deskripsi "Harga Dasar Penjualan".
  - Centang kirim ke SATUSEHAT mengirim resource `Medication` (POST, atau PUT bila sudah memiliki ID) setelah data tersimpan. Bila pengiriman gagal, data tetap tersimpan dan peringatan ditampilkan. Pada form edit, centang "Perbarui data pada resource Medication SATUSEHAT" aktif secara default bila ID Medication sudah ada.
  - Multi satuan dapat memilih referensi atau mengetik satuan manual. Faktor konversi 1 hanya boleh dimiliki satu satuan (satuan default) per obat/alkes. Tombol Tambah Satuan selebar modal dan kolom Opsi berupa dropdown (Edit, Delete). Tabel utama dimuat ulang setelah satuan default ditambah, diubah, atau dihapus.
  - Modal harga jual menampilkan Harga Pokok pada preview (setelah Stok Minimum), tombol Tambah Harga Jual selebar modal, dan kategori harga yang dapat diklik untuk detail. Input harga jual berupa teks dengan titik ribuan otomatis (koma untuk desimal); harga ditampilkan tanpa `,00` bila desimalnya nol.
  - Hapus: bila obat memiliki ID Medication, resource `Medication` SATUSEHAT diperbarui menjadi `inactive` (PUT). Soft delete menyimpan status `Deleted` lebih dulu lalu memperbarui SATUSEHAT (gagal = peringatan). Hapus Permanen memperbarui SATUSEHAT lebih dulu dan membatalkan penghapusan bila gagal; setelah itu multi satuan dan harga jual ikut terhapus.
  - Ekspor menghasilkan file Excel (.xlsx) seluruh baris. Impor menerima `.xlsx`/`.xls` sesuai `_Page/Medication/TemplateMedication.xlsx` (5 baris contoh), memvalidasi setiap baris, dan menampilkan log hasil per baris.

## Rekam Medis

- General Consent: halaman `index.php?Page=GeneralConsentResume` (`_Page/GeneralConsentResume`) mengelola dokumen persetujuan umum (`general_consent`), satu dokumen untuk satu kunjungan. Izin: `List/Detail/Creat/Update/Delete General Consent Resume` (nama `Creat` mengikuti `DB/service_feature.json`).
  - Tabel menampilkan kunjungan (default `encounterId` terbaru): No, No.RM (klik untuk detail pasien dari fitur Pasien, izin `List Patient`), Nama Pasien, Tgl Kunjungan (zona waktu pengguna, klik untuk detail kunjungan dari fitur Kunjungan, izin `Detail Encounter`), Tujuan, Petugas, Penandatangan, ID Consent, Status, dan Opsi. Opsi: `+ Buat` bila belum ada dokumen, `Lengkapi` bila pemberi pernyataan belum menandatangani, `Detail` bila sudah. Teks dipotong 20 karakter dengan teks lengkap pada atribut `title`. Filter: jumlah baris, urutan, keadaan dokumen, dasar pencarian, dan kata kunci.
  - Consent dikirim sebagai resource FHIR `Consent` (`/fhir-r4/v1/Consent`). Layanan terpisah `/consent/v1` tidak dipakai karena menolak token kredensial (`Invalid Access Token`).
  - ID Consent yang terisi (hijau) membuka detail resource dari SATUSEHAT (`GET /fhir-r4/v1/Consent/{id_consent}`, izin `Detail General Consent Resume`); bila gagal, respons SATUSEHAT ditampilkan utuh. Bila kosong tampil badge kuning `Kirim` (izin `Update General Consent Resume`) yang membuka modal persiapan kirim: ringkasan dokumen, elemen yang dikirim beserta sumber datanya, resource lengkap (JSON), dan daftar kelengkapan (ID IHS pasien, ID Encounter kunjungan, aturan kebijakan, tanggal dokumen, kedua tanda tangan, status Active, belum punya ID Consent, kredensial SATUSEHAT aktif, Organization ID kredensial). Bila belum lengkap tombol Kirim nonaktif dan kekurangan ditampilkan di alert merah; bila lengkap tampil alert hijau.
  - Isi resource: `identifier` (`http://sys-ids.kemkes.go.id/consent/{Organization ID}` dengan nilai ID dokumen lokal), `status` active, `scope` patient-privacy, `category` IDSCL, `patient` dan `performer` `Patient/{ID IHS}` (nama dan pihak pemberi pernyataan sebagai `display`, karena Keluarga/Penanggung Jawab tidak memiliki ID RelatedPerson), `organization` dan aktor `provision` (peran CST) `Organization/{Organization ID}`, `policy.uri` `http://satusehat.kemkes.go.id/fhir/consent-policy`, `verification` (verified true, verifiedWith pasien, tanggal dokumen), `policyRule` OPTIN/OPTOUT dari aturan kebijakan, `dateTime` dan `provision.period.start` dari tanggal dokumen, `provision` permit dengan action `use` dan `provision.data` (meaning `related`) yang merujuk ke `Encounter/{ID Encounter}` kunjungan; karena itu kunjungan wajib sudah terkirim ke SATUSEHAT. Saat dikirim server memeriksa ulang kelengkapan, mengirim `POST`, lalu menyimpan `id` respons ke `id_consent`; bila SATUSEHAT menolak, respons lengkapnya ditampilkan di modal.
  - Form buat: data kunjungan (readonly), petugas edukasi dari akun login (NIK dari `medical_personel.nik` yang terhubung ke akun, dapat diubah), pihak pasien (nama dan NIK terisi otomatis bila pihak pasien adalah pasien), aturan kebijakan (opt-in/opt-out), dan seluruh butir pernyataan wajib dicentang. Server menolak dokumen kedua untuk kunjungan yang sama. Dokumen disimpan dengan metode `Digital`, `id_consent` kosong (diisi setelah dikirim ke SATUSEHAT), status Active, dan `datetime_create` UTC; setelah tersimpan modal Lengkapi langsung terbuka.
  - Lengkapi: menampilkan informasi pasien, kunjungan, consent, petugas, dan pihak pasien, dengan kotak tanda tangan (canvas, garis putus-putus) untuk tanda tangan yang masih kosong. Tanda tangan disimpan sebagai data URL PNG (divalidasi, maks. 500 KB). Tanda tangan yang sudah tersimpan tidak dapat ditimpa, dan dokumen yang sudah ditandatangani pemberi pernyataan tidak dapat diubah lagi.
  - Detail menampilkan dokumen beserta gambar tanda tangan, tombol Cetak (halaman `CetakGeneralConsentResume.php` pada tab baru, format A4: kop fasilitas kesehatan dari pengaturan umum aktif berisi logo persegi, nama, alamat, telepon, dan email; identitas pasien dan kunjungan; daftar pernyataan; data penanggung jawab; tanda tangan penanggung jawab dan petugas pemberi edukasi tanpa garis pinggir; serta waktu cetak di zona waktu pengguna), dan tombol Hapus. Hapus bersifat permanen (dokumen dibatalkan) dengan preview data sebelum konfirmasi.
  - Export Excel memuat seluruh dokumen (pasien, kunjungan, consent, petugas, pemberi pernyataan); gambar tanda tangan tidak diekspor, hanya keterangan sudah/belum.

- Encounter Resume: halaman `index.php?Page=EncounterResume` (`_Page/EncounterResume`) memantau apakah kunjungan (`encounter`) sudah terkirim ke SATUSEHAT (ditandai `encounter.satuSehatCode`), untuk pengguna yang bertugas mengirim encounter tanpa perlu akses halaman Kunjungan. Izin: `List/Send/Update/Detail Encounter Resume`; detail pasien memakai `List Patient`, detail kunjungan memakai `Detail Encounter` (fragmen `_Page/Kunjungan/FormDetail.php`), dan update ID IHS pasien memakai `Update Patient`. Fungsi kirim resource Encounter dipakai ulang dari fitur Kunjungan (`encounterSendSatusehat`).
  - Tabel (default `encounterId` terbaru, tanpa kolom Opsi): No, No.RM (klik untuk detail pasien, NIK disensor 3 digit terakhir), ID IHS, Nama Pasien, Tanggal (`dd/mm/YYYY HH:ii T` zona waktu pengguna, klik untuk detail kunjungan), Tujuan (kode dan arti), Poliklinik, Kelas/Ruangan, ID Encounter, dan Status (badge). Teks dipotong 20 karakter dengan teks lengkap pada atribut `title`. ID IHS atau ID Encounter yang kosong tampil sebagai badge merah `No ID` yang membuka modal update IHS pasien atau modal kirim encounter; ID Encounter yang terisi (hijau) membuka detail resource Encounter dari SATUSEHAT (GET).
  - Filter mengikuti kolom tabel: jumlah baris, urutan, status ID IHS (ada/belum), status ID Encounter (terkirim/belum), dasar pencarian, dan kata kunci.
  - Modal kirim menampilkan informasi kunjungan, field yang dibutuhkan resource Encounter (DPJP lewat Select2 10 data per halaman, poliklinik bila kunjungan tidak memakai tempat tidur, dan status kunjungan), serta daftar kelengkapan (ID IHS pasien, DPJP, ID Practitioner DPJP, ID Location poliklinik/tempat tidur, tanggal pendaftaran, Organization ID kredensial aktif). Saat submit server memeriksa ulang semua kelengkapan dan melaporkan seluruh kekurangan sekaligus tanpa menyimpan apa pun. Bila lengkap, perubahan DPJP/poliklinik/status disimpan (perubahan status dicatat di `encounter_status`), lalu resource dikirim: POST bila ID Encounter kosong (`Send Encounter Resume`), PUT dari tombol "Perbarui di SATUSEHAT" pada detail bila sudah ada ID (`Update Encounter Resume`). Kunjungan berstatus `cancelled` dan `entered-in-error` tetap dapat dikirim agar SATUSEHAT sinkron.
  - Modal update ID IHS menampilkan No.RM, NIK lengkap, dan nama pasien. Tombol Cari mencari resource `Patient` SATUSEHAT berdasarkan NIK yang tersimpan (`nik`, atau `nik-ibu` untuk pasien bayi); bila kandidat lebih dari satu, pengguna memilih salah satunya. ID IHS divalidasi (huruf, angka, tanda hubung, maks. 50 karakter) dan tidak boleh dipakai pasien lain.

- Allergy Intolerance: halaman `index.php?Page=AllergyIntoleranceResume` (`_Page/AllergyIntoleranceResume`) mengelola riwayat alergi pasien pada tabel `allergy`. Izin yang diperiksa: `List/Create/Update/Delete Allergy`; detail memakai izin `List Allergy` karena tidak ada izin Detail Allergy. Seluruh form tulis memakai token CSRF dan semua pesan JSON berbahasa Inggris.
  - Tabel diurutkan dari `allergyId` terbaru dengan kolom No, No.RM, Nama Pasien, Tgl Kunjungan (zona waktu pengguna), Dokter, Kategori, Allergen, Klinis, Verifikasi (badge), ID Allergy, dan Opsi (Detail, Edit, Hapus). No.RM dapat diklik untuk detail pasien (fragmen `_Page/Pasien/FormDetail.php`, izin `List Patient`), Tgl Kunjungan untuk detail kunjungan (fragmen `_Page/Kunjungan/FormDetail.php`, izin `Detail Encounter`), dan ID Allergy (hijau) untuk detail resource `AllergyIntolerance` yang diambil langsung dari SATUSEHAT (GET). Tanpa izin terkait, kolom tampil sebagai teks biasa. Teks lebih dari 20 karakter dipotong dengan `...` dan teks lengkap tampil pada atribut `title`. Filter: jumlah baris, urutan, kategori allergen, status klinis, status verifikasi, dan kata kunci (No.RM, nama pasien, allergen, kode allergen, ID Allergy, dokter).
  - Form tambah dan edit memakai template yang sama (`FormFields.php`): Select2 No.RM (cari nama, NIK, atau No.RM) yang mengisi `patientId` dan nama pasien, pilihan Tanggal Kunjungan (wajib) dari kunjungan pasien terpilih (`tanggal (tujuan)`), Select2 Dokter (wajib, `medical_personel` selain status Dihapus, A-Z), Kategori Allergen (DISTINCT dari tabel `allergen`), dan Select2 Nama Allergen sesuai kategori yang dapat diketik manual. Select2 memuat 10 data per halaman dengan infinite scroll. Memilih allergen mengisi kode, display, dan system (tetap dapat diubah).
  - Validasi: pasien, kunjungan, dan dokter wajib (walaupun kolom `encounterId` dan `medicalPersonelId` boleh NULL di database); kunjungan harus milik pasien; kategori, status klinis, dan status verifikasi sesuai enum; nama, kode, dan display allergen wajib (maks. 255 karakter); system harus URL; `allergenCode` tidak boleh dobel untuk `patientId` dan `encounterId` yang sama (tanpa membedakan huruf besar/kecil); ID Allergy manual tidak boleh dipakai data lain.
  - Centang kirim ke SATUSEHAT mengosongkan ID Allergy dan membuatnya readonly. Setelah data tersimpan, resource `AllergyIntolerance` dikirim (POST, atau PUT bila sudah memiliki ID). Pengiriman memerlukan ID IHS pasien, ID Encounter pada kunjungan, ID Practitioner dokter, dan system allergen. Bila gagal, data lokal tetap tersimpan dan peringatan kuning ditampilkan.
  - Hapus bersifat permanen (tabel `allergy` tidak memiliki kolom status) dan tidak mengubah resource di SATUSEHAT.
  - Ekspor menghasilkan file Excel (.xlsx) seluruh baris (tanpa filter) dengan informasi pasien, kunjungan, dokter, allergen, deskripsi, ID Allergy, dan metadata; waktu dalam zona waktu pengguna.

- Observation Resume: halaman `index.php?Page=ObservationResume` (`_Page/ObservationResume`, menu Rekam Medis → Observation) mengelola hasil pemeriksaan pasien per kunjungan pada tabel `observation_result` (satu kunjungan dapat memiliki banyak hasil). Izin: `List/Tambah/Detail/Edit/Hapus/Export Observation Resume`. Helper fitur Referensi Pemeriksaan (`_Page/Observation/Common.php`) dipakai ulang. Seluruh form tulis memakai token CSRF dan semua pesan JSON berbahasa Inggris.
  - Tabel (default `observationResumeId` terbaru, tanpa kolom hasil): No, No.RM (biru, detail pasien dari fitur Pasien, izin `List Patient`), Nama Pasien, Tgl.Kunjungan (biru, detail kunjungan dari fitur Kunjungan, izin `Detail Encounter`), Waktu Periksa (`dd/mm/YYYY H:i T` zona waktu pengguna), Kategori, Pemeriksaan (abu-abu, detail referensi dari fitur Observation, izin `Detail Observation Reference`), ID Observation (hijau, detail resource Observation dari SATUSEHAT; bila kosong tampil badge kuning "Kirim" berikon pesawat kertas untuk pengguna dengan izin `Edit Observation Resume`), dan Opsi (Detail, Edit, Hapus sesuai izin). Teks dipotong 20 karakter dengan `...` dan teks lengkap pada atribut `title`. Filter: jumlah baris, urutan, kategori, pemeriksaan (mengikuti kategori), rentang tanggal periksa (zona waktu pengguna), status ID Observation, dasar pencarian, dan kata kunci.
  - Form tambah (dimuat ulang setiap dibuka agar waktu default selalu sekarang): Select2 pasien (No.RM/nama/NIK), kunjungan pasien, kategori dan jenis pemeriksaan dari referensi aktif, Select2 tenaga medis (status bukan Dihapus), tanggal dan jam periksa (default sekarang, zona waktu pengguna), hasil, keterangan, serta ID Observation dengan checkbox kirim ke SATUSEHAT (dicentang: ID dikosongkan dan readonly, lalu diisi dari respons; tidak dicentang: data tidak dikirim dan ID dapat diisi manual, huruf/angka/tanda hubung maks. 50 karakter, unik). Select2 memakai class `observation-resume-select2`.
  - Input hasil mengikuti `resultType` referensi: Numeric (angka bulat, titik ribuan) → `resultNumeric`, Decimal (titik ribuan, koma desimal, maks. 2 angka) → `resultDecimal`, Coded (pilihan nilai unik dari `observation_reference_coded`) dan Boolean (Ya/Tidak, disimpan `true`/`false`) → `resultCoded`, Text → `resultText`. Satuan ditampilkan di samping input angka.
  - Edit: pasien dan kunjungan tidak dapat diubah (diambil dari data tersimpan). Referensi dan tenaga medis lama tetap diterima walaupun sudah tidak aktif. Bila tipe hasil referensi sudah berubah sejak disimpan, hasil lama ditampilkan sebagai peringatan dan hasil harus diisi ulang. Interpretasi dihitung ulang dan `updateAt`/`updateBy` dicatat.
  - Validasi: pasien, kunjungan (milik pasien), referensi aktif, tenaga medis (`medicalPersonelId` wajib), tanggal, jam, dan hasil wajib. Waktu periksa tidak boleh sebelum waktu pendaftaran kunjungan (dibandingkan per menit), tetapi boleh setelahnya (contoh rawat inap). `medicalPersonelName` menyimpan salinan nama tenaga medis; bila record tenaga medis dihapus, nama salinan ini yang ditampilkan.
  - Interpretasi otomatis: bila kelas usia aktif, usia pasien pada tanggal periksa dihitung dalam satuan kelompok (Tahun/Bulan/Hari) dan dicocokkan inklusif (`min <= usia <= maks`); bila dua kelompok bersentuhan batas, dipilih kelompok dengan batas bawah terbesar. Bila gender aktif, baris gender pasien diutamakan, lalu `All`. Coded dicocokkan dengan `valueResult`; Range memakai aturan `Less`/`More`/`Between` di atas. Tanpa kelompok usia, baris rujukan, atau interpretasi `None` (contoh tinggi atau berat badan), hasil tetap disimpan tanpa peringatan dengan kolom interpretasi `NULL`.
  - Kirim ke SATUSEHAT (`/fhir-r4/v1/Observation`): POST, atau PUT bila sudah memiliki ID. Kelengkapan diperiksa sebelum data disimpan (ID IHS pasien, ID Encounter kunjungan, ID Practitioner, kode & system pemeriksaan, kode & system kategori, kode & system satuan untuk Numeric/Decimal, kode & system hasil untuk Coded, kredensial aktif dengan Organization ID); bila kurang, seluruh proses dibatalkan dan kekurangan ditampilkan. Bila SATUSEHAT menolak, data lokal tetap tersimpan dan pesan serta respons lengkap SATUSEHAT ditampilkan di modal. Isi resource: `identifier` (`http://sys-ids.kemkes.go.id/observation/{Organization ID}`), `status` final, `category`, `code`, `subject`, `encounter`, `performer`, `effectiveDateTime`/`issued` (waktu periksa), nilai (`valueQuantity`, `valueCodeableConcept`, `valueBoolean`, atau `valueString`), `interpretation` (hanya dari range), dan `note` (keterangan).
  - Modal Kirim (klik badge Kirim, `FormKirimObservationResume.php` / `ProsesKirimObservationResume.php`, izin `Edit Observation Resume`): menampilkan informasi hasil pemeriksaan, tabel parameter yang dikirim (elemen, nilai, sumber data), resource JSON lengkap, dan hasil pemeriksaan kelengkapan. Bila belum lengkap atau sudah memiliki ID Observation, tombol Kirim nonaktif dan kekurangan tampil pada alert merah; bila lengkap tampil alert hijau. Server memeriksa ulang sebelum POST, mengunci pengiriman per data (`GET_LOCK`) agar tidak terkirim ganda, dan menyimpan ID Observation hanya bila berhasil; bila gagal, pesan dan respons lengkap SATUSEHAT tampil di modal.
  - Detail menampilkan informasi pasien (termasuk usia saat periksa), kunjungan, waktu & tenaga kesehatan, pemeriksaan & hasil (kelompok usia dan interpretasi), serta metadata.
  - Hapus bersifat permanen. Bila sudah memiliki ID Observation, resource diambil dari SATUSEHAT (GET), statusnya diubah menjadi `entered-in-error` (PUT), lalu data lokal dihapus; bila SATUSEHAT gagal dibaca atau diperbarui, penghapusan dibatalkan dan respons SATUSEHAT ditampilkan.
  - Export Excel memuat seluruh baris (tanpa filter, `observationResumeId` terbaru): pasien, kunjungan, usia saat periksa, pemeriksaan, hasil, satuan, kelompok usia, interpretasi, tenaga medis, keterangan, ID Observation, dan metadata; waktu dalam zona waktu pengguna.
- Condition Resume: halaman `index.php?Page=ConditionResume` (`_Page/ConditionResume`, menu Rekam Medis → Condition) mengelola diagnosis pasien per kunjungan pada tabel `diagnosis` (satu kunjungan dapat memiliki banyak diagnosis) berdasarkan referensi tabel `icd`. Izin: `List/Detail/Create/Update/Delete/Export Condition`. Seluruh form tulis memakai token CSRF (`csrf_condition_resume`) dan semua pesan JSON berbahasa Inggris. Rencana dan keputusan K1–K15 tercatat di `.agent/Prompt/ConditionResume.md`.
  - Tabel (default `diagnosisId` terbaru): No, No.RM (biru, detail pasien dari fitur Pasien, izin `List Patient`), Nama Pasien, Tgl.Kunjungan (biru, detail kunjungan dari fitur Kunjungan, izin `Detail Encounter`), Dokter, Kategori, ICD Code (biru, detail referensi dari tabel `icd`, izin `List ICD`; bila kode sudah tidak ada di referensi, tampil salinan yang tersimpan), Kasus, Kepastian, ID Condition (hijau, detail resource Condition dari SATUSEHAT; bila kosong tampil badge kuning "Kirim" berikon pesawat kertas untuk izin `Update Condition`), dan Opsi (Detail, Edit, Hapus sesuai izin). Teks dipotong 20 karakter dengan `...` dan teks lengkap pada atribut `title`. Filter: jumlah baris, urutan, kategori, kasus, kepastian, versi ICD (`ListIcdVersion.php`), status ID Condition, dasar pencarian, dan kata kunci.
  - Form tambah (vertikal): Select2 pasien, kunjungan pasien (semua status kunjungan), Select2 dokter (hanya `Dokter Umum`/`Dokter Spesialis` yang tidak berstatus Dihapus), kategori, versi ICD (semua versi pada tabel `icd`), Select2 kode diagnosis sesuai versi (infinity scroll 10 data), status kasus, status kepastian, keterangan dokter (`diagnosisText`, opsional, maks. 2.000 karakter), serta ID Condition dan checkbox kirim ke SATUSEHAT (dicentang → ID dikosongkan dan readonly; tidak dicentang → ID boleh diisi manual dan tidak dikirim). `icdVersion`, `icdCode`, dan `icdDescription` (`long_des`) diambil dari tabel `icd`, bukan dari input klien.
  - Edit: pasien dan kunjungan tidak dapat diubah (diambil dari data tersimpan) karena berpengaruh pada data SATUSEHAT; dokter lama tetap diterima walau tidak lagi memenuhi syarat selama tidak diganti; `updateAt` (UTC) dan `updateBy` dicatat. Bila sudah memiliki ID Condition dan dicentang, resource diperbarui dengan PUT.
  - Waktu diagnosis = `createAt`, diisi otomatis dengan waktu sekarang (UTC) saat data dibuat dan tidak berubah saat edit.
  - Duplikat ditolak (HTTP 409) bila pasien, kunjungan, dokter, kode ICD, dan kategori sama pada hari yang sama. Hari dihitung dari `createAt` pada zona waktu pengguna (00:00–23:59). Saat edit dipakai hari pencatatan asli dan baris sendiri dikecualikan. Penyimpanan dikunci per kunjungan (`GET_LOCK`) agar dua kiriman bersamaan tidak sama-sama lolos.
  - Kirim ke SATUSEHAT (`/fhir-r4/v1/Condition`): `identifier` (`http://sys-ids.kemkes.go.id/condition/{Organization ID}`), `clinicalStatus` selalu `active`, `verificationStatus` dari kepastian (Sementara = `provisional`, Tetap = `confirmed`), `category` selalu `encounter-diagnosis`, `code` (ICD10 → `http://hl7.org/fhir/sid/icd-10`), `subject`, `encounter`, `recorder` (Practitioner dokter), `recordedDate` (= `createAt`), dan `note` (keterangan dokter). Kategori lokal dan status kasus hanya disimpan lokal. Kelengkapan (ID IHS pasien, ID Encounter kunjungan, ID Practitioner dokter, versi ICD10, kredensial aktif dengan Organization ID) diperiksa sebelum data disimpan; bila kurang, seluruh proses dibatalkan. Diagnosis ICD9/ICD11 boleh disimpan tetapi belum dapat dikirim karena dokumentasi SATUSEHAT hanya menyebut system ICD-10. Bila SATUSEHAT menolak, data lokal tetap tersimpan dan respons lengkap ditampilkan di modal.
  - Modal Kirim (klik badge Kirim, izin `Update Condition`): ringkasan pasien, kunjungan, dan diagnosis; tabel parameter yang dikirim (elemen, nilai, sumber data); resource JSON lengkap; dan kelengkapan (alert merah dan tombol nonaktif bila kurang atau sudah ber-ID, alert hijau bila siap). Isi modal dapat digulir (`patient-scroll-form`). Server memeriksa ulang, mengunci pengiriman per diagnosis, dan menyimpan ID Condition hanya bila berhasil.
  - Detail (izin `Detail Condition`): informasi pasien, kunjungan, diagnosis & tenaga kesehatan, status, dan metadata.
  - Hapus bersifat permanen dan ditolak bila diagnosis masih dipakai fitur lain (saat ini Episode Perawatan, `episode_of_care.diagnosisId`): modal menampilkan daftar data yang terikat dan tombol Hapus nonaktif; server memeriksa ulang dan menolak dengan HTTP 409. Bila sudah memiliki ID Condition, resource diambil dari SATUSEHAT (GET), `verificationStatus` diubah menjadi `entered-in-error` (PUT), lalu data lokal dihapus; bila SATUSEHAT gagal, penghapusan dibatalkan dan respons ditampilkan.
  - Export Excel memuat seluruh baris (tanpa filter, `diagnosisId` terbaru): pasien, kunjungan, waktu diagnosis, dokter, kategori, versi/kode/deskripsi ICD, keterangan dokter, kasus, kepastian, ID Condition, dan metadata; waktu dalam zona waktu pengguna.
- Procedure Resume: halaman `index.php?Page=ProcedureResume` (`_Page/ProcedureResume`, menu Rekam Medis → Procedure) mengelola tindakan pasien per kunjungan pada tabel `procedure_encounter` beserta nakes yang terlibat (`procedure_performer`), berdasarkan referensi tindakan `procedure_reference`. Izin: `List/Detail/Create/Update/Delete/Export Procedure` serta `Add/Update/Delete Performer` untuk modal Performer. Seluruh form tulis memakai token CSRF (`csrf_procedure_resume`) dan semua pesan JSON berbahasa Inggris. Rencana dan keputusan K1–K14 tercatat di `.agent/Prompt/ProcedureResume.md`.
  - Tabel (default `procedureId` terbaru): No, No.RM (biru, detail pasien, izin `List Patient`), Nama Pasien, Tgl.Kunjungan (biru, detail kunjungan, izin `Detail Encounter`), Pelaksanaan (`procedureStart`), Kategori, Tindakan (biru, detail dari fitur Referensi Tindakan `_Page/Procedure/FormDetail.php`, izin `List Procedure Reference`), ICD9 (badge secondary, detail dari tabel `icd`, izin `List ICD`; bila kode tidak ditemukan karena belum terdaftar atau sudah dihapus, modal memberi tahu pengguna), ID Procedure (hijau, detail resource Procedure dari SATUSEHAT; bila kosong tampil badge kuning "Kirim" untuk izin `Update Procedure`), Status (Selesai bila `procedureEnd` terisi, Rencana bila kosong), dan Opsi (Detail, Performer, Edit, Hapus sesuai izin). Teks dipotong 20 karakter dengan `...` dan teks lengkap pada atribut `title`. Filter: jumlah baris, urutan, kategori tindakan (`DISTINCT` dari referensi aktif), status, status ID Procedure, rentang tanggal pelaksanaan (tanggal lokal pengguna), dasar pencarian, dan kata kunci.
  - Form tambah (vertikal, isi modal dapat digulir): Select2 pasien, kunjungan pasien, tanggal & jam mulai (wajib, default sekarang), tanggal & jam selesai (kosong = rencana), Select2 referensi tindakan aktif (detailnya tampil dalam `alert-success`, `InfoReferensi.php`), versi kode alasan (`resonReference` ICD10/ICD11, default ICD10), Select2 kode alasan dari tabel `icd` sesuai versi (opsional, infinity scroll 10 data; `resonCode`/`resonDisplay` diambil dari database), baris performer dinamis (tipe Primary/Assistant, Select2 nakes yang tidak berstatus Dihapus, catatan; boleh kosong), kondisi setelah tindakan (`postProcedure`, maks. 2.000 karakter), serta ID Procedure dan checkbox kirim ke SATUSEHAT. Seluruh isian, termasuk performer awal, berada di bawah izin `Create Procedure`.
  - Performer: nama, NIK, dan ID Practitioner disalin dari `medical_personel` saat disimpan, sehingga tetap terbaca walau data nakes kelak dihapus. Nakes yang sama tidak boleh tercatat dua kali pada satu tindakan (dicek di browser dan server). Tipe dan catatan performer hanya keterangan lokal dan tidak dikirim ke SATUSEHAT.
  - Validasi: kunjungan milik pasien; waktu mulai tidak boleh sebelum waktu pendaftaran kunjungan (boleh sesudahnya) dan tidak sebelum 3 Juni 2014 (aturan SATUSEHAT); waktu selesai tidak boleh sebelum waktu mulai; ID Procedure manual hanya huruf, angka, dan tanda hubung (maks. 50) serta unik. Duplikat ditolak (HTTP 409) bila pasien, kunjungan, referensi tindakan, dan waktu mulai (menit yang sama) sama; penyimpanan dikunci per kunjungan (`GET_LOCK`).
  - Edit: pasien dan kunjungan tidak dapat diubah; performer tidak ada di form edit dan dikelola lewat modal Performer; referensi lama tetap diterima walau sudah tidak aktif; `updateAt` (UTC) dan `updateBy` dicatat. Bila sudah memiliki ID Procedure dan dicentang, resource diperbarui dengan PUT.
  - Modal Performer (izin `Detail Procedure`): ringkasan pasien, kunjungan, dan tindakan; tombol "+ Tambah Performer" (`Add Performer`); list group performer dengan dropdown Edit (`Update Performer`) dan Hapus (`Delete Performer`). Form tambah/edit dan konfirmasi hapus tampil di dalam modal yang sama. Setiap perubahan mencatat `updateAt`/`updateBy` tindakan. Perubahan performer tidak otomatis dikirim; untuk tindakan yang sudah ber-ID, kirim ulang melalui Edit.
  - Kirim ke SATUSEHAT (`/fhir-r4/v1/Procedure`): `identifier` (`http://sys-ids.kemkes.go.id/procedure/{Organization ID}`), `status` (`completed` bila waktu selesai terisi, `preparation` bila masih rencana), `category` (SNOMED kategori referensi), `code` (hanya ICD-9 CM `http://hl7.org/fhir/sid/icd-9-cm`; kode SNOMED tindakan hanya disimpan lokal), `subject`, `encounter`, `performedPeriod` (`end` hanya bila terisi), `performer[].actor` (performer yang memiliki ID Practitioner), `reasonCode` (hanya ICD10, `http://hl7.org/fhir/sid/icd-10`), `bodySite` (SNOMED referensi), dan `note` (kondisi setelah tindakan). Kelengkapan (ID IHS pasien, ID Encounter kunjungan, ICD-9 CM referensi, minimal satu performer dengan ID Practitioner, kode alasan bukan ICD11, kredensial aktif dengan Organization ID) diperiksa sebelum data disimpan; bila kurang, seluruh proses dibatalkan. Bila SATUSEHAT menolak, data lokal tetap tersimpan dan respons lengkap ditampilkan.
  - Modal Kirim (klik badge Kirim, izin `Update Procedure`): ringkasan, tabel parameter yang dikirim, resource JSON lengkap, dan kelengkapan (alert merah dan tombol nonaktif bila kurang atau sudah ber-ID, alert hijau bila siap). Server memeriksa ulang dan mengunci pengiriman per tindakan.
  - Hapus bersifat permanen (performer ikut terhapus). Bila sudah memiliki ID Procedure, resource diambil dari SATUSEHAT (GET), `status` diubah menjadi `entered-in-error` (PUT), lalu data lokal dihapus; bila SATUSEHAT gagal, penghapusan dibatalkan.
  - Export Excel (izin `Export Procedure`) memuat seluruh data tanpa filter dalam dua sheet: "Procedure" (pasien, kunjungan, waktu mulai/selesai, status, referensi tindakan, ICD-9 CM, lokasi tubuh, alasan, kondisi setelah tindakan, jumlah performer, ID Procedure, metadata) dan "Performer" (satu baris per performer); waktu dalam zona waktu pengguna.
  - Catatan: fitur Referensi Tindakan menghapus referensi secara permanen dan relasi `procedure_encounter.procedureReferenceId` bersifat `ON DELETE CASCADE`, sehingga menghapus referensi ikut menghapus tindakan pasien yang memakainya beserta performernya (K11, fitur referensi belum diubah).
- Imunisasi: halaman `index.php?Page=Imunisasi` (`_Page/Imunisasi`, menu Rekam Medis → Immunization) mencatat imunisasi pasien per kunjungan pada tabel `imunisasi`, berdasarkan referensi vaksin `imunisasi_referensi`. Izin: `List/Tambah/Detail/Edit/Hapus/Export Imunisasi` (tanpa import). Seluruh form tulis memakai token CSRF (`csrf_imunisasi`) dan semua pesan JSON berbahasa Inggris. Rencana dan keputusan K1–K16 tercatat di `.agent/Prompt/Imunisasi.md`.
  - Tabel (default `id_imunisasi` terbaru): No, No.RM (biru, detail pasien, izin `List Patient`), Nama Pasien, Tgl.Kunjungan (biru, detail kunjungan, izin `Detail Encounter`), Tgl.Pemberian, Nama Vaksin (biru, detail dari fitur Referensi Imunisasi, izin `Detail Imunisasi Reference`), Tenaga Medis (nama dari `medical_personel`, atau `MedicalPersonelName` bila datanya sudah dihapus), ID Immunization (hijau, detail resource dari SATUSEHAT; bila kosong badge kuning "Kirim" untuk izin `Edit Imunisasi`), Status (Selesai, Tidak Diberikan, Salah Input), dan Opsi (Detail, Edit, Hapus). Teks dipotong 20 karakter. Filter: jumlah baris, urutan, status, status ID Immunization, rentang tanggal pemberian (tanggal lokal pengguna), dasar pencarian (No.RM, nama pasien, nama vaksin, tenaga medis, nomor batch), dan kata kunci.
  - Form (vertikal, isi modal dapat digulir): Select2 pasien dan kunjungannya (pada edit readonly), Select2 vaksin (referensi Active; rinciannya tampil dalam `alert-success`, dengan peringatan bila Kode CVX dan KFA kosong), tanggal & jam pemberian (default sekarang), status (`completed`/`not-done`; edit menambah `entered-in-error`), dosis ke, nomor batch, tanggal kedaluwarsa, produsen vaksin (hanya lokal), Select2 body site (nilainya disalin ke kolom `body_site_*`; pada edit salinan tersimpan dapat dipertahankan), Select2 tenaga medis (wajib, yang tidak berstatus Dihapus), catatan, serta ID Immunization dan checkbox kirim ke SATUSEHAT.
  - Validasi: kunjungan milik pasien; waktu pemberian tidak sebelum 3 Juni 2014, tidak sebelum waktu pendaftaran kunjungan (boleh sesudahnya), dan tidak di masa depan; tanggal kedaluwarsa valid; dosis bilangan bulat ≥ 1; ID Immunization manual hanya huruf, angka, tanda hubung, dan unik. Duplikat (pasien, vaksin, dosis, dan hari pemberian pada zona waktu pengguna sama; data `entered-in-error` diabaikan) ditolak dengan HTTP 409; penyimpanan dikunci per pasien (`GET_LOCK`). Edit mencatat `UpdateAt` (UTC) dan `UpdateBy`.
  - Kirim ke SATUSEHAT (`/fhir-r4/v1/Immunization`): `identifier` (`http://sys-ids.kemkes.go.id/immunization/{Organization ID}`), `status`, `vaccineCode` (KFA `http://sys-ids.kemkes.go.id/kfa` dan/atau CVX), `patient`, `encounter`, `occurrenceDateTime`, `recorded`, `primarySource`, `lotNumber`, `expirationDate`, `site` (body site apa adanya), `performer[].function` dan `performer[].actor`, `reasonCode`, `note`, dan `protocolApplied[].doseNumberPositiveInt`. Peran tenaga medis (`AP` Administering Provider / `OP` Ordering Provider, `http://terminology.hl7.org/CodeSystem/v2-0443`) dan kategori imunisasi (`http://terminology.kemkes.go.id/CodeSystem/immunization-reason`: IM-Dasar, IM-Baduta, IM-SD, IM-WUS, IM-Tambahan, IM-Khusus, IM-Pilihan) dipilih saat mengirim dan tidak disimpan di database; field-nya tampil di form tambah/edit hanya bila checkbox kirim dicentang, dan selalu tampil di modal Kirim. Untuk kategori rutin (IM-Dasar, IM-Baduta, IM-SD, IM-WUS), waktu pemberian (`http://terminology.kemkes.go.id/CodeSystem/immunization-routine-timing`: `IM-Ideal` Imunisasi Ideal atau `IM-Kejar` Imunisasi Kejar) wajib dipilih dan dikirim sebagai coding kedua pada `reasonCode` yang sama. Kelengkapan: ID IHS pasien, ID Encounter, minimal satu kode vaksin (KFA atau CVX), tenaga medis dengan ID Practitioner, kredensial aktif dengan Organization ID, serta nomor batch dan tanggal kedaluwarsa untuk status `completed`. Data `entered-in-error` yang belum pernah terkirim tidak dikirim. Bila SATUSEHAT menolak, data lokal tetap tersimpan dan respons lengkap ditampilkan.
  - Modal Kirim (klik badge Kirim): ringkasan, tabel parameter, resource JSON lengkap, dan kelengkapan (tombol nonaktif bila kurang).
  - Hapus bersifat permanen. Bila sudah memiliki ID Immunization, resource diambil (GET), `status` diubah menjadi `entered-in-error` (PUT), lalu data lokal dihapus; bila SATUSEHAT gagal, penghapusan dibatalkan.
  - Export Excel (izin `Export Imunisasi`) memuat seluruh data tanpa filter: pasien, kunjungan, vaksin (nama, Kode CVX, Kode KFA), waktu pemberian, status, dosis, batch, kedaluwarsa, produsen, body site, tenaga medis, catatan, ID Immunization, dan metadata; waktu dalam zona waktu pengguna dan kode disimpan sebagai teks.
- Episode Of Care: halaman `index.php?Page=EpisodeOfCareResume` (`_Page/EpisodeOfCareResume`) mencatat episode perawatan pasien (`episode_of_care`) yang berangkat dari satu kunjungan dasar dan dapat mengikat beberapa kunjungan lain. Izin: `List Episode Of Care` (halaman), `Detail Episode Of Care` (detail dan detail SATUSEHAT), `Create Episode Of Care`, `Update Episode Of Care` (edit, kirim, kelola kunjungan), `Delete Episode Of Care`, `Export Episode Of Care`.
  - Tabel (10 data per halaman, filter kata kunci No.RM/nama pasien/diagnosis/episode/tenaga medis/kode EOC, status, status SATUSEHAT, rentang tanggal kunjungan): No.RM (klik detail pasien, izin `List Patient`), nama pasien, Tgl Kunjungan dasar (klik detail kunjungan, izin `Detail Encounter`), Episode Of Care (klik detail referensi, izin `List Episode Of Care Reference`), periode, status (badge), ID EOC (hijau: detail resource SATUSEHAT; kosong: badge Kirim), dan Opsi (Detail, Edit, Kunjungan, Hapus).
  - Form vertikal: Select2 pasien, kunjungan dasar milik pasien (kunjungan yang sudah terikat EOC nonaktif), diagnosis dari kunjungan tersebut, referensi episode (semua referensi), tenaga medis, status, tanggal mulai dan selesai, ID Episode Of Care manual atau checkbox kirim ke SATUSEHAT. Pada edit, pasien dan kunjungan dasar tidak dapat diubah. Di bawah isian pasien (tambah: setelah pasien dipilih; edit: saat form dibuka) tampil list group riwayat EpisodeOfCare pasien dari SATUSEHAT (`RiwayatEpisodeOfCare.php`, izin `Create` atau `Update Episode Of Care`): tanggal mulai, ID EOC SATUSEHAT, dan status (badge). Pencarian memakai `GET /EpisodeOfCare?patient={ID IHS}&_sort=-date&_count=10` (10 riwayat terbaru; dokumentasi menyebut parameter `subject`, tetapi server meminta `patient`); pasien tanpa ID IHS hanya diberi peringatan. Nama referensi dan nama tenaga medis disalin ke `episodeOfCareTypeName` dan `medicalPersonelName`.
  - Validasi: kunjungan milik pasien dan belum menjadi dasar atau anggota EOC lain; diagnosis milik kunjungan dasar; tanggal mulai tidak sebelum tanggal kunjungan dasar (zona waktu pengguna); tanggal mulai dan selesai tidak boleh melewati hari ini; tanggal selesai hanya untuk status `finished` (wajib) atau `cancelled` (aturan SATUSEHAT), tidak sebelum tanggal mulai; `entered-in-error` hanya tersedia pada edit; pada edit, periode baru tetap harus mencakup kunjungan lain yang sudah terikat; ID manual unik.
  - Kelola Kunjungan: menampilkan kunjungan yang terikat (kunjungan dasar tidak dapat dilepas), menambah kunjungan lain milik pasien yang sama dengan tanggal di dalam periode EOC, dan melepas kunjungan. EOC berstatus `cancelled` atau `entered-in-error` tidak dapat menerima kunjungan baru.
  - Kirim ke SATUSEHAT (`/fhir-r4/v1/EpisodeOfCare`): `identifier` (`http://sys-ids.kemkes.go.id/episode-of-care/{Organization ID}`, nilai `episodeOfCareCode`), `status`, `statusHistory` (satu entri status saat ini), `type` (dari referensi), `diagnosis` (Condition kunjungan dasar dengan deskripsi ICD, `rank` 1, tanpa `role`), `patient`, `managingOrganization`, `period`, dan `careManager` (Practitioner). Tanggal `period` dan `statusHistory.period` dikirim sebagai dateTime pukul 00:00 zona waktu pengguna (mis. `2026-12-22T00:00:00+07:00`), karena format `YYYY-MM-DD` pada dokumentasi ditolak SATUSEHAT sebagai tanggal tidak valid. Belum memiliki ID memakai POST, sudah memiliki ID memakai PUT (pada edit dengan checkbox kirim). Modal Kirim menampilkan parameter, resource JSON, dan kelengkapan; tombol kirim nonaktif bila tanggal melewati tanggal UTC saat ini (SATUSEHAT menolak tanggal masa depan) atau tanggal selesai terisi pada status selain `finished`/`cancelled`.
  - Hapus bersifat permanen. Bila sudah memiliki ID, resource diambil (GET), `status` diubah menjadi `entered-in-error` (PUT), lalu data lokal dihapus; bila SATUSEHAT gagal, penghapusan dibatalkan. Kunjungan yang terikat otomatis dilepas.
  - Export Excel memuat seluruh data tanpa filter (pasien, kunjungan dasar, diagnosis, referensi, tenaga medis, status, periode, ID SATUSEHAT, jumlah kunjungan terikat, dan metadata) dalam zona waktu pengguna.
  - Perubahan pada fitur Kunjungan: form kunjungan memiliki isian Episode Of Care (Select2 EOC milik pasien, tanpa status `cancelled`/`entered-in-error`; readonly bila kunjungan adalah dasar sebuah EOC), validasi tanggal kunjungan di dalam periode EOC, kunjungan dasar tidak dapat dihapus maupun berganti pasien, detail kunjungan menampilkan Episode Of Care, dan resource Encounter menyertakan `episodeOfCare` bila EOC sudah memiliki ID.
- Care Plan (Rencana Perawatan): halaman `index.php?Page=CarePlanResume` (`_Page/CarePlanResume`, menu Rekam Medis → Care Plan) mencatat rencana perawatan pasien per kunjungan (`care_plan`). Izin (`feature_category: Care Plan`): `List Care Plan` (halaman), `Detail Care Plan` (detail dan detail SATUSEHAT), `Create Care Plan`, `Update Care Plan` (edit dan kirim), `Delete Care Plan`, `Export Care Plan`. Seluruh form tulis memakai token CSRF (`csrf_care_plan_resume`) dan semua pesan JSON berbahasa Inggris. Rencana dan keputusan K1–K14 tercatat di `.agent/Prompt/CarePlanResume.md`.
  - Tabel (default `CarePlanId` terbaru; teks lebih dari 20 karakter dipotong dengan teks lengkap pada `title`): No, No.RM (klik detail pasien, izin `List Patient`), Nama Pasien, Tgl.Kunjungan (klik detail kunjungan, izin `Detail Encounter`), Nama Nakes, Rencana Perawatan, Tujuan (badge), ID Care Plan (hijau: detail resource SATUSEHAT; kosong: badge Kirim), Status (badge), dan Opsi (dropdown Detail, Edit, Hapus). Filter: jumlah baris, dasar urutan, tipe urutan, tujuan, status, ID Care Plan sudah/belum ada, rentang tanggal kunjungan, dan kata kunci (semua kolom atau No.RM, nama pasien, nama nakes, rencana perawatan, ID Care Plan, kode care plan).
  - Form vertikal: Select2 pasien (alert-success informasi pasien), kunjungan milik pasien (alert-success informasi kunjungan), Select2 tenaga kesehatan yang tidak berstatus dihapus (alert-secondary informasi nakes), judul (wajib, maksimal 255 karakter), Select2 referensi rencana perawatan (opsional), Display/Code/System (terisi dari referensi tetapi tetap dapat diubah; System klik 2x menampilkan pilihan SNOMED CT), tujuan (default `plan`), status (default `active`; `entered-in-error` hanya saat edit), deskripsi (opsional, maksimal 5.000 karakter), dan ID Care Plan manual atau checkbox kirim ke SATUSEHAT (ID dikosongkan dan readonly). Pada edit, pasien dan kunjungan tidak dapat diubah.
  - Validasi: kunjungan milik pasien; Code kategori maksimal 20 karakter (huruf, angka, titik, tanda hubung); System URL http/https; karakter kontrol ditolak dan spasi berlebih dirapikan; ID Care Plan manual unik; satu kunjungan tidak boleh memiliki dua rencana perawatan dengan referensi yang sama (hanya bila referensi dipilih). Tambah membuat `CarePlanCode` otomatis berupa UUID v4 acak dan mencatat `createAt`/`createBy`; edit mencatat `updateAt`/`updateBy` (UTC). Nama referensi disalin ke `CarePlanCategoryName`.
  - Kirim ke SATUSEHAT (`/fhir-r4/v1/CarePlan`): `identifier` (`http://sys-ids.kemkes.go.id/careplan/{Organization ID}`, nilai `CarePlanCode`), `status`, `intent`, `category` (SNOMED CT dari Display/Code/System), `title`, `description` (bila diisi), `subject` (IHS pasien), `encounter` (ID Encounter), `created` (`createAt` dalam UTC), dan `author` (ID Practitioner). Modal Kirim menampilkan parameter dan alert-success bila lengkap, atau alert-danger berisi kekurangan (IHS pasien, ID Encounter, ID Practitioner, kategori lengkap, organisasi aktif; data `entered-in-error` tanpa ID tidak dikirim). Tambah memakai POST; edit dengan checkbox dicentang memakai PUT bila ID sudah ada atau POST bila belum. Bila data belum lengkap atau pengiriman gagal, data lokal tetap tersimpan dan kekurangan/respons SATUSEHAT ditampilkan.
  - Detail menampilkan informasi pasien, kunjungan, tenaga kesehatan, referensi, rencana perawatan (kode, judul, tujuan, status, deskripsi, ID Care Plan), dan metadata. Detail Care Plan (SATUSEHAT) menampilkan ringkasan resource dan respons mentah. Hapus bersifat permanen dengan preview detail dan konfirmasi; bila sudah memiliki ID, resource diambil (GET), `status` diubah menjadi `entered-in-error` (PUT), lalu data lokal dihapus; bila SATUSEHAT gagal, penghapusan dibatalkan.
  - Export Excel memuat seluruh data tanpa filter (kode dan ID care plan, pasien, kunjungan, tenaga kesehatan, judul, kategori, tujuan, status, deskripsi, dan metadata) dalam zona waktu pengguna.
- Clinical Impression (Evaluasi Klinis): halaman `index.php?Page=ClinicalImpressionResume` (`_Page/ClinicalImpressionResume`, menu Rekam Medis → Clinical Impression) mencatat penilaian klinis pasien per kunjungan (`clinical_impression`) beserta investigasinya (`clinical_impression_investigation`). Izin (`feature_category: Clinical Impression Resume`): `List` (halaman), `Detail` (detail dan detail SATUSEHAT), `Tambah`, `Edit` (edit dan kirim), `Hapus`, `Export Clinical Impression Resume`. Detail pasien memakai izin `List Patient` dan detail kunjungan `Detail Encounter`. Seluruh form tulis memakai token CSRF (`csrf_clinical_impression_resume`) dan semua pesan JSON berbahasa Inggris. Rencana dan keputusan K1–K13 tercatat di `.agent/Prompt/ClinicalImpressionResume.md`.
  - Tabel (default ID terbaru; teks lebih dari 20 karakter dipotong dengan teks lengkap pada `title`): No, No.RM (klik detail pasien), Nama Pasien, Tgl.Kunjungan (klik detail kunjungan), Nama Nakes, Evaluasi Klinis, ID Clinical Impression (hijau: detail resource SATUSEHAT; kosong: badge Kirim), Status (badge), dan Opsi (dropdown Detail, Edit, Hapus). Filter: jumlah baris, dasar urutan, tipe urutan, status, ID sudah/belum ada, rentang tanggal kunjungan, dan kata kunci (semua kolom atau No.RM, nama pasien, nama nakes, evaluasi klinis, ID Clinical Impression, kode clinical impression).
  - Form vertikal: Select2 pasien dan kunjungan milik pasien (alert-success informasi), Select2 tenaga kesehatan yang tidak berstatus dihapus (alert-secondary informasi), Select2 referensi clinical impression (opsional), Nama/Code/Display/System kategori (opsional, terisi dari referensi tetapi tetap dapat diubah; System default SNOMED CT), Prognosis (pilihan tetap tanpa tabel: Baik `170968001` Prognosis good, Cenderung Baik `65872000` Fair prognosis, Cenderung Tidak Baik `67334001` Guarded prognosis, Tidak Baik `170969009` Prognosis bad; system `http://snomed.info/sct`), tanggal dan jam assesment (zona waktu pengguna, disimpan UTC), daftar investigasi, status (default `completed`; `entered-in-error` hanya saat edit), summary (wajib, maksimal 5.000 karakter), dan ID Clinical Impression manual atau checkbox kirim ke SATUSEHAT. Pada edit, pasien dan kunjungan tidak dapat diubah.
  - Investigasi (baris dinamis, maksimal 50): tipe Observation, Condition, Procedure, atau AllergyIntolerance dipilih lewat Select2 dari `observation_result`, `diagnosis`, `procedure_encounter`, dan `allergy` milik pasien + kunjungan yang sama dan sudah memiliki ID SATUSEHAT; Keterangan terisi dari label data dan tetap dapat diubah. DiagnosticReport diisi manual (ID resource dan keterangan) karena fiturnya belum ada. Yang disimpan adalah ID SATUSEHAT resource. Baris investigasi dikosongkan saat pasien atau kunjungan diganti.
  - Validasi: kunjungan milik pasien; waktu assesment tidak sebelum pendaftaran kunjungan, tidak di masa depan, dan tidak sebelum 03 Juni 2014; Code kategori (huruf, angka, titik, tanda hubung) dan System URL http/https maksimal 255 karakter; prognosis harus dari daftar tetap (display dan system diambil dari daftar); investigasi harus ada pada pasien + kunjungan, tidak boleh ganda, dan keterangan wajib; karakter kontrol ditolak dan spasi berlebih dirapikan (summary mempertahankan baris baru); ID manual unik. Duplikat: pasien + kunjungan + tenaga kesehatan + referensi yang sama (tanpa referensi: Code kategori yang sama). Tambah membuat `ClinicalImpressionCode` berupa UUID v4 acak; data dan investigasi disimpan dalam satu transaksi.
  - Kirim ke SATUSEHAT (`/fhir-r4/v1/ClinicalImpression`, POST; PUT bila sudah punya ID saat edit): `identifier` (`http://sys-ids.kemkes.go.id/clinicalimpression/{Organization ID}`, nilai `ClinicalImpressionCode`), `status`, `code` (bila kategori lengkap), `subject`, `encounter` (display "Kunjungan {nama} tanggal {d/m/Y}"), `effectiveDateTime` (waktu assesment), `date` (waktu dibuat), `assessor`, `problem` (Condition dan AllergyIntolerance), `investigation` (Observation dan DiagnosticReport, dikelompokkan per keterangan sebagai `code.text`), `summary`, `finding` (Condition dengan kode ICD-10 dari `diagnosis` bila ada), `supportingInfo` (Procedure), dan `prognosisCodeableConcept`. Syarat kirim: ID IHS pasien, ID Encounter, ID Practitioner, prognosis, minimal satu investigasi Observation/DiagnosticReport, kategori lengkap atau kosong semua, dan kredensial aktif dengan Organization ID. Badge Kirim membuka modal berisi tabel parameter, JSON resource, penjelasan penempatan investigasi, dan hasil pemeriksaan kelengkapan; tombol Kirim hanya aktif bila lengkap. Bila kirim dari form tambah/edit gagal atau belum lengkap, data lokal tetap tersimpan dan kekurangan atau respons SATUSEHAT ditampilkan.
  - Detail menampilkan pasien, kunjungan, tenaga kesehatan, referensi, clinical impression (kode, waktu assesment, status, prognosis, summary, ID), list group investigasi (dengan label data sumber atau peringatan bila data sumber sudah tidak ditemukan), dan metadata. Detail Clinical Impression (SATUSEHAT) menampilkan ringkasan resource dan respons mentah. Hapus bersifat permanen dengan preview detail; bila sudah memiliki ID, resource diambil (GET), `status` diubah menjadi `entered-in-error` (PUT), lalu data lokal dan investigasinya dihapus; bila SATUSEHAT gagal, penghapusan dibatalkan.
  - Export Excel memuat seluruh data tanpa filter (kode dan ID, pasien, kunjungan, tenaga kesehatan, kategori, waktu assesment, status, prognosis, summary, investigasi `tipe/ID - keterangan` per baris, dan metadata) dalam zona waktu pengguna.
- Medication Statement (Riwayat Penggunaan Obat): halaman `index.php?Page=MedicationStatementResume` (`_Page/MedicationStatementResume`, menu Rekam Medis → Medication Statement) mencatat pengakuan riwayat penggunaan obat oleh pasien per kunjungan (`medication_statement`). Izin (`feature_category: Medication Statement`): `List` (halaman), `Detail` (detail dan detail SATUSEHAT), `Tambah`, `Edit` (edit dan kirim), `Hapus`, `Export Medication Statement`. Pencarian KFA memakai izin Tambah/Edit fitur ini. Detail pasien memakai izin `List Patient` dan detail kunjungan `Detail Encounter`. Seluruh form tulis memakai token CSRF (`csrf_medication_statement_resume`) dan semua pesan JSON berbahasa Inggris. Rencana dan keputusan K1–K13 tercatat di `.agent/Prompt/MedicationStatementResume.md`.
  - Tabel (default ID terbaru; teks lebih dari 20 karakter dipotong dengan teks lengkap pada `title`): No, No.RM (klik detail pasien), Nama Pasien, Tgl.Kunjungan (klik detail kunjungan), Practitioner, Obat (`KfaObatDisplay`), ID Med Statement (hijau: detail resource SATUSEHAT; kosong: badge Kirim), Status (badge), dan Opsi (dropdown Detail, Edit, Hapus). Filter: jumlah baris, dasar urutan, tipe urutan, status, kategori, ID sudah/belum ada, rentang tanggal kunjungan, dan kata kunci (semua kolom atau No.RM, nama pasien, practitioner, obat, ID Med Statement, kode medication statement).
  - Form vertikal: Select2 pasien (alert-success informasi) dan kunjungan milik pasien (alert-success informasi), Select2 tenaga kesehatan yang tidak berstatus dihapus (alert-success informasi), Select2 pencarian produk farmasi KFA ke SATUSEHAT (`/kfa-v2/products/all`, minimal 3 huruf, 10 data per halaman) yang mengisi Kode, Display, dan System KFA (tetap dapat diubah; System default `http://sys-ids.kemkes.go.id/kfa`), Kategori (pilihan tetap tanpa tabel: Rawat Inap `inpatient`, Rawat Jalan `outpatient`, Penggunaan Obat di Rumah / Komunitas `community`, Obat Berdasarkan Pernyataan Pasien `patientspecified`; system `http://terminology.hl7.org/CodeSystem/medication-statement-category`; alert-success nama/display/code/system), tanggal mulai dan selesai (opsional), tanggal dan jam pernyataan (`dateAsserted`, zona waktu pengguna, disimpan UTC), dosis (wajib), keterangan, status (default `active`; `entered-in-error` hanya saat edit), dan ID Medication Statement manual atau checkbox kirim ke SATUSEHAT. Pada edit, pasien dan kunjungan readonly.
  - Validasi: kunjungan milik pasien; KFA boleh kosong saat simpan, tetapi bila Kode diisi hanya angka dan Display wajib, System URL http/https; tanggal mulai tidak boleh melebihi tanggal selesai dan tanggal selesai hanya bila tanggal mulai diisi; semua tanggal tidak sebelum 03 Juni 2014; waktu pernyataan tidak di masa depan; karakter kontrol ditolak; ID manual unik. Duplikat: pasien + kunjungan + Kode KFA yang sama (tanpa Kode KFA: Display KFA yang sama, tanpa membedakan huruf besar/kecil). Tambah membuat `MedicationStatementCode` berupa UUID v4 acak.
  - Kirim ke SATUSEHAT (`/fhir-r4/v1/MedicationStatement`, POST; PUT bila sudah punya ID saat edit), mengikuti contoh payload pengguna tanpa `identifier`: `status`, `category`, `medicationCodeableConcept` (KFA), `subject`, `dosage[0].text`, `effectivePeriod` (bila tanggal mulai terisi; `end` bila tanggal selesai terisi; dikirim sebagai dateTime pukul 00:00 zona waktu pengguna, misalnya `2026-12-21T00:00:00+07:00`, karena SATUSEHAT menolak format tanggal saja), `dateAsserted`, `informationSource` (Patient untuk kategori `patientspecified`, selain itu Practitioner), `context` (Encounter), dan `note` (bila keterangan terisi). Syarat kirim: ID IHS pasien, ID Encounter, ID Practitioner (kecuali kategori `patientspecified`), Kode/Display/System KFA lengkap, tanggal mulai/selesai tidak di masa depan (SATUSEHAT menolaknya, walau boleh disimpan lokal), dan kredensial aktif dengan Organization ID. Badge Kirim membuka modal berisi tabel parameter, JSON resource, dan hasil pemeriksaan kelengkapan; tombol Kirim hanya aktif bila lengkap. Bila kirim dari form tambah/edit gagal atau belum lengkap, data lokal tetap tersimpan dan kekurangan atau respons SATUSEHAT ditampilkan.
  - Detail menampilkan pasien, kunjungan, tenaga kesehatan, kategori, KFA, medication statement (kode, status, tanggal mulai/selesai, dosis, keterangan, tanggal pernyataan, ID), dan metadata. Detail Medication Statement (SATUSEHAT) menampilkan ringkasan resource dan respons mentah. Hapus bersifat permanen dengan preview detail dan konfirmasi dalam alert-warning; bila sudah memiliki ID, resource diambil (GET), `status` diubah menjadi `entered-in-error` (PUT), lalu data lokal dihapus; bila SATUSEHAT gagal, penghapusan dibatalkan.
  - Export Excel memuat seluruh data tanpa filter (kode dan ID, pasien, kunjungan, tenaga kesehatan, kategori, KFA, tanggal mulai/selesai/pernyataan, dosis, keterangan, status, dan metadata) dalam zona waktu pengguna.
- Questionnaire Response (Jawaban Kuesioner): halaman `index.php?Page=QuestionnaireResponseResume` (`_Page/QuestionnaireResponseResume`, menu Rekam Medis → Questionnaire Response) mencatat jawaban kuesioner pasien per kunjungan (`questionnaire_response`) beserta nilai jawabannya (`questionnaire_response_answer`). Izin (`feature_category: Questionnaire Response`): `List` (halaman), `Detail` (detail dan detail SATUSEHAT), `Tambah`, `Edit` (edit dan kirim), `Hapus`, `Export Questionnaire Response`. Detail pasien memakai izin `List Patient` dan detail kunjungan `Detail Encounter`. Seluruh form tulis memakai token CSRF (`csrf_questionnaire_response_resume`) dan semua pesan JSON berbahasa Inggris.
  - Tabel (default ID terbaru; teks lebih dari 20 karakter dipotong): No, No.RM (klik detail pasien), Nama Pasien, Tgl.Kunjungan (klik detail kunjungan), Kuesioner (dengan badge sumber), Sumber Jawaban, Practitioner, ID Questionnaire Response (hijau: detail resource SATUSEHAT; kosong: badge Kirim; kuesioner Internal: badge Lokal), Status, dan Opsi (Detail, Edit, Hapus). Filter: jumlah baris, dasar dan tipe urutan, status, kuesioner, sumber kuesioner, ID sudah/belum ada, rentang tanggal pengisian, dan kata kunci.
  - Form vertikal: Select2 pasien dan kunjungan milik pasien, Select2 kuesioner Aktif (Internal ditampilkan lebih dulu, lalu Kemenkes), Select2 tenaga kesehatan (opsional; dikirim sebagai `author`), Sumber Jawaban (default Pasien; Tenaga Kesehatan mewajibkan tenaga kesehatan; Keluarga/Pendamping hanya disimpan lokal), tanggal dan jam pengisian (zona waktu pengguna, disimpan UTC, tidak boleh di masa depan), status (Selesai, Sedang Diisi, Dihentikan; Diubah dan Salah Input hanya saat edit), catatan lokal, dan jawaban. Setiap informasi terpilih tampil dalam alert-success. Pada edit, pasien, kunjungan, dan kuesioner readonly.
  - Jawaban dibentuk otomatis dari pohon pertanyaan kuesioner sesuai tipe: Ya/Tidak, angka (koma atau titik desimal), tanggal, tanggal-jam, jam, teks, URL, referensi (`Resource/ID`), kuantitas dengan satuan, serta pilihan (radio; checkbox bila berulang). `open-choice` menyediakan isian jawaban lain yang disimpan sebagai teks. Pertanyaan berulang dapat ditambah isiannya. Pertanyaan wajib harus dijawab bila status Selesai atau Diubah; status Sedang Diisi boleh belum lengkap. Satu kuesioner hanya dapat diisi sekali per pasien dan kunjungan.
  - Kirim ke SATUSEHAT (`/fhir-r4/v1/QuestionnaireResponse`, POST; PUT bila sudah punya ID saat edit) hanya untuk kuesioner Kemenkes; kuesioner Internal hanya disimpan lokal. Resource memuat `questionnaire` (URL kanonik), `status`, `subject`, `encounter`, `authored`, `author` (bila tenaga kesehatan dipilih), `source` (Pasien atau Tenaga Kesehatan), dan `item` bertingkat per linkId. Data yang sudah terkirim dan disimpan ulang dengan status Selesai berubah menjadi Diubah (`amended`). Badge Kirim membuka modal berisi parameter yang akan dikirim dan pemeriksaan kelengkapan (ID IHS pasien, ID Encounter, ID Practitioner, URL kuesioner, jawaban wajib, kredensial aktif); tombol Kirim hanya aktif bila data lengkap. Data lokal tetap tersimpan bila pengiriman gagal, dan respons SATUSEHAT ditampilkan utuh.
  - Detail menampilkan pasien, kunjungan, tenaga kesehatan, kuesioner, pengisian, pohon jawaban, dan metadata. Hapus bersifat permanen (jawaban ikut terhapus); bila sudah memiliki ID, resource diambil (GET), `status` diubah menjadi `entered-in-error` (PUT), lalu data lokal dihapus; bila SATUSEHAT gagal, penghapusan dibatalkan.
  - Export Excel memuat seluruh data tanpa filter dalam 2 sheet: Response (satu baris per pengisian) dan Jawaban (satu baris per jawaban, dihubungkan melalui Kode Pengisian).

## General Settings

- Pengaturan umum menyediakan filter, paging, detail, tambah, edit, dan hapus data pada tabel `setting`.
- Dialog hapus menampilkan detail konfigurasi yang akan dihapus, tanpa memuat berkas logo.
- Data mencakup environment, base URL, profil fasilitas kesehatan, dua logo, dan status aktif. Mengaktifkan satu data akan menonaktifkan data aktif lainnya.
- Logo horizontal pada menu memakai `Storage/Img/logo/Default-Landscape.png` bila nilai `logo_horizontal` kosong atau file yang dirujuk tidak ditemukan.
- Logo fasilitas pada kartu sambutan Dashboard memakai `logo_square`; jika nilainya kosong atau file tidak ditemukan, Dashboard memakai `Storage/Img/logo/Default.png`.
- Logo persegi dan horizontal dapat dipilih atau diseret ke area dropzone, lalu disimpan di `Storage/Img/logo` dengan nama acak. Format yang diterima JPG, PNG, GIF, BMP, WEBP, dan SVG dengan ukuran maksimal 2 MB per file.
- Email Gateway mengelola koneksi pengiriman email melalui provider gateway pada tabel `setting_email_gateway`, dengan filter, paging, detail, tambah, edit, hapus, dan tombol kirim email uji.
- Field provider menerima hostname SMTP seperti `smtp.hostinger.com`; nilainya tidak harus berupa URL lengkap.
- Hanya satu data email gateway yang aktif; mengaktifkan data akan menonaktifkan data aktif lainnya.
- Password gateway disimpan di database dan tidak ditampilkan kembali pada halaman. Formulir edit hanya menerima password baru bila diisi.
- Tombol kirim email uji memakai parameter data yang dipilih dan menampilkan hasil respons provider.

## Pengaturan dan Login Google

- Pengaturan Google API mengelola satu konfigurasi aktif pada tabel `setting_google`. Client Secret disimpan di server dan tidak dikirim kembali ke browser saat membaca detail.
- Pada Google Cloud Console, buat OAuth Client ID bertipe Web Application dan daftarkan Redirect URI yang ditampilkan pada form pengaturan. Bentuknya `{APP_URL}/_Page/GoogleApi/GoogleLoginCallback.php`; alamat tersebut harus sama persis dengan `APP_URL` aplikasi.
- Tombol “Masuk dengan Google” memakai Authorization Code flow dengan pemeriksaan `state`, `nonce`, PKCE, signature dan klaim ID token. Login hanya tersedia untuk satu akun lokal aktif dengan email terverifikasi yang sama; akun tidak dibuat otomatis.
- Untuk lingkungan publik, `APP_URL` harus memakai HTTPS. HTTP dibolehkan hanya untuk `localhost` saat pengembangan.

## Kode Fitur

- Halaman Kode Fitur mengelola kolom `feature_name`, `feature_category`, dan `feature_description` pada tabel runtime `service_feature`, dengan filter, sorting, paging, detail, tambah, edit metadata, dan hapus terjaga. Urutan bawaan menampilkan ID terbaru lebih dahulu. Isian Kategori pada form tambah dan edit berupa Select2 (`_Page/Features/Select2Category.php`) yang menampilkan kategori sesuai kata kunci, 10 data per halaman dengan infinite scroll, dibaca ulang dari database setiap kali dibuka, dan tetap menerima kategori baru yang diketik manual (maksimal 255 karakter).
- `feature_name` adalah kunci izin dan tidak dapat diubah. Hapus diblokir selama kode masih dirujuk oleh `account_level_reference` atau `account_permission`.
- Form filter, tambah, dan edit tersusun vertikal. Tombol Reset memakai garis luar orange.
- Perubahan melalui halaman runtime tidak menyinkronkan `DB/service_feature.json`. Tidak ada perubahan schema atau dependensi baru.
- Halaman memerlukan izin `List Kode Fitur`. Tombol tambah, aksi detail/edit/hapus, serta endpoint server masing-masing memeriksa `Create Kode Fitur`, `Detail Kode Fitur`, `Update Kode Fitur`, dan `Delete Kode Fitur`.

## Pengaturan Kredensial SATUSEHAT

- Mengelola kredensial koneksi SATUSEHAT melalui filter, paging, detail, tambah, edit, dan hapus.
- Hanya satu kredensial dapat berstatus aktif; saat kredensial diaktifkan, kredensial aktif lainnya otomatis dinonaktifkan.
- Uji koneksi memverifikasi endpoint OAuth melalui HTTPS dengan validasi sertifikat TLS. Token uji tidak disimpan dan nilai client secret maupun token tidak ditampilkan di antarmuka.
- Nilai rahasia disimpan di database dan tidak dikirim kembali saat membaca detail; saat edit, kolom rahasia boleh dikosongkan untuk mempertahankan nilai sebelumnya.

## Storage

Media penyimpanan untuk berbagai file.

- Dokumen: penyimpanan file dokumen medis.
- Image: penyimpanan gambar medis.
- DICOM: penyimpanan berkas DICOM untuk citra medis.

## Proxy

Proxy digunakan agar file tidak diakses secara langsung dari folder storage.

- Image Proxy: mengakses gambar melalui endpoint terkontrol.
- Document Proxy: mengakses dokumen melalui endpoint terkontrol.

## Security

- API Key Validation: memastikan request datang dari aplikasi yang terdaftar.
- Token Authentication: memeriksa token aktif untuk setiap panggilan API.
- CORS: seluruh service API menggunakan `_Config/Cors.php` melalui `_Config/Helper.php`. Atur origin yang diizinkan pada `CORS_ALLOWED_ORIGINS` di `.env`; preflight `OPTIONS` dan header CORS dikelola secara terpusat.
- Rate Limiter: membatasi jumlah request per interval waktu untuk mencegah penyalahgunaan.
- Installation Wizard: menyiapkan `.env` dan skema database melalui modal terpisah dari pembuatan akun administrator.
- `index.php` mengarahkan pengguna ke `install.php` sebelum koneksi database jika `.env` tidak ada, kosong, atau nilai konfigurasi wajib belum diisi. `DB_PASSWORD` boleh kosong untuk database lokal tanpa password, dan `CORS_ALLOWED_ORIGINS` boleh kosong jika tidak ada origin browser yang perlu diizinkan.
- Bootstrap `index.php` memuat `_Config/Helper.php` satu kali meskipun helper juga dipakai oleh pemeriksaan konfigurasi installer.
- API Key Setup pada `index.php`: formulir penambahan kredensial `api_key` awal yang hanya aktif ketika `.env` lengkap dan tabel `api_key` masih kosong (maksimal 1 kali dari halaman awal), dengan proteksi CSRF, hashing `client_key`, dan pencatatan waktu UTC; tidak memerlukan akun administrator.
- Halaman utama menampilkan dokumentasi lokal dari `README.md`.
- Dashboard `index.php` memeriksa konfigurasi `.env` dan kesiapan database, menampilkan alert pada section API Key dan Account sampai database siap, lalu menyediakan pengaturan database melalui modal dengan indikator proses, pesan error, dan SweetAlert sukses yang memuat ulang halaman saat ditutup. Dashboard juga menyediakan status `APP_ENV`, navigasi section dengan outline pada section aktif, pembuatan akun administrator dan API Key pada section terpisah, tautan Postman, serta README dalam mode preview dan Markdown; gaya dan interaksi halaman dimuat dari `assets/css/style.css` dan `assets/js/main.js`.
- Helper Validation: sanitasi input dan validasi data request.
- Permission Access: memastikan akun hanya mengakses fitur yang diizinkan.
- Pengelolaan API Key memerlukan izin fitur `Create Credential`, `List Credential`, `Update Credential`, atau `Delete Credential` sesuai endpoint, berdasarkan data `account_permission`.

## Available API Endpoints

Beberapa endpoint API yang tersedia di folder `_API`:

- `_API/Token/get_token.php`: mendapatkan token akses dari `client_id` dan `client_key`.
- `_API/ApiKey/CreateApiKey.php`: membuat API Key baru.
- `_API/ApiKey/ListApiKey.php`: menampilkan daftar API Key.
- `_API/ApiKey/UpdateApiKey.php`: memperbarui API Key.
- `_API/ApiKey/DeleteApiKey.php`: menghapus API Key.
- `_API/Account/Login.php`: login user.
- `_API/Account/Logout.php`: logout user.
- `_API/Account/CreateAccount.php`: membuat akun baru.
- `_API/Account/UpdateAccount.php`: memperbarui data akun.
- `_API/Account/UpdateAccountPassword.php`: mengubah password akun.
- `_API/Account/UpdateAccountPermission.php`: mengelola hak akses akun.
- `_API/Account/UpdateAccountPhoto.php`: memperbarui foto akun.
- `_API/Account/DeleteFotoAccount.php`: menghapus foto akun berdasarkan `accountId`, memerlukan izin fitur `Delete Foto Account`.
- `_API/Account/DetailAccount.php`: menampilkan detail akun.
- `_API/Profile/DetailProfile.php`: menampilkan detail profile akun sesuai sesi `account_token`.
- `_API/Profile/UpdateProfile.php`: memperbarui nama, telepon, dan email profile akun sesuai sesi `account_token` tanpa validasi izin fitur.
- `_API/Profile/UpdatePassword.php`: mengubah password akun sendiri sesuai sesi `account_token` setelah mencocokkan `password_1` dan `password_2` (5–20 karakter alfanumerik), tanpa validasi izin fitur.
- `_API/Profile/UpdateFoto.php`: memperbarui foto profile akun sendiri dari data URI base64 pada field `photo`, dengan `accountId` dari sesi `account_token` tanpa validasi izin fitur.
- `_API/Account/ListAccount.php`: daftar akun.
- `_API/Account/ListAccountLevel.php`: menampilkan level akun.
- `_API/Account/ListServiceFeature.php`: menampilkan fitur layanan.
- `_API/AccountLevel/CreateAccountLevel.php`: menambahkan level akun baru dengan izin fitur `Create Account Level`.
- `_API/AccountLevel/DetailAccountLevel.php`: menampilkan detail level akun beserta daftar fitur referensi berdasarkan parameter `id_account_level`.
- `_API/AccountLevel/UpdateAccountLevel.php`: memperbarui nama dan deskripsi level akun menggunakan parameter `id_account_level` dengan izin fitur `Update Account Level`.
- `_API/AccountLevel/UpdateAccountLevelReference.php`: mengganti daftar fitur pada `account_level_reference` untuk `id_account_level` dengan izin fitur `Update Account Level Reference`; body JSON harus memuat minimal satu `id_service_feature`.
- `_API/AccountLevel/DeleteAccountLevel.php`: menghapus level akun berdasarkan `id_account_level` dengan izin fitur `Delete Account Level` dan mencegah penghapusan level milik akun peminta.
- `_API/Reference/BodySite/bodysite.php`: referensi body site.
- `_API/Reference/BodySite/CreateBodySite.php`: menambahkan body site baru dengan validasi nama unik.
- `_API/Reference/BodySite/UpdateBodySite.php`: memperbarui body site berdasarkan `id_body_site` dengan validasi nama unik.
- `_API/Reference/BodySite/DeleteBodySite.php`: menghapus body site berdasarkan `id_body_site`.
- `_API/Reference/Procedure/ProcedureReference.php`: menampilkan daftar referensi tindakan dengan paginasi, sorting, dan pencarian.
- `_API/Reference/Procedure/CreateProcedureReference.php`: menambahkan referensi tindakan baru dengan validasi kode unik.
- `_API/Reference/Procedure/UpdateProcedureReference.php`: memperbarui referensi tindakan berdasarkan `procedureReferenceId` dengan validasi kode unik.
- `_API/Reference/Procedure/DeleteProcedureReference.php`: menghapus referensi tindakan berdasarkan `procedureReferenceId`.
- `_API/Reference/Procedure/ProsesExport.php`: Mengekspor data referensi tindakan ke file Excel (`.xlsx`) menggunakan PhpSpreadsheet.
- `_API/Reference/ICD/icd.php`: referensi ICD.
- `_API/Reference/ICD/CreateIcd.php`: menambahkan data ICD baru dengan validasi kode unik.
- `_API/Reference/ICD/UpdateIcd.php`: memperbarui data ICD berdasarkan `id_icd` dengan validasi kode unik.
- `_API/Reference/ICD/DeleteIcd.php`: menghapus data ICD berdasarkan `id_icd`.
- `_API/Reference/Region/Province.php`: referensi provinsi.
- `_API/Reference/Region/Province/CreateProvince.php`: menambahkan provinsi dengan validasi nama dan kode BPS unik.
- `_API/Reference/Region/Province/UpdateProvince.php`: memperbarui provinsi berdasarkan `provinceId` dengan validasi nama dan kode BPS unik.
- `_API/Reference/Region/Province/DeleteProvince.php`: menghapus provinsi berdasarkan `provinceId`.
- `_API/Reference/Observation/AgeGroup/AgeGroup.php`: menampilkan daftar age group pada `observation_reference_age` berdasarkan `observationReferenceId`.
- `_API/Reference/Region/City.php`: referensi kabupaten/kota.
- `_API/Reference/Region/District.php`: referensi kecamatan.
- `_API/Reference/Region/Vilage.php`: referensi desa.
- `_API/ExportRegion.php`: export seluruh data wilayah (provinsi, kabupaten/kota, kecamatan, desa) ke file Excel (`.xlsx`) dengan validasi token.
- `_API/Patient/`: folder untuk endpoint pasien (belum ada file saat ini).

Setiap endpoint dapat digunakan untuk mengakses data referensi dan manajemen API secara terpusat, sehingga memudahkan integrasi antara SIMRS dan layanan eksternal.

---

# Spesifikasi Sistem

## Server

| Komponen | Versi |
|----------|--------|
| PHP | 8.5 |
| Apache | 2.4.62.1 |
| MySQL | 8.4.7 |
| Composer | 2.10.3 |

## Bahasa

- PHP 8.5
- SQL
- JSON
- REST API

---

# Struktur Project

```
rzf-medis-integrator
|   .gitignore
|   index.php
|   LICENSE
|   README-structure.txt
|   README.md
|   struktur.txt
|   
+---DB
|       schema.sql
|       
+---Storage
|   +---DICOM
|   +---Doc
|   \---Img
|       +---Account
|       |       24a166d3a8eeed3b46167f93624ca83a.png
|       |       64ffa523717340c164e75f3f74302f.png
|       |       e7dff11a659df09176d5b15f282ea193.png
|       |       f0b31cf59510443af5f6b75bbc7baec2.png
|       |       
|       \---Patient
+---_API
|   +---Account
|   |       CreateAccount.php
|   |       DeleteAccount.php
|   |       DetailAccount.php
|   |       ListAccount.php
|   |       ListAccountLevel.php
|   |       ListServiceFeature.php
|   |       Login.php
|   |       Logout.php
|   |       UpdateAccount.php
|   |       UpdateAccountPassword.php
|   |       UpdateAccountPermission.php
|   |       UpdateAccountPhoto.php
|   |       
|   +---ApiKey
|   |       CreateApiKey.php
|   |       DeleteApiKey.php
|   |       ListApiKey.php
|   |       UpdateApiKey.php
|   |       
|   +---Patient
|   +---Reference
|   |   +---BodySite
|   |   |       bodysite.php
|   |   |       
|   |   +---ICD
|   |   |       icd.php
|   |   |       CreateIcd.php
|   |   |       UpdateIcd.php
|   |   |       DeleteIcd.php
|   |   |       
|   |   \---Region
|   |           City.php
|   |           District.php
|   |           Province.php
|   |           Vilage.php
|   |           ExportRegion.php
|   |           ImportRegion.php
|   |           
|   +---Satusehat
|   |       CreateCredential.php
|   |       CredentialStatus.php
|   |       DeleteCredential.php
|   |       DetailCredential.php
|   |       ListCredential.php
|   |       UpdateCredential.php
|   |       
|   \---Token
|           get_token.php
|           
+---_Config
|       Connection.php
|       Environment.php
|       Helper.php
|       Installer.php
|       RateLimiter.php
|       
\---_Proxy
    +---DocumentProxy
    \---ImageProxy
            AccountImage.php
```

---
# Database
`DB/schema.sql` berisi struktur database dasar untuk instalasi baru. Installation Wizard membuat database sesuai `DB_NAME`, lalu mengimpor skema hanya ketika database kosong. Wizard tidak menghapus atau menimpa tabel yang sudah ada.


| No | Tabel                       | Structure  | Default Data   |
|----|-----------------------------|-----------:|----------------|
| 1  |  account                    | Ya         | Akun administrator awal |
| 2  |  account_level              | Ya         | Level Admin |
| 3  |  account_level_reference    | Ya         | Semua fitur standar untuk level Admin |
| 4  |  account_permission         | Ya         | Semua fitur standar untuk akun administrator |
| 5  |  service_feature            | Ya         | Daftar dari `DB/service_feature.json` |

### Tabel Questionnaire (tanpa data awal)
Struktur untuk kuesioner dan pengisiannya (resource SATUSEHAT `QuestionnaireResponse`). Desain lengkap ada di `.agent/Prompt/QuestionnaireDbDesign.md`.

| Tabel | Isi | Relasi utama |
|---|---|---|
| `questionnaire` | Master kuesioner. `questionnaireSource` = `Kemenkes` (wajib URL kanonik) atau `Internal` (URL NULL, jawabannya hanya lokal) | `CreateBy`/`UpdateBy` → `account` (SET NULL) |
| `questionnaire_item` | Pertanyaan bertingkat (`parent_item_id`); `linkId` unik per kuesioner | → `questionnaire` (CASCADE), → induk sendiri (CASCADE) |
| `questionnaire_item_option` | Pilihan jawaban (`choice` / `open-choice`) | → `questionnaire_item` (CASCADE) |
| `questionnaire_response` | Satu pengisian; satu kuesioner hanya sekali per pasien + kunjungan; `sourceType` default `Patient` | → `questionnaire` (RESTRICT), `patient`/`encounter` (CASCADE), `medical_personel`/`account` (SET NULL) |
| `questionnaire_response_answer` | Satu baris per nilai jawaban, kolom per tipe `value[x]` | → `questionnaire_response` (CASCADE), → `questionnaire_item` (RESTRICT) |

`enableWhen` dan jawaban lampiran (`valueAttachment`) belum dibuat; direncanakan untuk tahap 2.


# Persyaratan

Sebelum instalasi pastikan telah tersedia:

- PHP 8.5
- Apache Web Server
- MySQL Server 8.4.7
- Composer 2.10.3
- Ekstensi PHP `pdo_mysql`
- php_openssl
- php_curl
- php_json
- php_mbstring
- php_fileinfo
- php_dom
- Hak database untuk membuat database dan tabel saat instalasi

## Dependensi

Dependensi aplikasi yang dikelola Composer:

- `vlucas/phpdotenv`: membaca konfigurasi dari `.env`.
- `erusev/parsedown`: merender dokumentasi Markdown pada halaman utama.
- `phpoffice/phpspreadsheet`: generate dan export file Excel (`.xlsx`) untuk data region dan master tenaga medis.

Dependensi aplikasi yang dikelola NPM (folder `node_modules`):

- `bootstrap`, `bootstrap-icons`, `jquery`, `select2`, `select2-bootstrap-5-theme`, `apexcharts`: tampilan dan interaksi halaman.
- `sweetalert2`: menampilkan notifikasi tautan reset password pada halaman login dan konfirmasi setelah pengaturan database berhasil pada `install.php`.

Dependensi pengembangan dan pemeriksaan kualitas tersedia pada `require-dev` di `composer.json`.

Font dan tema tampilan (tanpa pustaka tambahan):

- Font lokal disimpan di `assets/fonts` dan didaftarkan pada `assets/fonts/fonts.css`, yang dimuat oleh `_partial/Head.php`. Roboto (Google Fonts, lisensi SIL OFL 1.1) disertakan sebagai variable font subset latin dan latin-ext (normal 300–700, italic 400) dan menjadi font utama aplikasi.
- Bagian "9. Tema UI modern" pada `assets/css/main.css` mengatur palet warna global Bootstrap (`--bs-primary` = biru brand, `--bs-success` = hijau brand, `--bs-danger` = merah brand, serta secondary, warning, info, dan dark), tipografi, label form, bayangan card, tombol bergaya material (huruf kapital dan bayangan berwarna; efek tekan tanpa ripple JavaScript), badge "soft" untuk `.badge.text-bg-*`, dan warna checkbox/radio. Tema hanya mengubah warna, bayangan, radius, tipografi, dan jarak, tidak mengubah display, position, z-index, overflow, atau transisi komponen interaktif, sehingga perilaku JavaScript tetap sama.
- Topbar (`.topbar`, `position: sticky`) tetap menempel di atas saat halaman digulir. Tingginya diatur `--topbar-height` (64px desktop, 56px di bawah 992px) dan logo sidebar (`.sidebar-brand`) mengikuti tinggi yang sama agar sejajar; ikon menu 22px, avatar dan tombol notifikasi 34px. `html`, `body`, dan `.main-wrapper` memakai `overflow-x: clip`, bukan `hidden`, karena `hidden` membuat pembungkus menjadi area gulir sendiri dan mematikan efek sticky.

---

# Instalasi

## 1. Clone Repository

```bash
git clone https://github.com/solihulhadi141213/rzf-medis-integrator.git
```

atau download ZIP dari GitHub.

---

## 2. Letakkan pada Web Server

Contoh WAMP

```
C:\wamp64\www\rzf-medis-integrator
```

Contoh XAMPP

```
C:\xampp\htdocs\rzf-medis-integrator
```

---

## 3. Pasang Dependensi Composer

Jalankan dari root project menggunakan Composer 2.10.3.

```bash
composer install
```

Perintah ini memasang Dotenv untuk membaca konfigurasi lokal dan Parsedown untuk menampilkan README pada halaman utama.

Pasang juga dependensi NPM (folder `node_modules` tidak disimpan di repository):

```bash
npm install
```

---

## 4. Jalankan Installation Wizard

Buka alamat project pada browser. Jika konfigurasi belum siap, klik **Start Now** untuk membuka modal pengaturan URL aplikasi, koneksi database, origin CORS, dan batas rate limit.

Wizard menyimpan `.env`, membuat database yang ditentukan pada `DB_NAME`, dan mengimpor `DB/schema.sql` hanya jika database masih kosong. Setelah halaman dimuat ulang, buat API Key awal pada section **API Key**; langkah ini hanya memerlukan `.env` lengkap dan tabel `api_key`, tanpa akun administrator. Setelah itu, buat akun administrator pertama pada section **Account**. Form akun tersusun vertikal dalam satu kolom, dari nama lengkap, nomor kontak, alamat email, password, ulangi password, opsi tampilkan password, hingga tombol simpan akun. Setelah akun administrator tersedia, tombol **Ke Halaman Aplikasi ->** membuka `index.php`. Proses pembuatan akun memuat daftar fitur dari `DB/service_feature.json`, menghubungkan fitur ke level Admin melalui `account_level_reference`, dan memberikan izin fitur tersebut ke akun melalui `account_permission`. Pengguna database harus memiliki izin `CREATE DATABASE`, `CREATE TABLE`, `ALTER`, `SELECT`, dan `INSERT`. Password administrator minimal 12 karakter, dan nomor telepon bersifat opsional (maksimal 15 karakter). Wizard tidak membuat pengaturan profil fasilitas.

Halaman utama `index.php` menampilkan form **API Key** jika `.env` lengkap, tabel `api_key` tersedia, dan belum ada kredensial. Form hanya meminta nama API, deskripsi, dan durasi token dalam jam. Sistem membuat Client ID berawalan `clinet_`, Client Key acak, dan menetapkan status Aktif; Client Key disimpan menggunakan `password_hash`. Pembuatan awal hanya dapat dilakukan satu kali. Simpan Client ID dan Client Key dari modal sukses. Setelah kredensial awal terdaftar, pengelolaan API Key berikutnya dilakukan melalui `POST /_API/ApiKey/CreateApiKey.php`, dan klien dapat meminta token melalui `POST /_API/Token/get_token.php`.

Jika database tujuan sudah berisi tabel, wizard menghentikan proses tanpa menghapus atau menimpa data. Pilih database baru yang kosong. File `.env` berisi kredensial dan tidak boleh dimasukkan ke Git.

## Reset Database Development (`reset.php`)

`reset.php` menghapus database yang ditentukan oleh `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASSWORD` pada `.env`, lalu mengosongkan seluruh nilai konfigurasi di `.env`. Nama variabel, komentar, dan baris kosong tetap dipertahankan. Proses ini menghapus semua tabel dan data pada database tersebut secara permanen.

Reset hanya dapat dijalankan melalui CLI dan hanya jika nilai `APP_ENV` di file `.env` adalah `development`. Menjalankan file melalui browser akan ditolak. Dari root project, jalankan:

```bash
php reset.php
```

Script meminta Anda mengetik nama database persis seperti nilai `DB_NAME` sebelum melanjutkan. Pengguna database harus memiliki izin untuk menghapus database. Setelah reset, nilai `APP_ENV` dan kredensial database juga kosong; jalankan kembali Installation Wizard untuk mengonfigurasi aplikasi dan membuat skema database. Jangan jalankan pada database yang berisi data yang ingin dipertahankan.

Untuk database lama yang masih menggunakan kolom `creatAt`, `creatBy`, atau `datetime_creat`, buat cadangan terlebih dahulu, lalu jalankan migrasi dari root project setelah `.env` tersedia:

```bash
php DB/migrate_legacy_creation_columns.php
```

Nama file endpoint `Creat...` telah diubah menjadi `Create...`; client yang memakai URL lama perlu memperbarui path endpoint.

---

## 5. Konfigurasi Environment dan Rate Limit

`.env.example` mencantumkan variabel environment yang digunakan aplikasi. Installation Wizard membuat `.env` lokal. Jika mengatur rate limit secara manual, gunakan:

```env
RATE_LIMIT_MAX_HIT=5
RATE_LIMIT_WINDOW=60
```

- `RATE_LIMIT_MAX_HIT`: jumlah maksimum request dari satu alamat IP ke endpoint yang sama dalam satu jendela waktu.
- `RATE_LIMIT_WINDOW`: panjang jendela waktu dalam detik. Batas dihitung per interval waktu Unix.

Jika request melewati batas, API mengembalikan HTTP `429` dengan `retry_after`. Nilai wajib berupa bilangan bulat positif. Environment server digunakan lebih dahulu, lalu file `.env` menjadi sumber konfigurasi lokal.

---

## 6. Permission Folder

Pastikan folder berikut dapat ditulis oleh web server.

```
Storage/

Storage/DICOM/

Storage/Doc/

Storage/Img/
```

---

## 7. Jalankan

Buka browser

```
http://localhost/rzf-medis-integrator/
```

Jika instalasi berhasil maka aplikasi siap digunakan.

---

## Zona Waktu, Logging, dan Rate Limit

- Timestamp database disimpan dalam UTC dan koneksi PDO mengatur zona waktu sesi MySQL ke UTC.
- Saat login, client dapat mengirim `local_timezone_user` dengan nama zona waktu PHP yang valid, misalnya `Asia/Jakarta`. Nilainya disimpan bersama token akun. Request datetime tanpa offset dianggap memakai zona waktu pengguna lalu dinormalisasi ke UTC. Datetime response menggunakan format `YYYY-mm-dd HH:ii:ss T` pada zona waktu akun. Jika tidak ada zona waktu valid, aplikasi menggunakan UTC.
- Setiap request API dan proxy yang memuat helper dicatat pada `Logs/DD-MM-YYYY.json` dalam UTC. Catatan memuat request ID, endpoint, method, IP, status HTTP, durasi, dan ringkasan error fatal. Kredensial dan isi request tidak dicatat. Pastikan folder `Logs/` dapat ditulis oleh web server; akses HTTP langsung diblokir.
- Rate limit dihitung per alamat IP, endpoint, dan jendela waktu.

### Log Aktivitas Pengguna (tabel `log`)

- Aktivitas pengguna di halaman aplikasi (`_Page`) dicatat ke tabel `log` melalui helper `LogFeatureActivity()` dan `SaveActivityLog()` di `_Config/Helper.php`.
- Isi log: `accountId` pengguna yang melakukan proses, `logCategory` dari `feature_category`, dan `logDescription` dari `feature_description` milik izin akses (`service_feature.feature_name`) yang melindungi proses. Bila deskripsi kosong, yang dipakai `feature_name`. Waktu `logDatetime` dicatat dalam UTC.
- Yang dicatat hanya proses yang berhasil: tambah, edit, hapus, pulihkan, kirim ke SATUSEHAT, impor/unggah, ekspor, keputusan pengajuan akses, kelola izin akun, dan kirim email uji. Bila data lokal tersimpan tetapi pengiriman ke SATUSEHAT gagal, aktivitas tetap dicatat.
- Yang tidak dicatat: proses yang ditolak (validasi gagal atau tanpa izin), proses baca (tabel, detail, Select2, cek duplikat, generate kode, pencarian), serta proses yang tidak dilindungi izin akses (Profil, Reset Password, Pengajuan Akses, dan ekspor Kunjungan yang saat ini hanya memeriksa login).
- Izin yang belum terdaftar di `service_feature` tidak menghasilkan log. Log akan tercatat otomatis setelah izin tersebut ditambahkan.
- Login (email/password maupun Google) dicatat dengan kategori `Login`, dan logout dengan kategori `Logout`. Logout hanya dicatat bila token sesi valid dan berhasil dihapus.
- Kegagalan menulis log hanya dicatat ke `error_log` dan tidak menggagalkan proses utama.

---

# API Endpoint

## Authentication

```
POST /_API/Account/Login.php
```

---

## Account

```
POST   /_API/Account/CreateAccount.php

GET    /_API/Account/ListAccount.php

GET    /_API/Account/DetailAccount.php

PUT    /_API/Account/UpdateAccount.php

DELETE /_API/Account/DeleteAccount.php
```

---

## API Key

```
POST   /_API/ApiKey/CreateApiKey.php

GET    /_API/ApiKey/ListApiKey.php

PUT    /_API/ApiKey/UpdateApiKey.php

DELETE /_API/ApiKey/DeleteApiKey.php
```

## Procedure

```http
POST   /_API/Reference/Procedure/CreateProcedureReference.php
PUT    /_API/Reference/Procedure/UpdateProcedureReference.php?procedureReferenceId=<id>
DELETE /_API/Reference/Procedure/DeleteProcedureReference.php?procedureReferenceId=<id>
GET    /_API/Reference/Procedure/ProcedureReference.php?limit=10&page=1&order_by=procedureReferenceId&short_by=DESC
```

### Ekspor Data (di halaman Procedure)

```http
GET    _Page/Procedure/ProsesExport.php?OrderBy=<field>&ShortBy=<ASC|DESC>&keyword_by=<field>&keyword=<text>
```
Dari halaman UI: klik dropdown **Export/Import** → **Export**.  
Semua baris data diekspor ke file Excel `.xlsx` tanpa limit. Kolom yang ditampilkan mencakup No, Kategori Pemeriksaan, Kode Kategori, Display Kategori, Sistem Referensi Kategori, Nama Pemeriksaan, Kode Pemeriksaan, Display Pemeriksaan, Sistem Referensi Pemeriksaan, Nama Body Site, Kode Body Site, Display Body Site, Sistem Referensi Body Site, Kode ICD9, Deskripsi ICD9.

### Import Data (di halaman Procedure)

```http
POST   _Page/Procedure/ProsesImport.php
```
Dari halaman UI: klik dropdown **Export/Import** → **Import**.  
- Menampilkan modal dengan petunjuk penggunaan dan template file Excel.
- Format file: `.xlsx` atau `.xls`.
- Drag & drop atau klik untuk memilih file.
- Validasi mandatory, duplikat kode, batas karakter per kolom.
- Jika `bodySiteCode` baru ditemukan, sistem akan auto-insert ke tabel `body_site`.
- Menampilkan tabel hasil proses import per baris (Berhasil/Gagal) dengan notifikasi scroll.

Header yang dibutuhkan (untuk API Export/Import Server-side):
- `token`: API token yang valid dan belum kedaluwarsa.
- `account_token`: Sesi token akun yang valid dan belum kedaluwarsa.
```

Header yang dibutuhkan:
- `token`: API token yang valid dan belum kedaluwarsa.
- `account_token`: Sesi token akun yang valid dan belum kedaluwarsa.

Body untuk `CreateProcedureReference.php` (JSON):
- `procedureCategoryName` (wajib): Kategori tindakan.
- `procedureCategoryCode`: Kode kategori.
- `procedureCategoryDipsplay`: Display kategori.
- `procedureCategorySystem`: Sistem referensi kategori.
- `procedureName` (wajib): Nama tindakan.
- `procedureCode`: Kode tindakan (harus unik).
- `procedureDisplay`: Display tindakan.
- `procedureSystem`: Sistem referensi tindakan.
- `bodySiteName` (wajib): Nama body site.
- `bodySiteCode`: Kode body site.
- `bodySiteDisplay`: Display body site.
- `bodySiteSystem`: Sistem referensi body site.
- `icd9Code`: Kode ICD9.
- `icd9Description`: Deskripsi ICD9.
- `status`: 1 untuk Active, 0 untuk Inactive.

Body untuk `UpdateProcedureReference.php` (JSON, minimal satu field):
- Sama dengan field create di atas.

Query parameter untuk `UpdateProcedureReference.php` dan `DeleteProcedureReference.php`:
- `procedureReferenceId`: ID referensi tindakan yang akan diubah atau dihapus.

--- 

## Episode Of Care Reference (Halaman)

Halaman `index.php?Page=EpisodeOfCare` mengelola referensi episode perawatan (`episode_of_care_reference`).

### Ekspor Data (di halaman Episode Perawatan)

```http
GET    _Page/EpisodeOfCare/ProsesExport.php
```
Dari halaman UI: klik dropdown **Export/Import** → **Export**. Semua baris data diekspor ke file Excel `.xlsx` tanpa limit dengan kolom No, Nama Episode Perawatan, Display Episode Perawatan, Kode Episode Perawatan, dan Sistem Referensi.

### Import Data (di halaman Episode Perawatan)

```http
POST   _Page/EpisodeOfCare/ProsesImport.php
```
Dari halaman UI: klik dropdown **Export/Import** → **Import**.
- Template file Excel: `_Page/EpisodeOfCare/TemplateEpisodeOfCare.xlsx`.
- Format file: `.xlsx` atau `.xls`, maksimal 10 MB, dikirim lewat field `file_episode`.
- Header kolom: No, Kategori Episode Perawatan, Nama Episode Perawatan, Display Episode Perawatan, Kode Episode Perawatan, Sistem Referensi.
- Validasi: mandatory setiap kolom, duplikat `EpisodeOfCareReferenceCode` antar baris maupun terhadap database, panjang kolom maksimal 255 karakter, dan `EpisodeOfCareReferenceSystem` harus URL valid.
- Hasil proses ditampilkan per baris (Berhasil/Gagal) beserta keterangan di area scroll.

---

## BodySite

```http
POST   /_API/Reference/BodySite/CreateBodySite.php
PUT    /_API/Reference/BodySite/UpdateBodySite.php?id_body_site=<id>
DELETE /_API/Reference/BodySite/DeleteBodySite.php?id_body_site=<id>
```

Header yang dibutuhkan:
- `token`: API token yang valid dan belum kedaluwarsa.
- `account_token`: Sesi token akun yang valid dan belum kedaluwarsa.

Body untuk `CreateBodySite.php` (JSON):
- `body_site_name` (wajib): Nama body site dalam istilah lokal.
- `body_site_display`: Nama body site berdasarkan standar referensi.
- `body_site_code`: Kode body site berdasarkan standar referensi.
- `body_site_system`: Sistem sumber.

Body untuk `UpdateBodySite.php` (JSON, minimal satu field):
- `body_site_name`, `body_site_display`, `body_site_code`, `body_site_system`.

Query parameter untuk `UpdateBodySite.php` dan `DeleteBodySite.php`:
- `id_body_site`: ID body site yang akan diubah atau dihapus.

---

## ICD

```http
POST   /_API/Reference/ICD/CreateIcd.php
PUT    /_API/Reference/ICD/UpdateIcd.php?id_icd=<id>
DELETE /_API/Reference/ICD/DeleteIcd.php?id_icd=<id>
```

Header yang dibutuhkan:
- `token`: API token yang valid dan belum kedaluwarsa.
- `account_token`: Sesi token akun yang valid dan belum kedaluwarsa.

Body untuk `CreateIcd.php` (JSON):
- `kode` (wajib): Kode ICD (maksimal 50 karakter, harus unik).
- `long_des` (wajib): Deskripsi panjang ICD (maksimal 255 karakter).
- `short_des` (wajib): Deskripsi singkat ICD (maksimal 255 karakter).
- `icd` (wajib): Versi ICD, salah satu dari: ICD9, ICD10, ICD11.

Body untuk `UpdateIcd.php` (JSON, minimal satu field):
- `kode`, `long_des`, `short_des`, `icd`.

Query parameter untuk `UpdateIcd.php` dan `DeleteIcd.php`:
- `id_icd`: ID ICD yang akan diubah atau dihapus.

---

## Export Region

```http
GET /_API/ExportRegion.php
```

Header yang dibutuhkan:
- `token`: API token yang valid dan belum kedaluwarsa.

Respons: file Excel `.xlsx` yang berisi data wilayah lengkap (provinsi, kabupaten/kota, kecamatan, desa) dengan kolom:
Province ID, Province Name, Province BPS, City ID, City Name, City BPS, District ID, District Name, District BPS, Village ID, Village Name, Village BPS.

## Import Region

```http
POST /_API/ImportRegion.php
Content-Type: multipart/form-data
```

Header yang dibutuhkan:
- `token`: API token yang valid dan belum kedaluwarsa.

Body: file Excel `.xlsx` atau `.xls` dikirim melalui field `file` dengan `multipart/form-data`.

Header kolom Excel yang diharapkan:
Province ID, Province Name, Province BPS, City ID, City Name, City BPS, District ID, District Name, District BPS, Village ID, Village Name, Village BPS.

Respons: JSON berisi jumlah data yang berhasil diimpor.

---

## Token

```
GET /_API/Token/get_token.php
```

---

# Folder Storage

Folder Storage digunakan untuk menyimpan berbagai file.

```
Storage
│
├── DICOM
│      File DICOM
│
├── Doc
│      Dokumen
│
└── Img
       Image User
       Image Pasien
```

File tidak disarankan diakses secara langsung.

Gunakan Proxy yang telah disediakan.

---

# Keamanan

Aplikasi telah menerapkan beberapa lapisan keamanan.

- API Key
- Access Token
- Permission Validation
- Rate Limiter
- Prepared Statement
- Helper Validation
- Proxy File Access

---

# Roadmap

Pengembangan selanjutnya meliputi:

- [ ] SATUSEHAT Authentication
- [ ] SATUSEHAT Organization
- [ ] SATUSEHAT Practitioner
- [ ] SATUSEHAT Patient
- [ ] SATUSEHAT Encounter
- [ ] SATUSEHAT Observation
- [ ] SATUSEHAT Condition
- [ ] SATUSEHAT Medication
- [ ] SATUSEHAT Procedure
- [ ] SATUSEHAT DiagnosticReport
- [ ] SATUSEHAT ImagingStudy
- [ ] SATUSEHAT Binary
- [ ] SATUSEHAT DocumentReference
- [ ] Audit Log
- [ ] Queue Service
- [ ] Scheduler
- [ ] Background Worker
- [ ] Webhook
- [ ] Swagger Documentation
- [ ] Unit Testing
- [ ] Docker Support

---

# Kontribusi

Kontribusi sangat terbuka.

Silakan membuat:

- Issue
- Pull Request
- Feature Request

---

# License

Project ini menggunakan lisensi MIT.

Lihat file LICENSE untuk informasi lebih lanjut.

---

# Author

**Solihul Hadi**

Programmer SIMRS

RSU El-Syifa Kuningan

GitHub

https://github.com/solihulhadi141213

---

# Repository

https://github.com/solihulhadi141213/rzf-medis-integrator
