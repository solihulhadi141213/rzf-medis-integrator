# Questionnaire & questionnaire response
- Questionnaire : merupakan fitur referensi daftar pertanyaan
- Questionnaire response : Jawaban atas pertanyaan terikat dengan data pasien, kunjungan dan tenaga medis.

# Rencana Pengembangan (diperbarui sesuai Jawaban Atas Keputusan)

Semua usulan K1–K7 disetujui. Rancangan ini sudah diimplementasikan (lihat bagian 7). Struktur tabel mengikuti `.agent/Prompt/QuestionnaireDbDesign.md` (sudah dibuat di database lokal dan `DB/schema.sql`).

Fitur dibagi dua, mengikuti pola fitur yang sudah ada:

| Fitur | Pola acuan | Tabel |
|---|---|---|
| **Referensi Kuesioner** (master pertanyaan) | `ClinicalImpressionReference`, `CarePlanReference` (referensi + import Excel), ditambah modal kelola sub-data seperti nilai coded pada `Observation` | `questionnaire`, `questionnaire_item`, `questionnaire_item_option` |
| **Questionnaire Response** (jawaban pasien) | `MedicationStatementResume`, `ClinicalImpressionResume` (data resume + kirim SATUSEHAT + baris anak) | `questionnaire_response`, `questionnaire_response_answer` |

## 1. Izin Akses (`DB/service_feature.json`)
Ditambahkan di akhir file sebagai dua kategori baru. Nama dan endpoint mengikuti pola kategori lain.

### Kategori `Questionnaire Reference`
| feature_name | feature_description | endpoint |
|---|---|---|
| List Questionnaire Reference | Menampilkan Questionnaire Reference Pada Halaman Utama | `_Page/QuestionnaireReference/TabelQuestionnaireReference.php` |
| Tambah Questionnaire Reference | Menambah record Questionnaire Reference | `_Page/QuestionnaireReference/ProsesTambahQuestionnaireReference.php` |
| Detail Questionnaire Reference | Menampilkan Detail Questionnaire Reference | `_Page/QuestionnaireReference/DetailQuestionnaireReference.php` |
| Edit Questionnaire Reference | Mengubah Data Questionnaire Reference beserta pertanyaan dan pilihan jawabannya | `_Page/QuestionnaireReference/ProsesEditQuestionnaireReference.php` |
| Hapus Questionnaire Reference | Menghapus Data Questionnaire Reference | `_Page/QuestionnaireReference/ProsesHapusQuestionnaireReference.php` |
| Export Questionnaire Reference | Export Data Questionnaire Reference | `_Page/QuestionnaireReference/ProsesExportQuestionnaireReference.php` |
| Import Questionnaire Reference | Import Data Questionnaire Reference | `_Page/QuestionnaireReference/ProsesImportQuestionnaireReference.php` |

Pengelolaan pertanyaan dan pilihan jawaban memakai izin `Edit Questionnaire Reference` (lihat K2).

### Kategori `Questionnaire Response`
| feature_name | feature_description | endpoint |
|---|---|---|
| List Questionnaire Response | Menampilkan Tabel Questionnaire Response Pada Halaman Utama | `_Page/QuestionnaireResponseResume/TabelQuestionnaireResponseResume.php` |
| Tambah Questionnaire Response | Menambah Questionnaire Response | `_Page/QuestionnaireResponseResume/ProsesTambahQuestionnaireResponseResume.php` |
| Detail Questionnaire Response | Menampilkan Detail Questionnaire Response | `_Page/QuestionnaireResponseResume/DetailQuestionnaireResponseResume.php` |
| Edit Questionnaire Response | Mengubah Data Questionnaire Response | `_Page/QuestionnaireResponseResume/ProsesEditQuestionnaireResponseResume.php` |
| Hapus Questionnaire Response | Menghapus Data Questionnaire Response | `_Page/QuestionnaireResponseResume/ProsesHapusQuestionnaireResponseResume.php` |
| Export Questionnaire Response | Export Data Questionnaire Response | `_Page/QuestionnaireResponseResume/ProsesExportQuestionnaireResponseResume.php` |

Kirim ke SATUSEHAT memakai izin `Edit Questionnaire Response`, sama seperti Medication Statement dan Clinical Impression (lihat K6).

Izin di tabel `service_feature` database ditambahkan oleh Anda melalui UI.

## 2. Posisi Menu (`.agent/Menu.md` dan `_partial/Menu.php`)
| Menu induk | Judul | Page | Letak |
|---|---|---|---|
| Referensi | Kuesioner | `QuestionnaireReference` | Setelah "Evaluasi Klinis" (kelompok referensi klinis), sebelum "Sediaan Obat" |
| Rekam Medis | Questionnaire Response | `QuestionnaireResponseResume` | Setelah "Medication Dispense", sebelum "Composition" |

- Ikon hanya pada menu induk; Referensi dan Rekam Medis sudah punya ikon, jadi tidak ada ikon baru.
- Menu aktif otomatis lewat `Page`, seperti menu lain.
- Judul tab (`_partial/Head.php`): `QuestionnaireReference` => "Referensi Kuesioner", `QuestionnaireResponseResume` => "Questionnaire Response".

## 3. Struktur Direktori

### 3.1 `_Page/QuestionnaireReference/` (prefix fungsi `questionnaireReference*`, kelas CSS `qn-ref`, CSRF `csrf_questionnaire_reference`)
| File | Fungsi |
|---|---|
| `QuestionnaireReference.php` | Halaman utama: tombol Export, Import, Filter, Tambah; tabel; paging |
| `QuestionnaireReference.js` | Seluruh perilaku halaman (tanpa JS inline) |
| `ModalQuestionnaireReference.php` | Modal Filter, Tambah, Detail, Edit, Hapus, Export, Import, Kelola Pertanyaan, Form Pertanyaan, Hapus Pertanyaan |
| `Common.php` | Konstanta (sumber, status, tipe item), validasi, pembuat kode internal, helper render, JSON response |
| `FormFields.php` | Field kuesioner yang dipakai bersama form Tambah dan Edit |
| `TabelQuestionnaireReference.php` | Tabel + filter + paging |
| `DetailQuestionnaireReference.php` | Detail kuesioner dan pohon pertanyaan (read-only), beserta metadata |
| `FormEditQuestionnaireReference.php` | Isi form edit |
| `FormHapusQuestionnaireReference.php` | Konfirmasi hapus; bila sudah ada jawaban, tampil jumlah jawaban dan hapus ditolak |
| `ProsesTambahQuestionnaireReference.php`, `ProsesEditQuestionnaireReference.php`, `ProsesHapusQuestionnaireReference.php` | Proses kuesioner |
| `ListPertanyaanQuestionnaireReference.php` | Isi modal Kelola Pertanyaan: pohon item bertingkat (linkId, teks, tipe, wajib) dengan dropdown Tambah Sub-pertanyaan/Edit/Hapus |
| `FormPertanyaanQuestionnaireReference.php` | Form tambah/edit item, termasuk daftar pilihan jawaban untuk tipe `choice`/`open-choice` |
| `ProsesPertanyaanQuestionnaireReference.php` | Tambah/edit/hapus item dan pilihan jawaban dalam satu transaksi (pola `ProsesReferensiCoded` pada Observation) |
| `CountExport.php`, `ProsesExportQuestionnaireReference.php` | Export Excel: sheet Kuesioner, Pertanyaan, Pilihan |
| `ProsesImportQuestionnaireReference.php` | Import Excel (maks. 2 MB), laporan per baris |
| `TemplateQuestionnaireReference.xlsx` | Template import 3 sheet berisi contoh data (lihat bagian 5) |

### 3.2 `_Page/QuestionnaireResponseResume/` (prefix `questionnaireResponseResume*`, kelas CSS `qr-resume`, CSRF `csrf_questionnaire_response_resume`)
| File | Fungsi |
|---|---|
| `QuestionnaireResponseResume.php` | Halaman utama: Export, Filter, Tambah; tabel; paging |
| `QuestionnaireResponseResume.js` | Perilaku halaman, Select2, pembentukan form jawaban |
| `ModalQuestionnaireResponseResume.php` | Modal Filter, Tambah, Edit, Kirim, Respon SATUSEHAT, Detail, Detail SATUSEHAT, Detail Pasien, Detail Kunjungan, Hapus, Export |
| `Common.php` | Konstanta status/sumber, validasi jawaban per tipe, `Missing()`, `Resource()` (payload FHIR), `Send()`, helper HTTP/render |
| `FormFields.php` | Field induk: pasien, kunjungan, kuesioner, nakes, sumber jawaban, waktu pengisian, status, catatan, ID SATUSEHAT + centang kirim |
| `FormTambahQuestionnaireResponseResume.php`, `FormEditQuestionnaireResponseResume.php` | Isi form |
| `FormJawabanQuestionnaireResponseResume.php` | Form jawaban yang dibentuk dari pohon `questionnaire_item` sesuai tipe (ya/tidak, angka, tanggal, teks, pilihan, quantity, reference); dimuat lewat AJAX setelah kuesioner dipilih |
| `ListKunjungan.php` | Daftar kunjungan pasien terpilih |
| `InfoQuestionnaireResponseResume.php` | Info sumber kuesioner (Kemenkes dapat dikirim / Internal hanya lokal) |
| `Select2QuestionnaireResponseResume.php` | Select2 pasien, nakes, kuesioner (`active` saja, urutan Internal lebih dulu, lalu Kemenkes, lalu judul) |
| `TabelQuestionnaireResponseResume.php` | Tabel + filter + paging |
| `DetailQuestionnaireResponseResume.php` | Detail lokal beserta jawaban bertingkat |
| `DetailSatuSehatQuestionnaireResponseResume.php` | GET `QuestionnaireResponse/{id}`: ringkasan + JSON mentah |
| `FormHapusQuestionnaireResponseResume.php`, `ProsesHapusQuestionnaireResponseResume.php` | Hapus; bila sudah terkirim: GET, ubah status `entered-in-error`, PUT, lalu hapus lokal; dibatalkan bila gagal |
| `FormKirimQuestionnaireResponseResume.php`, `ProsesKirimQuestionnaireResponseResume.php` | Tabel parameter + JSON payload + daftar kekurangan; POST, atau PUT bila sudah ada ID |
| `ProsesTambahQuestionnaireResponseResume.php`, `ProsesEditQuestionnaireResponseResume.php` | Simpan induk + jawaban dalam satu transaksi, dengan opsi langsung kirim |
| `CountExport.php`, `ProsesExportQuestionnaireResponseResume.php` | Export Excel: sheet Response dan sheet Jawaban |

### 3.3 Pendaftaran pada `_partial`
| File | Perubahan |
|---|---|
| `_partial/RoutingPage.php` | `'QuestionnaireReference' => '_Page/QuestionnaireReference/QuestionnaireReference.php'` (kelompok referensi) dan `'QuestionnaireResponseResume' => '_Page/QuestionnaireResponseResume/QuestionnaireResponseResume.php'` (kelompok resume) |
| `_partial/RoutingJs.php` | Peta JS untuk kedua halaman; `QuestionnaireResponseResume` ditambahkan ke daftar halaman yang memuat Select2 (beserta komentarnya) |
| `_partial/Modal.php` | `ModalQuestionnaireReference.php` dan `ModalQuestionnaireResponseResume.php` |

## 4. Perubahan File Lain
| File | Perubahan |
|---|---|
| `DB/service_feature.json` | Dua kategori izin (bagian 1) |
| `.agent/Menu.md`, `_partial/Menu.php` | Dua menu (bagian 2) |
| `_partial/Head.php` | Judul tab dua halaman; nomor versi `main.css` dinaikkan bila CSS berubah |
| `assets/css/main.css` | `.qr-resume-select2` ditambahkan pada kelompok selector Select2; gaya pohon pertanyaan (indentasi sub-item) bila perlu |
| `README.md` | Uraian dua fitur (izin, alur, aturan validasi, aturan kirim, template import) |
| `DB/schema.sql` | Tidak berubah (tabel sudah dibuat) |

## 5. Rancangan Perilaku

### 5.1 Referensi Kuesioner
- **Tabel:** No, Kode, Judul, Sumber (badge Kemenkes/Internal), Versi, Jumlah Pertanyaan, Status (badge), Opsi (dropdown Detail, Kelola Pertanyaan, Edit, Hapus). Urutan awal ID terbaru.
- **Filter:** kata kunci (kode/judul), sumber, status.
- **Form Tambah/Edit:**
  - Sumber (wajib). Untuk Kemenkes, kode wajib diketik dan URL otomatis terisi `https://fhir.kemkes.go.id/Questionnaire/{kode}` (tetap bisa diubah, wajib URL valid). Untuk Internal, kode dibuat sistem dan field URL disembunyikan (disimpan NULL).
  - Judul (wajib), versi, keterangan, status (default `active`).
  - Kode dan URL tidak boleh duplikat.
  - Sumber tidak dapat diubah setelah kuesioner punya jawaban (lihat K3).
- **Kelola Pertanyaan:**
  - Pohon item bertingkat. Tambah item tingkat atas atau sub-item; `linkId` wajib dan unik per kuesioner (untuk Kemenkes harus sama persis dengan panduan).
  - Tipe `group`/`display` tidak punya jawaban; hanya `group` yang boleh punya sub-item.
  - Pilihan jawaban hanya untuk `choice`/`open-choice`, minimal satu pilihan; system default dapat diketik.
  - Tipe `quantity` dapat diberi satuan default; tipe `reference` diberi resource tujuan.
  - Item yang sudah dijawab tidak dapat dihapus dan tipenya tidak dapat diubah (database juga menolak); pengguna diberi tahu jumlah jawabannya.
- **Hapus kuesioner:** hard delete beserta item dan pilihannya. Ditolak bila sudah ada jawaban; pengguna disarankan mengubah status menjadi `retired`.
- **Import** (template 3 sheet):
  - Sheet *Kuesioner*: sumber, kode, URL, judul, versi, keterangan, status.
  - Sheet *Pertanyaan*: kode kuesioner, linkId, linkId induk, teks, tipe, wajib, berulang, panjang maks., resource tujuan, satuan, urutan.
  - Sheet *Pilihan*: kode kuesioner, linkId, system, kode, display, label, urutan.
  - Diproses per kuesioner dalam transaksi; satu baris gagal membatalkan kuesioner tersebut. Hasil ditampilkan per baris.
  - **Contoh data pada template (K7):** dua kuesioner contoh yang langsung bisa diimpor, mencakup pertanyaan bertingkat, pilihan jawaban, dan beberapa tipe item:
    1. Internal: "Skrining Nyeri" (kode dikosongkan agar dibuat sistem). Grup "Penilaian Nyeri" berisi: ada keluhan nyeri (`boolean`), skala nyeri 0–10 (`integer`), lokasi nyeri (`string`), sifat nyeri (`choice`: tajam, tumpul, terbakar).
    2. Kemenkes: contoh berlabel "CONTOH" dengan kode `Q9999` dan URL `https://fhir.kemkes.go.id/Questionnaire/Q9999`. Grup berisi pertanyaan `boolean`, `quantity` (cm), dan `choice`. Kode dan URL ini fiktif; isinya hanya menunjukkan format penulisan, bukan kuesioner resmi Kemenkes. Baris contoh perlu dihapus/diganti sebelum impor data asli.

### 5.2 Questionnaire Response
- **Tabel:** No, No.RM (klik → detail pasien), Nama Pasien, Tgl Kunjungan (klik → detail kunjungan), Kuesioner, Sumber Jawaban, Practitioner, ID Questionnaire Response, Status, Opsi.
  - Kolom ID: badge Kirim (ikon paperplane) bila kuesioner Kemenkes dan belum terkirim; teks hijau yang dapat diklik (detail SATUSEHAT) bila sudah terkirim; badge abu-abu "Lokal" untuk kuesioner Internal.
- **Filter:** kata kunci, kuesioner, sumber kuesioner, status, status SATUSEHAT, rentang tanggal pengisian.
- **Form Tambah:**
  1. Pilih pasien (Select2) → daftar kunjungan → pilih kunjungan.
  2. Pilih kuesioner (Select2, urutan Internal lebih dulu) → form jawaban dimuat sesuai pohon pertanyaan.
  3. Nakes (Select2, opsional), sumber jawaban (default Patient), waktu pengisian (tanggal + jam zona pengguna → UTC, tidak boleh di masa depan dan tidak sebelum 03-06-2014), status (default `completed`), catatan.
  4. Centang "Kirim ke SATUSEHAT" hanya tampil untuk kuesioner Kemenkes.
- **Form Edit:** pasien, kunjungan, dan kuesioner read-only; jawaban dapat diubah. Bila sudah terkirim, status otomatis menjadi `amended` saat jawaban diubah (K4 desain).
- **Validasi:**
  - Satu kuesioner sekali per pasien + kunjungan (pesan menyebut data yang sudah ada).
  - Item wajib harus dijawab bila status `completed`/`amended`; status `in-progress` boleh belum lengkap.
  - Nilai sesuai tipe: angka, tanggal, panjang maksimal, kode pilihan harus ada di daftar pilihan (kecuali `open-choice`), reference berformat `Resource/ID` sesuai resource tujuan.
  - Item berulang menyimpan beberapa baris (`answerIndex`).
- **Kekurangan sebelum kirim (`Missing`):** kuesioner Kemenkes dengan URL, ID organisasi, IHS pasien, ID kunjungan SATUSEHAT, practitioner bila sumber Practitioner atau nakes dipilih, minimal satu jawaban, item wajib terjawab, waktu pengisian tidak di masa depan.
- **Payload:** sesuai contoh pada `QuestionnaireDbDesign.md` bagian I: `questionnaire`, `status`, `subject`, `encounter`, `authored` (UTC), `author` (bila nakes ada), `source` (Patient default, Practitioner, RelatedPerson tidak dikirim), `item` bertingkat; grup tanpa jawaban tidak dikirim.
- **Log aktivitas:** setiap proses sukses memanggil `LogFeatureActivity` dengan nama izin terkait.

## 6. Keputusan (disetujui)
- **K1 — Nama halaman dan folder.** Usulan `QuestionnaireReference` (mengikuti `CarePlanReference`, `ClinicalImpressionReference`) dan `QuestionnaireResponseResume` (mengikuti fitur Resume). Label menu "Kuesioner" dan "Questionnaire Response".
- **K2 — Izin kelola pertanyaan.** Usulan: memakai `Edit Questionnaire Reference`, karena pertanyaan adalah bagian dari kuesioner. Alternatifnya izin terpisah (List/Tambah/Edit/Hapus Questionnaire Item) seperti nilai coded pada Observation, yang menambah 4 izin.
- **K3 — Perubahan kuesioner yang sudah dijawab.** Usulan: judul, versi, keterangan, status, teks pertanyaan, urutan, dan pilihan baru tetap boleh diubah; sumber, kode, URL, `linkId`, tipe item, serta penghapusan item/pilihan yang sudah dipakai jawaban ditolak.
- **K4 — Format kode kuesioner internal.** Usulan: `QI-` + 8 karakter acak huruf besar/angka (mis. `QI-7K2M9XQ4`), dibuat saat simpan.
- **K5 — Status default pengisian.** Usulan: `completed`. Pilihan `in-progress` untuk pengisian yang belum selesai (item wajib boleh kosong).
- **K6 — Izin kirim.** Usulan: memakai `Edit Questionnaire Response` seperti Medication Statement, bukan izin `Send` terpisah seperti Encounter Resume.
- **K7 — Template import.** Usulan: satu file 3 sheet (Kuesioner, Pertanyaan, Pilihan), agar kuesioner Kemenkes yang terdiri dari puluhan pertanyaan bisa dimasukkan sekaligus.

## 7. Catatan Saat Pembuatan
- **Kolom Kunci pada import/export.** Ketiga sheet (Kuesioner, Pertanyaan, Pilihan) diberi kolom pertama `Kunci` untuk menghubungkan baris antar sheet, karena kuesioner Internal belum memiliki kode saat diimport (kodenya dibuat otomatis). Pada export, Kunci diisi kode kuesioner.
- **Sub-pertanyaan hanya di bawah Grup.** Pertanyaan bertipe selain `group` tidak dapat menjadi induk.
- **Jawaban lain pada `open-choice`** disimpan sebagai `valueString` dan dihitung sebagai satu jawaban; pertanyaan yang tidak berulang hanya menerima satu jawaban (pilihan atau isian lain).
- **Status `amended`.** Data yang sudah memiliki ID SATUSEHAT dan disimpan ulang dengan status `completed` otomatis menjadi `amended`.
- **Sumber jawaban Keluarga/Pendamping** (`RelatedPerson`) hanya disimpan lokal; elemen `source` tidak dikirim karena belum ada resource RelatedPerson.
- **Pertanyaan yang sudah dijawab:** linkId dan tipe tidak dapat diubah, pilihan yang sudah dipakai tidak dapat dihapus atau diubah kode/system-nya, dan pertanyaan beserta sub-pertanyaannya tidak dapat dihapus.
- **Tabel Questionnaire Response** memakai badge `Lokal` pada kolom ID untuk jawaban kuesioner Internal (tidak dapat dikirim).

## Jawaban Atas Keputusan
K1 : Ya, setuju
K2 : Ya, setuju
K3 : Ya, setuju
K4 : Ya, Setuju
K5 : Ya, setuju
K6 : Ya, Setuju
K7 : Ya, setuju (Buatkan juga dummy 1 atau 2 data)
