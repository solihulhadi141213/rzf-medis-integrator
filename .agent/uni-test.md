## ATURAN STRUKTUR DIRECTORY DAN IMPLEMENTASI TESTING

### 1. Prinsip utama

Implementasikan seluruh kebutuhan automated testing tanpa mengganggu, mengubah, atau membuat struktur directory utama aplikasi menjadi tidak teratur.

**WAJIB mengikuti prinsip berikut:**

1. Jangan membuat direktori `tests/` di root project.
2. Jangan menyebarkan file konfigurasi testing ke berbagai direktori aplikasi.
3. Jangan membuat direktori baru di dalam `API/`, `_Config/`, `_Module/`, atau direktori utama lainnya hanya untuk kebutuhan testing.
4. Jangan memindahkan, mengganti nama, atau menghapus direktori dan file aplikasi yang sudah ada.
5. Jangan mengubah alur bisnis, struktur database, endpoint API, maupun mekanisme autentikasi aplikasi hanya demi menyesuaikan kebutuhan testing.
6. Pertahankan `composer.json`, `composer.lock`, dan `vendor/` pada root project.
7. Sebelum membuat direktori atau file, periksa terlebih dahulu apakah sudah tersedia agar tidak membuat duplikasi.

### 2. Struktur directory yang wajib digunakan

Gunakan satu direktori khusus bernama `quality/` untuk mengisolasi seluruh kebutuhan pengujian dan pemeriksaan kualitas kode.

Struktur yang ditargetkan:

```text
PROJECT/
│
├── [SELURUH DIRECTORY DAN FILE APLIKASI YANG SUDAH ADA]
│
├── quality/
│   ├── config/
│   │   ├── phpunit.xml
│   │   ├── phpstan.neon
│   │   ├── phpcs.xml
│   │   └── php-cs-fixer.php
│   │
│   ├── tests/
│   │   ├── Unit/
│   │   ├── Integration/
│   │   ├── Feature/
│   │   ├── Fixtures/
│   │   └── Support/
│   │
│   ├── bootstrap.php
│   └── README.md
│
├── .github/
│   └── workflows/
│       └── quality-check.yml
│
├── composer.json
├── composer.lock
├── .env
├── .env.example
├── .gitignore
└── vendor/
```

Catatan:
- Struktur di atas merupakan struktur target, bukan instruksi untuk membuat ulang seluruh project.
- Direktori aplikasi yang sudah ada harus tetap dipertahankan.
- Buat hanya file dan direktori yang memang dibutuhkan.
- Jika konfigurasi atau file sejenis sudah tersedia, evaluasi dan gunakan kembali.

### 3. Aturan konfigurasi

Semua konfigurasi testing harus berada di `quality/config/`.

Sesuaikan seluruh path konfigurasi agar tetap mengarah ke root project dengan benar.

Contohnya:
- Autoload Composer harus mengarah ke `../../vendor/autoload.php` dari konfigurasi atau bootstrap yang berada di dalam `quality/`, sesuai lokasi file sebenarnya.
- Source code yang dianalisis PHPStan harus mengarah ke direktori aplikasi yang relevan.
- PHPUnit harus menemukan seluruh test case di `quality/tests/`.
- PHPCS harus memeriksa source code aplikasi, bukan hanya direktori testing.
- PHP-CS-Fixer harus memiliki cakupan direktori yang jelas dan tidak memformat `vendor/`.

Jangan mengasumsikan seluruh project menggunakan satu pola penamaan atau struktur. Lakukan pemeriksaan terlebih dahulu.

### 4. Aturan Composer

Tetap gunakan `composer.json` yang berada di root project.

Tambahkan dependency testing sebagai `require-dev`, bukan memindahkan Composer ke direktori `quality/`.

Jika menambahkan Composer scripts, gunakan nama yang jelas, misalnya:

- `composer test`
- `composer test:unit`
- `composer test:integration`
- `composer test:feature`
- `composer analyse`
- `composer compatibility`
- `composer lint`
- `composer audit`
- `composer quality`

Sesuaikan perintah dengan lokasi konfigurasi yang sebenarnya.

Jangan menghapus dependency aplikasi yang sudah ada.

### 5. Aturan GitHub Actions

Workflow harus berada di:

`.github/workflows/quality-check.yml`

Workflow harus:
- Berjalan ketika ada push ke branch.
- Berjalan ketika ada pull request ke branch utama.
- Menjalankan pemeriksaan kualitas kode.
- Menjalankan automated testing.
- Menggunakan PHP 8.5.
- Menggunakan konfigurasi yang berada di direktori `quality/`.
- Menggunakan database khusus testing apabila diperlukan.
- Gagal apabila pemeriksaan wajib tidak lolos.

Jangan menggunakan `continue-on-error` untuk menyembunyikan kegagalan pengujian.

### 6. Aturan dokumentasi

Seluruh dokumentasi testing harus berada di:

`quality/README.md`

Dokumentasi harus menjelaskan:
- Struktur direktori testing.
- Dependency yang digunakan.
- Cara menjalankan setiap jenis testing.
- Cara menjalankan seluruh pemeriksaan kualitas.
- Konfigurasi database testing.
- Cara membaca hasil pengujian.
- Cara menjalankan pengujian melalui GitHub Actions.

### 7. Validasi akhir

Setelah implementasi:

1. Pastikan struktur utama aplikasi tidak berubah.
2. Pastikan tidak ada file testing yang tersebar di direktori aplikasi.
3. Pastikan seluruh konfigurasi dapat menemukan file dan direktori yang benar.
4. Pastikan Composer tetap berjalan dari root project.
5. Jalankan seluruh pemeriksaan yang telah dibuat.
6. Laporkan file baru, file yang diubah, dan alasan setiap perubahan.

**Prioritas tertinggi: menjaga kerapian struktur project yang sudah berjalan. Testing harus menyesuaikan struktur aplikasi, bukan aplikasi yang dipaksa menyesuaikan struktur testing.**