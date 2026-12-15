<?php
    require_once __DIR__ . DIRECTORY_SEPARATOR . '_Config' . DIRECTORY_SEPARATOR . 'Environment.php';
    require_once __DIR__ . DIRECTORY_SEPARATOR . '_Config' . DIRECTORY_SEPARATOR . 'Installer.php';

    // Inisialisasi sesi untuk proteksi CSRF pada formulir wizard dan API Key.
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_set_cookie_params([
            'httponly' => true,
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'samesite' => 'Strict',
        ]);
        session_start();
    }

    if (empty($_SESSION['installer_csrf'])) {
        $_SESSION['installer_csrf'] = bin2hex(random_bytes(32));
    }

    // Periksa status kesiapan instalasi aplikasi.
    $status = installerGetStatus();
    $environment = installerReadEnvironmentFile();
    $environmentKeysReady = array_diff(installerRequiredEnvironmentKeys(), array_keys($environment)) === [];
    $environmentConfigured = is_file(__DIR__ . DIRECTORY_SEPARATOR . '.env') && $environmentKeysReady;
    $databaseReady = $environmentConfigured && in_array($status['mode'], ['admin', 'complete'], true);
    $installError = '';
    $databaseError = '';
    $apiKeyError = '';

    // Proses penyimpanan database, pembuatan admin, atau penambahan API Key.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $csrfToken = (string) ($_POST['csrf_token'] ?? '');
        $setupMode = (string) ($_POST['setup_mode'] ?? 'install');

        if (!hash_equals((string) $_SESSION['installer_csrf'], $csrfToken)) {
            $csrfMessage = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.';
            if ($setupMode === 'create_api_key') {
                $apiKeyError = $csrfMessage;
            } elseif ($setupMode === 'save_database') {
                $databaseError = $csrfMessage;
            } else {
                $installError = $csrfMessage;
            }
        } elseif ($setupMode === 'create_api_key') {
            try {
                if (!$environmentConfigured || !$databaseReady) {
                    throw new InvalidArgumentException('Selesaikan pengaturan koneksi database terlebih dahulu.');
                }

                $connection = installerConnectToDatabase($environment);
                $createdApiKey = installerCreateApiKey($connection, $_POST);

                // Simpan Client Key sekali saja agar dapat ditampilkan pada modal sukses.
                $_SESSION['api_key_created'] = $createdApiKey;
                $_SESSION['installer_csrf'] = bin2hex(random_bytes(32));
                header('Location: install.php?api_key_created=1#api-key', true, 303);
                exit;
            } catch (Throwable $exception) {
                error_log('[API Key Setup] ' . $exception::class . ': ' . $exception->getMessage());
                $apiKeyError = $exception instanceof InvalidArgumentException
                    ? $exception->getMessage()
                    : 'Kredensial API Key gagal disimpan. Periksa koneksi database dan log server.';
                $status = installerGetStatus();
            }
        } elseif ($setupMode === 'save_database') {
            try {
                installerRun($_POST);
                $_SESSION['installer_csrf'] = bin2hex(random_bytes(32));
                $_SESSION['database_setup_success'] = true;
                header('Location: install.php?database_saved=1', true, 303);
                exit;
            } catch (Throwable $exception) {
                error_log('[Database Setup] ' . $exception::class . ': ' . $exception->getMessage());
                $databaseError = $exception instanceof InvalidArgumentException
                    ? $exception->getMessage()
                    : 'Pengaturan database gagal disimpan. Periksa koneksi, izin database, dan log server.';
                $status = installerGetStatus();
            }
        } else {
            try {
                if ($setupMode === 'create_admin') {
                    if (!$databaseReady) {
                        throw new InvalidArgumentException('Selesaikan pengaturan database terlebih dahulu.');
                    }
                    $adminPassword = (string) ($_POST['admin_password'] ?? '');
                    if ($adminPassword !== (string) ($_POST['admin_password_confirm'] ?? '')) {
                        throw new InvalidArgumentException('Password dan konfirmasi password harus sama.');
                    }
                    $environment = installerReadEnvironmentFile();
                    $connection = installerConnectToDatabase($environment);
                    if (installerCountApiKeys($connection) < 1) {
                        throw new InvalidArgumentException('Buat API Key awal sebelum membuat akun administrator.');
                    }
                    installerCreateInitialAdmin(
                        $connection,
                        trim((string) ($_POST['admin_name'] ?? '')),
                        trim((string) ($_POST['admin_email'] ?? '')),
                        $adminPassword,
                        trim((string) ($_POST['admin_phone'] ?? ''))
                    );
                } else {
                    throw new InvalidArgumentException('Jenis pengaturan tidak valid.');
                }

                $_SESSION['installer_csrf'] = bin2hex(random_bytes(32));
                header('Location: install.php?installed=1#account', true, 303);
                exit;
            } catch (Throwable $exception) {
                error_log('[Installation Wizard] ' . $exception::class . ': ' . $exception->getMessage());
                $installError = $exception instanceof InvalidArgumentException
                    ? $exception->getMessage()
                    : 'Instalasi tidak berhasil. Periksa konfigurasi database, izin CREATE DATABASE, dan log server.';
                $status = installerGetStatus();
            }
        }
    }

    // Siapkan jumlah kredensial api_key bila konfigurasi .env sudah lengkap.
    $apiKeyCount = null;
    if ($environmentConfigured) {
        try {
            $connection = installerConnectToDatabase($environment);
            $apiKeyCount = installerCountApiKeys($connection);
        } catch (Throwable $exception) {
            error_log('[API Key Status] ' . $exception::class . ': ' . $exception->getMessage());
        }
    }

    $createdApiKey = null;
    if (isset($_GET['api_key_created']) && isset($_SESSION['api_key_created']) && is_array($_SESSION['api_key_created'])) {
        $createdApiKey = $_SESSION['api_key_created'];
        unset($_SESSION['api_key_created']);
    }
    $databaseSetupSuccess = isset($_GET['database_saved'], $_SESSION['database_setup_success'])
        && $_SESSION['database_setup_success'] === true;
    unset($_SESSION['database_setup_success']);

    $readmePath = __DIR__ . DIRECTORY_SEPARATOR . 'README.md';
    $readmeContent = is_file($readmePath) ? file_get_contents($readmePath) : '# Dokumentasi belum tersedia';
    $markdown = new Parsedown();
    $markdown->setSafeMode(true);
    $readmeHtml = $markdown->text($readmeContent === false ? '' : $readmeContent);
    $readmeMarkdown = $readmeContent === false ? '' : $readmeContent;
    $escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $canCreateInitialApiKey = $databaseReady && $environmentConfigured && $apiKeyCount === 0;
    $appEnvironment = strtolower((string) ($environment['APP_ENV'] ?? 'development'));
    $showDatabaseModal = $databaseError !== '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#ffffff">
    <meta name="description" content="RZF Medis Integrator merupakan aplikasi backend berbasis PHP yang berfungsi sebagai middleware antara aplikasi SIMRS dengan berbagai layanan eksternal, khususnya SATUSEHAT Platform.">
    <title>RZF MEdis Integrator v1.0</title>
    <link rel="icon" href="assets/favicon/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/favicon/favicon-32x32.png">
    <link rel="apple-touch-icon" href="assets/favicon/apple-touch-icon.png">
    <link rel="manifest" href="assets/favicon/site.webmanifest">
    <link rel="stylesheet" href="assets/fonts/fonts.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.min.css">
</head>
<body>
<header class="site-header">
    <nav class="nav-shell" aria-label="Navigasi utama">
        <a class="brand" href="#dashboard">
            <img src="assets/favicon/android-chrome-512x512.png" alt="Logo RZF Medis Integrator" class="brand-logo">
            <span>RZF Medis <strong>v1.0</strong></span>
        </a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Buka navigasi"><span></span><span></span><span></span></button>
        <div class="primary-nav" id="primary-nav">
            <a href="#dashboard">Dashboard</a>
            <a href="#api-key">API Key</a>
            <a href="#account">Account</a>
            <a href="#readme">Readme</a>
            <a class="postman-link" href="https://rsuelsyifa.postman.co/workspace/c0687880-a5b8-40fd-91fa-b141d98ad5dc" target="_blank" rel="noopener noreferrer">Postman <span aria-hidden="true">↗</span></a>
        </div>
    </nav>
</header>

<main>
    <section class="hero section-wrap" id="dashboard">
        <div class="hero-copy">
            <p class="eyebrow">RZF MEDIS INTEGRATOR</p>
            <h1>Middleware Untuk Integrasi Satusehat</h1>
            <p class="hero-description">RZF Medis Integrator merupakan aplikasi backend berbasis PHP yang berfungsi sebagai middleware antara aplikasi SIMRS dengan berbagai layanan eksternal, khususnya SATUSEHAT Platform.</p>
            <?php if (!$databaseReady): ?>
                <button class="environment-status status-start" type="button" data-open-database-modal>Start Now <span aria-hidden="true">→</span></button>
            <?php else: ?>
                <div class="environment-status <?= $appEnvironment === 'production' ? 'status-production' : 'status-development' ?>">
                    <span class="check-icon" aria-hidden="true">✓</span>
                    <?= $escape(strtoupper($appEnvironment)) ?>
                </div>
            <?php endif; ?>
            <?php if ($status['ready']): ?><p class="hero-note"><span class="status-dot"></span>Aplikasi siap digunakan</p>
            <?php else: ?><p class="hero-note"><?= $escape($status['message']) ?></p><?php endif; ?>
        </div>
        <div class="hero-art"><img src="assets/animate/integrate.svg" alt="Ilustrasi integrasi sistem kesehatan"></div>
    </section>

    <section class="section-wrap setup-section" id="api-key">
        <article class="feature-card api-card">
            <div class="feature-heading"><span class="feature-icon" aria-hidden="true">⌘</span><h2>API Key</h2></div>
            <?php if (!$databaseReady): ?>
                <div class="notice notice-warning" role="alert">File `.env` belum lengkap atau database belum siap. Klik <strong>Start Now</strong> pada bagian atas halaman untuk mengatur koneksi database terlebih dahulu.</div>
            <?php elseif ($canCreateInitialApiKey): ?>
                <div class="feature-columns">
                    <div class="feature-copy"><p>Agar sistem dapat menerima request dengan aman, atur API Key untuk pertama kali. Pengaturan ini memerlukan `.env` dan database yang siap, tanpa menunggu akun dibuat.</p><p class="muted-copy">Sistem membuat Client ID berawalan <code>clinet_</code> dan Client Key secara acak. Status API Key otomatis Aktif. Simpan kedua kredensial dari modal sukses.</p></div>
                    <div class="feature-form-wrap">
                        <?php if ($apiKeyError !== ''): ?><div class="notice notice-error" role="alert"><?= $escape($apiKeyError) ?></div><?php endif; ?>
                        <form method="post" action="install.php#api-key" autocomplete="off" data-loading-form>
                            <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['installer_csrf']) ?>">
                            <input type="hidden" name="setup_mode" value="create_api_key">
                            <h3>Buat API Key</h3>
                            <div class="form-grid api-key-fields">
                                <label>API Name<input id="api_name" name="api_name" required maxlength="255" placeholder="Contoh: SIMRS Utama" value="<?= $escape($_POST['api_name'] ?? '') ?>"></label>
                                <label class="field-full">API Description<textarea id="api_description" name="api_description" rows="2" required placeholder="Jelaskan kegunaan API Key ini"><?= $escape($_POST['api_description'] ?? '') ?></textarea></label>
                                <label>Expired Duration (jam)<input id="expired_duration" name="expired_duration" type="number" min="1" required value="<?= $escape($_POST['expired_duration'] ?? '24') ?>"></label>
                            </div>
                            <button class="button button-primary button-wide" type="submit"><span class="button-label">Buat API Key</span><span class="button-spinner" aria-hidden="true"></span></button>
                        </form>
                    </div>
                </div>
            <?php elseif ($createdApiKey !== null): ?>
                <div class="notice notice-success"><strong>API Key berhasil dibuat.</strong> Salin Client ID dan Client Key dari modal sebelum menutupnya.</div>
                <p class="feature-copy">Nama API: <strong><?= $escape($createdApiKey['api_name']) ?></strong> · Status: <?= (int) $createdApiKey['status'] === 1 ? 'Aktif' : 'Nonaktif' ?></p>
            <?php elseif ($apiKeyCount !== null && $apiKeyCount > 0): ?>
                <div class="notice notice-success"><strong>API Key sudah dibuat.</strong> Pengelolaan API Key selanjutnya dilakukan melalui service API.</div>
            <?php else: ?>
                <div class="notice notice-neutral"><?= $environmentConfigured ? 'Tabel API Key belum tersedia. Selesaikan pengaturan database terlebih dahulu.' : 'Selesaikan pengaturan `.env` dan database terlebih dahulu. Form API Key pertama kali akan tersedia setelah konfigurasi tersebut siap.' ?></div>
            <?php endif; ?>
        </article>
    </section>

    <section class="section-wrap mb-4" id="account">
        <article class="feature-card account-card">
            <div class="feature-heading"><span class="feature-icon" aria-hidden="true">♙</span><h2>Account</h2></div>
            <?php if (!$databaseReady): ?>
                <div class="notice notice-error" role="alert">File `.env` belum lengkap atau database belum siap. Klik <strong>Start Now</strong> pada bagian atas halaman sebelum mengatur API Key atau Account.</div>
            <?php elseif ($status['ready']): ?>
                <div class="notice notice-success"><strong>Akun administrator sudah tersedia.</strong><br>Setup akun pertama selesai. Data akun selanjutnya dapat dikelola melalui service API.</div>
            <?php elseif ($status['mode'] === 'admin' && $apiKeyCount !== null && $apiKeyCount > 0): ?>
                <p class="account-intro">Database dan konfigurasi sudah siap. Buat akun administrator pertama untuk menyelesaikan instalasi.</p>
                <?php if ($installError !== ''): ?><div class="notice notice-error" role="alert"><?= $escape($installError) ?></div><?php endif; ?>
                <form method="post" action="install.php#account" autocomplete="off" data-loading-form>
                    <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['installer_csrf']) ?>"><input type="hidden" name="setup_mode" value="create_admin">
                    <div class="form-grid account-form-grid">
                        <label>Nama Lengkap<input id="admin_name" name="admin_name" required maxlength="255" placeholder="Masukkan nama lengkap" value="<?= $escape($_POST['admin_name'] ?? '') ?>"></label>
                        <label>Nomor Kontak<input id="admin_phone" name="admin_phone" type="tel" maxlength="15" placeholder="Masukkan nomor telepon"></label>
                        <label>Alamat Email<input id="admin_email" name="admin_email" type="email" required maxlength="255" placeholder="nama@contoh.com" value="<?= $escape($_POST['admin_email'] ?? '') ?>"></label>
                        <label>Password<input id="admin_password" name="admin_password" type="password" minlength="12" autocomplete="new-password" required placeholder="Minimal 12 karakter"></label>
                        <label>Ulangi Password<input id="admin_password_confirm" name="admin_password_confirm" type="password" minlength="12" autocomplete="new-password" required placeholder="Masukkan ulang kata sandi"></label>
                        <span class="password-toggle"><input id="show-admin-password" type="checkbox" data-show-passwords="admin_password,admin_password_confirm"><label for="show-admin-password">Tampilkan Password</label></span>
                    </div>
                    <button class="button button-primary button-wide account-submit" type="submit"><span class="button-label">Simpan Akun</span><span class="button-spinner" aria-hidden="true"></span></button>
                </form>
            <?php else: ?>
                <?php if ($installError !== ''): ?><div class="notice notice-error" role="alert"><?= $escape($installError) ?></div><?php endif; ?>
                <div class="notice notice-error" role="alert">Buat API Key awal terlebih dahulu. Form pembuatan akun akan tersedia setelah API Key berhasil disimpan.</div>
            <?php endif; ?>
        </article>
        <?php if ($status['ready']): ?>
            <a class="button button-primary button-wide account-app-link mb-4" href="index.php">
                Ke Halaman Aplikasi <i class="bi bi-arrow-right-circle"></i>
            </a>
        <?php endif; ?>
    </section>

    <section class="section-wrap readme-section mt-4" id="readme">
        <div class="readme-heading"><h2><span aria-hidden="true">.</span>Readme</h2><div class="readme-tabs" role="group" aria-label="Mode tampilan README"><button class="is-active" type="button" data-readme-mode="preview" aria-pressed="true">Preview</button><button type="button" data-readme-mode="markdown" aria-pressed="false">Markdown</button></div></div>
        <div class="readme-panel" data-readme-panel="preview"><div class="doc-content"><?= $readmeHtml ?></div></div>
        <pre class="readme-panel markdown-panel" data-readme-panel="markdown" hidden><code><?= $escape($readmeMarkdown) ?></code></pre>
    </section>
</main>

<footer class="site-footer"><small>&copy; <?= gmdate('Y') ?> RZF Medis Integrator</small></footer>

<div class="modal-backdrop database-backdrop" id="database-modal" role="presentation" <?= $showDatabaseModal ? '' : 'hidden' ?>>
    <section class="result-modal database-modal-card" role="dialog" aria-modal="true" aria-labelledby="database-modal-title" aria-describedby="database-modal-description">
        <button class="modal-close" type="button" data-close-database-modal aria-label="Tutup">×</button>
        <p class="eyebrow">PENGATURAN AWAL</p>
        <h2 id="database-modal-title">Konfigurasi Aplikasi & Database</h2>
        <p id="database-modal-description">Isi parameter koneksi dan aplikasi. Database baru akan dibuat, lalu skema dipasang jika database masih kosong.</p>
        <?php if ($databaseError !== ''): ?><div class="notice notice-error" role="alert"><?= $escape($databaseError) ?></div><?php endif; ?>
        <form method="post" action="install.php#database-modal" autocomplete="off" data-loading-form>
            <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['installer_csrf']) ?>">
            <input type="hidden" name="setup_mode" value="save_database">
            <div class="form-grid">
                <label>URL aplikasi<input id="app_url" name="app_url" type="url" required value="<?= $escape($_POST['app_url'] ?? $environment['APP_URL'] ?? 'http://localhost/rzf-medis-integrator') ?>"></label>
                <label>Lingkungan aplikasi<select id="app_env" name="app_env" required><option value="development"<?= strtolower((string) ($_POST['app_env'] ?? $environment['APP_ENV'] ?? 'production')) === 'development' ? ' selected' : '' ?>>Development</option><option value="production"<?= strtolower((string) ($_POST['app_env'] ?? $environment['APP_ENV'] ?? 'production')) === 'production' ? ' selected' : '' ?>>Production</option></select></label>
                <label>Host database<input id="db_host" name="db_host" required value="<?= $escape($_POST['db_host'] ?? $environment['DB_HOST'] ?? 'localhost') ?>"></label>
                <label>Port database<input id="db_port" name="db_port" type="number" min="1" max="65535" required value="<?= $escape($_POST['db_port'] ?? $environment['DB_PORT'] ?? '3306') ?>"></label>
                <label>Nama database<input id="db_name" name="db_name" pattern="[A-Za-z0-9_]+" required value="<?= $escape($_POST['db_name'] ?? $environment['DB_NAME'] ?? 'rzf_medis') ?>"></label>
                <label>Pengguna database<input id="db_user" name="db_user" required value="<?= $escape($_POST['db_user'] ?? $environment['DB_USER'] ?? 'root') ?>"></label>
                <label>Password database<input id="db_password" name="db_password" type="password" autocomplete="new-password"><small>Kosongkan untuk memakai password yang tersimpan.</small></label>
                <label>Origin CORS yang diizinkan<input id="cors_allowed_origins" name="cors_allowed_origins" value="<?= $escape($_POST['cors_allowed_origins'] ?? $environment['CORS_ALLOWED_ORIGINS'] ?? '') ?>"></label>
                <label>Maksimum request<input id="rate_limit_max_hit" name="rate_limit_max_hit" type="number" min="1" required value="<?= $escape($_POST['rate_limit_max_hit'] ?? $environment['RATE_LIMIT_MAX_HIT'] ?? '5') ?>"></label>
                <label>Jendela rate limit (detik)<input id="rate_limit_window" name="rate_limit_window" type="number" min="1" required value="<?= $escape($_POST['rate_limit_window'] ?? $environment['RATE_LIMIT_WINDOW'] ?? '60') ?>"></label>
            </div>
            <button class="button button-primary button-wide" type="submit"><span class="button-label">Simpan Pengaturan</span><span class="button-spinner" aria-hidden="true"></span></button>
        </form>
    </section>
</div>

<?php if ($createdApiKey !== null): ?>
<div class="modal-backdrop" id="api-key-modal" role="presentation">
    <section class="result-modal" role="dialog" aria-modal="true" aria-labelledby="modal-title" aria-describedby="modal-description">
        <button class="modal-close" type="button" data-close-modal aria-label="Tutup">×</button>
        <span class="modal-check" aria-hidden="true">✓</span>
        <h2 id="modal-title">API Key berhasil dibuat</h2>
        <p id="modal-description">Simpan kedua nilai ini sekarang. Client Key tidak dapat ditampilkan kembali setelah modal ditutup.</p>
        <label>Client ID<span class="copy-field"><input id="result-client-id" readonly value="<?= $escape($createdApiKey['client_id']) ?>"><button class="button button-light" type="button" data-copy-target="result-client-id">Salin</button></span></label>
        <label>Client Key<span class="copy-field"><input id="result-client-key" readonly value="<?= $escape($createdApiKey['client_key'] ?? '') ?>"><button class="button button-light" type="button" data-copy-target="result-client-key">Salin</button></span></label>
        <button class="button button-primary button-wide" type="button" data-close-modal>Selesai</button>
    </section>
</div>
<?php endif; ?>

<script src="assets/js/install.js" defer></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js"></script>
<?php if ($databaseSetupSuccess): ?>
<script>
if (window.Swal) {
    Swal.fire({
        title: 'Pengaturan berhasil',
        text: 'Koneksi database dan skema aplikasi sudah siap.',
        icon: 'success',
        confirmButtonText: 'Lanjutkan'
    }).then(function () {
        window.location.replace('install.php');
    });
} else {
    window.alert('Pengaturan database berhasil disimpan.');
    window.location.replace('install.php');
}
</script>
<?php endif; ?>
</body>
</html>
