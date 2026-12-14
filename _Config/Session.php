<?php
    // Session PHP dipakai untuk notifikasi dan data autentikasi halaman.
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    // Nilai default agar halaman tetap aman saat pengguna belum login.
    $SessionIdAkses          = '';
    $SessionIdAksesPengajuan = '';
    $SessionTanggal          = '';
    $SessionNama             = '';
    $SessionEmail            = '';
    $SessionKontak           = '';
    $SessionNik              = '';
    $SessionIhs              = '';
    $SessionPassword         = '';
    $SessionAkses             = '';
    $SessionGambar           = '';
    $SessionUpdatetime       = '';
    $SessionDateExpired      = '';
    $SessionToken            = '';
    $SessionUserTimezone     = '';

    // Alias yang masih digunakan oleh bagian aplikasi lain.
    $SessionIdAccountLevel = '';
    $SessionPhoto          = '';
    $SessionName           = '';
    $SessionPhone          = '';
    $SessionStatus         = '';
    $SessionCreated        = '';
    $SessionUpdated        = '';

    $CookieAccountId    = filter_var($_COOKIE['accountId'] ?? '', FILTER_VALIDATE_INT);
    $CookieAccountToken = trim((string) ($_COOKIE['account_token'] ?? ''));

    if ($CookieAccountId !== false && $CookieAccountId !== null && $CookieAccountId > 0 && $CookieAccountToken !== '') {
        $nowUtc = gmdate('Y-m-d H:i:s');

        // account_token dan account adalah tabel autentikasi pada schema.sql.
        $stmtSession = $Conn->prepare(
            'SELECT t.id_account_token, t.datetime_expired, t.local_timezone_user,
                    a.accountId, a.id_account_level, al.level_name,
                    a.photo, a.name, a.email, a.phone, a.password, a.status,
                    a.createdDate, a.updatedDate
             FROM account_token AS t
             INNER JOIN account AS a ON a.accountId = t.accountId
             LEFT JOIN account_level AS al ON al.id_account_level = a.id_account_level
             WHERE t.accountId = :accountId
               AND t.account_token = :account_token
             LIMIT 1'
        );
        $stmtSession->execute([
            ':accountId' => $CookieAccountId,
            ':account_token' => $CookieAccountToken,
        ]);
        $DataSessionAkses = $stmtSession->fetch(PDO::FETCH_ASSOC);

        if ($DataSessionAkses && $DataSessionAkses['datetime_expired'] >= $nowUtc) {
            $expiredSecond = 60 * 60;
            $dateExpiredNew = gmdate('Y-m-d H:i:s', time() + $expiredSecond);

            // Perpanjang hanya token yang sedang dipakai.
            $stmtRefresh = $Conn->prepare(
                'UPDATE account_token
                 SET datetime_expired = :datetime_expired
                 WHERE id_account_token = :id_account_token'
            );
            $stmtRefresh->execute([
                ':datetime_expired' => $dateExpiredNew,
                ':id_account_token' => $DataSessionAkses['id_account_token'],
            ]);

            $cookieOptions = [
                'expires' => time() + $expiredSecond,
                'path' => '/',
                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                'httponly' => true,
                'samesite' => 'Lax',
            ];
            setcookie('accountId', (string) $DataSessionAkses['accountId'], $cookieOptions);
            setcookie('account_token', $CookieAccountToken, $cookieOptions);

            $SessionIdAkses      = $DataSessionAkses['accountId'];
            $SessionTanggal      = $DataSessionAkses['createdDate'] ?? '';
            $SessionNama         = $DataSessionAkses['name'] ?? '';
            $SessionEmail        = $DataSessionAkses['email'] ?? '';
            $SessionKontak       = $DataSessionAkses['phone'] ?? '';
            $SessionPassword     = $DataSessionAkses['password'] ?? '';
            $SessionAkses        = $DataSessionAkses['level_name'] ?? '';
            $SessionGambar       = $DataSessionAkses['photo'] ?? '';
            $SessionUpdatetime   = $DataSessionAkses['updatedDate'] ?? '';
            $SessionDateExpired  = $dateExpiredNew;
            $SessionToken        = $CookieAccountToken;
            $SessionUserTimezone = $DataSessionAkses['local_timezone_user'] ?? '';
            $_SESSION['SessionUserTimezone'] = $SessionUserTimezone;

            $SessionIdAccountLevel = $DataSessionAkses['id_account_level'] ?? '';
            $SessionPhoto          = $SessionGambar;
            $SessionName           = $SessionNama;
            $SessionPhone          = $SessionKontak;
            $SessionStatus         = $DataSessionAkses['status'] ?? '';
            $SessionCreated        = $SessionTanggal;
            $SessionUpdated        = $SessionUpdatetime;
        } else {
            // Hapus cookie yang expired atau tidak lagi cocok dengan database.
            $expiredCookieOptions = [
                'expires' => time() - 3600,
                'path' => '/',
                'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                'httponly' => true,
                'samesite' => 'Lax',
            ];
            setcookie('accountId', '', $expiredCookieOptions);
            setcookie('account_token', '', $expiredCookieOptions);
        }
    }
?>
