<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . '_Config' . DIRECTORY_SEPARATOR . 'Environment.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . '_Config' . DIRECTORY_SEPARATOR . 'Installer.php';

// Siapkan sesi untuk token CSRF Installation Wizard.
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

$status = installerGetStatus();
$installError = '';

// Proses pembuatan akun awal atau instalasi baru.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals((string) $_SESSION['installer_csrf'], $csrfToken)) {
        $installError = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.';
    } else {
        try {
            if (($_POST['setup_mode'] ?? '') === 'create_admin') {
                $adminPassword = (string) ($_POST['admin_password'] ?? '');
                if ($adminPassword !== (string) ($_POST['admin_password_confirm'] ?? '')) {
                    throw new InvalidArgumentException('Password dan konfirmasi password harus sama.');
                }
                $environment = installerReadEnvironmentFile();
                $connection = new PDO(
                    sprintf(
                        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                        $environment['DB_HOST'],
                        (int) $environment['DB_PORT'],
                        $environment['DB_NAME']
                    ),
                    $environment['DB_USER'],
                    $environment['DB_PASSWORD'],
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
                );
                installerCreateInitialAdmin(
                    $connection,
                    trim((string) ($_POST['admin_name'] ?? '')),
                    trim((string) ($_POST['admin_email'] ?? '')),
                    $adminPassword
                );
            } else {
                installerRun($_POST);
            }

            $_SESSION['installer_csrf'] = bin2hex(random_bytes(32));
            header('Location: index.php?installed=1#installer', true, 303);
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

$environment = installerReadEnvironmentFile();
$readmePath = __DIR__ . DIRECTORY_SEPARATOR . 'README.md';
$readmeContent = is_file($readmePath) ? file_get_contents($readmePath) : '# Dokumentasi belum tersedia';
$markdown = new Parsedown();
$markdown->setSafeMode(true);
$readmeHtml = $markdown->text($readmeContent === false ? '' : $readmeContent);
$escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$showInstaller = !$status['ready'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0f766e">
    <title>RZF Medis Integrator</title>
    <link rel="icon" href="assets/favicon/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/favicon/favicon-32x32.png">
    <link rel="apple-touch-icon" href="assets/favicon/apple-touch-icon.png">
    <link rel="manifest" href="assets/favicon/site.webmanifest">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root { --ink: #142238; --teal: #0f766e; --soft: #f3f7f9; }
        body { color: var(--ink); background: var(--soft); padding-top: 76px; }
        .topbar { background: #10253b; }
        .hero { padding: 5rem 0; background: linear-gradient(130deg, #10253b, #0f766e); color: #fff; }
        .brand-icon { width: 2.5rem; height: 2.5rem; object-fit: contain; }
        .section-space { padding: 4rem 0; }
        .panel { border: 0; border-radius: 1rem; box-shadow: 0 12px 35px rgba(20, 34, 56, .08); }
        .doc-content { line-height: 1.7; overflow-wrap: anywhere; }
        .doc-content img, .doc-content table { max-width: 100%; }
        .doc-content table { display: block; overflow-x: auto; }
        .doc-content pre { padding: 1rem; overflow: auto; border-radius: .5rem; background: #10253b; color: #eef6f7; }
        .doc-content code { color: #0f766e; }
        .doc-content pre code { color: inherit; }
        .doc-content h1, .doc-content h2, .doc-content h3 { margin-top: 2rem; }
        .required::after { content: ' *'; color: #dc3545; }
        footer { color: #667085; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark topbar fixed-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-semibold" href="#beranda">
            <img class="brand-icon" src="assets/favicon/android-chrome-192x192.png" alt="">
            RZF Medis Integrator
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka navigasi">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="#beranda">Beranda</a>
                <?php if ($showInstaller): ?><a class="nav-link" href="#installer">Installation Wizard</a><?php endif; ?>
                <a class="nav-link" href="#dokumentasi">Dokumentasi</a>
            </div>
        </div>
    </div>
</nav>

<main>
    <section class="hero" id="beranda">
        <div class="container py-3">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="badge rounded-pill text-bg-light mb-3">Healthcare Integration Platform</span>
                    <h1 class="display-5 fw-bold">RZF Medis Integrator</h1>
                    <p class="lead mb-4">Middleware untuk menghubungkan SIMRS, klinik, puskesmas, SATUSEHAT, dan layanan API kesehatan.</p>
                    <a class="btn btn-light btn-lg" href="#dokumentasi"><i class="bi bi-journal-text me-2"></i>Baca dokumentasi</a>
                </div>
                <div class="col-lg-4">
                    <div class="p-4 rounded-4 bg-white bg-opacity-10 border border-white border-opacity-25">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <i class="bi bi-shield-check fs-2"></i>
                            <h2 class="h5 mb-0">Status instalasi</h2>
                        </div>
                        <?php if (isset($_GET['installed']) && $status['ready']): ?>
                            <p class="alert alert-success py-2">Instalasi selesai. Level Admin dan akun administrator telah dibuat.</p>
                        <?php endif; ?>
                        <?php if ($status['ready']): ?>
                            <p class="mb-0"><i class="bi bi-check-circle me-2"></i>Aplikasi siap digunakan.</p>
                        <?php else: ?>
                            <p class="mb-3"><i class="bi bi-exclamation-triangle me-2"></i><?= $escape($status['message']) ?></p>
                            <a class="btn btn-warning" href="#installer">Buka Installation Wizard</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php if ($showInstaller): ?>
    <section class="section-space" id="installer">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-9">
                    <div class="card panel">
                        <div class="card-body p-4 p-lg-5">
                            <h2 class="h3 mb-2"><i class="bi bi-magic me-2 text-success"></i>Installation Wizard</h2>
                            <p class="text-secondary mb-4">Wizard membuat database sesuai `DB_NAME`, memasang `DB/schema.sql` pada database kosong, lalu membuat level Admin dan akun pertama.</p>
                            <?php if (isset($_GET['installed']) && $status['ready']): ?>
                                <div class="alert alert-success">Instalasi selesai. Simpan kredensial administrator dengan aman.</div>
                            <?php endif; ?>
                            <?php if ($installError !== ''): ?>
                                <div class="alert alert-danger" role="alert"><?= $escape($installError) ?></div>
                            <?php endif; ?>
                            <?php if ($status['mode'] === 'blocked'): ?>
                                <div class="alert alert-warning" role="alert">Database berisi tabel yang tidak cocok dengan skema aplikasi. Wizard tidak menjalankan `DROP TABLE` pada database tersebut. Gunakan nama database baru yang kosong.</div>
                            <?php endif; ?>
                            <?php if ($status['mode'] === 'admin'): ?>
                                <div class="alert alert-info">Skema database sudah tersedia, tetapi belum ada akun. Isi data administrator pertama.</div>
                            <?php endif; ?>

                            <form method="post" action="index.php#installer" autocomplete="off">
                                <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['installer_csrf']) ?>">
                                <input type="hidden" name="setup_mode" value="<?= $status['mode'] === 'admin' ? 'create_admin' : 'install' ?>">
                                <?php if ($status['mode'] !== 'admin'): ?>
                                    <h3 class="h5 mt-3 mb-3">Konfigurasi aplikasi dan database</h3>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label required" for="app_url">URL aplikasi</label>
                                            <input class="form-control" id="app_url" name="app_url" type="url" required value="<?= $escape($_POST['app_url'] ?? $environment['APP_URL'] ?? 'http://localhost/rzf-medis-integrator') ?>">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label required" for="db_host">Host database</label>
                                            <input class="form-control" id="db_host" name="db_host" required value="<?= $escape($_POST['db_host'] ?? $environment['DB_HOST'] ?? 'localhost') ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label required" for="db_port">Port database</label>
                                            <input class="form-control" id="db_port" name="db_port" type="number" min="1" max="65535" required value="<?= $escape($_POST['db_port'] ?? $environment['DB_PORT'] ?? '3306') ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label required" for="db_name">Nama database baru</label>
                                            <input class="form-control" id="db_name" name="db_name" pattern="[A-Za-z0-9_]+" required value="<?= $escape($_POST['db_name'] ?? $environment['DB_NAME'] ?? 'rzf_medis') ?>">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label required" for="db_user">Pengguna database</label>
                                            <input class="form-control" id="db_user" name="db_user" required value="<?= $escape($_POST['db_user'] ?? $environment['DB_USER'] ?? 'root') ?>">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label" for="db_password">Password database</label>
                                            <input class="form-control" id="db_password" name="db_password" type="password" autocomplete="new-password" value="">
                                            <div class="form-text">Bila konfigurasi `.env` sudah ada dan kolom ini dikosongkan, password database saat ini akan dipakai.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label" for="cors_allowed_origins">Origin CORS yang diizinkan</label>
                                            <input class="form-control" id="cors_allowed_origins" name="cors_allowed_origins" value="<?= $escape($_POST['cors_allowed_origins'] ?? $environment['CORS_ALLOWED_ORIGINS'] ?? '') ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label required" for="rate_limit_max_hit">Maksimum request</label>
                                            <input class="form-control" id="rate_limit_max_hit" name="rate_limit_max_hit" type="number" min="1" required value="<?= $escape($_POST['rate_limit_max_hit'] ?? $environment['RATE_LIMIT_MAX_HIT'] ?? '5') ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label required" for="rate_limit_window">Jendela (detik)</label>
                                            <input class="form-control" id="rate_limit_window" name="rate_limit_window" type="number" min="1" required value="<?= $escape($_POST['rate_limit_window'] ?? $environment['RATE_LIMIT_WINDOW'] ?? '60') ?>">
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <h3 class="h5 mt-4 mb-3">Akun administrator pertama</h3>
                                <p class="text-secondary">Wizard membuat level <strong>Admin</strong> dan menautkan akun ini ke level tersebut.</p>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label required" for="admin_name">Nama</label>
                                        <input class="form-control" id="admin_name" name="admin_name" required maxlength="255" value="<?= $escape($_POST['admin_name'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required" for="admin_email">Email</label>
                                        <input class="form-control" id="admin_email" name="admin_email" type="email" required maxlength="255" value="<?= $escape($_POST['admin_email'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required" for="admin_password">Password administrator</label>
                                        <input class="form-control" id="admin_password" name="admin_password" type="password" minlength="12" autocomplete="new-password" required>
                                        <div class="form-text">Minimal 12 karakter.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label required" for="admin_password_confirm">Ulangi password</label>
                                        <input class="form-control" id="admin_password_confirm" name="admin_password_confirm" type="password" minlength="12" autocomplete="new-password" required>
                                    </div>
                                </div>
                                <div class="alert alert-secondary mt-4 mb-3">Wizard hanya memasang skema pada database kosong dan tidak akan menghapus tabel yang sudah ada.</div>
                                <button class="btn btn-success btn-lg" type="submit"><i class="bi bi-database-check me-2"></i><?= $status['mode'] === 'admin' ? 'Buat akun administrator' : 'Buat database dan instal' ?></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="section-space bg-white" id="dokumentasi">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-xl-10">
                    <article class="card panel">
                        <div class="card-body p-4 p-lg-5">
                            <h2 class="h3 mb-4">Dokumentasi proyek</h2>
                            <div class="doc-content"><?= $readmeHtml ?></div>
                        </div>
                    </article>
                </div>
            </div>
        </div>
    </section>
</main>

<footer class="py-4 text-center">
    <div class="container"><small>&copy; <?= gmdate('Y') ?> RZF Medis Integrator</small></div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.5/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
