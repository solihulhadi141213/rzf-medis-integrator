<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur Referensi Evaluasi Klinis (tabel `clinical_impression_reference`):
 * akses, CSRF, format tampilan, akses data, filter tabel, validasi, dan hitung pemakaian pada tabel `clinical_impression`.
 * Fitur ini hanya lokal: tabel tidak punya ID SATUSEHAT, sehingga tidak ada proses pengiriman.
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

// ---------- System default kategori clinical impression: SNOMED CT, tetap dapat diubah (K8) ----------
function clinicalImpressionReferenceDefaultSystem(): string
{
    return 'http://snomed.info/sct';
}

// ---------- Panjang maksimal Code, mengikuti clinical_impression.clinical_impression_code varchar(255) (K3) ----------
function clinicalImpressionReferenceCodeMaxLength(): int
{
    return 255;
}

// ---------- Panjang maksimal System, mengikuti clinical_impression.clinical_impression_system varchar(255) ----------
function clinicalImpressionReferenceSystemMaxLength(): int
{
    return 255;
}

// ---------- Batas ukuran file import (2 MB) ----------
function clinicalImpressionReferenceImportMaxBytes(): int
{
    return 2 * 1024 * 1024;
}

// ---------- Header template import (urutan kolom A–E, mengikuti kolom tabel yang diisi pengguna, K6) ----------
function clinicalImpressionReferenceImportHeaders(): array
{
    return ['No', 'Nama', 'Code', 'Display', 'System'];
}

// ---------- Kolom yang dapat dicari (nilai filter => kolom) ----------
function clinicalImpressionReferenceSearchColumns(): array
{
    return [
        'clinical_impression_name'    => 'r.clinical_impression_name',
        'clinical_impression_code'    => 'r.clinical_impression_code',
        'clinical_impression_display' => 'r.clinical_impression_display',
        'clinical_impression_system'  => 'r.clinical_impression_system',
    ];
}

// ---------- Kolom yang dapat dijadikan dasar urutan ----------
function clinicalImpressionReferenceOrderColumns(): array
{
    return [
        'id_clinical_impression_reference' => 'r.id_clinical_impression_reference',
        'clinical_impression_name'         => 'r.clinical_impression_name',
        'clinical_impression_code'         => 'r.clinical_impression_code',
        'clinical_impression_display'      => 'r.clinical_impression_display',
        'clinical_impression_system'       => 'r.clinical_impression_system',
    ];
}

// ====================================================================
// HELPER UMUM
// ====================================================================

function clinicalImpressionReferenceEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function clinicalImpressionReferenceHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function clinicalImpressionReferenceAccountId(): ?int
{
    global $SessionIdAkses;
    return !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;
}

function clinicalImpressionReferenceJson(array $payload, int $httpCode = 200): void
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

function clinicalImpressionReferenceInput(string $key, ?array $source = null): string
{
    $source = $source ?? $_POST;
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// ---------- ID positif dari array sumber (0 bila tidak valid) ----------
function clinicalImpressionReferencePostId(string $key, ?array $source = null): int
{
    $source = $source ?? $_POST;
    $id = filter_var($source[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

// ---------- CSRF ----------
function clinicalImpressionReferenceCsrfToken(): string
{
    if (empty($_SESSION['csrf_clinical_impression_reference'])) {
        $_SESSION['csrf_clinical_impression_reference'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_clinical_impression_reference'];
}

function clinicalImpressionReferenceRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_clinical_impression_reference'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        clinicalImpressionReferenceJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ====================================================================
// FORMAT TAMPILAN
// ====================================================================

// ---------- Memotong teks maksimal 20 karakter, teks lengkap pada atribut title ----------
function clinicalImpressionReferenceTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    $short = mb_strlen($text, 'UTF-8') <= $limit ? $text : mb_substr($text, 0, $limit, 'UTF-8') . '...';
    return '<span title="' . clinicalImpressionReferenceEscape($text) . '">' . clinicalImpressionReferenceEscape($short) . '</span>';
}

// ---------- Teks aman HTML, '-' bila kosong ----------
function clinicalImpressionReferenceText($value): string
{
    $text = trim((string) ($value ?? ''));
    return $text === '' ? '-' : clinicalImpressionReferenceEscape($text);
}

function clinicalImpressionReferenceUserTimezone(): DateTimeZone
{
    $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        return new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        return new DateTimeZone('UTC');
    }
}

// ---------- Waktu UTC tersimpan pada zona waktu pengguna ----------
function clinicalImpressionReferenceFormatDate($value, string $format = 'd/m/Y H:i T'): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone(clinicalImpressionReferenceUserTimezone())->format($format) : '-';
}

// ---------- Nama akun; '-' bila akun tidak ada atau sudah dihapus ----------
function clinicalImpressionReferenceFormatUser($name): string
{
    $name = trim((string) ($name ?? ''));
    return $name !== '' ? $name : '-';
}

// ---------- Baris label : nilai (nilai sudah aman HTML) ----------
function clinicalImpressionReferenceRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . clinicalImpressionReferenceEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

// ---------- Judul segmen ----------
function clinicalImpressionReferenceRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . clinicalImpressionReferenceEscape($title) . '</h6>';
}

// ---------- Ringkasan informasi referensi (dipakai detail dan hapus) ----------
function clinicalImpressionReferenceRenderSummary(array $data): void
{
    clinicalImpressionReferenceRenderSection('Informasi Referensi Evaluasi Klinis');
    clinicalImpressionReferenceRenderRows([
        'Nama'    => clinicalImpressionReferenceText($data['clinical_impression_name']),
        'Code'    => clinicalImpressionReferenceText($data['clinical_impression_code']),
        'Display' => clinicalImpressionReferenceText($data['clinical_impression_display']),
        'System'  => clinicalImpressionReferenceText($data['clinical_impression_system']),
    ]);
}

// ---------- Metadata pembuatan dan perubahan ----------
function clinicalImpressionReferenceRenderMetadata(array $data): void
{
    clinicalImpressionReferenceRenderSection('Metadata');
    clinicalImpressionReferenceRenderRows([
        'Dibuat Pada'     => clinicalImpressionReferenceEscape(clinicalImpressionReferenceFormatDate($data['CreateAt'])),
        'Dibuat Oleh'     => clinicalImpressionReferenceEscape(clinicalImpressionReferenceFormatUser($data['createByName'] ?? null)),
        'Diperbarui Pada' => clinicalImpressionReferenceEscape(clinicalImpressionReferenceFormatDate($data['UpdateAt'])),
        'Diperbarui Oleh' => clinicalImpressionReferenceEscape(clinicalImpressionReferenceFormatUser($data['updateByName'] ?? null)),
    ]);
}

// ====================================================================
// AKSES DATA
// ====================================================================

function clinicalImpressionReferenceSelectSql(): string
{
    return 'SELECT r.*, ca.name AS createByName, ua.name AS updateByName
            FROM clinical_impression_reference r
            LEFT JOIN account ca ON ca.accountId = r.CreateBy
            LEFT JOIN account ua ON ua.accountId = r.UpdateBy';
}

function clinicalImpressionReferenceGetRecord(int $id, bool $lock = false): ?array
{
    global $Conn;
    $sql = $lock
        ? 'SELECT * FROM clinical_impression_reference WHERE id_clinical_impression_reference = :id FOR UPDATE'
        : clinicalImpressionReferenceSelectSql() . ' WHERE r.id_clinical_impression_reference = :id LIMIT 1';
    $stmt = $Conn->prepare($sql);
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Jumlah data clinical_impression yang memakai referensi (K5) ----------
function clinicalImpressionReferenceUsageCount(int $id): int
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT COUNT(*) FROM clinical_impression WHERE id_clinical_impression_reference = :id');
    $stmt->execute([':id' => $id]);
    return (int) $stmt->fetchColumn();
}

// ---------- Muat data untuk fragmen HTML (detail/edit/hapus); hentikan dengan alert bila gagal ----------
function clinicalImpressionReferenceLoadForFragment(string $feature): array
{
    if (!clinicalImpressionReferenceHasAccess($feature)) {
        http_response_code(403);
        echo '<div class="alert alert-danger mb-0"><small>Sesi berakhir atau akses ditolak.</small></div>';
        exit;
    }
    $id = clinicalImpressionReferencePostId('id_clinical_impression_reference');
    $data = $id > 0 ? clinicalImpressionReferenceGetRecord($id) : null;
    if (!$data) {
        http_response_code(404);
        echo '<div class="alert alert-danger mb-0"><small>Data referensi evaluasi klinis tidak ditemukan.</small></div>';
        exit;
    }
    return $data;
}

// ====================================================================
// FILTER DAN URUTAN TABEL
// ====================================================================

// ---------- WHERE dan parameter dari filter tabel ----------
function clinicalImpressionReferenceBuildFilter(array $source): array
{
    $where = [];
    $params = [];

    $keyword = clinicalImpressionReferenceInput('keyword', $source);
    if ($keyword !== '') {
        $columns = clinicalImpressionReferenceSearchColumns();
        $keywordBy = clinicalImpressionReferenceInput('keyword_by', $source);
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

function clinicalImpressionReferenceBuildOrder(array $source): string
{
    $columns = clinicalImpressionReferenceOrderColumns();
    $orderBy = $columns[clinicalImpressionReferenceInput('OrderBy', $source)] ?? 'r.id_clinical_impression_reference';
    $direction = strtoupper(clinicalImpressionReferenceInput('ShortBy', $source)) === 'ASC' ? 'ASC' : 'DESC';
    $order = ' ORDER BY ' . $orderBy . ' ' . $direction;
    if ($orderBy !== 'r.id_clinical_impression_reference') {
        $order .= ', r.id_clinical_impression_reference DESC';
    }
    return $order;
}

// ====================================================================
// VALIDASI
// ====================================================================

// ---------- Sanitasi teks: spasi berlebih dirapikan; karakter kontrol ditolak ----------
function clinicalImpressionReferenceClean(string $value, string $label): string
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

// ---------- Validasi dan normalisasi input form/import; semua isian wajib (K2); melempar InvalidArgumentException ----------
function clinicalImpressionReferenceValidate(array $source): array
{
    $fields = [
        'clinical_impression_name'    => ['The clinical impression name', 255],
        'clinical_impression_code'    => ['The code', clinicalImpressionReferenceCodeMaxLength()],
        'clinical_impression_display' => ['The display', 255],
        'clinical_impression_system'  => ['The system', clinicalImpressionReferenceSystemMaxLength()],
    ];

    $data = [];
    foreach ($fields as $key => [$label, $max]) {
        $value = clinicalImpressionReferenceClean(clinicalImpressionReferenceInput($key, $source), $label);
        if ($value === '') {
            throw new InvalidArgumentException($label . ' is required.');
        }
        if (mb_strlen($value, 'UTF-8') > $max) {
            throw new InvalidArgumentException($label . ' must not exceed ' . $max . ' characters.');
        }
        $data[$key] = $value;
    }

    if (!preg_match('/^[A-Za-z0-9.\-]+$/', $data['clinical_impression_code'])) {
        throw new InvalidArgumentException('The code may only contain letters, digits, dots, and hyphens.');
    }
    $scheme = strtolower((string) parse_url($data['clinical_impression_system'], PHP_URL_SCHEME));
    if (filter_var($data['clinical_impression_system'], FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true)) {
        throw new InvalidArgumentException('The system must be a valid http:// or https:// URL.');
    }

    return $data;
}

// ---------- Cek duplikat Code (K4) dan nama; collation tabel tidak membedakan huruf besar/kecil ----------
function clinicalImpressionReferenceFindDuplicate(array $data, int $excludeId = 0): ?string
{
    global $Conn;
    $checks = [
        'clinical_impression_code' => 'The code',
        'clinical_impression_name' => 'The clinical impression name',
    ];
    foreach ($checks as $column => $label) {
        $stmt = $Conn->prepare(
            'SELECT id_clinical_impression_reference, clinical_impression_name FROM clinical_impression_reference
             WHERE ' . $column . ' = :value AND id_clinical_impression_reference <> :id LIMIT 1'
        );
        $stmt->execute([':value' => $data[$column], ':id' => $excludeId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $label . ' "' . $data[$column] . '" is already used by "' . $row['clinical_impression_name']
                . '" (ID ' . (int) $row['id_clinical_impression_reference'] . ').';
        }
    }
    return null;
}

// ---------- Simpan data baru; mengembalikan ID ----------
function clinicalImpressionReferenceInsert(array $data, ?int $accountId): int
{
    global $Conn;
    $stmt = $Conn->prepare(
        'INSERT INTO clinical_impression_reference
            (clinical_impression_name, clinical_impression_code, clinical_impression_display, clinical_impression_system, CreateAt, CreateBy)
         VALUES (:name, :code, :display, :system, :createAt, :createBy)'
    );
    $stmt->execute([
        ':name'     => $data['clinical_impression_name'],
        ':code'     => $data['clinical_impression_code'],
        ':display'  => $data['clinical_impression_display'],
        ':system'   => $data['clinical_impression_system'],
        ':createAt' => gmdate('Y-m-d H:i:s'),
        ':createBy' => $accountId,
    ]);
    return (int) $Conn->lastInsertId();
}
