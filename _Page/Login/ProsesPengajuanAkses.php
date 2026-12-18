<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
date_default_timezone_set('UTC');

function pengajuanResponse(string $status, string $message): void
{
    echo json_encode(['status' => $status, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    pengajuanResponse('error', 'Metode request tidak diizinkan.');
}

// Validasi captcha
$captchaToken = trim((string) ($_POST['captcha_token'] ?? ''));
$captchaAnswer = trim((string) ($_POST['captcha'] ?? ''));

$sessionToken = $_SESSION['captcha_token'] ?? '';
$sessionAnswer = $_SESSION['captcha_answer'] ?? '';
$sessionTime = $_SESSION['captcha_time'] ?? 0;

if (empty($captchaToken) || empty($captchaAnswer)) {
    pengajuanResponse('error', 'Captcha wajib diisi.');
}

if ($captchaToken !== $sessionToken) {
    pengajuanResponse('error', 'Token captcha tidak valid. Silakan muat ulang halaman.');
}

if (time() - $sessionTime > 300) {
    pengajuanResponse('error', 'Captcha telah kedaluwarsa. Silakan muat ulang halaman.');
}

if ((int) $captchaAnswer !== (int) $sessionAnswer) {
    pengajuanResponse('error', 'Jawaban captcha tidak sesuai.');
}

// Ambil dan sanitasi input
$nama = trim((string) ($_POST['nama'] ?? ''));
$nik = trim((string) ($_POST['nik'] ?? ''));
$kontak = trim((string) ($_POST['kontak'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$tujuan = trim((string) ($_POST['tujuan'] ?? ''));

// Validasi mandatory
if ($nama === '') {
    pengajuanResponse('error', 'Nama lengkap wajib diisi.');
}
if ($nik === '') {
    pengajuanResponse('error', 'NIK wajib diisi.');
}
if ($kontak === '') {
    pengajuanResponse('error', 'Nomor kontak wajib diisi.');
}
if ($email === '') {
    pengajuanResponse('error', 'Alamat email wajib diisi.');
}
if ($tujuan === '') {
    pengajuanResponse('error', 'Tujuan akses wajib diisi.');
}

// Validasi format dan jumlah karakter
if (!preg_match('/^\d{16}$/', $nik)) {
    pengajuanResponse('error', 'NIK harus terdiri dari 16 digit angka.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    pengajuanResponse('error', 'Format alamat email tidak valid.');
}

if (strlen($nama) < 3 || strlen($nama) > 255) {
    pengajuanResponse('error', 'Nama lengkap harus antara 3 hingga 255 karakter.');
}

if (strlen($kontak) < 8 || strlen($kontak) > 20) {
    pengajuanResponse('error', 'Nomor kontak harus antara 8 hingga 20 karakter.');
}

if (strlen($tujuan) < 10 || strlen($tujuan) > 1000) {
    pengajuanResponse('error', 'Tujuan akses harus antara 10 hingga 1000 karakter.');
}

try {
    require __DIR__ . '/../../_Config/Connection.php';

    // Validasi NIK tidak duplikat pada account_request
    $stmt = $Conn->prepare('SELECT id_account_request FROM account_request WHERE nik = :nik LIMIT 1');
    $stmt->execute([':nik' => $nik]);
    if ($stmt->fetch()) {
        pengajuanResponse('error', 'NIK sudah terdaftar dalam pengajuan akses.');
    }

    // Validasi email tidak terdaftar pada tabel account dan account_request
    $stmt = $Conn->prepare('SELECT accountId FROM account WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        pengajuanResponse('error', 'Email sudah terdaftar sebagai akun aktif.');
    }

    $stmt = $Conn->prepare('SELECT id_account_request FROM account_request WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        pengajuanResponse('error', 'Email sudah digunakan dalam pengajuan akses lainnya.');
    }

    // Simpan ke tabel account_request
    $datetimeNow = gmdate('Y-m-d H:i:s');
    $insertStmt = $Conn->prepare(
        'INSERT INTO account_request (nik, nama, kontak, email, deskripsi, status, create_at)
         VALUES (:nik, :nama, :kontak, :email, :deskripsi, :status, :create_at)'
    );
    $insertStmt->execute([
        ':nik' => $nik,
        ':nama' => $nama,
        ':kontak' => $kontak,
        ':email' => $email,
        ':deskripsi' => $tujuan,
        ':status' => 'Pending',
        ':create_at' => $datetimeNow,
    ]);

    // Bersihkan captcha session setelah berhasil
    unset($_SESSION['captcha_answer'], $_SESSION['captcha_token'], $_SESSION['captcha_time']);

    pengajuanResponse('success', 'Pengajuan akses berhasil dikirim.');
} catch (Throwable $exception) {
    error_log('Pengajuan akses gagal: ' . $exception->getMessage());
    http_response_code(500);
    pengajuanResponse('error', 'Terjadi kesalahan pada server saat memproses pengajuan akses.');
}