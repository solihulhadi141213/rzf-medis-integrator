# Rekomendasi Struktur Tabel Questionnaire dan Questionnaire Response

Dokumen ini berisi usulan yang **sudah diperbarui sesuai Jawaban Atas Keputusan (K1–K6)**. Belum ada tabel yang dibuat dan `DB/schema.sql` belum diubah.

## A. Dasar Rekomendasi
Sumber yang dibaca:
- Halaman resource QuestionnaireResponse: https://satusehat.kemkes.go.id/platform/docs/id/fhir/resources/questionnaire-response/
- Halaman API QuestionnaireResponse: https://satusehat.kemkes.go.id/platform/docs/id/api-catalogue/integrations/apis/questionnaire-response/
- Use case Skrining PTM (dibaca sebagian): https://satusehat.kemkes.go.id/platform/docs/id/interoperability/skrining-ptm/
- Struktur tabel lokal `patient`, `encounter`, `medical_personel`, `account`, dan pola tabel Resume (misalnya `clinical_impression`).

Temuan yang memengaruhi desain:
1. **Questionnaire adalah master milik Kemenkes.**
   - Daftar resource SATUSEHAT tidak memuat halaman Questionnaire; alamat halamannya hanya mengalihkan ke beranda dokumentasi.
   - QuestionnaireResponse merujuk kuesioner lewat URL kanonik, misalnya `https://fhir.kemkes.go.id/Questionnaire/Q0002` dan `Q0013` (Faktor Risiko PTM).
   - Kesimpulannya: fasilitas **tidak membuat** Questionnaire di SATUSEHAT, hanya menjawabnya. Ini kesimpulan dari pola dokumentasi, bukan aturan yang tertulis.
   - Akibatnya, tabel Questionnaire lokal menampung **dua sumber** (K1):
     - **Kemenkes**: salinan referensi kuesioner Kemenkes, agar form jawaban bisa dibentuk. Jawabannya dapat dikirim ke SATUSEHAT.
     - **Internal**: kuesioner buatan fasilitas sendiri. Jawabannya hanya disimpan lokal, karena tidak punya URL kanonik Kemenkes.
   - Tabel Questionnaire sendiri tidak pernah dikirim ke SATUSEHAT.
2. **Elemen QuestionnaireResponse:**
   - Bertanda wajib di dokumentasi: `status` (system `http://hl7.org/fhir/questionnaire-answers-status`) dan `item.linkId`.
   - Elemen lain dipakai sesuai use case: `questionnaire` (URL kanonik), `subject` (Patient), `encounter`, `authored` (dateTime), `author` (Practitioner dan lainnya), `source` (Patient, Practitioner, RelatedPerson, dan lainnya), `item.text`, `item.answer.value[x]`, dan `item.item` (pertanyaan bersarang).
   - Tipe jawaban `value[x]` yang tercantum: Boolean, Decimal, Integer, Date, DateTime, Time, String, Uri, Attachment, Coding, Quantity, Reference.
3. **Struktur pertanyaan bertingkat.** Contoh Skrining PTM: item `1` "Faktor Risiko PTM" berisi sub-item `1.1`–`1.11`, dengan jawaban `valueBoolean`, `valueInteger`, `valueQuantity`, `valueReference` (ke Observation), dan `valueCoding`.
4. **Endpoint:** POST `/fhir-r4/v1/QuestionnaireResponse`, GET `/QuestionnaireResponse/{id}`, PUT `/QuestionnaireResponse/{id}`, dan pencarian `?patient=&encounter=`. ID dari respons POST perlu disimpan. Tidak ada endpoint DELETE.
5. **Waktu** dikirim dalam UTC dan tidak boleh sebelum 03 Juni 2014.

## B. Gambaran Relasi
```
questionnaire (kuesioner Kemenkes + internal, dibedakan questionnaireSource)
 ├─< questionnaire_item (pertanyaan; bertingkat lewat parent_item_id)
 │    ├─< questionnaire_item_option (pilihan jawaban: answerOption)
 │    └─< questionnaire_item_enable_when (syarat tampil; tahap 2, belum dibuat)
 └─< questionnaire_response (satu pengisian kuesioner per pasien + kunjungan)
      └─< questionnaire_response_answer (jawaban per pertanyaan)
               └── merujuk questionnaire_item

patient   ─< questionnaire_response   (patientId, ON DELETE CASCADE)
encounter ─< questionnaire_response   (encounterId, ON DELETE CASCADE)
medical_personel ─< questionnaire_response (medicalPersonelId = author, ON DELETE SET NULL)
account   ─< semua tabel (CreateBy / UpdateBy, ON DELETE SET NULL)
```
Notasi `A ─< B`: satu A memiliki banyak B.

## C. Tabel `questionnaire` (master kuesioner Kemenkes dan internal)
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_questionnaire` | int UNSIGNED, PK, AUTO_INCREMENT | |
| `questionnaireSource` | enum('Kemenkes','Internal') NOT NULL | Sumber kuesioner (K1). Menentukan apakah jawabannya bisa dikirim ke SATUSEHAT |
| `questionnaireCode` | varchar(50) NOT NULL, UNIQUE | Kemenkes: kode resmi, mis. `Q0013` (diketik user). Internal: dibuat otomatis oleh sistem |
| `questionnaireUrl` | varchar(255) NULL, UNIQUE | Wajib untuk Kemenkes: URL kanonik, mis. `https://fhir.kemkes.go.id/Questionnaire/Q0013`, dikirim sebagai `QuestionnaireResponse.questionnaire`. Internal: NULL (UNIQUE tetap mengizinkan banyak NULL) |
| `questionnaireTitle` | varchar(255) NOT NULL | Judul, mis. "Faktor Risiko PTM" |
| `questionnaireVersion` | varchar(50) NULL | Versi panduan, mis. `1.4` |
| `description` | text NULL | Keterangan penggunaan (use case, sasaran usia, dan sebagainya) |
| `status` | enum('draft','active','retired') NOT NULL DEFAULT 'active' | Kuesioner `retired` tidak bisa dipilih untuk pengisian baru |
| `CreateAt`, `CreateBy`, `UpdateAt`, `UpdateBy` | datetime / int UNSIGNED | Pola metadata yang sama dengan tabel lain (UTC) |

Relasi: `CreateBy`/`UpdateBy` → `account.accountId` (`ON DELETE SET NULL`).

Indeks: KEY (`questionnaireSource`, `status`).

**Urutan pilihan kuesioner pada form pengisian (K2):** hanya kuesioner `active` yang ditampilkan, diurutkan Internal lebih dulu, lalu Kemenkes, lalu judul. Hasilnya:
- Bila belum ada kuesioner internal, yang tampil (dan terpilih pertama) adalah kuesioner Kemenkes.
- Bila sudah ada kuesioner internal, kuesioner internal tampil di urutan atas; kuesioner Kemenkes tetap bisa dipilih di bawahnya.

## D. Tabel `questionnaire_item` (pertanyaan)
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_questionnaire_item` | int UNSIGNED, PK | |
| `id_questionnaire` | int UNSIGNED NOT NULL | FK → `questionnaire` (`ON DELETE CASCADE`) |
| `parent_item_id` | int UNSIGNED NULL | FK → `questionnaire_item` sendiri (`ON DELETE CASCADE`); NULL = pertanyaan tingkat atas. Membentuk `item.item` |
| `linkId` | varchar(100) NOT NULL | Sama persis dengan linkId Kemenkes (`1`, `1.1`, …). UNIQUE bersama `id_questionnaire` |
| `itemText` | varchar(1000) NOT NULL | Teks pertanyaan / nama grup (`item.text`) |
| `itemType` | enum('group','display','boolean','decimal','integer','date','dateTime','time','string','text','url','choice','open-choice','reference','quantity') NOT NULL | Menentukan isian form dan kolom jawaban yang dipakai |
| `isRequired` | tinyint(1) NOT NULL DEFAULT 0 | Wajib dijawab |
| `isRepeats` | tinyint(1) NOT NULL DEFAULT 0 | Boleh lebih dari satu jawaban |
| `maxLength` | int UNSIGNED NULL | Untuk tipe string/text |
| `referenceResource` | varchar(50) NULL | Untuk tipe `reference`, mis. `Observation` |
| `quantityUnit`, `quantityUnitCode`, `quantityUnitSystem` | varchar(100/50/255) NULL | Satuan default tipe `quantity` (mis. `cm`, system UCUM) |
| `sortOrder` | int UNSIGNED NOT NULL DEFAULT 0 | Urutan tampil di bawah induk yang sama |

Indeks: UNIQUE (`id_questionnaire`, `linkId`); KEY (`parent_item_id`).

## E. Tabel `questionnaire_item_option` (pilihan jawaban)
Dipakai oleh item bertipe `choice` / `open-choice`, mis. `QRI000014`–`QRI000016` pada Skrining PTM.
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_questionnaire_item_option` | int UNSIGNED, PK | |
| `id_questionnaire_item` | int UNSIGNED NOT NULL | FK → `questionnaire_item` (`ON DELETE CASCADE`) |
| `optionSystem` | varchar(255) NULL | System coding (mis. `http://terminology.kemkes.go.id/CodeSystem/...`) |
| `optionCode` | varchar(100) NOT NULL | Code |
| `optionDisplay` | varchar(255) NOT NULL | Display (yang dikirim) |
| `optionLabel` | varchar(255) NULL | Label lokal berbahasa Indonesia untuk form (opsional) |
| `sortOrder` | int UNSIGNED NOT NULL DEFAULT 0 | |

Indeks: UNIQUE (`id_questionnaire_item`, `optionSystem`, `optionCode`).

## F. Tabel `questionnaire_item_enable_when` (tahap 2, tidak dibuat pada tahap 1)
Syarat tampil pertanyaan. Contoh: pertanyaan "Jumlah batang rokok per hari" hanya tampil bila "Apakah peserta pernah merokok?" dijawab Ya.
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_enable_when` | int UNSIGNED, PK | |
| `id_questionnaire_item` | int UNSIGNED NOT NULL | Item yang diberi syarat; FK `ON DELETE CASCADE` |
| `questionLinkId` | varchar(100) NOT NULL | linkId pertanyaan pemicu |
| `operator` | enum('exists','=','!=','>','<','>=','<=') NOT NULL | |
| `answerValue` | varchar(255) NOT NULL | Nilai pembanding (`true`, angka, atau code) |

Tabel ini tidak memengaruhi data yang dikirim, hanya perilaku form. Sesuai K3, ditunda ke tahap 2. Pada tahap 1 semua pertanyaan selalu tampil.

## G. Tabel `questionnaire_response` (pengisian kuesioner)
Polanya sama dengan tabel Resume lain (`clinical_impression`, `medication_statement`).
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_questionnaire_response` | int UNSIGNED, PK | |
| `QuestionnaireResponseCode` | varchar(255) NOT NULL, UNIQUE | Kode lokal UUID (dibuat sistem); dapat dikirim sebagai `identifier` |
| `SatuSehatCode` | varchar(255) NOT NULL DEFAULT '' | ID QuestionnaireResponse dari SATUSEHAT |
| `id_questionnaire` | int UNSIGNED NOT NULL | FK → `questionnaire` (`ON DELETE RESTRICT`: kuesioner yang sudah dijawab tidak boleh dihapus) |
| `questionnaireUrl` | varchar(255) NULL | Salinan URL kanonik saat pengisian (tetap benar walau master berubah). NULL untuk kuesioner internal |
| `patientId` | int UNSIGNED NOT NULL | FK → `patient` (`ON DELETE CASCADE`); `subject` |
| `encounterId` | int UNSIGNED NOT NULL | FK → `encounter` (`ON DELETE CASCADE`); `encounter`. Wajib, karena pencarian SATUSEHAT memakai pasien + kunjungan |
| `medicalPersonelId` | int UNSIGNED NULL | FK → `medical_personel` (`ON DELETE SET NULL`); `author` |
| `medicalPersonelName` | varchar(255) NOT NULL | Salinan nama tenaga kesehatan |
| `sourceType` | enum('Patient','Practitioner','RelatedPerson') NOT NULL DEFAULT 'Patient' | Sumber jawaban (`source`). Default `Patient` (K5). RelatedPerson belum punya tabel, jadi `source` tidak dikirim bila dipilih |
| `authored` | datetime NOT NULL | Waktu pengisian (UTC); `authored` |
| `status` | enum('in-progress','completed','amended','entered-in-error','stopped') NOT NULL | Nilai FHIR `questionnaire-answers-status` |
| `note` | text NULL | Catatan lokal (tidak dikirim) |
| `CreateAt`, `CreateBy`, `UpdateAt`, `UpdateBy` | | Metadata (UTC) |

Indeks: UNIQUE (`id_questionnaire`, `patientId`, `encounterId`) untuk mencegah duplikat (K4: satu kuesioner yang sama hanya sekali per pasien + kunjungan); KEY (`encounterId`), KEY (`medicalPersonelId`). Perubahan jawaban dilakukan lewat edit; bila sudah terkirim, status menjadi `amended`.

Pengiriman SATUSEHAT hanya untuk jawaban dari kuesioner `Kemenkes`. Untuk kuesioner `Internal`, `SatuSehatCode` tetap kosong dan tombol kirim tidak ditampilkan (K1).

## H. Tabel `questionnaire_response_answer` (jawaban)
Satu baris = satu nilai jawaban. Pertanyaan bertipe `isRepeats` bisa punya beberapa baris (`answerIndex`). Item bertipe `group`/`display` tidak disimpan, karena struktur bersarang `item.item` disusun ulang dari pohon `questionnaire_item` saat payload dibuat.

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id_questionnaire_response_answer` | int UNSIGNED, PK | |
| `id_questionnaire_response` | int UNSIGNED NOT NULL | FK → `questionnaire_response` (`ON DELETE CASCADE`) |
| `id_questionnaire_item` | int UNSIGNED NOT NULL | FK → `questionnaire_item` (`ON DELETE RESTRICT`) |
| `linkId` | varchar(100) NOT NULL | Salinan linkId (`item.linkId`, wajib) |
| `itemText` | varchar(1000) NOT NULL | Salinan teks pertanyaan saat dijawab (`item.text`) |
| `answerIndex` | smallint UNSIGNED NOT NULL DEFAULT 0 | Urutan jawaban untuk pertanyaan berulang |
| `valueType` | enum('boolean','decimal','integer','date','dateTime','time','string','uri','coding','quantity','reference') NOT NULL | Menentukan kolom nilai yang terisi dan `value[x]` yang dikirim |
| `valueBoolean` | tinyint(1) NULL | `valueBoolean` |
| `valueInteger` | bigint NULL | `valueInteger` |
| `valueDecimal` | decimal(18,6) NULL | `valueDecimal` |
| `valueDate` | date NULL | `valueDate` |
| `valueDateTime` | datetime NULL | `valueDateTime` (UTC) |
| `valueTime` | time NULL | `valueTime` |
| `valueString` | text NULL | `valueString` / `valueUri` |
| `valueCodingSystem`, `valueCodingCode`, `valueCodingDisplay` | varchar(255/100/255) NULL | `valueCoding`; disalin dari `questionnaire_item_option` (atau diketik untuk `open-choice`) |
| `valueQuantity`, `valueQuantityUnit`, `valueQuantityCode`, `valueQuantitySystem` | decimal(18,6) / varchar NULL | `valueQuantity` |
| `valueReference` | varchar(255) NULL | `valueReference`, mis. `Observation/{ID SATUSEHAT}` |

Indeks: UNIQUE (`id_questionnaire_response`, `id_questionnaire_item`, `answerIndex`).

**Tahap 2 (K3):** kolom `valueAttachmentUrl`, `valueAttachmentContentType`, `valueAttachmentTitle`, nilai `attachment` pada `valueType`, dan item bertipe `attachment` belum dibuat. Pada tahap 1, item bertipe `attachment` tidak dapat ditambahkan ke kuesioner.

**Mengapa satu tabel dengan kolom per tipe (bukan satu kolom teks untuk semua jawaban):** tiap tipe punya kolom bertipe tepat (angka, tanggal, coding), sehingga validasi, laporan, dan penyusunan `value[x]` tidak perlu menebak tipe dari teks. Kolom yang tidak dipakai bernilai NULL.

## I. Contoh Penyusunan Payload dari Tabel
Data: `questionnaire_response` + `questionnaire_response_answer`, disusun mengikuti pohon `questionnaire_item`. Hanya berlaku untuk kuesioner `Kemenkes`.
```json
{
  "resourceType": "QuestionnaireResponse",
  "questionnaire": "{questionnaire_response.questionnaireUrl}",
  "status": "{status}",
  "subject": { "reference": "Patient/{patient.satuSehatCode}", "display": "{patient.name}" },
  "encounter": { "reference": "Encounter/{encounter.satuSehatCode}" },
  "authored": "{authored, UTC +00:00 (K6)}",
  "author": { "reference": "Practitioner/{medical_personel.id_practitioner}" },
  "source": { "reference": "Patient/{patient.satuSehatCode} (default) atau Practitioner/{id_practitioner}" },
  "item": [
    {
      "linkId": "1", "text": "Faktor Risiko PTM",
      "item": [
        { "linkId": "1.1", "text": "Apakah peserta pernah merokok?", "answer": [{ "valueBoolean": true }] },
        { "linkId": "1.5", "text": "...", "answer": [{ "valueCoding": { "system": "...", "code": "QRI000014", "display": "..." } }] }
      ]
    }
  ]
}
```
- Item `group` ("1") diambil dari `questionnaire_item`. Jawabannya berasal dari baris `questionnaire_response_answer` yang `id_questionnaire_item`-nya merupakan anak grup tersebut.
- Grup yang semua anaknya tidak dijawab tidak dikirim.

## J. Hal Lain yang Terkait
- **Izin akses** (usulan, mengikuti pola Resume): kategori `Questionnaire` untuk master (List/Detail/Tambah/Edit/Hapus/Import) dan kategori `Questionnaire Response` untuk pengisian (List/Detail/Tambah/Edit/Hapus/Export).
- **Pengisian master:** kuesioner internal dibuat lewat form (kode dibuat otomatis, URL kosong). Karena kuesioner Kemenkes bisa terdiri dari puluhan pertanyaan bertingkat, import dari Excel (sheet item dan sheet option) lebih praktis daripada input satu per satu.
- **Hapus jawaban yang sudah terkirim:** tidak ada endpoint DELETE, jadi polanya sama dengan fitur Resume lain: GET, ubah `status` menjadi `entered-in-error`, PUT, lalu hapus lokal.
- **Relasi opsional ke resource lain** (`basedOn`: CarePlan/ServiceRequest; `partOf`: Observation/Procedure) tidak dimasukkan. Bila nanti dibutuhkan, cukup tambah kolom referensi ID SATUSEHAT pada `questionnaire_response`.

## K. Ringkasan Keputusan (final)
| No | Keputusan | Dampak pada desain |
|---|---|---|
| K1 | Kuesioner Kemenkes dan internal dipakai bersama | Kolom `questionnaireSource`; `questionnaireUrl` boleh NULL untuk internal; jawaban kuesioner internal hanya lokal (bagian C, G) |
| K2 | Internal didahulukan bila ada, selain itu Kemenkes | Urutan pilihan kuesioner pada form pengisian (bagian C) |
| K3 | `enableWhen` dan `valueAttachment` ditunda ke tahap 2 | Tabel F dan kolom attachment tidak dibuat pada tahap 1 (bagian F, H) |
| K4 | Satu kuesioner sekali per pasien + kunjungan | UNIQUE (`id_questionnaire`, `patientId`, `encounterId`); edit memakai status `amended` bila sudah terkirim (bagian G) |
| K5 | Sumber jawaban default `Patient` | `sourceType` DEFAULT 'Patient' (bagian G) |
| K6 | `authored` dikirim dalam UTC | Format `+00:00` seperti fitur lain (bagian I) |

## Jawaban Atas Keputusan
K1 : Gunakan keduanya (kemenkes dan Kuesioner internal)
K2 : Jika user belum menambahkan kuesioner internal maka pakai yang dari kemenkes terlebih dulu. Sebaliiknya jika sudah ada maka gunakan yang internal terlbeih dulu.
K3 : Ya, setuju ditunda ke tahap 2
K4 : Ya, setuju
K5 : Gunakan `patient` secara default
K6 : Ya, setuju