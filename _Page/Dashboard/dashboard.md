# Dashboard
Halaman dashboard berfungsi menampilkan ringkasan data secara interaktif.

## Cara Kerja
- File `_Page\Dashboard\GetDashboard.php` berperan sebagai backend ajax yang akan memanggil profile rumah sakit dari tabel 'setting', menghitung jumlah kunjungan per bulan dari tabel 'encounter' dan menghitung parameter lain yang dibutuhkan kemudian membuat response dalam bentuk JSON.
- File `_Page\Dashboard\Dashboard.js` akan mengkonsumsi data dari `_Page\Dashboard\GetDashboard.php` yang kemudian ditampilkan pada `_Page\Dashboard\Dashboard.php` secara dinamis menggunakan AJAX Jquery.

## Apa Saja Data yang Ditampilkan
1. Profile Rumah Sakit (Nama Rumah Sakit, Alamat, Kontak, Email dan base_url website Rumah sakit)
2. Menampilkan garafik kunjungan pasien per bulan (Tahuhn ini) menggunakan apex chart. Tipe Area.
3. Menampilkan card hijau Jumlah Pasien, Card Coklat Jumlah Kunjungan, Card Biru Jumlah Item Obat dan Alkes, Card Merah Jumlah Tenaga Kesehatan
4. Menampilkan card dengan list group Kunjungan terbaru. (Batasi 5 kunjungan terbaru)
5. Menampilkan Card Jumlah kunjungan per polikliinik dengan garfik garis per polikliinik. (batasi 5 poliklinik terbanyak)
6. Menampilkan Card Jumlah Kunjungan Per Nakes (Dokter) dengan garfik garis per nakes. (batasi 5 Nakes Terbanyak)