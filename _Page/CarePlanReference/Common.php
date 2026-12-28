<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur Referensi Rencana Perawatan (tabel `care_plan_reference`):
 * akses, CSRF, format tampilan, akses data, filter tabel, validasi, dan hitung pemakaian pada tabel `care_plan`.
 * Fitur ini hanya lokal, tanpa proses pengiriman ke SATUSEHAT (K1).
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

// ---------- System default kategori care plan: SNOMED CT sesuai dokumentasi SATUSEHAT (K6) ----------
function carePlanReferenceDefaultSystem(): string
{
    return 'http://snomed.info/sct';
}

// ---------- Pilihan cepat URL system (klik 2x pada isian System); label => URL ----------
function carePlanReferenceSystemOptions(): array
{
    return ['SNOMED CT' => carePlanReferenceDefaultSystem()];
}

// ---------- Panjang maksimal Code, mengikuti care_plan.CarePlanCategoryCode varchar(20) (K3) ----------
function carePlanReferenceCodeMaxLength(): int
{
    return 20;
}

// ---------- Batas ukuran file import (2 MB) ----------
function carePlanReferenceImportMaxBytes(): int
{
    return 2 * 1024 * 1024;
}

// ---------- Header template import (urutan kolom A–E) ----------
function carePlanReferenceImportHeaders(): array
{
    return ['No', 'Rencana Perawatan', 'Display', 'Code', 'System'];
}

// ---------- Kolom yang dapat dicari (nilai filter => kolom) ----------
function carePlanReferenceSearchColumns(): array
{
    return [
        'CarePlanCategoryName'    => 'r.CarePlanCategoryName',
        'CarePlanCategoryDisplay' => 'r.CarePlanCategoryDisplay',
        'CarePlanCategoryCode'    => 'r.CarePlanCategoryCode',
        'CarePlanCategorySystem'  => 'r.CarePlanCategorySystem',
    ];
}

// ---------- Kolom yang dapat dijadikan dasar urutan ----------
function carePlanReferenceOrderColumns(): array
{
    return [
        'CarePlanReferenceId'     => 'r.CarePlanReferenceId',
        'CarePlanCategoryName'    => 'r.CarePlanCategoryName',
        'CarePlanCategoryDisplay' => 'r.CarePlanCategoryDisplay',
        'CarePlanCategoryCode'    => 'r.CarePlanCategoryCode',
        'CarePlanCategorySystem'  => 'r.CarePlanCategorySystem',
    ];
}

// ====================================================================
// HELPER UMUM
// ====================================================================

function carePlanReferenceEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function carePlanReferenceHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function carePlanReferenceAccountId(): ?int
{
    global $SessionIdAkses;
    return !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;
}

function carePlanReferenceJson(array $payload, int $httpCode = 200): void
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

function carePlanReferenceInput(string $key, ?array $source = null): string
{
    $source = $source ?? $_POST;
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// ---------- ID positif dari array sumber (0 bila tidak valid) ----------
function carePlanReferencePostId(string $key, ?array $source = null): int
{
    $source = $source ?? $_POST;
    $id = filter_var($source[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

// ---------- CSRF ----------
function carePlanReferenceCsrfToken(): string
{
    if (empty($_SESSION['csrf_care_plan_reference'])) {
        $_SESSION['csrf_care_plan_reference'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_care_plan_reference'];
}

function carePlanReferenceRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_care_plan_reference'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        carePlanReferenceJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ====================================================================
// FORMAT TAMPILAN
// ====================================================================

// ---------- Memotong teks maksimal 20 karakter, teks lengkap pada atribut title ----------
function carePlanReferenceTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    $short = mb_strlen($text, 'UTF-8') <= $limit ? $text : mb_substr($text, 0, $limit, 'UTF-8') . '...';
    return '<span title="' . carePlanReferenceEscape($text) . '">' . carePlanReferenceEscape($short) . '</span>';
}

// ---------- Teks aman HTML, '-' bila kosong ----------
function carePlanReferenceText($value): string
{
    $text = trim((string) ($value ?? ''));
    return $text === '' ? '-' : carePlanReferenceEscape($text);
}

function carePlanReferenceUserTimezone(): DateTimeZone
{
    $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        return new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        return new DateTimeZone('UTC');
    }
}

// ---------- Waktu UTC tersimpan pada zona waktu pengguna ----------
function carePlanReferenceFormatDate($value, string $format = 'd/m/Y H:i T'): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone(carePlanReferenceUserTimezone())->format($format) : '-';
}

// ---------- Nama akun; '-' bila akun tidak ada atau sudah dihapus ----------
function carePlanReferenceFormatUser($name): string
{
    $name = trim((string) ($name ?? ''));
    return $name !== '' ? $name : '-';
}

// ---------- Baris label : nilai (nilai sudah aman HTML) ----------
function carePlanReferenceRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . carePlanReferenceEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

// ---------- Judul segmen ----------
function carePlanReferenceRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . carePlanReferenceEscape($title) . '</h6>';
}

// ---------- Ringkasan informasi referensi (dipakai detail dan hapus) ----------
function carePlanReferenceRenderSummary(array $data): void
{
    carePlanReferenceRenderSection('Informasi Referensi Rencana Perawatan');
    carePlanReferenceRenderRows([
        'Rencana Perawatan' => carePlanReferenceText($data['CarePlanCategoryName']),
        'Display'           => carePlanReferenceText($data['CarePlanCategoryDisplay']),
        'Code'              => carePlanReferenceText($data['CarePlanCategoryCode']),
        'System'            => carePlanReferenceText($data['CarePlanCategorySystem']),
    ]);
}

// ---------- Metadata pembuatan dan perubahan ----------
function carePlanReferenceRenderMetadata(array $data): void
{
    carePlanReferenceRenderSection('Metadata');
    carePlanReferenceRenderRows([
        'Dibuat Pada'     => carePlanReferenceEscape(carePlanReferenceFormatDate($data['CreateAt'])),
        'Dibuat Oleh'     => carePlanReferenceEscape(carePlanReferenceFormatUser($data['createByName'] ?? null)),
        'Diperbarui Pada' => carePlanReferenceEscape(carePlanReferenceFormatDate($data['UpdateAt'])),
        'Diperbarui Oleh' => carePlanReferenceEscape(carePlanReferenceFormatUser($data['updateByName'] ?? null)),
    ]);
}

// ====================================================================
// AKSES DATA
// ====================================================================

function carePlanReferenceSelectSql(): string
{
    return 'SELECT r.*, ca.name AS createByName, ua.name AS updateByName
            FROM care_plan_reference r
            LEFT JOIN account ca ON ca.accountId = r.CreateBy
            LEFT JOIN account ua ON ua.accountId = r.UpdateBy';
}

function carePlanReferenceGetRecord(int $id, bool $lock = false): ?array
{
    global $Conn;
    $sql = $lock
        ? 'SELECT * FROM care_plan_reference WHERE CarePlanReferenceId = :id FOR UPDATE'
        : carePlanReferenceSelectSql() . ' WHERE r.CarePlanReferenceId = :id LIMIT 1';
    $stmt = $Conn->prepare($sql);
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Jumlah data care_plan yang memakai referensi (K2) ----------
function carePlanReferenceUsageCount(int $id): int
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT COUNT(*) FROM care_plan WHERE CarePlanReferenceId = :id');
    $stmt->execute([':id' => $id]);
    return (int) $stmt->fetchColumn();
}

// ---------- Muat data untuk fragmen HTML (detail/edit/hapus); hentikan dengan alert bila gagal ----------
function carePlanReferenceLoadForFragment(string $feature): array
{
    if (!carePlanReferenceHasAccess($feature)) {
        http_response_code(403);
        echo '<div class="alert alert-danger mb-0"><small>Sesi berakhir atau akses ditolak.</small></div>';
        exit;
    }
    $id = carePlanReferencePostId('CarePlanReferenceId');
    $data = $id > 0 ? carePlanReferenceGetRecord($id) : null;
    if (!$data) {
        http_response_code(404);
        echo '<div class="alert alert-danger mb-0"><small>Data referensi rencana perawatan tidak ditemukan.</small></div>';
        exit;
    }
    return $data;
}

// ====================================================================
// FILTER DAN URUTAN TABEL
// ====================================================================

// ---------- WHERE dan parameter dari filter tabel ----------
function carePlanReferenceBuildFilter(array $source): array
{
    $where = [];
    $params = [];

    $keyword = carePlanReferenceInput('keyword', $source);
    if ($keyword !== '') {
        $columns = carePlanReferenceSearchColumns();
        $keywordBy = carePlanReferenceInput('keyword_by', $source);
        $pattern = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        if (isset($columns[$keywordBy])) {
            $where[] = 'LOWER(' . $columns[$keywordBy] . ') LIKE :keyword';
            $params[':keyword'] = $pattern;
        } else {
            $parts = [];
            $index = 0;
            foreach ($columns as $column) {
                $name = ':keyword' . $index++;
                $parts[] = 'LOWER(' . $column . ') LIKE ' . $name;
                $params[$name] = $pattern;
            }
            $where[] = '(' . implode(' OR ', $parts) . ')';
        }
    }

    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

function carePlanReferenceBuildOrder(array $source): string
{
    $columns = carePlanReferenceOrderColumns();
    $orderBy = $columns[carePlanReferenceInput('OrderBy', $source)] ?? 'r.CarePlanReferenceId';
    $direction = strtoupper(carePlanReferenceInput('ShortBy', $source)) === 'ASC' ? 'ASC' : 'DESC';
    $order = ' ORDER BY ' . $orderBy . ' ' . $direction;
    if ($orderBy !== 'r.CarePlanReferenceId') {
        $order .= ', r.CarePlanReferenceId DESC';
    }
    return $order;
}

// ====================================================================
// VALIDASI
// ====================================================================

// ---------- Sanitasi teks: spasi berlebih dirapikan; karakter kontrol ditolak ----------
function carePlanReferenceClean(string $value, string $label): string
{
    if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value)) {
        throw new InvalidArgumentException($label . ' contains invalid characters.');
    }
    $clean = preg_replace('/\s+/u', ' ', trim($value));
    if ($clean === null) {
        throw new InvalidArgumentException($label . ' must be valid UTF-8 text.');
    }
    return $clean;
}

// ---------- Validasi dan normalisasi input form/import; melempar InvalidArgumentException ----------
function carePlanReferenceValidate(array $source): array
{
    $fields = [
        'CarePlanCategoryName'    => ['The care plan name', 255],
        'CarePlanCategoryDisplay' => ['The display', 255],
        'CarePlanCategoryCode'    => ['The code', carePlanReferenceCodeMaxLength()],
        'CarePlanCategorySystem'  => ['The system', 2000],
    ];

    $data = [];
    foreach ($fields as $key => [$label, $max]) {
        $value = carePlanReferenceClean(carePlanReferenceInput($key, $source), $label);
        if ($value === '') {
            throw new InvalidArgumentException($label . ' is required.');
        }
        if (mb_strlen($value, 'UTF-8') > $max) {
            throw new InvalidArgumentException($label . ' must not exceed ' . $max . ' characters.');
        }
        $data[$key] = $value;
    }

    if (!preg_match('/^[A-Za-z0-9.\-]+$/', $data['CarePlanCategoryCode'])) {
        throw new InvalidArgumentException('The code may only contain letters, digits, dots, and hyphens.');
    }
    $scheme = strtolower((string) parse_url($data['CarePlanCategorySystem'], PHP_URL_SCHEME));
    if (filter_var($data['CarePlanCategorySystem'], FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true)) {
        throw new InvalidArgumentException('The system must be a valid http:// or https:// URL.');
    }

    return $data;
}

// ---------- Cek duplikat Code (K4) dan nama rencana perawatan; collation tabel tidak membedakan huruf besar/kecil ----------
function carePlanReferenceFindDuplicate(array $data, int $excludeId = 0): ?string
{
    global $Conn;
    $checks = [
        'CarePlanCategoryCode' => 'The code',
        'CarePlanCategoryName' => 'The care plan name',
    ];
    foreach ($checks as $column => $label) {
        $stmt = $Conn->prepare(
            'SELECT CarePlanReferenceId, CarePlanCategoryName FROM care_plan_reference
             WHERE ' . $column . ' = :value AND CarePlanReferenceId <> :id LIMIT 1'
        );
        $stmt->execute([':value' => $data[$column], ':id' => $excludeId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $label . ' "' . $data[$column] . '" is already used by "' . $row['CarePlanCategoryName']
                . '" (ID ' . (int) $row['CarePlanReferenceId'] . ').';
        }
    }
    return null;
}

// ---------- Simpan data baru; mengembalikan ID ----------
function carePlanReferenceInsert(array $data, ?int $accountId): int
{
    global $Conn;
    $stmt = $Conn->prepare(
        'INSERT INTO care_plan_reference
            (CarePlanCategoryName, CarePlanCategoryCode, CarePlanCategoryDisplay, CarePlanCategorySystem, CreateAt, CreateBy)
         VALUES (:name, :code, :display, :system, :createAt, :createBy)'
    );
    $stmt->execute([
        ':name'     => $data['CarePlanCategoryName'],
        ':code'     => $data['CarePlanCategoryCode'],
        ':display'  => $data['CarePlanCategoryDisplay'],
        ':system'   => $data['CarePlanCategorySystem'],
        ':createAt' => gmdate('Y-m-d H:i:s'),
        ':createBy' => $accountId,
    ]);
    return (int) $Conn->lastInsertId();
}
