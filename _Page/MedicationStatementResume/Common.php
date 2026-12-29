<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur rekam medis Medication Statement (tabel `medication_statement`):
 * daftar pilihan, format tampilan, akses data, filter, validasi, dan integrasi resource MedicationStatement SATUSEHAT.
 * Keputusan K1–K13 tercatat di `.agent/Prompt/MedicationStatementResume.md`.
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

// ---------- Status medication statement (nilai simpan => label); entered-in-error hanya pada edit ----------
function medicationStatementResumeStatuses(bool $includeError = true): array
{
    $statuses = [
        'active'           => 'Aktif (active)',
        'completed'        => 'Selesai (completed)',
        'intended'         => 'Direncanakan (intended)',
        'stopped'          => 'Dihentikan (stopped)',
        'on-hold'          => 'Ditunda (on-hold)',
        'unknown'          => 'Tidak Diketahui (unknown)',
        'not-taken'        => 'Tidak Dikonsumsi (not-taken)',
    ];
    if ($includeError) {
        $statuses['entered-in-error'] = 'Salah Input (entered-in-error)';
    }
    return $statuses;
}

// ---------- Status default saat tambah ----------
function medicationStatementResumeDefaultStatus(): string
{
    return 'active';
}

// ---------- System kategori medication statement (FHIR) ----------
function medicationStatementResumeCategorySystem(): string
{
    return 'http://terminology.hl7.org/CodeSystem/medication-statement-category';
}

// ---------- Daftar tetap kategori (K6): code => [nama lokal, display] ----------
function medicationStatementResumeCategories(): array
{
    return [
        'inpatient'        => ['Rawat Inap', 'Inpatient'],
        'outpatient'       => ['Rawat Jalan', 'Outpatient'],
        'community'        => ['Penggunaan Obat di Rumah / Komunitas', 'Community'],
        'patientspecified' => ['Obat Berdasarkan Pernyataan Pasien', 'Patient Specified'],
    ];
}

// ---------- Kategori yang sumber informasinya pasien (K12) ----------
function medicationStatementResumePatientSourceCategory(): string
{
    return 'patientspecified';
}

// ---------- System KFA ----------
function medicationStatementResumeKfaSystem(): string
{
    return 'http://sys-ids.kemkes.go.id/kfa';
}

// ---------- Tujuan kunjungan (sama dengan fitur Kunjungan) ----------
function medicationStatementResumeDestinations(): array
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

// ---------- Batas tanggal terlama yang diterima SATUSEHAT ----------
function medicationStatementResumeMinimumDate(): string
{
    return '2014-06-03';
}

// ====================================================================
// HELPER UMUM (ESCAPE, AKSES, JSON, INPUT, CSRF)
// ====================================================================

function medicationStatementResumeEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function medicationStatementResumeHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function medicationStatementResumeAccountId(): ?int
{
    global $SessionIdAkses;
    return !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;
}

function medicationStatementResumeJson(array $payload, int $httpCode = 200): void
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

function medicationStatementResumeInput(string $key, ?array $source = null): string
{
    $source = $source ?? $_POST;
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// ---------- ID positif dari array sumber (0 bila tidak valid) ----------
function medicationStatementResumePostId(string $key, ?array $source = null): int
{
    $source = $source ?? $_POST;
    $id = filter_var($source[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

function medicationStatementResumeCsrfToken(): string
{
    if (empty($_SESSION['csrf_medication_statement_resume'])) {
        $_SESSION['csrf_medication_statement_resume'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_medication_statement_resume'];
}

function medicationStatementResumeRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_medication_statement_resume'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        medicationStatementResumeJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ====================================================================
// FORMAT TAMPILAN DAN WAKTU
// ====================================================================

// ---------- Memotong teks maksimal 20 karakter, teks lengkap pada atribut title ----------
function medicationStatementResumeTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    $short = mb_strlen($text, 'UTF-8') <= $limit ? $text : mb_substr($text, 0, $limit, 'UTF-8') . '...';
    return '<span title="' . medicationStatementResumeEscape($text) . '">' . medicationStatementResumeEscape($short) . '</span>';
}

// ---------- Teks aman HTML, '-' bila kosong ----------
function medicationStatementResumeText($value): string
{
    $text = trim((string) ($value ?? ''));
    return medicationStatementResumeEscape($text !== '' ? $text : '-');
}

function medicationStatementResumeDestinationLabel($code): string
{
    $code = (string) ($code ?? '');
    return $code === '' ? '-' : (medicationStatementResumeDestinations()[$code] ?? $code);
}

function medicationStatementResumeGenderLabel($gender): string
{
    return ['Male' => 'Laki-laki', 'Female' => 'Perempuan'][(string) $gender] ?? '-';
}

// ---------- NIK disensor 3 digit terakhir ----------
function medicationStatementResumeMaskNik($nik): string
{
    $nik = trim((string) ($nik ?? ''));
    if ($nik === '') {
        return '-';
    }
    $visible = max(0, strlen($nik) - 3);
    return substr($nik, 0, $visible) . str_repeat('*', strlen($nik) - $visible);
}

// ---------- Badge status medication statement ----------
function medicationStatementResumeStatusBadge($status): string
{
    $badges = [
        'active'           => ['primary', 'Aktif'],
        'completed'        => ['success', 'Selesai'],
        'entered-in-error' => ['danger', 'Salah Input'],
        'intended'         => ['info', 'Direncanakan'],
        'stopped'          => ['secondary', 'Dihentikan'],
        'on-hold'          => ['warning', 'Ditunda'],
        'unknown'          => ['light', 'Tidak Diketahui'],
        'not-taken'        => ['dark', 'Tidak Dikonsumsi'],
    ];
    [$color, $label] = $badges[(string) $status] ?? ['light', (string) $status];
    return '<span class="badge text-bg-' . $color . '" title="' . medicationStatementResumeEscape($status) . '">' . medicationStatementResumeEscape($label) . '</span>';
}

// ---------- Zona waktu pengguna ----------
function medicationStatementResumeUserTimezone(): DateTimeZone
{
    $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        return new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        return new DateTimeZone('UTC');
    }
}

// ---------- Waktu UTC tersimpan pada zona waktu pengguna ----------
function medicationStatementResumeFormatDate($value, string $format = 'd/m/Y H:i T'): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone(medicationStatementResumeUserTimezone())->format($format) : '-';
}

// ---------- Tanggal tanpa jam (tanggal lahir, periode konsumsi) ----------
function medicationStatementResumeFormatDay($value): string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($value ?? ''));
    return $date ? $date->format('d/m/Y') : '-';
}

// ---------- Label kunjungan: tanggal (tujuan) ----------
function medicationStatementResumeEncounterLabel($registrationUtc, $destination): string
{
    return medicationStatementResumeFormatDate($registrationUtc) . ' (' . medicationStatementResumeDestinationLabel($destination) . ')';
}

function medicationStatementResumeFormatUser($name, $userId): string
{
    $name = trim((string) ($name ?? ''));
    if ($name !== '') {
        return $name;
    }
    return !empty($userId) ? 'Account #' . (int) $userId : '-';
}

// ---------- ID SATUSEHAT berwarna hijau, '-' bila kosong ----------
function medicationStatementResumeSatusehatId($value): string
{
    $value = trim((string) ($value ?? ''));
    return $value !== '' ? '<span class="text-success">' . medicationStatementResumeEscape($value) . '</span>' : '-';
}

// ---------- Label kategori dari Code tersimpan ----------
function medicationStatementResumeCategoryLabel($code): string
{
    $code = trim((string) ($code ?? ''));
    if ($code === '') {
        return '-';
    }
    return medicationStatementResumeCategories()[$code][0] ?? $code;
}

// ====================================================================
// AKSES DATA
// ====================================================================

// ---------- JOIN standar: pasien, kunjungan, dan tenaga medis (boleh kosong) ----------
function medicationStatementResumeJoinSql(): string
{
    return ' FROM medication_statement s
             INNER JOIN patient p ON p.patientId = s.patientId
             INNER JOIN encounter e ON e.encounterId = s.encounterId
             LEFT JOIN medical_personel m ON m.medicalPersonelId = s.medicalPersonelId';
}

// ---------- SELECT lengkap satu medication statement ----------
// Nama tenaga medis memakai salinan `medicalPersonelName` bila data tenaga medis sudah tidak ada.
function medicationStatementResumeSelectSql(): string
{
    return 'SELECT s.*,
                p.noMedicalRecord, p.satuSehatCode AS patientIhs, p.nik AS patientNik, p.name AS patientName,
                p.gender AS patientGender, p.birthDate AS patientBirthDate,
                e.EncounterCode, e.satuSehatCode AS encounterIhs, e.registrationDatetime, e.destination, e.status AS encounterStatus,
                pc.polyclinicName,
                COALESCE(m.name, s.medicalPersonelName) AS personelName, m.nik AS personelNik, m.id_practitioner,
                m.medicalPersonelCategory, m.status AS personelStatus,
                creator.name AS createByName, updater.name AS updateByName'
        . medicationStatementResumeJoinSql() . '
             LEFT JOIN polyclinic pc ON pc.polyclinicId = e.polyclinicId
             LEFT JOIN account creator ON creator.accountId = s.CreateBy
             LEFT JOIN account updater ON updater.accountId = s.UpdateBy';
}

function medicationStatementResumeGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(medicationStatementResumeSelectSql() . ' WHERE s.id_medication_statement = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Mengambil data untuk fragmen HTML, berhenti bila tidak valid ----------
function medicationStatementResumeLoadForFragment(string $feature): array
{
    if (!medicationStatementResumeHasAccess($feature)) {
        http_response_code(403);
        echo '<div class="alert alert-danger mb-0"><small>Sesi berakhir atau akses ditolak.</small></div>';
        exit;
    }
    $id = medicationStatementResumePostId('id_medication_statement');
    $record = null;
    if ($id > 0) {
        try {
            $record = medicationStatementResumeGetRecord($id);
        } catch (Throwable $exception) {
            error_log('[Medication Statement Resume fragment] ' . $exception->getMessage());
            $record = null;
        }
    }
    if (!$record) {
        http_response_code(404);
        echo '<div class="alert alert-danger mb-0"><small>Data medication statement tidak ditemukan.</small></div>';
        exit;
    }
    return $record;
}

// ---------- Daftar kunjungan milik pasien (terbaru lebih dulu) ----------
function medicationStatementResumePatientEncounters(int $patientId): array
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

// ---------- Tenaga medis berdasarkan ID ----------
function medicationStatementResumePersonel(int $id): ?array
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

function medicationStatementResumeBuildFilter(array $source): array
{
    $where  = [];
    $params = [];

    $keyword = mb_substr(medicationStatementResumeInput('keyword', $source), 0, 255, 'UTF-8');
    if ($keyword !== '') {
        $searchColumns = [
            'noMedicalRecord'         => 'p.noMedicalRecord',
            'patientName'             => 'p.name',
            'personelName'            => 'COALESCE(m.name, s.medicalPersonelName)',
            'KfaObatDisplay'          => 's.KfaObatDisplay',
            'SatuSehatCode'           => 's.SatuSehatCode',
            'MedicationStatementCode' => 's.MedicationStatementCode',
        ];
        $basis = medicationStatementResumeInput('keyword_by', $source);
        $columns = isset($searchColumns[$basis]) ? [$searchColumns[$basis]] : array_values($searchColumns);
        $like = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $parts = [];
        foreach ($columns as $index => $column) {
            $parts[] = 'LOWER(COALESCE(' . $column . ", '')) LIKE :keyword" . $index;
            $params[':keyword' . $index] = $like;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }

    $status = medicationStatementResumeInput('status', $source);
    if (isset(medicationStatementResumeStatuses()[$status])) {
        $where[] = 's.status = :status';
        $params[':status'] = $status;
    }

    $category = medicationStatementResumeInput('category', $source);
    if (isset(medicationStatementResumeCategories()[$category])) {
        $where[] = 's.MedicationStatementCategoryCode = :category';
        $params[':category'] = $category;
    }

    $sent = medicationStatementResumeInput('satusehat_status', $source);
    if ($sent === 'sent') {
        $where[] = "COALESCE(s.SatuSehatCode, '') <> ''";
    } elseif ($sent === 'unsent') {
        $where[] = "COALESCE(s.SatuSehatCode, '') = ''";
    }

    // Rentang tanggal kunjungan (tanggal lokal pengguna, dibandingkan dalam UTC)
    $timezone = medicationStatementResumeUserTimezone();
    $utc = new DateTimeZone('UTC');
    $from = DateTimeImmutable::createFromFormat('!Y-m-d', medicationStatementResumeInput('date_from', $source), $timezone);
    if ($from) {
        $where[] = 'e.registrationDatetime >= :dateFrom';
        $params[':dateFrom'] = $from->setTimezone($utc)->format('Y-m-d H:i:s');
    }
    $to = DateTimeImmutable::createFromFormat('!Y-m-d', medicationStatementResumeInput('date_to', $source), $timezone);
    if ($to) {
        $where[] = 'e.registrationDatetime < :dateTo';
        $params[':dateTo'] = $to->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
    }
    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

// ---------- Urutan data (default id_medication_statement terbaru) ----------
function medicationStatementResumeBuildOrder(array $source): string
{
    $columns = [
        'noMedicalRecord'      => 'p.noMedicalRecord',
        'patientName'          => 'p.name',
        'registrationDatetime' => 'e.registrationDatetime',
        'personelName'         => 'COALESCE(m.name, s.medicalPersonelName)',
        'KfaObatDisplay'       => 's.KfaObatDisplay',
        'SatuSehatCode'        => 's.SatuSehatCode',
        'status'               => 's.status',
    ];
    $orderBy   = $columns[medicationStatementResumeInput('OrderBy', $source)] ?? 's.id_medication_statement';
    $direction = strtoupper(medicationStatementResumeInput('ShortBy', $source)) === 'ASC' ? 'ASC' : 'DESC';
    return ' ORDER BY ' . $orderBy . ' ' . $direction . ', s.id_medication_statement DESC';
}

// ====================================================================
// VALIDASI DATA MEDICATION STATEMENT (TAMBAH DAN EDIT)
// ====================================================================

// ---------- Teks bersih: tolak karakter kontrol, rapikan spasi (baris baru dipertahankan bila $multiline) ----------
function medicationStatementResumeClean(string $value, string $label, bool $multiline = false): string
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

// ---------- Teks dengan panjang maksimal ----------
function medicationStatementResumeLimitedText(string $value, string $label, int $max = 255, bool $multiline = false): string
{
    $value = medicationStatementResumeClean($value, $label, $multiline);
    if (mb_strlen($value, 'UTF-8') > $max) {
        throw new InvalidArgumentException($label . ' must not exceed ' . number_format($max, 0, ',', '.') . ' characters.');
    }
    return $value;
}

// ---------- URL http(s) ----------
function medicationStatementResumeIsUrl(string $value): bool
{
    $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
    return filter_var($value, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['http', 'https'], true);
}

// ---------- Tanggal opsional (YYYY-MM-DD); null bila kosong (K7) ----------
function medicationStatementResumeOptionalDate(string $value, string $label): ?string
{
    if ($value === '') {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException($label . ' is invalid.');
    }
    if ($value < medicationStatementResumeMinimumDate()) {
        throw new InvalidArgumentException($label . ' cannot be earlier than 3 June 2014.');
    }
    return $value;
}

// ---------- Waktu pernyataan (tanggal + jam lokal pengguna) menjadi UTC (K7, K11) ----------
function medicationStatementResumeAssertedUtc(string $date, string $time): string
{
    if ($date === '' || $time === '') {
        throw new InvalidArgumentException('Statement date and time are required.');
    }
    $local = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . substr($time, 0, 5), medicationStatementResumeUserTimezone());
    $errors = DateTimeImmutable::getLastErrors();
    if (!$local || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
        throw new InvalidArgumentException('Statement date or time is invalid.');
    }
    $utc = $local->setTimezone(new DateTimeZone('UTC'));
    if ($utc > new DateTimeImmutable('now', new DateTimeZone('UTC'))) {
        throw new InvalidArgumentException('Statement time cannot be in the future.');
    }
    if ($utc->format('Y-m-d') < medicationStatementResumeMinimumDate()) {
        throw new InvalidArgumentException('Statement time cannot be earlier than 3 June 2014.');
    }
    return $utc->format('Y-m-d H:i:s');
}

// ---------- Validasi lengkap; mengembalikan data siap simpan ----------
// $existing berisi data tersimpan saat edit (pasien dan kunjungan diambil dari sana, K4).
// Melempar InvalidArgumentException dengan pesan yang aman ditampilkan.
function medicationStatementResumeValidate(?array $existing, bool $sendSatusehat): array
{
    global $Conn;
    $data = [];
    $excludeId = $existing ? (int) $existing['id_medication_statement'] : 0;

    // ---------- Pasien dan kunjungan (tetap saat edit, K4) ----------
    if ($existing) {
        $data['patientId'] = (int) $existing['patientId'];
        $data['encounterId'] = (int) $existing['encounterId'];
    } else {
        $data['patientId'] = medicationStatementResumePostId('patientId');
        if ($data['patientId'] < 1) {
            throw new InvalidArgumentException('Patient is required.');
        }
        $data['encounterId'] = medicationStatementResumePostId('encounterId');
        if ($data['encounterId'] < 1) {
            throw new InvalidArgumentException('Visit is required.');
        }
    }
    $encounterStmt = $Conn->prepare('SELECT 1 FROM encounter WHERE encounterId = :encounterId AND patientId = :patientId LIMIT 1');
    $encounterStmt->execute([':encounterId' => $data['encounterId'], ':patientId' => $data['patientId']]);
    if ($encounterStmt->fetchColumn() === false) {
        throw new InvalidArgumentException('The selected visit does not belong to the selected patient.');
    }

    // ---------- Tenaga kesehatan (yang berstatus dihapus ditolak, kecuali nilai lama saat edit) ----------
    $personelId = medicationStatementResumePostId('medicalPersonelId');
    if ($personelId < 1) {
        throw new InvalidArgumentException('Health worker is required.');
    }
    $personel = medicationStatementResumePersonel($personelId);
    $keepsPersonel = $existing && (int) ($existing['medicalPersonelId'] ?? 0) === $personelId;
    if (!$personel || (!$keepsPersonel && (int) ($personel['status'] ?? 1) === 0)) {
        throw new InvalidArgumentException('The selected health worker was not found or has been deleted.');
    }
    $data['medicalPersonelId'] = $personelId;
    $data['medicalPersonelName'] = mb_substr((string) $personel['name'], 0, 255, 'UTF-8');

    // ---------- Kategori: salah satu dari daftar tetap; nama, display, dan system diambil dari daftar ----------
    $categoryCode = medicationStatementResumeInput('MedicationStatementCategoryCode');
    $category = medicationStatementResumeCategories()[$categoryCode] ?? null;
    if ($categoryCode === '') {
        throw new InvalidArgumentException('Medication statement category is required.');
    }
    if ($category === null) {
        throw new InvalidArgumentException('The selected medication statement category is invalid.');
    }
    $data['MedicationStatementCategoryName'] = $category[0];
    $data['MedicationStatementCategoryDisplay'] = $category[1];
    $data['MedicationStatementCategoryCode'] = $categoryCode;
    $data['MedicationStatementCategorySystem'] = medicationStatementResumeCategorySystem();

    // ---------- KFA (opsional saat simpan, wajib saat kirim, K5) ----------
    $kfaCode = medicationStatementResumeLimitedText(medicationStatementResumeInput('KfaObatCode'), 'KFA code', 50);
    if ($kfaCode !== '' && !preg_match('/^\d+$/', $kfaCode)) {
        throw new InvalidArgumentException('KFA code may only contain digits.');
    }
    $kfaDisplay = medicationStatementResumeLimitedText(medicationStatementResumeInput('KfaObatDisplay'), 'KFA display');
    $kfaSystem = medicationStatementResumeLimitedText(medicationStatementResumeInput('KfaObatSystem'), 'KFA system');
    if ($kfaCode !== '' && $kfaDisplay === '') {
        throw new InvalidArgumentException('KFA display is required when a KFA code is filled in.');
    }
    if ($kfaCode !== '' && $kfaSystem === '') {
        $kfaSystem = medicationStatementResumeKfaSystem();
    }
    if ($kfaSystem !== '' && !medicationStatementResumeIsUrl($kfaSystem)) {
        throw new InvalidArgumentException('KFA system must be a valid http:// or https:// URL.');
    }
    $data['KfaObatCode'] = $kfaCode !== '' ? $kfaCode : null;
    $data['KfaObatDisplay'] = $kfaDisplay !== '' ? $kfaDisplay : null;
    $data['KfaObatSystem'] = ($kfaCode !== '' || $kfaDisplay !== '') && $kfaSystem !== '' ? $kfaSystem : null;

    // ---------- Duplikat (spesifikasi, K5): pasien + kunjungan + obat yang sama ----------
    if ($kfaCode !== '' || $kfaDisplay !== '') {
        $duplicateSql = $kfaCode !== ''
            ? 'KfaObatCode = :value'
            : "(COALESCE(KfaObatCode, '') = '' AND LOWER(COALESCE(KfaObatDisplay, '')) = :value)";
        $duplicate = $Conn->prepare(
            'SELECT MedicationStatementCode FROM medication_statement
             WHERE patientId = :patientId AND encounterId = :encounterId AND ' . $duplicateSql . '
               AND id_medication_statement <> :id LIMIT 1'
        );
        $duplicate->execute([
            ':patientId'   => $data['patientId'],
            ':encounterId' => $data['encounterId'],
            ':value'       => $kfaCode !== '' ? $kfaCode : mb_strtolower($kfaDisplay, 'UTF-8'),
            ':id'          => $excludeId,
        ]);
        if ($duplicate->fetchColumn() !== false) {
            throw new InvalidArgumentException('This patient and visit already have a medication statement for the same medication ('
                . ($kfaCode !== '' ? 'KFA ' . $kfaCode : $kfaDisplay) . ').');
        }
    }

    // ---------- Periode konsumsi (K7) ----------
    $data['effectivePeriodStart'] = medicationStatementResumeOptionalDate(medicationStatementResumeInput('effectivePeriodStart'), 'Start date');
    $data['effectivePeriodEnd'] = medicationStatementResumeOptionalDate(medicationStatementResumeInput('effectivePeriodEnd'), 'End date');
    if ($data['effectivePeriodEnd'] !== null && $data['effectivePeriodStart'] === null) {
        throw new InvalidArgumentException('Fill in the start date before the end date.');
    }
    if ($data['effectivePeriodEnd'] !== null && $data['effectivePeriodStart'] > $data['effectivePeriodEnd']) {
        throw new InvalidArgumentException('Start date cannot be later than the end date.');
    }

    // ---------- Waktu pernyataan (K7, K11) ----------
    $data['dateAsserted'] = medicationStatementResumeAssertedUtc(
        medicationStatementResumeInput('asserted_date'),
        medicationStatementResumeInput('asserted_time')
    );

    // ---------- Dosis (wajib) dan keterangan (opsional) ----------
    $data['dosis'] = medicationStatementResumeLimitedText(medicationStatementResumeInput('dosis'), 'Dosage', 1000, true);
    if ($data['dosis'] === '') {
        throw new InvalidArgumentException('Dosage is required.');
    }
    $note = medicationStatementResumeLimitedText(medicationStatementResumeInput('Keterangan'), 'Note', 5000, true);
    $data['Keterangan'] = $note !== '' ? $note : null;

    // ---------- Status (entered-in-error hanya pada edit) ----------
    $status = medicationStatementResumeInput('status');
    if (!isset(medicationStatementResumeStatuses($existing !== null)[$status])) {
        throw new InvalidArgumentException('Medication statement status is invalid.');
    }
    $data['status'] = $status;

    // ---------- ID Medication Statement manual (dikosongkan bila dikirim ke SATUSEHAT) ----------
    $code = $sendSatusehat ? '' : medicationStatementResumeInput('SatuSehatCode');
    if ($code !== '') {
        if (!preg_match('/^[A-Za-z0-9\-.]{1,255}$/', $code)) {
            throw new InvalidArgumentException('Medication statement ID may only contain letters, numbers, dots, and hyphens.');
        }
        $used = $Conn->prepare('SELECT 1 FROM medication_statement WHERE SatuSehatCode = :code AND id_medication_statement <> :id LIMIT 1');
        $used->execute([':code' => $code, ':id' => $excludeId]);
        if ($used->fetchColumn()) {
            throw new InvalidArgumentException('Medication statement ID "' . $code . '" is already used by another record.');
        }
    }
    $data['SatuSehatCode'] = $code;
    return $data;
}

// ---------- Kode lokal medication statement: UUID v4 acak, diperiksa unik (K8) ----------
function medicationStatementResumeGenerateCode(): string
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT 1 FROM medication_statement WHERE MedicationStatementCode = :code LIMIT 1');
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
    throw new RuntimeException('Unable to generate a unique medication statement code.');
}

// ---------- Kunci bernama (GET_LOCK) agar dua penyimpanan bersamaan tidak sama-sama lolos cek duplikat ----------
function medicationStatementResumeAcquireLock(string $name, int $timeout = 5): bool
{
    global $Conn;
    try {
        return (int) $Conn->query('SELECT GET_LOCK(' . $Conn->quote($name) . ', ' . $timeout . ')')->fetchColumn() === 1;
    } catch (Throwable $exception) {
        error_log('[Medication Statement Resume lock] ' . $exception->getMessage());
        return false;
    }
}

function medicationStatementResumeReleaseLock(string $name): void
{
    global $Conn;
    try {
        $Conn->query('SELECT RELEASE_LOCK(' . $Conn->quote($name) . ')');
    } catch (Throwable $exception) {
        error_log('[Medication Statement Resume unlock] ' . $exception->getMessage());
    }
}

// ---------- Kolom yang ditulis saat insert/update ----------
function medicationStatementResumeWritableColumns(): array
{
    return [
        'patientId', 'encounterId', 'medicalPersonelId', 'medicalPersonelName',
        'MedicationStatementCategoryName', 'MedicationStatementCategoryDisplay', 'MedicationStatementCategoryCode', 'MedicationStatementCategorySystem',
        'KfaObatDisplay', 'KfaObatCode', 'KfaObatSystem', 'effectivePeriodStart', 'effectivePeriodEnd', 'dateAsserted',
        'dosis', 'Keterangan', 'status', 'SatuSehatCode',
    ];
}

function medicationStatementResumeWritableParameters(array $data): array
{
    $parameters = [];
    foreach (medicationStatementResumeWritableColumns() as $column) {
        $parameters[':' . $column] = $data[$column] ?? null;
    }
    return $parameters;
}

// ====================================================================
// SATUSEHAT: RESOURCE MEDICATIONSTATEMENT DAN PENCARIAN KFA
// ====================================================================

// ---------- Organization ID dari kredensial SATUSEHAT aktif (tanpa membuat token) ----------
function medicationStatementResumeActiveOrganizationId(): string
{
    global $Conn;
    try {
        return trim((string) $Conn->query('SELECT organizationId FROM satusehat WHERE status = 1 LIMIT 1')->fetchColumn());
    } catch (Throwable $exception) {
        error_log('[Medication Statement Resume organization] ' . $exception->getMessage());
        return '';
    }
}

// ---------- Sumber informasi berasal dari pasien (kategori patientspecified, K12) ----------
function medicationStatementResumeFromPatient(array $record): bool
{
    return (string) ($record['MedicationStatementCategoryCode'] ?? '') === medicationStatementResumePatientSourceCategory();
}

// ---------- Daftar kekurangan data sebelum dikirim ke SATUSEHAT (kosong = siap; bagian L rencana) ----------
function medicationStatementResumeMissing(array $record): array
{
    $missing = [];
    $empty = static fn($value): bool => trim((string) ($value ?? '')) === '';
    if ($empty($record['patientIhs'] ?? null)) {
        $missing[] = 'The patient has no IHS ID yet.';
    }
    if ($empty($record['encounterIhs'] ?? null)) {
        $missing[] = 'The visit has no SATUSEHAT Encounter ID yet. Send the visit first.';
    }
    if (!medicationStatementResumeFromPatient($record) && $empty($record['id_practitioner'] ?? null)) {
        $missing[] = 'The health worker has no SATUSEHAT practitioner ID (or the health worker record no longer exists). It is required as the information source for this category.';
    }
    // medication[x] wajib di SATUSEHAT; KFA boleh kosong saat simpan (K5)
    $emptyKfa = [];
    foreach (['KfaObatCode' => 'code', 'KfaObatDisplay' => 'display', 'KfaObatSystem' => 'system'] as $column => $label) {
        if ($empty($record[$column] ?? null)) {
            $emptyKfa[] = $label;
        }
    }
    if ($emptyKfa) {
        $missing[] = 'The KFA medication is incomplete (' . implode(', ', $emptyKfa) . ' is empty). SATUSEHAT requires the medication; complete the KFA data through the edit form.';
    }
    // SATUSEHAT menolak tanggal di masa depan (Rule 10477, 10478); tanggal tetap boleh disimpan lokal (K7)
    $today = (new DateTimeImmutable('now', medicationStatementResumeUserTimezone()))->format('Y-m-d');
    foreach (['effectivePeriodStart' => 'start date', 'effectivePeriodEnd' => 'end date'] as $column => $label) {
        if (!$empty($record[$column] ?? null) && (string) $record[$column] > $today) {
            $missing[] = 'The ' . $label . ' (' . medicationStatementResumeFormatDay($record[$column]) . ') is in the future. SATUSEHAT does not accept future dates; change it through the edit form or send the data after that date.';
        }
    }
    if (($record['status'] ?? '') === 'entered-in-error' && $empty($record['SatuSehatCode'] ?? null)) {
        $missing[] = 'Records marked entered-in-error that were never sent do not need to be sent to SATUSEHAT.';
    }
    if (medicationStatementResumeActiveOrganizationId() === '') {
        $missing[] = 'There is no active SATUSEHAT credential with an Organization ID.';
    }
    return $missing;
}

// ---------- Waktu UTC tersimpan menjadi dateTime FHIR UTC ----------
function medicationStatementResumeFhirDateTime($utc): string
{
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) ($utc ?? ''), new DateTimeZone('UTC'));
    return $date ? $date->format('Y-m-d\TH:i:sP') : '';
}

// ---------- Tanggal (YYYY-MM-DD) menjadi dateTime FHIR pukul 00:00 zona waktu pengguna ----------
// SATUSEHAT menolak effectivePeriod berformat tanggal saja ("Invalid date time value"), sama seperti period Episode Of Care.
function medicationStatementResumeFhirDay($day): string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($day ?? ''), medicationStatementResumeUserTimezone());
    return $date ? $date->format('Y-m-d\TH:i:sP') : '';
}

// ---------- Menyusun resource MedicationStatement dari data tersimpan (bagian J rencana, K9) ----------
function medicationStatementResumeResource(array $record): array
{
    $resource = [
        'resourceType' => 'MedicationStatement',
        'status'       => (string) $record['status'],
        'category'     => ['coding' => [[
            'system'  => (string) $record['MedicationStatementCategorySystem'],
            'code'    => (string) $record['MedicationStatementCategoryCode'],
            'display' => (string) $record['MedicationStatementCategoryDisplay'],
        ]]],
        'medicationCodeableConcept' => ['coding' => [[
            'system'  => (string) ($record['KfaObatSystem'] ?? ''),
            'code'    => (string) ($record['KfaObatCode'] ?? ''),
            'display' => (string) ($record['KfaObatDisplay'] ?? ''),
        ]]],
        'subject' => ['reference' => 'Patient/' . ($record['patientIhs'] ?? ''), 'display' => (string) $record['patientName']],
        'dosage'  => [['text' => (string) $record['dosis']]],
    ];
    // Periode konsumsi dikirim bila tanggal mulai terisi; end hanya bila tanggal selesai terisi
    if (!empty($record['effectivePeriodStart'])) {
        $resource['effectivePeriod'] = ['start' => medicationStatementResumeFhirDay($record['effectivePeriodStart'])];
        if (!empty($record['effectivePeriodEnd'])) {
            $resource['effectivePeriod']['end'] = medicationStatementResumeFhirDay($record['effectivePeriodEnd']);
        }
    }
    $resource['dateAsserted'] = medicationStatementResumeFhirDateTime($record['dateAsserted'] ?? null);
    // Sumber informasi: pasien untuk kategori patientspecified, selain itu tenaga kesehatan (K12)
    $resource['informationSource'] = medicationStatementResumeFromPatient($record)
        ? ['reference' => 'Patient/' . ($record['patientIhs'] ?? ''), 'display' => (string) $record['patientName']]
        : ['reference' => 'Practitioner/' . ($record['id_practitioner'] ?? ''), 'display' => (string) $record['personelName']];
    $resource['context'] = ['reference' => 'Encounter/' . ($record['encounterIhs'] ?? '')];
    if (trim((string) ($record['Keterangan'] ?? '')) !== '') {
        $resource['note'] = [['text' => (string) $record['Keterangan']]];
    }
    return $resource;
}

// ---------- Token, base URL, dan organisasi dari kredensial SATUSEHAT aktif ----------
function medicationStatementResumeSatusehatContext(): array
{
    global $Conn;
    $tokenResult = generateTokenSatusehat($Conn);
    if (($tokenResult['status'] ?? '') !== 'success') {
        error_log('[Medication Statement Resume SATUSEHAT] Token generation failed.');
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

// ---------- Permintaan HTTP ke SATUSEHAT; $path relatif terhadap base URL. Mengembalikan [kode HTTP, body JSON, body mentah] ----------
function medicationStatementResumeHttp(array $context, string $method, string $path, array $query = [], ?array $body = null): array
{
    $curl = curl_init();
    $options = [
        CURLOPT_URL            => $context['baseUrl'] . $path . ($query ? '?' . http_build_query($query) : ''),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $context['token'],
            'Content-Type: application/json',
            'Accept: application/json',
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
        error_log('[Medication Statement Resume SATUSEHAT] Request failed: ' . $curlError);
        throw new UnexpectedValueException('Unable to reach SATUSEHAT right now.');
    }
    if ($httpCode < 200 || $httpCode >= 300) {
        error_log('[Medication Statement Resume SATUSEHAT] ' . $method . ' ' . $path . ' HTTP ' . $httpCode . ': ' . substr((string) $response, 0, 500));
    }
    $decoded = json_decode((string) $response, true);
    return [$httpCode, is_array($decoded) ? $decoded : [], (string) $response];
}

// ---------- Permintaan ke /fhir-r4/v1/MedicationStatement ----------
function medicationStatementResumeSatusehatRequest(array $context, string $method, string $path = '', ?array $body = null): array
{
    return medicationStatementResumeHttp($context, $method, '/fhir-r4/v1/MedicationStatement' . $path, [], $body);
}

// ---------- Respons SATUSEHAT apa adanya untuk ditampilkan (JSON rapi, atau teks mentah) ----------
function medicationStatementResumeRawResponse(array $body, string $raw): string
{
    if ($body) {
        return (string) json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    $raw = trim($raw);
    return $raw !== '' ? mb_substr($raw, 0, 5000, 'UTF-8') : '(empty response body)';
}

// ---------- Pesan singkat dari OperationOutcome / fault SATUSEHAT ----------
function medicationStatementResumeErrorMessage(int $httpCode, array $body): string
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

// ---------- Kirim medication statement (POST baru atau PUT bila sudah memiliki ID) ----------
// Mengembalikan ['ok' => bool, 'id' => string, 'message' => string, 'http_code' => int, 'response' => string, 'missing' => array].
function medicationStatementResumeSend(int $id): array
{
    global $Conn;
    $record = medicationStatementResumeGetRecord($id);
    if (!$record) {
        return ['ok' => false, 'message' => 'The medication statement record was not found.'];
    }
    $missing = medicationStatementResumeMissing($record);
    if ($missing) {
        return ['ok' => false, 'message' => 'The data is not complete for SATUSEHAT.', 'missing' => $missing];
    }
    try {
        $context = medicationStatementResumeSatusehatContext();
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }

    $resource = medicationStatementResumeResource($record);
    $existingId = trim((string) ($record['SatuSehatCode'] ?? ''));
    $path = '';
    if ($existingId !== '') {
        $resource = ['resourceType' => 'MedicationStatement', 'id' => $existingId] + $resource;
        $path = '/' . rawurlencode($existingId);
    }
    try {
        [$httpCode, $body, $raw] = medicationStatementResumeSatusehatRequest($context, $existingId !== '' ? 'PUT' : 'POST', $path, $resource);
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }
    if (($httpCode !== 200 && $httpCode !== 201) || ($body['resourceType'] ?? '') !== 'MedicationStatement' || empty($body['id'])) {
        return [
            'ok'        => false,
            'message'   => medicationStatementResumeErrorMessage($httpCode, $body),
            'http_code' => $httpCode,
            'response'  => medicationStatementResumeRawResponse($body, $raw),
        ];
    }
    $satusehatId = mb_substr((string) $body['id'], 0, 255, 'UTF-8');
    $Conn->prepare('UPDATE medication_statement SET SatuSehatCode = :code WHERE id_medication_statement = :id')
        ->execute([':code' => $satusehatId, ':id' => $id]);
    return ['ok' => true, 'id' => $satusehatId];
}

// ====================================================================
// RENDER FRAGMEN
// ====================================================================

// ---------- Menampilkan baris label/nilai (nilai sudah aman HTML) ----------
function medicationStatementResumeRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . medicationStatementResumeEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

// ---------- Judul segmen ----------
function medicationStatementResumeRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . medicationStatementResumeEscape($title) . '</h6>';
}

// ---------- Informasi pasien ----------
function medicationStatementResumeRenderPatient(array $data): void
{
    medicationStatementResumeRenderSection('Informasi Pasien');
    medicationStatementResumeRenderRows([
        'No.RM'         => medicationStatementResumeText($data['noMedicalRecord']),
        'ID IHS Pasien' => medicationStatementResumeText($data['patientIhs']),
        'NIK'           => medicationStatementResumeText($data['patientNik']),
        'Nama Pasien'   => medicationStatementResumeText($data['patientName']),
        'Gender'        => medicationStatementResumeEscape(medicationStatementResumeGenderLabel($data['patientGender'])),
        'Tanggal Lahir' => medicationStatementResumeEscape(medicationStatementResumeFormatDay($data['patientBirthDate'])),
    ]);
}

// ---------- Informasi kunjungan ----------
function medicationStatementResumeRenderEncounter(array $data): void
{
    medicationStatementResumeRenderSection('Informasi Kunjungan');
    medicationStatementResumeRenderRows([
        'Kode Kunjungan'    => medicationStatementResumeText($data['EncounterCode']),
        'ID Encounter'      => medicationStatementResumeText($data['encounterIhs']),
        'Tanggal Kunjungan' => medicationStatementResumeEscape(medicationStatementResumeFormatDate($data['registrationDatetime'])),
        'Tujuan Kunjungan'  => medicationStatementResumeEscape(medicationStatementResumeDestinationLabel($data['destination'])),
        'Poliklinik'        => medicationStatementResumeText($data['polyclinicName']),
        'Status Kunjungan'  => medicationStatementResumeText($data['encounterStatus']),
    ]);
}

// ---------- Informasi tenaga kesehatan ----------
function medicationStatementResumeRenderPersonel(array $data): void
{
    medicationStatementResumeRenderSection('Informasi Tenaga Kesehatan');
    $name = medicationStatementResumeText($data['personelName']);
    if (empty($data['medicalPersonelId'])) {
        $name .= ' <small class="text-muted">(data tenaga kesehatan sudah tidak ada; nama dari data medication statement)</small>';
    } elseif ((int) ($data['personelStatus'] ?? 1) === 0) {
        $name .= ' <span class="badge text-bg-danger">Dihapus</span>';
    }
    medicationStatementResumeRenderRows([
        'Nama'            => $name,
        'Kategori'        => medicationStatementResumeText($data['medicalPersonelCategory']),
        'NIK'             => medicationStatementResumeEscape(medicationStatementResumeMaskNik($data['personelNik'])),
        'ID Practitioner' => medicationStatementResumeText($data['id_practitioner']),
    ]);
}

// ---------- Informasi kategori ----------
function medicationStatementResumeRenderCategory(array $data): void
{
    medicationStatementResumeRenderSection('Informasi Kategori');
    medicationStatementResumeRenderRows([
        'Nama'    => medicationStatementResumeText($data['MedicationStatementCategoryName']),
        'Display' => medicationStatementResumeText($data['MedicationStatementCategoryDisplay']),
        'Code'    => medicationStatementResumeText($data['MedicationStatementCategoryCode']),
        'System'  => medicationStatementResumeText($data['MedicationStatementCategorySystem']),
    ]);
}

// ---------- Informasi KFA ----------
function medicationStatementResumeRenderKfa(array $data): void
{
    medicationStatementResumeRenderSection('Informasi KFA');
    medicationStatementResumeRenderRows([
        'Kode KFA'    => medicationStatementResumeText($data['KfaObatCode']),
        'Display KFA' => medicationStatementResumeText($data['KfaObatDisplay']),
        'System KFA'  => medicationStatementResumeText($data['KfaObatSystem']),
    ]);
}

// ---------- Informasi medication statement ----------
function medicationStatementResumeRenderStatement(array $data): void
{
    medicationStatementResumeRenderSection('Informasi Medication Statement');
    medicationStatementResumeRenderRows([
        'Kode Medication Statement' => medicationStatementResumeText($data['MedicationStatementCode']),
        'Status'                    => medicationStatementResumeStatusBadge($data['status']),
        'Tanggal Mulai'             => medicationStatementResumeEscape(medicationStatementResumeFormatDay($data['effectivePeriodStart'])),
        'Tanggal Selesai'           => medicationStatementResumeEscape(medicationStatementResumeFormatDay($data['effectivePeriodEnd'])),
        'Dosis'                     => nl2br(medicationStatementResumeText($data['dosis'])),
        'Keterangan'                => nl2br(medicationStatementResumeText($data['Keterangan'])),
        'Tanggal Pernyataan'        => medicationStatementResumeEscape(medicationStatementResumeFormatDate($data['dateAsserted'])),
        'ID Medication Statement'   => medicationStatementResumeSatusehatId($data['SatuSehatCode']),
    ]);
}

// ---------- Metadata ----------
function medicationStatementResumeRenderMetadata(array $data): void
{
    medicationStatementResumeRenderSection('Metadata');
    medicationStatementResumeRenderRows([
        'Dibuat' => medicationStatementResumeEscape(medicationStatementResumeFormatDate($data['CreateAt']) . ' oleh ' . medicationStatementResumeFormatUser($data['createByName'], $data['CreateBy'])),
        'Diubah' => medicationStatementResumeEscape(medicationStatementResumeFormatDate($data['UpdateAt']) . ' oleh ' . medicationStatementResumeFormatUser($data['updateByName'], $data['UpdateBy'])),
    ]);
}
