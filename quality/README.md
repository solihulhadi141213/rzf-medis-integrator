# Pemeriksaan Kualitas

Direktori ini menampung konfigurasi dan pengujian agar tidak tersebar di dalam source aplikasi.

## Struktur

- `config/`: konfigurasi PHPUnit, PHPStan, PHP_CodeSniffer, dan PHP-CS-Fixer.
- `tests/Unit/`: pengujian unit tanpa koneksi database.
- `tests/Integration/`: lokasi pengujian integrasi.
- `tests/Feature/`: lokasi pengujian alur fitur.
- `tests/Fixtures/` dan `tests/Support/`: data uji dan helper pengujian.
- `bootstrap.php`: memuat autoloader Composer dan helper aplikasi.
- `lint.php`: memeriksa sintaks PHP tanpa memindai `vendor/`.

## Dependensi

Dependensi aplikasi dipasang dari root melalui `composer.json`: `vlucas/phpdotenv` untuk environment dan `erusev/parsedown` untuk Markdown. Dependensi pemeriksaan berada pada `require-dev`: PHPUnit, PHPStan, PHP_CodeSniffer, PHP-CS-Fixer, dan PHPCompatibility `10.0.0-alpha3`. Versi alpha dipakai untuk memperoleh pemeriksaan khusus PHP 8.5.

## Menjalankan pemeriksaan

Jalankan perintah dari root repository menggunakan PHP 8.5 dan Composer 2.10.3:

```bash
composer install
composer lint
composer test
composer analyse
composer compatibility
composer format:check
composer audit
composer quality
```

`composer test` menjalankan PHPUnit dengan konfigurasi `config/phpunit.xml`. Pengujian unit saat ini menguji normalisasi waktu request/response dan daftar environment yang wajib untuk wizard.

`composer analyse` menjalankan PHPStan level dasar pada source aplikasi dan script migrasi. `composer compatibility` memakai PHPCompatibility dengan target PHP 8.5 serta pemeriksaan dasar PHP_CodeSniffer. `composer format:check` hanya memeriksa whitespace pada halaman utama, konfigurasi installer/environment/CORS, dan script migrasi tanpa mengubah file.

## Database pengujian

Pengujian unit tidak memerlukan database. Jika kelak ada pengujian integrasi database, gunakan database khusus pengujian dengan nama terpisah, kredensial yang hanya berlaku untuk test, dan jangan menggunakan `.env` produksi. Workflow GitHub Actions saat ini tidak menjalankan migrasi atau mengubah database eksternal.

## GitHub Actions

Workflow `.github/workflows/quality-check.yml` berjalan pada setiap push dan pull request ke `main`. Workflow menyiapkan PHP 8.5, memasang dependency Composer, kemudian menjalankan lint, test, analisis statis, pemeriksaan kompatibilitas, format, serta audit dependency. Kegagalan pada langkah wajib membuat workflow gagal.
