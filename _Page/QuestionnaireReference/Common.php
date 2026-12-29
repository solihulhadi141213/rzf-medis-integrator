<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur Referensi Kuesioner (tabel `questionnaire`, `questionnaire_item`,
 * `questionnaire_item_option`): akses, CSRF, format tampilan, akses data, filter tabel, validasi kuesioner,
 * pertanyaan, dan pilihan jawaban. Fitur ini hanya lokal (tidak ada pengiriman ke SATUSEHAT).
 * Keputusan K1–K7 tercatat di `.agent/Prompt/questionnaire.md`; desain tabel di `.agent/Prompt/QuestionnaireDbDesign.md`.
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// ====================================================================
// KONSTANTA DAN DAFTAR PILIHAN
// ====================================================================

// ---------- Sumber kuesioner (nilai simpan => label) ----------
function questionnaireReferenceSources(): array
{
    return [
        'Internal' => 'Internal (hanya lokal)',
        'Kemenkes' => 'Kemenkes (dapat dikirim ke SATUSEHAT)',
    ];
}

// ---------- Status kuesioner (nilai simpan => label) ----------
function questionnaireReferenceStatuses(): array
{
    return [
        'active'  => 'Aktif (active)',
        'draft'   => 'Draf (draft)',
        'retired' => 'Tidak Dipakai (retired)',
    ];
}

// ---------- Tipe item (nilai simpan => label); attachment ditunda ke tahap 2 (K3 desain) ----------
function questionnaireReferenceItemTypes(): array
{
    return [
        'group'       => 'Grup',
        'display'     => 'Teks Tampilan',
        'boolean'     => 'Ya/Tidak',
        'integer'     => 'Bilangan Bulat',
        'decimal'     => 'Desimal',
        'date'        => 'Tanggal',
        'dateTime'    => 'Tanggal & Jam',
        'time'        => 'Jam',
        'string'      => 'Teks Singkat',
        'text'        => 'Teks Panjang',
        'url'         => 'URL',
        'choice'      => 'Pilihan',
        'open-choice' => 'Pilihan + Isian Bebas',
        'quantity'    => 'Kuantitas',
        'reference'   => 'Referensi Resource',
    ];
}

// ---------- Tipe yang memakai daftar pilihan jawaban ----------
function questionnaireReferenceChoiceTypes(): array
{
    return ['choice', 'open-choice'];
}

// ---------- Tipe tanpa jawaban ----------
function questionnaireReferenceNonAnswerTypes(): array
{
    return ['group', 'display'];
}

// ---------- Prefix URL kanonik kuesioner Kemenkes ----------
function questionnaireReferenceKemenkesUrlPrefix(): string
{
    return 'https://fhir.kemkes.go.id/Questionnaire/';
}

// ---------- System satuan default untuk tipe quantity (UCUM) ----------
function questionnaireReferenceUcumSystem(): string
{
    return 'http://unitsofmeasure.org';
}

// ---------- Batas ukuran file import (2 MB) ----------
function questionnaireReferenceImportMaxBytes(): int
{
    return 2 * 1024 * 1024;
}

// ---------- Header template import per sheet (K7) ----------
function questionnaireReferenceImportSheets(): array
{
    return [
        'Kuesioner'  => ['Kunci', 'Sumber', 'Kode', 'URL', 'Judul', 'Versi', 'Keterangan', 'Status'],
        'Pertanyaan' => ['Kunci', 'LinkId', 'LinkId Induk', 'Teks', 'Tipe', 'Wajib', 'Berulang', 'Panjang Maks', 'Resource Tujuan', 'Satuan', 'Kode Satuan', 'System Satuan', 'Urutan'],
        'Pilihan'    => ['Kunci', 'LinkId', 'System', 'Kode', 'Display', 'Label', 'Urutan'],
    ];
}

// ====================================================================
// HELPER UMUM
// ====================================================================

function questionnaireReferenceEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function questionnaireReferenceHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function questionnaireReferenceAccountId(): ?int
{
    global $SessionIdAkses;
    return !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;
}

function questionnaireReferenceJson(array $payload, int $httpCode = 200): void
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

function questionnaireReferenceInput(string $key, ?array $source = null): string
{
    $source = $source ?? $_POST;
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : (is_int($value) || is_float($value) ? trim((string) $value) : '');
}

// ---------- ID positif dari array sumber (0 bila tidak valid) ----------
function questionnaireReferencePostId(string $key, ?array $source = null): int
{
    $source = $source ?? $_POST;
    $id = filter_var($source[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

// ---------- CSRF ----------
function questionnaireReferenceCsrfToken(): string
{
    if (empty($_SESSION['csrf_questionnaire_reference'])) {
        $_SESSION['csrf_questionnaire_reference'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_questionnaire_reference'];
}

function questionnaireReferenceRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_questionnaire_reference'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        questionnaireReferenceJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ====================================================================
// FORMAT TAMPILAN
// ====================================================================

// ---------- Memotong teks maksimal 20 karakter, teks lengkap pada atribut title ----------
function questionnaireReferenceTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    $short = mb_strlen($text, 'UTF-8') <= $limit ? $text : mb_substr($text, 0, $limit, 'UTF-8') . '...';
    return '<span title="' . questionnaireReferenceEscape($text) . '">' . questionnaireReferenceEscape($short) . '</span>';
}

// ---------- Teks aman HTML, '-' bila kosong ----------
function questionnaireReferenceText($value): string
{
    $text = trim((string) ($value ?? ''));
    return $text === '' ? '-' : questionnaireReferenceEscape($text);
}

function questionnaireReferenceUserTimezone(): DateTimeZone
{
    $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        return new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        return new DateTimeZone('UTC');
    }
}

// ---------- Waktu UTC tersimpan pada zona waktu pengguna ----------
function questionnaireReferenceFormatDate($value, string $format = 'd/m/Y H:i T'): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone(questionnaireReferenceUserTimezone())->format($format) : '-';
}

// ---------- Nama akun; '-' bila akun tidak ada atau sudah dihapus ----------
function questionnaireReferenceFormatUser($name): string
{
    $name = trim((string) ($name ?? ''));
    return $name !== '' ? $name : '-';
}

// ---------- Badge sumber kuesioner ----------
function questionnaireReferenceSourceBadge($source): string
{
    return (string) $source === 'Kemenkes'
        ? '<span class="badge text-bg-primary">Kemenkes</span>'
        : '<span class="badge text-bg-secondary">Internal</span>';
}

// ---------- Badge status kuesioner ----------
function questionnaireReferenceStatusBadge($status): string
{
    $badges = [
        'active'  => ['success', 'Aktif'],
        'draft'   => ['warning', 'Draf'],
        'retired' => ['secondary', 'Tidak Dipakai'],
    ];
    [$color, $label] = $badges[(string) $status] ?? ['light', (string) $status];
    return '<span class="badge text-bg-' . $color . '" title="' . questionnaireReferenceEscape($status) . '">' . questionnaireReferenceEscape($label) . '</span>';
}

// ---------- Label tipe item ----------
function questionnaireReferenceItemTypeLabel($type): string
{
    return questionnaireReferenceItemTypes()[(string) $type] ?? (string) $type;
}

// ---------- Baris label : nilai (nilai sudah aman HTML) ----------
function questionnaireReferenceRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . questionnaireReferenceEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

// ---------- Judul segmen ----------
function questionnaireReferenceRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . questionnaireReferenceEscape($title) . '</h6>';
}

// ---------- Ringkasan informasi kuesioner (dipakai detail, hapus, dan kelola pertanyaan) ----------
function questionnaireReferenceRenderSummary(array $data): void
{
    questionnaireReferenceRenderSection('Informasi Kuesioner');
    questionnaireReferenceRenderRows([
        'Sumber'     => questionnaireReferenceSourceBadge($data['questionnaireSource']),
        'Kode'       => questionnaireReferenceText($data['questionnaireCode']),
        'URL'        => questionnaireReferenceText($data['questionnaireUrl']),
        'Judul'      => questionnaireReferenceText($data['questionnaireTitle']),
        'Versi'      => questionnaireReferenceText($data['questionnaireVersion']),
        'Keterangan' => nl2br(questionnaireReferenceText($data['description'])),
        'Status'     => questionnaireReferenceStatusBadge($data['status']),
    ]);
}

// ---------- Metadata pembuatan dan perubahan ----------
function questionnaireReferenceRenderMetadata(array $data): void
{
    questionnaireReferenceRenderSection('Metadata');
    questionnaireReferenceRenderRows([
        'Dibuat Pada'     => questionnaireReferenceEscape(questionnaireReferenceFormatDate($data['CreateAt'])),
        'Dibuat Oleh'     => questionnaireReferenceEscape(questionnaireReferenceFormatUser($data['createByName'] ?? null)),
        'Diperbarui Pada' => questionnaireReferenceEscape(questionnaireReferenceFormatDate($data['UpdateAt'])),
        'Diperbarui Oleh' => questionnaireReferenceEscape(questionnaireReferenceFormatUser($data['updateByName'] ?? null)),
    ]);
}

// ====================================================================
// AKSES DATA KUESIONER
// ====================================================================

function questionnaireReferenceSelectSql(): string
{
    return 'SELECT q.*, ca.name AS createByName, ua.name AS updateByName,
                (SELECT COUNT(*) FROM questionnaire_item i WHERE i.id_questionnaire = q.id_questionnaire) AS itemCount
            FROM questionnaire q
            LEFT JOIN account ca ON ca.accountId = q.CreateBy
            LEFT JOIN account ua ON ua.accountId = q.UpdateBy';
}

function questionnaireReferenceGetRecord(int $id, bool $lock = false): ?array
{
    global $Conn;
    $sql = $lock
        ? 'SELECT * FROM questionnaire WHERE id_questionnaire = :id FOR UPDATE'
        : questionnaireReferenceSelectSql() . ' WHERE q.id_questionnaire = :id LIMIT 1';
    $stmt = $Conn->prepare($sql);
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Jumlah pengisian (questionnaire_response) yang memakai kuesioner ----------
function questionnaireReferenceResponseCount(int $id): int
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT COUNT(*) FROM questionnaire_response WHERE id_questionnaire = :id');
    $stmt->execute([':id' => $id]);
    return (int) $stmt->fetchColumn();
}

// ---------- Muat data untuk fragmen HTML (detail/edit/hapus/kelola); hentikan dengan alert bila gagal ----------
function questionnaireReferenceLoadForFragment(string $feature): array
{
    if (!questionnaireReferenceHasAccess($feature)) {
        http_response_code(403);
        echo '<div class="alert alert-danger mb-0"><small>Sesi berakhir atau akses ditolak.</small></div>';
        exit;
    }
    $id = questionnaireReferencePostId('id_questionnaire');
    $data = null;
    if ($id > 0) {
        try {
            $data = questionnaireReferenceGetRecord($id);
        } catch (Throwable $exception) {
            error_log('[QuestionnaireReference fragment] ' . $exception->getMessage());
        }
    }
    if (!$data) {
        http_response_code(404);
        echo '<div class="alert alert-danger mb-0"><small>Data kuesioner tidak ditemukan.</small></div>';
        exit;
    }
    return $data;
}

// ====================================================================
// AKSES DATA PERTANYAAN DAN PILIHAN
// ====================================================================

// ---------- Seluruh item kuesioner beserta jumlah jawaban, urut sortOrder lalu ID ----------
function questionnaireReferenceItems(int $questionnaireId): array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT i.*, (SELECT COUNT(*) FROM questionnaire_response_answer a WHERE a.id_questionnaire_item = i.id_questionnaire_item) AS answerCount
         FROM questionnaire_item i
         WHERE i.id_questionnaire = :id
         ORDER BY i.sortOrder ASC, i.id_questionnaire_item ASC'
    );
    $stmt->execute([':id' => $questionnaireId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------- Pilihan jawaban seluruh item kuesioner, dikelompokkan per item ----------
function questionnaireReferenceOptionsByItem(int $questionnaireId): array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT o.* FROM questionnaire_item_option o
         INNER JOIN questionnaire_item i ON i.id_questionnaire_item = o.id_questionnaire_item
         WHERE i.id_questionnaire = :id
         ORDER BY o.sortOrder ASC, o.id_questionnaire_item_option ASC'
    );
    $stmt->execute([':id' => $questionnaireId]);
    $grouped = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $grouped[(int) $row['id_questionnaire_item']][] = $row;
    }
    return $grouped;
}

// ---------- Item menjadi pohon: [parentId => [item, ...]] (0 = tingkat atas) ----------
function questionnaireReferenceItemTree(array $items): array
{
    $tree = [];
    foreach ($items as $item) {
        $tree[(int) ($item['parent_item_id'] ?? 0)][] = $item;
    }
    return $tree;
}

// ---------- ID seluruh turunan sebuah item (tanpa item itu sendiri) ----------
function questionnaireReferenceDescendantIds(array $tree, int $itemId): array
{
    $ids = [];
    foreach ($tree[$itemId] ?? [] as $child) {
        $childId = (int) $child['id_questionnaire_item'];
        $ids[] = $childId;
        $ids = array_merge($ids, questionnaireReferenceDescendantIds($tree, $childId));
    }
    return $ids;
}

// ---------- Satu item milik kuesioner tertentu ----------
function questionnaireReferenceGetItem(int $questionnaireId, int $itemId): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT i.*, (SELECT COUNT(*) FROM questionnaire_response_answer a WHERE a.id_questionnaire_item = i.id_questionnaire_item) AS answerCount
         FROM questionnaire_item i
         WHERE i.id_questionnaire_item = :item AND i.id_questionnaire = :questionnaire LIMIT 1'
    );
    $stmt->execute([':item' => $itemId, ':questionnaire' => $questionnaireId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Pilihan jawaban satu item beserta jumlah pemakaiannya pada jawaban ----------
function questionnaireReferenceItemOptions(int $itemId): array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT o.*,
            (SELECT COUNT(*) FROM questionnaire_response_answer a
             WHERE a.id_questionnaire_item = o.id_questionnaire_item AND a.valueType = \'coding\'
               AND a.valueCodingCode = o.optionCode AND COALESCE(a.valueCodingSystem, \'\') = COALESCE(o.optionSystem, \'\')) AS usageCount
         FROM questionnaire_item_option o
         WHERE o.id_questionnaire_item = :id
         ORDER BY o.sortOrder ASC, o.id_questionnaire_item_option ASC'
    );
    $stmt->execute([':id' => $itemId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------- Render pohon pertanyaan; $actions = true menampilkan dropdown kelola (izin Edit, K2) ----------
function questionnaireReferenceRenderTree(array $tree, array $optionsByItem, bool $actions, int $parentId = 0, int $level = 0): void
{
    if (empty($tree[$parentId])) {
        return;
    }
    echo '<ul class="list-group qn-ref-tree' . ($level > 0 ? ' qn-ref-tree-child' : '') . '">';
    foreach ($tree[$parentId] as $item) {
        $itemId = (int) $item['id_questionnaire_item'];
        $type = (string) $item['itemType'];
        $flags = [];
        if ((int) $item['isRequired'] === 1) {
            $flags[] = '<span class="badge text-bg-danger">Wajib</span>';
        }
        if ((int) $item['isRepeats'] === 1) {
            $flags[] = '<span class="badge text-bg-info">Berulang</span>';
        }
        if ((int) ($item['answerCount'] ?? 0) > 0) {
            $flags[] = '<span class="badge text-bg-light border" title="Jumlah jawaban tersimpan">' . (int) $item['answerCount'] . ' jawaban</span>';
        }
        $extra = '';
        if (in_array($type, questionnaireReferenceChoiceTypes(), true)) {
            $labels = [];
            foreach ($optionsByItem[$itemId] ?? [] as $option) {
                $label = trim((string) ($option['optionLabel'] ?? '')) !== '' ? $option['optionLabel'] : $option['optionDisplay'];
                $labels[] = questionnaireReferenceEscape($label . ' (' . $option['optionCode'] . ')');
            }
            $extra = '<div class="small text-muted mt-1">Pilihan: ' . ($labels ? implode(', ', $labels) : '<span class="text-danger">belum ada pilihan</span>') . '</div>';
        } elseif ($type === 'quantity' && trim((string) ($item['quantityUnit'] ?? '')) !== '') {
            $extra = '<div class="small text-muted mt-1">Satuan: ' . questionnaireReferenceEscape($item['quantityUnit']) . '</div>';
        } elseif ($type === 'reference') {
            $extra = '<div class="small text-muted mt-1">Resource tujuan: ' . questionnaireReferenceText($item['referenceResource']) . '</div>';
        }

        $menu = '';
        if ($actions) {
            $entries = [];
            if ($type === 'group') {
                $entries[] = '<li><button type="button" class="dropdown-item qn-ref-item-add" data-parent-id="' . $itemId . '"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Sub-pertanyaan</button></li>';
            }
            $entries[] = '<li><button type="button" class="dropdown-item qn-ref-item-edit" data-item-id="' . $itemId . '"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit</button></li>';
            $entries[] = '<li><hr class="dropdown-divider"></li>';
            $entries[] = '<li><button type="button" class="dropdown-item text-danger qn-ref-item-delete" data-item-id="' . $itemId . '"><i class="bi bi-trash3 me-1" aria-hidden="true"></i>Hapus</button></li>';
            $menu = '<div class="dropdown ms-2">
                        <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" data-bs-popper-config=\'{"strategy":"fixed"}\' aria-label="Opsi pertanyaan"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button>
                        <ul class="dropdown-menu dropdown-menu-end">' . implode('', $entries) . '</ul>
                    </div>';
        }

        echo '<li class="list-group-item">'
            . '<div class="d-flex align-items-start justify-content-between">'
            . '<div class="flex-grow-1">'
            . '<div><code>' . questionnaireReferenceEscape($item['linkId']) . '</code> '
            . ($type === 'group' ? '<b>' . questionnaireReferenceEscape($item['itemText']) . '</b>' : questionnaireReferenceEscape($item['itemText'])) . '</div>'
            . '<div class="small mt-1"><span class="badge text-bg-light border">' . questionnaireReferenceEscape(questionnaireReferenceItemTypeLabel($type)) . '</span> ' . implode(' ', $flags) . '</div>'
            . $extra
            . '</div>'
            . $menu
            . '</div>';
        questionnaireReferenceRenderTree($tree, $optionsByItem, $actions, $itemId, $level + 1);
        echo '</li>';
    }
    echo '</ul>';
}

// ====================================================================
// FILTER DAN URUTAN TABEL
// ====================================================================

function questionnaireReferenceBuildFilter(array $source): array
{
    $where = [];
    $params = [];

    $keyword = mb_substr(questionnaireReferenceInput('keyword', $source), 0, 255, 'UTF-8');
    if ($keyword !== '') {
        $columns = [
            'questionnaireCode'  => 'q.questionnaireCode',
            'questionnaireTitle' => 'q.questionnaireTitle',
            'questionnaireUrl'   => 'q.questionnaireUrl',
        ];
        $keywordBy = questionnaireReferenceInput('keyword_by', $source);
        $selected = isset($columns[$keywordBy]) ? [$columns[$keywordBy]] : array_values($columns);
        $pattern = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $parts = [];
        foreach ($selected as $index => $column) {
            $parts[] = 'LOWER(COALESCE(' . $column . ", '')) LIKE :keyword" . $index;
            $params[':keyword' . $index] = $pattern;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }

    $sourceFilter = questionnaireReferenceInput('source', $source);
    if (isset(questionnaireReferenceSources()[$sourceFilter])) {
        $where[] = 'q.questionnaireSource = :source';
        $params[':source'] = $sourceFilter;
    }
    $status = questionnaireReferenceInput('status', $source);
    if (isset(questionnaireReferenceStatuses()[$status])) {
        $where[] = 'q.status = :status';
        $params[':status'] = $status;
    }

    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

function questionnaireReferenceBuildOrder(array $source): string
{
    $columns = [
        'questionnaireCode'   => 'q.questionnaireCode',
        'questionnaireTitle'  => 'q.questionnaireTitle',
        'questionnaireSource' => 'q.questionnaireSource',
        'status'              => 'q.status',
    ];
    $orderBy = $columns[questionnaireReferenceInput('OrderBy', $source)] ?? 'q.id_questionnaire';
    $direction = strtoupper(questionnaireReferenceInput('ShortBy', $source)) === 'ASC' ? 'ASC' : 'DESC';
    return ' ORDER BY ' . $orderBy . ' ' . $direction . ($orderBy !== 'q.id_questionnaire' ? ', q.id_questionnaire DESC' : '');
}

// ====================================================================
// VALIDASI UMUM
// ====================================================================

// ---------- Teks bersih: tolak karakter kontrol, rapikan spasi (baris baru dipertahankan bila $multiline) ----------
function questionnaireReferenceClean(string $value, string $label, bool $multiline = false): string
{
    $pattern = $multiline ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';
    if (preg_match($pattern, $value)) {
        throw new InvalidArgumentException($label . ' contains invalid characters.');
    }
    $clean = $multiline
        ? preg_replace(['/\r\n?/', '/[ \t]+/u', '/\n{3,}/'], ["\n", ' ', "\n\n"], trim($value))
        : preg_replace('/\s+/u', ' ', trim($value));
    if ($clean === null) {
        throw new InvalidArgumentException($label . ' must be valid UTF-8 text.');
    }
    return $clean;
}

// ---------- Teks dengan panjang maksimal; $required menolak nilai kosong ----------
function questionnaireReferenceLimitedText(string $value, string $label, int $max, bool $required = false, bool $multiline = false): string
{
    $value = questionnaireReferenceClean($value, $label, $multiline);
    if ($required && $value === '') {
        throw new InvalidArgumentException($label . ' is required.');
    }
    if (mb_strlen($value, 'UTF-8') > $max) {
        throw new InvalidArgumentException($label . ' must not exceed ' . number_format($max, 0, ',', '.') . ' characters.');
    }
    return $value;
}

// ---------- URL http(s) ----------
function questionnaireReferenceIsUrl(string $value): bool
{
    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
    return filter_var($value, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['http', 'https'], true);
}

// ---------- Nilai ya/tidak dari form (checkbox "1") atau import ("Ya"/"Tidak"/"1"/"0") ----------
function questionnaireReferenceFlag(string $value): int
{
    return in_array(mb_strtolower(trim($value), 'UTF-8'), ['1', 'ya', 'y', 'yes', 'true'], true) ? 1 : 0;
}

// ====================================================================
// VALIDASI KUESIONER
// ====================================================================

// ---------- Kode kuesioner internal: "QI-" + 8 karakter acak huruf besar/angka, diperiksa unik (K4) ----------
function questionnaireReferenceGenerateCode(): string
{
    global $Conn;
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $stmt = $Conn->prepare('SELECT 1 FROM questionnaire WHERE questionnaireCode = :code LIMIT 1');
    for ($attempt = 0; $attempt < 20; $attempt++) {
        $code = 'QI-';
        for ($index = 0; $index < 8; $index++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $stmt->execute([':code' => $code]);
        if (!$stmt->fetchColumn()) {
            return $code;
        }
    }
    throw new RuntimeException('Unable to generate a unique questionnaire code.');
}

// ---------- Validasi kuesioner (form/import); $existing berisi data tersimpan saat edit ----------
// Kuesioner yang sudah dijawab: sumber, kode, dan URL tidak dapat diubah (K3). Melempar InvalidArgumentException.
function questionnaireReferenceValidate(array $source, ?array $existing = null, bool $locked = false): array
{
    $data = [];
    if ($existing && $locked) {
        $data['questionnaireSource'] = (string) $existing['questionnaireSource'];
        $data['questionnaireCode'] = (string) $existing['questionnaireCode'];
        $data['questionnaireUrl'] = $existing['questionnaireUrl'];
    } else {
        $sourceValue = questionnaireReferenceInput('questionnaireSource', $source);
        if (!isset(questionnaireReferenceSources()[$sourceValue])) {
            throw new InvalidArgumentException('The questionnaire source must be Internal or Kemenkes.');
        }
        $data['questionnaireSource'] = $sourceValue;
        $code = questionnaireReferenceLimitedText(questionnaireReferenceInput('questionnaireCode', $source), 'The questionnaire code', 50);
        $url = questionnaireReferenceLimitedText(questionnaireReferenceInput('questionnaireUrl', $source), 'The questionnaire URL', 255);
        if ($sourceValue === 'Kemenkes') {
            if ($code === '') {
                throw new InvalidArgumentException('The questionnaire code is required for Kemenkes questionnaires.');
            }
            if ($url === '') {
                $url = questionnaireReferenceKemenkesUrlPrefix() . $code;
            }
            if (!questionnaireReferenceIsUrl($url)) {
                throw new InvalidArgumentException('The questionnaire URL must be a valid http:// or https:// URL.');
            }
            $data['questionnaireUrl'] = $url;
        } else {
            // Internal: URL tidak dipakai; kode dibuat sistem bila kosong (tetap dipertahankan saat edit)
            $data['questionnaireUrl'] = null;
            if ($code === '' && $existing && (string) $existing['questionnaireSource'] === 'Internal') {
                $code = (string) $existing['questionnaireCode'];
            }
        }
        if ($code !== '' && !preg_match('/^[A-Za-z0-9.\-_]+$/', $code)) {
            throw new InvalidArgumentException('The questionnaire code may only contain letters, digits, dots, hyphens, and underscores.');
        }
        $data['questionnaireCode'] = $code;
    }

    $data['questionnaireTitle'] = questionnaireReferenceLimitedText(questionnaireReferenceInput('questionnaireTitle', $source), 'The questionnaire title', 255, true);
    $version = questionnaireReferenceLimitedText(questionnaireReferenceInput('questionnaireVersion', $source), 'The version', 50);
    $data['questionnaireVersion'] = $version !== '' ? $version : null;
    $description = questionnaireReferenceLimitedText(questionnaireReferenceInput('description', $source), 'The description', 5000, false, true);
    $data['description'] = $description !== '' ? $description : null;
    $status = questionnaireReferenceInput('status', $source);
    if ($status === '') {
        $status = 'active';
    }
    if (!isset(questionnaireReferenceStatuses()[$status])) {
        throw new InvalidArgumentException('The questionnaire status is invalid.');
    }
    $data['status'] = $status;
    return $data;
}

// ---------- Cek duplikat kode dan URL ----------
function questionnaireReferenceFindDuplicate(array $data, int $excludeId = 0): ?string
{
    global $Conn;
    $checks = ['questionnaireCode' => 'The questionnaire code', 'questionnaireUrl' => 'The questionnaire URL'];
    foreach ($checks as $column => $label) {
        if (($data[$column] ?? '') === '' || $data[$column] === null) {
            continue;
        }
        $stmt = $Conn->prepare(
            'SELECT id_questionnaire, questionnaireTitle FROM questionnaire
             WHERE ' . $column . ' = :value AND id_questionnaire <> :id LIMIT 1'
        );
        $stmt->execute([':value' => $data[$column], ':id' => $excludeId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $label . ' "' . $data[$column] . '" is already used by "' . $row['questionnaireTitle'] . '" (ID ' . (int) $row['id_questionnaire'] . ').';
        }
    }
    return null;
}

// ---------- Simpan kuesioner baru; kode internal dibuat bila kosong. Mengembalikan [ID, kode] ----------
function questionnaireReferenceInsert(array $data, ?int $accountId): array
{
    global $Conn;
    if ($data['questionnaireCode'] === '') {
        $data['questionnaireCode'] = questionnaireReferenceGenerateCode();
    }
    $stmt = $Conn->prepare(
        'INSERT INTO questionnaire
            (questionnaireSource, questionnaireCode, questionnaireUrl, questionnaireTitle, questionnaireVersion, description, status, CreateAt, CreateBy)
         VALUES (:source, :code, :url, :title, :version, :description, :status, :createAt, :createBy)'
    );
    $stmt->execute([
        ':source'      => $data['questionnaireSource'],
        ':code'        => $data['questionnaireCode'],
        ':url'         => $data['questionnaireUrl'],
        ':title'       => $data['questionnaireTitle'],
        ':version'     => $data['questionnaireVersion'],
        ':description' => $data['description'],
        ':status'      => $data['status'],
        ':createAt'    => gmdate('Y-m-d H:i:s'),
        ':createBy'    => $accountId,
    ]);
    return [(int) $Conn->lastInsertId(), $data['questionnaireCode']];
}

// ---------- Tandai kuesioner diperbarui (dipakai saat pertanyaan berubah) ----------
function questionnaireReferenceTouch(int $questionnaireId): void
{
    global $Conn;
    $Conn->prepare('UPDATE questionnaire SET UpdateAt = :updateAt, UpdateBy = :updateBy WHERE id_questionnaire = :id')
        ->execute([':updateAt' => gmdate('Y-m-d H:i:s'), ':updateBy' => questionnaireReferenceAccountId(), ':id' => $questionnaireId]);
}

// ====================================================================
// VALIDASI PERTANYAAN DAN PILIHAN JAWABAN
// ====================================================================

// ---------- Validasi item; $existing = item tersimpan (edit), $parent = item induk (null = tingkat atas) ----------
// Item yang sudah dijawab: linkId dan tipe tidak dapat diubah (K3). Item yang punya sub-item harus tetap bertipe group.
function questionnaireReferenceValidateItem(array $source, ?array $existing, ?array $parent, bool $hasChildren): array
{
    $answered = $existing && (int) ($existing['answerCount'] ?? 0) > 0;
    $data = [];

    if ($answered) {
        $data['linkId'] = (string) $existing['linkId'];
        $data['itemType'] = (string) $existing['itemType'];
    } else {
        $linkId = questionnaireReferenceLimitedText(questionnaireReferenceInput('linkId', $source), 'The linkId', 100, true);
        if (!preg_match('/^[A-Za-z0-9.\-_]+$/', $linkId)) {
            throw new InvalidArgumentException('The linkId may only contain letters, digits, dots, hyphens, and underscores.');
        }
        $data['linkId'] = $linkId;
        $type = questionnaireReferenceInput('itemType', $source);
        if (!isset(questionnaireReferenceItemTypes()[$type])) {
            throw new InvalidArgumentException('The question type is invalid.');
        }
        if ($hasChildren && $type !== 'group') {
            throw new InvalidArgumentException('This question has sub-questions, so its type must stay Group.');
        }
        $data['itemType'] = $type;
    }
    if ($parent !== null && (string) $parent['itemType'] !== 'group') {
        throw new InvalidArgumentException('Sub-questions can only be added under a Group.');
    }

    $data['itemText'] = questionnaireReferenceLimitedText(questionnaireReferenceInput('itemText', $source), 'The question text', 1000, true, true);
    $answerable = !in_array($data['itemType'], questionnaireReferenceNonAnswerTypes(), true);
    $data['isRequired'] = $answerable ? questionnaireReferenceFlag(questionnaireReferenceInput('isRequired', $source)) : 0;
    $data['isRepeats'] = $answerable ? questionnaireReferenceFlag(questionnaireReferenceInput('isRepeats', $source)) : 0;

    // Panjang maksimal hanya untuk teks singkat/panjang
    $maxLength = questionnaireReferenceInput('maxLength', $source);
    $data['maxLength'] = null;
    if (in_array($data['itemType'], ['string', 'text'], true) && $maxLength !== '') {
        if (!ctype_digit($maxLength) || (int) $maxLength < 1 || (int) $maxLength > 65535) {
            throw new InvalidArgumentException('The maximum length must be a whole number between 1 and 65535.');
        }
        $data['maxLength'] = (int) $maxLength;
    }

    // Resource tujuan untuk tipe reference (mis. Observation)
    $data['referenceResource'] = null;
    if ($data['itemType'] === 'reference') {
        $resource = questionnaireReferenceLimitedText(questionnaireReferenceInput('referenceResource', $source), 'The target resource', 50, true);
        if (!preg_match('/^[A-Z][A-Za-z]+$/', $resource)) {
            throw new InvalidArgumentException('The target resource must be a FHIR resource name, e.g. Observation.');
        }
        $data['referenceResource'] = $resource;
    }

    // Satuan default untuk tipe quantity
    $data['quantityUnit'] = $data['quantityUnitCode'] = $data['quantityUnitSystem'] = null;
    if ($data['itemType'] === 'quantity') {
        $unit = questionnaireReferenceLimitedText(questionnaireReferenceInput('quantityUnit', $source), 'The unit', 100);
        $unitCode = questionnaireReferenceLimitedText(questionnaireReferenceInput('quantityUnitCode', $source), 'The unit code', 50);
        $unitSystem = questionnaireReferenceLimitedText(questionnaireReferenceInput('quantityUnitSystem', $source), 'The unit system', 255);
        if ($unitCode !== '' && $unitSystem === '') {
            $unitSystem = questionnaireReferenceUcumSystem();
        }
        if ($unitSystem !== '' && !questionnaireReferenceIsUrl($unitSystem)) {
            throw new InvalidArgumentException('The unit system must be a valid http:// or https:// URL.');
        }
        if ($unitSystem !== '' && $unitCode === '') {
            throw new InvalidArgumentException('Fill in the unit code when a unit system is set.');
        }
        $data['quantityUnit'] = $unit !== '' ? $unit : ($unitCode !== '' ? $unitCode : null);
        $data['quantityUnitCode'] = $unitCode !== '' ? $unitCode : null;
        $data['quantityUnitSystem'] = $unitSystem !== '' ? $unitSystem : null;
    }

    $sortOrder = questionnaireReferenceInput('sortOrder', $source);
    if ($sortOrder !== '' && (!ctype_digit($sortOrder) || (int) $sortOrder > 100000)) {
        throw new InvalidArgumentException('The order must be a whole number between 0 and 100000.');
    }
    $data['sortOrder'] = $sortOrder === '' ? null : (int) $sortOrder;
    return $data;
}

// ---------- Validasi daftar pilihan jawaban; $rows = [['id','system','code','display','label','sortOrder'], ...] ----------
// $existingOptions = pilihan tersimpan beserta usageCount. Pilihan yang sudah dipakai jawaban tidak dapat dihapus
// dan kode/system-nya tidak dapat diubah (K3). Mengembalikan daftar pilihan bersih.
function questionnaireReferenceValidateOptions(array $rows, array $existingOptions, string $itemType): array
{
    $isChoice = in_array($itemType, questionnaireReferenceChoiceTypes(), true);
    $existingById = [];
    foreach ($existingOptions as $option) {
        $existingById[(int) $option['id_questionnaire_item_option']] = $option;
    }

    $clean = [];
    $seen = [];
    if ($isChoice) {
        foreach ($rows as $index => $row) {
            $number = $index + 1;
            $code = questionnaireReferenceLimitedText((string) ($row['code'] ?? ''), 'Option ' . $number . ' code', 100);
            $display = questionnaireReferenceLimitedText((string) ($row['display'] ?? ''), 'Option ' . $number . ' display', 255);
            $system = questionnaireReferenceLimitedText((string) ($row['system'] ?? ''), 'Option ' . $number . ' system', 255);
            $label = questionnaireReferenceLimitedText((string) ($row['label'] ?? ''), 'Option ' . $number . ' label', 255);
            $optionId = (int) ($row['id'] ?? 0);
            if ($code === '' && $display === '' && $system === '' && $label === '' && $optionId === 0) {
                continue; // baris kosong diabaikan
            }
            if ($code === '' || $display === '') {
                throw new InvalidArgumentException('Option ' . $number . ' needs both a code and a display.');
            }
            if (preg_match('/\s/', $code)) {
                throw new InvalidArgumentException('Option ' . $number . ' code must not contain spaces.');
            }
            if ($system !== '' && !questionnaireReferenceIsUrl($system)) {
                throw new InvalidArgumentException('Option ' . $number . ' system must be a valid http:// or https:// URL.');
            }
            $key = mb_strtolower($system . '|' . $code, 'UTF-8');
            if (isset($seen[$key])) {
                throw new InvalidArgumentException('Option code "' . $code . '" is listed more than once.');
            }
            $seen[$key] = true;
            if ($optionId > 0) {
                if (!isset($existingById[$optionId])) {
                    throw new InvalidArgumentException('Option ' . $number . ' does not belong to this question.');
                }
                $stored = $existingById[$optionId];
                if ((int) $stored['usageCount'] > 0 && ($stored['optionCode'] !== $code || (string) ($stored['optionSystem'] ?? '') !== $system)) {
                    throw new InvalidArgumentException('Option "' . $stored['optionCode'] . '" is already used by ' . (int) $stored['usageCount'] . ' answer(s), so its code and system cannot be changed.');
                }
            }
            $sortOrder = trim((string) ($row['sortOrder'] ?? ''));
            $clean[] = [
                'id'        => $optionId,
                'system'    => $system !== '' ? $system : null,
                'code'      => $code,
                'display'   => $display,
                'label'     => $label !== '' ? $label : null,
                'sortOrder' => ctype_digit($sortOrder) ? min(100000, (int) $sortOrder) : ($index + 1),
            ];
        }
        if (!$clean) {
            throw new InvalidArgumentException('Choice questions need at least one answer option.');
        }
    }

    // Pilihan tersimpan yang tidak dikirim lagi akan dihapus; tolak bila sudah dipakai jawaban
    $keptIds = array_filter(array_column($clean, 'id'));
    foreach ($existingById as $optionId => $stored) {
        if (!in_array($optionId, $keptIds, true) && (int) $stored['usageCount'] > 0) {
            throw new InvalidArgumentException('Option "' . $stored['optionCode'] . '" is already used by ' . (int) $stored['usageCount'] . ' answer(s) and cannot be removed.');
        }
    }
    return $clean;
}

// ---------- Cek linkId unik per kuesioner ----------
function questionnaireReferenceLinkIdUsed(int $questionnaireId, string $linkId, int $excludeItemId = 0): bool
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT 1 FROM questionnaire_item WHERE id_questionnaire = :questionnaire AND linkId = :linkId AND id_questionnaire_item <> :id LIMIT 1');
    $stmt->execute([':questionnaire' => $questionnaireId, ':linkId' => $linkId, ':id' => $excludeItemId]);
    return (bool) $stmt->fetchColumn();
}

// ---------- Urutan berikutnya di bawah induk yang sama ----------
function questionnaireReferenceNextSortOrder(int $questionnaireId, ?int $parentId): int
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT COALESCE(MAX(sortOrder), 0) + 1 FROM questionnaire_item
         WHERE id_questionnaire = :questionnaire AND ' . ($parentId ? 'parent_item_id = :parent' : 'parent_item_id IS NULL')
    );
    $params = [':questionnaire' => $questionnaireId];
    if ($parentId) {
        $params[':parent'] = $parentId;
    }
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

// ---------- Simpan item baru; mengembalikan ID ----------
function questionnaireReferenceInsertItem(int $questionnaireId, ?int $parentId, array $data): int
{
    global $Conn;
    $stmt = $Conn->prepare(
        'INSERT INTO questionnaire_item
            (id_questionnaire, parent_item_id, linkId, itemText, itemType, isRequired, isRepeats, maxLength,
             referenceResource, quantityUnit, quantityUnitCode, quantityUnitSystem, sortOrder)
         VALUES (:questionnaire, :parent, :linkId, :itemText, :itemType, :isRequired, :isRepeats, :maxLength,
             :referenceResource, :quantityUnit, :quantityUnitCode, :quantityUnitSystem, :sortOrder)'
    );
    $stmt->execute([
        ':questionnaire'      => $questionnaireId,
        ':parent'             => $parentId,
        ':linkId'             => $data['linkId'],
        ':itemText'           => $data['itemText'],
        ':itemType'           => $data['itemType'],
        ':isRequired'         => $data['isRequired'],
        ':isRepeats'          => $data['isRepeats'],
        ':maxLength'          => $data['maxLength'],
        ':referenceResource'  => $data['referenceResource'],
        ':quantityUnit'       => $data['quantityUnit'],
        ':quantityUnitCode'   => $data['quantityUnitCode'],
        ':quantityUnitSystem' => $data['quantityUnitSystem'],
        ':sortOrder'          => $data['sortOrder'] ?? questionnaireReferenceNextSortOrder($questionnaireId, $parentId),
    ]);
    return (int) $Conn->lastInsertId();
}

// ---------- Simpan pilihan jawaban: perbarui yang ada, tambah yang baru, hapus yang tidak dikirim ----------
function questionnaireReferenceSaveOptions(int $itemId, array $options): void
{
    global $Conn;
    $keptIds = array_values(array_filter(array_column($options, 'id')));
    $delete = $Conn->prepare(
        'DELETE FROM questionnaire_item_option WHERE id_questionnaire_item = :item'
        . ($keptIds ? ' AND id_questionnaire_item_option NOT IN (' . implode(',', array_map('intval', $keptIds)) . ')' : '')
    );
    $delete->execute([':item' => $itemId]);

    $update = $Conn->prepare(
        'UPDATE questionnaire_item_option SET optionSystem = :system, optionCode = :code, optionDisplay = :display, optionLabel = :label, sortOrder = :sortOrder
         WHERE id_questionnaire_item_option = :id AND id_questionnaire_item = :item'
    );
    $insert = $Conn->prepare(
        'INSERT INTO questionnaire_item_option (id_questionnaire_item, optionSystem, optionCode, optionDisplay, optionLabel, sortOrder)
         VALUES (:item, :system, :code, :display, :label, :sortOrder)'
    );
    foreach ($options as $option) {
        $params = [
            ':item'      => $itemId,
            ':system'    => $option['system'],
            ':code'      => $option['code'],
            ':display'   => $option['display'],
            ':label'     => $option['label'],
            ':sortOrder' => $option['sortOrder'],
        ];
        if ($option['id'] > 0) {
            $update->execute($params + [':id' => $option['id']]);
        } else {
            $insert->execute($params);
        }
    }
}
