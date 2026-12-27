<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur Referensi Imunisasi (tabel `imunisasi_referensi`):
 * akses, CSRF, format tampilan, akses data, filter tabel, validasi, dan hitung pemakaian pada tabel `imunisasi`.
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// ====================================================================
// KONSTANTA
// ====================================================================

// ---------- System default kode vaksin (K4, tetap dapat diubah) ----------
function imunisasiReferenceDefaultSystem(): string
{
    return 'http://hl7.org/fhir/sid/cvx';
}

// ---------- Batas ukuran file import (2 MB) ----------
function imunisasiReferenceImportMaxBytes(): int
{
    return 2 * 1024 * 1024;
}

// ---------- Header template import (urutan kolom A–G) ----------
function imunisasiReferenceImportHeaders(): array
{
    return ['No', 'Nama Vaksin', 'Kode CVX', 'Kode Kemenkes', 'Display', 'System', 'Target Penyakit'];
}

// ---------- Kolom yang dapat dicari (nilai filter => kolom) ----------
function imunisasiReferenceSearchColumns(): array
{
    return [
        'nama_vaksin'     => 'r.nama_vaksin',
        'kode_cvx'        => 'r.kode_cvx',
        'kode_kemenkes'   => 'r.kode_kemenkes',
        'display_vaksin'  => 'r.display_vaksin',
        'target_penyakit' => 'r.target_penyakit',
    ];
}

// ---------- Kolom yang dapat dijadikan dasar urutan ----------
function imunisasiReferenceOrderColumns(): array
{
    return [
        'id_imunisasi_referensi' => 'r.id_imunisasi_referensi',
        'nama_vaksin'            => 'r.nama_vaksin',
        'kode_cvx'               => 'r.kode_cvx',
        'display_vaksin'         => 'r.display_vaksin',
        'target_penyakit'        => 'r.target_penyakit',
        'status'                 => 'r.status',
    ];
}

// ====================================================================
// HELPER UMUM
// ====================================================================

function imunisasiReferenceEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function imunisasiReferenceHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function imunisasiReferenceAccountId(): ?int
{
    global $SessionIdAkses;
    return !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;
}

function imunisasiReferenceJson(array $payload, int $httpCode = 200): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function imunisasiReferenceInput(string $key, ?array $source = null): string
{
    $source = $source ?? $_POST;
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// ---------- ID positif dari array sumber (0 bila tidak valid) ----------
function imunisasiReferencePostId(string $key, ?array $source = null): int
{
    $source = $source ?? $_POST;
    $id = filter_var($source[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

// ---------- CSRF ----------
function imunisasiReferenceCsrfToken(): string
{
    if (empty($_SESSION['csrf_imunisasi_reference'])) {
        $_SESSION['csrf_imunisasi_reference'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_imunisasi_reference'];
}

function imunisasiReferenceRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_imunisasi_reference'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        imunisasiReferenceJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ====================================================================
// FORMAT TAMPILAN
// ====================================================================

// ---------- Memotong teks maksimal 20 karakter, teks lengkap pada atribut title ----------
function imunisasiReferenceTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    $short = mb_strlen($text, 'UTF-8') <= $limit ? $text : mb_substr($text, 0, $limit, 'UTF-8') . '...';
    return '<span title="' . imunisasiReferenceEscape($text) . '">' . imunisasiReferenceEscape($short) . '</span>';
}

// ---------- Teks aman HTML, '-' bila kosong ----------
function imunisasiReferenceText($value): string
{
    $text = trim((string) ($value ?? ''));
    return $text === '' ? '-' : imunisasiReferenceEscape($text);
}

// ---------- Badge status (1 Active, 0 Deleted) ----------
function imunisasiReferenceStatusBadge($status): string
{
    return (int) $status === 1
        ? '<span class="badge bg-success">Active</span>'
        : '<span class="badge bg-danger">Deleted</span>';
}

function imunisasiReferenceStatusLabel($status): string
{
    return (int) $status === 1 ? 'Active' : 'Deleted';
}

function imunisasiReferenceUserTimezone(): DateTimeZone
{
    $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        return new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        return new DateTimeZone('UTC');
    }
}

// ---------- Waktu UTC tersimpan pada zona waktu pengguna ----------
function imunisasiReferenceFormatDate($value, string $format = 'd/m/Y H:i T'): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone(imunisasiReferenceUserTimezone())->format($format) : '-';
}

function imunisasiReferenceFormatUser($name, $userId): string
{
    $name = trim((string) ($name ?? ''));
    if ($name !== '') {
        return $name;
    }
    return !empty($userId) ? 'Account #' . (int) $userId : '-';
}

// ---------- Baris label : nilai (nilai sudah aman HTML) ----------
function imunisasiReferenceRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . imunisasiReferenceEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

// ---------- Judul segmen ----------
function imunisasiReferenceRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . imunisasiReferenceEscape($title) . '</h6>';
}

// ---------- Ringkasan informasi referensi (dipakai detail, hapus, dan pulihkan) ----------
function imunisasiReferenceRenderSummary(array $data): void
{
    imunisasiReferenceRenderSection('Informasi Referensi Imunisasi');
    imunisasiReferenceRenderRows([
        'Nama Vaksin'           => imunisasiReferenceText($data['nama_vaksin']),
        'Kode CVX'              => imunisasiReferenceText($data['kode_cvx']),
        'Kode Kemenkes (KFA)'   => imunisasiReferenceText($data['kode_kemenkes']),
        'Display'               => imunisasiReferenceText($data['display_vaksin']),
        'System'                => imunisasiReferenceText($data['system_vaksin']),
        'Target Penyakit'       => imunisasiReferenceText($data['target_penyakit']),
    ]);
}

// ====================================================================
// AKSES DATA
// ====================================================================

function imunisasiReferenceSelectSql(): string
{
    return 'SELECT r.*, ca.name AS createByName, ua.name AS updateByName
            FROM imunisasi_referensi r
            LEFT JOIN account ca ON ca.accountId = r.CreateBy
            LEFT JOIN account ua ON ua.accountId = r.UpdateBy';
}

function imunisasiReferenceGetRecord(int $id, bool $lock = false): ?array
{
    global $Conn;
    $sql = $lock
        ? 'SELECT * FROM imunisasi_referensi WHERE id_imunisasi_referensi = :id FOR UPDATE'
        : imunisasiReferenceSelectSql() . ' WHERE r.id_imunisasi_referensi = :id LIMIT 1';
    $stmt = $Conn->prepare($sql);
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Jumlah data imunisasi pasien yang memakai referensi (berdasarkan ID atau nama vaksin) ----------
function imunisasiReferenceUsageCount(int $id, string $namaVaksin): int
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT COUNT(*) FROM imunisasi WHERE id_imunisasi_referensi = :id OR nama_vaksin = :nama');
    $stmt->execute([':id' => $id, ':nama' => $namaVaksin]);
    return (int) $stmt->fetchColumn();
}

// ---------- Muat data untuk fragmen HTML (detail/edit/hapus); hentikan dengan alert bila gagal ----------
function imunisasiReferenceLoadForFragment(string $feature): array
{
    if (!imunisasiReferenceHasAccess($feature)) {
        http_response_code(403);
        echo '<div class="alert alert-danger mb-0"><small>Sesi berakhir atau akses ditolak.</small></div>';
        exit;
    }
    $id = imunisasiReferencePostId('id_imunisasi_referensi');
    $data = $id > 0 ? imunisasiReferenceGetRecord($id) : null;
    if (!$data) {
        http_response_code(404);
        echo '<div class="alert alert-danger mb-0"><small>Data referensi imunisasi tidak ditemukan.</small></div>';
        exit;
    }
    return $data;
}

// ====================================================================
// FILTER DAN URUTAN TABEL
// ====================================================================

// ---------- WHERE dan parameter dari filter (POST tabel / GET export) ----------
function imunisasiReferenceBuildFilter(array $source): array
{
    $where = [];
    $params = [];

    if (($source['show_deleted'] ?? '') !== '1') {
        $where[] = 'r.status = 1';
    }

    $keyword = imunisasiReferenceInput('keyword', $source);
    if ($keyword !== '') {
        $columns = imunisasiReferenceSearchColumns();
        $keywordBy = imunisasiReferenceInput('keyword_by', $source);
        $pattern = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        if (isset($columns[$keywordBy])) {
            $where[] = 'LOWER(COALESCE(' . $columns[$keywordBy] . ", '')) LIKE :keyword";
            $params[':keyword'] = $pattern;
        } else {
            $parts = [];
            $index = 0;
            foreach ($columns as $column) {
                $name = ':keyword' . $index++;
                $parts[] = 'LOWER(COALESCE(' . $column . ", '')) LIKE " . $name;
                $params[$name] = $pattern;
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }
    }

    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

function imunisasiReferenceBuildOrder(array $source): string
{
    $columns = imunisasiReferenceOrderColumns();
    $orderBy = $columns[imunisasiReferenceInput('OrderBy', $source)] ?? 'r.id_imunisasi_referensi';
    $direction = strtoupper(imunisasiReferenceInput('ShortBy', $source)) === 'ASC' ? 'ASC' : 'DESC';
    $order = ' ORDER BY ' . $orderBy . ' ' . $direction;
    if ($orderBy !== 'r.id_imunisasi_referensi') {
        $order .= ', r.id_imunisasi_referensi DESC';
    }
    return $order;
}

// ====================================================================
// VALIDASI
// ====================================================================

// ---------- Validasi dan normalisasi input form/import; melempar InvalidArgumentException ----------
function imunisasiReferenceValidate(array $source): array
{
    $data = [
        'nama_vaksin'     => imunisasiReferenceInput('nama_vaksin', $source),
        'kode_cvx'        => imunisasiReferenceInput('kode_cvx', $source),
        'kode_kemenkes'   => imunisasiReferenceInput('kode_kemenkes', $source),
        'display_vaksin'  => imunisasiReferenceInput('display_vaksin', $source),
        'system_vaksin'   => imunisasiReferenceInput('system_vaksin', $source),
        'target_penyakit' => imunisasiReferenceInput('target_penyakit', $source),
    ];

    if ($data['nama_vaksin'] === '') {
        throw new InvalidArgumentException('The vaccine name is required.');
    }

    $limits = [
        'nama_vaksin'     => ['The vaccine name', 255],
        'kode_cvx'        => ['The CVX code', 50],
        'kode_kemenkes'   => ['The KFA code', 50],
        'display_vaksin'  => ['The display', 255],
        'system_vaksin'   => ['The system', 2000],
        'target_penyakit' => ['The target disease', 255],
    ];
    foreach ($limits as $key => [$label, $max]) {
        if (mb_strlen($data[$key], 'UTF-8') > $max) {
            throw new InvalidArgumentException($label . ' must not exceed ' . $max . ' characters.');
        }
    }

    if ($data['kode_cvx'] !== '' && !preg_match('/^[A-Za-z0-9.\-]+$/', $data['kode_cvx'])) {
        throw new InvalidArgumentException('The CVX code may only contain letters, digits, dots, and hyphens.');
    }
    if ($data['kode_kemenkes'] !== '' && !preg_match('/^[0-9]+$/', $data['kode_kemenkes'])) {
        throw new InvalidArgumentException('The KFA code may only contain digits.');
    }
    if ($data['system_vaksin'] !== '') {
        $scheme = strtolower((string) parse_url($data['system_vaksin'], PHP_URL_SCHEME));
        if (filter_var($data['system_vaksin'], FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('The system must be a valid http:// or https:// URL.');
        }
    }

    return $data;
}

// ---------- Cek duplikat nama vaksin, kode CVX, dan kode KFA (termasuk data Deleted, K5) ----------
function imunisasiReferenceFindDuplicate(array $data, int $excludeId = 0): ?string
{
    global $Conn;
    $checks = [
        'nama_vaksin'   => 'The vaccine name',
        'kode_cvx'      => 'The CVX code',
        'kode_kemenkes' => 'The KFA code',
    ];
    foreach ($checks as $column => $label) {
        if ($data[$column] === '') {
            continue;
        }
        $stmt = $Conn->prepare(
            'SELECT id_imunisasi_referensi, nama_vaksin, status FROM imunisasi_referensi
             WHERE ' . $column . ' = :value AND id_imunisasi_referensi <> :id LIMIT 1'
        );
        $stmt->execute([':value' => $data[$column], ':id' => $excludeId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $label . ' "' . $data[$column] . '" is already used by "' . $row['nama_vaksin']
                . '" (ID ' . (int) $row['id_imunisasi_referensi'] . ', ' . imunisasiReferenceStatusLabel($row['status']) . ').';
        }
    }
    return null;
}

// ---------- Nilai kosong disimpan sebagai NULL ----------
function imunisasiReferenceNullable(string $value): ?string
{
    return $value === '' ? null : $value;
}

// ---------- Simpan data baru; mengembalikan ID ----------
function imunisasiReferenceInsert(array $data, ?int $accountId): int
{
    global $Conn;
    $stmt = $Conn->prepare(
        'INSERT INTO imunisasi_referensi
            (nama_vaksin, kode_cvx, kode_kemenkes, display_vaksin, system_vaksin, target_penyakit, status, CreateAt, CreateBy)
         VALUES (:nama, :cvx, :kfa, :display, :system, :target, 1, :createAt, :createBy)'
    );
    $stmt->execute([
        ':nama'     => $data['nama_vaksin'],
        ':cvx'      => imunisasiReferenceNullable($data['kode_cvx']),
        ':kfa'      => imunisasiReferenceNullable($data['kode_kemenkes']),
        ':display'  => imunisasiReferenceNullable($data['display_vaksin']),
        ':system'   => imunisasiReferenceNullable($data['system_vaksin']),
        ':target'   => imunisasiReferenceNullable($data['target_penyakit']),
        ':createAt' => gmdate('Y-m-d H:i:s'),
        ':createBy' => $accountId,
    ]);
    return (int) $Conn->lastInsertId();
}

// ---------- Pesan untuk pelanggaran UNIQUE yang lolos pengecekan (race condition) ----------
function imunisasiReferenceIsDuplicateError(Throwable $exception): bool
{
    return $exception instanceof PDOException
        && (string) $exception->getCode() === '23000'
        && (int) ($exception->errorInfo[1] ?? 0) === 1062;
}
