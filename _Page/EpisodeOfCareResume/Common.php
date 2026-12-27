<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur rekam medis Episode Of Care (tabel `episode_of_care`):
 * daftar pilihan, format tampilan, akses data, filter, validasi, kelola kunjungan terikat,
 * dan integrasi resource EpisodeOfCare SATUSEHAT.
 * Keputusan K1–K20 tercatat di `.agent/Prompt/EpisodeOfCareResume.md`.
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

// ---------- Status episode of care (nilai simpan => label); entered-in-error hanya tersedia pada edit (K19) ----------
function eocResumeStatuses(bool $includeError = true): array
{
    $statuses = [
        'planned'   => 'Direncanakan (planned)',
        'waitlist'  => 'Daftar Tunggu (waitlist)',
        'active'    => 'Aktif (active)',
        'onhold'    => 'Ditunda (onhold)',
        'finished'  => 'Selesai (finished)',
        'cancelled' => 'Dibatalkan (cancelled)',
    ];
    if ($includeError) {
        $statuses['entered-in-error'] = 'Salah Input (entered-in-error)';
    }
    return $statuses;
}

// ---------- Status EOC yang tidak dapat menerima kunjungan baru (K13) ----------
function eocResumeClosedStatuses(): array
{
    return ['cancelled', 'entered-in-error'];
}

// ---------- Status yang boleh memiliki tanggal selesai (aturan SATUSEHAT 10405) ----------
function eocResumeEndStatuses(): array
{
    return ['finished', 'cancelled'];
}

// ---------- Tujuan kunjungan (sama dengan fitur Kunjungan) ----------
function eocResumeDestinations(): array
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

// ---------- Kategori diagnosis (label Indonesia) ----------
function eocResumeDiagnosisCategories(): array
{
    return [
        'Admission'    => 'Masuk',
        'Provisional'  => 'Awal',
        'Primary'      => 'Utama',
        'Secondary'    => 'Sekunder',
        'Working'      => 'Kerja',
        'Differential' => 'Banding',
        'Final'        => 'Akhir',
    ];
}

// ====================================================================
// HELPER UMUM (ESCAPE, AKSES, JSON, INPUT, CSRF)
// ====================================================================

function eocResumeEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function eocResumeHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function eocResumeAccountId(): ?int
{
    global $SessionIdAkses;
    return !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;
}

function eocResumeJson(array $payload, int $httpCode = 200): void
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

function eocResumeInput(string $key, ?array $source = null): string
{
    $source = $source ?? $_POST;
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// ---------- ID positif dari array sumber (0 bila tidak valid) ----------
function eocResumePostId(string $key, ?array $source = null): int
{
    $source = $source ?? $_POST;
    $id = filter_var($source[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

function eocResumeCsrfToken(): string
{
    if (empty($_SESSION['csrf_eoc_resume'])) {
        $_SESSION['csrf_eoc_resume'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_eoc_resume'];
}

function eocResumeRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_eoc_resume'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        eocResumeJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ====================================================================
// FORMAT TAMPILAN DAN WAKTU
// ====================================================================

// ---------- Memotong teks maksimal 20 karakter, teks lengkap pada atribut title ----------
function eocResumeTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    $short = mb_strlen($text, 'UTF-8') <= $limit ? $text : mb_substr($text, 0, $limit, 'UTF-8') . '...';
    return '<span title="' . eocResumeEscape($text) . '">' . eocResumeEscape($short) . '</span>';
}

// ---------- Teks aman HTML, '-' bila kosong ----------
function eocResumeText($value): string
{
    $text = trim((string) ($value ?? ''));
    return eocResumeEscape($text !== '' ? $text : '-');
}

function eocResumeLabel(array $options, $value): string
{
    $value = (string) ($value ?? '');
    return $value === '' ? '-' : ($options[$value] ?? $value);
}

function eocResumeDestinationLabel($code): string
{
    return eocResumeLabel(eocResumeDestinations(), $code);
}

function eocResumeGenderLabel($gender): string
{
    return ['Male' => 'Laki-laki', 'Female' => 'Perempuan'][(string) $gender] ?? '-';
}

// ---------- NIK disensor 3 digit terakhir ----------
function eocResumeMaskNik($nik): string
{
    $nik = trim((string) ($nik ?? ''));
    if ($nik === '') {
        return '-';
    }
    $visible = max(0, strlen($nik) - 3);
    return substr($nik, 0, $visible) . str_repeat('*', strlen($nik) - $visible);
}

// ---------- Badge status episode of care ----------
function eocResumeStatusBadge($status): string
{
    $badges = [
        'planned'          => ['info', 'Direncanakan'],
        'waitlist'         => ['secondary', 'Daftar Tunggu'],
        'active'           => ['primary', 'Aktif'],
        'onhold'           => ['warning', 'Ditunda'],
        'finished'         => ['success', 'Selesai'],
        'cancelled'        => ['dark', 'Dibatalkan'],
        'entered-in-error' => ['danger', 'Salah Input'],
    ];
    [$color, $label] = $badges[(string) $status] ?? ['light', (string) $status];
    return '<span class="badge text-bg-' . $color . '" title="' . eocResumeEscape($status) . '">' . eocResumeEscape($label) . '</span>';
}

// ---------- Zona waktu pengguna ----------
function eocResumeUserTimezone(): DateTimeZone
{
    $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        return new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        return new DateTimeZone('UTC');
    }
}

// ---------- Waktu UTC tersimpan pada zona waktu pengguna ----------
function eocResumeFormatDate($value, string $format = 'd/m/Y H:i T'): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone(eocResumeUserTimezone())->format($format) : '-';
}

// ---------- Tanggal tanpa jam (mulai, selesai, tanggal lahir) ----------
function eocResumeFormatDay($value): string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($value ?? ''));
    return $date ? $date->format('d/m/Y') : '-';
}

// ---------- Tanggal hari ini pada zona waktu pengguna ('Y-m-d') ----------
function eocResumeToday(): string
{
    return (new DateTimeImmutable('now', eocResumeUserTimezone()))->format('Y-m-d');
}

// ---------- Tanggal lokal pengguna dari waktu UTC tersimpan ('Y-m-d') ----------
function eocResumeLocalDay($utc): string
{
    $day = eocResumeFormatDate($utc, 'Y-m-d');
    return $day === '-' ? '' : $day;
}

// ---------- Batas UTC [awal, akhir) untuk rentang tanggal lokal; $end null = terbuka ----------
function eocResumeUtcBounds(string $start, ?string $end): array
{
    $timezone = eocResumeUserTimezone();
    $utc = new DateTimeZone('UTC');
    $from = DateTimeImmutable::createFromFormat('!Y-m-d', $start, $timezone);
    $lower = $from ? $from->setTimezone($utc)->format('Y-m-d H:i:s') : '0000-00-00 00:00:00';
    $upper = null;
    if ($end !== null && $end !== '') {
        $to = DateTimeImmutable::createFromFormat('!Y-m-d', $end, $timezone);
        $upper = $to ? $to->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s') : null;
    }
    return [$lower, $upper];
}

// ---------- Label kunjungan: tanggal (tujuan) ----------
function eocResumeEncounterLabel($registrationUtc, $destination): string
{
    return eocResumeFormatDate($registrationUtc) . ' (' . eocResumeDestinationLabel($destination) . ')';
}

// ---------- Label diagnosis: versi kode - deskripsi (kategori) ----------
function eocResumeDiagnosisLabel(array $row): string
{
    $code = trim((string) ($row['icdVersion'] ?? '') . ' ' . (string) ($row['icdCode'] ?? ''));
    $category = eocResumeLabel(eocResumeDiagnosisCategories(), $row['diagnosisCategory'] ?? $row['category'] ?? '');
    return trim($code . ' - ' . (string) ($row['icdDescription'] ?? '')) . ($category !== '-' ? ' (' . $category . ')' : '');
}

// ---------- Periode mulai - selesai ----------
function eocResumePeriodLabel($start, $end): string
{
    return eocResumeFormatDay($start) . ' s/d ' . (empty($end) ? 'sekarang' : eocResumeFormatDay($end));
}

function eocResumeFormatUser($name, $userId): string
{
    $name = trim((string) ($name ?? ''));
    if ($name !== '') {
        return $name;
    }
    return !empty($userId) ? 'Account #' . (int) $userId : '-';
}

// ====================================================================
// AKSES DATA
// ====================================================================

// ---------- JOIN standar: pasien, kunjungan awal, diagnosis, referensi, dan tenaga medis ----------
function eocResumeJoinSql(): string
{
    return ' FROM episode_of_care c
             INNER JOIN patient p ON p.patientId = c.patientId
             INNER JOIN encounter e ON e.encounterId = c.encounterId
             INNER JOIN diagnosis d ON d.diagnosisId = c.diagnosisId
             LEFT JOIN episode_of_care_reference r ON r.EpisodeOfCareReferenceId = c.EpisodeOfCareReferenceId
             LEFT JOIN medical_personel m ON m.medicalPersonelId = c.medicalPersonelId';
}

// ---------- SELECT lengkap satu episode of care ----------
function eocResumeSelectSql(): string
{
    return 'SELECT c.*,
                p.noMedicalRecord, p.satuSehatCode AS patientIhs, p.nik AS patientNik, p.name AS patientName,
                p.gender AS patientGender, p.birthDate AS patientBirthDate,
                e.EncounterCode, e.satuSehatCode AS encounterIhs, e.registrationDatetime, e.destination, e.status AS encounterStatus,
                d.icdVersion, d.icdCode, d.icdDescription, d.category AS diagnosisCategory, d.idCondition,
                d.caseStatus, d.certaintyStatus,
                COALESCE(r.EpisodeOfCareReferenceName, c.episodeOfCareTypeName) AS referenceName,
                r.EpisodeOfCareReferenceId AS referenceId, r.EpisodeOfCareReferenceCategory AS referenceCategory,
                COALESCE(m.name, c.medicalPersonelName) AS personelName, m.nik AS personelNik, m.id_practitioner,
                m.medicalPersonelCategory, m.status AS personelStatus,
                (SELECT COUNT(*) FROM encounter x WHERE x.episodeOfCareId = c.episodeOfCareId) AS linkedCount,
                creator.name AS createByName, updater.name AS updateByName'
        . eocResumeJoinSql() . '
             LEFT JOIN account creator ON creator.accountId = c.createBy
             LEFT JOIN account updater ON updater.accountId = c.updateBy';
}

function eocResumeGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(eocResumeSelectSql() . ' WHERE c.episodeOfCareId = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Mengambil data untuk fragmen HTML, berhenti bila tidak valid ----------
function eocResumeLoadForFragment(string $feature): array
{
    if (!eocResumeHasAccess($feature)) {
        http_response_code(403);
        echo '<div class="alert alert-danger mb-0"><small>Sesi berakhir atau akses ditolak.</small></div>';
        exit;
    }
    $id = eocResumePostId('episodeOfCareId');
    $record = null;
    if ($id > 0) {
        try {
            $record = eocResumeGetRecord($id);
        } catch (Throwable $exception) {
            error_log('[EOC Resume fragment] ' . $exception->getMessage());
            $record = null;
        }
    }
    if (!$record) {
        http_response_code(404);
        echo '<div class="alert alert-danger mb-0"><small>Data episode of care tidak ditemukan.</small></div>';
        exit;
    }
    return $record;
}

// ---------- Daftar kunjungan milik pasien (terbaru lebih dulu, semua status) ----------
function eocResumePatientEncounters(int $patientId): array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT encounterId, EncounterCode, registrationDatetime, destination, episodeOfCareId
         FROM encounter WHERE patientId = :id
         ORDER BY registrationDatetime DESC, encounterId DESC'
    );
    $stmt->execute([':id' => $patientId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------- Kunjungan yang terikat pada episode of care (kunjungan awal lebih dulu) ----------
function eocResumeLinkedEncounters(int $episodeOfCareId, int $baseEncounterId): array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT encounterId, EncounterCode, satuSehatCode, registrationDatetime, destination, status
         FROM encounter WHERE episodeOfCareId = :id
         ORDER BY (encounterId = :base) DESC, registrationDatetime ASC, encounterId ASC'
    );
    $stmt->execute([':id' => $episodeOfCareId, ':base' => $baseEncounterId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------- Referensi episode of care berdasarkan ID ----------
function eocResumeReference(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT * FROM episode_of_care_reference WHERE EpisodeOfCareReferenceId = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Tenaga medis berdasarkan ID ----------
function eocResumePersonel(int $id): ?array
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

function eocResumeBuildFilter(array $source): array
{
    $where  = [];
    $params = [];

    $keyword = mb_substr(eocResumeInput('keyword', $source), 0, 255, 'UTF-8');
    if ($keyword !== '') {
        $searchColumns = [
            'noMedicalRecord'   => 'p.noMedicalRecord',
            'patientName'       => 'p.name',
            'diagnosis'         => "CONCAT(d.icdCode, ' ', d.icdDescription)",
            'referenceName'     => 'COALESCE(r.EpisodeOfCareReferenceName, c.episodeOfCareTypeName)',
            'personelName'      => 'COALESCE(m.name, c.medicalPersonelName)',
            'episodeOfCareCode' => 'c.episodeOfCareCode',
        ];
        $basis = eocResumeInput('keyword_by', $source);
        $columns = isset($searchColumns[$basis]) ? [$searchColumns[$basis]] : array_values($searchColumns);
        $like = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $parts = [];
        foreach ($columns as $index => $column) {
            $parts[] = 'LOWER(COALESCE(' . $column . ", '')) LIKE :keyword" . $index;
            $params[':keyword' . $index] = $like;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }

    $status = eocResumeInput('episodeOfCareStatus', $source);
    if (isset(eocResumeStatuses()[$status])) {
        $where[] = 'c.episodeOfCareStatus = :status';
        $params[':status'] = $status;
    }

    $sent = eocResumeInput('satusehat_status', $source);
    if ($sent === 'sent') {
        $where[] = "COALESCE(c.satuSehatCode, '') <> ''";
    } elseif ($sent === 'unsent') {
        $where[] = "COALESCE(c.satuSehatCode, '') = ''";
    }

    // Rentang tanggal kunjungan awal (tanggal lokal pengguna, dibandingkan dalam UTC)
    $timezone = eocResumeUserTimezone();
    $utc = new DateTimeZone('UTC');
    $from = DateTimeImmutable::createFromFormat('!Y-m-d', eocResumeInput('date_from', $source), $timezone);
    if ($from) {
        $where[] = 'e.registrationDatetime >= :dateFrom';
        $params[':dateFrom'] = $from->setTimezone($utc)->format('Y-m-d H:i:s');
    }
    $to = DateTimeImmutable::createFromFormat('!Y-m-d', eocResumeInput('date_to', $source), $timezone);
    if ($to) {
        $where[] = 'e.registrationDatetime < :dateTo';
        $params[':dateTo'] = $to->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
    }
    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

// ---------- Urutan data (default episodeOfCareId terbaru) ----------
function eocResumeBuildOrder(array $source): string
{
    $columns = [
        'noMedicalRecord'      => 'p.noMedicalRecord',
        'patientName'          => 'p.name',
        'registrationDatetime' => 'e.registrationDatetime',
        'diagnosis'            => 'd.icdDescription',
        'referenceName'        => 'referenceName',
        'personelName'         => 'personelName',
        'satuSehatCode'        => 'c.satuSehatCode',
        'episodeOfCareStatus'  => 'c.episodeOfCareStatus',
        'episodeOfCareStart'   => 'c.episodeOfCareStart',
    ];
    $orderBy   = $columns[eocResumeInput('OrderBy', $source)] ?? 'c.episodeOfCareId';
    $direction = strtoupper(eocResumeInput('ShortBy', $source)) === 'ASC' ? 'ASC' : 'DESC';
    return ' ORDER BY ' . $orderBy . ' ' . $direction . ', c.episodeOfCareId DESC';
}

// ====================================================================
// VALIDASI DATA EPISODE OF CARE (TAMBAH DAN EDIT)
// ====================================================================

// ---------- Tanggal 'Y-m-d' valid ----------
function eocResumeParseDay(string $value, string $label): string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException($label . ' is not a valid date.');
    }
    return $value;
}

// ---------- Validasi lengkap; mengembalikan data siap simpan ----------
// $existing berisi data tersimpan saat edit (pasien dan kunjungan awal diambil dari sana, K10).
// Melempar InvalidArgumentException dengan pesan yang aman ditampilkan.
function eocResumeValidate(?array $existing, bool $sendSatusehat): array
{
    global $Conn;
    $data = [];
    $excludeId = $existing ? (int) $existing['episodeOfCareId'] : 0;

    // ---------- Pasien dan kunjungan awal (tetap saat edit) ----------
    if ($existing) {
        $data['patientId'] = (int) $existing['patientId'];
        $data['encounterId'] = (int) $existing['encounterId'];
    } else {
        $data['patientId'] = eocResumePostId('patientId');
        if ($data['patientId'] < 1) {
            throw new InvalidArgumentException('Patient is required.');
        }
        $data['encounterId'] = eocResumePostId('encounterId');
        if ($data['encounterId'] < 1) {
            throw new InvalidArgumentException('Initial visit is required.');
        }
    }
    $encounterStmt = $Conn->prepare('SELECT registrationDatetime, episodeOfCareId FROM encounter WHERE encounterId = :encounterId AND patientId = :patientId LIMIT 1');
    $encounterStmt->execute([':encounterId' => $data['encounterId'], ':patientId' => $data['patientId']]);
    $encounter = $encounterStmt->fetch(PDO::FETCH_ASSOC);
    if (!$encounter) {
        throw new InvalidArgumentException('The selected visit does not belong to the selected patient.');
    }

    // ---------- Duplikat (K17): satu kunjungan awal satu EOC, dan belum terikat EOC lain ----------
    $baseStmt = $Conn->prepare('SELECT episodeOfCareCode FROM episode_of_care WHERE encounterId = :encounterId AND episodeOfCareId <> :id LIMIT 1');
    $baseStmt->execute([':encounterId' => $data['encounterId'], ':id' => $excludeId]);
    $baseCode = $baseStmt->fetchColumn();
    if ($baseCode !== false) {
        throw new InvalidArgumentException('This visit is already the initial visit of episode of care ' . $baseCode . '.');
    }
    if (!empty($encounter['episodeOfCareId']) && (int) $encounter['episodeOfCareId'] !== $excludeId) {
        throw new InvalidArgumentException('This visit is already linked to another episode of care.');
    }

    // ---------- Diagnosis (K4): milik kunjungan awal ----------
    $diagnosisId = eocResumePostId('diagnosisId');
    if ($diagnosisId < 1) {
        throw new InvalidArgumentException('Diagnosis is required.');
    }
    $diagnosisStmt = $Conn->prepare('SELECT 1 FROM diagnosis WHERE diagnosisId = :id AND encounterId = :encounterId AND patientId = :patientId LIMIT 1');
    $diagnosisStmt->execute([':id' => $diagnosisId, ':encounterId' => $data['encounterId'], ':patientId' => $data['patientId']]);
    if (!$diagnosisStmt->fetchColumn()) {
        throw new InvalidArgumentException('The selected diagnosis does not belong to the initial visit.');
    }
    $data['diagnosisId'] = $diagnosisId;

    // ---------- Tenaga medis (wajib karena medicalPersonelName NOT NULL, K1; nilai lama tetap diterima saat edit) ----------
    $personelId = eocResumePostId('medicalPersonelId');
    if ($personelId < 1) {
        throw new InvalidArgumentException('Health worker is required.');
    }
    $personel = eocResumePersonel($personelId);
    $keepsPersonel = $existing && (int) ($existing['medicalPersonelId'] ?? 0) === $personelId;
    if (!$personel || (!$keepsPersonel && (int) ($personel['status'] ?? 1) === 0)) {
        throw new InvalidArgumentException('The selected health worker was not found or has been deleted.');
    }
    $data['medicalPersonelId'] = $personelId;
    $data['medicalPersonelName'] = mb_substr((string) $personel['name'], 0, 255, 'UTF-8');

    // ---------- Referensi episode of care (semua referensi, K2); tipe disalin dari referensi ----------
    $referenceId = eocResumePostId('EpisodeOfCareReferenceId');
    if ($referenceId < 1) {
        throw new InvalidArgumentException('Episode of care reference is required.');
    }
    $reference = eocResumeReference($referenceId);
    if (!$reference) {
        throw new InvalidArgumentException('The selected episode of care reference was not found.');
    }
    if (mb_strlen((string) $reference['EpisodeOfCareReferenceCode'], 'UTF-8') > 50) {
        throw new InvalidArgumentException('The reference code exceeds 50 characters and cannot be stored as the episode of care type code.');
    }
    $data['EpisodeOfCareReferenceId'] = $referenceId;
    $data['episodeOfCareTypeSystem'] = (string) $reference['EpisodeOfCareReferenceSystem'];
    $data['episodeOfCareTypeCode'] = (string) $reference['EpisodeOfCareReferenceCode'];
    $data['episodeOfCareTypeDisplay'] = (string) $reference['EpisodeOfCareReferenceDisplay'];
    $data['episodeOfCareTypeName'] = (string) $reference['EpisodeOfCareReferenceName'];

    // ---------- Status (entered-in-error hanya pada edit, K19) ----------
    $status = eocResumeInput('episodeOfCareStatus');
    if (!isset(eocResumeStatuses($existing !== null)[$status])) {
        throw new InvalidArgumentException('Episode of care status is invalid.');
    }
    $data['episodeOfCareStatus'] = $status;

    // ---------- Tanggal mulai dan selesai (K9) ----------
    $start = eocResumeInput('episodeOfCareStart');
    if ($start === '') {
        throw new InvalidArgumentException('Start date is required.');
    }
    $data['episodeOfCareStart'] = eocResumeParseDay($start, 'Start date');
    $visitDay = eocResumeLocalDay($encounter['registrationDatetime']);
    if ($visitDay !== '' && $data['episodeOfCareStart'] < $visitDay) {
        throw new InvalidArgumentException('Start date must not be earlier than the initial visit date (' . eocResumeFormatDay($visitDay) . ').');
    }
    $today = eocResumeToday();
    if ($data['episodeOfCareStart'] > $today) {
        throw new InvalidArgumentException('Start date must not be in the future.');
    }
    $end = eocResumeInput('episodeOfCareEnd');
    $data['episodeOfCareEnd'] = $end !== '' ? eocResumeParseDay($end, 'End date') : null;
    if ($data['episodeOfCareEnd'] !== null && !in_array($status, eocResumeEndStatuses(), true)) {
        throw new InvalidArgumentException('End date may only be filled when the status is finished or cancelled.');
    }
    if ($data['episodeOfCareEnd'] !== null && $data['episodeOfCareEnd'] > $today) {
        throw new InvalidArgumentException('End date must not be in the future.');
    }
    if ($data['episodeOfCareEnd'] !== null && $data['episodeOfCareEnd'] < $data['episodeOfCareStart']) {
        throw new InvalidArgumentException('End date must not be earlier than the start date.');
    }
    if ($status === 'finished' && $data['episodeOfCareEnd'] === null) {
        throw new InvalidArgumentException('End date is required when the status is finished.');
    }

    // ---------- Kunjungan lanjutan yang sudah terikat harus tetap berada dalam rentang tanggal (edit) ----------
    // Kunjungan awal tidak ikut diperiksa: ia menjadi batas bawah Tanggal Mulai.
    if ($existing) {
        [$lower, $upper] = eocResumeUtcBounds($data['episodeOfCareStart'], $data['episodeOfCareEnd']);
        $outside = $Conn->prepare(
            'SELECT COUNT(*) FROM encounter
             WHERE episodeOfCareId = :id AND encounterId <> :base
               AND (registrationDatetime < :lower' . ($upper !== null ? ' OR registrationDatetime >= :upper' : '') . ')'
        );
        $parameters = [':id' => $excludeId, ':base' => $data['encounterId'], ':lower' => $lower];
        if ($upper !== null) {
            $parameters[':upper'] = $upper;
        }
        $outside->execute($parameters);
        $count = (int) $outside->fetchColumn();
        if ($count > 0) {
            throw new InvalidArgumentException($count . ' linked visit(s) fall outside the new start and end dates. Adjust the dates or unlink those visits first.');
        }
    }

    // ---------- ID Episode Of Care manual (dikosongkan bila dikirim ke SATUSEHAT) ----------
    $code = $sendSatusehat ? '' : eocResumeInput('satuSehatCode');
    if ($code !== '') {
        if (!preg_match('/^[A-Za-z0-9\-]{1,255}$/', $code)) {
            throw new InvalidArgumentException('Episode of care ID may only contain letters, numbers, and hyphens.');
        }
        $used = $Conn->prepare('SELECT 1 FROM episode_of_care WHERE satuSehatCode = :code AND episodeOfCareId <> :id LIMIT 1');
        $used->execute([':code' => $code, ':id' => $excludeId]);
        if ($used->fetchColumn()) {
            throw new InvalidArgumentException('Episode of care ID "' . $code . '" is already used by another record.');
        }
    }
    $data['satuSehatCode'] = $code !== '' ? $code : null;
    return $data;
}

// ---------- Kode lokal episode of care (K18): EOC + waktu lokal (14) + acak (6) ----------
function eocResumeGenerateCode(): string
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT 1 FROM episode_of_care WHERE episodeOfCareCode = :code LIMIT 1');
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $code = 'EOC' . (new DateTimeImmutable('now', eocResumeUserTimezone()))->format('YmdHis')
            . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $stmt->execute([':code' => $code]);
        if (!$stmt->fetchColumn()) {
            return $code;
        }
    }
    throw new RuntimeException('Unable to generate a unique episode of care code.');
}

// ---------- Kunci bernama (GET_LOCK) agar dua penyimpanan bersamaan tidak sama-sama lolos cek ----------
function eocResumeAcquireLock(string $name, int $timeout = 5): bool
{
    global $Conn;
    try {
        return (int) $Conn->query('SELECT GET_LOCK(' . $Conn->quote($name) . ', ' . $timeout . ')')->fetchColumn() === 1;
    } catch (Throwable $exception) {
        error_log('[EOC Resume lock] ' . $exception->getMessage());
        return false;
    }
}

function eocResumeReleaseLock(string $name): void
{
    global $Conn;
    try {
        $Conn->query('SELECT RELEASE_LOCK(' . $Conn->quote($name) . ')');
    } catch (Throwable $exception) {
        error_log('[EOC Resume unlock] ' . $exception->getMessage());
    }
}

// ---------- Kolom yang ditulis saat insert/update ----------
function eocResumeWritableColumns(): array
{
    return [
        'satuSehatCode', 'patientId', 'encounterId', 'diagnosisId', 'medicalPersonelId', 'medicalPersonelName',
        'EpisodeOfCareReferenceId', 'episodeOfCareTypeSystem', 'episodeOfCareTypeCode', 'episodeOfCareTypeDisplay',
        'episodeOfCareTypeName', 'episodeOfCareStatus', 'episodeOfCareStart', 'episodeOfCareEnd',
    ];
}

function eocResumeWritableParameters(array $data): array
{
    $parameters = [];
    foreach (eocResumeWritableColumns() as $column) {
        $parameters[':' . $column] = $data[$column] ?? null;
    }
    return $parameters;
}

// ====================================================================
// KELOLA KUNJUNGAN TERIKAT (K13)
// ====================================================================

// ---------- Memeriksa apakah kunjungan dapat diikat ke EOC; mengembalikan pesan kesalahan atau '' ----------
function eocResumeLinkError(array $episode, int $encounterId): string
{
    global $Conn;
    if (in_array((string) $episode['episodeOfCareStatus'], eocResumeClosedStatuses(), true)) {
        return 'Visits cannot be added to an episode of care that is cancelled or entered in error.';
    }
    $stmt = $Conn->prepare('SELECT patientId, registrationDatetime, episodeOfCareId FROM encounter WHERE encounterId = :id LIMIT 1');
    $stmt->execute([':id' => $encounterId]);
    $encounter = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$encounter) {
        return 'The selected visit was not found.';
    }
    if ((int) $encounter['patientId'] !== (int) $episode['patientId']) {
        return 'The selected visit belongs to another patient.';
    }
    if (!empty($encounter['episodeOfCareId'])) {
        return (int) $encounter['episodeOfCareId'] === (int) $episode['episodeOfCareId']
            ? 'The selected visit is already linked to this episode of care.'
            : 'The selected visit is already linked to another episode of care.';
    }
    $day = eocResumeLocalDay($encounter['registrationDatetime']);
    $end = (string) ($episode['episodeOfCareEnd'] ?? '');
    if ($day === '' || $day < (string) $episode['episodeOfCareStart'] || ($end !== '' && $day > $end)) {
        return 'The visit date must be within the episode of care period (' . eocResumeFormatDay($episode['episodeOfCareStart'])
            . ' to ' . ($end !== '' ? eocResumeFormatDay($end) : 'now') . ').';
    }
    return '';
}

// ====================================================================
// SATUSEHAT: RESOURCE EPISODEOFCARE
// ====================================================================

// ---------- Organization ID dari kredensial SATUSEHAT aktif (tanpa membuat token) ----------
function eocResumeActiveOrganizationId(): string
{
    global $Conn;
    try {
        return trim((string) $Conn->query('SELECT organizationId FROM satusehat WHERE status = 1 LIMIT 1')->fetchColumn());
    } catch (Throwable $exception) {
        error_log('[EOC Resume organization] ' . $exception->getMessage());
        return '';
    }
}

// ---------- Daftar kekurangan data sebelum dikirim ke SATUSEHAT (kosong = siap) ----------
function eocResumeMissing(array $record): array
{
    $missing = [];
    $empty = static fn($value): bool => trim((string) ($value ?? '')) === '';
    if ($empty($record['patientIhs'] ?? null)) {
        $missing[] = 'The patient has no IHS ID yet.';
    }
    if ($empty($record['idCondition'] ?? null)) {
        $missing[] = 'The diagnosis has no SATUSEHAT Condition ID yet. Send the diagnosis through Condition Resume first.';
    }
    if (empty($record['medicalPersonelId'])) {
        $missing[] = 'The health worker record no longer exists. Select a health worker again.';
    } elseif ($empty($record['id_practitioner'] ?? null)) {
        $missing[] = 'The health worker has no SATUSEHAT practitioner ID.';
    }
    if ($empty($record['episodeOfCareTypeCode'] ?? null) || $empty($record['episodeOfCareTypeSystem'] ?? null)) {
        $missing[] = 'The episode of care type (reference code and system) is empty.';
    }
    if (($record['episodeOfCareStatus'] ?? '') === 'finished' && $empty($record['episodeOfCareEnd'] ?? null)) {
        $missing[] = 'End date is required for a finished episode of care.';
    }
    // SATUSEHAT menolak waktu masa depan (tanggal dikirim sebagai pukul 00:00 zona waktu pengguna)
    $now = time();
    foreach (['episodeOfCareStart' => 'start', 'episodeOfCareEnd' => 'end'] as $column => $label) {
        $moment = eocResumeFhirDateTime($record[$column] ?? null);
        if ($moment !== '' && strtotime($moment) > $now) {
            $missing[] = 'The ' . $label . ' date is in the future. SATUSEHAT rejects future dates.';
        }
    }
    if (!$empty($record['episodeOfCareEnd'] ?? null) && !in_array($record['episodeOfCareStatus'] ?? '', eocResumeEndStatuses(), true)) {
        $missing[] = 'End date may only be sent when the status is finished or cancelled. Clear the end date or change the status.';
    }
    if (($record['episodeOfCareStatus'] ?? '') === 'entered-in-error' && $empty($record['satuSehatCode'] ?? null)) {
        $missing[] = 'Records marked entered-in-error that were never sent do not need to be sent to SATUSEHAT.';
    }
    if (eocResumeActiveOrganizationId() === '') {
        $missing[] = 'There is no active SATUSEHAT credential with an Organization ID.';
    }
    return $missing;
}

// ---------- Tanggal lokal ('Y-m-d') menjadi dateTime FHIR pukul 00:00 zona waktu pengguna ----------
function eocResumeFhirDateTime($day): string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($day ?? ''), eocResumeUserTimezone());
    return $date ? $date->format('Y-m-d\TH:i:sP') : '';
}

// ---------- Menyusun resource EpisodeOfCare dari data tersimpan (bagian K rencana) ----------
function eocResumeResource(array $record, string $organizationId): array
{
    // Tanggal dikirim sebagai dateTime (pukul 00:00 zona waktu pengguna); format tanggal saja ditolak SATUSEHAT (Rule 10404/10406)
    $period = ['start' => eocResumeFhirDateTime($record['episodeOfCareStart'])];
    if (!empty($record['episodeOfCareEnd']) && in_array($record['episodeOfCareStatus'] ?? '', eocResumeEndStatuses(), true)) {
        $period['end'] = eocResumeFhirDateTime($record['episodeOfCareEnd']);
    }
    $resource = [
        'resourceType' => 'EpisodeOfCare',
        // System identifier mengikuti contoh payload SATUSEHAT (episode-of-care)
        'identifier'   => [[
            'system' => 'http://sys-ids.kemkes.go.id/episode-of-care/' . $organizationId,
            'use'    => 'official',
            'value'  => (string) $record['episodeOfCareCode'],
        ]],
        'status'        => (string) $record['episodeOfCareStatus'],
        // Riwayat status tidak disimpan lokal: satu entri status saat ini (K8)
        'statusHistory' => [[
            'status' => (string) $record['episodeOfCareStatus'],
            'period' => $period,
        ]],
        // Tipe dikirim apa adanya dari referensi (K7)
        'type'          => [['coding' => [[
            'system'  => (string) $record['episodeOfCareTypeSystem'],
            'code'    => (string) $record['episodeOfCareTypeCode'],
            'display' => (string) $record['episodeOfCareTypeDisplay'],
        ]]]],
        // diagnosis.role tidak dikirim (K5)
        'diagnosis'     => [[
            'condition' => [
                'reference' => 'Condition/' . ($record['idCondition'] ?? ''),
                'display'   => (string) ($record['icdDescription'] ?? ''),
            ],
            'rank'      => 1,
        ]],
        'patient'       => ['reference' => 'Patient/' . ($record['patientIhs'] ?? ''), 'display' => (string) $record['patientName']],
        'managingOrganization' => ['reference' => 'Organization/' . $organizationId],
        'period'        => $period,
    ];
    if (trim((string) ($record['id_practitioner'] ?? '')) !== '') {
        $resource['careManager'] = ['reference' => 'Practitioner/' . $record['id_practitioner'], 'display' => (string) $record['personelName']];
    }
    return $resource;
}

// ---------- Token, base URL, dan organisasi dari kredensial SATUSEHAT aktif ----------
function eocResumeSatusehatContext(): array
{
    global $Conn;
    $tokenResult = generateTokenSatusehat($Conn);
    if (($tokenResult['status'] ?? '') !== 'success') {
        error_log('[EOC Resume SATUSEHAT] Token generation failed.');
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

// ---------- Permintaan HTTP ke /fhir-r4/v1/EpisodeOfCare; mengembalikan [kode HTTP, body JSON, body mentah] ----------
function eocResumeSatusehatRequest(array $context, string $method, string $path = '', ?array $body = null): array
{
    $curl = curl_init();
    $options = [
        CURLOPT_URL            => $context['baseUrl'] . '/fhir-r4/v1/EpisodeOfCare' . $path,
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
        error_log('[EOC Resume SATUSEHAT] Request failed: ' . $curlError);
        throw new UnexpectedValueException('Unable to reach SATUSEHAT right now.');
    }
    if ($httpCode < 200 || $httpCode >= 300) {
        error_log('[EOC Resume SATUSEHAT] ' . $method . ' HTTP ' . $httpCode . ': ' . substr((string) $response, 0, 500));
    }
    $decoded = json_decode((string) $response, true);
    return [$httpCode, is_array($decoded) ? $decoded : [], (string) $response];
}

// ---------- Respons SATUSEHAT apa adanya untuk ditampilkan (JSON rapi, atau teks mentah) ----------
function eocResumeRawResponse(array $body, string $raw): string
{
    if ($body) {
        return (string) json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    $raw = trim($raw);
    return $raw !== '' ? mb_substr($raw, 0, 5000, 'UTF-8') : '(empty response body)';
}

// ---------- Pesan singkat dari OperationOutcome / fault SATUSEHAT ----------
function eocResumeErrorMessage(int $httpCode, array $body): string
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

// ---------- Kirim episode of care (POST baru atau PUT bila sudah memiliki ID, K11) ----------
// Mengembalikan ['ok' => bool, 'id' => string, 'message' => string, 'http_code' => int, 'response' => string, 'missing' => array].
function eocResumeSend(int $id): array
{
    global $Conn;
    $record = eocResumeGetRecord($id);
    if (!$record) {
        return ['ok' => false, 'message' => 'The episode of care record was not found.'];
    }
    $missing = eocResumeMissing($record);
    if ($missing) {
        return ['ok' => false, 'message' => 'The data is not complete for SATUSEHAT.', 'missing' => $missing];
    }
    try {
        $context = eocResumeSatusehatContext();
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }
    if ($context['organizationId'] === '') {
        return ['ok' => false, 'message' => 'The active SATUSEHAT credential has no organization ID.'];
    }

    $resource = eocResumeResource($record, $context['organizationId']);
    $existingId = trim((string) ($record['satuSehatCode'] ?? ''));
    $path = '';
    if ($existingId !== '') {
        $resource['id'] = $existingId;
        $path = '/' . rawurlencode($existingId);
    }
    try {
        [$httpCode, $body, $raw] = eocResumeSatusehatRequest($context, $existingId !== '' ? 'PUT' : 'POST', $path, $resource);
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }
    if (($httpCode !== 200 && $httpCode !== 201) || ($body['resourceType'] ?? '') !== 'EpisodeOfCare' || empty($body['id'])) {
        return [
            'ok'        => false,
            'message'   => eocResumeErrorMessage($httpCode, $body),
            'http_code' => $httpCode,
            'response'  => eocResumeRawResponse($body, $raw),
        ];
    }
    $episodeId = mb_substr((string) $body['id'], 0, 255, 'UTF-8');
    $Conn->prepare('UPDATE episode_of_care SET satuSehatCode = :code WHERE episodeOfCareId = :id')
        ->execute([':code' => $episodeId, ':id' => $id]);
    return ['ok' => true, 'id' => $episodeId];
}

// ====================================================================
// RENDER FRAGMEN
// ====================================================================

// ---------- Menampilkan baris label/nilai (nilai sudah aman HTML) ----------
function eocResumeRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . eocResumeEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

// ---------- Judul segmen ----------
function eocResumeRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . eocResumeEscape($title) . '</h6>';
}

// ---------- Informasi referensi episode of care (tipe tersimpan) ----------
function eocResumeRenderReference(array $data): void
{
    eocResumeRenderSection('Informasi Referensi Episode Of Care');
    $name = eocResumeText($data['referenceName']);
    if (empty($data['referenceId'])) {
        $name .= ' <small class="text-muted">(referensi sudah dihapus; nama dari data episode of care)</small>';
    }
    eocResumeRenderRows([
        'Nama'     => $name,
        'Kategori' => eocResumeText($data['referenceCategory'] ?? null),
        'Kode'     => eocResumeText($data['episodeOfCareTypeCode']),
        'Display'  => eocResumeText($data['episodeOfCareTypeDisplay']),
        'System'   => eocResumeText($data['episodeOfCareTypeSystem']),
    ]);
}

// ---------- Informasi episode of care (kode, periode, status, ID SATUSEHAT) ----------
function eocResumeRenderEpisode(array $data): void
{
    eocResumeRenderSection('Informasi Episode Of Care');
    eocResumeRenderRows([
        'Kode Lokal'          => eocResumeText($data['episodeOfCareCode']),
        'Tanggal Mulai'       => eocResumeEscape(eocResumeFormatDay($data['episodeOfCareStart'])),
        'Tanggal Selesai'     => eocResumeEscape(eocResumeFormatDay($data['episodeOfCareEnd'])),
        'Status'              => eocResumeStatusBadge($data['episodeOfCareStatus']),
        'Diagnosis'           => eocResumeEscape(eocResumeDiagnosisLabel($data)),
        'Tenaga Medis'        => eocResumeText($data['personelName']),
        'Kunjungan Terikat'   => eocResumeEscape((string) (int) ($data['linkedCount'] ?? 0)),
        'ID Episode Of Care'  => trim((string) ($data['satuSehatCode'] ?? '')) !== ''
            ? '<span class="text-success">' . eocResumeEscape($data['satuSehatCode']) . '</span>'
            : '-',
    ]);
}

// ---------- Ringkasan pasien, kunjungan awal, referensi, dan EOC (dipakai kirim) ----------
function eocResumeRenderSummary(array $data): void
{
    eocResumeRenderSection('Informasi Pasien');
    eocResumeRenderRows([
        'No.RM'       => eocResumeText($data['noMedicalRecord']),
        'Nama Pasien' => eocResumeText($data['patientName']),
    ]);
    eocResumeRenderSection('Informasi Kunjungan Awal');
    eocResumeRenderRows([
        'Kode Kunjungan'    => eocResumeText($data['EncounterCode']),
        'Tanggal Kunjungan' => eocResumeEscape(eocResumeEncounterLabel($data['registrationDatetime'], $data['destination'])),
    ]);
    eocResumeRenderReference($data);
    eocResumeRenderEpisode($data);
}
