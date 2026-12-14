<?php
/**
 * GetProfile.php
 * Mengambil data profil akun beserta hak akses fitur dalam format JSON.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
require_once __DIR__ . '/ProfileCommon.php';

// ---------- Fungsi Respons JSON ----------
$respond = static function (string $status, string $message, array $data = [], int $httpCode = 200): void {
    http_response_code($httpCode);
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data,
    ]);
    exit;
};

// ---------- Validasi Metode Request ----------
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    $respond('error', 'Metode request tidak diizinkan.', [], 405);
}

// ---------- Proses Ambil Data Profil ----------
try {
    // Ambil data akun dari sesi
    $accountSession = profileCurrentAccount($Conn);

    // Ambil detail akun beserta level akses
    $stmt = $Conn->prepare(
        'SELECT a.accountId, a.id_account_level, al.level_name,
                a.photo, a.name, a.email, a.phone, a.status,
                a.createdDate, a.updatedDate
         FROM account AS a
         LEFT JOIN account_level AS al ON al.id_account_level = a.id_account_level
         WHERE a.accountId = :accountId
         LIMIT 1'
    );
    $stmt->execute([':accountId' => $accountSession['accountId']]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$account) {
        $respond('error', 'Data profil tidak ditemukan.', [], 404);
    }

    // Siapkan URL foto profil
    $photoName = basename(trim((string) ($account['photo'] ?? '')));
    $photoPath = __DIR__ . '/../../Storage/Img/Account/' . $photoName;
    $account['photoUrl'] = $photoName !== '' && is_file($photoPath)
        ? 'Storage/Img/Account/' . rawurlencode($photoName)
        : 'Storage/Img/Account/No-Image.png';

    // Format tanggal ke zona waktu lokal
    $formatDate = static function ($value): string {
        if (empty($value)) {
            return '-';
        }
        $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
        return $date ? $date->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('d/m/Y H:i') : '-';
    };
    $account['createdDateLabel'] = $formatDate($account['createdDate'] ?? null);
    $account['updatedDateLabel'] = $formatDate($account['updatedDate'] ?? null);

    // Ambil daftar hak akses fitur
    $permissionStmt = $Conn->prepare(
        'SELECT DISTINCT sf.feature_category, sf.feature_name
         FROM account_permission AS ap
         INNER JOIN service_feature AS sf ON sf.id_service_feature = ap.id_service_feature
         WHERE ap.accountId = :accountId
         ORDER BY sf.feature_category, sf.feature_name'
    );
    $permissionStmt->execute([':accountId' => $account['accountId']]);

    $permissionGroups = [];
    foreach ($permissionStmt->fetchAll(PDO::FETCH_ASSOC) as $permission) {
        $category = trim((string) ($permission['feature_category'] ?? '')) ?: 'Lainnya';
        $permissionGroups[$category][] = (string) ($permission['feature_name'] ?? '');
    }

    // Kirim respons sukses
    $respond('success', 'Data profil berhasil dimuat.', [
        'profile' => $account,
        'permissions' => $permissionGroups,
    ]);
} catch (ProfileAuthException $exception) {
    $respond('error', $exception->getMessage(), [], 401);
} catch (Throwable $exception) {
    error_log('[Profile/GetProfile] ' . $exception->getMessage());
    $respond('error', 'Terjadi kesalahan saat memuat profil.', [], 500);
}
