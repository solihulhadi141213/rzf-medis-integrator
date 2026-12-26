<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur rekam medis Condition Resume (tabel `diagnosis`):
 * daftar pilihan, format tampilan, akses data, validasi, dan integrasi resource Condition SATUSEHAT.
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// ====================================================================
// DAFTAR PILIHAN (ENUM TABEL diagnosis)
// ====================================================================

// ---------- Kategori diagnosis (nilai simpan => label) ----------
function conditionCategories(): array
{
    return [
        'Admission'    => 'Diagnosis Masuk (Admission)',
        'Provisional'  => 'Diagnosis Awal (Provisional)',
        'Primary'      => 'Diagnosis Utama (Primary)',
        'Secondary'    => 'Diagnosis Sekunder (Secondary)',
        'Working'      => 'Diagnosis Kerja (Working)',
        'Differential' => 'Diagnosis Banding (Differential)',
        'Final'        => 'Diagnosis Akhir (Final)',
    ];
}

// ---------- Status kasus ----------
function conditionCaseStatuses(): array
{
    return ['Baru' => 'Baru', 'Lama' => 'Lama', 'Kambuh' => 'Kambuh', 'Kronis' => 'Kronis'];
}

// ---------- Status kepastian (nilai simpan => label) ----------
function conditionCertaintyStatuses(): array
{
    return ['Provisional' => 'Sementara (Provisional)', 'Final' => 'Tetap (Final)'];
}

// ---------- Versi ICD yang sah menurut enum tabel ----------
function conditionIcdVersions(): array
{
    return ['ICD9', 'ICD10', 'ICD11'];
}

// ---------- Kategori tenaga medis yang boleh menegakkan diagnosis ----------
function conditionDoctorCategories(): array
{
    return ['Dokter Umum', 'Dokter Spesialis'];
}

// ---------- Tujuan kunjungan (sama dengan fitur Kunjungan) ----------
function conditionDestinations(): array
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

// ---------- System FHIR kode diagnosis per versi ICD ----------
// Dokumentasi SATUSEHAT Condition hanya menyebut system ICD-10; versi lain belum dapat dikirim.
function conditionIcdSystem(string $version): ?string
{
    return ['ICD10' => 'http://hl7.org/fhir/sid/icd-10'][$version] ?? null;
}

// ====================================================================
// HELPER UMUM (ESCAPE, AKSES, JSON, INPUT, CSRF)
// ====================================================================

function conditionEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function conditionHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function conditionAccountId(): ?int
{
    global $SessionIdAkses;
    return !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;
}

function conditionJson(array $payload, int $httpCode = 200): void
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

function conditionInput(string $key, ?array $source = null): string
{
    $source = $source ?? $_POST;
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// ---------- ID positif dari array sumber (0 bila tidak valid) ----------
function conditionPostId(string $key, ?array $source = null): int
{
    $source = $source ?? $_POST;
    $id = filter_var($source[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

function conditionCsrfToken(): string
{
    if (empty($_SESSION['csrf_condition_resume'])) {
        $_SESSION['csrf_condition_resume'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_condition_resume'];
}

function conditionRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_condition_resume'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        conditionJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ====================================================================
// FORMAT TAMPILAN
// ====================================================================

// ---------- Memotong teks maksimal 20 karakter, teks lengkap pada atribut title ----------
function conditionTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    $short = mb_strlen($text, 'UTF-8') <= $limit ? $text : mb_substr($text, 0, $limit, 'UTF-8') . '...';
    return '<span title="' . conditionEscape($text) . '">' . conditionEscape($short) . '</span>';
}

// ---------- Teks aman HTML, '-' bila kosong ----------
function conditionText($value): string
{
    $text = trim((string) ($value ?? ''));
    return conditionEscape($text !== '' ? $text : '-');
}

function conditionLabel(array $options, $value): string
{
    $value = (string) ($value ?? '');
    return $value === '' ? '-' : ($options[$value] ?? $value);
}

function conditionDestinationLabel($code): string
{
    return conditionLabel(conditionDestinations(), $code);
}

function conditionGenderLabel($gender): string
{
    return ['Male' => 'Laki-laki', 'Female' => 'Perempuan'][(string) $gender] ?? '-';
}

// ---------- Zona waktu pengguna ----------
function conditionUserTimezone(): DateTimeZone
{
    $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        return new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        return new DateTimeZone('UTC');
    }
}

// ---------- Waktu UTC tersimpan pada zona waktu pengguna ----------
function conditionFormatDate($value, string $format = 'd/m/Y H:i T'): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone(conditionUserTimezone())->format($format) : '-';
}

// ---------- Label kunjungan: tanggal (tujuan) ----------
function conditionEncounterLabel($registrationUtc, $destination): string
{
    return conditionFormatDate($registrationUtc) . ' (' . conditionDestinationLabel($destination) . ')';
}

function conditionFormatUser($name, $userId): string
{
    $name = trim((string) ($name ?? ''));
    if ($name !== '') {
        return $name;
    }
    return !empty($userId) ? 'Account #' . (int) $userId : '-';
}

// ---------- Nama dokter (record tenaga medis bisa sudah tidak ada) ----------
function conditionDoctorName(array $record): string
{
    $name = trim((string) ($record['doctorName'] ?? ''));
    return $name !== '' ? $name : '-';
}

// ====================================================================
// AKSES DATA
// ====================================================================

// ---------- SELECT lengkap satu diagnosis (pasien, kunjungan, dokter, ICD, akun) ----------
function conditionSelectSql(): string
{
    return 'SELECT d.*,
                p.noMedicalRecord, p.satuSehatCode AS patientIhs, p.nik AS patientNik, p.name AS patientName,
                p.gender AS patientGender, p.birthDate AS patientBirthDate,
                e.EncounterCode, e.satuSehatCode AS encounterIhs, e.registrationDatetime, e.destination, e.status AS encounterStatus,
                m.name AS doctorName, m.medicalPersonelCategory, m.id_practitioner, m.status AS doctorStatus,
                i.id_icd AS icdId, i.short_des AS icdShortDescription,
                creator.name AS createByName, updater.name AS updateByName
         FROM diagnosis d
         INNER JOIN patient p ON p.patientId = d.patientId
         INNER JOIN encounter e ON e.encounterId = d.encounterId
         LEFT JOIN medical_personel m ON m.medicalPersonelId = d.medicalPersonelId
         LEFT JOIN icd i ON i.kode = d.icdCode
         LEFT JOIN account creator ON creator.accountId = d.createBy
         LEFT JOIN account updater ON updater.accountId = d.updateBy';
}

function conditionGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(conditionSelectSql() . ' WHERE d.diagnosisId = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Mengambil data untuk fragmen HTML, berhenti bila tidak valid ----------
function conditionLoadForFragment(string $feature): array
{
    if (!conditionHasAccess($feature)) {
        echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
        exit;
    }
    $id = conditionPostId('diagnosisId');
    $record = null;
    if ($id > 0) {
        try {
            $record = conditionGetRecord($id);
        } catch (Throwable $exception) {
            error_log('[Condition Resume fragment] ' . $exception->getMessage());
            $record = null;
        }
    }
    if (!$record) {
        echo '<div class="alert alert-danger mb-0">Data diagnosis tidak ditemukan.</div>';
        exit;
    }
    return $record;
}

// ---------- Daftar kunjungan milik pasien (terbaru lebih dulu, semua status) ----------
function conditionPatientEncounters(int $patientId): array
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

// ---------- Versi ICD yang tersedia pada tabel icd (urut nama) ----------
function conditionAvailableIcdVersions(): array
{
    global $Conn;
    return $Conn->query('SELECT DISTINCT icd FROM icd ORDER BY icd ASC')->fetchAll(PDO::FETCH_COLUMN);
}

// ---------- Episode Perawatan yang memakai diagnosis (penghalang hapus) ----------
function conditionLinkedEpisodes(int $diagnosisId, bool $lock = false): array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT episodeOfCareId, episodeOfCareCode, episodeOfCareTypeDisplay, episodeOfCareStatus, episodeOfCareStart
         FROM episode_of_care WHERE diagnosisId = :id ORDER BY episodeOfCareId ASC' . ($lock ? ' FOR UPDATE' : '')
    );
    $stmt->execute([':id' => $diagnosisId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------- Teks satu Episode Perawatan untuk pesan penolakan hapus ----------
function conditionEpisodeText(array $episode): string
{
    $start = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($episode['episodeOfCareStart'] ?? ''));
    return 'Episode of Care ' . $episode['episodeOfCareCode']
        . ' (' . $episode['episodeOfCareTypeDisplay'] . ', ' . $episode['episodeOfCareStatus']
        . ($start ? ', start ' . $start->format('d/m/Y') : '') . ')';
}

// ====================================================================
// FILTER DAN URUTAN TABEL
// ====================================================================

function conditionBuildFilter(array $source): array
{
    $where  = [];
    $params = [];

    $keyword = mb_substr(conditionInput('keyword', $source), 0, 255, 'UTF-8');
    if ($keyword !== '') {
        $searchColumns = [
            'noMedicalRecord' => 'p.noMedicalRecord',
            'patientName'     => 'p.name',
            'doctorName'      => 'm.name',
            'icdCode'         => 'd.icdCode',
            'icdDescription'  => 'd.icdDescription',
            'idCondition'     => 'd.idCondition',
        ];
        $basis = conditionInput('keyword_by', $source);
        $columns = isset($searchColumns[$basis]) ? [$searchColumns[$basis]] : array_values($searchColumns);
        $like = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $parts = [];
        foreach ($columns as $index => $column) {
            $parts[] = 'LOWER(COALESCE(' . $column . ", '')) LIKE :keyword" . $index;
            $params[':keyword' . $index] = $like;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }

    // Filter enum hanya menerima nilai yang sah
    $enumFilters = [
        'category'        => ['d.category', array_keys(conditionCategories())],
        'caseStatus'      => ['d.caseStatus', array_keys(conditionCaseStatuses())],
        'certaintyStatus' => ['d.certaintyStatus', array_keys(conditionCertaintyStatuses())],
        'icdVersion'      => ['d.icdVersion', conditionIcdVersions()],
    ];
    foreach ($enumFilters as $field => [$column, $allowed]) {
        $value = conditionInput($field, $source);
        if ($value !== '' && in_array($value, $allowed, true)) {
            $where[] = $column . ' = :' . $field;
            $params[':' . $field] = $value;
        }
    }

    $sent = conditionInput('satusehat_status', $source);
    if ($sent === 'sent') {
        $where[] = "COALESCE(d.idCondition, '') <> ''";
    } elseif ($sent === 'unsent') {
        $where[] = "COALESCE(d.idCondition, '') = ''";
    }
    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

// ---------- Urutan data (default diagnosisId terbaru) ----------
function conditionBuildOrder(array $source): string
{
    $columns = [
        'noMedicalRecord'      => 'p.noMedicalRecord',
        'patientName'          => 'p.name',
        'registrationDatetime' => 'e.registrationDatetime',
        'doctorName'           => 'm.name',
        'category'             => 'd.category',
        'icdCode'              => 'd.icdCode',
        'caseStatus'           => 'd.caseStatus',
        'certaintyStatus'      => 'd.certaintyStatus',
        'idCondition'          => 'd.idCondition',
    ];
    $orderBy   = $columns[conditionInput('OrderBy', $source)] ?? 'd.diagnosisId';
    $direction = strtoupper(conditionInput('ShortBy', $source)) === 'ASC' ? 'ASC' : 'DESC';
    return ' ORDER BY ' . $orderBy . ' ' . $direction . ', d.diagnosisId DESC';
}

// ---------- JOIN standar untuk tabel ----------
function conditionJoinSql(): string
{
    return ' FROM diagnosis d
             INNER JOIN patient p ON p.patientId = d.patientId
             INNER JOIN encounter e ON e.encounterId = d.encounterId
             LEFT JOIN medical_personel m ON m.medicalPersonelId = d.medicalPersonelId';
}

// ====================================================================
// VALIDASI DATA DIAGNOSIS (TAMBAH DAN EDIT)
// ====================================================================

// ---------- Validasi lengkap; mengembalikan data siap simpan ----------
// $existing berisi data tersimpan saat edit (pasien dan kunjungan diambil dari sana, bukan dari input).
// Melempar InvalidArgumentException dengan pesan yang aman ditampilkan.
function conditionValidate(?array $existing, bool $sendSatusehat): array
{
    global $Conn;
    $data = [];
    $excludeId = $existing ? (int) $existing['diagnosisId'] : 0;

    // ---------- Pasien dan kunjungan (tetap saat edit) ----------
    if ($existing) {
        $data['patientId'] = (int) $existing['patientId'];
        $data['encounterId'] = (int) $existing['encounterId'];
    } else {
        $data['patientId'] = conditionPostId('patientId');
        if ($data['patientId'] < 1) {
            throw new InvalidArgumentException('Patient is required.');
        }
        $data['encounterId'] = conditionPostId('encounterId');
        if ($data['encounterId'] < 1) {
            throw new InvalidArgumentException('Visit is required.');
        }
        $encounterStmt = $Conn->prepare('SELECT 1 FROM encounter WHERE encounterId = :encounterId AND patientId = :patientId LIMIT 1');
        $encounterStmt->execute([':encounterId' => $data['encounterId'], ':patientId' => $data['patientId']]);
        if (!$encounterStmt->fetchColumn()) {
            throw new InvalidArgumentException('The selected visit does not belong to the selected patient.');
        }
    }

    // ---------- Dokter (kategori dokter, bukan berstatus dihapus; dokter lama tetap diterima saat edit) ----------
    $data['medicalPersonelId'] = conditionPostId('medicalPersonelId');
    if ($data['medicalPersonelId'] < 1) {
        throw new InvalidArgumentException('Doctor is required.');
    }
    $keepsDoctor = $existing && (int) ($existing['medicalPersonelId'] ?? 0) === $data['medicalPersonelId'];
    if (!$keepsDoctor) {
        $doctorStmt = $Conn->prepare(
            'SELECT 1 FROM medical_personel
             WHERE medicalPersonelId = :id AND COALESCE(status, 1) <> 0
               AND medicalPersonelCategory IN (\'Dokter Umum\', \'Dokter Spesialis\') LIMIT 1'
        );
        $doctorStmt->execute([':id' => $data['medicalPersonelId']]);
        if (!$doctorStmt->fetchColumn()) {
            throw new InvalidArgumentException('The selected doctor was not found or is not a registered doctor.');
        }
    }

    // ---------- Kategori, status kasus, status kepastian ----------
    $data['category'] = conditionInput('category');
    if (!isset(conditionCategories()[$data['category']])) {
        throw new InvalidArgumentException('Diagnosis category is required.');
    }
    $data['caseStatus'] = conditionInput('caseStatus');
    if (!isset(conditionCaseStatuses()[$data['caseStatus']])) {
        throw new InvalidArgumentException('Case status is required.');
    }
    $data['certaintyStatus'] = conditionInput('certaintyStatus');
    if (!isset(conditionCertaintyStatuses()[$data['certaintyStatus']])) {
        throw new InvalidArgumentException('Certainty status is required.');
    }

    // ---------- Versi dan kode ICD (data ICD diambil dari database, bukan dari input) ----------
    $version = conditionInput('icdVersion');
    if (!in_array($version, conditionIcdVersions(), true)) {
        throw new InvalidArgumentException('ICD version is required.');
    }
    $icdId = conditionPostId('icdId');
    if ($icdId < 1) {
        throw new InvalidArgumentException('Diagnosis code is required.');
    }
    $icdStmt = $Conn->prepare('SELECT kode, long_des, icd FROM icd WHERE id_icd = :id LIMIT 1');
    $icdStmt->execute([':id' => $icdId]);
    $icd = $icdStmt->fetch(PDO::FETCH_ASSOC);
    if (!$icd) {
        throw new InvalidArgumentException('The selected diagnosis code was not found.');
    }
    if ((string) $icd['icd'] !== $version) {
        throw new InvalidArgumentException('The selected diagnosis code does not belong to ' . $version . '.');
    }
    if (mb_strlen((string) $icd['kode'], 'UTF-8') > 20) {
        throw new InvalidArgumentException('The selected diagnosis code is longer than 20 characters.');
    }
    $data['icdVersion'] = $version;
    $data['icdCode'] = (string) $icd['kode'];
    $data['icdDescription'] = (string) $icd['long_des'];

    // ---------- Keterangan dokter ----------
    $text = conditionInput('diagnosisText');
    if (mb_strlen($text, 'UTF-8') > 2000) {
        throw new InvalidArgumentException('Doctor note must not exceed 2000 characters.');
    }
    $data['diagnosisText'] = $text !== '' ? $text : null;

    // ---------- ID Condition manual (dikosongkan bila dikirim ke SATUSEHAT) ----------
    $code = $sendSatusehat ? '' : conditionInput('idCondition');
    if ($code !== '') {
        if (!preg_match('/^[A-Za-z0-9\-]{1,50}$/', $code)) {
            throw new InvalidArgumentException('Condition ID may only contain letters, numbers, and hyphens (max 50 characters).');
        }
        $used = $Conn->prepare('SELECT 1 FROM diagnosis WHERE idCondition = :code AND diagnosisId <> :id LIMIT 1');
        $used->execute([':code' => $code, ':id' => $excludeId]);
        if ($used->fetchColumn()) {
            throw new InvalidArgumentException('Condition ID "' . $code . '" is already used by another record.');
        }
    }
    $data['idCondition'] = $code !== '' ? $code : null;
    return $data;
}

// ---------- Duplikat: pasien, kunjungan, dokter, kode ICD, dan kategori sama pada hari yang sama ----------
// Hari dihitung dari $createAtUtc pada zona waktu pengguna (00:00–23:59), dibandingkan dalam UTC.
function conditionFindDuplicate(array $data, string $createAtUtc, int $excludeId = 0): ?array
{
    global $Conn;
    $created = new DateTimeImmutable($createAtUtc, new DateTimeZone('UTC'));
    $dayStart = new DateTimeImmutable($created->setTimezone(conditionUserTimezone())->format('Y-m-d'), conditionUserTimezone());
    $utc = new DateTimeZone('UTC');
    $stmt = $Conn->prepare(
        'SELECT diagnosisId, createAt FROM diagnosis
         WHERE patientId = :patientId AND encounterId = :encounterId AND medicalPersonelId = :doctorId
           AND icdCode = :icdCode AND category = :category AND diagnosisId <> :excludeId
           AND createAt >= :dayStart AND createAt < :dayEnd
         LIMIT 1'
    );
    $stmt->execute([
        ':patientId'   => $data['patientId'],
        ':encounterId' => $data['encounterId'],
        ':doctorId'    => $data['medicalPersonelId'],
        ':icdCode'     => $data['icdCode'],
        ':category'    => $data['category'],
        ':excludeId'   => $excludeId,
        ':dayStart'    => $dayStart->setTimezone($utc)->format('Y-m-d H:i:s'),
        ':dayEnd'      => $dayStart->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s'),
    ]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function conditionDuplicateMessage(array $duplicate, array $data): string
{
    return 'This doctor already recorded diagnosis ' . $data['icdCode'] . ' (' . $data['category'] . ') for this patient and visit on '
        . conditionFormatDate($duplicate['createAt'], 'd/m/Y') . ' (record #' . (int) $duplicate['diagnosisId'] . ').';
}

// ---------- Kunci per kunjungan agar dua penyimpanan bersamaan tidak sama-sama lolos cek duplikat ----------
function conditionAcquireLock(string $name, int $timeout = 5): bool
{
    global $Conn;
    try {
        return (int) $Conn->query('SELECT GET_LOCK(' . $Conn->quote($name) . ', ' . $timeout . ')')->fetchColumn() === 1;
    } catch (Throwable $exception) {
        error_log('[Condition Resume lock] ' . $exception->getMessage());
        return false;
    }
}

function conditionReleaseLock(string $name): void
{
    global $Conn;
    try {
        $Conn->query('SELECT RELEASE_LOCK(' . $Conn->quote($name) . ')');
    } catch (Throwable $exception) {
        error_log('[Condition Resume unlock] ' . $exception->getMessage());
    }
}

// ---------- Kolom yang ditulis saat insert/update ----------
function conditionWritableColumns(): array
{
    return [
        'patientId', 'encounterId', 'idCondition', 'medicalPersonelId', 'category',
        'icdVersion', 'icdCode', 'icdDescription', 'diagnosisText', 'caseStatus', 'certaintyStatus',
    ];
}

function conditionWritableParameters(array $data): array
{
    $parameters = [];
    foreach (conditionWritableColumns() as $column) {
        $parameters[':' . $column] = $data[$column] ?? null;
    }
    return $parameters;
}

// ====================================================================
// SATUSEHAT: RESOURCE CONDITION
// ====================================================================

// ---------- Organization ID dari kredensial SATUSEHAT aktif (tanpa membuat token) ----------
function conditionActiveOrganizationId(): string
{
    global $Conn;
    try {
        return trim((string) $Conn->query('SELECT organizationId FROM satusehat WHERE status = 1 LIMIT 1')->fetchColumn());
    } catch (Throwable $exception) {
        error_log('[Condition Resume organization] ' . $exception->getMessage());
        return '';
    }
}

// ---------- Waktu UTC tersimpan menjadi format FHIR (ISO 8601) ----------
function conditionFhirDateTime($utc): string
{
    try {
        return (new DateTimeImmutable((string) $utc, new DateTimeZone('UTC')))->format('Y-m-d\TH:i:sP');
    } catch (Throwable $exception) {
        return '';
    }
}

// ---------- Daftar kekurangan data sebelum dikirim ke SATUSEHAT (kosong = siap) ----------
function conditionMissing(array $record): array
{
    $missing = [];
    $empty = static fn($value): bool => trim((string) ($value ?? '')) === '';
    if ($empty($record['patientIhs'] ?? null)) {
        $missing[] = 'The patient has no IHS ID yet.';
    }
    if ($empty($record['encounterIhs'] ?? null)) {
        $missing[] = 'The visit has no SATUSEHAT Encounter ID yet. Send the visit through Encounter Resume first.';
    }
    if ($empty($record['id_practitioner'] ?? null)) {
        $missing[] = 'The doctor has no SATUSEHAT practitioner ID.';
    }
    if (conditionIcdSystem((string) ($record['icdVersion'] ?? '')) === null) {
        $missing[] = 'ICD version ' . ($record['icdVersion'] ?? '-') . ' is not supported by the SATUSEHAT Condition resource yet (only ICD10).';
    }
    if (conditionActiveOrganizationId() === '') {
        $missing[] = 'There is no active SATUSEHAT credential with an Organization ID.';
    }
    return $missing;
}

// ---------- Menyusun resource Condition dari data tersimpan ----------
function conditionResource(array $record, string $organizationId, string $verification = ''): array
{
    $verification = $verification !== '' ? $verification : ((string) $record['certaintyStatus'] === 'Final' ? 'confirmed' : 'provisional');
    $resource = [
        'resourceType'       => 'Condition',
        'identifier'         => [[
            'system' => 'http://sys-ids.kemkes.go.id/condition/' . $organizationId,
            'value'  => (string) $record['diagnosisId'],
        ]],
        'clinicalStatus'     => [
            'coding' => [[
                'system'  => 'http://terminology.hl7.org/CodeSystem/condition-clinical',
                'code'    => 'active',
                'display' => 'Active',
            ]],
        ],
        'verificationStatus' => [
            'coding' => [[
                'system' => 'http://terminology.hl7.org/CodeSystem/condition-ver-status',
                'code'   => $verification,
            ]],
        ],
        'category'           => [[
            'coding' => [[
                'system'  => 'http://terminology.hl7.org/CodeSystem/condition-category',
                'code'    => 'encounter-diagnosis',
                'display' => 'Encounter Diagnosis',
            ]],
        ]],
        'code'               => [
            'coding' => [[
                'system'  => (string) (conditionIcdSystem((string) $record['icdVersion']) ?? ''),
                'code'    => (string) $record['icdCode'],
                'display' => (string) $record['icdDescription'],
            ]],
        ],
        'subject'            => ['reference' => 'Patient/' . $record['patientIhs'], 'display' => (string) $record['patientName']],
        'encounter'          => ['reference' => 'Encounter/' . $record['encounterIhs']],
        'recorder'           => ['reference' => 'Practitioner/' . $record['id_practitioner'], 'display' => conditionDoctorName($record)],
        'recordedDate'       => conditionFhirDateTime($record['createAt']),
    ];
    if (trim((string) ($record['diagnosisText'] ?? '')) !== '') {
        $resource['note'] = [['text' => (string) $record['diagnosisText']]];
    }
    return $resource;
}

// ---------- Token, base URL, dan organisasi dari kredensial SATUSEHAT aktif ----------
function conditionSatusehatContext(): array
{
    global $Conn;
    $tokenResult = generateTokenSatusehat($Conn);
    if (($tokenResult['status'] ?? '') !== 'success') {
        error_log('[Condition Resume SATUSEHAT] Token generation failed.');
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

// ---------- Permintaan HTTP ke /fhir-r4/v1/Condition; mengembalikan [kode HTTP, body JSON, body mentah] ----------
function conditionSatusehatRequest(array $context, string $method, string $path = '', ?array $body = null): array
{
    $curl = curl_init();
    $options = [
        CURLOPT_URL            => $context['baseUrl'] . '/fhir-r4/v1/Condition' . $path,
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
        error_log('[Condition Resume SATUSEHAT] Request failed: ' . $curlError);
        throw new UnexpectedValueException('Unable to reach SATUSEHAT right now.');
    }
    if ($httpCode < 200 || $httpCode >= 300) {
        error_log('[Condition Resume SATUSEHAT] ' . $method . ' HTTP ' . $httpCode . ': ' . substr((string) $response, 0, 500));
    }
    $decoded = json_decode((string) $response, true);
    return [$httpCode, is_array($decoded) ? $decoded : [], (string) $response];
}

// ---------- Respons SATUSEHAT apa adanya untuk ditampilkan (JSON rapi, atau teks mentah) ----------
function conditionRawResponse(array $body, string $raw): string
{
    if ($body) {
        return (string) json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    $raw = trim($raw);
    return $raw !== '' ? mb_substr($raw, 0, 5000, 'UTF-8') : '(empty response body)';
}

// ---------- Pesan singkat dari OperationOutcome / fault SATUSEHAT ----------
function conditionErrorMessage(int $httpCode, array $body): string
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

// ---------- Kirim diagnosis (POST baru atau PUT bila sudah memiliki ID) ----------
// Mengembalikan ['ok' => bool, 'id' => string, 'message' => string, 'http_code' => int, 'response' => string, 'missing' => array].
function conditionSend(int $id): array
{
    global $Conn;
    $record = conditionGetRecord($id);
    if (!$record) {
        return ['ok' => false, 'message' => 'The diagnosis was not found.'];
    }
    $missing = conditionMissing($record);
    if ($missing) {
        return ['ok' => false, 'message' => 'The data is not complete for SATUSEHAT.', 'missing' => $missing];
    }
    try {
        $context = conditionSatusehatContext();
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }
    if ($context['organizationId'] === '') {
        return ['ok' => false, 'message' => 'The active SATUSEHAT credential has no organization ID.'];
    }

    $resource = conditionResource($record, $context['organizationId']);
    $existingId = trim((string) ($record['idCondition'] ?? ''));
    $path = '';
    if ($existingId !== '') {
        $resource['id'] = $existingId;
        $path = '/' . rawurlencode($existingId);
    }
    try {
        [$httpCode, $body, $raw] = conditionSatusehatRequest($context, $existingId !== '' ? 'PUT' : 'POST', $path, $resource);
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }
    if (($httpCode !== 200 && $httpCode !== 201) || ($body['resourceType'] ?? '') !== 'Condition' || empty($body['id'])) {
        return [
            'ok'        => false,
            'message'   => conditionErrorMessage($httpCode, $body),
            'http_code' => $httpCode,
            'response'  => conditionRawResponse($body, $raw),
        ];
    }
    $conditionId = mb_substr((string) $body['id'], 0, 50, 'UTF-8');
    $Conn->prepare('UPDATE diagnosis SET idCondition = :code WHERE diagnosisId = :id')
        ->execute([':code' => $conditionId, ':id' => $id]);
    return ['ok' => true, 'id' => $conditionId];
}

// ====================================================================
// RENDER FRAGMEN
// ====================================================================

// ---------- Menampilkan baris label/nilai (nilai sudah aman HTML) ----------
function conditionRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . conditionEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

// ---------- Judul segmen ----------
function conditionRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . conditionEscape($title) . '</h6>';
}

// ---------- Ringkasan pasien, kunjungan, dan diagnosis (dipakai detail, hapus, dan kirim) ----------
function conditionRenderSummary(array $data): void
{
    conditionRenderSection('Informasi Pasien');
    conditionRenderRows([
        'No.RM'       => conditionText($data['noMedicalRecord']),
        'Nama Pasien' => conditionText($data['patientName']),
    ]);
    conditionRenderSection('Informasi Kunjungan');
    conditionRenderRows([
        'Kode Kunjungan'    => conditionText($data['EncounterCode']),
        'Tanggal Kunjungan' => conditionEscape(conditionEncounterLabel($data['registrationDatetime'], $data['destination'])),
    ]);
    conditionRenderSection('Informasi Diagnosis');
    conditionRenderRows([
        'Waktu Diagnosis' => conditionEscape(conditionFormatDate($data['createAt'])),
        'Dokter'          => conditionEscape(conditionDoctorName($data)),
        'Kategori'        => conditionEscape(conditionLabel(conditionCategories(), $data['category'])),
        'Kode ICD'        => conditionEscape($data['icdVersion'] . ' – ' . $data['icdCode']),
        'Deskripsi'       => conditionText($data['icdDescription']),
        'Status Kasus'    => conditionText($data['caseStatus']),
        'Kepastian'       => conditionEscape(conditionLabel(conditionCertaintyStatuses(), $data['certaintyStatus'])),
        'ID Condition'    => conditionText($data['idCondition']),
    ]);
}
