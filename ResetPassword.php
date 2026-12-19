<?php
    /**
     * ResetPassword.php
     * Halaman reset password yang dibuka dari tautan email.
     * Memvalidasi token (ada, masih berlaku, belum digunakan) sebelum menampilkan form password baru.
     */

    date_default_timezone_set('UTC');

    // ---------- Validasi Token ----------
    $token        = trim((string) ($_GET['token'] ?? ''));
    $tokenValid   = false;
    $errorMessage = '';

    if (!preg_match('/^[A-Za-z0-9]{16}$/', $token)) {
        $errorMessage = 'Tautan reset password tidak valid.';
    } else {
        try {
            require_once __DIR__ . '/_Config/Connection.php';

            $stmt = $Conn->prepare(
                'SELECT expiredAt, usedAt FROM account_reset_password WHERE resetToken = :token LIMIT 1'
            );
            $stmt->execute([':token' => $token]);
            $reset = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$reset) {
                $errorMessage = 'Tautan reset password tidak ditemukan.';
            } elseif ((string) $reset['expiredAt'] <= gmdate('Y-m-d H:i:s')) {
                $errorMessage = 'Tautan reset password sudah tidak berlaku. Silakan ajukan reset password kembali.';
            } elseif (!empty($reset['usedAt'])) {
                $errorMessage = 'Tautan reset password sudah digunakan.';
            } else {
                $tokenValid = true;
            }
        } catch (Throwable $exception) {
            error_log('[ResetPassword page] ' . $exception->getMessage());
            $errorMessage = 'Terjadi kesalahan pada server. Silakan coba beberapa saat lagi.';
        }
    }
?>
<!doctype html>
<html lang="id">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex, nofollow" />
    <title>Reset Password | RZF Medis</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/favicon/android-chrome-192x192.png" />
    <link rel="apple-touch-icon" href="assets/favicon/apple-touch-icon.png" />

    <!-- Bootstrap 5 & Bootstrap Icons (dari node_modules) -->
    <link rel="stylesheet" href="node_modules/bootstrap/dist/css/bootstrap.min.css" />
    <link rel="stylesheet" href="node_modules/bootstrap-icons/font/bootstrap-icons.css" />

    <!-- Font & CSS halaman reset password -->
    <link rel="stylesheet" href="assets/fonts/fonts.css" />
    <link rel="stylesheet" href="assets/css/reset_password.css?v=1" />
  </head>
  <body data-page="reset-password">
    <div class="rp-page">
      <!-- Latar dua sisi: gambar (kiri) dan biru (kanan) -->
      <div class="rp-bg-image" aria-hidden="true"></div>
      <div class="rp-bg-color" aria-hidden="true"></div>

      <!-- Kartu reset password -->
      <main class="rp-card">
        <h1 class="rp-title">Reset Password</h1>

        <?php if ($tokenValid): ?>
          <p class="rp-desc">Masukkan dan konfirmasi password baru Anda.</p>

          <form action="javascript:void(0);" method="POST" id="FormResetPassword" autocomplete="off">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

            <div class="mb-3">
              <label for="password_baru" class="form-label">Password Baru</label>
              <input type="password" class="form-control" id="password_baru" name="password"
                placeholder="Masukkan password baru" minlength="6" maxlength="20" required>
            </div>

            <div class="mb-3">
              <label for="password_ulang" class="form-label">Ulangi Password</label>
              <input type="password" class="form-control" id="password_ulang" name="password_confirm"
                placeholder="Masukkan ulang password baru" minlength="6" maxlength="20" required>
            </div>

            <div class="form-check mb-4">
              <input class="form-check-input" type="checkbox" id="tampilkan_password">
              <label class="form-check-label" for="tampilkan_password">Tampilkan password</label>
            </div>

            <div id="NotifikasiResetPassword">
              <!-- Notifikasi proses reset password -->
            </div>

            <button type="submit" class="btn btn-reset w-100 mb-3" id="ButtonResetPassword">Reset password</button>
          </form>
        <?php else: ?>
          <div class="alert alert-danger mt-3" role="alert">
            <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
          </div>
        <?php endif; ?>

        <div class="text-center">
          <a href="Login.php" class="rp-back-link"><i class="bi bi-chevron-left"></i> Kembali Ke Halaman Login</a>
        </div>
      </main>
    </div>

    <script src="node_modules/jquery/dist/jquery.min.js"></script>
    <script src="node_modules/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/reset-password.js?v=1"></script>
  </body>
</html>
