# Medical Personel
Merupakan fitur untuk mengelola data master **Obat & Alkes** pada tabel `medication`.

## Instruksi Penting
Jujur, Tidak Mengira-ngira, Akurat, Presisi.

## Tahapan Pengembangan
Referensi Yang diperlukan
- `.agentrules`                   : sebagai aturan dasar pengembangan aplikasi secara keseluruhan.
- `DB/service_feature.json`       : untuk memahami referensi ijin akses fitur.
- `.agent/Allergen.CodingRules.md`: untuk memahami aturan penulisan coding.
- `.agent/Allergen.CodingSkill.md`: untuk memahami kemampuan penulisan script yang benar.
- `DB/schema.sql`                 : untuk memahami struktur tabel pada database.

## Persiapan
- Pastikan fitur ditulis di `_Page/Medication`
- Membuat halaman utama di `_Page/Medication/Medication.php` yang berisikan :
  - Tombol Dropdown Export/Import :
     - Export
     - Import
  - Tombol Filter
  - Tombol Tambah
  - Card Tabel Data `Obat & Alkes`
  - Pagging

- Membuat tampilan modal `_Page/Medication/ModalMedication.php` yang berisikan :
  - Form Export
  - Form Import
  - Form Filter
  - Tambah `Obat & Alkes`
  - Detail `Obat & Alkes`
  - Satuan `Obat & Alkes`
  - Harga `Obat & Alkes`
  - Edit/Ubah `Obat & Alkes`
  - Hapus (Soft) `Obat & Alkes`
  - Hapus (Hard) `Obat & Alkes`
  - Export `Obat & Alkes` dari database ke file excel

- Membuat script Jquery/Javascript `_Page\Medication\Medication.js` yang berfungsi :
  - Handdle tampilan tabel, filter dan pagging.
  - Handle tampilan detail, satuan dan harga.
  - Handdle form tambah data dan submit data.
  - Handdle form edit data dan submit edit data.
  - Handdform delete dan submit delete baik secara soft atau hard.
  - Handdle notifikasi toast setiap proses berhasil.
  - Handdle Proses Export
  - Handdle Proses Import
  - Handdle Proses Pencarian kfa dari satusehat berdasarkan nama obat/alkes

- Membuat Script PHP untuk :
  - Menampilkan baris tabel data.
  - Menampilkan detail, satuan, harga, form edit dan konfirmasi hapus.
  - Proses submit tambah, edit dan delete (soft dan Hard) data.
  - Proses Export data ke excel
  - Proses Import data dari excel ke database
  - Proses pencarian data kfa dari resource satusehat

**Keamanan :**
- Lakukann sanitasi data baik pada saat select, insert, update.

**Style :**
- Gunakan style tampilan form yang berjajar secara vertikal.
- Tidak perlu ada garis pemisah antara header, body dan footer Card data tabel.

**Validasi**
- Lakukan Validasi duplikat pada atribut berikut :
  - `satuSehatCode`
  - `medicationName`
  - `medicationLocalCode`
  - `kfaCode`
- Lakukan validasi tipe data dan panjang karakter sesuai struktur database.

## Penejelasan Parameter :
### medicationType
| Kode | Display | System | Keterangan |
|---------|---------|---------|---------|
| NC  | Non-compound (Non Racikan)  |  https://terminology.kemkes.go.id/CodeSystem/medication-type  | Untuk Alkes Default NC |
| SD  | Gives of such doses (Racikan dengan dosis per unit yang ditentukan)  | https://terminology.kemkes.go.id/CodeSystem/medication-type  | |
| EP  | Divide into equal partsDivide into equal parts (Racikan yang dibagi menjadi bagian sama)  | https://terminology.kemkes.go.id/CodeSystem/medication-type  | |

### medicationStatus
| Label | Value | Keterangan |
|---------|---------|---------|
| Tersedia | Available |Obat/alkes tersedia dan pernah di beli untuk dijual, menandai bahwa data tidak dihapus |
| Terdaftar | Registered |Obat/alkes hanya terdaftar namun tidak pernah ada karena mungkin hanya diresepkan|
| Dihapus | Deleted |Obat/alkes telah dihapus secara soft delete|

### Perlakuan Pada Data Yang Dihapus Secara Soft Delete
- Data yang dihapus secara soft delete tetap dilibatkan dalam validasi duplikat `satuSehatCode`, `medicationLocalCode`, `kfaCode` 
- Data masih tetap ditampilkan pada tabel.

### Ingridient
Pada atribut `medicationIngredient` berisikan data JSON list dengan format berikut :
```
[
    {
        "kode_kfa" : "9900192829",
        "nama_kfa" : "paracetamol 500 mg",
        "kode_numerator" : "mg",
        "nama_numerator" : "milligram",
        "jumlah_numerator" : "500",
        "kode_denominator" : "TAB",
        "nama_denominator" : "Tablet",
        "jumlah_denominator" : "1"
    },
    {
        "kode_kfa" : "345345353535",
        "nama_kfa" : "Caffeine 50 mg",
        "kode_numerator" : "mg",
        "nama_numerator" : "milligram",
        "jumlah_numerator" : "50",
        "kode_denominator" : "TAB",
        "nama_denominator" : "Tablet",
        "jumlah_denominator" : "1"
    }
]
```
## Tabel Data
- Secara default, urutkan data berdasarkan ID primary key secara descanding.
- Sehingga data yang ditampilkan secara default dari data terbaru ke data yang paling lama.
- Berikut ini kolom yang ditampilkan :
  - No           : Nomor Urut Data
  - Kode         : `medicationLocalCode`
  - Nama/Merek   : `medicationName`
  - Group        : `medicationGroup`
  - Kategori     : `medicationCategory`
  - Stok         : `ActualStock`
  - satuan       : `medicationFormName`
  - Harga        : Atribut `medicationSellingPrice` Dari tabel `medication_selling_price` Jika memiliki lebih dari 1 harga maka ditampilkan harga terendah - harga tertinggi (Rp 1 - Rp 2)
  - Status       : `medicationStatus`
  - ID Medication: `satuSehatCode`
  - Opsi         : Menampilkan Dropdown Detail, Edit, Hapus, Multi Satuan, Harga Jual (Setiap opsi disertai icon bootstrap icon yang relevan)
- Panjang karakter yang ditampilkan maksimal 30 karakter, jika lebih maka potong dan tambahkan titik tiga (...) dan tampilkan record lengkapnya pada atribut title.

## Tambah Data
Form tambah data terdiri dari beberapa form diantaranya:
| Label | name | Type | Keterangan |
|---------|---------|---------|---------|
| Group | `medicationGroup`  | Select Option | Obat (Medication) OR Alkes (Device) |
| Kode | `medicationLocalCode`  | Input Text | Validasi Duplikat + Generate Kode |
| Nama/Merek | `medicationName` | Input Text | Validasi Duplikat |
| Kategori | `medicationCategory` | Select2 | Distinct, limit 10, Infinity Scroll, Input Manual jika tidak ditemukan |
| Kode KFA | `kfaCode` | Select2 | Pencarian Kode KFA Berdasarkan Nama obat/alkes atau kandungan |
| Nama KFA | `kfaDisplay` | Input Text | Dapat terisi otomatis berdasarkan data KFA yang dipilih |
| System KFA | `kfaSystem` | Input Text | Dapat terisi otomatis berdasarkan data KFA yang dipilih |
| Nama Sediaan | `medicationFormName` | Select2 | Pencarian dari tabel `medication_form_reference` |
| kode Sediaan | `medicationFormCode` | Input Text | Terisi Berdasarkan Data yang dipilih |
| Display Sediaan | `medicationFormDisplay` | Input Text | Terisi Berdasarkan Data yang dipilih |
| System Sediaan | `medicationFormSystem` | Input Text | Terisi Berdasarkan Data yang dipilih |
| Tipe Racikan | `medicationTypeCode` | Select Option | Sesuai Penjelasan |
| Display Racikan | `medicationTypeDisplay` | Input Text | Sesuai Penjelasan |
| Sistem Racikan | `medicationTypeSystem` | Input Text | Sesuai Penjelasan |
| ID Manufaktur | `manufacturerId` | Select2 | Dapat terisi otomatis jika pada KFA terdapat informasi ID manufacturer |
| Nama Manufaktur | `manufacturerName` | Input Text | Dapat terisi otomatis jika pada KFA terdapat informasi ID manufacturer |
| Ingredient | `medicationIngredient` | JSON (Multiple Form) | Khusus untuk Racikan, muncul jika memilih racikan |
| Harga Pokok | `CostPrice` | Input Text | Harga Pokok Penjualan |
| Stok Aktual | `ActualStock` | Input Text | Stok Aktual |
| Stok Minimum | `MinimumStock` | Input Text | Stok Minimal, Jika stok kurang dari ini maka sistem akan memberitahu nanti pada notifikasi atau daftar stok hampir habis |
| Status | `medicationStatus` | Select Option | ('Available', 'Registered', 'Deleted') |
| ID Medication | `satuSehatCode` | Input Text | Terdapat checkbox untuk memutuskan apakah data di kirim ke resource medication satusehat atau diisi manual |

**Keterangan lain :**
- Validasi duplikat dilakukan ketika user mengetik lebih dari 2 karakter, tampilkan alert-danger dibawahnya.
- Generate kode menggunakan perfix MED-[12 Digit Angka] atau DEV-[12 Digit Angka]
- Jika Group bernilai `Device`: 
  - Form Tipe Racikan terpilih NC, kemudian untuk Display Racikan dan Sistem Racikan menjadi readonly.
  - Form Ingredient hide atau disable.

**Ingridient**
- Pada bagian Ingridient terdapat tombol tambah ingridient (+ Ingridient) yang Enable / Disable sesuai Group dan Type yang dipilih.
- Ketika Click + Ingridient, sistem menampilkan modal form lapisan berikutnya untuk tambah ingridient.
- Pada form tersebut terdapat select2 pencarian "Nama/Zat Kandungan" dari resource KFA satusehat.
- Terdapat Form Jumlah Numerator (Input number) dan Satuan Numerator (select2 dari tabel `medication_numerator`) 
- Terdapat Form Jumlah Denominator (Input number) dan Satuan Denominator (select2 dari tabel `medication_denominator`) 
- Ketika click simpan, sistem menambahkan parameter tersebut ke multiple form pada modal tambah medication.

**satuSehatCode**
Terdapat checkbox untuk memutuskan apakah data di kirim ke resource medication satusehat atau diisi manual.
- Apabila user memilih mengirim data ke resource medication maka form disable.
- User dapat mengisi manual selama checkbox tidak di check.

## Modal Detail
Menampilkan informasi detail yang terdiri dari Beberapa Segment :

-Informasi Umum
  - ID Medication: `satuSehatCode`
  - Kode         : `medicationLocalCode`
  - Nama/Merek   : `medicationName`
  - Group        : `medicationGroup` (Ditampilkan sebagai Label, Tag)
  - Kategori     : `medicationCategory`
  - Stok Aktual  : `ActualStock` (Ditampilkan `ActualStock` `medicationFormName`)
  - Stok Minimum : `MinimumStock` (Ditampilkan `MinimumStock` `medicationFormName`)
  - Status       : `medicationStatus`

- Index KFA
  - Kode KFA   : `kfaCode`
  - Display KFA: `kfaDisplay`
  - System KFA : `kfaSystem`

- Satuan/Sediaan Utama :
  - Nama Satuan/Sediaan   : `medicationFormName`
  - Kode Satuan/Sediaan   : `medicationFormCode`
  - Display Satuan/Sediaan: `medicationFormDisplay`
  - System Satuan/Sediaan : `medicationFormSystem`

- Tipe Racikan/Non Racikan
  - Kode Tipe   : `medicationTypeCode`
  - Display Tipe: `medicationTypeDisplay`
  - System Tipe : `medicationTypeSystem`

- Produsen/Manufaktur
  - ID Manufaktur  : `manufacturerId`
  - Nama Manufaktur: `manufacturerName`

- Ingridient / Kandungan (Jika Ada, Atau Jika Racikan) menampilkan tabel
  - No
  - Kode (Kode KFA)
  - Nama Zat/Kandungan (Nama KFA)
  - Numerator (Jumlah + Kode Numerator)
  - Denominator (Jumlah + Kode Denominator)

- Harga Pokok & Jual
  - Harga Pokok : `CostPrice` (Format Rupiah Rp x.xxx)
  Tampilkan list harga jual berdasarkan data dari `medication_selling_price`
  - Harga [medicationSellingPriceName] : `medicationSellingPrice` (Format Rupiah Rp x.xxx)

- Multi Stok (Ditampilkan hanya jika memiliki data pada tabel `medication_multi_form`)
  - Ditampilkan dalam bentuk tabel :
    - No      : Nomor urut
    - Stok    : Menampilkan jumlah stok berdasarkan faktor konversi (`ActualStock`*`conversionFactor`)
    - Satuan  : `medicationFormName`
    - Kode    : `medicationFormCode`
    - Konversi: `conversionFactor`

- Metadata
  - Dibuat Pada : `createAt`
  - Dibuat Oleh : `createBy `
  - Diubah Pada : `updateAt`
  - Diubah Oleh : `updateBy` 

## Modal Edit Data
Form Edit tidak jauh berbeda dengan form tambah.
- Pertahankan select2 dan select option
- Pada form terisi sesuai data yang dipilih

## Modal Hapus Data (Soft)
- Modal hapus data menampilkan preview detail informasi `medication` :
    - ID Medication: `satuSehatCode`
    - Kode         : `medicationLocalCode`
    - Nama/Merek   : `medicationName`
    - Group        : `medicationGroup` (Ditampilkan sebagai Label, Tag)
    - Kategori     : `medicationCategory`
    - Stok Aktual  : `ActualStock` (Ditampilkan `ActualStock` `medicationFormName`)
    - Stok Minimum : `MinimumStock` (Ditampilkan `MinimumStock` `medicationFormName`)
    - Status       : `medicationStatus`
- Dibawahnya kemudian terdapat redaksi konfirmasi hapus 
- Redaksi konfirmasi hapus : "Data yang dihapus pada mode ini hanya mengubah status data"
- Redaksi konfirmasi hapus dibungkus oleh `alert-danger`.

## Modal Hapus Data (Hard)
- Modal hapus data menampilkan preview detail informasi `medication` :
    - ID Medication: `satuSehatCode`
    - Kode         : `medicationLocalCode`
    - Nama/Merek   : `medicationName`
    - Group        : `medicationGroup` (Ditampilkan sebagai Label, Tag)
    - Kategori     : `medicationCategory`
    - Stok Aktual  : `ActualStock` (Ditampilkan `ActualStock` `medicationFormName`)
    - Stok Minimum : `MinimumStock` (Ditampilkan `MinimumStock` `medicationFormName`)
    - Status       : `medicationStatus`
- Dibawahnya kemudian terdapat redaksi konfirmasi hapus 
- Redaksi konfirmasi hapus : "Data yang sudah dihapus tidak dapat dikembalikan lagi. Apakah anda yakun akan menghapus data ini"
- Redaksi konfirmasi hapus dibungkus oleh `alert-danger`.

## Modal Multi Satuan
- Terdapat informasi preview data medication (Informasi Umum).
- Terdapat tabel daftar satuan yang terikat `medication_multi_form`.
- Terdapat tombol untuk tambah multi satuan.
- Pada tabel terdapat opsi Edit dan Delete.
- Jika click edit akan menampilkan modal edit multi satuan
- jika click Delete akan menampilkan modal delete multi satuan.

## Modal Harga Jual
- Pada modal harga jual terdapat prevew data medication (Informasi Umum).
- Terdapat tombol untuk menambahkan parameter harga jual `medication_selling_price`.
- Terdapat tabel yang terdiri dari No, Kategori, Harga dan Opsi
- Pada kolom opsi terdapat tombol drop down : Detail, Edit dan Delete.
- Modal Detail harga Jual menampilkan Informasi Umum Medication dan informasi lengkap kategori harga.

## Modal Export
- Ketika tombol export di click menampilkan modal export.
- Pada modal export menampilkan informasi jumlah data atau total baris
- Informasi jumlah data dalam bentuk text bold biasa (Bukan Form) dari tabel `medication`.
- Informasi jumlah data ditampilkan di tengah (Contoh : Jumlah Data <br> <h3>1203</h3>)
- File hasil export berformat excel menggunakan pustaka PHPOffice.
- Semua baris data di export (tidak perlu dibatasi).
- Data/kolom yang ditampilkan :
    - No                    : Nomor Urut
    - ID Medication         : `satuSehatCode`
    - Kode                  : `medicationLocalCode`
    - Nama/Merek            : `medicationName`
    - Group                 : `medicationGroup`
    - Kategori              : `medicationCategory`
    - Kode KFA              : `kfaCode`
    - Display KFA           : `kfaDisplay`
    - Sistem KFA            : `kfaSystem`
    - Nama Satuan/Sediaan   : `medicationFormName`
    - Kode Satuan/Sediaan   : `medicationFormCode`
    - Display Satuan/Sediaan: `medicationFormDisplay`
    - Sistem Satuan/Sediaan : `medicationFormSystem`
    - Kode Tipe Racikan     : `medicationTypeCode`
    - Display Tipe Racikan  : `medicationTypeDisplay`
    - Sistem Tipe Racikan   : `medicationTypeSystem`
    - ID Manufaktur         : `manufacturerId`
    - Nama Manufaktur       : `manufacturerName`
    - Ingridient            : `medicationIngredient` JSON text
    - Harga Pokok           : `CostPrice`
    - Stok Aktual           : `ActualStock`
    - Stok Minimum          : `MinimumStock`
    - Status                : `medicationStatus`

## Modal Import
- Ketika user click import, sistem menampilkan modal import.
- Menampilkan petunjuk import dan tautan untuk download template `_Page/Medication/TemplateMedication.xlsx`.
- Buatkan file TemplateMedication.xlsx dengan 5 data dummy dengan kombinasi contoh yang lengkap.
    - No                    : Nomor Urut
    - ID Medication         : `satuSehatCode`
    - Kode                  : `medicationLocalCode`
    - Nama/Merek            : `medicationName`
    - Group                 : `medicationGroup`
    - Kategori              : `medicationCategory`
    - Kode KFA              : `kfaCode`
    - Display KFA           : `kfaDisplay`
    - Sistem KFA            : `kfaSystem`
    - Nama Satuan/Sediaan   : `medicationFormName`
    - Kode Satuan/Sediaan   : `medicationFormCode`
    - Display Satuan/Sediaan: `medicationFormDisplay`
    - Sistem Satuan/Sediaan : `medicationFormSystem`
    - Kode Tipe Racikan     : `medicationTypeCode`
    - Display Tipe Racikan  : `medicationTypeDisplay`
    - Sistem Tipe Racikan   : `medicationTypeSystem`
    - ID Manufaktur         : `manufacturerId`
    - Nama Manufaktur       : `manufacturerName`
    - Ingridient            : `medicationIngredient` JSON text
    - Harga Pokok           : `CostPrice`
    - Stok Aktual           : `ActualStock`
    - Stok Minimum          : `MinimumStock`
    - Status                : `medicationStatus`
- Terdapt form upload dalam bentuk dropzone.
- Terdapat tombol untuk import.
- Ketika di submit, sistem menampilkan log hasil proses import apakah berhasil atau tidak.
- lakukan validasi sebagaimana pada saat insert (tambah Obat / Alkes)

## Keterangan
Jika ada yang tidak jelas, atau ada yang perlu dikonfirmasi silahkan ajukan pertanyaan!

# Perbaikan Lanjutan 1
Lakukan perbaikan pada fitur `medication` sebagai berikut :

## Penjelasan Umum Perbaikan
- Perlu adanya satuan (Tablet, Stip, Dus, Box) yang akan disimpan pada tabel `medication_multi_form` dengan nilai `conversionFactor` = 1 sebagai satuan default dari sebuah medication.
- Nilai `medication_multi_form` tidak selalu terikat atau ditentukan oleh `medication_form_reference` karena (Stip, Dus, Box) tidak selalu terdaftar pada SATUSEHAT.

## Tampilan Data/Tabel Obat/Alkes
- Kolom Kode yang dapat di click menampilkan modal Detail Bukan Nama/Merek.
- Ubah batas jumlah karakter yang ditampilkan adalah 20.
- Pindahkan kolom status setelah ID Medication
- Kolom ID Medication apa bila ada, text berwarna hijau dan dapat di click, kemudian menampilkan detail medication dari resource SATUSEHAT.
- Kolom satuan, menampilkan data `medicationFormName` dari tabel `medication_multi_form` dengan `conversionFactor` sama dengan 1.

## Modal Form Tambah
- Tambahkan form Satuan dalam bentuk select2 di bawah (setelah) stok minimum.
- Form Satuan berisikan data list `medicationFormName` dari `medication_form_reference`.
- User masih bisa input Satuan secara manual jika tidak ditemukan.
- Select2 Satuan Limit 10 data
- Select2 Satuan menggunakan Infinity scroll.
- Ketika disimpan, informasi Satuan di simpan pada tabel `medication_multi_form` dengan nilai `conversionFactor` sama dengan "1" (Sebagai satuan default).

## Modal Form Edit
- Apabila ID Medication ada, maka checkbox "Perbarui data pada resource Medication SATUSEHAT" secara default checked.

## Modal Harga Jual
- Tampilkan Harga Pokok pada preview informasi medication setelah Stok Minimum atau sebelum Status.
- Perbaiki form tambah harga jual pada bagian harga agar menggunakan input type text, batasi hanya boleh input angka, gunakan titik ribuan (x.xxx).
- Lakukan hal yang sama pada form edit harga jual.
- Jangan sertakan dua nol dibelakang koma, ditampilkan hanya jika bukan nol.

## Modal Form Multi Satuan
- Tidak akan dan tidak boleh bisa menambahkan satuan dengan faktor konversi = 1 jika sebelumnya sudah ada (satuan Default).

## Modal Delete
- Apabila item `medication` memiliki `satuSehatCode` maka lakukan UPDATE atau DELETE ke resource SATUSEHAT.

# Perbaikan Lanjutan 2
Perbaiki beberap hal berikut ini : 

## Data Obat & Alkes
- Kolom satuan dapat di click dan menampilkan modal multi satuan.
- Kolom harga dapat di click dan menampilkan Modal multi harga.

## Modal Form Tambah
- Tambahkan form Harga Jual
- Form input text dengan batasan hanya angka dan koma.
- Otomatis menggunakan titik pemisah ribuan (x.xxx)
- Apabila harga jual diisi, data disimpan pada `medication_selling_price` dengan nilai :
  - `medicationSellingPriceName` : Bernilai "Harga Jual"
  - `medicationSellingPriceDescription` : Bernilai "Harga Harga Dasar Penjualan"

## Modal Harga Jual
- Nilai kolom kategori dapat di click dan menampilkan detail Kategori Harga.
- Hapus Text "Daftar Harga Jual"
- Ubah style tombol "+ Tambah Harga Jual" menjadi btn-md, btn-primary dan lebar 100%.

## Multi Satuan
- Ketika submit tambah multi satuan default (conversionFactor=1) berhasil, perbaharui tabel pada halaman utama agar user bisa langsung melihat apakah satuan sudah berubah atau belum.
- Pada kolom Opsi, Ubah tombol menjadi dropdown berisikan Edit dan Delete.
- Hapus Text "Daftar Satuan"
- Ubah style tombol "Tambah Satuan" menjadi btn-md dan btn-primary dan width="100%"

# Perbaikan Lanjutan 3
Lakukan perbaikan tahap 3 berikut ini :

## Data/Tabel Obat & Alkes
Pada kolom Satuan dan Harga yang bernilai "-" ubah menjadi label/tag "+ Tambah" yang dapat di click dengan tampilan outline danger (garis merah dan text merah).

## Modal Detail ID Medication
Sertakan Preview Informasi Medication `medication` :
- ID Medication: `satuSehatCode`
- Kode         : `medicationLocalCode`
- Nama/Merek   : `medicationName`
- Group        : `medicationGroup` (Ditampilkan sebagai Label, Tag)
- Kategori     : `medicationCategory`
- Stok Aktual  : `ActualStock` (Ditampilkan `ActualStock` `medicationFormName`)
- Stok Minimum : `MinimumStock` (Ditampilkan `MinimumStock` `medicationFormName`)
- Status       : `medicationStatus`
Sehingga text `Data lokal: MED-669560770504 - Amoksan` dapat dihapus.

## Form Select2
- Sesuaikan ukuran form yang menggunakan Select2 agar memiliki lebar (ketinggian) yang sama dengan form select option umumnya yang ada pada project.

## Modal Tambah dan Edit
Jadikan form "Tipe Racikan" sebagai form mandatori walapun struktur tabel database mengijinkan parameter tersebut kosong.