<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur rekam medis riwayat alergi pasien (tabel `allergy`).
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// ====================================================================
// DAFTAR PILIHAN (ENUM) SESUAI SKEMA
// ====================================================================

// ---------- Kategori alergen (nilai database => label) ----------
function allergyCategories(): array
{
    return [
        'Food'        => 'Makanan (Food)',
        'Medication'  => 'Obat (Medication)',
        'Environment' => 'Lingkungan (Environment)',
        'Biologic'    => 'Biologis (Biologic)',
    ];
}

// ---------- Status klinis (kode => [label, display FHIR, kelas badge]) ----------
function allergyClinicalStatuses(): array
{
    return [
        'active'   => ['Aktif', 'Active', 'text-bg-danger'],
        'inactive' => ['Tidak Aktif', 'Inactive', 'text-bg-secondary'],
        'resolved' => ['Sembuh', 'Resolved', 'text-bg-success'],
    ];
}

// ---------- Status verifikasi (kode => [label, display FHIR, kelas badge]) ----------
function allergyVerificationStatuses(): array
{
    return [
        'unconfirmed'      => ['Belum Dikonfirmasi', 'Unconfirmed', 'text-bg-warning'],
        'presumed'         => ['Dugaan', 'Presumed', 'text-bg-info'],
        'confirmed'        => ['Terkonfirmasi', 'Confirmed', 'text-bg-success'],
        'refuted'          => ['Dibantah', 'Refuted', 'text-bg-secondary'],
        'entered-in-error' => ['Salah Input', 'Entered in Error', 'text-bg-dark'],
    ];
}

// ---------- Tujuan kunjungan (sama dengan fitur Kunjungan) ----------
function allergyDestinations(): array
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

// ====================================================================
// HELPER UMUM (ESCAPE, AKSES, JSON, INPUT, CSRF)
// ====================================================================

function allergyEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function allergyHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function allergyAccountId(): ?int
{
    global $SessionIdAkses;
    return !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;
}

function allergyJson(array $payload, int $httpCode = 200): void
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

function allergyInput(string $key, ?array $source = null): string
{
    $source = $source ?? $_POST;
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function allergyCsrfToken(): string
{
    if (empty($_SESSION['csrf_allergy'])) {
        $_SESSION['csrf_allergy'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_allergy'];
}

function allergyRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_allergy'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        allergyJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ---------- ID positif dari array input (0 bila tidak valid) ----------
function allergyPostId(string $key, ?array $source = null): int
{
    $source = $source ?? $_POST;
    $id = filter_var($source[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

// ---------- Validasi URL http/https ----------
function allergyIsUrl(string $value): bool
{
    return filter_var($value, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower((string) parse_url($value, PHP_URL_SCHEME)), ['http', 'https'], true);
}

// ====================================================================
// FORMAT TAMPILAN
// ====================================================================

// ---------- Memotong teks maksimal 20 karakter, teks lengkap pada atribut title ----------
function allergyTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    $shown = mb_strlen($text, 'UTF-8') <= $limit ? $text : mb_substr($text, 0, $limit, 'UTF-8') . '...';
    return '<span title="' . allergyEscape($text) . '">' . allergyEscape($shown) . '</span>';
}

function allergyText($value): string
{
    $text = trim((string) ($value ?? ''));
    return allergyEscape($text !== '' ? $text : '-');
}

function allergyClinicalBadge($status): string
{
    $item = allergyClinicalStatuses()[(string) $status] ?? [(string) $status, (string) $status, 'text-bg-secondary'];
    return '<span class="badge ' . $item[2] . '">' . allergyEscape($item[0]) . '</span>';
}

function allergyVerificationBadge($status): string
{
    $item = allergyVerificationStatuses()[(string) $status] ?? [(string) $status, (string) $status, 'text-bg-secondary'];
    return '<span class="badge ' . $item[2] . '">' . allergyEscape($item[0]) . '</span>';
}

function allergyCategoryLabel($category): string
{
    return allergyCategories()[(string) $category] ?? (string) $category;
}

function allergyDestinationLabel($code): string
{
    $code = (string) ($code ?? '');
    return $code === '' ? '-' : (allergyDestinations()[$code] ?? $code);
}

function allergyGenderLabel($gender): string
{
    return ['Male' => 'Laki-laki', 'Female' => 'Perempuan'][(string) $gender] ?? '-';
}

// ---------- Zona waktu pengguna dan format waktu dari UTC ----------
function allergyUserTimezone(): DateTimeZone
{
    $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        return new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        return new DateTimeZone('UTC');
    }
}

function allergyFormatDate($value, string $format = 'd/m/Y H:i T'): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone(allergyUserTimezone())->format($format) : '-';
}

function allergyFormatUser($name, $userId): string
{
    $name = trim((string) ($name ?? ''));
    if ($name !== '') {
        return $name;
    }
    return !empty($userId) ? 'Account #' . (int) $userId : '-';
}

// ---------- Usia dari tanggal lahir sampai tanggal acuan (Hari/Bulan/Tahun, sama dengan fitur Pasien) ----------
function allergyAge($birthDate, ?DateTimeImmutable $reference = null): string
{
    $birth = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($birthDate ?? ''));
    if (!$birth) {
        return '-';
    }
    $reference = $reference ?? new DateTimeImmutable('today', allergyUserTimezone());
    $referenceDate = new DateTimeImmutable($reference->format('Y-m-d'));
    if ($birth > $referenceDate) {
        return '-';
    }
    $diff = $birth->diff($referenceDate);
    if ($diff->y < 1 && $diff->m < 1) {
        return $diff->days . ' Hari';
    }
    if ($diff->y < 1) {
        return $diff->m . ' Bulan';
    }
    return $diff->y . ' Tahun';
}

// ---------- Usia saat kunjungan (tanggal kunjungan pada zona waktu pengguna) ----------
function allergyAgeAtVisit($birthDate, $registrationUtc): string
{
    $registration = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) ($registrationUtc ?? ''), new DateTimeZone('UTC'));
    return $registration ? allergyAge($birthDate, $registration->setTimezone(allergyUserTimezone())) : '-';
}

// ---------- Label kunjungan: tanggal (tujuan) ----------
function allergyEncounterLabel($registrationUtc, $destination): string
{
    return allergyFormatDate($registrationUtc) . ' (' . allergyDestinationLabel($destination) . ')';
}

// ====================================================================
// AKSES DATA
// ====================================================================

// ---------- Mengambil satu data alergi beserta pasien, kunjungan, dokter, dan akun ----------
function allergyGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT a.*,
                p.noMedicalRecord, p.satuSehatCode AS patientIhs, p.nik AS patientNik, p.name AS patientName,
                p.gender AS patientGender, p.birthDate AS patientBirthDate, p.medicalRecordStatus,
                e.EncounterCode, e.satuSehatCode AS encounterIhs, e.registrationDatetime, e.destination,
                m.medicalPersonelCode, m.id_practitioner, m.medicalPersonelCategory, m.name AS medicalPersonelName,
                creator.name AS createByName, updater.name AS updateByName
         FROM allergy a
         INNER JOIN patient p ON p.patientId = a.patientId
         LEFT JOIN encounter e ON e.encounterId = a.encounterId
         LEFT JOIN medical_personel m ON m.medicalPersonelId = a.medicalPersonelId
         LEFT JOIN account creator ON creator.accountId = a.createBy
         LEFT JOIN account updater ON updater.accountId = a.updateBy
         WHERE a.allergyId = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Mengambil data untuk fragmen HTML, berhenti bila tidak valid ----------
function allergyLoadForFragment(string $feature): array
{
    if (!allergyHasAccess($feature)) {
        echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
        exit;
    }
    $id = allergyPostId('allergyId');
    $record = null;
    if ($id > 0) {
        try {
            $record = allergyGetRecord($id);
        } catch (Throwable $exception) {
            error_log('[Allergy fragment] ' . $exception->getMessage());
            $record = null;
        }
    }
    if (!$record) {
        echo '<div class="alert alert-danger mb-0">Data alergi tidak ditemukan.</div>';
        exit;
    }
    return $record;
}

// ---------- Daftar kunjungan milik pasien (terbaru lebih dulu) ----------
function allergyPatientEncounters(int $patientId): array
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

// ---------- Kategori alergen distinct dari tabel allergen ----------
function allergyReferenceCategories(): array
{
    global $Conn;
    $rows = $Conn->query("SELECT DISTINCT allergenCategory FROM allergen ORDER BY FIELD(allergenCategory, 'Food', 'Medication', 'Environment', 'Biologic')")
        ->fetchAll(PDO::FETCH_COLUMN);
    return array_values(array_filter($rows, static function ($category): bool {
        return isset(allergyCategories()[(string) $category]);
    }));
}

// ====================================================================
// FILTER TABEL DAN EXPORT
// ====================================================================

// ---------- Menyusun WHERE dari parameter filter ----------
function allergyBuildFilter(array $source): array
{
    $where  = [];
    $params = [];

    $keyword = mb_substr(allergyInput('keyword', $source), 0, 255, 'UTF-8');
    if ($keyword !== '') {
        $like = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $parts = [];
        foreach (['p.noMedicalRecord', 'p.name', 'a.allergenName', 'a.allergenCode', 'a.satuSehatCode', 'm.name'] as $index => $column) {
            $parts[] = 'LOWER(COALESCE(' . $column . ", '')) LIKE :keyword" . $index;
            $params[':keyword' . $index] = $like;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }
    $category = allergyInput('category', $source);
    if (isset(allergyCategories()[$category])) {
        $where[] = 'a.allergenCategory = :category';
        $params[':category'] = $category;
    }
    $clinical = allergyInput('clinicalStatus', $source);
    if (isset(allergyClinicalStatuses()[$clinical])) {
        $where[] = 'a.clinicalStatus = :clinical';
        $params[':clinical'] = $clinical;
    }
    $verification = allergyInput('verificationStatus', $source);
    if (isset(allergyVerificationStatuses()[$verification])) {
        $where[] = 'a.verificationStatus = :verification';
        $params[':verification'] = $verification;
    }
    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

// ---------- Urutan data (default allergyId terbaru) ----------
function allergyBuildOrder(array $source): string
{
    $columns = [
        'noMedicalRecord'      => 'p.noMedicalRecord',
        'patientName'          => 'p.name',
        'registrationDatetime' => 'e.registrationDatetime',
        'allergenCategory'     => 'a.allergenCategory',
        'allergenName'         => 'a.allergenName',
        'clinicalStatus'       => 'a.clinicalStatus',
        'verificationStatus'   => 'a.verificationStatus',
    ];
    $orderBy   = $columns[allergyInput('OrderBy', $source)] ?? 'a.allergyId';
    $direction = strtoupper(allergyInput('ShortBy', $source)) === 'ASC' ? 'ASC' : 'DESC';
    return ' ORDER BY ' . $orderBy . ' ' . $direction . ', a.allergyId DESC';
}

// ---------- JOIN standar untuk tabel dan export ----------
function allergyJoinSql(): string
{
    return ' FROM allergy a
             INNER JOIN patient p ON p.patientId = a.patientId
             LEFT JOIN encounter e ON e.encounterId = a.encounterId
             LEFT JOIN medical_personel m ON m.medicalPersonelId = a.medicalPersonelId';
}

// ====================================================================
// VALIDASI DATA ALERGI (TAMBAH DAN EDIT)
// ====================================================================

// ---------- Validasi lengkap; mengembalikan data siap simpan ----------
// Melempar InvalidArgumentException dengan pesan yang aman ditampilkan.
function allergyValidateRecord(int $excludeId = 0, bool $sendSatusehat = false): array
{
    global $Conn;
    $data = [];

    // Pasien wajib dan harus terdaftar
    $data['patientId'] = allergyPostId('patientId');
    if ($data['patientId'] < 1) {
        throw new InvalidArgumentException('Patient is required.');
    }
    $patient = $Conn->prepare('SELECT 1 FROM patient WHERE patientId = :id LIMIT 1');
    $patient->execute([':id' => $data['patientId']]);
    if (!$patient->fetchColumn()) {
        throw new InvalidArgumentException('The selected patient was not found.');
    }

    // Kunjungan wajib (terikat dengan pasien) dan harus milik pasien yang dipilih
    $data['encounterId'] = allergyPostId('encounterId');
    if ($data['encounterId'] < 1) {
        throw new InvalidArgumentException('Visit is required.');
    }
    $encounter = $Conn->prepare('SELECT 1 FROM encounter WHERE encounterId = :id AND patientId = :patientId LIMIT 1');
    $encounter->execute([':id' => $data['encounterId'], ':patientId' => $data['patientId']]);
    if (!$encounter->fetchColumn()) {
        throw new InvalidArgumentException('The selected visit does not belong to the selected patient.');
    }

    // Dokter wajib dan harus terdaftar
    $data['medicalPersonelId'] = allergyPostId('medicalPersonelId');
    if ($data['medicalPersonelId'] < 1) {
        throw new InvalidArgumentException('Practitioner is required.');
    }
    $personel = $Conn->prepare('SELECT 1 FROM medical_personel WHERE medicalPersonelId = :id LIMIT 1');
    $personel->execute([':id' => $data['medicalPersonelId']]);
    if (!$personel->fetchColumn()) {
        throw new InvalidArgumentException('The selected practitioner was not found.');
    }

    // Enum kategori dan status
    $data['allergenCategory'] = allergyInput('allergenCategory');
    if (!isset(allergyCategories()[$data['allergenCategory']])) {
        throw new InvalidArgumentException('Allergen category must be Food, Medication, Environment, or Biologic.');
    }
    $data['clinicalStatus'] = allergyInput('clinicalStatus');
    if (!isset(allergyClinicalStatuses()[$data['clinicalStatus']])) {
        throw new InvalidArgumentException('Clinical status must be active, inactive, or resolved.');
    }
    $data['verificationStatus'] = allergyInput('verificationStatus');
    if (!isset(allergyVerificationStatuses()[$data['verificationStatus']])) {
        throw new InvalidArgumentException('Verification status must be unconfirmed, presumed, confirmed, refuted, or entered-in-error.');
    }

    // Teks wajib (NOT NULL) dan opsional sesuai panjang kolom
    $texts = [
        'allergenName'    => ['Allergen name', 255, true],
        'allergenCode'    => ['Allergen code', 255, true],
        'allergenDisplay' => ['Allergen display', 255, true],
        'allergenSystem'  => ['Allergen system', 65535, false],
        'satuSehatCode'   => ['Allergy ID', 255, false],
    ];
    foreach ($texts as $field => [$label, $limit, $required]) {
        $value = allergyInput($field);
        if ($value === '' && $required) {
            throw new InvalidArgumentException($label . ' is required.');
        }
        if (mb_strlen($value, 'UTF-8') > $limit) {
            throw new InvalidArgumentException($label . ' must not exceed ' . $limit . ' characters.');
        }
        $data[$field] = $value !== '' ? $value : null;
    }
    if ($data['allergenSystem'] !== null && !allergyIsUrl($data['allergenSystem'])) {
        throw new InvalidArgumentException('Allergen system must be a valid URL.');
    }
    $description = allergyInput('allergyDescription');
    if (mb_strlen($description, 'UTF-8') > 65535) {
        throw new InvalidArgumentException('Allergy description must not exceed 65535 characters.');
    }
    $data['allergyDescription'] = $description !== '' ? $description : null;

    // ID Allergy tidak diisi manual bila dikirim ke SATUSEHAT
    if ($sendSatusehat) {
        $data['satuSehatCode'] = null;
    }

    // allergenCode tidak boleh dobel pada pasien dan kunjungan yang sama
    $duplicate = $Conn->prepare(
        'SELECT 1 FROM allergy
         WHERE patientId = :patientId AND encounterId = :encounterId AND LOWER(allergenCode) = LOWER(:code) AND allergyId <> :id
         LIMIT 1'
    );
    $duplicate->bindValue(':patientId', $data['patientId'], PDO::PARAM_INT);
    $duplicate->bindValue(':encounterId', $data['encounterId'], PDO::PARAM_INT);
    $duplicate->bindValue(':code', $data['allergenCode'], PDO::PARAM_STR);
    $duplicate->bindValue(':id', $excludeId, PDO::PARAM_INT);
    $duplicate->execute();
    if ($duplicate->fetchColumn()) {
        throw new InvalidArgumentException('Allergen code "' . $data['allergenCode'] . '" is already recorded for this patient and visit.');
    }

    // ID Allergy manual tidak boleh dipakai data lain
    if ($data['satuSehatCode'] !== null) {
        $usedId = $Conn->prepare('SELECT 1 FROM allergy WHERE satuSehatCode = :code AND allergyId <> :id LIMIT 1');
        $usedId->execute([':code' => $data['satuSehatCode'], ':id' => $excludeId]);
        if ($usedId->fetchColumn()) {
            throw new InvalidArgumentException('Allergy ID "' . $data['satuSehatCode'] . '" is already used by another record.');
        }
    }
    return $data;
}

// ---------- Kolom yang ditulis saat insert/update ----------
function allergyWritableColumns(): array
{
    return [
        'patientId', 'encounterId', 'medicalPersonelId', 'satuSehatCode',
        'allergenCategory', 'allergenName', 'allergenCode', 'allergenDisplay', 'allergenSystem',
        'clinicalStatus', 'verificationStatus', 'allergyDescription',
    ];
}

function allergyWritableParameters(array $data): array
{
    $parameters = [];
    foreach (allergyWritableColumns() as $column) {
        $parameters[':' . $column] = $data[$column] ?? null;
    }
    return $parameters;
}

// ====================================================================
// SATUSEHAT: KONEKSI, KIRIM, DAN BACA RESOURCE ALLERGYINTOLERANCE
// ====================================================================

// ---------- Token, base URL, dan organisasi dari kredensial SATUSEHAT aktif ----------
function allergySatusehatContext(): array
{
    global $Conn;
    $tokenResult = generateTokenSatusehat($Conn);
    if (($tokenResult['status'] ?? '') !== 'success') {
        error_log('[Allergy SATUSEHAT] Token generation failed.');
        throw new UnexpectedValueException('SATUSEHAT is unavailable. Check its active credentials.');
    }
    $organizationStmt = $Conn->prepare('SELECT organizationId FROM satusehat WHERE credentialId = :id LIMIT 1');
    $organizationStmt->execute([':id' => (int) ($tokenResult['credentialId'] ?? 0)]);
    $context = [
        'organizationId' => (string) $organizationStmt->fetchColumn(),
        'baseUrl'        => rtrim((string) ($tokenResult['baseUrl'] ?? ''), '/'),
        'token'          => (string) ($tokenResult['token'] ?? ''),
    ];
    if ($context['baseUrl'] === '' || $context['token'] === '') {
        throw new UnexpectedValueException('SATUSEHAT is unavailable. Check its active credentials.');
    }
    return $context;
}

// ---------- Permintaan HTTP ke SATUSEHAT; mengembalikan [kode HTTP, body JSON] ----------
function allergySatusehatRequest(array $context, string $method, string $path, ?array $body = null): array
{
    $curl = curl_init();
    $options = [
        CURLOPT_URL            => $context['baseUrl'] . $path,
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
        error_log('[Allergy SATUSEHAT] Request failed: ' . $curlError);
        throw new UnexpectedValueException('Unable to reach SATUSEHAT right now.');
    }
    $decoded = json_decode((string) $response, true);
    if ($httpCode < 200 || $httpCode >= 300) {
        error_log('[Allergy SATUSEHAT] ' . $method . ' HTTP ' . $httpCode . ': ' . substr((string) $response, 0, 500));
    }
    return [$httpCode, is_array($decoded) ? $decoded : []];
}

// ---------- Mengirim alergi ke SATUSEHAT (POST baru atau PUT bila sudah punya ID) ----------
// Mengembalikan ID AllergyIntolerance. UnexpectedValueException berisi pesan yang aman ditampilkan.
function allergySendSatusehat(int $allergyId): string
{
    global $Conn;

    // ---------- Kelengkapan data ----------
    $record = allergyGetRecord($allergyId);
    if (!$record) {
        throw new UnexpectedValueException('The allergy record was not found.');
    }
    if (trim((string) $record['patientIhs']) === '') {
        throw new UnexpectedValueException('The patient has no IHS ID yet.');
    }
    if (trim((string) $record['encounterIhs']) === '') {
        throw new UnexpectedValueException('Select a visit that already has a SATUSEHAT Encounter ID.');
    }
    if (trim((string) $record['id_practitioner']) === '') {
        throw new UnexpectedValueException('Select a practitioner that has a SATUSEHAT practitioner ID.');
    }
    if (trim((string) $record['allergenSystem']) === '') {
        throw new UnexpectedValueException('Allergen system is required to send the data to SATUSEHAT.');
    }

    // ---------- Token dan organisasi dari kredensial aktif ----------
    $context = allergySatusehatContext();
    $organizationId = $context['organizationId'];
    if ($organizationId === '') {
        throw new UnexpectedValueException('The active SATUSEHAT credential has no organization ID.');
    }

    // ---------- Susun resource ----------
    $clinical = allergyClinicalStatuses()[$record['clinicalStatus']];
    $verification = allergyVerificationStatuses()[$record['verificationStatus']];
    $resource = [
        'resourceType'       => 'AllergyIntolerance',
        'identifier'         => [[
            'system' => 'http://sys-ids.kemkes.go.id/allergy/' . $organizationId,
            'use'    => 'official',
            'value'  => (string) $record['allergyId'],
        ]],
        'clinicalStatus'     => ['coding' => [[
            'system'  => 'http://terminology.hl7.org/CodeSystem/allergyintolerance-clinical',
            'code'    => (string) $record['clinicalStatus'],
            'display' => $clinical[1],
        ]]],
        'verificationStatus' => ['coding' => [[
            'system'  => 'http://terminology.hl7.org/CodeSystem/allergyintolerance-verification',
            'code'    => (string) $record['verificationStatus'],
            'display' => $verification[1],
        ]]],
        'category'           => [strtolower((string) $record['allergenCategory'])],
        'code'               => [
            'coding' => [[
                'system'  => (string) $record['allergenSystem'],
                'code'    => (string) $record['allergenCode'],
                'display' => (string) $record['allergenDisplay'],
            ]],
            'text'   => (string) ($record['allergyDescription'] ?: $record['allergenName']),
        ],
        'patient'            => [
            'reference' => 'Patient/' . $record['patientIhs'],
            'display'   => (string) $record['patientName'],
        ],
        'encounter'          => [
            'reference' => 'Encounter/' . $record['encounterIhs'],
            'display'   => 'Kunjungan ' . $record['EncounterCode'],
        ],
        'recordedDate'       => gmdate('Y-m-d\TH:i:sP', strtotime($record['createAt'] . ' UTC')),
        'recorder'           => ['reference' => 'Practitioner/' . $record['id_practitioner']],
    ];
    // Sesuai FHIR R4: clinicalStatus tidak boleh ada bila verificationStatus = entered-in-error
    if ($record['verificationStatus'] === 'entered-in-error') {
        unset($resource['clinicalStatus']);
    }

    $existingId = trim((string) ($record['satuSehatCode'] ?? ''));
    $path = '/fhir-r4/v1/AllergyIntolerance';
    if ($existingId !== '') {
        $resource['id'] = $existingId;
        $path .= '/' . rawurlencode($existingId);
    }

    // ---------- Kirim ----------
    [$httpCode, $body] = allergySatusehatRequest($context, $existingId !== '' ? 'PUT' : 'POST', $path, $resource);
    if (($httpCode !== 200 && $httpCode !== 201) || empty($body['id'])) {
        $detail = '';
        if (!empty($body['issue'][0])) {
            $issue = $body['issue'][0];
            $detail = (string) ($issue['details']['text'] ?? $issue['diagnostics'] ?? $issue['code'] ?? '');
        }
        throw new UnexpectedValueException('SATUSEHAT rejected the allergy (HTTP ' . $httpCode . ')' . ($detail !== '' ? ': ' . mb_substr($detail, 0, 200) : '.'));
    }

    $allergyIhs = (string) $body['id'];
    $Conn->prepare('UPDATE allergy SET satuSehatCode = :code WHERE allergyId = :id')
        ->execute([':code' => $allergyIhs, ':id' => $allergyId]);
    return $allergyIhs;
}

// ====================================================================
// RENDER FRAGMEN
// ====================================================================

// ---------- Menampilkan baris label/nilai (nilai sudah aman HTML) ----------
function allergyRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . allergyEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

// ---------- Judul segmen ----------
function allergyRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . allergyEscape($title) . '</h6>';
}
