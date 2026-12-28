<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur rekam medis Clinical Impression (tabel `clinical_impression`
 * dan `clinical_impression_investigation`): daftar pilihan, format tampilan, akses data, filter, validasi,
 * dan integrasi resource ClinicalImpression SATUSEHAT.
 * Keputusan K1–K13 tercatat di `.agent/Prompt/ClinicalImpressionResume.md`.
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// ====================================================================
// DAFTAR PILIHAN
// ====================================================================

// ---------- Status clinical impression (nilai simpan => label); entered-in-error hanya pada edit ----------
function clinicalImpressionResumeStatuses(bool $includeError = true): array
{
    $statuses = [
        'completed'   => 'Selesai (completed)',
        'in-progress' => 'Berlangsung (in-progress)',
    ];
    if ($includeError) {
        $statuses['entered-in-error'] = 'Salah Input (entered-in-error)';
    }
    return $statuses;
}

// ---------- Status default saat tambah (K9) ----------
function clinicalImpressionResumeDefaultStatus(): string
{
    return 'completed';
}

// ---------- Daftar tetap prognosis dari pengguna (K3): code => [pilihan, display, system] ----------
function clinicalImpressionResumePrognoses(): array
{
    return [
        '170968001' => ['Baik', 'Prognosis good', 'http://snomed.info/sct'],
        '65872000'  => ['Cenderung Baik', 'Fair prognosis', 'http://snomed.info/sct'],
        '67334001'  => ['Cenderung Tidak Baik', 'Guarded prognosis', 'http://snomed.info/sct'],
        '170969009' => ['Tidak Baik', 'Prognosis bad', 'http://snomed.info/sct'],
    ];
}

// ---------- Tipe resource investigasi (enum kolom resource_type) ----------
function clinicalImpressionResumeInvestigationTypes(): array
{
    return [
        'Observation'        => 'Observation (Pemeriksaan)',
        'Condition'          => 'Condition (Diagnosis)',
        'Procedure'          => 'Procedure (Tindakan)',
        'AllergyIntolerance' => 'AllergyIntolerance (Alergi)',
        'DiagnosticReport'   => 'DiagnosticReport (input manual)',
    ];
}

// ---------- Tipe yang dikirim sebagai investigation.item (K1, K2) ----------
function clinicalImpressionResumeInvestigationItemTypes(): array
{
    return ['Observation', 'DiagnosticReport'];
}

// ---------- Tujuan kunjungan (sama dengan fitur Kunjungan) ----------
function clinicalImpressionResumeDestinations(): array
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

// ---------- System default kategori ----------
function clinicalImpressionResumeDefaultSystem(): string
{
    return 'http://snomed.info/sct';
}

// ---------- Batas waktu terlama yang diterima SATUSEHAT ----------
function clinicalImpressionResumeMinimumDate(): string
{
    return '2014-06-03 00:00:00';
}

// ====================================================================
// HELPER UMUM (ESCAPE, AKSES, JSON, INPUT, CSRF)
// ====================================================================

function clinicalImpressionResumeEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function clinicalImpressionResumeHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function clinicalImpressionResumeAccountId(): ?int
{
    global $SessionIdAkses;
    return !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;
}

function clinicalImpressionResumeJson(array $payload, int $httpCode = 200): void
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

function clinicalImpressionResumeInput(string $key, ?array $source = null): string
{
    $source = $source ?? $_POST;
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// ---------- ID positif dari array sumber (0 bila tidak valid) ----------
function clinicalImpressionResumePostId(string $key, ?array $source = null): int
{
    $source = $source ?? $_POST;
    $id = filter_var($source[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

function clinicalImpressionResumeCsrfToken(): string
{
    if (empty($_SESSION['csrf_clinical_impression_resume'])) {
        $_SESSION['csrf_clinical_impression_resume'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_clinical_impression_resume'];
}

function clinicalImpressionResumeRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_clinical_impression_resume'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        clinicalImpressionResumeJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ====================================================================
// FORMAT TAMPILAN DAN WAKTU
// ====================================================================

// ---------- Memotong teks maksimal 20 karakter, teks lengkap pada atribut title ----------
function clinicalImpressionResumeTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    $short = mb_strlen($text, 'UTF-8') <= $limit ? $text : mb_substr($text, 0, $limit, 'UTF-8') . '...';
    return '<span title="' . clinicalImpressionResumeEscape($text) . '">' . clinicalImpressionResumeEscape($short) . '</span>';
}

// ---------- Teks aman HTML, '-' bila kosong ----------
function clinicalImpressionResumeText($value): string
{
    $text = trim((string) ($value ?? ''));
    return clinicalImpressionResumeEscape($text !== '' ? $text : '-');
}

function clinicalImpressionResumeDestinationLabel($code): string
{
    $code = (string) ($code ?? '');
    return $code === '' ? '-' : (clinicalImpressionResumeDestinations()[$code] ?? $code);
}

function clinicalImpressionResumeGenderLabel($gender): string
{
    return ['Male' => 'Laki-laki', 'Female' => 'Perempuan'][(string) $gender] ?? '-';
}

// ---------- NIK disensor 3 digit terakhir ----------
function clinicalImpressionResumeMaskNik($nik): string
{
    $nik = trim((string) ($nik ?? ''));
    if ($nik === '') {
        return '-';
    }
    $visible = max(0, strlen($nik) - 3);
    return substr($nik, 0, $visible) . str_repeat('*', strlen($nik) - $visible);
}

// ---------- Badge status clinical impression ----------
function clinicalImpressionResumeStatusBadge($status): string
{
    $badges = [
        'completed'        => ['success', 'Selesai'],
        'in-progress'      => ['primary', 'Berlangsung'],
        'entered-in-error' => ['danger', 'Salah Input'],
    ];
    [$color, $label] = $badges[(string) $status] ?? ['light', (string) $status];
    return '<span class="badge text-bg-' . $color . '" title="' . clinicalImpressionResumeEscape($status) . '">' . clinicalImpressionResumeEscape($label) . '</span>';
}

// ---------- Label prognosis dari Code tersimpan ----------
function clinicalImpressionResumePrognosisLabel($code): string
{
    $code = trim((string) ($code ?? ''));
    if ($code === '') {
        return '-';
    }
    return clinicalImpressionResumePrognoses()[$code][0] ?? $code;
}

// ---------- Zona waktu pengguna ----------
function clinicalImpressionResumeUserTimezone(): DateTimeZone
{
    $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        return new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        return new DateTimeZone('UTC');
    }
}

// ---------- Waktu UTC tersimpan pada zona waktu pengguna ----------
function clinicalImpressionResumeFormatDate($value, string $format = 'd/m/Y H:i T'): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone(clinicalImpressionResumeUserTimezone())->format($format) : '-';
}

// ---------- Tanggal tanpa jam (tanggal lahir) ----------
function clinicalImpressionResumeFormatDay($value): string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($value ?? ''));
    return $date ? $date->format('d/m/Y') : '-';
}

// ---------- Label kunjungan: tanggal (tujuan) ----------
function clinicalImpressionResumeEncounterLabel($registrationUtc, $destination): string
{
    return clinicalImpressionResumeFormatDate($registrationUtc) . ' (' . clinicalImpressionResumeDestinationLabel($destination) . ')';
}

function clinicalImpressionResumeFormatUser($name, $userId): string
{
    $name = trim((string) ($name ?? ''));
    if ($name !== '') {
        return $name;
    }
    return !empty($userId) ? 'Account #' . (int) $userId : '-';
}

// ---------- ID SATUSEHAT berwarna hijau, '-' bila kosong ----------
function clinicalImpressionResumeSatusehatId($value): string
{
    $value = trim((string) ($value ?? ''));
    return $value !== '' ? '<span class="text-success">' . clinicalImpressionResumeEscape($value) . '</span>' : '-';
}

// ====================================================================
// AKSES DATA
// ====================================================================

// ---------- JOIN standar: pasien, kunjungan, tenaga medis (boleh kosong), dan referensi ----------
function clinicalImpressionResumeJoinSql(): string
{
    return ' FROM clinical_impression c
             INNER JOIN patient p ON p.patientId = c.patientId
             INNER JOIN encounter e ON e.encounterId = c.encounterId
             LEFT JOIN medical_personel m ON m.medicalPersonelId = c.medicalPersonelId
             LEFT JOIN clinical_impression_reference r ON r.id_clinical_impression_reference = c.id_clinical_impression_reference';
}

// ---------- SELECT lengkap satu clinical impression ----------
// Nama tenaga medis memakai salinan `medicalPersonelName` bila data tenaga medis sudah tidak ada.
function clinicalImpressionResumeSelectSql(): string
{
    return 'SELECT c.*,
                p.noMedicalRecord, p.satuSehatCode AS patientIhs, p.nik AS patientNik, p.name AS patientName,
                p.gender AS patientGender, p.birthDate AS patientBirthDate,
                e.EncounterCode, e.satuSehatCode AS encounterIhs, e.registrationDatetime, e.destination, e.status AS encounterStatus,
                pc.polyclinicName,
                COALESCE(m.name, c.medicalPersonelName) AS personelName, m.nik AS personelNik, m.id_practitioner,
                m.medicalPersonelCategory, m.status AS personelStatus,
                r.id_clinical_impression_reference AS referenceId, r.clinical_impression_name AS referenceName,
                creator.name AS createByName, updater.name AS updateByName'
        . clinicalImpressionResumeJoinSql() . '
             LEFT JOIN polyclinic pc ON pc.polyclinicId = e.polyclinicId
             LEFT JOIN account creator ON creator.accountId = c.CreateBy
             LEFT JOIN account updater ON updater.accountId = c.UpdateBy';
}

function clinicalImpressionResumeGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(clinicalImpressionResumeSelectSql() . ' WHERE c.id_clinical_impression = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Daftar investigasi milik clinical impression (urutan input) ----------
function clinicalImpressionResumeInvestigations(int $id): array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT id_clinical_impression_investigation, keterangan, resource_type, resource_id
         FROM clinical_impression_investigation
         WHERE id_clinical_impression = :id
         ORDER BY id_clinical_impression_investigation ASC'
    );
    $stmt->execute([':id' => $id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------- Mengambil data untuk fragmen HTML (beserta investigasi), berhenti bila tidak valid ----------
function clinicalImpressionResumeLoadForFragment(string $feature): array
{
    if (!clinicalImpressionResumeHasAccess($feature)) {
        http_response_code(403);
        echo '<div class="alert alert-danger mb-0"><small>Sesi berakhir atau akses ditolak.</small></div>';
        exit;
    }
    $id = clinicalImpressionResumePostId('id_clinical_impression');
    $record = null;
    if ($id > 0) {
        try {
            $record = clinicalImpressionResumeGetRecord($id);
            if ($record) {
                $record['investigations'] = clinicalImpressionResumeInvestigations($id);
            }
        } catch (Throwable $exception) {
            error_log('[Clinical Impression Resume fragment] ' . $exception->getMessage());
            $record = null;
        }
    }
    if (!$record) {
        http_response_code(404);
        echo '<div class="alert alert-danger mb-0"><small>Data clinical impression tidak ditemukan.</small></div>';
        exit;
    }
    return $record;
}

// ---------- Daftar kunjungan milik pasien (terbaru lebih dulu) ----------
function clinicalImpressionResumePatientEncounters(int $patientId): array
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

// ---------- Referensi clinical impression berdasarkan ID ----------
function clinicalImpressionResumeReference(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT * FROM clinical_impression_reference WHERE id_clinical_impression_reference = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Tenaga medis berdasarkan ID ----------
function clinicalImpressionResumePersonel(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT medicalPersonelId, name, nik, id_practitioner, medicalPersonelCategory, status FROM medical_personel WHERE medicalPersonelId = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ====================================================================
// SUMBER INVESTIGASI (K4: hanya data yang sudah punya ID SATUSEHAT)
// ====================================================================

// ---------- SQL sumber per tipe: kolom `resourceId`, `label`, dan `sortAt` (UTC), dibatasi pasien + kunjungan ----------
// Mengembalikan null untuk tipe tanpa tabel sumber (DiagnosticReport, input manual).
function clinicalImpressionResumeInvestigationSourceSql(string $type): ?string
{
    $sources = [
        'Observation' => "SELECT o.satuSehatCode AS resourceId,
                                 COALESCE(r.observationName, 'Pemeriksaan') AS label,
                                 o.observationAt AS sortAt
                          FROM observation_result o
                          LEFT JOIN observation_reference r ON r.observationReferenceId = o.observationReferenceId
                          WHERE o.patientId = :patientId AND o.encounterId = :encounterId AND COALESCE(o.satuSehatCode, '') <> ''",
        'Condition' => "SELECT d.idCondition AS resourceId,
                               CONCAT(d.category, ' - ', COALESCE(d.icdCode, ''), ' ', COALESCE(d.icdDescription, '')) AS label,
                               d.createAt AS sortAt
                        FROM diagnosis d
                        WHERE d.patientId = :patientId AND d.encounterId = :encounterId AND COALESCE(d.idCondition, '') <> ''",
        'Procedure' => "SELECT pe.satusehatCode AS resourceId,
                               COALESCE(pr.procedureName, 'Tindakan') AS label,
                               pe.procedureStart AS sortAt
                        FROM procedure_encounter pe
                        LEFT JOIN procedure_reference pr ON pr.procedureReferenceId = pe.procedureReferenceId
                        WHERE pe.patientId = :patientId AND pe.encounterId = :encounterId AND COALESCE(pe.satusehatCode, '') <> ''",
        'AllergyIntolerance' => "SELECT a.satuSehatCode AS resourceId,
                                        CONCAT(a.allergenCategory, ' - ', a.allergenName) AS label,
                                        a.createAt AS sortAt
                                 FROM allergy a
                                 WHERE a.patientId = :patientId AND a.encounterId = :encounterId AND COALESCE(a.satuSehatCode, '') <> ''",
    ];
    return $sources[$type] ?? null;
}

// ---------- Label data sumber untuk tampilan; Observation dan Procedure diberi waktu pada zona waktu pengguna ----------
function clinicalImpressionResumeInvestigationSourceLabel(string $type, array $row): string
{
    $label = trim((string) ($row['label'] ?? ''));
    if (in_array($type, ['Observation', 'Procedure'], true) && !empty($row['sortAt'])) {
        $label .= ' - ' . clinicalImpressionResumeFormatDate($row['sortAt']);
    }
    return $label;
}

// ---------- Data sumber yang memiliki ID SATUSEHAT tertentu pada pasien + kunjungan; null bila tidak ada ----------
function clinicalImpressionResumeInvestigationSource(string $type, string $resourceId, int $patientId, int $encounterId): ?array
{
    global $Conn;
    $sql = clinicalImpressionResumeInvestigationSourceSql($type);
    if ($sql === null) {
        return null;
    }
    $stmt = $Conn->prepare('SELECT * FROM (' . $sql . ') s WHERE s.resourceId = :resourceId LIMIT 1');
    $stmt->execute([':patientId' => $patientId, ':encounterId' => $encounterId, ':resourceId' => $resourceId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Melengkapi label setiap investigasi dari data sumber (kosong bila tidak ditemukan / DiagnosticReport) ----------
function clinicalImpressionResumeInvestigationLabels(array $investigations, int $patientId, int $encounterId): array
{
    foreach ($investigations as $index => $investigation) {
        $source = clinicalImpressionResumeInvestigationSource((string) $investigation['resource_type'], (string) $investigation['resource_id'], $patientId, $encounterId);
        $investigations[$index]['label'] = $source ? clinicalImpressionResumeInvestigationSourceLabel((string) $investigation['resource_type'], $source) : '';
        $investigations[$index]['found'] = $source !== null;
    }
    return $investigations;
}

// ====================================================================
// FILTER DAN URUTAN TABEL
// ====================================================================

function clinicalImpressionResumeBuildFilter(array $source): array
{
    $where  = [];
    $params = [];

    $keyword = mb_substr(clinicalImpressionResumeInput('keyword', $source), 0, 255, 'UTF-8');
    if ($keyword !== '') {
        $searchColumns = [
            'noMedicalRecord'          => 'p.noMedicalRecord',
            'patientName'              => 'p.name',
            'personelName'             => 'COALESCE(m.name, c.medicalPersonelName)',
            'clinical_impression_name' => 'c.clinical_impression_name',
            'SatuSehatCode'            => 'c.SatuSehatCode',
            'ClinicalImpressionCode'   => 'c.ClinicalImpressionCode',
        ];
        $basis = clinicalImpressionResumeInput('keyword_by', $source);
        $columns = isset($searchColumns[$basis]) ? [$searchColumns[$basis]] : array_values($searchColumns);
        $like = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $parts = [];
        foreach ($columns as $index => $column) {
            $parts[] = 'LOWER(COALESCE(' . $column . ", '')) LIKE :keyword" . $index;
            $params[':keyword' . $index] = $like;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }

    $status = clinicalImpressionResumeInput('status', $source);
    if (isset(clinicalImpressionResumeStatuses()[$status])) {
        $where[] = 'c.status = :status';
        $params[':status'] = $status;
    }

    $sent = clinicalImpressionResumeInput('satusehat_status', $source);
    if ($sent === 'sent') {
        $where[] = "COALESCE(c.SatuSehatCode, '') <> ''";
    } elseif ($sent === 'unsent') {
        $where[] = "COALESCE(c.SatuSehatCode, '') = ''";
    }

    // Rentang tanggal kunjungan (tanggal lokal pengguna, dibandingkan dalam UTC)
    $timezone = clinicalImpressionResumeUserTimezone();
    $utc = new DateTimeZone('UTC');
    $from = DateTimeImmutable::createFromFormat('!Y-m-d', clinicalImpressionResumeInput('date_from', $source), $timezone);
    if ($from) {
        $where[] = 'e.registrationDatetime >= :dateFrom';
        $params[':dateFrom'] = $from->setTimezone($utc)->format('Y-m-d H:i:s');
    }
    $to = DateTimeImmutable::createFromFormat('!Y-m-d', clinicalImpressionResumeInput('date_to', $source), $timezone);
    if ($to) {
        $where[] = 'e.registrationDatetime < :dateTo';
        $params[':dateTo'] = $to->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
    }
    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

// ---------- Urutan data (default id_clinical_impression terbaru) ----------
function clinicalImpressionResumeBuildOrder(array $source): string
{
    $columns = [
        'noMedicalRecord'          => 'p.noMedicalRecord',
        'patientName'              => 'p.name',
        'registrationDatetime'     => 'e.registrationDatetime',
        'personelName'             => 'personelSort',
        'clinical_impression_name' => 'c.clinical_impression_name',
        'SatuSehatCode'            => 'c.SatuSehatCode',
        'status'                   => 'c.status',
    ];
    $orderBy   = $columns[clinicalImpressionResumeInput('OrderBy', $source)] ?? 'c.id_clinical_impression';
    if ($orderBy === 'personelSort') {
        $orderBy = 'COALESCE(m.name, c.medicalPersonelName)';
    }
    $direction = strtoupper(clinicalImpressionResumeInput('ShortBy', $source)) === 'ASC' ? 'ASC' : 'DESC';
    return ' ORDER BY ' . $orderBy . ' ' . $direction . ', c.id_clinical_impression DESC';
}

// ====================================================================
// VALIDASI DATA CLINICAL IMPRESSION (TAMBAH DAN EDIT)
// ====================================================================

// ---------- Teks bersih: tolak karakter kontrol, rapikan spasi (baris baru dipertahankan bila $multiline) ----------
function clinicalImpressionResumeClean(string $value, string $label, bool $multiline = false): string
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

// ---------- Teks dengan panjang maksimal; string kosong bila tidak diisi (kolom NOT NULL, K5) ----------
function clinicalImpressionResumeText255(string $value, string $label, int $max = 255, bool $multiline = false): string
{
    $value = clinicalImpressionResumeClean($value, $label, $multiline);
    if (mb_strlen($value, 'UTF-8') > $max) {
        throw new InvalidArgumentException($label . ' must not exceed ' . number_format($max, 0, ',', '.') . ' characters.');
    }
    return $value;
}

// ---------- URL http(s) ----------
function clinicalImpressionResumeIsUrl(string $value): bool
{
    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
    return filter_var($value, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['http', 'https'], true);
}

// ---------- Waktu assesment (tanggal + jam lokal pengguna) menjadi UTC (K7) ----------
function clinicalImpressionResumeAssessmentUtc(string $date, string $time, string $registrationUtc): string
{
    if ($date === '' || $time === '') {
        throw new InvalidArgumentException('Assessment date and time are required.');
    }
    $local = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . substr($time, 0, 5), clinicalImpressionResumeUserTimezone());
    $errors = DateTimeImmutable::getLastErrors();
    if (!$local || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
        throw new InvalidArgumentException('Assessment date or time is invalid.');
    }
    $utc = $local->setTimezone(new DateTimeZone('UTC'));
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    if ($utc > $now) {
        throw new InvalidArgumentException('Assessment time cannot be in the future.');
    }
    if ($utc->format('Y-m-d H:i:s') < clinicalImpressionResumeMinimumDate()) {
        throw new InvalidArgumentException('Assessment time cannot be earlier than 3 June 2014.');
    }
    $registration = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $registrationUtc, new DateTimeZone('UTC'));
    // Dibandingkan per menit karena jam assesment diisi tanpa detik
    if ($registration && $utc->format('Y-m-d H:i') < $registration->format('Y-m-d H:i')) {
        throw new InvalidArgumentException('Assessment time cannot be earlier than the visit registration time ('
            . clinicalImpressionResumeFormatDate($registrationUtc) . ').');
    }
    return $utc->format('Y-m-d H:i:s');
}

// ---------- Baris investigasi dari form: array inv_type[], inv_resource_id[], inv_keterangan[] ----------
function clinicalImpressionResumeValidateInvestigations(int $patientId, int $encounterId): array
{
    $types = $_POST['inv_type'] ?? [];
    $resources = $_POST['inv_resource_id'] ?? [];
    $notes = $_POST['inv_keterangan'] ?? [];
    if (!is_array($types) || !is_array($resources) || !is_array($notes)) {
        throw new InvalidArgumentException('Investigation data is invalid.');
    }
    if (count($types) > 50) {
        throw new InvalidArgumentException('A clinical impression can have at most 50 investigations.');
    }
    $allowed = clinicalImpressionResumeInvestigationTypes();
    $rows = [];
    $seen = [];
    foreach (array_values($types) as $index => $type) {
        $number = $index + 1;
        $type = is_string($type) ? trim($type) : '';
        $resourceId = is_string($resources[$index] ?? null) ? trim($resources[$index]) : '';
        $note = is_string($notes[$index] ?? null) ? $notes[$index] : '';
        // Baris yang seluruhnya kosong diabaikan
        if ($type === '' && $resourceId === '' && trim($note) === '') {
            continue;
        }
        if (!isset($allowed[$type])) {
            throw new InvalidArgumentException('Investigation #' . $number . ': select a resource type.');
        }
        if ($resourceId === '') {
            throw new InvalidArgumentException('Investigation #' . $number . ' (' . $type . '): select or enter the resource.');
        }
        if (!preg_match('/^[A-Za-z0-9\-.]{1,255}$/', $resourceId)) {
            throw new InvalidArgumentException('Investigation #' . $number . ' (' . $type . '): the resource ID may only contain letters, numbers, dots, and hyphens.');
        }
        $note = clinicalImpressionResumeText255($note, 'Investigation #' . $number . ' description', 1000);
        if ($note === '') {
            throw new InvalidArgumentException('Investigation #' . $number . ' (' . $type . '): the description is required.');
        }
        if ($type !== 'DiagnosticReport' && !clinicalImpressionResumeInvestigationSource($type, $resourceId, $patientId, $encounterId)) {
            throw new InvalidArgumentException('Investigation #' . $number . ' (' . $type . '): the resource was not found for this patient and visit, or it has no SATUSEHAT ID yet.');
        }
        $key = $type . '/' . $resourceId;
        if (isset($seen[$key])) {
            throw new InvalidArgumentException('Investigation #' . $number . ': ' . $key . ' is already listed.');
        }
        $seen[$key] = true;
        $rows[] = ['resource_type' => $type, 'resource_id' => $resourceId, 'keterangan' => $note];
    }
    return $rows;
}

// ---------- Validasi lengkap; mengembalikan data siap simpan (beserta `investigations`) ----------
// $existing berisi data tersimpan saat edit (pasien dan kunjungan diambil dari sana, K11).
// Melempar InvalidArgumentException dengan pesan yang aman ditampilkan.
function clinicalImpressionResumeValidate(?array $existing, bool $sendSatusehat): array
{
    global $Conn;
    $data = [];
    $excludeId = $existing ? (int) $existing['id_clinical_impression'] : 0;

    // ---------- Pasien dan kunjungan (tetap saat edit, K11) ----------
    if ($existing) {
        $data['patientId'] = (int) $existing['patientId'];
        $data['encounterId'] = (int) $existing['encounterId'];
    } else {
        $data['patientId'] = clinicalImpressionResumePostId('patientId');
        if ($data['patientId'] < 1) {
            throw new InvalidArgumentException('Patient is required.');
        }
        $data['encounterId'] = clinicalImpressionResumePostId('encounterId');
        if ($data['encounterId'] < 1) {
            throw new InvalidArgumentException('Visit is required.');
        }
    }
    $encounterStmt = $Conn->prepare('SELECT registrationDatetime FROM encounter WHERE encounterId = :encounterId AND patientId = :patientId LIMIT 1');
    $encounterStmt->execute([':encounterId' => $data['encounterId'], ':patientId' => $data['patientId']]);
    $registration = $encounterStmt->fetchColumn();
    if ($registration === false) {
        throw new InvalidArgumentException('The selected visit does not belong to the selected patient.');
    }

    // ---------- Tenaga kesehatan (yang berstatus dihapus ditolak, kecuali nilai lama saat edit) ----------
    $personelId = clinicalImpressionResumePostId('medicalPersonelId');
    if ($personelId < 1) {
        throw new InvalidArgumentException('Health worker is required.');
    }
    $personel = clinicalImpressionResumePersonel($personelId);
    $keepsPersonel = $existing && (int) ($existing['medicalPersonelId'] ?? 0) === $personelId;
    if (!$personel || (!$keepsPersonel && (int) ($personel['status'] ?? 1) === 0)) {
        throw new InvalidArgumentException('The selected health worker was not found or has been deleted.');
    }
    $data['medicalPersonelId'] = $personelId;
    $data['medicalPersonelName'] = mb_substr((string) $personel['name'], 0, 255, 'UTF-8');

    // ---------- Referensi (opsional, K5) ----------
    $referenceId = clinicalImpressionResumePostId('id_clinical_impression_reference');
    $data['id_clinical_impression_reference'] = null;
    if ($referenceId > 0) {
        if (!clinicalImpressionResumeReference($referenceId)) {
            throw new InvalidArgumentException('The selected clinical impression reference was not found.');
        }
        $data['id_clinical_impression_reference'] = $referenceId;
    }

    // ---------- Kategori: opsional saat simpan (K5), tetap dapat diubah walau berbeda dengan referensi ----------
    $data['clinical_impression_name'] = clinicalImpressionResumeText255(clinicalImpressionResumeInput('clinical_impression_name'), 'Category name');
    $data['clinical_impression_code'] = clinicalImpressionResumeText255(clinicalImpressionResumeInput('clinical_impression_code'), 'Category code');
    if ($data['clinical_impression_code'] !== '' && !preg_match('/^[A-Za-z0-9.\-]+$/', $data['clinical_impression_code'])) {
        throw new InvalidArgumentException('Category code may only contain letters, digits, dots, and hyphens.');
    }
    $data['clinical_impression_display'] = clinicalImpressionResumeText255(clinicalImpressionResumeInput('clinical_impression_display'), 'Category display');
    $data['clinical_impression_system'] = clinicalImpressionResumeText255(clinicalImpressionResumeInput('clinical_impression_system'), 'Category system');
    if ($data['clinical_impression_system'] !== '' && !clinicalImpressionResumeIsUrl($data['clinical_impression_system'])) {
        throw new InvalidArgumentException('Category system must be a valid http:// or https:// URL.');
    }

    // ---------- Duplikat (K6): pasien + kunjungan + nakes + referensi; tanpa referensi memakai Code kategori ----------
    $duplicateColumn = null;
    if ($data['id_clinical_impression_reference'] !== null) {
        $duplicateColumn = ['id_clinical_impression_reference', $data['id_clinical_impression_reference'], 'reference'];
    } elseif ($data['clinical_impression_code'] !== '') {
        $duplicateColumn = ['clinical_impression_code', $data['clinical_impression_code'], 'category code "' . $data['clinical_impression_code'] . '"'];
    }
    if ($duplicateColumn !== null) {
        $duplicate = $Conn->prepare(
            'SELECT ClinicalImpressionCode FROM clinical_impression
             WHERE patientId = :patientId AND encounterId = :encounterId AND medicalPersonelId = :personelId
               AND ' . $duplicateColumn[0] . ' = :value AND id_clinical_impression <> :id LIMIT 1'
        );
        $duplicate->execute([
            ':patientId'  => $data['patientId'],
            ':encounterId' => $data['encounterId'],
            ':personelId' => $personelId,
            ':value'      => $duplicateColumn[1],
            ':id'         => $excludeId,
        ]);
        if ($duplicate->fetchColumn() !== false) {
            throw new InvalidArgumentException('This patient, visit, and health worker already have a clinical impression with the same ' . $duplicateColumn[2] . '.');
        }
    }

    // ---------- Prognosis (K3): salah satu dari daftar tetap; display dan system diambil dari daftar ----------
    $prognosisCode = clinicalImpressionResumeInput('prognosis_code');
    $data['prognosis_code'] = '';
    $data['prognosis_display'] = '';
    $data['prognosis_system'] = '';
    if ($prognosisCode !== '') {
        $prognosis = clinicalImpressionResumePrognoses()[$prognosisCode] ?? null;
        if ($prognosis === null) {
            throw new InvalidArgumentException('The selected prognosis is invalid.');
        }
        $data['prognosis_code'] = $prognosisCode;
        $data['prognosis_display'] = $prognosis[1];
        $data['prognosis_system'] = $prognosis[2];
    }

    // ---------- Waktu assesment (K7) ----------
    $data['DatetimeAssesment'] = clinicalImpressionResumeAssessmentUtc(
        clinicalImpressionResumeInput('assessment_date'),
        clinicalImpressionResumeInput('assessment_time'),
        (string) $registration
    );

    // ---------- Status (entered-in-error hanya pada edit) ----------
    $status = clinicalImpressionResumeInput('status');
    if (!isset(clinicalImpressionResumeStatuses($existing !== null)[$status])) {
        throw new InvalidArgumentException('Clinical impression status is invalid.');
    }
    $data['status'] = $status;

    // ---------- Summary (wajib, baris baru dipertahankan) ----------
    $data['summary'] = clinicalImpressionResumeText255(clinicalImpressionResumeInput('summary'), 'Summary', 5000, true);
    if ($data['summary'] === '') {
        throw new InvalidArgumentException('Summary is required.');
    }

    // ---------- ID Clinical Impression manual (dikosongkan bila dikirim ke SATUSEHAT) ----------
    $code = $sendSatusehat ? '' : clinicalImpressionResumeInput('SatuSehatCode');
    if ($code !== '') {
        if (!preg_match('/^[A-Za-z0-9\-]{1,255}$/', $code)) {
            throw new InvalidArgumentException('Clinical impression ID may only contain letters, numbers, and hyphens.');
        }
        $used = $Conn->prepare('SELECT 1 FROM clinical_impression WHERE SatuSehatCode = :code AND id_clinical_impression <> :id LIMIT 1');
        $used->execute([':code' => $code, ':id' => $excludeId]);
        if ($used->fetchColumn()) {
            throw new InvalidArgumentException('Clinical impression ID "' . $code . '" is already used by another record.');
        }
    }
    $data['SatuSehatCode'] = $code;

    // ---------- Investigasi ----------
    $data['investigations'] = clinicalImpressionResumeValidateInvestigations($data['patientId'], $data['encounterId']);
    return $data;
}

// ---------- Kode lokal clinical impression: UUID v4 acak, diperiksa unik ----------
function clinicalImpressionResumeGenerateCode(): string
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT 1 FROM clinical_impression WHERE ClinicalImpressionCode = :code LIMIT 1');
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
    throw new RuntimeException('Unable to generate a unique clinical impression code.');
}

// ---------- Kunci bernama (GET_LOCK) agar dua penyimpanan bersamaan tidak sama-sama lolos cek duplikat ----------
function clinicalImpressionResumeAcquireLock(string $name, int $timeout = 5): bool
{
    global $Conn;
    try {
        return (int) $Conn->query('SELECT GET_LOCK(' . $Conn->quote($name) . ', ' . $timeout . ')')->fetchColumn() === 1;
    } catch (Throwable $exception) {
        error_log('[Clinical Impression Resume lock] ' . $exception->getMessage());
        return false;
    }
}

function clinicalImpressionResumeReleaseLock(string $name): void
{
    global $Conn;
    try {
        $Conn->query('SELECT RELEASE_LOCK(' . $Conn->quote($name) . ')');
    } catch (Throwable $exception) {
        error_log('[Clinical Impression Resume unlock] ' . $exception->getMessage());
    }
}

// ---------- Kolom yang ditulis saat insert/update ----------
function clinicalImpressionResumeWritableColumns(): array
{
    return [
        'patientId', 'encounterId', 'medicalPersonelId', 'medicalPersonelName', 'id_clinical_impression_reference',
        'clinical_impression_name', 'clinical_impression_code', 'clinical_impression_display', 'clinical_impression_system',
        'prognosis_code', 'prognosis_display', 'prognosis_system', 'DatetimeAssesment', 'summary', 'status', 'SatuSehatCode',
    ];
}

function clinicalImpressionResumeWritableParameters(array $data): array
{
    $parameters = [];
    foreach (clinicalImpressionResumeWritableColumns() as $column) {
        $parameters[':' . $column] = $data[$column] ?? null;
    }
    return $parameters;
}

// ---------- Ganti seluruh baris investigasi milik clinical impression ----------
function clinicalImpressionResumeSaveInvestigations(int $id, array $rows): void
{
    global $Conn;
    $Conn->prepare('DELETE FROM clinical_impression_investigation WHERE id_clinical_impression = :id')->execute([':id' => $id]);
    $insert = $Conn->prepare(
        'INSERT INTO clinical_impression_investigation (id_clinical_impression, keterangan, resource_type, resource_id)
         VALUES (:id, :keterangan, :type, :resourceId)'
    );
    foreach ($rows as $row) {
        $insert->execute([
            ':id'         => $id,
            ':keterangan' => $row['keterangan'],
            ':type'       => $row['resource_type'],
            ':resourceId' => $row['resource_id'],
        ]);
    }
}

// ====================================================================
// SATUSEHAT: RESOURCE CLINICALIMPRESSION
// ====================================================================

// ---------- Organization ID dari kredensial SATUSEHAT aktif (tanpa membuat token) ----------
function clinicalImpressionResumeActiveOrganizationId(): string
{
    global $Conn;
    try {
        return trim((string) $Conn->query('SELECT organizationId FROM satusehat WHERE status = 1 LIMIT 1')->fetchColumn());
    } catch (Throwable $exception) {
        error_log('[Clinical Impression Resume organization] ' . $exception->getMessage());
        return '';
    }
}

// ---------- Daftar kekurangan data sebelum dikirim ke SATUSEHAT (kosong = siap; bagian L rencana) ----------
// $record harus memuat `investigations`.
function clinicalImpressionResumeMissing(array $record): array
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
        $missing[] = 'The health worker has no SATUSEHAT practitioner ID (or the health worker record no longer exists).';
    }
    if ($empty($record['prognosis_code'] ?? null)) {
        $missing[] = 'Prognosis is required by SATUSEHAT. Select a prognosis.';
    }
    // investigation.code wajib di SATUSEHAT; hanya Observation/DiagnosticReport yang boleh menjadi investigation.item (K2)
    $itemTypes = clinicalImpressionResumeInvestigationItemTypes();
    $hasItem = false;
    foreach (($record['investigations'] ?? []) as $investigation) {
        if (in_array($investigation['resource_type'] ?? '', $itemTypes, true)) {
            $hasItem = true;
            break;
        }
    }
    if (!$hasItem) {
        $missing[] = 'SATUSEHAT requires at least one investigation. Add an Observation or DiagnosticReport investigation; Condition, Procedure, and AllergyIntolerance are sent outside the investigation element.';
    }
    // Kategori boleh kosong semua (code tidak dikirim), tetapi bila diisi harus lengkap (K5)
    $category = [
        'clinical_impression_code'    => 'code',
        'clinical_impression_display' => 'display',
        'clinical_impression_system'  => 'system',
    ];
    $emptyCategory = [];
    foreach ($category as $column => $label) {
        if ($empty($record[$column] ?? null)) {
            $emptyCategory[] = $label;
        }
    }
    if ($emptyCategory && count($emptyCategory) < count($category)) {
        $missing[] = 'The clinical impression category is incomplete (' . implode(', ', $emptyCategory) . ' is empty). Fill in code, display, and system, or leave all three empty.';
    }
    if (($record['status'] ?? '') === 'entered-in-error' && $empty($record['SatuSehatCode'] ?? null)) {
        $missing[] = 'Records marked entered-in-error that were never sent do not need to be sent to SATUSEHAT.';
    }
    if (clinicalImpressionResumeActiveOrganizationId() === '') {
        $missing[] = 'There is no active SATUSEHAT credential with an Organization ID.';
    }
    return $missing;
}

// ---------- Waktu UTC tersimpan menjadi dateTime FHIR UTC ----------
function clinicalImpressionResumeFhirDateTime($utc): string
{
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) ($utc ?? ''), new DateTimeZone('UTC'));
    return $date ? $date->format('Y-m-d\TH:i:sP') : '';
}

// ---------- Kode ICD-10 diagnosis untuk finding.itemCodeableConcept (hanya diagnosis ICD10, K1) ----------
function clinicalImpressionResumeConditionCoding(string $conditionId, int $patientId, int $encounterId): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(
        "SELECT icdCode, icdDescription FROM diagnosis
         WHERE idCondition = :id AND patientId = :patientId AND encounterId = :encounterId AND icdVersion = 'ICD10'
         LIMIT 1"
    );
    $stmt->execute([':id' => $conditionId, ':patientId' => $patientId, ':encounterId' => $encounterId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || trim((string) $row['icdCode']) === '') {
        return null;
    }
    return [
        'system'  => 'http://hl7.org/fhir/sid/icd-10',
        'code'    => (string) $row['icdCode'],
        'display' => (string) $row['icdDescription'],
    ];
}

// ---------- Menyusun resource ClinicalImpression dari data tersimpan (bagian J rencana) ----------
// $record harus memuat `investigations`.
function clinicalImpressionResumeResource(array $record, string $organizationId): array
{
    $resource = [
        'resourceType' => 'ClinicalImpression',
        'identifier'   => [[
            'system' => 'http://sys-ids.kemkes.go.id/clinicalimpression/' . $organizationId,
            'use'    => 'official',
            'value'  => (string) $record['ClinicalImpressionCode'],
        ]],
        'status'       => (string) $record['status'],
    ];
    // Kategori hanya dikirim bila lengkap (K5)
    if (trim((string) $record['clinical_impression_code']) !== '' && trim((string) $record['clinical_impression_display']) !== ''
        && trim((string) $record['clinical_impression_system']) !== '') {
        $resource['code'] = ['coding' => [[
            'system'  => (string) $record['clinical_impression_system'],
            'code'    => (string) $record['clinical_impression_code'],
            'display' => (string) $record['clinical_impression_display'],
        ]]];
    }
    $resource['subject'] = ['reference' => 'Patient/' . ($record['patientIhs'] ?? ''), 'display' => (string) $record['patientName']];
    $resource['encounter'] = [
        'reference' => 'Encounter/' . ($record['encounterIhs'] ?? ''),
        'display'   => 'Kunjungan ' . $record['patientName'] . ' tanggal ' . clinicalImpressionResumeFormatDate($record['registrationDatetime'], 'd/m/Y'),
    ];
    $resource['effectiveDateTime'] = clinicalImpressionResumeFhirDateTime($record['DatetimeAssesment'] ?? null);
    $resource['date'] = clinicalImpressionResumeFhirDateTime($record['CreateAt'] ?? null);
    $resource['assessor'] = ['reference' => 'Practitioner/' . ($record['id_practitioner'] ?? ''), 'display' => (string) $record['personelName']];

    // ---------- Penempatan investigasi sesuai aturan SATUSEHAT (K1, K2) ----------
    $problem = [];
    $groups = [];
    $finding = [];
    $supportingInfo = [];
    foreach (($record['investigations'] ?? []) as $investigation) {
        $type = (string) $investigation['resource_type'];
        $reference = ['reference' => $type . '/' . $investigation['resource_id']];
        if (in_array($type, clinicalImpressionResumeInvestigationItemTypes(), true)) {
            // Observation dan DiagnosticReport dikelompokkan per keterangan yang sama
            $groups[(string) $investigation['keterangan']][] = $reference;
        } elseif ($type === 'Condition') {
            $problem[] = $reference;
            $item = [];
            $coding = clinicalImpressionResumeConditionCoding((string) $investigation['resource_id'], (int) $record['patientId'], (int) $record['encounterId']);
            if ($coding !== null) {
                $item['itemCodeableConcept'] = ['coding' => [$coding]];
            }
            $item['itemReference'] = $reference;
            $finding[] = $item;
        } elseif ($type === 'AllergyIntolerance') {
            $problem[] = $reference;
        } elseif ($type === 'Procedure') {
            $supportingInfo[] = $reference;
        }
    }
    if ($problem) {
        $resource['problem'] = $problem;
    }
    if ($groups) {
        $resource['investigation'] = [];
        foreach ($groups as $text => $items) {
            $resource['investigation'][] = ['code' => ['text' => $text], 'item' => $items];
        }
    }
    $resource['summary'] = (string) $record['summary'];
    if ($finding) {
        $resource['finding'] = $finding;
    }
    if ($supportingInfo) {
        $resource['supportingInfo'] = $supportingInfo;
    }
    if (trim((string) ($record['prognosis_code'] ?? '')) !== '') {
        $resource['prognosisCodeableConcept'] = [['coding' => [[
            'system'  => (string) $record['prognosis_system'],
            'code'    => (string) $record['prognosis_code'],
            'display' => (string) $record['prognosis_display'],
        ]]]];
    }
    return $resource;
}

// ---------- Token, base URL, dan organisasi dari kredensial SATUSEHAT aktif ----------
function clinicalImpressionResumeSatusehatContext(): array
{
    global $Conn;
    $tokenResult = generateTokenSatusehat($Conn);
    if (($tokenResult['status'] ?? '') !== 'success') {
        error_log('[Clinical Impression Resume SATUSEHAT] Token generation failed.');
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

// ---------- Permintaan HTTP ke /fhir-r4/v1/ClinicalImpression; mengembalikan [kode HTTP, body JSON, body mentah] ----------
function clinicalImpressionResumeSatusehatRequest(array $context, string $method, string $path = '', ?array $body = null): array
{
    $curl = curl_init();
    $options = [
        CURLOPT_URL            => $context['baseUrl'] . '/fhir-r4/v1/ClinicalImpression' . $path,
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
        error_log('[Clinical Impression Resume SATUSEHAT] Request failed: ' . $curlError);
        throw new UnexpectedValueException('Unable to reach SATUSEHAT right now.');
    }
    if ($httpCode < 200 || $httpCode >= 300) {
        error_log('[Clinical Impression Resume SATUSEHAT] ' . $method . ' HTTP ' . $httpCode . ': ' . substr((string) $response, 0, 500));
    }
    $decoded = json_decode((string) $response, true);
    return [$httpCode, is_array($decoded) ? $decoded : [], (string) $response];
}

// ---------- Respons SATUSEHAT apa adanya untuk ditampilkan (JSON rapi, atau teks mentah) ----------
function clinicalImpressionResumeRawResponse(array $body, string $raw): string
{
    if ($body) {
        return (string) json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    $raw = trim($raw);
    return $raw !== '' ? mb_substr($raw, 0, 5000, 'UTF-8') : '(empty response body)';
}

// ---------- Pesan singkat dari OperationOutcome / fault SATUSEHAT ----------
function clinicalImpressionResumeErrorMessage(int $httpCode, array $body): string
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

// ---------- Kirim clinical impression (POST baru atau PUT bila sudah memiliki ID, K10) ----------
// Mengembalikan ['ok' => bool, 'id' => string, 'message' => string, 'http_code' => int, 'response' => string, 'missing' => array].
function clinicalImpressionResumeSend(int $id): array
{
    global $Conn;
    $record = clinicalImpressionResumeGetRecord($id);
    if (!$record) {
        return ['ok' => false, 'message' => 'The clinical impression record was not found.'];
    }
    $record['investigations'] = clinicalImpressionResumeInvestigations($id);
    $missing = clinicalImpressionResumeMissing($record);
    if ($missing) {
        return ['ok' => false, 'message' => 'The data is not complete for SATUSEHAT.', 'missing' => $missing];
    }
    try {
        $context = clinicalImpressionResumeSatusehatContext();
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }
    if ($context['organizationId'] === '') {
        return ['ok' => false, 'message' => 'The active SATUSEHAT credential has no organization ID.'];
    }

    $resource = clinicalImpressionResumeResource($record, $context['organizationId']);
    $existingId = trim((string) ($record['SatuSehatCode'] ?? ''));
    $path = '';
    if ($existingId !== '') {
        $resource = ['resourceType' => 'ClinicalImpression', 'id' => $existingId] + $resource;
        $path = '/' . rawurlencode($existingId);
    }
    try {
        [$httpCode, $body, $raw] = clinicalImpressionResumeSatusehatRequest($context, $existingId !== '' ? 'PUT' : 'POST', $path, $resource);
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }
    if (($httpCode !== 200 && $httpCode !== 201) || ($body['resourceType'] ?? '') !== 'ClinicalImpression' || empty($body['id'])) {
        return [
            'ok'        => false,
            'message'   => clinicalImpressionResumeErrorMessage($httpCode, $body),
            'http_code' => $httpCode,
            'response'  => clinicalImpressionResumeRawResponse($body, $raw),
        ];
    }
    $satusehatId = mb_substr((string) $body['id'], 0, 255, 'UTF-8');
    $Conn->prepare('UPDATE clinical_impression SET SatuSehatCode = :code WHERE id_clinical_impression = :id')
        ->execute([':code' => $satusehatId, ':id' => $id]);
    return ['ok' => true, 'id' => $satusehatId];
}

// ====================================================================
// RENDER FRAGMEN
// ====================================================================

// ---------- Menampilkan baris label/nilai (nilai sudah aman HTML) ----------
function clinicalImpressionResumeRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . clinicalImpressionResumeEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

// ---------- Judul segmen ----------
function clinicalImpressionResumeRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . clinicalImpressionResumeEscape($title) . '</h6>';
}

// ---------- Informasi pasien ----------
function clinicalImpressionResumeRenderPatient(array $data): void
{
    clinicalImpressionResumeRenderSection('Informasi Pasien');
    clinicalImpressionResumeRenderRows([
        'No.RM'         => clinicalImpressionResumeText($data['noMedicalRecord']),
        'ID IHS Pasien' => clinicalImpressionResumeText($data['patientIhs']),
        'NIK'           => clinicalImpressionResumeText($data['patientNik']),
        'Nama Pasien'   => clinicalImpressionResumeText($data['patientName']),
        'Gender'        => clinicalImpressionResumeEscape(clinicalImpressionResumeGenderLabel($data['patientGender'])),
        'Tanggal Lahir' => clinicalImpressionResumeEscape(clinicalImpressionResumeFormatDay($data['patientBirthDate'])),
    ]);
}

// ---------- Informasi kunjungan ----------
function clinicalImpressionResumeRenderEncounter(array $data): void
{
    clinicalImpressionResumeRenderSection('Informasi Kunjungan');
    clinicalImpressionResumeRenderRows([
        'Kode Kunjungan'    => clinicalImpressionResumeText($data['EncounterCode']),
        'ID Encounter'      => clinicalImpressionResumeText($data['encounterIhs']),
        'Tanggal Kunjungan' => clinicalImpressionResumeEscape(clinicalImpressionResumeFormatDate($data['registrationDatetime'])),
        'Tujuan Kunjungan'  => clinicalImpressionResumeEscape(clinicalImpressionResumeDestinationLabel($data['destination'])),
        'Poliklinik'        => clinicalImpressionResumeText($data['polyclinicName']),
        'Status Kunjungan'  => clinicalImpressionResumeText($data['encounterStatus']),
    ]);
}

// ---------- Informasi tenaga kesehatan ----------
function clinicalImpressionResumeRenderPersonel(array $data): void
{
    clinicalImpressionResumeRenderSection('Informasi Tenaga Kesehatan');
    $name = clinicalImpressionResumeText($data['personelName']);
    if (empty($data['medicalPersonelId'])) {
        $name .= ' <small class="text-muted">(data tenaga kesehatan sudah tidak ada; nama dari data clinical impression)</small>';
    } elseif ((int) ($data['personelStatus'] ?? 1) === 0) {
        $name .= ' <span class="badge text-bg-danger">Dihapus</span>';
    }
    clinicalImpressionResumeRenderRows([
        'Nama'            => $name,
        'Kategori'        => clinicalImpressionResumeText($data['medicalPersonelCategory']),
        'NIK'             => clinicalImpressionResumeEscape(clinicalImpressionResumeMaskNik($data['personelNik'])),
        'ID Practitioner' => clinicalImpressionResumeText($data['id_practitioner']),
    ]);
}

// ---------- Informasi referensi / kategori clinical impression ----------
function clinicalImpressionResumeRenderReference(array $data): void
{
    clinicalImpressionResumeRenderSection('Informasi Referensi Clinical Impression');
    $reference = !empty($data['referenceId']) ? clinicalImpressionResumeText($data['referenceName']) : '<span class="text-muted">Tanpa referensi</span>';
    clinicalImpressionResumeRenderRows([
        'Referensi' => $reference,
        'Nama'      => clinicalImpressionResumeText($data['clinical_impression_name']),
        'Code'      => clinicalImpressionResumeText($data['clinical_impression_code']),
        'Display'   => clinicalImpressionResumeText($data['clinical_impression_display']),
        'System'    => clinicalImpressionResumeText($data['clinical_impression_system']),
    ]);
}

// ---------- Informasi clinical impression (kode, prognosis, status, waktu, summary, ID SATUSEHAT) ----------
function clinicalImpressionResumeRenderClinicalImpression(array $data): void
{
    clinicalImpressionResumeRenderSection('Informasi Clinical Impression');
    $prognosis = trim((string) ($data['prognosis_code'] ?? '')) !== ''
        ? clinicalImpressionResumeEscape(clinicalImpressionResumePrognosisLabel($data['prognosis_code']))
            . ' <small class="text-muted">(' . clinicalImpressionResumeEscape($data['prognosis_system'] . ' | ' . $data['prognosis_code'] . ' - ' . $data['prognosis_display']) . ')</small>'
        : '-';
    clinicalImpressionResumeRenderRows([
        'Kode Clinical Impression' => clinicalImpressionResumeText($data['ClinicalImpressionCode']),
        'Waktu Assesment'          => clinicalImpressionResumeEscape(clinicalImpressionResumeFormatDate($data['DatetimeAssesment'])),
        'Status'                   => clinicalImpressionResumeStatusBadge($data['status']),
        'Prognosis'                => $prognosis,
        'Summary'                  => nl2br(clinicalImpressionResumeText($data['summary'])),
        'ID Clinical Impression'   => clinicalImpressionResumeSatusehatId($data['SatuSehatCode']),
    ]);
}

// ---------- List group investigasi ----------
function clinicalImpressionResumeRenderInvestigations(array $data): void
{
    clinicalImpressionResumeRenderSection('Investigasi');
    $investigations = $data['investigations'] ?? [];
    if (!$investigations) {
        echo '<div class="text-muted small">Belum ada investigasi.</div>';
        return;
    }
    echo '<div class="list-group">';
    foreach ($investigations as $investigation) {
        echo '<div class="list-group-item">'
            . '<div class="d-flex justify-content-between align-items-start gap-2">'
            . '<div class="text-break">' . clinicalImpressionResumeText($investigation['keterangan']) . '</div>'
            . '<span class="badge text-bg-secondary">' . clinicalImpressionResumeEscape($investigation['resource_type']) . '</span>'
            . '</div>'
            . '<small class="text-muted text-break">' . clinicalImpressionResumeEscape($investigation['resource_type'] . '/' . $investigation['resource_id']) . '</small>'
            . clinicalImpressionResumeInvestigationSourceNote($investigation)
            . '</div>';
    }
    echo '</div>';
}

// ---------- Keterangan data sumber investigasi pada detail ----------
function clinicalImpressionResumeInvestigationSourceNote(array $investigation): string
{
    if (!array_key_exists('found', $investigation) || $investigation['resource_type'] === 'DiagnosticReport') {
        return '';
    }
    if (!$investigation['found']) {
        return '<div class="small text-danger">Data sumber tidak ditemukan pada pasien dan kunjungan ini (mungkin sudah dihapus).</div>';
    }
    return '<div class="small text-muted text-break">' . clinicalImpressionResumeEscape($investigation['label']) . '</div>';
}

// ---------- Metadata ----------
function clinicalImpressionResumeRenderMetadata(array $data): void
{
    clinicalImpressionResumeRenderSection('Metadata');
    clinicalImpressionResumeRenderRows([
        'Dibuat' => clinicalImpressionResumeEscape(clinicalImpressionResumeFormatDate($data['CreateAt']) . ' oleh ' . clinicalImpressionResumeFormatUser($data['createByName'], $data['CreateBy'])),
        'Diubah' => clinicalImpressionResumeEscape(clinicalImpressionResumeFormatDate($data['UpdateAt']) . ' oleh ' . clinicalImpressionResumeFormatUser($data['updateByName'], $data['UpdateBy'])),
    ]);
}
