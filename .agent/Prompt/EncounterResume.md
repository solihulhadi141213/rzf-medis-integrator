# Encounter Resume
Merupakan fitur yang berfungsi mempermudah pengguna mengetahui apakah sebuah encounter sudah terkirim ke satusehat atau belum dengan ciri adanya record pada kolom `satuSehatCode` pada tabel `encounter`.
Fitur ini berfungsi bagi user yang tidak memiliki ijin akses ke halaman kunjungan, namun memilikii tugas untuk mengirim kunjungan ke encounter satusehat.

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
Ijin Akses fitur ini menggunakan `feature_category: Encounter Resume` sesuai yang tertulis pada `DB/service_feature.json`

## Persiapan
- Pastikan fitur ditulis di `_Page/EncounterResume`
- Membuat halaman utama di `_Page/EncounterResume/EncounterResume.php` yang berisikan :
  - Tombol Filter
  - Card Tabel Data 
  - Pagging

- Membuat tampilan modal `_Page/EncounterResume/ModalEncounterResume.php` yang berisikan :
  - Modal Form Filter
  - Modal Detail
  - Modal Update

- Membuat script Jquery/Javascript `_Page\EncounterResume\EncounterResume.js` yang berfungsi :
  - Handdle tampilan tabel, filter dan pagging.
  - Handle tampilan detail.
  - Handdle form update data dan submit update data.
  - Handdle notifikasi toast setiap proses berhasil.

- Membuat Script PHP untuk :
  - Menampilkan baris tabel data.
  - Menampilkan detail, form update dan proses submit update.

## Keamanan
- Lakukann sanitasi data baik pada saat select, insert, update.

## Style
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

## Validasi
Pada proses update dengan keputusan mengirim data ke resource satusehat, sistem melakukan pemeriksaan kelengkapan data terlebih dulu apakah data sudah layak dikirim atau tidak.
Jika data belum layak, maka sistem memberitahu, data apa saja yang belum ada dan harus dilengkapi.

## Data Tabel Encounter Resume
- Secara default, urutkan data berdasarkan ID primary key secara descanding.
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.
- Berikut ini kolom yang ditampilkan :
  - No           : Nomor Urut Data
  - No.RM        : `noMedicalRecord` (text dapat di click dan menampilkan detail pasien)
  - ID IHS        : `satuSehatCode` dari tabel `patient` 
  - Nama Pasien  : `name`
  - Tanggal      : `registrationDatetime` (dd/mm/YYYY HH:ii T) menggunakan zona waktu lokal user.
  - Tujuan       : `destination` (kode tujuan dan artinya)
  - Poliklinik   : `polyclinicId ` Menampilkan nama Poli
  - Kelas/Ruangan: `inpatientClassId`/`inpatientRoomId ` Menampilkan nama kelas dan ruangan
  - ID Encounter     : `satuSehatCode`
  - Status       : `status` (Badge/Lbael status)
- Panjang karakter yang ditampilkan maksimal 20 karakter, jika lebih maka potong dan tambahkan titik tiga (...) dan tampilkan record lengkapnya pada atribut title.

**Keterangan Lain :**
- Pada Kolom `ID IHS`, jika `satuSehatCode` pad tabel `patient` kosong maka tampilkan badge danger `No ID` + icon panah ke atas kanan dan dapat di click menampilkan modal form untuk melengkapi `satuSehatCode` pada tabel `patient`.
- Pada Kolom `Tanggal` jika di click akan menampilkan detail kunjungan.
- Pada kolom `ID Encounter`, jika kosong maka tampilkan badge danger `No ID` + icon panah ke atas kanan dan dapat di click menampilkan modal form untuk mengirim data kunjungan ke encounter satusehat.

## Modal Update Encounter Resume
Menampilkan modal form untuk mendapatkan `satuSehatCode` dari satusehat dan menempelkannya pada tabel `encounter`. 
Ketika modal muncul, sistem menampilkan form yang terdiri dari :
- No.RM : Terisi sesuai data yang dipilih
- ID IHS : `satuSehatCode` dari tabel `patient`
- Nama Pasien : `name` dari tabel `patient`
- Tanggal/Jam : `registrationDatetime` dari tabel `encounter`

## Modal Update Patient
Menampilkan modal form update ID IHS berisikan :
- Informasi :
  - No.RM
  - NIK Pasien
  - Nama Pasien
- Form :
  - Input Text ID IHS (`satuSehatCode` dari tabel `patient`)
  - Tombol Cari (Mencari ID IHS Pasien dari satusehat berdasarkan NIK)
  - Jika ditemukan maka sistem menempelkan nilai ID IHS pada form dan menampilkan rincian lainnya dalam alert-success di bawahnya.
  - Jika tidak ditemukan menampilkan alert danger dan keterangan.
Ketika submit, sistem memperbaharui data pada tabel `patient` dan reload tabel 
---

# Rencana Pengembangan [Rekomendasi]
Bagian ini ditulis berdasarkan pemeriksaan `DB/schema.sql`, `DB/service_feature.json`, dan kode fitur Kunjungan (`_Page/Kunjungan`) serta Pasien (`_Page/Pasien`). Semua yang bertanda **[Rekomendasi]** adalah usulan dan dapat disesuaikan. Keputusan yang perlu dijawab ada di bagian akhir (**K1–K10**).

## Fakta Sistem Saat Ini
- Izin kategori `Encounter Resume` di `service_feature.json` ada 4:
  | Izin | Endpoint tercatat | Keterangan |
  |---|---|---|
  | `List Encounter Resume` | `TabelEncounterResume.php` | Daftar encounter |
  | `Send Encounter Resume` | `ProsesSendEncounterResume.php` | Kirim encounter baru (POST) |
  | `Update Encounter Resume` | `ProsesEditEncounterResume.php` | Perbarui encounter yang sudah punya ID (PUT) |
  | `Detail Encounter Resume` | `DetailEncounterResume.php` | Detail dari resource Encounter SATUSEHAT berdasarkan `satuSehatCode` |
- **Tidak ada izin untuk memperbarui ID IHS pasien** di kategori ini (lihat K1).
- Menu `Rekam Medis → Encounter` sudah mengarah ke `Page=EncounterResume`, tetapi route, modal, JS, dan judul halaman belum didaftarkan di `_partial/`.
- Fitur Kunjungan sudah memiliki fungsi kirim `encounterSendSatusehat()` (POST/PUT resource Encounter, lalu menyimpan ID ke `encounter.satuSehatCode`) di `_Page/Kunjungan/Common.php`. Data yang dipakai:
  - ID IHS pasien (`patient.satuSehatCode`)
  - DPJP: `encounter_performer` bertipe `ATND` terakhir → `medical_personel.id_practitioner`
  - Lokasi: `inpatient_bed.satuSehatCode`, bila tidak ada memakai `polyclinic.satuSehatCode`
  - `organizationId` dari kredensial SATUSEHAT aktif (tabel `satusehat`)
  - `status`, `destination`, `priority`, `registrationDatetime`, `EncounterCode`
- Fungsi pemeriksaan bawaan Kunjungan (`encounterCheckSatusehatPrerequisites`) berhenti pada kekurangan pertama, sedangkan spesifikasi meminta **semua** kekurangan ditampilkan sekaligus.
- Fitur Pasien sudah memiliki pencarian IHS berdasarkan NIK (`SearchPatientByNik.php`): identifier `nik`, atau `nik-ibu` untuk pasien bayi, dan bila kandidat lebih dari satu pengguna memilih salah satu. Endpoint itu memakai izin `Search Patient By NIK` milik fitur Pasien.
- Kolom `patient.satuSehatCode` varchar(50), `encounter.satuSehatCode` varchar(50).

## Struktur File [Rekomendasi]
| File | Fungsi | Izin |
|---|---|---|
| `EncounterResume.php` | Halaman utama: tombol Filter, card tabel (tanpa garis pemisah), paging | `List Encounter Resume` |
| `ModalEncounterResume.php` | Modal Filter, Detail Kunjungan, Detail Pasien, Detail SATUSEHAT, Kirim/Update Encounter, Update IHS Pasien | sesuai modal |
| `EncounterResume.js` | Tabel, filter, paging, modal, submit, toast | - |
| `Common.php` | Helper fitur; memakai ulang `_Page/Kunjungan/Common.php` (yang juga memuat `_Page/Pasien/Common.php`) | - |
| `TabelEncounterResume.php` | Baris tabel + metadata paging | `List Encounter Resume` |
| `FormDetailKunjungan.php` | Detail kunjungan (lokal) saat Tanggal diklik | lihat K3 |
| `FormDetailPasien.php` | Detail pasien saat No.RM diklik | lihat K2 |
| `DetailEncounterResume.php` | Detail resource Encounter dari SATUSEHAT (GET) | `Detail Encounter Resume` |
| `FormSendEncounterResume.php` | Isi modal kirim/update: info + daftar kelengkapan | `Send` / `Update Encounter Resume` |
| `ProsesSendEncounterResume.php` | Kirim encounter baru (POST) | `Send Encounter Resume` |
| `ProsesEditEncounterResume.php` | Perbarui encounter yang sudah punya ID (PUT) | `Update Encounter Resume` |
| `FormUpdatePasien.php` | Isi modal Update IHS pasien | lihat K1 |
| `ProsesCariIhs.php` | Cari IHS berdasarkan NIK ke SATUSEHAT | lihat K1 |
| `ProsesUpdatePasien.php` | Simpan `patient.satuSehatCode` | lihat K1 |

Pendaftaran: `_partial/RoutingPage.php`, `_partial/Modal.php`, `_partial/RoutingJs.php`, judul di `_partial/Head.php`. Fitur ini tidak memakai Select2.

## Tabel Data [Rekomendasi]
- Query: `encounter` JOIN `patient`, LEFT JOIN `polyclinic`, `inpatient_class`, `inpatient_room`. Default `ORDER BY encounterId DESC`.
- Kolom sesuai spesifikasi:
  - **No.RM**: tombol teks, membuka Detail Pasien.
  - **ID IHS**: bila ada tampil teks biasa; bila kosong tampil badge danger `No ID` + `bi-arrow-up-right`, dapat diklik membuka Modal Update Pasien (hanya bila pengguna punya izin K1; tanpa izin badge tidak dapat diklik).
  - **Tanggal**: `dd/mm/YYYY HH:ii T` zona waktu pengguna, tombol teks membuka Detail Kunjungan.
  - **Tujuan**: `kode - arti`, misalnya `AMB - Rawat Jalan`.
  - **Poliklinik**: `polyclinicName` atau `-`.
  - **Kelas/Ruangan**: `inpatientClassName / inpatientRoomName` atau `-`.
  - **ID Encounter**: bila kosong badge danger `No ID` + `bi-arrow-up-right`, membuka Modal Kirim (izin `Send Encounter Resume`). Bila ada, teks hijau dapat diklik membuka Detail SATUSEHAT (izin `Detail Encounter Resume`), lihat K4.
  - **Status**: badge sesuai `encounterStatusBadge()` milik Kunjungan agar warnanya sama.
- Teks dipotong 20 karakter + `...`, teks lengkap di atribut `title`.
- Tidak ada kolom Opsi (spesifikasi tidak memintanya), lihat K8.

## Filter [Rekomendasi]
Spesifikasi belum merinci isi filter. Usulan:
- Batas data (5/10/25/50/100/250/500), dasar urutan (Terbaru, No.RM, Nama Pasien, Tanggal), tipe urutan.
- **Status Kirim**: Semua / Sudah ada ID Encounter / Belum ada ID Encounter. Filter terpenting untuk tujuan fitur ini.
- **ID IHS Pasien**: Semua / Ada / Belum ada.
- Tujuan kunjungan, status kunjungan.
- Rentang tanggal kunjungan (dari–sampai, tanggal lokal pengguna dikonversi ke UTC).
- Kata kunci: No.RM, nama pasien, kode kunjungan, ID Encounter.

## Modal Kirim / Update Encounter [Rekomendasi]
- Satu modal untuk dua mode:
  - **Kirim** (ID Encounter kosong): POST, izin `Send Encounter Resume`.
  - **Update** (ID Encounter ada): PUT dengan ID yang sama, izin `Update Encounter Resume`. Dibuka dari tombol di modal Detail SATUSEHAT.
- Isi (readonly) sesuai spesifikasi: No.RM, ID IHS, Nama Pasien, Tanggal/Jam. Ditambah (K5): Kode Kunjungan, Tujuan, Lokasi (poli/bed), DPJP, Status.
- **Daftar kelengkapan** tampil saat modal dibuka, setiap item bertanda ✔/✖:
  1. Pasien memiliki ID IHS
  2. Kunjungan memiliki DPJP (`encounter_performer` tipe `ATND`)
  3. DPJP memiliki ID Practitioner (`id_practitioner`)
  4. Tempat tidur atau poliklinik memiliki ID Location SATUSEHAT
  5. Tanggal pendaftaran terisi (`registrationDatetime` boleh NULL di skema)
  6. Kredensial SATUSEHAT aktif memiliki Organization ID
- Tombol Kirim nonaktif selama ada item ✖, dan pesan menyebut **semua** data yang harus dilengkapi beserta tempat melengkapinya (contoh: "ID IHS pasien belum ada — lengkapi lewat badge No ID pada kolom ID IHS").
- Saat submit, server memeriksa ulang daftar yang sama (tidak percaya pada tampilan), lalu memanggil `encounterSendSatusehat()` milik Kunjungan. Bila SATUSEHAT menolak, pesan error dari `issue` ditampilkan dan data lokal tidak berubah. Bila berhasil, `encounter.satuSehatCode` terisi, `updateAt/updateBy` diperbarui, toast hijau, tabel dimuat ulang.
- Encounter yang sudah punya ID tidak boleh dikirim ulang dengan POST (mencegah resource ganda di SATUSEHAT); server menolak bila ID sudah terisi saat proses Kirim.

## Modal Update Pasien (ID IHS) [Rekomendasi]
- Informasi: No.RM, NIK (lengkap atau tersensor, lihat K9), Nama Pasien.
- Input ID IHS (maks. 50 karakter, hanya huruf/angka/tanda hubung) + tombol **Cari**.
- Tombol Cari aktif bila NIK pasien 16 digit. Memakai identifier `nik`, atau `nik-ibu` bila pasien bayi (`isInfant = 1`), sama seperti fitur Pasien.
  - Ditemukan 1: ID ditempel ke input, rincian (ID, nama, tanggal lahir) tampil di `alert-success`.
  - Ditemukan >1 (misalnya bayi kembar): daftar kandidat tampil, pengguna memilih salah satu.
  - Tidak ditemukan / gagal: `alert-danger` dengan keterangan.
- Submit: validasi format, ID IHS tidak boleh dipakai pasien lain, lalu `UPDATE patient SET satuSehatCode, updateAt, updateBy`. Toast hijau dan tabel dimuat ulang.
- Bila pasien NIK-nya kosong, tombol Cari nonaktif dan ID IHS hanya dapat diisi manual.

## Detail [Rekomendasi]
- **Detail Kunjungan** (klik Tanggal): segmen Informasi Pasien, Informasi Kunjungan (kode, ID Encounter, tanggal, tujuan, prioritas, alasan, keluhan, poli/kelas/ruang/bed, status), DPJP, Metadata.
- **Detail Pasien** (klik No.RM): identitas ringkas pasien.
- **Detail SATUSEHAT** (klik ID Encounter): ringkasan lokal di atas, resource Encounter hasil GET di bawah (id, identifier, status, class, subject, participant, period, location, serviceProvider, lastUpdated). Bila pengguna punya `Update Encounter Resume`, tersedia tombol "Perbarui di SATUSEHAT" yang membuka Modal Update.

## Keamanan dan Konsistensi
- Semua query memakai prepared statement, input disanitasi, output di-escape, token CSRF khusus fitur, pesan JSON berbahasa Inggris.
- ID yang dikirim ke SATUSEHAT selalu diambil dari database, bukan dari input klien.
- Proses kirim mengunci baris encounter (`SELECT ... FOR UPDATE` sebelum memanggil SATUSEHAT tidak dianjurkan karena panggilan jaringan lama); usulan: cek ulang `satuSehatCode` tepat sebelum kirim dan sebelum menyimpan ID untuk mencegah kirim ganda dari dua pengguna.

## Keputusan yang Perlu Dikonfirmasi
- **K1 — Izin Update IHS Pasien.** Kategori `Encounter Resume` tidak punya izin untuk mengubah data pasien maupun mencari IHS. Pilihan:
  - (a) Memakai izin `Send Encounter Resume` (pengguna yang bertugas mengirim encounter otomatis boleh melengkapi IHS pasien). Tanpa perubahan `service_feature.json`.
  - (b) Memakai izin fitur Pasien (`Update Patient` + `Search Patient By NIK`). Bertentangan dengan tujuan fitur bagi pengguna tanpa akses halaman lain.
  - (c) Menambah izin baru, misalnya `Update Patient IHS Encounter Resume`, ke `service_feature.json` (perlu izin Anda karena mengubah daftar fitur dan pengaturan level akses).
  - Rekomendasi: **(a)**, kecuali Anda ingin memisahkan tugasnya, maka (c).
- **K2 — Detail Pasien.** Fragmen detail fitur Pasien mensyaratkan izin `List Patient`, yang kemungkinan tidak dimiliki pengguna fitur ini. Rekomendasi: fragmen sendiri di `_Page/EncounterResume` dengan izin `List Encounter Resume`. Data yang tampil: No.RM, ID IHS, NIK, nama, gender, tanggal lahir, usia, status rekam medis. Mohon konfirmasi apakah NIK ditampilkan lengkap.
- **K3 — Detail Kunjungan.** Fragmen detail Kunjungan mensyaratkan `Detail Encounter`. Rekomendasi sama: fragmen sendiri dengan izin `List Encounter Resume`. Izin `Detail Encounter Resume` dipakai khusus untuk detail resource SATUSEHAT, sesuai deskripsinya.
- **K4 — Klik ID Encounter yang sudah terisi.** Spesifikasi hanya mengatur kondisi kosong. Rekomendasi: membuka Detail SATUSEHAT (izin `Detail Encounter Resume`), dan dari situ tombol Update (PUT).
- **K5 — Isi Modal Update.** Spesifikasi menyebut 4 field. Rekomendasi menambah Kode Kunjungan, Tujuan, Lokasi, DPJP, Status, dan daftar kelengkapan agar pengguna tahu apa yang akan dikirim.
- **K6 — Pemakaian ulang kode Kunjungan.** Rekomendasi: memanggil `encounterSendSatusehat()` dari `_Page/Kunjungan/Common.php` agar isi resource Encounter hanya didefinisikan di satu tempat. Fungsi daftar kelengkapan dibuat baru di `_Page/EncounterResume/Common.php`, sehingga fitur Kunjungan tidak diubah. Alternatifnya menyalin fungsi kirim (berisiko berbeda isi di kemudian hari).
- **K7 — Isi Filter.** Mohon konfirmasi usulan filter di atas, terutama filter Status Kirim dan rentang tanggal.
- **K8 — Kolom Opsi.** Spesifikasi tidak mencantumkan kolom Opsi. Rekomendasi: tidak dibuat; semua aksi lewat klik No.RM, Tanggal, ID IHS, dan ID Encounter.
- **K9 — Tampilan NIK** di Modal Update Pasien dan Detail Pasien: lengkap atau tersensor (fitur Kunjungan memakai NIK tersensor di tabel).
- **K10 — Status kunjungan tertentu.** Apakah kunjungan berstatus `cancelled` atau `entered-in-error` yang belum punya ID tetap boleh dikirim? Rekomendasi: tetap boleh (SATUSEHAT menerima status tersebut), tanpa pembatasan tambahan.

## Jawaban Keputusan
- **K1 — Izin Update IHS Pasien.** Cukup Gunakan ijin `Update Patient` untuk dapat melakukan proses ini. Secara filosofi, user dengan ijin masuk ke fitu encounter saja sudah berwenang melakukan perubahan IHS pasien.
- **K2 — Detail Pasien.** Gunakan ijin `List Patient` pada `"feature_category": "Patient"` saja. NIK jangan ditampilkan lengkap, gunakan bintang untuk sensor 3 digit di belakang.
- **K3 — Detail Kunjungan.** Gunakan ijin `Detail Encounter` pada `"feature_category": "Encounter"` saja. 
- **K4 — Klik ID Encounter yang sudah terisi.** akan menampilkan detail encounter dari satusehat.
- **K5 — Isi Modal Update.** tambahkan form lain yang mungkin dibutuhkan untuk mengirim data encounter ke satusehat.
- **K6 — Pemakaian ulang kode Kunjungan.** ya saya setuju dengan anda, reuse code dari fitur lain adalah jalan ninja.
- **K7 — Isi Filter.** Lihat fitur kunjungan, filter sebaiknya mengacu pada kolom yang ditampilkan.
- **K8 — Kolom Opsi.** Tidak perlu ada kolom Opsi karena proses tidak banyak.
- **K9 — Tampilan NIK** Sensor hanya pada tabel.
- **K10 — Status kunjungan tertentu.** Status kunjungan `cancelled` atau `entered-in-error` harus tetap bisa di kirim ke satusehat karena ini menyatakan bahwa data tersebut dibatalkan atau ada kesalahan dan satusehat perlu tahu dan sinkron.