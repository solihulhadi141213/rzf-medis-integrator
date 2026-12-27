# Imunisasi
Merupakan fitur untuk mengelola imunisasi (Pemberian Vaksin) pada pasien di tabel `imunisasi`.

## Instruksi Penting
Jujur, Tidak Mengira-ngira, Akurat, Presisi.

## Tahapan Pengembangan
Referensi Yang diperlukan
- `.agentrules`                   : sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- `DB/service_feature.json`       : untuk memahami referensi ijin akses fitur.
- `.agent/Allergen.CodingRules.md`: untuk memahami aturan penulisan coding.
- `.agent/Allergen.CodingSkill.md`: untuk memahami kemampuan penulisan script yang benar.
- `DB/schema.sql`                 : untuk memahami struktur tabel pada database.

## Ijin Akses
Ijin Akses fitur ini menggunakan `feature_category: Imunisasi` sesuai yang tertulis pada `DB/service_feature.json`

## Tabel Yang Terlibat
- `imunisasi_referensi`
- `imunisasi`
- `patient`
- `encounter`
- `medical_personel`
- `body_site`
- `account`

## Style
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

## Halaman Utama
- Pastikan fitur ditulis di `_Page/Imunisasi`
- Membuat halaman utama di `_Page/Imunisasi/Imunisasi.php` yang berisikan :
  - Tombol Export
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data
  - Pagging

## Modal
- Membuat tampilan modal `_Page/Imunisasi/ModalImunisasi.php` yang berisikan :
  - Modal Export
  - Modal Form Filter
  - Modal Tambah 
  - Modal Detail 
  - Modal Edit/Ubah 
  - Modal Hapus (Hard Delete)
  - Detail Immunization (Satusehat)
  - Modal Kirim Immunization (Satusehat)

## Jquery/Javascript
- Membuat script Jquery/Javascript `_Page\Imunisasi\Imunisasi.js` yang berfungsi untuk handle proses berikut:
  - Handle Row Tabel, Filter dan Pagging.
  - Handle Modal Export
  - Handle Submit Export
  - Handle Modal Tambah Data.
    - Handle select2 pasien
    - Handle select option kunjungan
    - Handle Select2 imunisasi reference
    - Handle select2 bodysite
    - Handle select2 medical personel
  - Handle Submit Tambah Data.
  - Handle Modal Form Edit
  - Handle Submit Edit
  - Handle Modal Detail
  - Handle Form Hapus (Hard)
  - Handle Submit Hapus (Hard)
  - Handle Modal Detail Pasien
  - Handle Modal Detail Kunjungan
  - Handle Modal Detail Vaksin (Imunisasi Reference)
  - Handle Modal Detail Immunization (Satusehat)
  - Handle Kirim Immunization (Satusehat)

## PHP
- Membuat Script PHP untuk handle proses berikut:
  - Menampilkan baris tabel data berdasarkan filter dan pagging.
  - Proses Export Data Ke Excel
  - Proses Submit Tambah Data
  - Menampilkan detail data.
  - Proses Submit Edit Data
  - Proses Submit Hapus Data (Hard)
  - Menampilkan list data patient
  - Menampilkan list data encounter berdasarkan patient
  - Menampilkan list imunisasi referensi (Hanya yang aktif)
  - Menampilkan list body site
  - Menampilkan list medical personel
  - Proses Kirim resource Immunization ke satusehat
  - Menampilkan Detail Immunization (Satusehat)
  - Proses Kirim Immunization (Satusehat)

## Tabel Data
- Secara default, data diurutkan berdasarkan `id_imunisasi` dengan cara `descending`. Sehingga data yang ditampilkan secara default adalah dari data terbaru ke data yang paling lama.

**Kolom Tabel Yang Ditampilkan :**
- No               : Nomor Urut Data
- No.RM            : `noMedicalRecord  ` dari tabel `patient`
- Nama Pasien      : `name  ` dari tabel `patient`
- Tanggal Kunjungan: `registrationDatetime ` dari tabel `encounter` (dd/mm/YYYY H:i T)
- Tanggal Pemberian: `tanggal_pemberian ` dari tabel `imunisasi` (dd/mm/YYYY H:i T)
- Nama Vaksin      : `nama_vaksin ` dari tabel `imunisasi_referensi`
- Tenaga Medis     : `name` dari tabel `medical_personel`
- ID Immunization   : `id_immunization ` dari tabel `imunisasi`
- Status           : `status_imunisasi ` dari tabel `imunisasi`
- Opsi             : Menampilkan Dropdown Detail, Edit, Hapus (Setiap opsi disertai icon bootstrap yang relevan)

**Cara Text Record Ditampilkan :**
- Panjang text yang ditampilkan maksimal 20 karakter. 
- Jika lebih, potong dan tambahkan titik tiga (...) di belakang. 
- Tampilkan record lengkapnya pada atribut `title`.

**Nama Vaksin  :**
- Nama vaksin diambil dari tabel `imunisasi_referensi`
- Jika sudah dihapus (Hard) maka tampilkan dari tabel `imunisasi`

**Tenaga Medis  :**
- Nama Tenaga Medis diambil dari tabel `medical_personel`
- Jika sudah dihapus (Hard) maka tampilkan dari tabel `imunisasi`

## Modal Tambah
- Memilih/Mencari Pasien
- Memilih/Mencari Kunjungan
- Memilih/Mencari jenis vaksin
- Tampilkan rincian informasi `imunisasi_referensi` yang dipilih dalam `alert-success`
- Mengisi tanggal dan jam pemberian (Default tanggal dan jam sekarang)
- Memilih status imunisasi (`completed` atau `not-done`) status `entered-in-error` hanya ada pada edit.
- Mengisi Dosis ke
- Mengisi Nomor Batch
- Mengisi produsen vaksin
- Memilih/Mencari Body Site
- Tampilkan rincian bodysite yang terpilih dalam `alert-success`
- Memilih/Mencari medical personel
- Mengisi Catatan
- Mengisi Form `id_immunization`
- Ada checkbox Kirim ke satusehat; bila dicentang, maka form tersebut menjadi kosong dan readonly.

## Proses Tambah
- Sistem melakukan validasi mandatory
- Validasi duplikat data vaksin yang sama dan dosis yang sama tidak diinput pada hari yang sama.
- Sistem melakukan validasi format dan tipe data
- Sanitasi
- Simpan di database
## Modal Edit
Form Edit hampir sama dengan form tambah.
## Proses Edit
Mencatat waktu dan user yang melakukan perubahan.
## Modal Detail
Modal detail menampilkan informasi
- Informasi Pasien
- Informasi Kunjungan
- Informasi Referensi Imunisasi
- Informasi Imunisasi
- Informasi Body Site
- Informasi Medical Personel
- Informasi Catatan
- Metadata
## Modal Hapus
Modal hapus menampilkan preview detail :
- Informasi Referensi Imunisasi
- Informasi Imunisasi
- Redaksi konfirmasi hapus : Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?
## Proses Hapus
 Delete record dari database, update data satusehat jika `id_immunization` ada

## Modal Export
- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel `imunisasi`.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan memuat semua informasi imunisasi pasien (termasuk kode vaksin dari referensi) beserta metadata.

## Modal Detail Immunization (Satusehat)
- Jika data tabel sudah memiliki `id_immunization` maka tampilkan dalam bentuk text hijau dan dapat di click
- Ketika di click menampilkan modal Detail Immunization (Satusehat)
- Menampilkan semua parameter dari satusehat

## Modal Kirim Immunization (Satusehat)
- Jika data table belum memiliki `id_immunization` maka tampilkan badge warning "Kirim".
- Ketika di click akan menampilkan modal informasi parameter yang akan dikirim ke satusehat.
- Tampilkan alert-danger jika data tidak lengkap (tidak layak satusehat)
- Tampilkan alert-success jika data sudah lengkap (layak satusehat)
- Click submit, maka sistem akan mengirim data ke satusehat

---

# Rencana Pengembangan (diperbarui sesuai jawaban K1–K16)

Catatan: rencana ini disusun dari `DB/schema.sql`, `DB/service_feature.json`, database lokal, pola fitur Rekam Medis yang sudah ada (ProcedureResume dan ConditionResume), fitur Referensi Imunisasi (`_Page/ImunisasiReference`), serta dokumentasi SATUSEHAT: [resource Immunization](https://satusehat.kemkes.go.id/platform/docs/id/fhir/resources/immunization/), [playbook Imunisasi](https://satusehat.kemkes.go.id/platform/docs/id/interoperability/imunisasi-new/), [katalog API Immunization](https://satusehat.kemkes.go.id/platform/docs/id/api-catalogue/integrations/apis/immunization/), dan [lampiran terminologi Imunisasi](https://satusehat.kemkes.go.id/platform/docs/id/terminology/lampiran-terminologi/imunisasi-new/). Halaman-halaman itu panjang dan sebagian hanya terbaca sebagai ringkasan; bagian yang belum pasti sudah diputuskan lewat K1–K16 (ringkasan di bagian K).

## A. Temuan Awal
1. **Izin akses** (`feature_category: Imunisasi`, `service_feature.json`): `List`, `Tambah`, `Detail`, `Edit`, `Hapus`, dan `Export Imunisasi`. Tidak ada izin Import. Di database lokal baru ada `List Imunisasi` dan `Tambah Imunisasi`. Nama izin sudah tidak bentrok lagi dengan kategori Imunisasi Reference (catatan M pada `ImunisasiReference.md` sudah teratasi).
2. **Tabel `imunisasi`** (0 data):
   - Wajib di database: `patientId`, `encounterId`, `nama_vaksin` (FK ke `imunisasi_referensi.nama_vaksin`), `tanggal_pemberian`, `status_imunisasi` (`completed`, `entered-in-error`, `not-done`; default `completed`), `MedicalPersonelName`, `CreateAt`.
   - Opsional: `id_immunization`, `id_imunisasi_referensi`, `dosis_ke` (**int**), `nomor_batch`, `tanggal_kedaluwarsa` (date, ditambahkan sesuai K1), `produsen_vaksin`, `body_site_nama/display/code/system` (salinan teks, tanpa ID body site), `medicalPersonelId`, `catatan`, `UpdateAt`, `UpdateBy`.
   - Relasi: pasien dan kunjungan `ON DELETE CASCADE`; tenaga medis dan `id_imunisasi_referensi` `ON DELETE SET NULL`; `nama_vaksin` `ON DELETE RESTRICT ON UPDATE CASCADE`.
3. **Nama vaksin dan tenaga medis "jika sudah dihapus (Hard)"** (spesifikasi):
   - Referensi yang sudah dipakai tidak dapat dihapus hard (`RESTRICT`, juga dicegah fitur Referensi Imunisasi), dan mengganti namanya ikut memperbarui `imunisasi.nama_vaksin`. Jadi nama dari `imunisasi` praktis selalu sama dengan referensi; fallback tetap dibuat (`COALESCE`).
   - Tenaga medis yang dihapus hard membuat `medicalPersonelId` menjadi NULL; nama diambil dari `imunisasi.MedicalPersonelName`. Nama di `medical_personel` diambil dari kolom `name` (spesifikasi sudah diperbaiki, K13).
4. **Body site** (61 data) seluruhnya memakai system SNOMED CT (`http://snomed.info/sct`), misalnya Lengan Atas Kiri `368208006`, Paha `68367000`. Contoh SATUSEHAT untuk `site` memakai `http://terminology.hl7.org/CodeSystem/v3-ActSite` (`LA`, Left Arm). Dikirim apa adanya sesuai system yang tersimpan (K3), sehingga kelak body site `v3-ActSite` juga dapat dipakai.
5. **SATUSEHAT Immunization** (yang terbaca utuh):
   - Endpoint `POST/PUT /fhir-r4/v1/Immunization[/:id]` dan `GET /Immunization/:id`. Contoh body lengkap tidak ada di halaman (dirujuk ke Postman). Tidak ada keterangan khusus untuk `entered-in-error` atau hapus.
   - Elemen wajib: `status`, `vaccineCode`, `patient`, `occurrenceDateTime`; playbook juga mewajibkan `encounter`, `recorded`, `primarySource`, dan `performer.actor`.
   - `lotNumber` dan `expirationDate` **wajib bila vaksin diberikan langsung oleh tenaga kesehatan**. Kolom `tanggal_kedaluwarsa` sudah ditambahkan pada tabel `imunisasi` (K1).
   - `vaccineCode` untuk pencatatan langsung memakai **tiga kode**: produk KFA (`http://sys-ids.kemkes.go.id/kfa`, format `93xxxxxx`), CVX group (`http://sys-ids.kemkes.go.id/kfa`, contoh `VG45`), dan CVX name (`http://hl7.org/fhir/sid/cvx`). CVX name wajib untuk DPT-HB-Hib, OPV, IPV, MR, dan MMR. Referensi Imunisasi hanya menyimpan KFA dan CVX name (K2).
   - Contoh lain: `route` (WHO ATC, `inj.intramuscular`), `doseQuantity` (UCUM `mL`), `performer.function` (`http://terminology.hl7.org/CodeSystem/v2-0443`, contoh `OP`), `reasonCode` (kategori imunisasi Kemenkes, contoh `IM-Rutin`/`IM-Ideal`), `protocolApplied.doseNumberPositiveInt` (wajib bila `protocolApplied` diisi) dan `targetDisease` (ICD-10), `manufacturer` (referensi Organization IHS), `location` (referensi Location). Daftar kode route, reasonCode, dan site tidak terbaca utuh.
   - Waktu dikirim dalam UTC (`+00:00`) dan tidak boleh sebelum 3 Juni 2014.

## B. Struktur File (`_Page/Imunisasi`, prefix `imunisasi*`, CSRF `csrf_imunisasi`)
| File | Fungsi |
|---|---|
| `Imunisasi.php` | Halaman: tombol Export, Filter, Tambah; card tabel tanpa garis pemisah; paging |
| `ModalImunisasi.php` | Modal Filter, Export, Tambah, Edit, Detail, Hapus, Detail Immunization (SATUSEHAT), Kirim, Respons SATUSEHAT, Detail Pasien, Detail Kunjungan, Detail Vaksin |
| `Imunisasi.js` | Tabel, filter, paging, Select2 (pasien, referensi aktif, body site, tenaga medis), pilihan kunjungan, form, modal |
| `Common.php` | Helper, query, filter, validasi, duplikat, resource dan pengiriman SATUSEHAT |
| `TabelImunisasi.php` | Baris tabel + metadata paging |
| `FormFields.php`, `FormTambahImunisasi.php`, `FormEditImunisasi.php` | Form vertikal (isi modal dapat digulir) |
| `ProsesTambahImunisasi.php`, `ProsesEditImunisasi.php` | Validasi, simpan, opsional kirim |
| `DetailImunisasi.php`, `DetailSatuSehatImunisasi.php` | Detail lokal dan detail resource dari SATUSEHAT (GET) |
| `FormHapusImunisasi.php`, `ProsesHapusImunisasi.php` | Preview dan hapus (hard) |
| `FormKirimImunisasi.php`, `ProsesKirimImunisasi.php` | Parameter, kelengkapan, dan pengiriman |
| `Select2Imunisasi.php`, `ListKunjungan.php`, `InfoReferensi.php`, `InfoBodySite.php` | Sumber data Select2, kunjungan pasien, dan alert-success rincian vaksin dan body site |
| `CountExport.php`, `ProsesExportImunisasi.php` | Export Excel |

Detail Pasien, Detail Kunjungan, dan Detail Vaksin memakai fragmen fitur yang sudah ada (`_Page/Pasien`, `_Page/Kunjungan`, `_Page/ImunisasiReference/DetailImunisasiReference.php`). Wiring: `_partial/RoutingPage.php`, `Modal.php`, `RoutingJs.php` (termasuk daftar Select2), `Head.php` (judul "Imunisasi"), dan README. Menu Rekam Medis → Immunization sudah mengarah ke `Page=Imunisasi`.

## C. Izin Akses (K6)
| Aksi | Izin |
|---|---|
| Halaman, tabel, filter | `List Imunisasi` |
| Tambah (termasuk Select2 dan daftar kunjungan) | `Tambah Imunisasi` |
| Detail, Detail Immunization (SATUSEHAT) | `Detail Imunisasi` |
| Edit, badge Kirim dan proses kirim | `Edit Imunisasi` |
| Hapus | `Hapus Imunisasi` |
| Export | `Export Imunisasi` |
| Detail Pasien / Detail Kunjungan / Detail Vaksin | `List Patient` / `Detail Encounter` / `Detail Imunisasi Reference` |

## D. Tabel Data
- Default `ORDER BY id_imunisasi DESC`; teks dipotong 20 karakter dengan `...` di belakang dan teks lengkap pada `title`.
- Kolom: No, No.RM (biru, detail pasien), Nama Pasien, Tanggal Kunjungan (biru, detail kunjungan; `d/m/Y H:i T` zona waktu pengguna), Tanggal Pemberian, Nama Vaksin (biru, detail vaksin; `COALESCE(referensi, imunisasi)`), Tenaga Medis (`COALESCE(medical_personel.name, imunisasi.MedicalPersonelName)`), ID Immunization (hijau dan dapat diklik bila terisi; bila kosong badge kuning "Kirim" dengan ikon `bi-send`), Status (badge: `completed` hijau "Selesai", `not-done` abu-abu "Tidak Diberikan", `entered-in-error` merah "Salah Input"), Opsi (dropdown Detail `bi-eye`, Edit `bi-pencil-square`, Hapus `bi-trash3`).
- Filter (K16, disetujui): jumlah baris, dasar urutan, tipe urutan, status imunisasi, status ID Immunization (terkirim/belum), rentang tanggal pemberian (tanggal lokal pengguna), dasar pencarian (No.RM, Nama Pasien, Nama Vaksin, Tenaga Medis, Nomor Batch), dan kata kunci.

## E. Form Tambah / Edit (vertikal)
1. Pasien (Select2, infinite scroll 10 data) → Kunjungan (select option kunjungan milik pasien). Pada edit, pasien dan kunjungan tampil readonly dan tidak dapat diubah (sama dengan fitur Rekam Medis lain).
2. Jenis Vaksin (Select2 referensi **Active** saja; pada edit referensi lama tetap tampil walau sudah Deleted) → rincian referensi (Nama, Kode CVX, Kode KFA, Display, System, Target Penyakit) dalam `alert-success`; bila Kode CVX/KFA kosong, tampil keterangan bahwa data belum layak kirim SATUSEHAT.
3. Tanggal dan jam pemberian (wajib, default sekarang pada zona waktu pengguna, disimpan UTC).
4. Status: tambah `completed`/`not-done`; edit menambah `entered-in-error`.
5. Dosis ke (bilangan bulat ≥ 1, opsional; K4), Nomor Batch (maks. 255), Tanggal Kedaluwarsa (date, opsional; K1), Produsen Vaksin (maks. 255, hanya disimpan lokal; K11).
6. Body Site (Select2 tabel `body_site`, opsional) → rincian (nama, display, kode, system) dalam `alert-success`; nilainya disalin ke kolom `body_site_*`.
7. Tenaga Medis (Select2 `medical_personel` yang tidak berstatus Dihapus, wajib karena `MedicalPersonelName` NOT NULL; K7). Nama disalin ke `MedicalPersonelName`.
8. Catatan (textarea, maks. 2.000 karakter).
9. ID Immunization (maks. 255) dan checkbox "Kirim ke SATUSEHAT": bila dicentang, isian ID dikosongkan dan readonly. Pada edit data yang sudah memiliki ID, checkbox berarti memperbarui resource (PUT).

## F. Validasi (server)
- CSRF; trim; teks kosong disimpan NULL.
- Kunjungan harus milik pasien; referensi harus Active (pada edit referensi lama tetap diterima); tenaga medis tidak berstatus Dihapus (pada edit tenaga medis lama tetap diterima); body site harus ada di tabel.
- Waktu pemberian: tidak sebelum 3 Juni 2014 dan tidak sebelum waktu pendaftaran kunjungan; boleh sesudahnya, termasuk pada hari-hari berikutnya untuk pasien rawat inap; waktu di masa depan ditolak (K8).
- Tanggal kedaluwarsa: tanggal valid (`YYYY-MM-DD`) bila diisi.
- Status sesuai daftar (tambah tanpa `entered-in-error`); dosis bilangan bulat 1–(batas `int unsigned`).
- ID Immunization manual: huruf, angka, dan tanda hubung (UUID), unik.
- Duplikat (K5): pasien sama + vaksin sama + dosis sama (dosis kosong dianggap sama dengan dosis kosong) pada hari yang sama (hari dihitung pada zona waktu pengguna dari `tanggal_pemberian`) ditolak (HTTP 409); data `entered-in-error` tidak dihitung. Penyimpanan dikunci per pasien (`GET_LOCK`).
- Edit mencatat `UpdateAt` (UTC) dan `UpdateBy`.

## G. Detail (izin `Detail Imunisasi`)
Segmen: Informasi Pasien, Informasi Kunjungan, Informasi Referensi Imunisasi, Informasi Imunisasi (waktu pemberian, status, dosis, batch, produsen, ID Immunization), Informasi Body Site, Informasi Tenaga Medis (nama, NIK disensor, ID Practitioner), Catatan, dan Metadata (dibuat/diubah, zona waktu pengguna, nama akun).

## H. Hapus (hard, izin `Hapus Imunisasi`)
- Modal: ringkasan Informasi Referensi Imunisasi dan Informasi Imunisasi + redaksi "Data yang anda hapus tidak dapat dikembalikan lagi. Apakah anda yakin akan menghapus data ini?".
- Bila memiliki ID Immunization: resource diambil (GET), `status` diubah menjadi `entered-in-error`, lalu dikirim (PUT); bila SATUSEHAT gagal, penghapusan dibatalkan (pola Procedure Resume, K10). Lalu record lokal dihapus.

## I. Export (izin `Export Imunisasi`)
- Modal: "Jumlah Data" dan angka total baris tabel `imunisasi` (`<h3>`, di tengah).
- Excel (PhpSpreadsheet) seluruh baris tanpa filter: pasien (No.RM, nama), kunjungan (kode, tanggal), vaksin (nama, Kode CVX, Kode KFA), waktu pemberian, status, dosis, batch, tanggal kedaluwarsa, produsen, body site (nama, kode, system), tenaga medis, catatan, ID Immunization, dan metadata; waktu pada zona waktu pengguna (K15).

## J. Resource SATUSEHAT (K1–K4, K9, K11, K12)
| Elemen | Sumber |
|---|---|
| `identifier` | `http://sys-ids.kemkes.go.id/immunization/{Organization ID}`, `use: official`, value `id_imunisasi` |
| `status` | `status_imunisasi` |
| `vaccineCode.coding` | KFA (`http://sys-ids.kemkes.go.id/kfa`, `kode_kemenkes`, display `display_vaksin`) dan CVX name (`system_vaksin` atau `http://hl7.org/fhir/sid/cvx`, `kode_cvx`); `text` = nama vaksin; cukup salah satu kode (K2) |
| `patient` / `encounter` | `Patient/{IHS pasien}` / `Encounter/{ID Encounter kunjungan}` |
| `occurrenceDateTime` / `recorded` | `tanggal_pemberian` / `CreateAt` (UTC `+00:00`) |
| `primarySource` | `true` (dicatat langsung oleh faskes) |
| `lotNumber` | `nomor_batch` |
| `expirationDate` | `tanggal_kedaluwarsa` (`YYYY-MM-DD`) bila terisi (K1) |
| `site` | body site tersimpan apa adanya (system, code, display) (K3) |
| `performer` | `actor` = `Practitioner/{id_practitioner}` dan `function` (`AP`/`OP`, `http://terminology.hl7.org/CodeSystem/v2-0443`) dipilih saat mengirim, tidak disimpan (revisi K12, lihat L) |
| `reasonCode` | kategori imunisasi (`immunization-reason`) dipilih saat mengirim, tidak disimpan; untuk kategori rutin ditambah waktu pemberian (`immunization-routine-timing`, `IM-Ideal`/`IM-Kejar`) sebagai coding kedua pada `reasonCode` yang sama (lihat L) |
| `note` | `catatan` |
| `protocolApplied` | `doseNumberPositiveInt` = `dosis_ke` bila terisi; `targetDisease` tidak dikirim karena `target_penyakit` teks bebas, bukan ICD-10 (K4) |
| `manufacturer`, `route`, `doseQuantity`, `reasonCode`, `location`, `statusReason` | tidak dikirim (tidak ada kolom / bukan referensi) (K9, K11) |

Kelengkapan sebelum kirim (alert-danger + tombol nonaktif bila kurang, alert-success bila siap): IHS pasien, ID Encounter kunjungan, minimal satu kode vaksin (KFA atau CVX), tenaga medis dengan ID Practitioner, kredensial SATUSEHAT aktif dengan Organization ID, serta Nomor Batch dan Tanggal Kedaluwarsa untuk status `completed` (wajib bila vaksin diberikan langsung oleh nakes; untuk `not-done` tidak diwajibkan, K9). Kirim dari form Tambah/Edit diperiksa sebelum data disimpan; bila kurang, seluruh proses dibatalkan. Bila SATUSEHAT menolak, data lokal tetap tersimpan dan respons lengkap ditampilkan. Pengiriman dikunci per data (`GET_LOCK`).

## K. Ringkasan Keputusan
| Kode | Keputusan | Diterapkan di |
|---|---|---|
| K1 | Kolom `tanggal_kedaluwarsa` (date) sudah ditambahkan; diisi di form dan dikirim sebagai `expirationDate` | A, E, F, I, J |
| K2 | Data layak kirim cukup dengan salah satu kode vaksin (KFA atau CVX name) | J |
| K3 | Body site dikirim apa adanya sesuai system tersimpan (SNOMED sekarang, `v3-ActSite` bila kelak ditambahkan) | A, J |
| K4 | Dosis angka ≥ 1 (opsional) → `protocolApplied.doseNumberPositiveInt`; `targetDisease` tidak dikirim | E, J |
| K5 | Duplikat: pasien + vaksin + dosis + hari pemberian (zona waktu pengguna) sama; `entered-in-error` diabaikan; dosis kosong = dosis kosong | F |
| K6 | Izin sesuai tabel C | C |
| K7 | Tenaga medis wajib, semua kategori yang tidak berstatus Dihapus | E |
| K8 | Waktu pemberian tidak boleh sebelum waktu kunjungan, boleh sesudahnya (pasien rawat inap), dan tidak boleh di masa depan | F |
| K9 | `not-done` dikirim tanpa `statusReason`; Nomor Batch dan Tanggal Kedaluwarsa tidak diwajibkan untuk `not-done` | J |
| K10 | Hapus data terkirim: GET → `entered-in-error` → PUT; bila gagal, hapus dibatalkan | H |
| K11 | Produsen vaksin hanya disimpan lokal | E, J |
| K12 | ~~`performer.function` tidak dikirim~~ Direvisi: SATUSEHAT menolak tanpa `function` (rule 10307) dan tanpa `reasonCode` (rule 10105); keduanya kini dipilih saat mengirim | J, L |
| K13 | Salah tulis spesifikasi diperbaiki (judul, "imunisasi", "Ada checkbox", `id_immunization`, kolom `name`) | Spesifikasi |
| K14 | Nama Vaksin di tabel membuka detail dari fitur Referensi Imunisasi | D |
| K15 | Export memuat seluruh informasi imunisasi pasien beserta kode vaksin dan metadata | I |
| K16 | Filter sesuai bagian D | D |

## Jawaban Atas Keputusan
- K1 : Saya sudah menambahkan kolom `tanggal_kedaluwarsa`
- K2 : Salah satu saja
- K3 : Ya, Setuju, Karena tidak menutup kemungkinan tabel body_site nanti menyertakan juga `v3-ActSite`
- K4 : Ya, Setuju
- K5 : Ya, Setuju
- K6 : Ya, Setuju
- K7 : Ya, setuju
- K8 : Tidak boleh kurang dari waktu kunjungan, namun boleh lebih dari waktu kunjungan. Karena kemungkinan pasien rawat inap mendapatkan vaksin.
  - Lanjutan: pemberian di masa depan tidak boleh (ditolak).
- K9 : Ya, setuju
- K10 : Ya, setuju
- K11 : Ya, setuju
- K12 : Tidak dikirim
- K13 : Ya saya salah tulis, tolong perbaiki agar konsisten
- K14 : Ya, setuju
- K15 : Ya itu saya salah tulis
- K16 : Ya, setuju

## L. Revisi Setelah Uji Kirim (peran tenaga medis dan kategori imunisasi)
- SATUSEHAT menolak pengiriman: `Element not found: Immunization.reasonCode (RuleNumber: 10105)` dan `Performer function must contains code AP or OP (RuleNumber: 10307)`.
- Permintaan pengguna: form Peran Tenaga Medis dan Kategori Imunisasi tampil di modal Tambah dan Edit hanya bila checkbox kirim dicentang, serta di modal Kirim. Nilainya tidak disimpan di database, hanya dipakai untuk pengiriman.
- Peran tenaga medis: `AP` (Administering Provider, yang menyuntikkan) atau `OP` (Ordering Provider, yang meminta); default `AP`.
- Kategori imunisasi (Lampiran 3 Terminologi Imunisasi, `http://terminology.kemkes.go.id/CodeSystem/immunization-reason`): IM-Dasar, IM-Baduta, IM-SD, IM-WUS, IM-Tambahan, IM-Khusus, IM-Pilihan.
- Imunisasi rutin wajib disertai klasifikasi waktu pemberian (`http://terminology.kemkes.go.id/CodeSystem/immunization-routine-timing`): `IM-Ideal` ("Imunisasi Ideal") atau `IM-Kejar` ("Imunisasi Kejar", kode dari pengguna). Sesuai contoh dari pengguna, coding ini menjadi coding kedua di dalam `reasonCode[0].coding`, setelah coding kategori.
