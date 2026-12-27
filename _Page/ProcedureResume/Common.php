<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur rekam medis Procedure Resume (tabel `procedure_encounter`
 * dan `procedure_performer`): daftar pilihan, format tampilan, akses data, validasi, dan integrasi
 * resource Procedure SATUSEHAT.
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

// ---------- Tipe performer (nilai simpan => label); hanya keterangan lokal, tidak dikirim ke SATUSEHAT (K4) ----------
function procedureResumePerformerTypes(): array
{
    return ['Primary' => 'Pelaksana Utama (Primary)', 'Assistant' => 'Asisten (Assistant)'];
}

// ---------- Versi ICD kode alasan (enum resonReference) ----------
function procedureResumeReasonVersions(): array
{
    return ['ICD10', 'ICD11'];
}

// ---------- System FHIR kode alasan; dokumentasi SATUSEHAT hanya menyebut ICD-10 (K10) ----------
function procedureResumeReasonSystem(string $version): ?string
{
    return ['ICD10' => 'http://hl7.org/fhir/sid/icd-10'][$version] ?? null;
}

// ---------- Tujuan kunjungan (sama dengan fitur Kunjungan) ----------
function procedureResumeDestinations(): array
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

// ---------- Batas awal tanggal tindakan menurut SATUSEHAT (UTC) ----------
function procedureResumeMinimumDate(): string
{
    return '2014-06-03 00:00:00';
}

// ====================================================================
// HELPER UMUM (ESCAPE, AKSES, JSON, INPUT, CSRF)
// ====================================================================

function procedureResumeEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function procedureResumeHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function procedureResumeAccountId(): ?int
{
    global $SessionIdAkses;
    return !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;
}

function procedureResumeJson(array $payload, int $httpCode = 200): void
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

function procedureResumeInput(string $key, ?array $source = null): string
{
    $source = $source ?? $_POST;
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// ---------- ID positif dari array sumber (0 bila tidak valid) ----------
function procedureResumePostId(string $key, ?array $source = null): int
{
    $source = $source ?? $_POST;
    $id = filter_var($source[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

function procedureResumeCsrfToken(): string
{
    if (empty($_SESSION['csrf_procedure_resume'])) {
        $_SESSION['csrf_procedure_resume'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_procedure_resume'];
}

function procedureResumeRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_procedure_resume'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        procedureResumeJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ====================================================================
// FORMAT TAMPILAN DAN WAKTU
// ====================================================================

// ---------- Memotong teks maksimal 20 karakter, teks lengkap pada atribut title ----------
function procedureResumeTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    $short = mb_strlen($text, 'UTF-8') <= $limit ? $text : mb_substr($text, 0, $limit, 'UTF-8') . '...';
    return '<span title="' . procedureResumeEscape($text) . '">' . procedureResumeEscape($short) . '</span>';
}

// ---------- Teks aman HTML, '-' bila kosong ----------
function procedureResumeText($value): string
{
    $text = trim((string) ($value ?? ''));
    return procedureResumeEscape($text !== '' ? $text : '-');
}

function procedureResumeLabel(array $options, $value): string
{
    $value = (string) ($value ?? '');
    return $value === '' ? '-' : ($options[$value] ?? $value);
}

function procedureResumeDestinationLabel($code): string
{
    return procedureResumeLabel(procedureResumeDestinations(), $code);
}

function procedureResumeGenderLabel($gender): string
{
    return ['Male' => 'Laki-laki', 'Female' => 'Perempuan'][(string) $gender] ?? '-';
}

// ---------- Zona waktu pengguna ----------
function procedureResumeUserTimezone(): DateTimeZone
{
    $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        return new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        return new DateTimeZone('UTC');
    }
}

// ---------- Waktu UTC tersimpan pada zona waktu pengguna ----------
function procedureResumeFormatDate($value, string $format = 'd/m/Y H:i T'): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone(procedureResumeUserTimezone())->format($format) : '-';
}

// ---------- Tanggal dan jam lokal pengguna (input form) menjadi UTC 'Y-m-d H:i:s'; null bila keduanya kosong ----------
// Melempar InvalidArgumentException bila hanya salah satu terisi atau formatnya salah.
function procedureResumeLocalToUtc(string $date, string $time, string $label): ?string
{
    if ($date === '' && $time === '') {
        return null;
    }
    if ($date === '' || $time === '') {
        throw new InvalidArgumentException($label . ' requires both a date and a time.');
    }
    $value = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time, procedureResumeUserTimezone());
    $errors = DateTimeImmutable::getLastErrors();
    if (!$value || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $value->format('Y-m-d H:i') !== $date . ' ' . $time) {
        throw new InvalidArgumentException($label . ' is not a valid date and time.');
    }
    return $value->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

// ---------- Nilai UTC tersimpan menjadi [tanggal, jam] lokal untuk prefill form ----------
function procedureResumeUtcToLocalParts($utc): array
{
    if (empty($utc)) {
        return ['', ''];
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $utc, new DateTimeZone('UTC'));
    if (!$date) {
        return ['', ''];
    }
    $local = $date->setTimezone(procedureResumeUserTimezone());
    return [$local->format('Y-m-d'), $local->format('H:i')];
}

// ---------- Label kunjungan: tanggal (tujuan) ----------
function procedureResumeEncounterLabel($registrationUtc, $destination): string
{
    return procedureResumeFormatDate($registrationUtc) . ' (' . procedureResumeDestinationLabel($destination) . ')';
}

function procedureResumeFormatUser($name, $userId): string
{
    $name = trim((string) ($name ?? ''));
    if ($name !== '') {
        return $name;
    }
    return !empty($userId) ? 'Account #' . (int) $userId : '-';
}

// ---------- Status tindakan dari procedureEnd ----------
function procedureResumeIsDone(array $record): bool
{
    return !empty($record['procedureEnd']);
}

function procedureResumeStatusBadge(array $record): string
{
    return procedureResumeIsDone($record)
        ? '<span class="badge text-bg-success">Selesai</span>'
        : '<span class="badge text-bg-secondary">Rencana</span>';
}

// ====================================================================
// AKSES DATA
// ====================================================================

// ---------- SELECT lengkap satu tindakan (pasien, kunjungan, referensi, alasan, akun) ----------
function procedureResumeSelectSql(): string
{
    return 'SELECT pe.*,
                p.noMedicalRecord, p.satuSehatCode AS patientIhs, p.nik AS patientNik, p.name AS patientName,
                p.gender AS patientGender, p.birthDate AS patientBirthDate,
                e.EncounterCode, e.satuSehatCode AS encounterIhs, e.registrationDatetime, e.destination, e.status AS encounterStatus,
                r.procedureCategoryName, r.procedureCategoryCode, r.procedureCategoryDipsplay, r.procedureCategorySystem,
                r.procedureName, r.procedureCode, r.procedureDisplay, r.procedureSystem,
                r.bodySiteName, r.bodySiteCode, r.bodySiteDisplay, r.bodySiteSystem,
                r.icd9Code, r.icd9Description, r.status AS referenceStatus,
                ri.id_icd AS resonIcdId,
                creator.name AS createByName, updater.name AS updateByName
         FROM procedure_encounter pe
         INNER JOIN patient p ON p.patientId = pe.patientId
         INNER JOIN encounter e ON e.encounterId = pe.encounterId
         INNER JOIN procedure_reference r ON r.procedureReferenceId = pe.procedureReferenceId
         LEFT JOIN icd ri ON ri.kode = pe.resonCode
         LEFT JOIN account creator ON creator.accountId = pe.createBy
         LEFT JOIN account updater ON updater.accountId = pe.updateBy';
}

function procedureResumeGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(procedureResumeSelectSql() . ' WHERE pe.procedureId = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Daftar performer satu tindakan (pelaksana utama lebih dulu) ----------
function procedureResumePerformers(int $procedureId): array
{
    global $Conn;
    $stmt = $Conn->prepare(
        "SELECT pp.*, m.status AS personelStatus, m.medicalPersonelCategory
         FROM procedure_performer pp
         LEFT JOIN medical_personel m ON m.medicalPersonelId = pp.medicalPersonelId
         WHERE pp.procedureId = :id
         ORDER BY (pp.performerType = 'Primary') DESC, pp.procedurePerformerId ASC"
    );
    $stmt->execute([':id' => $procedureId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------- Mengambil data untuk fragmen HTML, berhenti bila tidak valid ----------
function procedureResumeLoadForFragment(string $feature): array
{
    if (!procedureResumeHasAccess($feature)) {
        echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
        exit;
    }
    $id = procedureResumePostId('procedureId');
    $record = null;
    if ($id > 0) {
        try {
            $record = procedureResumeGetRecord($id);
        } catch (Throwable $exception) {
            error_log('[Procedure Resume fragment] ' . $exception->getMessage());
            $record = null;
        }
    }
    if (!$record) {
        echo '<div class="alert alert-danger mb-0">Data tindakan tidak ditemukan.</div>';
        exit;
    }
    return $record;
}

// ---------- Daftar kunjungan milik pasien (terbaru lebih dulu, semua status) ----------
function procedureResumePatientEncounters(int $patientId): array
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

// ---------- Kategori tindakan dari referensi aktif (pilihan filter, K8) ----------
function procedureResumeCategories(): array
{
    global $Conn;
    return $Conn->query(
        "SELECT DISTINCT procedureCategoryName FROM procedure_reference
         WHERE status = 1 AND COALESCE(procedureCategoryName, '') <> ''
         ORDER BY procedureCategoryName ASC"
    )->fetchAll(PDO::FETCH_COLUMN);
}

// ---------- Data tenaga medis untuk performer (null bila tidak ada) ----------
function procedureResumePersonel(int $medicalPersonelId): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT medicalPersonelId, name, nik, id_practitioner, medicalPersonelCategory, status
         FROM medical_personel WHERE medicalPersonelId = :id LIMIT 1'
    );
    $stmt->execute([':id' => $medicalPersonelId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ====================================================================
// FILTER DAN URUTAN TABEL
// ====================================================================

function procedureResumeBuildFilter(array $source): array
{
    $where  = [];
    $params = [];

    $keyword = mb_substr(procedureResumeInput('keyword', $source), 0, 255, 'UTF-8');
    if ($keyword !== '') {
        $searchColumns = [
            'noMedicalRecord' => 'p.noMedicalRecord',
            'patientName'     => 'p.name',
            'procedureName'   => 'r.procedureName',
            'icd9Code'        => 'r.icd9Code',
            'satusehatCode'   => 'pe.satusehatCode',
        ];
        $basis = procedureResumeInput('keyword_by', $source);
        $columns = isset($searchColumns[$basis]) ? [$searchColumns[$basis]] : array_values($searchColumns);
        $like = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $parts = [];
        foreach ($columns as $index => $column) {
            $parts[] = 'LOWER(COALESCE(' . $column . ", '')) LIKE :keyword" . $index;
            $params[':keyword' . $index] = $like;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }

    // Status tindakan: selesai (procedureEnd terisi) atau rencana
    $status = procedureResumeInput('procedure_status', $source);
    if ($status === 'done') {
        $where[] = 'pe.procedureEnd IS NOT NULL';
    } elseif ($status === 'plan') {
        $where[] = 'pe.procedureEnd IS NULL';
    }

    $category = mb_substr(procedureResumeInput('category', $source), 0, 255, 'UTF-8');
    if ($category !== '') {
        $where[] = 'r.procedureCategoryName = :category';
        $params[':category'] = $category;
    }

    // Rentang tanggal pelaksanaan (tanggal lokal pengguna, dibandingkan dalam UTC)
    $timezone = procedureResumeUserTimezone();
    $utc = new DateTimeZone('UTC');
    $from = DateTimeImmutable::createFromFormat('!Y-m-d', procedureResumeInput('date_from', $source), $timezone);
    if ($from) {
        $where[] = 'pe.procedureStart >= :dateFrom';
        $params[':dateFrom'] = $from->setTimezone($utc)->format('Y-m-d H:i:s');
    }
    $to = DateTimeImmutable::createFromFormat('!Y-m-d', procedureResumeInput('date_to', $source), $timezone);
    if ($to) {
        $where[] = 'pe.procedureStart < :dateTo';
        $params[':dateTo'] = $to->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
    }

    $sent = procedureResumeInput('satusehat_status', $source);
    if ($sent === 'sent') {
        $where[] = "COALESCE(pe.satusehatCode, '') <> ''";
    } elseif ($sent === 'unsent') {
        $where[] = "COALESCE(pe.satusehatCode, '') = ''";
    }
    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

// ---------- Urutan data (default procedureId terbaru) ----------
function procedureResumeBuildOrder(array $source): string
{
    $columns = [
        'noMedicalRecord'      => 'p.noMedicalRecord',
        'patientName'          => 'p.name',
        'registrationDatetime' => 'e.registrationDatetime',
        'procedureStart'       => 'pe.procedureStart',
        'procedureCategoryName' => 'r.procedureCategoryName',
        'procedureName'        => 'r.procedureName',
        'icd9Code'             => 'r.icd9Code',
        'satusehatCode'        => 'pe.satusehatCode',
        'procedureEnd'         => 'pe.procedureEnd',
    ];
    $orderBy   = $columns[procedureResumeInput('OrderBy', $source)] ?? 'pe.procedureId';
    $direction = strtoupper(procedureResumeInput('ShortBy', $source)) === 'ASC' ? 'ASC' : 'DESC';
    return ' ORDER BY ' . $orderBy . ' ' . $direction . ', pe.procedureId DESC';
}

// ---------- JOIN standar untuk tabel ----------
function procedureResumeJoinSql(): string
{
    return ' FROM procedure_encounter pe
             INNER JOIN patient p ON p.patientId = pe.patientId
             INNER JOIN encounter e ON e.encounterId = pe.encounterId
             INNER JOIN procedure_reference r ON r.procedureReferenceId = pe.procedureReferenceId';
}

// ====================================================================
// VALIDASI DATA TINDAKAN (TAMBAH DAN EDIT)
// ====================================================================

// ---------- Validasi lengkap; mengembalikan data siap simpan ----------
// $existing berisi data tersimpan saat edit (pasien dan kunjungan diambil dari sana, bukan dari input, K6).
// Melempar InvalidArgumentException dengan pesan yang aman ditampilkan.
function procedureResumeValidate(?array $existing, bool $sendSatusehat): array
{
    global $Conn;
    $data = [];
    $excludeId = $existing ? (int) $existing['procedureId'] : 0;

    // ---------- Pasien dan kunjungan (tetap saat edit) ----------
    if ($existing) {
        $data['patientId'] = (int) $existing['patientId'];
        $data['encounterId'] = (int) $existing['encounterId'];
    } else {
        $data['patientId'] = procedureResumePostId('patientId');
        if ($data['patientId'] < 1) {
            throw new InvalidArgumentException('Patient is required.');
        }
        $data['encounterId'] = procedureResumePostId('encounterId');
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

    // ---------- Waktu mulai dan selesai (lokal pengguna -> UTC) ----------
    $start = procedureResumeLocalToUtc(procedureResumeInput('procedureStartDate'), procedureResumeInput('procedureStartTime'), 'Start time');
    if ($start === null) {
        throw new InvalidArgumentException('Start time is required.');
    }
    $end = procedureResumeLocalToUtc(procedureResumeInput('procedureEndDate'), procedureResumeInput('procedureEndTime'), 'End time');
    if ($start < procedureResumeMinimumDate()) {
        throw new InvalidArgumentException('Start time must not be earlier than 3 June 2014 (SATUSEHAT rule).');
    }
    // Waktu mulai tidak boleh sebelum pendaftaran kunjungan, tetapi boleh sesudahnya (K5)
    if (!empty($registration) && $start < substr((string) $registration, 0, 16) . ':00') {
        throw new InvalidArgumentException('Start time must not be earlier than the visit registration time (' . procedureResumeFormatDate($registration) . ').');
    }
    if ($end !== null && $end < $start) {
        throw new InvalidArgumentException('End time must not be earlier than the start time.');
    }
    $data['procedureStart'] = $start;
    $data['procedureEnd'] = $end;

    // ---------- Referensi tindakan (aktif; referensi lama tetap diterima saat edit) ----------
    $data['procedureReferenceId'] = procedureResumePostId('procedureReferenceId');
    if ($data['procedureReferenceId'] < 1) {
        throw new InvalidArgumentException('Procedure reference is required.');
    }
    $keepsReference = $existing && (int) $existing['procedureReferenceId'] === $data['procedureReferenceId'];
    $referenceStmt = $Conn->prepare('SELECT status FROM procedure_reference WHERE procedureReferenceId = :id LIMIT 1');
    $referenceStmt->execute([':id' => $data['procedureReferenceId']]);
    $referenceStatus = $referenceStmt->fetchColumn();
    if ($referenceStatus === false || (!$keepsReference && (int) $referenceStatus !== 1)) {
        throw new InvalidArgumentException('The selected procedure reference was not found or is no longer active.');
    }

    // ---------- Versi dan kode alasan (data ICD diambil dari database, bukan dari input) ----------
    $version = procedureResumeInput('resonReference');
    if (!in_array($version, procedureResumeReasonVersions(), true)) {
        throw new InvalidArgumentException('Reason code version is required.');
    }
    $data['resonReference'] = $version;
    $data['resonCode'] = null;
    $data['resonDisplay'] = null;
    $reasonIcdId = procedureResumePostId('resonIcdId');
    if ($reasonIcdId > 0) {
        $icdStmt = $Conn->prepare('SELECT kode, long_des, icd FROM icd WHERE id_icd = :id LIMIT 1');
        $icdStmt->execute([':id' => $reasonIcdId]);
        $icd = $icdStmt->fetch(PDO::FETCH_ASSOC);
        if (!$icd) {
            throw new InvalidArgumentException('The selected reason code was not found.');
        }
        if ((string) $icd['icd'] !== $version) {
            throw new InvalidArgumentException('The selected reason code does not belong to ' . $version . '.');
        }
        if (mb_strlen((string) $icd['kode'], 'UTF-8') > 50) {
            throw new InvalidArgumentException('The selected reason code is longer than 50 characters.');
        }
        $data['resonCode'] = (string) $icd['kode'];
        $data['resonDisplay'] = mb_substr((string) $icd['long_des'], 0, 255, 'UTF-8');
    }

    // ---------- Kondisi setelah tindakan ----------
    $post = procedureResumeInput('postProcedure');
    if (mb_strlen($post, 'UTF-8') > 2000) {
        throw new InvalidArgumentException('Post-procedure note must not exceed 2000 characters.');
    }
    $data['postProcedure'] = $post !== '' ? $post : null;

    // ---------- ID Procedure manual (dikosongkan bila dikirim ke SATUSEHAT) ----------
    $code = $sendSatusehat ? '' : procedureResumeInput('satusehatCode');
    if ($code !== '') {
        if (!preg_match('/^[A-Za-z0-9\-]{1,50}$/', $code)) {
            throw new InvalidArgumentException('Procedure ID may only contain letters, numbers, and hyphens (max 50 characters).');
        }
        $used = $Conn->prepare('SELECT 1 FROM procedure_encounter WHERE satusehatCode = :code AND procedureId <> :id LIMIT 1');
        $used->execute([':code' => $code, ':id' => $excludeId]);
        if ($used->fetchColumn()) {
            throw new InvalidArgumentException('Procedure ID "' . $code . '" is already used by another record.');
        }
    }
    $data['satusehatCode'] = $code !== '' ? $code : null;
    return $data;
}

// ---------- Validasi satu performer; mengembalikan data siap simpan (salinan data nakes, K2) ----------
// $keepPersonelId: nakes lama pada edit performer tetap diterima walau statusnya kini Dihapus.
function procedureResumeValidatePerformer(string $type, int $medicalPersonelId, string $note, string $label, int $keepPersonelId = 0): array
{
    if (!isset(procedureResumePerformerTypes()[$type])) {
        throw new InvalidArgumentException($label . ': performer type is required.');
    }
    if ($medicalPersonelId < 1) {
        throw new InvalidArgumentException($label . ': health worker is required.');
    }
    $personel = procedureResumePersonel($medicalPersonelId);
    if (!$personel || ($medicalPersonelId !== $keepPersonelId && (int) ($personel['status'] ?? 1) === 0)) {
        throw new InvalidArgumentException($label . ': the selected health worker was not found or has been deleted.');
    }
    if (mb_strlen($note, 'UTF-8') > 2000) {
        throw new InvalidArgumentException($label . ': note must not exceed 2000 characters.');
    }
    return [
        'medicalPersonelId' => $medicalPersonelId,
        'performerType'     => $type,
        'id_practitioner'   => trim((string) ($personel['id_practitioner'] ?? '')) !== '' ? mb_substr((string) $personel['id_practitioner'], 0, 50, 'UTF-8') : null,
        'performerNik'      => trim((string) ($personel['nik'] ?? '')) !== '' ? mb_substr((string) $personel['nik'], 0, 20, 'UTF-8') : null,
        'performerName'     => mb_substr((string) $personel['name'], 0, 255, 'UTF-8'),
        'performerNote'     => $note !== '' ? $note : null,
    ];
}

// ---------- Performer dari form tambah tindakan (baris dinamis, boleh kosong; nakes tidak boleh ganda) ----------
function procedureResumeValidatePerformerRows(): array
{
    $types = $_POST['performerType'] ?? [];
    $personels = $_POST['performerPersonelId'] ?? [];
    $notes = $_POST['performerNote'] ?? [];
    if (!is_array($types) || !is_array($personels) || !is_array($notes)) {
        throw new InvalidArgumentException('The performer data is invalid.');
    }
    if (count($types) > 50) {
        throw new InvalidArgumentException('A procedure can have at most 50 performers.');
    }
    $rows = [];
    $seen = [];
    foreach (array_values($types) as $index => $type) {
        $label = 'Performer row ' . ($index + 1);
        $personelId = filter_var(array_values($personels)[$index] ?? '', FILTER_VALIDATE_INT);
        $note = array_values($notes)[$index] ?? '';
        $row = procedureResumeValidatePerformer(
            is_string($type) ? trim($type) : '',
            $personelId !== false && $personelId > 0 ? (int) $personelId : 0,
            is_string($note) ? trim($note) : '',
            $label
        );
        if (isset($seen[$row['medicalPersonelId']])) {
            throw new InvalidArgumentException($label . ': ' . $row['performerName'] . ' is already listed as a performer.');
        }
        $seen[$row['medicalPersonelId']] = true;
        $rows[] = $row;
    }
    return $rows;
}

// ---------- Menyimpan satu performer ----------
function procedureResumeInsertPerformer(int $procedureId, array $performer): void
{
    global $Conn;
    $Conn->prepare(
        'INSERT INTO procedure_performer (procedureId, medicalPersonelId, performerType, id_practitioner, performerNik, performerName, performerNote)
         VALUES (:procedureId, :medicalPersonelId, :performerType, :id_practitioner, :performerNik, :performerName, :performerNote)'
    )->execute([
        ':procedureId'       => $procedureId,
        ':medicalPersonelId' => $performer['medicalPersonelId'],
        ':performerType'     => $performer['performerType'],
        ':id_practitioner'   => $performer['id_practitioner'],
        ':performerNik'      => $performer['performerNik'],
        ':performerName'     => $performer['performerName'],
        ':performerNote'     => $performer['performerNote'],
    ]);
}

// ---------- Mencatat waktu dan akun yang terakhir mengubah tindakan ----------
function procedureResumeTouch(int $procedureId): void
{
    global $Conn;
    $Conn->prepare('UPDATE procedure_encounter SET updateAt = :updateAt, updateBy = :updateBy WHERE procedureId = :id')
        ->execute([':updateAt' => gmdate('Y-m-d H:i:s'), ':updateBy' => procedureResumeAccountId(), ':id' => $procedureId]);
}

// ---------- Duplikat (K1): pasien, kunjungan, referensi tindakan, dan waktu mulai pada menit yang sama ----------
function procedureResumeFindDuplicate(array $data, int $excludeId = 0): ?array
{
    global $Conn;
    $start = new DateTimeImmutable($data['procedureStart'], new DateTimeZone('UTC'));
    $minute = $start->format('Y-m-d H:i:00');
    $stmt = $Conn->prepare(
        'SELECT procedureId, procedureStart FROM procedure_encounter
         WHERE patientId = :patientId AND encounterId = :encounterId AND procedureReferenceId = :referenceId
           AND procedureId <> :excludeId AND procedureStart >= :minuteStart AND procedureStart < :minuteEnd
         LIMIT 1'
    );
    $stmt->execute([
        ':patientId'   => $data['patientId'],
        ':encounterId' => $data['encounterId'],
        ':referenceId' => $data['procedureReferenceId'],
        ':excludeId'   => $excludeId,
        ':minuteStart' => $minute,
        ':minuteEnd'   => (new DateTimeImmutable($minute, new DateTimeZone('UTC')))->modify('+1 minute')->format('Y-m-d H:i:s'),
    ]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function procedureResumeDuplicateMessage(array $duplicate): string
{
    return 'The same procedure was already recorded for this patient and visit at '
        . procedureResumeFormatDate($duplicate['procedureStart']) . ' (record #' . (int) $duplicate['procedureId'] . ').';
}

// ---------- Kunci bernama (GET_LOCK) agar dua penyimpanan bersamaan tidak sama-sama lolos cek ----------
function procedureResumeAcquireLock(string $name, int $timeout = 5): bool
{
    global $Conn;
    try {
        return (int) $Conn->query('SELECT GET_LOCK(' . $Conn->quote($name) . ', ' . $timeout . ')')->fetchColumn() === 1;
    } catch (Throwable $exception) {
        error_log('[Procedure Resume lock] ' . $exception->getMessage());
        return false;
    }
}

function procedureResumeReleaseLock(string $name): void
{
    global $Conn;
    try {
        $Conn->query('SELECT RELEASE_LOCK(' . $Conn->quote($name) . ')');
    } catch (Throwable $exception) {
        error_log('[Procedure Resume unlock] ' . $exception->getMessage());
    }
}

// ---------- Kolom yang ditulis saat insert/update ----------
function procedureResumeWritableColumns(): array
{
    return [
        'patientId', 'encounterId', 'satusehatCode', 'procedureStart', 'procedureEnd', 'procedureReferenceId',
        'resonReference', 'resonCode', 'resonDisplay', 'postProcedure',
    ];
}

function procedureResumeWritableParameters(array $data): array
{
    $parameters = [];
    foreach (procedureResumeWritableColumns() as $column) {
        $parameters[':' . $column] = $data[$column] ?? null;
    }
    return $parameters;
}

// ====================================================================
// SATUSEHAT: RESOURCE PROCEDURE
// ====================================================================

// ---------- Organization ID dari kredensial SATUSEHAT aktif (tanpa membuat token) ----------
function procedureResumeActiveOrganizationId(): string
{
    global $Conn;
    try {
        return trim((string) $Conn->query('SELECT organizationId FROM satusehat WHERE status = 1 LIMIT 1')->fetchColumn());
    } catch (Throwable $exception) {
        error_log('[Procedure Resume organization] ' . $exception->getMessage());
        return '';
    }
}

// ---------- Waktu UTC tersimpan menjadi format FHIR (ISO 8601) ----------
function procedureResumeFhirDateTime($utc): string
{
    try {
        return (new DateTimeImmutable((string) $utc, new DateTimeZone('UTC')))->format('Y-m-d\TH:i:sP');
    } catch (Throwable $exception) {
        return '';
    }
}

// ---------- Performer yang dapat dikirim (memiliki ID Practitioner) ----------
function procedureResumeSendablePerformers(array $performers): array
{
    return array_values(array_filter($performers, static fn(array $performer): bool => trim((string) ($performer['id_practitioner'] ?? '')) !== ''));
}

// ---------- Daftar kekurangan data sebelum dikirim ke SATUSEHAT (kosong = siap) ----------
function procedureResumeMissing(array $record, array $performers): array
{
    $missing = [];
    $empty = static fn($value): bool => trim((string) ($value ?? '')) === '';
    if ($empty($record['patientIhs'] ?? null)) {
        $missing[] = 'The patient has no IHS ID yet.';
    }
    if ($empty($record['encounterIhs'] ?? null)) {
        $missing[] = 'The visit has no SATUSEHAT Encounter ID yet. Send the visit through Encounter Resume first.';
    }
    if ($empty($record['icd9Code'] ?? null)) {
        $missing[] = 'The procedure reference has no ICD-9 CM code.';
    }
    if (!procedureResumeSendablePerformers($performers)) {
        $missing[] = $performers
            ? 'None of the performers has a SATUSEHAT practitioner ID.'
            : 'Add at least one performer with a SATUSEHAT practitioner ID.';
    }
    if (!$empty($record['resonCode'] ?? null) && procedureResumeReasonSystem((string) ($record['resonReference'] ?? '')) === null) {
        $missing[] = 'Reason code version ' . ($record['resonReference'] ?? '-') . ' is not supported by the SATUSEHAT Procedure resource yet (only ICD10).';
    }
    if (procedureResumeActiveOrganizationId() === '') {
        $missing[] = 'There is no active SATUSEHAT credential with an Organization ID.';
    }
    return $missing;
}

// ---------- Menyusun resource Procedure dari data tersimpan ----------
// Status: selesai -> completed, belum selesai -> preparation (masih rencana, K3).
// Hanya ICD-9 CM pada code (K9); tipe dan catatan performer tidak dikirim (K4).
function procedureResumeResource(array $record, array $performers, string $organizationId): array
{
    $snomed = 'http://snomed.info/sct';
    $resource = [
        'resourceType' => 'Procedure',
        'identifier'   => [[
            'system' => 'http://sys-ids.kemkes.go.id/procedure/' . $organizationId,
            'use'    => 'official',
            'value'  => (string) $record['procedureId'],
        ]],
        'status'       => procedureResumeIsDone($record) ? 'completed' : 'preparation',
    ];
    if (trim((string) ($record['procedureCategoryCode'] ?? '')) !== '') {
        $resource['category'] = [
            'coding' => [[
                'system'  => trim((string) ($record['procedureCategorySystem'] ?? '')) ?: $snomed,
                'code'    => (string) $record['procedureCategoryCode'],
                'display' => (string) ($record['procedureCategoryDipsplay'] ?? ''),
            ]],
            'text'   => (string) ($record['procedureCategoryName'] ?? ''),
        ];
    }
    $resource['code'] = [
        'coding' => [[
            'system'  => 'http://hl7.org/fhir/sid/icd-9-cm',
            'code'    => (string) ($record['icd9Code'] ?? ''),
            'display' => (string) ($record['icd9Description'] ?? ''),
        ]],
        'text'   => (string) ($record['procedureName'] ?? ''),
    ];
    $resource['subject'] = ['reference' => 'Patient/' . $record['patientIhs'], 'display' => (string) $record['patientName']];
    $resource['encounter'] = ['reference' => 'Encounter/' . $record['encounterIhs']];
    $resource['performedPeriod'] = ['start' => procedureResumeFhirDateTime($record['procedureStart'])];
    if (procedureResumeIsDone($record)) {
        $resource['performedPeriod']['end'] = procedureResumeFhirDateTime($record['procedureEnd']);
    }
    $resource['performer'] = [];
    foreach (procedureResumeSendablePerformers($performers) as $performer) {
        $resource['performer'][] = ['actor' => ['reference' => 'Practitioner/' . $performer['id_practitioner'], 'display' => (string) $performer['performerName']]];
    }
    $reasonSystem = procedureResumeReasonSystem((string) ($record['resonReference'] ?? ''));
    if (trim((string) ($record['resonCode'] ?? '')) !== '' && $reasonSystem !== null) {
        $resource['reasonCode'] = [[
            'coding' => [[
                'system'  => $reasonSystem,
                'code'    => (string) $record['resonCode'],
                'display' => (string) ($record['resonDisplay'] ?? ''),
            ]],
        ]];
    }
    if (trim((string) ($record['bodySiteCode'] ?? '')) !== '') {
        $resource['bodySite'] = [[
            'coding' => [[
                'system'  => trim((string) ($record['bodySiteSystem'] ?? '')) ?: $snomed,
                'code'    => (string) $record['bodySiteCode'],
                'display' => (string) ($record['bodySiteDisplay'] ?? ''),
            ]],
        ]];
    }
    if (trim((string) ($record['postProcedure'] ?? '')) !== '') {
        $resource['note'] = [['text' => (string) $record['postProcedure']]];
    }
    return $resource;
}

// ---------- Token, base URL, dan organisasi dari kredensial SATUSEHAT aktif ----------
function procedureResumeSatusehatContext(): array
{
    global $Conn;
    $tokenResult = generateTokenSatusehat($Conn);
    if (($tokenResult['status'] ?? '') !== 'success') {
        error_log('[Procedure Resume SATUSEHAT] Token generation failed.');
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

// ---------- Permintaan HTTP ke /fhir-r4/v1/Procedure; mengembalikan [kode HTTP, body JSON, body mentah] ----------
function procedureResumeSatusehatRequest(array $context, string $method, string $path = '', ?array $body = null): array
{
    $curl = curl_init();
    $options = [
        CURLOPT_URL            => $context['baseUrl'] . '/fhir-r4/v1/Procedure' . $path,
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
        error_log('[Procedure Resume SATUSEHAT] Request failed: ' . $curlError);
        throw new UnexpectedValueException('Unable to reach SATUSEHAT right now.');
    }
    if ($httpCode < 200 || $httpCode >= 300) {
        error_log('[Procedure Resume SATUSEHAT] ' . $method . ' HTTP ' . $httpCode . ': ' . substr((string) $response, 0, 500));
    }
    $decoded = json_decode((string) $response, true);
    return [$httpCode, is_array($decoded) ? $decoded : [], (string) $response];
}

// ---------- Respons SATUSEHAT apa adanya untuk ditampilkan (JSON rapi, atau teks mentah) ----------
function procedureResumeRawResponse(array $body, string $raw): string
{
    if ($body) {
        return (string) json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    $raw = trim($raw);
    return $raw !== '' ? mb_substr($raw, 0, 5000, 'UTF-8') : '(empty response body)';
}

// ---------- Pesan singkat dari OperationOutcome / fault SATUSEHAT ----------
function procedureResumeErrorMessage(int $httpCode, array $body): string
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

// ---------- Kirim tindakan (POST baru atau PUT bila sudah memiliki ID) ----------
// Mengembalikan ['ok' => bool, 'id' => string, 'message' => string, 'http_code' => int, 'response' => string, 'missing' => array].
function procedureResumeSend(int $id): array
{
    global $Conn;
    $record = procedureResumeGetRecord($id);
    if (!$record) {
        return ['ok' => false, 'message' => 'The procedure was not found.'];
    }
    $performers = procedureResumePerformers($id);
    $missing = procedureResumeMissing($record, $performers);
    if ($missing) {
        return ['ok' => false, 'message' => 'The data is not complete for SATUSEHAT.', 'missing' => $missing];
    }
    try {
        $context = procedureResumeSatusehatContext();
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }
    if ($context['organizationId'] === '') {
        return ['ok' => false, 'message' => 'The active SATUSEHAT credential has no organization ID.'];
    }

    $resource = procedureResumeResource($record, $performers, $context['organizationId']);
    $existingId = trim((string) ($record['satusehatCode'] ?? ''));
    $path = '';
    if ($existingId !== '') {
        $resource['id'] = $existingId;
        $path = '/' . rawurlencode($existingId);
    }
    try {
        [$httpCode, $body, $raw] = procedureResumeSatusehatRequest($context, $existingId !== '' ? 'PUT' : 'POST', $path, $resource);
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }
    if (($httpCode !== 200 && $httpCode !== 201) || ($body['resourceType'] ?? '') !== 'Procedure' || empty($body['id'])) {
        return [
            'ok'        => false,
            'message'   => procedureResumeErrorMessage($httpCode, $body),
            'http_code' => $httpCode,
            'response'  => procedureResumeRawResponse($body, $raw),
        ];
    }
    $procedureCode = mb_substr((string) $body['id'], 0, 50, 'UTF-8');
    $Conn->prepare('UPDATE procedure_encounter SET satusehatCode = :code WHERE procedureId = :id')
        ->execute([':code' => $procedureCode, ':id' => $id]);
    return ['ok' => true, 'id' => $procedureCode];
}

// ====================================================================
// RENDER FRAGMEN
// ====================================================================

// ---------- Menampilkan baris label/nilai (nilai sudah aman HTML) ----------
function procedureResumeRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . procedureResumeEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

// ---------- Judul segmen ----------
function procedureResumeRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . procedureResumeEscape($title) . '</h6>';
}

// ---------- Kode dan display (mis. SNOMED) dalam satu teks ----------
function procedureResumeCodeText($code, $display): string
{
    $code = trim((string) ($code ?? ''));
    $display = trim((string) ($display ?? ''));
    if ($code === '' && $display === '') {
        return '-';
    }
    return procedureResumeEscape(trim($code . ($display !== '' ? ' - ' . $display : '')));
}

// ---------- Ringkasan pasien, kunjungan, dan tindakan (dipakai hapus, kirim, dan performer) ----------
function procedureResumeRenderSummary(array $data): void
{
    procedureResumeRenderSection('Informasi Pasien');
    procedureResumeRenderRows([
        'No.RM'       => procedureResumeText($data['noMedicalRecord']),
        'Nama Pasien' => procedureResumeText($data['patientName']),
    ]);
    procedureResumeRenderSection('Informasi Kunjungan');
    procedureResumeRenderRows([
        'Kode Kunjungan'    => procedureResumeText($data['EncounterCode']),
        'Tanggal Kunjungan' => procedureResumeEscape(procedureResumeEncounterLabel($data['registrationDatetime'], $data['destination'])),
    ]);
    procedureResumeRenderSection('Informasi Tindakan');
    procedureResumeRenderRows([
        'Tindakan'     => procedureResumeText($data['procedureName']),
        'Kategori'     => procedureResumeText($data['procedureCategoryName']),
        'ICD-9 CM'     => procedureResumeCodeText($data['icd9Code'], $data['icd9Description']),
        'Mulai'        => procedureResumeEscape(procedureResumeFormatDate($data['procedureStart'])),
        'Selesai'      => procedureResumeEscape(procedureResumeFormatDate($data['procedureEnd'])),
        'Status'       => procedureResumeStatusBadge($data),
        'ID Procedure' => procedureResumeText($data['satusehatCode']),
    ]);
}
