# Schedule
Schedule merupakan fitur untuk mengelola jadwal praktek dokter.


## Instruksi Penting
Jujur, Tidak Mengira-ngira, Akurat, Presisi.

## Tahapan Pengembangan
Jika menemukan perubahan pada beberap file ini maka baca ulang dan pelajari.
- `.agentrules`                   : sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- `DB/service_feature.json`       : untuk memahami referensi ijin akses fitur.
- `.agent/Allergen.CodingRules.md`: untuk memahami aturan penulisan coding.
- `.agent/Allergen.CodingSkill.md`: untuk memahami kemampuan penulisan script yang benar.
- `DB/schema.sql`                 : untuk memahami struktur tabel pada database.

## Persiapan
- Pastikan fitur ditulis di `_Page/Schedule`
- Membuat halaman utama di `_Page/Schedule/Schedule.php` yang berisikan :
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data `Jadwal Dokter`
  - Pagging

- Membuat tampilan modal `_Page/Schedule/ModalSchedule.php` yang berisikan :
  - Form Filter
  - Tambah `Jadwal Dokter`
  - Detail `Jadwal Dokter`
  - Edit/Ubah `Jadwal Dokter`
  - Hapus `Jadwal Dokter`

- Membuat script Jquery/Javascript `_Page\Schedule\Schedule.js` yang berfungsi :
  - Handdle tampilan tabel, filter dan pagging.
  - Handdle form tambah data dan submit data.
  - Handdle form edit data dan submit edit data.
  - Handdform delete dan submit delete.
  - Handdle notifikasi toast setiap proses berhasil.
  - Handdle form select2.
- Membuat Script PHP untuk : 
  - Menampilkan baris tabel data.
  - Proses submit tambah, edit dan delete data.
  - Referensi data untuk select2.

**Tabel yang Terlibat :**
- `polyclinic`
- `medical_personel`
- `schedule`
- `account`

**Keamanan :**
- Lakukann sanitasi data baik pada saat select, insert, update.

**Style :**
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.


**Validasi**
- Lakukan Validasi pada saat tambah atau edit `timeStart` tidak boleh lebih besar sama dengan `timeFinish`.
- Data `medicalPersonelId` tidak boleh beririsan dengan jadwal yang sama.

## Tabel Data 
- Secara default, urutkan data berdasarkan ID primary key secara descanding. 
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.
- Berikut ini kolom yang ditampilkan :
  - No         : Nomor Urut Data
  - Poliklinik : Menampilkan `polyclinicName` dari tabel `polyclinic` melalui `polyclinicId`
  - Nama Dokter: Menampilkan `name` dari tabel `medical_personel` melalui `medicalPersonelId`
  - SN         : Berisikan nilai dari kolom `timeStart` berdasarkan `dayName`=`Monday`
  - SL         : Berisikan nilai dari kolom `timeStart` berdasarkan `dayName`=`Tuesday`
  - RB         : Berisikan nilai dari kolom `timeStart` berdasarkan `dayName`=`Wednesday`
  - KM         : Berisikan nilai dari kolom `timeStart` berdasarkan `dayName`=`Thursday`
  - JM         : Berisikan nilai dari kolom `timeStart` berdasarkan `dayName`=`Friday`
  - SB         : Berisikan nilai dari kolom `timeStart` berdasarkan `dayName`=`Saturday`
  - MG         : Berisikan nilai dari kolom `timeStart` berdasarkan `dayName`=`Sunday`
  - Masing-masing hari yang memiliki nilai jika di click akan menampilkan Dropdown Detail, Edit, Hapus
  - Jika tidak memiliki nilai maka akan menampilkan button btn-sm (+ Tambah) yang akan menampilkan modal form tambah jadwal, dengan form isian yang sudah menyesuaikan dengan koordinat yang dipilih.
- Batasi jumlah karakter Nama poliklinik dan nama dokter ditampilkan maksimal 30 karakter 
- Tampilkan karakter lengkap dalam atribut title="".

## Tambah Data
Form tambah data terdiri dari beberapa segment.
- Poliklinik    : Seletc2 (Pagging, search)
- Dokter        : Seletc2 (Pagging, search)
- Hari          : Seletc option
- Jam Mulai     : Input time
- Jam Selesai   : Input time
- Kuota Asuransi: Input number min=0 step=1
- Kuota Umum    : Input number min=0 step=1
Ketika submit, lakukan validasi agar tidak ada data yang beririsan.

## Edit Data
- Form Edit tidak jauh berbeda dengan form tambah.
- Tetap menggunakan select2 pada Poliklinik dan Dokter untuk mempermudah perubahan.

## Detail Data
- Menampilkan modal detail
- Menampilkan informasi jadwal praktek dokter berdasarkan database
  - Poliklinik
    - Kode Poliklinik
    - Nama Poliklinik
  - Dokter
    - Kode Dokter
    - Kategori
    - Nama Dokter
  - Jadwal
    - Hari
    - Jam Mulai
    - Jam Selesai
  - Kuota Pasien
    - Kuota Asuransi
    - Kuota Umum

## Hapus Data
- Modal hapus data menampilkan detail informasi Jadwal
- Dibawahnya kemudian terdapat redaksi konfirmasi hapus "Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakun akan menghapus data ini"
- Redaksi konfirmasi hapus dibungkus oleh alert-warning.

**Keterangan :**
Jika ada yang tidak jelas, atau ada yang perlu dikonfirmasi silahkan ajukan pertanyaan!
