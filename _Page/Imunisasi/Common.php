<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur rekam medis Imunisasi (tabel `imunisasi`): daftar pilihan,
 * format tampilan, akses data, filter, validasi, duplikat, dan integrasi resource Immunization SATUSEHAT.
 * Keputusan K1–K16 tercatat di `.agent/Prompt/Imunisasi.md`.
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

// ---------- Status imunisasi (nilai simpan => label); entered-in-error hanya tersedia pada edit ----------
function imunisasiStatuses(bool $includeError = true): array
{
    $statuses = ['completed' => 'Selesai (completed)', 'not-done' => 'Tidak Diberikan (not-done)'];
    if ($includeError) {
        $statuses['entered-in-error'] = 'Salah Input (entered-in-error)';
    }
    return $statuses;
}

// ---------- Tujuan kunjungan (sama dengan fitur Kunjungan) ----------
function imunisasiDestinations(): array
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

// ---------- Batas awal tanggal menurut SATUSEHAT (UTC) ----------
function imunisasiMinimumDate(): string
{
    return '2014-06-03 00:00:00';
}

// ---------- System kode vaksin ----------
function imunisasiKfaSystem(): string
{
    return 'http://sys-ids.kemkes.go.id/kfa';
}

function imunisasiCvxSystem(): string
{
    return 'http://hl7.org/fhir/sid/cvx';
}

// ====================================================================
// PILIHAN KHUSUS PENGIRIMAN SATUSEHAT (tidak disimpan di database)
// Sumber: dokumentasi SATUSEHAT resource Immunization, playbook, dan Lampiran Terminologi Imunisasi.
// ====================================================================

// ---------- Peran tenaga medis (performer.function, Immunization Function Codes) ----------
function imunisasiPerformerFunctionSystem(): string
{
    return 'http://terminology.hl7.org/CodeSystem/v2-0443';
}

function imunisasiPerformerFunctions(): array
{
    return [
        'AP' => 'Administering Provider',
        'OP' => 'Ordering Provider',
    ];
}

// ---------- Kategori imunisasi (reasonCode, Lampiran 3 Terminologi Imunisasi) ----------
function imunisasiReasonSystem(): string
{
    return 'http://terminology.kemkes.go.id/CodeSystem/immunization-reason';
}

function imunisasiReasonCategories(): array
{
    return [
        'IM-Dasar'    => 'Imunisasi Program Rutin Dasar',
        'IM-Baduta'   => 'Imunisasi Program Rutin Lanjutan Bawah Dua Tahun',
        'IM-SD'       => 'Imunisasi Program Rutin Lanjutan Sekolah Dasar',
        'IM-WUS'      => 'Imunisasi Program Rutin Lanjutan Wanita Usia Subur',
        'IM-Tambahan' => 'Imunisasi Program Tambahan',
        'IM-Khusus'   => 'Imunisasi Program Khusus',
        'IM-Pilihan'  => 'Imunisasi Pilihan',
    ];
}

// ---------- Kategori imunisasi rutin yang wajib disertai waktu pemberian (Ideal/Kejar) ----------
function imunisasiRoutineCategories(): array
{
    return ['IM-Dasar', 'IM-Baduta', 'IM-SD', 'IM-WUS'];
}

// ---------- Waktu pemberian imunisasi rutin (reasonCode tambahan) ----------
function imunisasiRoutineTimingSystem(): string
{
    return 'http://terminology.kemkes.go.id/CodeSystem/immunization-routine-timing';
}

function imunisasiRoutineTimings(): array
{
    return [
        'IM-Ideal' => 'Imunisasi Ideal',
        'IM-Kejar' => 'Imunisasi Kejar',
    ];
}

// ---------- Validasi pilihan pengiriman dari input form (wajib saat dikirim) ----------
function imunisasiSendOptions(?array $source = null): array
{
    $function = imunisasiInput('performer_function', $source);
    if (!isset(imunisasiPerformerFunctions()[$function])) {
        throw new InvalidArgumentException('Health worker role (performer function) is required for SATUSEHAT.');
    }
    $reason = imunisasiInput('reason_code', $source);
    if (!isset(imunisasiReasonCategories()[$reason])) {
        throw new InvalidArgumentException('Immunization category (reasonCode) is required for SATUSEHAT.');
    }
    $timing = '';
    if (in_array($reason, imunisasiRoutineCategories(), true)) {
        $timing = imunisasiInput('routine_timing', $source);
        if (!isset(imunisasiRoutineTimings()[$timing])) {
            throw new InvalidArgumentException('Routine immunization timing is required for routine immunization categories.');
        }
    }
    return ['performer_function' => $function, 'reason_code' => $reason, 'routine_timing' => $timing];
}

// ====================================================================
// HELPER UMUM (ESCAPE, AKSES, JSON, INPUT, CSRF)
// ====================================================================

function imunisasiEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function imunisasiHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function imunisasiAccountId(): ?int
{
    global $SessionIdAkses;
    return !empty($SessionIdAkses) ? (int) $SessionIdAkses : null;
}

function imunisasiJson(array $payload, int $httpCode = 200): void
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

function imunisasiInput(string $key, ?array $source = null): string
{
    $source = $source ?? $_POST;
    $value = $source[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// ---------- ID positif dari array sumber (0 bila tidak valid) ----------
function imunisasiPostId(string $key, ?array $source = null): int
{
    $source = $source ?? $_POST;
    $id = filter_var($source[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

function imunisasiCsrfToken(): string
{
    if (empty($_SESSION['csrf_imunisasi'])) {
        $_SESSION['csrf_imunisasi'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_imunisasi'];
}

function imunisasiRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_imunisasi'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        imunisasiJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ====================================================================
// FORMAT TAMPILAN DAN WAKTU
// ====================================================================

// ---------- Memotong teks maksimal 20 karakter, teks lengkap pada atribut title ----------
function imunisasiTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    $short = mb_strlen($text, 'UTF-8') <= $limit ? $text : mb_substr($text, 0, $limit, 'UTF-8') . '...';
    return '<span title="' . imunisasiEscape($text) . '">' . imunisasiEscape($short) . '</span>';
}

// ---------- Teks aman HTML, '-' bila kosong ----------
function imunisasiText($value): string
{
    $text = trim((string) ($value ?? ''));
    return imunisasiEscape($text !== '' ? $text : '-');
}

function imunisasiLabel(array $options, $value): string
{
    $value = (string) ($value ?? '');
    return $value === '' ? '-' : ($options[$value] ?? $value);
}

function imunisasiDestinationLabel($code): string
{
    return imunisasiLabel(imunisasiDestinations(), $code);
}

function imunisasiGenderLabel($gender): string
{
    return ['Male' => 'Laki-laki', 'Female' => 'Perempuan'][(string) $gender] ?? '-';
}

// ---------- NIK disensor 3 digit terakhir ----------
function imunisasiMaskNik($nik): string
{
    $nik = trim((string) ($nik ?? ''));
    if ($nik === '') {
        return '-';
    }
    $visible = max(0, strlen($nik) - 3);
    return substr($nik, 0, $visible) . str_repeat('*', strlen($nik) - $visible);
}

// ---------- Badge status imunisasi ----------
function imunisasiStatusBadge($status): string
{
    $badges = [
        'completed'        => ['success', 'Selesai'],
        'not-done'         => ['secondary', 'Tidak Diberikan'],
        'entered-in-error' => ['danger', 'Salah Input'],
    ];
    [$color, $label] = $badges[(string) $status] ?? ['light', (string) $status];
    return '<span class="badge text-bg-' . $color . '" title="' . imunisasiEscape($status) . '">' . imunisasiEscape($label) . '</span>';
}

// ---------- Zona waktu pengguna ----------
function imunisasiUserTimezone(): DateTimeZone
{
    $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        return new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        return new DateTimeZone('UTC');
    }
}

// ---------- Waktu UTC tersimpan pada zona waktu pengguna ----------
function imunisasiFormatDate($value, string $format = 'd/m/Y H:i T'): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone(imunisasiUserTimezone())->format($format) : '-';
}

// ---------- Tanggal tanpa jam (tanggal kedaluwarsa, tanggal lahir) ----------
function imunisasiFormatDay($value): string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($value ?? ''));
    return $date ? $date->format('d/m/Y') : '-';
}

// ---------- Tanggal dan jam lokal pengguna (input form) menjadi UTC 'Y-m-d H:i:s' ----------
function imunisasiLocalToUtc(string $date, string $time, string $label): ?string
{
    if ($date === '' && $time === '') {
        return null;
    }
    if ($date === '' || $time === '') {
        throw new InvalidArgumentException($label . ' requires both a date and a time.');
    }
    $value = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time, imunisasiUserTimezone());
    $errors = DateTimeImmutable::getLastErrors();
    if (!$value || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $value->format('Y-m-d H:i') !== $date . ' ' . $time) {
        throw new InvalidArgumentException($label . ' is not a valid date and time.');
    }
    return $value->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

// ---------- Nilai UTC tersimpan menjadi [tanggal, jam] lokal untuk prefill form ----------
function imunisasiUtcToLocalParts($utc): array
{
    if (empty($utc)) {
        return ['', ''];
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $utc, new DateTimeZone('UTC'));
    if (!$date) {
        return ['', ''];
    }
    $local = $date->setTimezone(imunisasiUserTimezone());
    return [$local->format('Y-m-d'), $local->format('H:i')];
}

// ---------- Label kunjungan: tanggal (tujuan) ----------
function imunisasiEncounterLabel($registrationUtc, $destination): string
{
    return imunisasiFormatDate($registrationUtc) . ' (' . imunisasiDestinationLabel($destination) . ')';
}

function imunisasiFormatUser($name, $userId): string
{
    $name = trim((string) ($name ?? ''));
    if ($name !== '') {
        return $name;
    }
    return !empty($userId) ? 'Account #' . (int) $userId : '-';
}

// ---------- Kode dan display dalam satu teks ----------
function imunisasiCodeText($code, $display): string
{
    $code = trim((string) ($code ?? ''));
    $display = trim((string) ($display ?? ''));
    if ($code === '' && $display === '') {
        return '-';
    }
    return imunisasiEscape(trim($code . ($display !== '' ? ' - ' . $display : '')));
}

// ====================================================================
// AKSES DATA
// ====================================================================

// ---------- JOIN standar: pasien, kunjungan, referensi vaksin, dan tenaga medis ----------
// Referensi dicocokkan dengan ID; bila ID kosong, dengan nama vaksin (FK nama_vaksin ON UPDATE CASCADE).
function imunisasiJoinSql(): string
{
    return ' FROM imunisasi i
             INNER JOIN patient p ON p.patientId = i.patientId
             INNER JOIN encounter e ON e.encounterId = i.encounterId
             LEFT JOIN imunisasi_referensi r ON (i.id_imunisasi_referensi IS NOT NULL AND r.id_imunisasi_referensi = i.id_imunisasi_referensi)
                OR (i.id_imunisasi_referensi IS NULL AND r.nama_vaksin = i.nama_vaksin)
             LEFT JOIN medical_personel m ON m.medicalPersonelId = i.medicalPersonelId';
}

// ---------- SELECT lengkap satu data imunisasi ----------
function imunisasiSelectSql(): string
{
    return 'SELECT i.*,
                COALESCE(r.nama_vaksin, i.nama_vaksin) AS vaccineName,
                r.id_imunisasi_referensi AS referenceId, r.kode_cvx, r.kode_kemenkes, r.display_vaksin, r.system_vaksin,
                r.target_penyakit, r.status AS referenceStatus,
                p.noMedicalRecord, p.satuSehatCode AS patientIhs, p.nik AS patientNik, p.name AS patientName,
                p.gender AS patientGender, p.birthDate AS patientBirthDate,
                e.EncounterCode, e.satuSehatCode AS encounterIhs, e.registrationDatetime, e.destination, e.status AS encounterStatus,
                COALESCE(m.name, i.MedicalPersonelName) AS personelName, m.nik AS personelNik, m.id_practitioner,
                m.medicalPersonelCategory, m.status AS personelStatus,
                creator.name AS createByName, updater.name AS updateByName'
        . imunisasiJoinSql() . '
             LEFT JOIN account creator ON creator.accountId = i.CreateBy
             LEFT JOIN account updater ON updater.accountId = i.UpdateBy';
}

function imunisasiGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(imunisasiSelectSql() . ' WHERE i.id_imunisasi = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Mengambil data untuk fragmen HTML, berhenti bila tidak valid ----------
function imunisasiLoadForFragment(string $feature): array
{
    if (!imunisasiHasAccess($feature)) {
        http_response_code(403);
        echo '<div class="alert alert-danger mb-0"><small>Sesi berakhir atau akses ditolak.</small></div>';
        exit;
    }
    $id = imunisasiPostId('id_imunisasi');
    $record = null;
    if ($id > 0) {
        try {
            $record = imunisasiGetRecord($id);
        } catch (Throwable $exception) {
            error_log('[Imunisasi fragment] ' . $exception->getMessage());
            $record = null;
        }
    }
    if (!$record) {
        http_response_code(404);
        echo '<div class="alert alert-danger mb-0"><small>Data imunisasi tidak ditemukan.</small></div>';
        exit;
    }
    return $record;
}

// ---------- Daftar kunjungan milik pasien (terbaru lebih dulu, semua status) ----------
function imunisasiPatientEncounters(int $patientId): array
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

// ---------- Referensi vaksin berdasarkan ID ----------
function imunisasiReference(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT * FROM imunisasi_referensi WHERE id_imunisasi_referensi = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Body site berdasarkan ID ----------
function imunisasiBodySite(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT id_body_site, body_site_name, body_site_display, body_site_code, body_site_system FROM body_site WHERE id_body_site = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Tenaga medis berdasarkan ID ----------
function imunisasiPersonel(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT medicalPersonelId, name, nik, id_practitioner, medicalPersonelCategory, status FROM medical_personel WHERE medicalPersonelId = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ====================================================================
// FILTER DAN URUTAN TABEL (K16)
// ====================================================================

function imunisasiBuildFilter(array $source): array
{
    $where  = [];
    $params = [];

    $keyword = mb_substr(imunisasiInput('keyword', $source), 0, 255, 'UTF-8');
    if ($keyword !== '') {
        $searchColumns = [
            'noMedicalRecord' => 'p.noMedicalRecord',
            'patientName'     => 'p.name',
            'vaccineName'     => 'COALESCE(r.nama_vaksin, i.nama_vaksin)',
            'personelName'    => 'COALESCE(m.name, i.MedicalPersonelName)',
            'nomor_batch'     => 'i.nomor_batch',
        ];
        $basis = imunisasiInput('keyword_by', $source);
        $columns = isset($searchColumns[$basis]) ? [$searchColumns[$basis]] : array_values($searchColumns);
        $like = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $parts = [];
        foreach ($columns as $index => $column) {
            $parts[] = 'LOWER(COALESCE(' . $column . ", '')) LIKE :keyword" . $index;
            $params[':keyword' . $index] = $like;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }

    $status = imunisasiInput('status_imunisasi', $source);
    if (isset(imunisasiStatuses()[$status])) {
        $where[] = 'i.status_imunisasi = :status';
        $params[':status'] = $status;
    }

    $sent = imunisasiInput('satusehat_status', $source);
    if ($sent === 'sent') {
        $where[] = "COALESCE(i.id_immunization, '') <> ''";
    } elseif ($sent === 'unsent') {
        $where[] = "COALESCE(i.id_immunization, '') = ''";
    }

    // Rentang tanggal pemberian (tanggal lokal pengguna, dibandingkan dalam UTC)
    $timezone = imunisasiUserTimezone();
    $utc = new DateTimeZone('UTC');
    $from = DateTimeImmutable::createFromFormat('!Y-m-d', imunisasiInput('date_from', $source), $timezone);
    if ($from) {
        $where[] = 'i.tanggal_pemberian >= :dateFrom';
        $params[':dateFrom'] = $from->setTimezone($utc)->format('Y-m-d H:i:s');
    }
    $to = DateTimeImmutable::createFromFormat('!Y-m-d', imunisasiInput('date_to', $source), $timezone);
    if ($to) {
        $where[] = 'i.tanggal_pemberian < :dateTo';
        $params[':dateTo'] = $to->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
    }
    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

// ---------- Urutan data (default id_imunisasi terbaru) ----------
function imunisasiBuildOrder(array $source): string
{
    $columns = [
        'noMedicalRecord'      => 'p.noMedicalRecord',
        'patientName'          => 'p.name',
        'registrationDatetime' => 'e.registrationDatetime',
        'tanggal_pemberian'    => 'i.tanggal_pemberian',
        'vaccineName'          => 'vaccineName',
        'personelName'         => 'personelName',
        'id_immunization'      => 'i.id_immunization',
        'status_imunisasi'     => 'i.status_imunisasi',
    ];
    $orderBy   = $columns[imunisasiInput('OrderBy', $source)] ?? 'i.id_imunisasi';
    $direction = strtoupper(imunisasiInput('ShortBy', $source)) === 'ASC' ? 'ASC' : 'DESC';
    return ' ORDER BY ' . $orderBy . ' ' . $direction . ', i.id_imunisasi DESC';
}

// ====================================================================
// VALIDASI DATA IMUNISASI (TAMBAH DAN EDIT)
// ====================================================================

// ---------- Validasi lengkap; mengembalikan data siap simpan ----------
// $existing berisi data tersimpan saat edit (pasien dan kunjungan diambil dari sana, bukan dari input).
// Melempar InvalidArgumentException dengan pesan yang aman ditampilkan.
function imunisasiValidate(?array $existing, bool $sendSatusehat): array
{
    global $Conn;
    $data = [];
    $excludeId = $existing ? (int) $existing['id_imunisasi'] : 0;

    // ---------- Pasien dan kunjungan (tetap saat edit) ----------
    if ($existing) {
        $data['patientId'] = (int) $existing['patientId'];
        $data['encounterId'] = (int) $existing['encounterId'];
    } else {
        $data['patientId'] = imunisasiPostId('patientId');
        if ($data['patientId'] < 1) {
            throw new InvalidArgumentException('Patient is required.');
        }
        $data['encounterId'] = imunisasiPostId('encounterId');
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

    // ---------- Referensi vaksin (Active; referensi lama tetap diterima saat edit) ----------
    $referenceId = imunisasiPostId('id_imunisasi_referensi');
    if ($referenceId < 1) {
        throw new InvalidArgumentException('Vaccine is required.');
    }
    $reference = imunisasiReference($referenceId);
    $keepsReference = $existing && $reference && ((int) ($existing['id_imunisasi_referensi'] ?? 0) === $referenceId
        || (empty($existing['id_imunisasi_referensi']) && (string) $existing['nama_vaksin'] === (string) $reference['nama_vaksin']));
    if (!$reference || (!$keepsReference && (int) $reference['status'] !== 1)) {
        throw new InvalidArgumentException('The selected vaccine was not found or is no longer active.');
    }
    $data['id_imunisasi_referensi'] = $referenceId;
    $data['nama_vaksin'] = (string) $reference['nama_vaksin'];

    // ---------- Waktu pemberian (lokal pengguna -> UTC, K8) ----------
    $given = imunisasiLocalToUtc(imunisasiInput('tanggalPemberianDate'), imunisasiInput('tanggalPemberianTime'), 'Administration time');
    if ($given === null) {
        throw new InvalidArgumentException('Administration time is required.');
    }
    if ($given < imunisasiMinimumDate()) {
        throw new InvalidArgumentException('Administration time must not be earlier than 3 June 2014 (SATUSEHAT rule).');
    }
    if (!empty($registration) && $given < substr((string) $registration, 0, 16) . ':00') {
        throw new InvalidArgumentException('Administration time must not be earlier than the visit registration time (' . imunisasiFormatDate($registration) . ').');
    }
    if ($given > gmdate('Y-m-d H:i:s')) {
        throw new InvalidArgumentException('Administration time must not be in the future.');
    }
    $data['tanggal_pemberian'] = $given;

    // ---------- Status (entered-in-error hanya pada edit) ----------
    $status = imunisasiInput('status_imunisasi');
    if (!isset(imunisasiStatuses($existing !== null)[$status])) {
        throw new InvalidArgumentException('Immunization status is invalid.');
    }
    $data['status_imunisasi'] = $status;

    // ---------- Dosis ke (bilangan bulat >= 1, opsional, K4) ----------
    $dose = imunisasiInput('dosis_ke');
    if ($dose === '') {
        $data['dosis_ke'] = null;
    } else {
        $doseValue = filter_var($dose, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
        if ($doseValue === false) {
            throw new InvalidArgumentException('Dose number must be a whole number of at least 1.');
        }
        $data['dosis_ke'] = (int) $doseValue;
    }

    // ---------- Teks bebas ----------
    $texts = [
        'nomor_batch'     => ['Batch number', 255],
        'produsen_vaksin' => ['Vaccine manufacturer', 255],
        'catatan'         => ['Note', 2000],
    ];
    foreach ($texts as $key => [$label, $max]) {
        $value = imunisasiInput($key);
        if (mb_strlen($value, 'UTF-8') > $max) {
            throw new InvalidArgumentException($label . ' must not exceed ' . $max . ' characters.');
        }
        $data[$key] = $value !== '' ? $value : null;
    }

    // ---------- Tanggal kedaluwarsa (opsional, K1) ----------
    $expiry = imunisasiInput('tanggal_kedaluwarsa');
    if ($expiry === '') {
        $data['tanggal_kedaluwarsa'] = null;
    } else {
        $expiryDate = DateTimeImmutable::createFromFormat('!Y-m-d', $expiry);
        if (!$expiryDate || $expiryDate->format('Y-m-d') !== $expiry) {
            throw new InvalidArgumentException('Expiration date is not a valid date.');
        }
        $data['tanggal_kedaluwarsa'] = $expiry;
    }

    // ---------- Body site (opsional; 'keep' mempertahankan salinan tersimpan saat edit) ----------
    $bodySiteInput = imunisasiInput('id_body_site');
    if ($existing && $bodySiteInput === 'keep') {
        foreach (['body_site_nama', 'body_site_display', 'body_site_code', 'body_site_system'] as $column) {
            $data[$column] = $existing[$column] ?? null;
        }
    } elseif ($bodySiteInput === '') {
        $data['body_site_nama'] = $data['body_site_display'] = $data['body_site_code'] = $data['body_site_system'] = null;
    } else {
        $bodySiteId = imunisasiPostId('id_body_site');
        $bodySite = $bodySiteId > 0 ? imunisasiBodySite($bodySiteId) : null;
        if (!$bodySite) {
            throw new InvalidArgumentException('The selected body site was not found.');
        }
        $data['body_site_nama'] = mb_substr((string) $bodySite['body_site_name'], 0, 255, 'UTF-8');
        $data['body_site_display'] = $bodySite['body_site_display'] !== null ? mb_substr((string) $bodySite['body_site_display'], 0, 255, 'UTF-8') : null;
        $data['body_site_code'] = $bodySite['body_site_code'] !== null ? mb_substr((string) $bodySite['body_site_code'], 0, 255, 'UTF-8') : null;
        $data['body_site_system'] = $bodySite['body_site_system'] !== null ? mb_substr((string) $bodySite['body_site_system'], 0, 255, 'UTF-8') : null;
    }

    // ---------- Tenaga medis (wajib; tenaga medis lama tetap diterima saat edit, K7) ----------
    $personelId = imunisasiPostId('medicalPersonelId');
    if ($personelId < 1) {
        throw new InvalidArgumentException('Health worker is required.');
    }
    $personel = imunisasiPersonel($personelId);
    $keepsPersonel = $existing && (int) ($existing['medicalPersonelId'] ?? 0) === $personelId;
    if (!$personel || (!$keepsPersonel && (int) ($personel['status'] ?? 1) === 0)) {
        throw new InvalidArgumentException('The selected health worker was not found or has been deleted.');
    }
    $data['medicalPersonelId'] = $personelId;
    $data['MedicalPersonelName'] = mb_substr((string) $personel['name'], 0, 255, 'UTF-8');

    // ---------- ID Immunization manual (dikosongkan bila dikirim ke SATUSEHAT) ----------
    $code = $sendSatusehat ? '' : imunisasiInput('id_immunization');
    if ($code !== '') {
        if (!preg_match('/^[A-Za-z0-9\-]{1,255}$/', $code)) {
            throw new InvalidArgumentException('Immunization ID may only contain letters, numbers, and hyphens.');
        }
        $used = $Conn->prepare('SELECT 1 FROM imunisasi WHERE id_immunization = :code AND id_imunisasi <> :id LIMIT 1');
        $used->execute([':code' => $code, ':id' => $excludeId]);
        if ($used->fetchColumn()) {
            throw new InvalidArgumentException('Immunization ID "' . $code . '" is already used by another record.');
        }
    }
    $data['id_immunization'] = $code !== '' ? $code : null;
    return $data;
}

// ---------- Duplikat (K5): pasien + vaksin + dosis (NULL = NULL) + hari pemberian (zona waktu pengguna) ----------
// Data entered-in-error diabaikan.
function imunisasiFindDuplicate(array $data, int $excludeId = 0): ?array
{
    global $Conn;
    if ($data['status_imunisasi'] === 'entered-in-error') {
        return null;
    }
    $given = new DateTimeImmutable($data['tanggal_pemberian'], new DateTimeZone('UTC'));
    $dayStart = new DateTimeImmutable($given->setTimezone(imunisasiUserTimezone())->format('Y-m-d'), imunisasiUserTimezone());
    $utc = new DateTimeZone('UTC');
    $stmt = $Conn->prepare(
        "SELECT id_imunisasi, tanggal_pemberian FROM imunisasi
         WHERE patientId = :patientId AND nama_vaksin = :vaccine AND dosis_ke <=> :dose
           AND status_imunisasi <> 'entered-in-error' AND id_imunisasi <> :excludeId
           AND tanggal_pemberian >= :dayStart AND tanggal_pemberian < :dayEnd
         LIMIT 1"
    );
    $stmt->bindValue(':patientId', $data['patientId'], PDO::PARAM_INT);
    $stmt->bindValue(':vaccine', $data['nama_vaksin'], PDO::PARAM_STR);
    $stmt->bindValue(':dose', $data['dosis_ke'], $data['dosis_ke'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':excludeId', $excludeId, PDO::PARAM_INT);
    $stmt->bindValue(':dayStart', $dayStart->setTimezone($utc)->format('Y-m-d H:i:s'), PDO::PARAM_STR);
    $stmt->bindValue(':dayEnd', $dayStart->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s'), PDO::PARAM_STR);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function imunisasiDuplicateMessage(array $duplicate, array $data): string
{
    return 'The same vaccine' . ($data['dosis_ke'] !== null ? ' and dose (' . $data['dosis_ke'] . ')' : '')
        . ' was already recorded for this patient on the same day at ' . imunisasiFormatDate($duplicate['tanggal_pemberian'])
        . ' (record #' . (int) $duplicate['id_imunisasi'] . ').';
}

// ---------- Kunci bernama (GET_LOCK) agar dua penyimpanan bersamaan tidak sama-sama lolos cek ----------
function imunisasiAcquireLock(string $name, int $timeout = 5): bool
{
    global $Conn;
    try {
        return (int) $Conn->query('SELECT GET_LOCK(' . $Conn->quote($name) . ', ' . $timeout . ')')->fetchColumn() === 1;
    } catch (Throwable $exception) {
        error_log('[Imunisasi lock] ' . $exception->getMessage());
        return false;
    }
}

function imunisasiReleaseLock(string $name): void
{
    global $Conn;
    try {
        $Conn->query('SELECT RELEASE_LOCK(' . $Conn->quote($name) . ')');
    } catch (Throwable $exception) {
        error_log('[Imunisasi unlock] ' . $exception->getMessage());
    }
}

// ---------- Kolom yang ditulis saat insert/update ----------
function imunisasiWritableColumns(): array
{
    return [
        'id_immunization', 'patientId', 'encounterId', 'id_imunisasi_referensi', 'nama_vaksin', 'tanggal_pemberian',
        'status_imunisasi', 'dosis_ke', 'nomor_batch', 'tanggal_kedaluwarsa', 'produsen_vaksin',
        'body_site_nama', 'body_site_display', 'body_site_code', 'body_site_system',
        'medicalPersonelId', 'MedicalPersonelName', 'catatan',
    ];
}

function imunisasiWritableParameters(array $data): array
{
    $parameters = [];
    foreach (imunisasiWritableColumns() as $column) {
        $parameters[':' . $column] = $data[$column] ?? null;
    }
    return $parameters;
}

// ====================================================================
// SATUSEHAT: RESOURCE IMMUNIZATION
// ====================================================================

// ---------- Organization ID dari kredensial SATUSEHAT aktif (tanpa membuat token) ----------
function imunisasiActiveOrganizationId(): string
{
    global $Conn;
    try {
        return trim((string) $Conn->query('SELECT organizationId FROM satusehat WHERE status = 1 LIMIT 1')->fetchColumn());
    } catch (Throwable $exception) {
        error_log('[Imunisasi organization] ' . $exception->getMessage());
        return '';
    }
}

// ---------- Waktu UTC tersimpan menjadi format FHIR (ISO 8601, +00:00) ----------
function imunisasiFhirDateTime($utc): string
{
    try {
        return (new DateTimeImmutable((string) $utc, new DateTimeZone('UTC')))->format('Y-m-d\TH:i:sP');
    } catch (Throwable $exception) {
        return '';
    }
}

// ---------- Daftar kekurangan data sebelum dikirim ke SATUSEHAT (kosong = siap) ----------
function imunisasiMissing(array $record): array
{
    $missing = [];
    $empty = static fn($value): bool => trim((string) ($value ?? '')) === '';
    if ($empty($record['patientIhs'] ?? null)) {
        $missing[] = 'The patient has no IHS ID yet.';
    }
    if ($empty($record['encounterIhs'] ?? null)) {
        $missing[] = 'The visit has no SATUSEHAT Encounter ID yet. Send the visit through Encounter Resume first.';
    }
    if ($empty($record['kode_kemenkes'] ?? null) && $empty($record['kode_cvx'] ?? null)) {
        $missing[] = 'The vaccine reference has neither a KFA code nor a CVX code.';
    }
    if (empty($record['medicalPersonelId'])) {
        $missing[] = 'The health worker record no longer exists. Select a health worker again.';
    } elseif ($empty($record['id_practitioner'] ?? null)) {
        $missing[] = 'The health worker has no SATUSEHAT practitioner ID.';
    }
    if (($record['status_imunisasi'] ?? '') === 'completed') {
        if ($empty($record['nomor_batch'] ?? null)) {
            $missing[] = 'Batch number is required for a completed immunization.';
        }
        if ($empty($record['tanggal_kedaluwarsa'] ?? null)) {
            $missing[] = 'Expiration date is required for a completed immunization.';
        }
    }
    if (($record['status_imunisasi'] ?? '') === 'entered-in-error' && $empty($record['id_immunization'] ?? null)) {
        $missing[] = 'Records marked entered-in-error that were never sent do not need to be sent to SATUSEHAT.';
    }
    if (imunisasiActiveOrganizationId() === '') {
        $missing[] = 'There is no active SATUSEHAT credential with an Organization ID.';
    }
    return $missing;
}

// ---------- Menyusun resource Immunization dari data tersimpan (bagian J rencana) ----------
function imunisasiResource(array $record, string $organizationId, array $options = []): array
{
    $vaccineDisplay = trim((string) ($record['display_vaksin'] ?? '')) !== '' ? (string) $record['display_vaksin'] : (string) $record['vaccineName'];
    $coding = [];
    if (trim((string) ($record['kode_kemenkes'] ?? '')) !== '') {
        $coding[] = ['system' => imunisasiKfaSystem(), 'code' => (string) $record['kode_kemenkes'], 'display' => $vaccineDisplay];
    }
    if (trim((string) ($record['kode_cvx'] ?? '')) !== '') {
        $coding[] = [
            'system'  => trim((string) ($record['system_vaksin'] ?? '')) ?: imunisasiCvxSystem(),
            'code'    => (string) $record['kode_cvx'],
            'display' => $vaccineDisplay,
        ];
    }

    $resource = [
        'resourceType' => 'Immunization',
        'identifier'   => [[
            'system' => 'http://sys-ids.kemkes.go.id/immunization/' . $organizationId,
            'use'    => 'official',
            'value'  => (string) $record['id_imunisasi'],
        ]],
        'status'       => (string) $record['status_imunisasi'],
        'vaccineCode'  => ['coding' => $coding, 'text' => (string) $record['vaccineName']],
        'patient'      => ['reference' => 'Patient/' . $record['patientIhs'], 'display' => (string) $record['patientName']],
        'encounter'    => ['reference' => 'Encounter/' . $record['encounterIhs']],
        'occurrenceDateTime' => imunisasiFhirDateTime($record['tanggal_pemberian']),
        'recorded'     => imunisasiFhirDateTime($record['CreateAt']),
        'primarySource' => true,
    ];
    if (trim((string) ($record['nomor_batch'] ?? '')) !== '') {
        $resource['lotNumber'] = (string) $record['nomor_batch'];
    }
    if (trim((string) ($record['tanggal_kedaluwarsa'] ?? '')) !== '') {
        $resource['expirationDate'] = (string) $record['tanggal_kedaluwarsa'];
    }
    // Body site dikirim apa adanya sesuai system tersimpan (K3)
    if (trim((string) ($record['body_site_code'] ?? '')) !== '') {
        $siteCoding = ['code' => (string) $record['body_site_code']];
        if (trim((string) ($record['body_site_system'] ?? '')) !== '') {
            $siteCoding = ['system' => (string) $record['body_site_system']] + $siteCoding;
        }
        if (trim((string) ($record['body_site_display'] ?? '')) !== '') {
            $siteCoding['display'] = (string) $record['body_site_display'];
        }
        $resource['site'] = ['coding' => [$siteCoding]];
    }
    // Peran tenaga medis (performer.function AP/OP) dipilih pada form kirim dan tidak disimpan
    if (trim((string) ($record['id_practitioner'] ?? '')) !== '') {
        $performer = [];
        $function = (string) ($options['performer_function'] ?? '');
        if (isset(imunisasiPerformerFunctions()[$function])) {
            $performer['function'] = ['coding' => [[
                'system'  => imunisasiPerformerFunctionSystem(),
                'code'    => $function,
                'display' => imunisasiPerformerFunctions()[$function],
            ]]];
        }
        $performer['actor'] = ['reference' => 'Practitioner/' . $record['id_practitioner'], 'display' => (string) $record['personelName']];
        $resource['performer'] = [$performer];
    }
    // Kategori imunisasi (reasonCode); untuk imunisasi rutin, waktu pemberian (Ideal/Kejar) menjadi coding kedua pada reasonCode yang sama
    $reason = (string) ($options['reason_code'] ?? '');
    if (isset(imunisasiReasonCategories()[$reason])) {
        $resource['reasonCode'] = [['coding' => [[
            'system'  => imunisasiReasonSystem(),
            'code'    => $reason,
            'display' => imunisasiReasonCategories()[$reason],
        ]]]];
        $timing = (string) ($options['routine_timing'] ?? '');
        if (isset(imunisasiRoutineTimings()[$timing])) {
            $resource['reasonCode'][0]['coding'][] = [
                'system'  => imunisasiRoutineTimingSystem(),
                'code'    => $timing,
                'display' => imunisasiRoutineTimings()[$timing],
            ];
        }
    }
    if (trim((string) ($record['catatan'] ?? '')) !== '') {
        $resource['note'] = [['text' => (string) $record['catatan']]];
    }
    // Dosis ke -> protocolApplied.doseNumberPositiveInt; targetDisease tidak dikirim (K4)
    if (!empty($record['dosis_ke'])) {
        $resource['protocolApplied'] = [['doseNumberPositiveInt' => (int) $record['dosis_ke']]];
    }
    return $resource;
}

// ---------- Token, base URL, dan organisasi dari kredensial SATUSEHAT aktif ----------
function imunisasiSatusehatContext(): array
{
    global $Conn;
    $tokenResult = generateTokenSatusehat($Conn);
    if (($tokenResult['status'] ?? '') !== 'success') {
        error_log('[Imunisasi SATUSEHAT] Token generation failed.');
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

// ---------- Permintaan HTTP ke /fhir-r4/v1/Immunization; mengembalikan [kode HTTP, body JSON, body mentah] ----------
function imunisasiSatusehatRequest(array $context, string $method, string $path = '', ?array $body = null): array
{
    $curl = curl_init();
    $options = [
        CURLOPT_URL            => $context['baseUrl'] . '/fhir-r4/v1/Immunization' . $path,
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
        error_log('[Imunisasi SATUSEHAT] Request failed: ' . $curlError);
        throw new UnexpectedValueException('Unable to reach SATUSEHAT right now.');
    }
    if ($httpCode < 200 || $httpCode >= 300) {
        error_log('[Imunisasi SATUSEHAT] ' . $method . ' HTTP ' . $httpCode . ': ' . substr((string) $response, 0, 500));
    }
    $decoded = json_decode((string) $response, true);
    return [$httpCode, is_array($decoded) ? $decoded : [], (string) $response];
}

// ---------- Respons SATUSEHAT apa adanya untuk ditampilkan (JSON rapi, atau teks mentah) ----------
function imunisasiRawResponse(array $body, string $raw): string
{
    if ($body) {
        return (string) json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    $raw = trim($raw);
    return $raw !== '' ? mb_substr($raw, 0, 5000, 'UTF-8') : '(empty response body)';
}

// ---------- Pesan singkat dari OperationOutcome / fault SATUSEHAT ----------
function imunisasiErrorMessage(int $httpCode, array $body): string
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

// ---------- Kirim imunisasi (POST baru atau PUT bila sudah memiliki ID) ----------
// Mengembalikan ['ok' => bool, 'id' => string, 'message' => string, 'http_code' => int, 'response' => string, 'missing' => array].
function imunisasiSend(int $id, array $options): array
{
    global $Conn;
    $record = imunisasiGetRecord($id);
    if (!$record) {
        return ['ok' => false, 'message' => 'The immunization record was not found.'];
    }
    $missing = imunisasiMissing($record);
    if ($missing) {
        return ['ok' => false, 'message' => 'The data is not complete for SATUSEHAT.', 'missing' => $missing];
    }
    try {
        $context = imunisasiSatusehatContext();
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }
    if ($context['organizationId'] === '') {
        return ['ok' => false, 'message' => 'The active SATUSEHAT credential has no organization ID.'];
    }

    $resource = imunisasiResource($record, $context['organizationId'], $options);
    $existingId = trim((string) ($record['id_immunization'] ?? ''));
    $path = '';
    if ($existingId !== '') {
        $resource['id'] = $existingId;
        $path = '/' . rawurlencode($existingId);
    }
    try {
        [$httpCode, $body, $raw] = imunisasiSatusehatRequest($context, $existingId !== '' ? 'PUT' : 'POST', $path, $resource);
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }
    if (($httpCode !== 200 && $httpCode !== 201) || ($body['resourceType'] ?? '') !== 'Immunization' || empty($body['id'])) {
        return [
            'ok'        => false,
            'message'   => imunisasiErrorMessage($httpCode, $body),
            'http_code' => $httpCode,
            'response'  => imunisasiRawResponse($body, $raw),
        ];
    }
    $immunizationId = mb_substr((string) $body['id'], 0, 255, 'UTF-8');
    $Conn->prepare('UPDATE imunisasi SET id_immunization = :code WHERE id_imunisasi = :id')
        ->execute([':code' => $immunizationId, ':id' => $id]);
    return ['ok' => true, 'id' => $immunizationId];
}

// ====================================================================
// RENDER FRAGMEN
// ====================================================================

// ---------- Menampilkan baris label/nilai (nilai sudah aman HTML) ----------
function imunisasiRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . imunisasiEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

// ---------- Field peran tenaga medis dan kategori imunisasi (hanya untuk pengiriman, tidak disimpan) ----------
function imunisasiRenderSendOptions(string $prefix): void
{
    $id = static fn(string $field): string => imunisasiEscape($prefix . '_' . $field);
    ?>
    <div class="row g-3">
        <div class="col-12">
            <label class="form-label" for="<?= $id('performer_function') ?>">Peran Tenaga Medis <span class="text-danger">*</span></label>
            <select class="form-select" id="<?= $id('performer_function') ?>" name="performer_function" required>
                <?php foreach (imunisasiPerformerFunctions() as $code => $display): ?>
                    <option value="<?= imunisasiEscape($code) ?>"<?= $code === 'AP' ? ' selected' : '' ?>><?= imunisasiEscape($code . ' - ' . $display) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="form-text text-muted">AP: tenaga medis yang memberikan/menyuntikkan vaksin. OP: tenaga medis yang meminta imunisasi.</small>
        </div>
        <div class="col-12">
            <label class="form-label" for="<?= $id('reason_code') ?>">Kategori Imunisasi <span class="text-danger">*</span></label>
            <select class="form-select imunisasi-reason-code" id="<?= $id('reason_code') ?>" name="reason_code" required>
                <option value="">Pilih Kategori</option>
                <?php foreach (imunisasiReasonCategories() as $code => $display): ?>
                    <option value="<?= imunisasiEscape($code) ?>" data-routine="<?= in_array($code, imunisasiRoutineCategories(), true) ? '1' : '0' ?>"><?= imunisasiEscape($code . ' - ' . $display) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 imunisasi-routine-timing d-none">
            <label class="form-label" for="<?= $id('routine_timing') ?>">Waktu Pemberian Imunisasi Rutin <span class="text-danger">*</span></label>
            <select class="form-select" id="<?= $id('routine_timing') ?>" name="routine_timing" disabled>
                <option value="">Pilih Waktu Pemberian</option>
                <?php foreach (imunisasiRoutineTimings() as $code => $display): ?>
                    <option value="<?= imunisasiEscape($code) ?>"><?= imunisasiEscape($code . ' - ' . $display) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="form-text text-muted">Wajib untuk kategori imunisasi rutin.</small>
        </div>
        <div class="col-12">
            <small class="text-muted"><i class="bi bi-info-circle" aria-hidden="true"></i> Peran tenaga medis dan kategori imunisasi hanya dipakai untuk pengiriman ke SATUSEHAT dan tidak disimpan.</small>
        </div>
    </div>
    <?php
}

// ---------- Judul segmen ----------
function imunisasiRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . imunisasiEscape($title) . '</h6>';
}

// ---------- Informasi referensi imunisasi (vaksin) ----------
function imunisasiRenderReference(array $data): void
{
    imunisasiRenderSection('Informasi Referensi Imunisasi');
    $name = imunisasiText($data['vaccineName']);
    if (empty($data['referenceId'])) {
        $name .= ' <small class="text-muted">(referensi tidak ditemukan; nama dari data imunisasi)</small>';
    } elseif ((int) ($data['referenceStatus'] ?? 1) !== 1) {
        $name .= ' <span class="badge text-bg-danger">Referensi Deleted</span>';
    }
    imunisasiRenderRows([
        'Nama Vaksin'         => $name,
        'Kode CVX'            => imunisasiText($data['kode_cvx']),
        'Kode Kemenkes (KFA)' => imunisasiText($data['kode_kemenkes']),
        'Display'             => imunisasiText($data['display_vaksin']),
        'System'              => imunisasiText($data['system_vaksin']),
        'Target Penyakit'     => imunisasiText($data['target_penyakit']),
    ]);
}

// ---------- Informasi imunisasi (waktu, status, dosis, batch) ----------
function imunisasiRenderImmunization(array $data): void
{
    imunisasiRenderSection('Informasi Imunisasi');
    imunisasiRenderRows([
        'Waktu Pemberian'     => imunisasiEscape(imunisasiFormatDate($data['tanggal_pemberian'])),
        'Status'              => imunisasiStatusBadge($data['status_imunisasi']),
        'Dosis Ke'            => imunisasiText($data['dosis_ke']),
        'Nomor Batch'         => imunisasiText($data['nomor_batch']),
        'Tanggal Kedaluwarsa' => imunisasiEscape(imunisasiFormatDay($data['tanggal_kedaluwarsa'])),
        'Produsen Vaksin'     => imunisasiText($data['produsen_vaksin']),
        'ID Immunization'     => trim((string) ($data['id_immunization'] ?? '')) !== ''
            ? '<span class="text-success">' . imunisasiEscape($data['id_immunization']) . '</span>'
            : '-',
    ]);
}

// ---------- Ringkasan pasien, kunjungan, vaksin, dan imunisasi (dipakai hapus dan kirim) ----------
function imunisasiRenderSummary(array $data): void
{
    imunisasiRenderSection('Informasi Pasien');
    imunisasiRenderRows([
        'No.RM'       => imunisasiText($data['noMedicalRecord']),
        'Nama Pasien' => imunisasiText($data['patientName']),
    ]);
    imunisasiRenderSection('Informasi Kunjungan');
    imunisasiRenderRows([
        'Kode Kunjungan'    => imunisasiText($data['EncounterCode']),
        'Tanggal Kunjungan' => imunisasiEscape(imunisasiEncounterLabel($data['registrationDatetime'], $data['destination'])),
    ]);
    imunisasiRenderReference($data);
    imunisasiRenderImmunization($data);
}
