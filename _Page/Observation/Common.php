<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur Referensi Pemeriksaan (tabel `observation_reference`)
 * beserta referensi turunannya: kelompok usia, coded, dan range.
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// ====================================================================
// DAFTAR PILIHAN (ENUM) DAN SISTEM REFERENSI
// ====================================================================

// ---------- Sistem referensi default ----------
function observationCategorySystem(): string
{
    return 'http://terminology.hl7.org/CodeSystem/observation-category';
}

function observationLoincSystem(): string
{
    return 'http://loinc.org';
}

function observationUnitSystem(): string
{
    return 'http://unitsofmeasure.org';
}

function observationInterpretationSystem(): string
{
    return 'http://terminology.hl7.org/CodeSystem/v3-ObservationInterpretation';
}

// ---------- Kategori pemeriksaan bawaan (HL7 observation-category) ----------
function observationDefaultCategories(): array
{
    $items = [
        ['Riwayat Sosial', 'social-history', 'Social History'],
        ['Tanda Vital', 'vital-signs', 'Vital Signs'],
        ['Pencitraan Medis', 'imaging', 'Imaging'],
        ['Laboratorium', 'laboratory', 'Laboratory'],
        ['Tindakan Medis', 'procedure', 'Procedure'],
        ['Asesmen', 'survey', 'Survey'],
        ['Pemeriksaan Fisik', 'exam', 'Exam'],
        ['Response Terapi', 'therapy', 'Therapy'],
        ['Aktivitas', 'activity', 'Activity'],
        ['Gejala', 'symptom', 'Symptom'],
    ];
    $categories = [];
    foreach ($items as $item) {
        $categories[] = [
            'name'    => $item[0],
            'code'    => $item[1],
            'display' => $item[2],
            'system'  => observationCategorySystem(),
        ];
    }
    return $categories;
}

// ---------- Tipe hasil (nilai database => label) ----------
function observationResultTypes(): array
{
    return [
        'Numeric' => 'Numeric (Bilangan Bulat)',
        'Decimal' => 'Decimal (Bilangan Desimal)',
        'Coded'   => 'Coded (Pilihan Kode)',
        'Boolean' => 'Boolean (Ya/Tidak)',
        'Text'    => 'Text (Teks Bebas)',
    ];
}

// ---------- Metode interpretasi (nilai database => label) ----------
function observationInterpretationTypes(): array
{
    return [
        'Range' => 'Range (Nilai Rujukan)',
        'Coded' => 'Coded (Pilihan Kode)',
        'None'  => 'None (Tanpa Interpretasi)',
    ];
}

// ---------- Interpretasi yang diizinkan untuk setiap tipe hasil ----------
function observationAllowedInterpretations(): array
{
    return [
        'Numeric' => ['Range', 'None'],
        'Decimal' => ['Range', 'None'],
        'Coded'   => ['Coded'],
        'Boolean' => ['Coded'],
        'Text'    => ['None'],
    ];
}

// ---------- Kelompok gender pada referensi coded/range ----------
function observationGenders(): array
{
    return [
        'All'    => 'Semua',
        'Male'   => 'Laki-laki',
        'Female' => 'Perempuan',
    ];
}

// ---------- Satuan usia ----------
function observationAgeUnits(): array
{
    return [
        'Year'  => 'Tahun',
        'Month' => 'Bulan',
        'Day'   => 'Hari',
    ];
}

// ---------- Operator range ----------
function observationRangeOperators(): array
{
    return [
        'Less'    => 'Kurang dari (<)',
        'Between' => 'Di antara (min – maks)',
        'More'    => 'Lebih dari (>)',
    ];
}

// ---------- Pilihan cepat interpretasi range (v3-ObservationInterpretation) ----------
function observationInterpretationOptions(): array
{
    return [
        'N'  => ['Normal', 'Normal'],
        'L'  => ['Rendah', 'Low'],
        'H'  => ['Tinggi', 'High'],
        'LL' => ['Kritis Rendah', 'Critical low'],
        'HH' => ['Kritis Tinggi', 'Critical high'],
        'A'  => ['Abnormal', 'Abnormal'],
    ];
}

// ---------- Batas panjang kolom teks sesuai skema ----------
function observationColumnLimits(): array
{
    return [
        'categoryName'       => 255,
        'categoryCode'       => 20,
        'categoryDisplay'    => 255,
        'categorySystem'     => 255,
        'observationName'    => 255,
        'observationCode'    => 20,
        'observationDisplay' => 255,
        'observationSystem'  => 255,
        'unitName'           => 255,
        'unitCode'           => 20,
        'unitDisplay'        => 255,
        'unitSystem'         => 255,
    ];
}

// ---------- Label kolom untuk pesan validasi ----------
function observationColumnLabels(): array
{
    return [
        'categoryName'       => 'Category name',
        'categoryCode'       => 'Category code',
        'categoryDisplay'    => 'Category display',
        'categorySystem'     => 'Category system',
        'observationName'    => 'Observation name',
        'observationCode'    => 'Observation code',
        'observationDisplay' => 'Observation display',
        'observationSystem'  => 'Observation system',
        'unitName'           => 'Unit name',
        'unitCode'           => 'Unit code',
        'unitDisplay'        => 'Unit display',
        'unitSystem'         => 'Unit system',
    ];
}

// ====================================================================
// HELPER UMUM (ESCAPE, AKSES, JSON, INPUT, CSRF)
// ====================================================================

function observationEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function observationHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function observationAccountId(): ?int
{
    global $SessionIdAkses;
    return !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;
}

function observationJson(array $payload, int $httpCode = 200): void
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

function observationInput(string $key, ?array $source = null): string
{
    $source = $source ?? $_POST;
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function observationCsrfToken(): string
{
    if (empty($_SESSION['csrf_observation'])) {
        $_SESSION['csrf_observation'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_observation'];
}

function observationRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_observation'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        observationJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ---------- ID positif dari POST (0 bila tidak valid) ----------
function observationPostId(string $key): int
{
    $id = filter_var($_POST[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

// ---------- Validasi URL http/https ----------
function observationIsUrl(string $value): bool
{
    return filter_var($value, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true);
}

// ====================================================================
// FORMAT TAMPILAN
// ====================================================================

// ---------- Memotong teks maksimal 20 karakter, teks lengkap pada atribut title ----------
function observationTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    if (mb_strlen($text, 'UTF-8') <= $limit) {
        return '<span title="' . observationEscape($text) . '">' . observationEscape($text) . '</span>';
    }
    return '<span title="' . observationEscape($text) . '">'
        . observationEscape(mb_substr($text, 0, $limit, 'UTF-8')) . '...</span>';
}

// ---------- Format angka Indonesia tanpa ,00 berlebih ----------
function observationNumber($value): string
{
    if ($value === null || $value === '') {
        return '-';
    }
    $number = (float) $value;
    $hasFraction = abs($number - round($number)) > 0.0001;
    return number_format($number, $hasFraction ? 2 : 0, ',', '.');
}

function observationBadge(string $label, string $class): string
{
    return '<span class="badge ' . $class . '">' . observationEscape($label) . '</span>';
}

// ---------- Badge Gender (allowSex) ----------
function observationSexBadge($allowSex): string
{
    return (int) $allowSex === 1
        ? observationBadge('Classified', 'text-bg-success')
        : observationBadge('Unclassified', 'text-bg-secondary');
}

// ---------- Badge Kelas Usia (allowAge) berdasarkan jumlah record usia ----------
function observationAgeBadgeInfo($allowAge, int $ageCount): array
{
    if ((int) $allowAge !== 1) {
        return ['Unclassified', 'text-bg-secondary', 'Hasil tidak dikelompokkan berdasarkan usia.'];
    }
    if ($ageCount < 1) {
        return ['No Record', 'text-bg-danger', 'Kelas usia aktif, tetapi belum memiliki referensi kelompok usia.'];
    }
    return ['Classified', 'text-bg-success', $ageCount . ' kelompok usia terdaftar.'];
}

// ---------- Badge Status ----------
function observationStatusBadge($status): string
{
    return (int) $status === 1
        ? observationBadge('Active', 'text-bg-success')
        : observationBadge('Deleted', 'text-bg-danger');
}

// ---------- Zona waktu pengguna dan format waktu dari UTC ----------
function observationUserTimezone(): DateTimeZone
{
    $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        return new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        return new DateTimeZone('UTC');
    }
}

function observationFormatDate($value): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone(observationUserTimezone())->format('d/m/Y H:i T') : '-';
}

function observationFormatUser($name, $userId): string
{
    $name = trim((string) ($name ?? ''));
    if ($name !== '') {
        return $name;
    }
    return !empty($userId) ? 'Account #' . (int) $userId : '-';
}

// ---------- Label kelompok usia (contoh: Dewasa (18 – 60 Tahun)) ----------
function observationAgeLabel(?array $age): string
{
    if (!$age) {
        return 'Semua Usia';
    }
    $unit = observationAgeUnits()[$age['ageUnit']] ?? $age['ageUnit'];
    $min  = $age['ageMin'];
    $max  = $age['ageMax'];
    if ($min !== null && $max !== null) {
        $range = $min . ' – ' . $max;
    } elseif ($min !== null) {
        $range = '≥ ' . $min;
    } else {
        $range = '≤ ' . $max;
    }
    return $age['ageCategory'] . ' (' . $range . ' ' . $unit . ')';
}

// ---------- Teks rentang nilai (contoh: < 70, 70 – 100, > 100) ----------
function observationRangeText(array $range, string $unit = ''): string
{
    $min = observationNumber($range['minValue']);
    $max = observationNumber($range['maxValue']);
    if ($range['rangeOperator'] === 'Less') {
        $text = '< ' . $max;
    } elseif ($range['rangeOperator'] === 'More') {
        $text = '> ' . $min;
    } else {
        $text = $min . ' – ' . $max;
    }
    return trim($text . ' ' . $unit);
}

// ====================================================================
// AKSES DATA
// ====================================================================

// ---------- Mengambil satu referensi pemeriksaan beserta jumlah data turunan ----------
function observationGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT o.*, creator.name AS createByName, updater.name AS updateByName,
                (SELECT COUNT(*) FROM observation_reference_age a WHERE a.observationReferenceId = o.observationReferenceId) AS ageCount,
                (SELECT COUNT(*) FROM observation_reference_coded c WHERE c.observationReferenceId = o.observationReferenceId) AS codedCount,
                (SELECT COUNT(*) FROM observation_reference_range r WHERE r.observationReferenceId = o.observationReferenceId) AS rangeCount,
                (SELECT COUNT(*) FROM observation_result s WHERE s.observationReferenceId = o.observationReferenceId) AS resultCount
         FROM observation_reference o
         LEFT JOIN account creator ON creator.accountId = o.createBy
         LEFT JOIN account updater ON updater.accountId = o.updateBy
         WHERE o.observationReferenceId = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Mengambil data untuk fragmen HTML, berhenti bila tidak valid ----------
function observationLoadForFragment(string $feature, string $key = 'observationReferenceId'): array
{
    if (!observationHasAccess($feature)) {
        echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
        exit;
    }
    $id = observationPostId($key);
    $record = null;
    if ($id > 0) {
        try {
            $record = observationGetRecord($id);
        } catch (Throwable $exception) {
            error_log('[Observation fragment] ' . $exception->getMessage());
            $record = null;
        }
    }
    if (!$record) {
        echo '<div class="alert alert-danger mb-0">Data referensi pemeriksaan tidak ditemukan.</div>';
        exit;
    }
    return $record;
}

// ---------- Daftar kelompok usia milik satu pemeriksaan (urut dari usia termuda) ----------
function observationGetAges(int $id): array
{
    global $Conn;
    $stmt = $Conn->prepare(
        "SELECT observationReferenceAgeId, ageCategory, ageMin, ageMax, ageUnit
         FROM observation_reference_age
         WHERE observationReferenceId = :id
         ORDER BY COALESCE(ageMin, 0) * CASE ageUnit WHEN 'Year' THEN 365 WHEN 'Month' THEN 30 ELSE 1 END ASC,
                  observationReferenceAgeId ASC"
    );
    $stmt->execute([':id' => $id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------- Masalah konsistensi data untuk tabel dan detail ----------
// Mengembalikan pesan per kolom: resultType, interpretation, age.
function observationProblems(array $record): array
{
    $problems = [];
    $resultType = (string) $record['resultType'];
    $interpretation = (string) $record['InterpretationType'];
    $codedCount = (int) ($record['codedCount'] ?? 0);
    $rangeCount = (int) ($record['rangeCount'] ?? 0);

    // Tipe hasil Boolean/Coded wajib memakai interpretasi Coded dan memiliki record coded
    if (in_array($resultType, ['Boolean', 'Coded'], true)) {
        if ($interpretation !== 'Coded') {
            $problems['resultType'] = 'Tipe hasil ' . $resultType . ' wajib memakai interpretasi Coded.';
        } elseif ($codedCount < 1) {
            $problems['resultType'] = 'Tipe hasil ' . $resultType . ' wajib memiliki nilai pada referensi Coded.';
        }
    }

    // Interpretasi Range/Coded wajib memiliki record referensinya
    if ($interpretation === 'Range' && $rangeCount < 1) {
        $problems['interpretation'] = 'Interpretasi Range belum memiliki referensi nilai rujukan.';
    } elseif ($interpretation === 'Coded' && $codedCount < 1) {
        $problems['interpretation'] = 'Interpretasi Coded belum memiliki referensi nilai coded.';
    }

    // Kelas usia aktif wajib memiliki kelompok usia
    if ((int) $record['allowAge'] === 1 && (int) ($record['ageCount'] ?? 0) < 1) {
        $problems['age'] = 'Kelas usia aktif, tetapi belum memiliki referensi kelompok usia.';
    }
    return $problems;
}

// ---------- Cek duplikat (tidak membedakan huruf besar/kecil, termasuk data Deleted) ----------
// Mengembalikan status data yang sama (1 Active / 0 Deleted), atau null bila tidak ada duplikat.
function observationFindDuplicate(string $field, string $value, int $excludeId = 0): ?int
{
    global $Conn;
    $allowed = ['observationName', 'observationCode', 'observationDisplay'];
    if ($value === '' || !in_array($field, $allowed, true)) {
        return null;
    }
    $stmt = $Conn->prepare(
        'SELECT status FROM observation_reference
         WHERE LOWER(' . $field . ') = LOWER(:value) AND observationReferenceId <> :id
         ORDER BY status DESC LIMIT 1'
    );
    $stmt->execute([':value' => $value, ':id' => $excludeId]);
    $status = $stmt->fetchColumn();
    return $status === false ? null : (int) $status;
}

// ---------- Pesan duplikat; data Deleted disebutkan agar pengguna tahu data itu pernah ada lalu dihapus ----------
function observationDuplicateMessage(string $label, string $value, int $status): string
{
    return $status === 1
        ? $label . ' "' . $value . '" is already registered.'
        : $label . ' "' . $value . '" was registered before and is now Deleted. Restore that data through the edit form instead.';
}

// ---------- Nilai coded bawaan untuk tipe hasil Boolean (Ya/Tidak) ----------
// Dibuat hanya bila referensi belum memiliki nilai coded dan kelas usia tidak aktif
// (bila kelas usia aktif, nilai coded wajib terikat ke kelompok usia yang belum tersedia).
function observationSeedBooleanCoded(int $observationId): bool
{
    global $Conn;
    $parent = $Conn->prepare(
        'SELECT resultType, allowAge,
                (SELECT COUNT(*) FROM observation_reference_coded c WHERE c.observationReferenceId = o.observationReferenceId) AS codedCount
         FROM observation_reference o WHERE o.observationReferenceId = :id LIMIT 1'
    );
    $parent->execute([':id' => $observationId]);
    $row = $parent->fetch(PDO::FETCH_ASSOC);
    if (!$row || $row['resultType'] !== 'Boolean' || (int) $row['allowAge'] === 1 || (int) $row['codedCount'] > 0) {
        return false;
    }
    $insert = $Conn->prepare(
        "INSERT INTO observation_reference_coded
            (observationReferenceId, observationReferenceAgeId, groupGender, valueResult, labelResult, displayResult, codeResult, systemResult, normalResult)
         VALUES (:id, NULL, 'All', :value, :label, :display, NULL, NULL, 0)"
    );
    foreach ([['true', 'Ya', 'Yes'], ['false', 'Tidak', 'No']] as $item) {
        $insert->execute([':id' => $observationId, ':value' => $item[0], ':label' => $item[1], ':display' => $item[2]]);
    }
    return true;
}

// ====================================================================
// FILTER TABEL DAN EXPORT
// ====================================================================

// ---------- Menyusun WHERE dari parameter filter (POST tabel atau GET export) ----------
function observationBuildFilter(array $source): array
{
    $where  = [];
    $params = [];

    $keyword = mb_substr(observationInput('keyword', $source), 0, 255, 'UTF-8');
    if ($keyword !== '') {
        $like = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $parts = [];
        foreach (['o.observationName', 'o.observationCode', 'o.observationDisplay'] as $index => $column) {
            $parts[] = 'LOWER(COALESCE(' . $column . ", '')) LIKE :keyword" . $index;
            $params[':keyword' . $index] = $like;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }

    $category = mb_substr(observationInput('category', $source), 0, 255, 'UTF-8');
    if ($category !== '') {
        $where[] = 'o.categoryName = :category';
        $params[':category'] = $category;
    }

    $resultType = observationInput('resultType', $source);
    if (isset(observationResultTypes()[$resultType])) {
        $where[] = 'o.resultType = :resultType';
        $params[':resultType'] = $resultType;
    }

    $interpretation = observationInput('InterpretationType', $source);
    if (isset(observationInterpretationTypes()[$interpretation])) {
        $where[] = 'o.InterpretationType = :interpretation';
        $params[':interpretation'] = $interpretation;
    }

    $status = observationInput('status', $source);
    if ($status === '0' || $status === '1') {
        $where[] = 'o.status = :status';
        $params[':status'] = (int) $status;
    }

    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

// ---------- Urutan data dari parameter filter ----------
function observationBuildOrder(array $source): string
{
    $columns = [
        'observationName'    => 'o.observationName',
        'categoryName'       => 'o.categoryName',
        'unitName'           => 'o.unitName',
        'resultType'         => 'o.resultType',
        'InterpretationType' => 'o.InterpretationType',
        'status'             => 'o.status',
    ];
    $orderBy   = $columns[observationInput('OrderBy', $source)] ?? 'o.observationReferenceId';
    $direction = strtoupper(observationInput('ShortBy', $source)) === 'ASC' ? 'ASC' : 'DESC';
    return ' ORDER BY ' . $orderBy . ' ' . $direction . ', o.observationReferenceId DESC';
}

// ====================================================================
// VALIDASI DATA REFERENSI PEMERIKSAAN (TAMBAH DAN EDIT)
// ====================================================================

// ---------- Membaca field dari POST ----------
function observationReadPostData(): array
{
    $data = [];
    foreach (array_keys(observationColumnLimits()) as $field) {
        $data[$field] = observationInput($field);
    }
    foreach (['resultType', 'InterpretationType', 'allowSex', 'allowAge', 'status'] as $field) {
        $data[$field] = observationInput($field);
    }
    return $data;
}

// ---------- Validasi lengkap; $existing berisi data lama saat edit (null saat tambah) ----------
// allowAge, allowSex, resultType, dan InterpretationType boleh diubah walaupun data turunan sudah ada.
// Mengembalikan data siap simpan (nilai kosong menjadi NULL). Melempar InvalidArgumentException bila gagal.
function observationValidateRecord(array $data, int $excludeId = 0, ?array $existing = null): array
{
    $labels = observationColumnLabels();
    $limits = observationColumnLimits();

    // Trim seluruh kolom teks
    foreach ($limits as $field => $limit) {
        $data[$field] = trim((string) ($data[$field] ?? ''));
    }

    // Kolom wajib
    foreach (['categoryName', 'observationName'] as $field) {
        if ($data[$field] === '') {
            throw new InvalidArgumentException($labels[$field] . ' is required.');
        }
    }

    // Sistem default bila dikosongkan
    if ($data['categorySystem'] === '') {
        $data['categorySystem'] = observationCategorySystem();
    }
    if ($data['observationSystem'] === '') {
        $data['observationSystem'] = observationLoincSystem();
    }
    if ($data['unitSystem'] === '' && ($data['unitName'] !== '' || $data['unitCode'] !== '')) {
        $data['unitSystem'] = observationUnitSystem();
    }

    // Panjang karakter
    foreach ($limits as $field => $limit) {
        if (mb_strlen($data[$field], 'UTF-8') > $limit) {
            throw new InvalidArgumentException($labels[$field] . ' must not exceed ' . $limit . ' characters.');
        }
    }

    // Kolom system hanya boleh URL valid
    foreach (['categorySystem', 'observationSystem', 'unitSystem'] as $field) {
        if ($data[$field] !== '' && !observationIsUrl($data[$field])) {
            throw new InvalidArgumentException($labels[$field] . ' must be a valid URL.');
        }
    }

    // Tipe hasil dan interpretasi harus pasangan yang diizinkan
    $data['resultType'] = trim((string) ($data['resultType'] ?? ''));
    if (!isset(observationResultTypes()[$data['resultType']])) {
        throw new InvalidArgumentException('Result type must be Numeric, Decimal, Coded, Boolean, or Text.');
    }
    $allowed = observationAllowedInterpretations()[$data['resultType']];
    $data['InterpretationType'] = trim((string) ($data['InterpretationType'] ?? ''));
    if (count($allowed) === 1) {
        $data['InterpretationType'] = $allowed[0];
    }
    if (!in_array($data['InterpretationType'], $allowed, true)) {
        throw new InvalidArgumentException('Interpretation for result type ' . $data['resultType'] . ' must be ' . implode(' or ', $allowed) . '.');
    }

    // Flag gender, usia, dan status (0/1)
    foreach (['allowSex', 'allowAge'] as $field) {
        $data[$field] = ((string) ($data[$field] ?? '')) === '1' ? 1 : 0;
    }
    $data['status'] = $existing === null ? 1 : (((string) ($data['status'] ?? '')) === '0' ? 0 : 1);

    // Duplikat (termasuk data Deleted)
    foreach (['observationName', 'observationCode', 'observationDisplay'] as $field) {
        $duplicateStatus = observationFindDuplicate($field, $data[$field], $excludeId);
        if ($duplicateStatus !== null) {
            throw new InvalidArgumentException(observationDuplicateMessage($labels[$field], $data[$field], $duplicateStatus));
        }
    }

    // Kosong menjadi NULL untuk kolom opsional
    foreach ($limits as $field => $limit) {
        if ($data[$field] === '') {
            $data[$field] = null;
        }
    }
    return $data;
}

// ---------- Kolom yang ditulis saat insert/update ----------
function observationWritableColumns(): array
{
    return [
        'categoryName', 'categoryCode', 'categoryDisplay', 'categorySystem',
        'observationName', 'observationCode', 'observationDisplay', 'observationSystem',
        'unitName', 'unitCode', 'unitDisplay', 'unitSystem',
        'resultType', 'InterpretationType', 'allowSex', 'allowAge', 'status',
    ];
}

function observationWritableParameters(array $data): array
{
    $parameters = [];
    foreach (observationWritableColumns() as $column) {
        $parameters[':' . $column] = $data[$column] ?? null;
    }
    return $parameters;
}

// ====================================================================
// ANGKA RANGE (FORMAT INDONESIA <-> DATABASE)
// ====================================================================

// ---------- Ubah angka format Indonesia (-1.234,56) menjadi format database (-1234.56) ----------
function observationNormalizeInputNumber(string $value): string
{
    $text = str_replace([' ', '.'], '', trim($value));
    return str_replace(',', '.', $text);
}

// ---------- Validasi angka decimal(15,2) bertanda, kosong menjadi NULL ----------
function observationParseDecimal(string $value, string $label, bool $integerOnly = false): ?string
{
    $text = observationNormalizeInputNumber($value);
    if ($text === '') {
        return null;
    }
    $pattern = $integerOnly ? '/^-?\d{1,13}$/' : '/^-?\d{1,13}(\.\d{1,2})?$/';
    if (!preg_match($pattern, $text)) {
        throw new InvalidArgumentException($integerOnly
            ? $label . ' must be a whole number of at most 13 digits.'
            : $label . ' must be a number of at most 13 digits with up to 2 decimals.');
    }
    return $text;
}

// ---------- Format angka database untuk isian awal input teks (1.234,5) ----------
function observationFormatInputNumber($value): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '' || !is_numeric($text)) {
        return '';
    }
    $negative = strpos($text, '-') === 0;
    [$integer, $fraction] = array_pad(explode('.', ltrim($text, '-'), 2), 2, '');
    $integer  = number_format((float) $integer, 0, ',', '.');
    $fraction = rtrim($fraction, '0');
    return ($negative ? '-' : '') . ($fraction !== '' ? $integer . ',' . $fraction : $integer);
}

// ====================================================================
// REFERENSI CODED DAN RANGE (KELOMPOK USIA + GENDER)
// ====================================================================

// ---------- Mengambil induk untuk proses coded/range, berhenti bila tidak ditemukan ----------
function observationLoadParentForReference(int $observationId): array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT observationReferenceId, resultType, InterpretationType, allowSex, allowAge
         FROM observation_reference WHERE observationReferenceId = :id LIMIT 1'
    );
    $stmt->execute([':id' => $observationId]);
    $parent = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$parent) {
        observationJson(['status' => 'error', 'message' => 'The observation reference was not found.'], 404);
    }
    return $parent;
}

// ---------- Validasi kelompok usia dan gender sesuai flag allowAge/allowSex induk ----------
// Mengembalikan [ageId|null, gender]. Melempar InvalidArgumentException bila tidak valid.
function observationValidateGroupTarget(array $parent, string $ageInput, string $gender): array
{
    global $Conn;
    $ageId = null;
    if ((int) $parent['allowAge'] === 1) {
        $ageId = filter_var($ageInput, FILTER_VALIDATE_INT);
        if ($ageId === false || $ageId < 1) {
            throw new InvalidArgumentException('Age group is required because age grouping is turned on.');
        }
        $owned = $Conn->prepare('SELECT 1 FROM observation_reference_age WHERE observationReferenceAgeId = :id AND observationReferenceId = :observationId LIMIT 1');
        $owned->execute([':id' => $ageId, ':observationId' => (int) $parent['observationReferenceId']]);
        if (!$owned->fetchColumn()) {
            throw new InvalidArgumentException('The selected age group does not belong to this observation.');
        }
    }

    if ((int) $parent['allowSex'] !== 1) {
        $gender = 'All';
    }
    if (!isset(observationGenders()[$gender])) {
        throw new InvalidArgumentException('Gender group must be All, Male, or Female.');
    }
    return [$ageId === null ? null : (int) $ageId, $gender];
}

// ---------- Dua record berada pada kelompok yang sama (usia sama, gender sama atau salah satunya All) ----------
function observationSameGroup(?int $ageA, string $genderA, $ageB, string $genderB): bool
{
    $ageB = $ageB === null ? null : (int) $ageB;
    return $ageA === $ageB && ($genderA === $genderB || $genderA === 'All' || $genderB === 'All');
}

// ---------- Validasi teks opsional/wajib dengan batas panjang ----------
function observationReadText(string $field, string $label, int $limit, bool $required = false): ?string
{
    $value = observationInput($field);
    if ($value === '') {
        if ($required) {
            throw new InvalidArgumentException($label . ' is required.');
        }
        return null;
    }
    if (mb_strlen($value, 'UTF-8') > $limit) {
        throw new InvalidArgumentException($label . ' must not exceed ' . $limit . ' characters.');
    }
    return $value;
}

// ====================================================================
// RENDER FRAGMEN
// ====================================================================

// ---------- Baris informasi ringkas pemeriksaan (preview pada modal referensi dan hapus) ----------
function observationGeneralRows(array $record): array
{
    return [
        'Nama Pemeriksaan' => observationEscape($record['observationName'] ?: '-'),
        'Kategori'         => observationEscape($record['categoryName'] ?: '-'),
        'Satuan/Unit'      => observationEscape($record['unitName'] ?: '-'),
        'Tipe Hasil'       => observationEscape($record['resultType']),
        'Interpretasi'     => observationEscape($record['InterpretationType']),
        'Gender'           => observationSexBadge($record['allowSex']),
        'Kelas Usia'       => observationBadge(...array_slice(observationAgeBadgeInfo($record['allowAge'], (int) ($record['ageCount'] ?? 0)), 0, 2)),
        'Status'           => observationStatusBadge($record['status']),
    ];
}

// ---------- Menampilkan baris label/nilai (nilai sudah aman HTML) ----------
function observationRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . observationEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

// ---------- Judul segmen ----------
function observationRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . observationEscape($title) . '</h6>';
}

// ---------- Konteks pemeriksaan untuk form referensi (dibaca Observation.js) ----------
function observationRenderContext(array $record, array $ages): void
{
    $ageOptions = [];
    foreach ($ages as $age) {
        $ageOptions[] = ['id' => (int) $age['observationReferenceAgeId'], 'text' => observationAgeLabel($age)];
    }
    echo '<div class="observation-ref-context d-none"'
        . ' data-observation-id="' . (int) $record['observationReferenceId'] . '"'
        . ' data-allow-age="' . (int) $record['allowAge'] . '"'
        . ' data-allow-sex="' . (int) $record['allowSex'] . '"'
        . ' data-result-type="' . observationEscape($record['resultType']) . '"'
        . ' data-ages="' . observationEscape(json_encode($ageOptions, JSON_UNESCAPED_UNICODE)) . '"></div>';
}
