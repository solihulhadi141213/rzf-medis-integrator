<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur rekam medis Care Plan / Rencana Perawatan (tabel `care_plan`):
 * daftar pilihan, format tampilan, akses data, filter, validasi, dan integrasi resource CarePlan SATUSEHAT.
 * Keputusan K1–K14 tercatat di `.agent/Prompt/CarePlanResume.md`.
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// ====================================================================
// DAFTAR PILIHAN (ENUM TABEL)
// ====================================================================

// ---------- Status care plan (nilai simpan => label); entered-in-error hanya tersedia pada edit (K9) ----------
function carePlanResumeStatuses(bool $includeError = true): array
{
    $statuses = [
        'draft'     => 'Draf (draft)',
        'active'    => 'Aktif (active)',
        'on-hold'   => 'Ditunda (on-hold)',
        'revoked'   => 'Dicabut (revoked)',
        'completed' => 'Selesai (completed)',
        'unknown'   => 'Tidak Diketahui (unknown)',
    ];
    if ($includeError) {
        $statuses['entered-in-error'] = 'Salah Input (entered-in-error)';
    }
    return $statuses;
}

// ---------- Tujuan (intent) care plan ----------
function carePlanResumeIntents(): array
{
    return [
        'proposal' => 'Usulan (proposal)',
        'plan'     => 'Rencana (plan)',
        'order'    => 'Perintah (order)',
        'option'   => 'Pilihan (option)',
    ];
}

// ---------- Tujuan kunjungan (sama dengan fitur Kunjungan) ----------
function carePlanResumeDestinations(): array
{
    return [
        'AMB'    => 'Rawat Jalan',
        'IMP'    => 'Rawat Inap',
        'EMER'   => 'IGD',
        'OBSENC' => 'Observasi',
        'VR'     => 'Virtual',
        'HH'     => 'Home Care',
    ];
}

// ---------- Pilihan cepat URL system kategori (klik 2x pada isian System) ----------
function carePlanResumeSystemOptions(): array
{
    return ['SNOMED CT' => 'http://snomed.info/sct'];
}

// ====================================================================
// HELPER UMUM (ESCAPE, AKSES, JSON, INPUT, CSRF)
// ====================================================================

function carePlanResumeEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function carePlanResumeHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function carePlanResumeAccountId(): ?int
{
    global $SessionIdAkses;
    return !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;
}

function carePlanResumeJson(array $payload, int $httpCode = 200): void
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

function carePlanResumeInput(string $key, ?array $source = null): string
{
    $source = $source ?? $_POST;
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// ---------- ID positif dari array sumber (0 bila tidak valid) ----------
function carePlanResumePostId(string $key, ?array $source = null): int
{
    $source = $source ?? $_POST;
    $id = filter_var($source[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

function carePlanResumeCsrfToken(): string
{
    if (empty($_SESSION['csrf_care_plan_resume'])) {
        $_SESSION['csrf_care_plan_resume'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_care_plan_resume'];
}

function carePlanResumeRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_care_plan_resume'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        carePlanResumeJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ====================================================================
// FORMAT TAMPILAN DAN WAKTU
// ====================================================================

// ---------- Memotong teks maksimal 20 karakter, teks lengkap pada atribut title ----------
function carePlanResumeTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    $short = mb_strlen($text, 'UTF-8') <= $limit ? $text : mb_substr($text, 0, $limit, 'UTF-8') . '...';
    return '<span title="' . carePlanResumeEscape($text) . '">' . carePlanResumeEscape($short) . '</span>';
}

// ---------- Teks aman HTML, '-' bila kosong ----------
function carePlanResumeText($value): string
{
    $text = trim((string) ($value ?? ''));
    return carePlanResumeEscape($text !== '' ? $text : '-');
}

function carePlanResumeLabel(array $options, $value): string
{
    $value = (string) ($value ?? '');
    return $value === '' ? '-' : ($options[$value] ?? $value);
}

function carePlanResumeDestinationLabel($code): string
{
    return carePlanResumeLabel(carePlanResumeDestinations(), $code);
}

function carePlanResumeGenderLabel($gender): string
{
    return ['Male' => 'Laki-laki', 'Female' => 'Perempuan'][(string) $gender] ?? '-';
}

// ---------- NIK disensor 3 digit terakhir ----------
function carePlanResumeMaskNik($nik): string
{
    $nik = trim((string) ($nik ?? ''));
    if ($nik === '') {
        return '-';
    }
    $visible = max(0, strlen($nik) - 3);
    return substr($nik, 0, $visible) . str_repeat('*', strlen($nik) - $visible);
}

// ---------- Badge status care plan ----------
function carePlanResumeStatusBadge($status): string
{
    $badges = [
        'draft'            => ['secondary', 'Draf'],
        'active'           => ['primary', 'Aktif'],
        'on-hold'          => ['warning', 'Ditunda'],
        'revoked'          => ['dark', 'Dicabut'],
        'completed'        => ['success', 'Selesai'],
        'entered-in-error' => ['danger', 'Salah Input'],
        'unknown'          => ['light', 'Tidak Diketahui'],
    ];
    [$color, $label] = $badges[(string) $status] ?? ['light', (string) $status];
    return '<span class="badge text-bg-' . $color . '" title="' . carePlanResumeEscape($status) . '">' . carePlanResumeEscape($label) . '</span>';
}

// ---------- Badge tujuan (intent) care plan ----------
function carePlanResumeIntentBadge($intent): string
{
    $badges = [
        'proposal' => ['info', 'Usulan'],
        'plan'     => ['primary', 'Rencana'],
        'order'    => ['success', 'Perintah'],
        'option'   => ['secondary', 'Pilihan'],
    ];
    [$color, $label] = $badges[(string) $intent] ?? ['light', (string) $intent];
    return '<span class="badge text-bg-' . $color . '" title="' . carePlanResumeEscape($intent) . '">' . carePlanResumeEscape($label) . '</span>';
}

// ---------- Zona waktu pengguna ----------
function carePlanResumeUserTimezone(): DateTimeZone
{
    $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        return new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        return new DateTimeZone('UTC');
    }
}

// ---------- Waktu UTC tersimpan pada zona waktu pengguna ----------
function carePlanResumeFormatDate($value, string $format = 'd/m/Y H:i T'): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone(carePlanResumeUserTimezone())->format($format) : '-';
}

// ---------- Tanggal tanpa jam (tanggal lahir) ----------
function carePlanResumeFormatDay($value): string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($value ?? ''));
    return $date ? $date->format('d/m/Y') : '-';
}

// ---------- Label kunjungan: tanggal (tujuan) ----------
function carePlanResumeEncounterLabel($registrationUtc, $destination): string
{
    return carePlanResumeFormatDate($registrationUtc) . ' (' . carePlanResumeDestinationLabel($destination) . ')';
}

function carePlanResumeFormatUser($name, $userId): string
{
    $name = trim((string) ($name ?? ''));
    if ($name !== '') {
        return $name;
    }
    return !empty($userId) ? 'Account #' . (int) $userId : '-';
}

// ---------- ID SATUSEHAT berwarna hijau, '-' bila kosong ----------
function carePlanResumeSatusehatId($value): string
{
    $value = trim((string) ($value ?? ''));
    return $value !== '' ? '<span class="text-success">' . carePlanResumeEscape($value) . '</span>' : '-';
}

// ====================================================================
// AKSES DATA
// ====================================================================

// ---------- JOIN standar: pasien, kunjungan, tenaga medis, dan referensi ----------
function carePlanResumeJoinSql(): string
{
    return ' FROM care_plan c
             INNER JOIN patient p ON p.patientId = c.patientId
             INNER JOIN encounter e ON e.encounterId = c.encounterId
             INNER JOIN medical_personel m ON m.medicalPersonelId = c.medicalPersonelId
             LEFT JOIN care_plan_reference r ON r.CarePlanReferenceId = c.CarePlanReferenceId';
}

// ---------- SELECT lengkap satu care plan ----------
function carePlanResumeSelectSql(): string
{
    return 'SELECT c.*,
                p.noMedicalRecord, p.satuSehatCode AS patientIhs, p.nik AS patientNik, p.name AS patientName,
                p.gender AS patientGender, p.birthDate AS patientBirthDate,
                e.EncounterCode, e.satuSehatCode AS encounterIhs, e.registrationDatetime, e.destination, e.status AS encounterStatus,
                pc.polyclinicName,
                m.name AS personelName, m.nik AS personelNik, m.id_practitioner, m.medicalPersonelCategory, m.status AS personelStatus,
                r.CarePlanReferenceId AS referenceId, r.CarePlanCategoryName AS referenceName,
                creator.name AS createByName, updater.name AS updateByName'
        . carePlanResumeJoinSql() . '
             LEFT JOIN polyclinic pc ON pc.polyclinicId = e.polyclinicId
             LEFT JOIN account creator ON creator.accountId = c.createBy
             LEFT JOIN account updater ON updater.accountId = c.updateBy';
}

function carePlanResumeGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(carePlanResumeSelectSql() . ' WHERE c.CarePlanId = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Mengambil data untuk fragmen HTML, berhenti bila tidak valid ----------
function carePlanResumeLoadForFragment(string $feature): array
{
    if (!carePlanResumeHasAccess($feature)) {
        http_response_code(403);
        echo '<div class="alert alert-danger mb-0"><small>Sesi berakhir atau akses ditolak.</small></div>';
        exit;
    }
    $id = carePlanResumePostId('CarePlanId');
    $record = null;
    if ($id > 0) {
        try {
            $record = carePlanResumeGetRecord($id);
        } catch (Throwable $exception) {
            error_log('[Care Plan Resume fragment] ' . $exception->getMessage());
            $record = null;
        }
    }
    if (!$record) {
        http_response_code(404);
        echo '<div class="alert alert-danger mb-0"><small>Data rencana perawatan tidak ditemukan.</small></div>';
        exit;
    }
    return $record;
}

// ---------- Daftar kunjungan milik pasien (terbaru lebih dulu) ----------
function carePlanResumePatientEncounters(int $patientId): array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT encounterId, EncounterCode, registrationDatetime, destination
         FROM encounter WHERE patientId = :id
         ORDER BY registrationDatetime DESC, encounterId DESC'
    );
    $stmt->execute([':id' => $patientId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------- Referensi rencana perawatan berdasarkan ID ----------
function carePlanResumeReference(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT * FROM care_plan_reference WHERE CarePlanReferenceId = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Tenaga medis berdasarkan ID ----------
function carePlanResumePersonel(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT medicalPersonelId, name, nik, id_practitioner, medicalPersonelCategory, status FROM medical_personel WHERE medicalPersonelId = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ====================================================================
// FILTER DAN URUTAN TABEL
// ====================================================================

function carePlanResumeBuildFilter(array $source): array
{
    $where  = [];
    $params = [];

    $keyword = mb_substr(carePlanResumeInput('keyword', $source), 0, 255, 'UTF-8');
    if ($keyword !== '') {
        $searchColumns = [
            'noMedicalRecord' => 'p.noMedicalRecord',
            'patientName'     => 'p.name',
            'personelName'    => 'm.name',
            'CarePlanTitle'   => 'c.CarePlanTitle',
            'SatuSehatCode'   => 'c.SatuSehatCode',
            'CarePlanCode'    => 'c.CarePlanCode',
        ];
        $basis = carePlanResumeInput('keyword_by', $source);
        $columns = isset($searchColumns[$basis]) ? [$searchColumns[$basis]] : array_values($searchColumns);
        $like = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $parts = [];
        foreach ($columns as $index => $column) {
            $parts[] = 'LOWER(COALESCE(' . $column . ", '')) LIKE :keyword" . $index;
            $params[':keyword' . $index] = $like;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }

    $intent = carePlanResumeInput('CarePlanIntent', $source);
    if (isset(carePlanResumeIntents()[$intent])) {
        $where[] = 'c.CarePlanIntent = :intent';
        $params[':intent'] = $intent;
    }

    $status = carePlanResumeInput('CarePlanStatus', $source);
    if (isset(carePlanResumeStatuses()[$status])) {
        $where[] = 'c.CarePlanStatus = :status';
        $params[':status'] = $status;
    }

    $sent = carePlanResumeInput('satusehat_status', $source);
    if ($sent === 'sent') {
        $where[] = "COALESCE(c.SatuSehatCode, '') <> ''";
    } elseif ($sent === 'unsent') {
        $where[] = "COALESCE(c.SatuSehatCode, '') = ''";
    }

    // Rentang tanggal kunjungan (tanggal lokal pengguna, dibandingkan dalam UTC)
    $timezone = carePlanResumeUserTimezone();
    $utc = new DateTimeZone('UTC');
    $from = DateTimeImmutable::createFromFormat('!Y-m-d', carePlanResumeInput('date_from', $source), $timezone);
    if ($from) {
        $where[] = 'e.registrationDatetime >= :dateFrom';
        $params[':dateFrom'] = $from->setTimezone($utc)->format('Y-m-d H:i:s');
    }
    $to = DateTimeImmutable::createFromFormat('!Y-m-d', carePlanResumeInput('date_to', $source), $timezone);
    if ($to) {
        $where[] = 'e.registrationDatetime < :dateTo';
        $params[':dateTo'] = $to->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
    }
    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

// ---------- Urutan data (default CarePlanId terbaru) ----------
function carePlanResumeBuildOrder(array $source): string
{
    $columns = [
        'noMedicalRecord'      => 'p.noMedicalRecord',
        'patientName'          => 'p.name',
        'registrationDatetime' => 'e.registrationDatetime',
        'personelName'         => 'm.name',
        'CarePlanTitle'        => 'c.CarePlanTitle',
        'CarePlanIntent'       => 'c.CarePlanIntent',
        'SatuSehatCode'        => 'c.SatuSehatCode',
        'CarePlanStatus'       => 'c.CarePlanStatus',
    ];
    $orderBy   = $columns[carePlanResumeInput('OrderBy', $source)] ?? 'c.CarePlanId';
    $direction = strtoupper(carePlanResumeInput('ShortBy', $source)) === 'ASC' ? 'ASC' : 'DESC';
    return ' ORDER BY ' . $orderBy . ' ' . $direction . ', c.CarePlanId DESC';
}

// ====================================================================
// VALIDASI DATA CARE PLAN (TAMBAH DAN EDIT)
// ====================================================================

// ---------- Teks bersih: tolak karakter kontrol, rapikan spasi (baris baru dipertahankan bila $multiline) ----------
function carePlanResumeClean(string $value, string $label, bool $multiline = false): string
{
    $pattern = $multiline ? '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';
    if (preg_match($pattern, $value)) {
        throw new InvalidArgumentException($label . ' contains invalid characters.');
    }
    if ($multiline) {
        $clean = preg_replace(['/\r\n?/', '/[ \t]+/u', '/\n{3,}/'], ["\n", ' ', "\n\n"], trim($value));
    } else {
        $clean = preg_replace('/\s+/u', ' ', trim($value));
    }
    if ($clean === null) {
        throw new InvalidArgumentException($label . ' must be valid UTF-8 text.');
    }
    return $clean;
}

// ---------- Teks opsional dengan panjang maksimal; null bila kosong ----------
function carePlanResumeOptionalText(string $key, string $label, int $max, bool $multiline = false): ?string
{
    $value = carePlanResumeClean(carePlanResumeInput($key), $label, $multiline);
    if ($value === '') {
        return null;
    }
    if (mb_strlen($value, 'UTF-8') > $max) {
        throw new InvalidArgumentException($label . ' must not exceed ' . number_format($max, 0, ',', '.') . ' characters.');
    }
    return $value;
}

// ---------- Validasi lengkap; mengembalikan data siap simpan ----------
// $existing berisi data tersimpan saat edit (pasien dan kunjungan diambil dari sana, K8).
// Melempar InvalidArgumentException dengan pesan yang aman ditampilkan.
function carePlanResumeValidate(?array $existing, bool $sendSatusehat): array
{
    global $Conn;
    $data = [];
    $excludeId = $existing ? (int) $existing['CarePlanId'] : 0;

    // ---------- Pasien dan kunjungan (tetap saat edit, K8) ----------
    if ($existing) {
        $data['patientId'] = (int) $existing['patientId'];
        $data['encounterId'] = (int) $existing['encounterId'];
    } else {
        $data['patientId'] = carePlanResumePostId('patientId');
        if ($data['patientId'] < 1) {
            throw new InvalidArgumentException('Patient is required.');
        }
        $data['encounterId'] = carePlanResumePostId('encounterId');
        if ($data['encounterId'] < 1) {
            throw new InvalidArgumentException('Visit is required.');
        }
        $encounterStmt = $Conn->prepare('SELECT 1 FROM encounter WHERE encounterId = :encounterId AND patientId = :patientId LIMIT 1');
        $encounterStmt->execute([':encounterId' => $data['encounterId'], ':patientId' => $data['patientId']]);
        if (!$encounterStmt->fetchColumn()) {
            throw new InvalidArgumentException('The selected visit does not belong to the selected patient.');
        }
    }

    // ---------- Tenaga kesehatan (yang berstatus dihapus ditolak, kecuali nilai lama saat edit) ----------
    $personelId = carePlanResumePostId('medicalPersonelId');
    if ($personelId < 1) {
        throw new InvalidArgumentException('Health worker is required.');
    }
    $personel = carePlanResumePersonel($personelId);
    $keepsPersonel = $existing && (int) ($existing['medicalPersonelId'] ?? 0) === $personelId;
    if (!$personel || (!$keepsPersonel && (int) ($personel['status'] ?? 1) === 0)) {
        throw new InvalidArgumentException('The selected health worker was not found or has been deleted.');
    }
    $data['medicalPersonelId'] = $personelId;

    // ---------- Judul ----------
    $title = carePlanResumeClean(carePlanResumeInput('CarePlanTitle'), 'Care plan title');
    if ($title === '') {
        throw new InvalidArgumentException('Care plan title is required.');
    }
    if (mb_strlen($title, 'UTF-8') > 255) {
        throw new InvalidArgumentException('Care plan title must not exceed 255 characters.');
    }
    $data['CarePlanTitle'] = $title;

    // ---------- Referensi (opsional, K4); nama kategori disalin dari referensi terpilih ----------
    $referenceId = carePlanResumePostId('CarePlanReferenceId');
    $data['CarePlanReferenceId'] = null;
    $data['CarePlanCategoryName'] = null;
    if ($referenceId > 0) {
        $reference = carePlanResumeReference($referenceId);
        if (!$reference) {
            throw new InvalidArgumentException('The selected care plan reference was not found.');
        }
        $data['CarePlanReferenceId'] = $referenceId;
        $data['CarePlanCategoryName'] = mb_substr((string) $reference['CarePlanCategoryName'], 0, 255, 'UTF-8');

        // Duplikat (K11): satu kunjungan tidak boleh memiliki dua rencana perawatan dengan referensi yang sama
        $duplicate = $Conn->prepare(
            'SELECT CarePlanTitle FROM care_plan
             WHERE encounterId = :encounterId AND CarePlanReferenceId = :referenceId AND CarePlanId <> :id LIMIT 1'
        );
        $duplicate->execute([':encounterId' => $data['encounterId'], ':referenceId' => $referenceId, ':id' => $excludeId]);
        $duplicateTitle = $duplicate->fetchColumn();
        if ($duplicateTitle !== false) {
            throw new InvalidArgumentException('This visit already has a care plan with the reference "' . $data['CarePlanCategoryName'] . '" ("' . $duplicateTitle . '").');
        }
    }

    // ---------- Kategori: opsional, tetap dapat diubah walau berbeda dengan referensi (K5) ----------
    $data['CarePlanCategoryDisplay'] = carePlanResumeOptionalText('CarePlanCategoryDisplay', 'Category display', 266);
    $data['CarePlanCategoryCode'] = carePlanResumeOptionalText('CarePlanCategoryCode', 'Category code', 20);
    if ($data['CarePlanCategoryCode'] !== null && !preg_match('/^[A-Za-z0-9.\-]+$/', $data['CarePlanCategoryCode'])) {
        throw new InvalidArgumentException('Category code may only contain letters, digits, dots, and hyphens.');
    }
    $data['CarePlanCategorySystem'] = carePlanResumeOptionalText('CarePlanCategorySystem', 'Category system', 2000);
    if ($data['CarePlanCategorySystem'] !== null) {
        $scheme = strtolower((string) parse_url($data['CarePlanCategorySystem'], PHP_URL_SCHEME));
        if (filter_var($data['CarePlanCategorySystem'], FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Category system must be a valid http:// or https:// URL.');
        }
    }

    // ---------- Tujuan dan status (entered-in-error hanya pada edit, K9) ----------
    $intent = carePlanResumeInput('CarePlanIntent');
    if (!isset(carePlanResumeIntents()[$intent])) {
        throw new InvalidArgumentException('Care plan intent is invalid.');
    }
    $data['CarePlanIntent'] = $intent;
    $status = carePlanResumeInput('CarePlanStatus');
    if (!isset(carePlanResumeStatuses($existing !== null)[$status])) {
        throw new InvalidArgumentException('Care plan status is invalid.');
    }
    $data['CarePlanStatus'] = $status;

    // ---------- Deskripsi (opsional, baris baru dipertahankan) ----------
    $data['CarePlanDescription'] = carePlanResumeOptionalText('CarePlanDescription', 'Description', 5000, true);

    // ---------- ID Care Plan manual (dikosongkan bila dikirim ke SATUSEHAT) ----------
    $code = $sendSatusehat ? '' : carePlanResumeInput('SatuSehatCode');
    if ($code !== '') {
        if (!preg_match('/^[A-Za-z0-9\-]{1,255}$/', $code)) {
            throw new InvalidArgumentException('Care plan ID may only contain letters, numbers, and hyphens.');
        }
        $used = $Conn->prepare('SELECT 1 FROM care_plan WHERE SatuSehatCode = :code AND CarePlanId <> :id LIMIT 1');
        $used->execute([':code' => $code, ':id' => $excludeId]);
        if ($used->fetchColumn()) {
            throw new InvalidArgumentException('Care plan ID "' . $code . '" is already used by another record.');
        }
    }
    $data['SatuSehatCode'] = $code !== '' ? $code : null;
    return $data;
}

// ---------- Kode lokal care plan (K6): UUID v4 acak, diperiksa unik ----------
function carePlanResumeGenerateCode(): string
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT 1 FROM care_plan WHERE CarePlanCode = :code LIMIT 1');
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $code = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
        $stmt->execute([':code' => $code]);
        if (!$stmt->fetchColumn()) {
            return $code;
        }
    }
    throw new RuntimeException('Unable to generate a unique care plan code.');
}

// ---------- Kunci bernama (GET_LOCK) agar dua penyimpanan bersamaan tidak sama-sama lolos cek duplikat ----------
function carePlanResumeAcquireLock(string $name, int $timeout = 5): bool
{
    global $Conn;
    try {
        return (int) $Conn->query('SELECT GET_LOCK(' . $Conn->quote($name) . ', ' . $timeout . ')')->fetchColumn() === 1;
    } catch (Throwable $exception) {
        error_log('[Care Plan Resume lock] ' . $exception->getMessage());
        return false;
    }
}

function carePlanResumeReleaseLock(string $name): void
{
    global $Conn;
    try {
        $Conn->query('SELECT RELEASE_LOCK(' . $Conn->quote($name) . ')');
    } catch (Throwable $exception) {
        error_log('[Care Plan Resume unlock] ' . $exception->getMessage());
    }
}

// ---------- Kolom yang ditulis saat insert/update ----------
function carePlanResumeWritableColumns(): array
{
    return [
        'patientId', 'encounterId', 'medicalPersonelId', 'SatuSehatCode', 'CarePlanTitle', 'CarePlanStatus',
        'CarePlanIntent', 'CarePlanReferenceId', 'CarePlanCategoryName', 'CarePlanCategoryCode',
        'CarePlanCategoryDisplay', 'CarePlanCategorySystem', 'CarePlanDescription',
    ];
}

function carePlanResumeWritableParameters(array $data): array
{
    $parameters = [];
    foreach (carePlanResumeWritableColumns() as $column) {
        $parameters[':' . $column] = $data[$column] ?? null;
    }
    return $parameters;
}

// ====================================================================
// SATUSEHAT: RESOURCE CAREPLAN
// ====================================================================

// ---------- Organization ID dari kredensial SATUSEHAT aktif (tanpa membuat token) ----------
function carePlanResumeActiveOrganizationId(): string
{
    global $Conn;
    try {
        return trim((string) $Conn->query('SELECT organizationId FROM satusehat WHERE status = 1 LIMIT 1')->fetchColumn());
    } catch (Throwable $exception) {
        error_log('[Care Plan Resume organization] ' . $exception->getMessage());
        return '';
    }
}

// ---------- Daftar kekurangan data sebelum dikirim ke SATUSEHAT (kosong = siap; bagian L rencana) ----------
function carePlanResumeMissing(array $record): array
{
    $missing = [];
    $empty = static fn($value): bool => trim((string) ($value ?? '')) === '';
    if ($empty($record['patientIhs'] ?? null)) {
        $missing[] = 'The patient has no IHS ID yet.';
    }
    if ($empty($record['encounterIhs'] ?? null)) {
        $missing[] = 'The visit has no SATUSEHAT Encounter ID yet. Send the visit first.';
    }
    if ($empty($record['id_practitioner'] ?? null)) {
        $missing[] = 'The health worker has no SATUSEHAT practitioner ID.';
    }
    // Kategori boleh kosong saat disimpan, tetapi wajib lengkap sebelum dikirim (K4)
    $category = [
        'CarePlanCategoryDisplay' => 'display',
        'CarePlanCategoryCode'    => 'code',
        'CarePlanCategorySystem'  => 'system',
    ];
    $emptyCategory = [];
    foreach ($category as $column => $label) {
        if ($empty($record[$column] ?? null)) {
            $emptyCategory[] = $label;
        }
    }
    if ($emptyCategory) {
        $missing[] = 'The care plan category is incomplete (' . implode(', ', $emptyCategory) . ' is empty). Select a care plan reference or fill in the category fields.';
    }
    if (($record['CarePlanStatus'] ?? '') === 'entered-in-error' && $empty($record['SatuSehatCode'] ?? null)) {
        $missing[] = 'Records marked entered-in-error that were never sent do not need to be sent to SATUSEHAT.';
    }
    if (carePlanResumeActiveOrganizationId() === '') {
        $missing[] = 'There is no active SATUSEHAT credential with an Organization ID.';
    }
    return $missing;
}

// ---------- Waktu UTC tersimpan menjadi dateTime FHIR UTC (K7) ----------
function carePlanResumeFhirDateTime($utc): string
{
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) ($utc ?? ''), new DateTimeZone('UTC'));
    return $date ? $date->format('Y-m-d\TH:i:sP') : '';
}

// ---------- Menyusun resource CarePlan dari data tersimpan (bagian J rencana) ----------
function carePlanResumeResource(array $record, string $organizationId): array
{
    $resource = [
        'resourceType' => 'CarePlan',
        // System identifier mengikuti contoh JSON dokumentasi (tanpa garis miring di akhir); nilai dari CarePlanCode (K6)
        'identifier'   => [[
            'system' => 'http://sys-ids.kemkes.go.id/careplan/' . $organizationId,
            'use'    => 'official',
            'value'  => (string) $record['CarePlanCode'],
        ]],
        'status'       => (string) $record['CarePlanStatus'],
        'intent'       => (string) $record['CarePlanIntent'],
        'category'     => [['coding' => [[
            'system'  => (string) ($record['CarePlanCategorySystem'] ?? ''),
            'code'    => (string) ($record['CarePlanCategoryCode'] ?? ''),
            'display' => (string) ($record['CarePlanCategoryDisplay'] ?? ''),
        ]]]],
        'title'        => (string) $record['CarePlanTitle'],
    ];
    if (trim((string) ($record['CarePlanDescription'] ?? '')) !== '') {
        $resource['description'] = (string) $record['CarePlanDescription'];
    }
    $resource['subject'] = ['reference' => 'Patient/' . ($record['patientIhs'] ?? ''), 'display' => (string) $record['patientName']];
    $resource['encounter'] = ['reference' => 'Encounter/' . ($record['encounterIhs'] ?? '')];
    $resource['created'] = carePlanResumeFhirDateTime($record['createAt'] ?? null);
    $resource['author'] = ['reference' => 'Practitioner/' . ($record['id_practitioner'] ?? ''), 'display' => (string) $record['personelName']];
    return $resource;
}

// ---------- Token, base URL, dan organisasi dari kredensial SATUSEHAT aktif ----------
function carePlanResumeSatusehatContext(): array
{
    global $Conn;
    $tokenResult = generateTokenSatusehat($Conn);
    if (($tokenResult['status'] ?? '') !== 'success') {
        error_log('[Care Plan Resume SATUSEHAT] Token generation failed.');
        throw new UnexpectedValueException('SATUSEHAT is unavailable. Check its active credentials.');
    }
    $organizationStmt = $Conn->prepare('SELECT organizationId FROM satusehat WHERE credentialId = :id LIMIT 1');
    $organizationStmt->execute([':id' => (int) ($tokenResult['credentialId'] ?? 0)]);
    $context = [
        'organizationId' => trim((string) $organizationStmt->fetchColumn()),
        'baseUrl'        => rtrim((string) ($tokenResult['baseUrl'] ?? ''), '/'),
        'token'          => (string) ($tokenResult['token'] ?? ''),
    ];
    if ($context['baseUrl'] === '' || $context['token'] === '') {
        throw new UnexpectedValueException('SATUSEHAT is unavailable. Check its active credentials.');
    }
    return $context;
}

// ---------- Permintaan HTTP ke /fhir-r4/v1/CarePlan; mengembalikan [kode HTTP, body JSON, body mentah] ----------
function carePlanResumeSatusehatRequest(array $context, string $method, string $path = '', ?array $body = null): array
{
    $curl = curl_init();
    $options = [
        CURLOPT_URL            => $context['baseUrl'] . '/fhir-r4/v1/CarePlan' . $path,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $context['token'],
            'Content-Type: application/json',
            'Accept: application/fhir+json',
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ];
    if ($body !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    curl_setopt_array($curl, $options);
    $response = curl_exec($curl);
    $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    unset($curl);

    if ($response === false) {
        error_log('[Care Plan Resume SATUSEHAT] Request failed: ' . $curlError);
        throw new UnexpectedValueException('Unable to reach SATUSEHAT right now.');
    }
    if ($httpCode < 200 || $httpCode >= 300) {
        error_log('[Care Plan Resume SATUSEHAT] ' . $method . ' HTTP ' . $httpCode . ': ' . substr((string) $response, 0, 500));
    }
    $decoded = json_decode((string) $response, true);
    return [$httpCode, is_array($decoded) ? $decoded : [], (string) $response];
}

// ---------- Respons SATUSEHAT apa adanya untuk ditampilkan (JSON rapi, atau teks mentah) ----------
function carePlanResumeRawResponse(array $body, string $raw): string
{
    if ($body) {
        return (string) json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    $raw = trim($raw);
    return $raw !== '' ? mb_substr($raw, 0, 5000, 'UTF-8') : '(empty response body)';
}

// ---------- Pesan singkat dari OperationOutcome / fault SATUSEHAT ----------
function carePlanResumeErrorMessage(int $httpCode, array $body): string
{
    $detail = '';
    if (!empty($body['issue'][0]) && is_array($body['issue'][0])) {
        $issue = $body['issue'][0];
        $detail = (string) ($issue['details']['text'] ?? $issue['diagnostics'] ?? $issue['code'] ?? '');
    } elseif (!empty($body['fault']['faultstring'])) {
        $detail = (string) $body['fault']['faultstring'];
    }
    return 'SATUSEHAT rejected the request (HTTP ' . $httpCode . ')' . ($detail !== '' ? ': ' . mb_substr($detail, 0, 200) : '.');
}

// ---------- Kirim care plan (POST baru atau PUT bila sudah memiliki ID, K10) ----------
// Mengembalikan ['ok' => bool, 'id' => string, 'message' => string, 'http_code' => int, 'response' => string, 'missing' => array].
function carePlanResumeSend(int $id): array
{
    global $Conn;
    $record = carePlanResumeGetRecord($id);
    if (!$record) {
        return ['ok' => false, 'message' => 'The care plan record was not found.'];
    }
    $missing = carePlanResumeMissing($record);
    if ($missing) {
        return ['ok' => false, 'message' => 'The data is not complete for SATUSEHAT.', 'missing' => $missing];
    }
    try {
        $context = carePlanResumeSatusehatContext();
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }
    if ($context['organizationId'] === '') {
        return ['ok' => false, 'message' => 'The active SATUSEHAT credential has no organization ID.'];
    }

    $resource = carePlanResumeResource($record, $context['organizationId']);
    $existingId = trim((string) ($record['SatuSehatCode'] ?? ''));
    $path = '';
    if ($existingId !== '') {
        $resource = ['resourceType' => 'CarePlan', 'id' => $existingId] + $resource;
        $path = '/' . rawurlencode($existingId);
    }
    try {
        [$httpCode, $body, $raw] = carePlanResumeSatusehatRequest($context, $existingId !== '' ? 'PUT' : 'POST', $path, $resource);
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }
    if (($httpCode !== 200 && $httpCode !== 201) || ($body['resourceType'] ?? '') !== 'CarePlan' || empty($body['id'])) {
        return [
            'ok'        => false,
            'message'   => carePlanResumeErrorMessage($httpCode, $body),
            'http_code' => $httpCode,
            'response'  => carePlanResumeRawResponse($body, $raw),
        ];
    }
    $carePlanId = mb_substr((string) $body['id'], 0, 255, 'UTF-8');
    $Conn->prepare('UPDATE care_plan SET SatuSehatCode = :code WHERE CarePlanId = :id')
        ->execute([':code' => $carePlanId, ':id' => $id]);
    return ['ok' => true, 'id' => $carePlanId];
}

// ====================================================================
// RENDER FRAGMEN
// ====================================================================

// ---------- Menampilkan baris label/nilai (nilai sudah aman HTML) ----------
function carePlanResumeRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . carePlanResumeEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

// ---------- Judul segmen ----------
function carePlanResumeRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . carePlanResumeEscape($title) . '</h6>';
}

// ---------- Informasi pasien ----------
function carePlanResumeRenderPatient(array $data): void
{
    carePlanResumeRenderSection('Informasi Pasien');
    carePlanResumeRenderRows([
        'No.RM'         => carePlanResumeText($data['noMedicalRecord']),
        'ID IHS Pasien' => carePlanResumeText($data['patientIhs']),
        'NIK'           => carePlanResumeText($data['patientNik']),
        'Nama Pasien'   => carePlanResumeText($data['patientName']),
        'Gender'        => carePlanResumeEscape(carePlanResumeGenderLabel($data['patientGender'])),
        'Tanggal Lahir' => carePlanResumeEscape(carePlanResumeFormatDay($data['patientBirthDate'])),
    ]);
}

// ---------- Informasi kunjungan ----------
function carePlanResumeRenderEncounter(array $data): void
{
    carePlanResumeRenderSection('Informasi Kunjungan');
    carePlanResumeRenderRows([
        'Kode Kunjungan'    => carePlanResumeText($data['EncounterCode']),
        'ID Encounter'      => carePlanResumeText($data['encounterIhs']),
        'Tanggal Kunjungan' => carePlanResumeEscape(carePlanResumeFormatDate($data['registrationDatetime'])),
        'Tujuan Kunjungan'  => carePlanResumeEscape(carePlanResumeDestinationLabel($data['destination'])),
        'Poliklinik'        => carePlanResumeText($data['polyclinicName']),
        'Status Kunjungan'  => carePlanResumeText($data['encounterStatus']),
    ]);
}

// ---------- Informasi tenaga kesehatan ----------
function carePlanResumeRenderPersonel(array $data): void
{
    carePlanResumeRenderSection('Informasi Tenaga Kesehatan');
    $name = carePlanResumeText($data['personelName']);
    if ((int) ($data['personelStatus'] ?? 1) === 0) {
        $name .= ' <span class="badge text-bg-danger">Dihapus</span>';
    }
    carePlanResumeRenderRows([
        'Nama'            => $name,
        'Kategori'        => carePlanResumeText($data['medicalPersonelCategory']),
        'NIK'             => carePlanResumeEscape(carePlanResumeMaskNik($data['personelNik'])),
        'ID Practitioner' => carePlanResumeText($data['id_practitioner']),
    ]);
}

// ---------- Informasi referensi / kategori rencana perawatan ----------
function carePlanResumeRenderReference(array $data): void
{
    carePlanResumeRenderSection('Informasi Referensi Rencana Perawatan');
    $name = carePlanResumeText($data['CarePlanCategoryName']);
    if (!empty($data['CarePlanCategoryName']) && empty($data['referenceId'])) {
        $name .= ' <small class="text-muted">(referensi sudah dihapus; nama dari data rencana perawatan)</small>';
    }
    carePlanResumeRenderRows([
        'Nama Referensi' => $name,
        'Display'        => carePlanResumeText($data['CarePlanCategoryDisplay']),
        'Code'           => carePlanResumeText($data['CarePlanCategoryCode']),
        'System'         => carePlanResumeText($data['CarePlanCategorySystem']),
    ]);
}

// ---------- Informasi rencana perawatan (kode, judul, tujuan, status, deskripsi, ID SATUSEHAT) ----------
function carePlanResumeRenderCarePlan(array $data): void
{
    carePlanResumeRenderSection('Informasi Rencana Perawatan');
    carePlanResumeRenderRows([
        'Kode Care Plan'    => carePlanResumeText($data['CarePlanCode']),
        'Judul'             => carePlanResumeText($data['CarePlanTitle']),
        'Tujuan'            => carePlanResumeIntentBadge($data['CarePlanIntent']),
        'Status'            => carePlanResumeStatusBadge($data['CarePlanStatus']),
        'Deskripsi'         => nl2br(carePlanResumeText($data['CarePlanDescription'])),
        'ID Care Plan'      => carePlanResumeSatusehatId($data['SatuSehatCode']),
    ]);
}

// ---------- Metadata ----------
function carePlanResumeRenderMetadata(array $data): void
{
    carePlanResumeRenderSection('Metadata');
    carePlanResumeRenderRows([
        'Dibuat' => carePlanResumeEscape(carePlanResumeFormatDate($data['createAt']) . ' oleh ' . carePlanResumeFormatUser($data['createByName'], $data['createBy'])),
        'Diubah' => carePlanResumeEscape(carePlanResumeFormatDate($data['updateAt']) . ' oleh ' . carePlanResumeFormatUser($data['updateByName'], $data['updateBy'])),
    ]);
}
