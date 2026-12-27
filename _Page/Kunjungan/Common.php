<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur Kunjungan (tabel `encounter`).
 * Helper tampilan pasien (escape, format tanggal, usia, sensor NIK) dipakai ulang dari fitur Pasien.
 */

require_once __DIR__ . '/../Pasien/Common.php';

// ====================================================================
// DAFTAR PILIHAN (ENUM) SESUAI SKEMA TABEL `encounter`
// ====================================================================

// ---------- Tujuan kunjungan (kode => [label singkat, arti]) ----------
function encounterDestinations(): array
{
    return [
        'AMB'    => ['Rawat Jalan', 'Ambulatory (Kunjungan Rawat Jalan)'],
        'IMP'    => ['Rawat Inap', 'Inpatient Encounter (Kunjungan Rawat Inap)'],
        'EMER'   => ['IGD', 'Emergency (Kunjungan Gawat Darurat/IGD)'],
        'OBSENC' => ['Observasi', 'Observation Encounter (Kunjungan Observasi)'],
        'VR'     => ['Virtual', 'Virtual (Kunjungan Virtual atau Telemedicine)'],
        'HH'     => ['Home Care', 'Home Health (Pelayanan Kesehatan di Rumah / Home Care)'],
    ];
}

// ---------- Prioritas (kode => [label singkat, arti]) ----------
function encounterPriorities(): array
{
    return [
        'R'  => ['Rutin', 'Routine (Prioritas Rutin/Biasa)'],
        'UR' => ['Mendesak', 'Urgent (Prioritas Mendesak)'],
        'EM' => ['Gawat Darurat', 'Emergency (Prioritas Gawat Darurat)'],
        'EL' => ['Elektif', 'Elective (Prioritas Terencana atau Elektif)'],
    ];
}

// ---------- Status kunjungan (kode => [label singkat, kelas badge]) ----------
function encounterStatuses(): array
{
    return [
        'planned'          => ['Direncanakan', 'text-bg-secondary'],
        'arrived'          => ['Tiba', 'text-bg-info'],
        'triaged'          => ['Triase', 'text-bg-warning'],
        'in-progress'      => ['Dilayani', 'text-bg-primary'],
        'onleave'          => ['Jeda', 'text-bg-light border'],
        'finished'         => ['Selesai', 'text-bg-success'],
        'cancelled'        => ['Dibatalkan', 'text-bg-dark'],
        'entered-in-error' => ['Salah Input', 'text-bg-danger'],
        'unknown'          => ['Tidak Diketahui', 'text-bg-light border'],
    ];
}

// ---------- Tipe performer (kode => label) ----------
function encounterPerformerTypes(): array
{
    return [
        'ATND' => 'DPJP (Attender)',
        'CON'  => 'Konsultan (Consultant)',
        'REF'  => 'Perujuk (Referrer)',
        'ADM'  => 'Penerima Pasien (Admitter)',
        'DIS'  => 'Pemulang Pasien (Discharger)',
    ];
}

// ---------- Batas panjang kolom sesuai skema ----------
function encounterColumnLimits(): array
{
    return [
        'EncounterCode'         => 20,
        'satuSehatCode'         => 50,
        'reasonForVisit'        => 100,
        'chiefComplaint'        => 65535,
        'assuranceName'         => 100,
        'assuranceNumber'       => 50,
        'emergencyContactName'  => 100,
        'emergencyContactPhone' => 20,
    ];
}

// ====================================================================
// HELPER UMUM (AKSES, JSON, CSRF)
// ====================================================================

function encounterHasAccess(string $feature): bool
{
    return patientHasAccess($feature);
}

// ---------- Hanya memastikan pengguna sudah login (dipakai fitur ekspor) ----------
function encounterIsLoggedIn(): bool
{
    global $SessionIdAkses;
    return !empty($SessionIdAkses);
}

function encounterCsrfToken(): string
{
    if (empty($_SESSION['csrf_encounter'])) {
        $_SESSION['csrf_encounter'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_encounter'];
}

function encounterRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected = (string)($_SESSION['csrf_encounter'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        patientJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ---------- ID positif opsional dari POST ----------
function encounterOptionalId(string $key, string $label): ?int
{
    $value = patientInput($key);
    if ($value === '') {
        return null;
    }
    $id = filter_var($value, FILTER_VALIDATE_INT);
    if ($id === false || $id < 1) {
        throw new InvalidArgumentException('The selected ' . $label . ' is invalid.');
    }
    return (int)$id;
}

// ---------- Zona waktu pengguna ----------
function encounterUserTimezone(): DateTimeZone
{
    $timezoneName = (string)($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        return new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        return new DateTimeZone('UTC');
    }
}

// ====================================================================
// FORM DATA DAN VALIDASI
// ====================================================================

// ---------- Membaca seluruh field form tambah/edit ----------
function encounterReadFormData(): array
{
    $assurance = patientInput('assurance') === '1' ? 1 : 0;
    return [
        'patientId'             => encounterOptionalId('patientId', 'patient'),
        'EncounterCode'         => patientInput('EncounterCode'),
        'registrationDate'      => patientInput('registrationDate'),
        'registrationTime'      => patientInput('registrationTime'),
        'reasonForVisit'        => patientInput('reasonForVisit'),
        'chiefComplaint'        => patientOptionalInput('chiefComplaint'),
        'priority'              => patientInput('priority'),
        'destination'           => patientInput('destination'),
        'polyclinicId'          => encounterOptionalId('polyclinicId', 'polyclinic'),
        'inpatientClassId'      => encounterOptionalId('inpatientClassId', 'inpatient class'),
        'inpatientRoomId'       => encounterOptionalId('inpatientRoomId', 'inpatient room'),
        'inpatientBedId'        => encounterOptionalId('inpatientBedId', 'inpatient bed'),
        'assurance'             => $assurance,
        // Nama dan nomor asuransi dikosongkan bila bukan pasien asuransi
        'assuranceName'         => $assurance === 1 ? patientOptionalInput('assuranceName') : null,
        'assuranceNumber'       => $assurance === 1 ? patientOptionalInput('assuranceNumber') : null,
        'emergencyContactName'  => patientOptionalInput('emergencyContactName'),
        'emergencyContactPhone' => patientOptionalInput('emergencyContactPhone'),
        'status'                => patientInput('status'),
        'sendSatusehat'         => patientInput('sendSatusehat') === '1',
        'satuSehatCode'         => patientInput('sendSatusehat') === '1' ? null : patientOptionalInput('satuSehatCode'),
        'medicalPersonelId'     => encounterOptionalId('medicalPersonelId', 'attending practitioner'),
        // Episode Of Care (opsional; fitur Episode Of Care Resume)
        'episodeOfCareId'       => encounterOptionalId('episodeOfCareId', 'episode of care'),
    ];
}

// ---------- Validasi wajib, enum, format, dan panjang; mengisi registrationDatetime (UTC) ----------
function encounterValidateRecord(array $data): array
{
    if ($data['patientId'] === null) {
        throw new InvalidArgumentException('Select a patient.');
    }
    foreach (['EncounterCode', 'registrationDate', 'registrationTime', 'priority', 'destination', 'status'] as $field) {
        if (trim((string)$data[$field]) === '') {
            throw new InvalidArgumentException('Patient, visit code, visit date and time, priority, destination, and status are required.');
        }
    }
    if (!preg_match('/^[A-Za-z0-9.\-\/]+$/', $data['EncounterCode'])) {
        throw new InvalidArgumentException('Visit code may contain letters, digits, dots, dashes, and slashes only.');
    }
    if (!array_key_exists($data['priority'], encounterPriorities())) {
        throw new InvalidArgumentException('The selected priority is invalid.');
    }
    if (!array_key_exists($data['destination'], encounterDestinations())) {
        throw new InvalidArgumentException('The selected destination is invalid.');
    }
    if (!array_key_exists($data['status'], encounterStatuses())) {
        throw new InvalidArgumentException('The selected status is invalid.');
    }

    // Tanggal dan jam kunjungan diisi dalam zona waktu pengguna, disimpan dalam UTC
    $local = DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i',
        $data['registrationDate'] . ' ' . substr($data['registrationTime'], 0, 5),
        encounterUserTimezone()
    );
    if (!$local || $local->format('Y-m-d') !== $data['registrationDate'] || !preg_match('/^[0-9]{2}:[0-9]{2}(:[0-9]{2})?$/', $data['registrationTime'])) {
        throw new InvalidArgumentException('Visit date and time are invalid.');
    }
    $data['registrationDatetime'] = $local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');

    // Alasan kunjungan mengikuti nilai bawaan database bila kosong
    if ($data['reasonForVisit'] === '') {
        $data['reasonForVisit'] = 'Berobat';
    }

    $phone = (string)($data['emergencyContactPhone'] ?? '');
    if ($phone !== '' && !preg_match('/^[0-9]+$/', $phone)) {
        throw new InvalidArgumentException('Emergency contact phone may contain digits only.');
    }
    $ihs = (string)($data['satuSehatCode'] ?? '');
    if ($ihs !== '' && !preg_match('/^[A-Za-z0-9\-]+$/', $ihs)) {
        throw new InvalidArgumentException('Encounter ID may contain letters, digits, and dashes only.');
    }
    if ($data['assurance'] === 1 && $data['assuranceName'] === null) {
        throw new InvalidArgumentException('Assurance name is required for an insured visit.');
    }
    if ($data['sendSatusehat'] && $data['medicalPersonelId'] === null) {
        throw new InvalidArgumentException('Select the attending practitioner (DPJP) to send the visit to SATUSEHAT.');
    }

    foreach (encounterColumnLimits() as $field => $limit) {
        $value = (string)($data[$field] ?? '');
        $length = $field === 'chiefComplaint' ? strlen($value) : mb_strlen($value, 'UTF-8');
        if ($length > $limit) {
            throw new InvalidArgumentException('The ' . $field . ' field exceeds its maximum length of ' . $limit . ' characters.');
        }
    }
    return $data;
}

// ---------- Validasi relasi: pasien, poli, kelas-ruang-bed, DPJP, dan duplikat ----------
function encounterValidateRelations(array $data, int $excludeId = 0, array $current = []): void
{
    global $Conn;

    $exists = static function (string $sql, array $parameters) use ($Conn): bool {
        $stmt = $Conn->prepare($sql);
        $stmt->execute($parameters);
        return (bool)$stmt->fetchColumn();
    };

    if (!$exists('SELECT 1 FROM patient WHERE patientId = :id LIMIT 1', [':id' => $data['patientId']])) {
        throw new InvalidArgumentException('The selected patient was not found.');
    }

    // Data aktif wajib, kecuali nilai yang sudah tersimpan sebelumnya (form edit)
    if ($data['polyclinicId'] !== null
        && (int)($current['polyclinicId'] ?? 0) !== $data['polyclinicId']
        && !$exists('SELECT 1 FROM polyclinic WHERE polyclinicId = :id AND polyclinicStatus = 1 LIMIT 1', [':id' => $data['polyclinicId']])) {
        throw new InvalidArgumentException('The selected polyclinic is not available.');
    }

    // Hierarki rawat inap: ruang butuh kelas, tempat tidur butuh ruang
    if (($data['inpatientRoomId'] !== null && $data['inpatientClassId'] === null)
        || ($data['inpatientBedId'] !== null && $data['inpatientRoomId'] === null)) {
        throw new InvalidArgumentException('Select the inpatient class, room, and bed in order.');
    }
    $hierarchy = [
        ['inpatientClassId', 'SELECT 1 FROM inpatient_class WHERE inpatientClassId = :id AND status = 1 LIMIT 1', null, 'inpatient class'],
        ['inpatientRoomId', 'SELECT 1 FROM inpatient_room WHERE inpatientRoomId = :id AND inpatientClassId = :parent AND status = 1 LIMIT 1', 'inpatientClassId', 'inpatient room'],
        ['inpatientBedId', 'SELECT 1 FROM inpatient_bed WHERE inpatientBedId = :id AND inpatientRoomId = :parent AND status = 1 LIMIT 1', 'inpatientRoomId', 'inpatient bed'],
    ];
    foreach ($hierarchy as [$field, $sql, $parentField, $label]) {
        if ($data[$field] === null) {
            continue;
        }
        $unchanged = (int)($current[$field] ?? 0) === $data[$field]
            && ($parentField === null || (int)($current[$parentField] ?? 0) === $data[$parentField]);
        if ($unchanged) {
            continue;
        }
        $parameters = [':id' => $data[$field]];
        if ($parentField !== null) {
            $parameters[':parent'] = $data[$parentField];
        }
        if (!$exists($sql, $parameters)) {
            throw new InvalidArgumentException('The selected ' . $label . ' is not available.');
        }
    }

    if ($data['medicalPersonelId'] !== null
        && !$exists('SELECT 1 FROM medical_personel WHERE medicalPersonelId = :id LIMIT 1', [':id' => $data['medicalPersonelId']])) {
        throw new InvalidArgumentException('The selected attending practitioner was not found.');
    }

    encounterValidateEpisodeOfCare($data, $excludeId, $current);

    // Duplikat kode kunjungan dan ID Encounter SATUSEHAT
    $duplicates = [
        'EncounterCode' => 'Visit code is already in use.',
        'satuSehatCode' => 'Encounter ID is already in use.',
    ];
    foreach ($duplicates as $field => $message) {
        $value = (string)($data[$field] ?? '');
        if ($value === '') {
            continue;
        }
        $sql = 'SELECT 1 FROM encounter WHERE `' . $field . '` = :value';
        $parameters = [':value' => $value];
        if ($excludeId > 0) {
            $sql .= ' AND encounterId <> :id';
            $parameters[':id'] = $excludeId;
        }
        if ($exists($sql . ' LIMIT 1', $parameters)) {
            throw new DomainException($message);
        }
    }
}

// ---------- Validasi Episode Of Care (opsional; aturan fitur Episode Of Care Resume K13, K15) ----------
// - Kunjungan awal suatu EOC: pasien tidak dapat diganti, EOC tidak dapat dilepas/diganti,
//   dan tanggalnya tidak boleh melewati Tanggal Mulai EOC.
// - Kunjungan lain: EOC milik pasien yang sama dan tanggal kunjungan (zona waktu pengguna) dalam periode EOC.
function encounterValidateEpisodeOfCare(array $data, int $excludeId, array $current): void
{
    global $Conn;
    $episodeOfCareId = $data['episodeOfCareId'] ?? null;

    $baseEpisodeId = false;
    if ($excludeId > 0) {
        $baseStmt = $Conn->prepare('SELECT episodeOfCareId FROM episode_of_care WHERE encounterId = :id LIMIT 1');
        $baseStmt->execute([':id' => $excludeId]);
        $baseEpisodeId = $baseStmt->fetchColumn();
        if ($baseEpisodeId !== false) {
            if ((int)$data['patientId'] !== (int)($current['patientId'] ?? 0)) {
                throw new InvalidArgumentException('This visit is the initial visit of an episode of care, so its patient cannot be changed.');
            }
            if ((int)$episodeOfCareId !== (int)$baseEpisodeId) {
                throw new InvalidArgumentException('This visit is the initial visit of an episode of care and cannot be removed from it.');
            }
        }
    }
    if ($episodeOfCareId === null) {
        return;
    }

    $stmt = $Conn->prepare('SELECT patientId, episodeOfCareStart, episodeOfCareEnd, episodeOfCareStatus FROM episode_of_care WHERE episodeOfCareId = :id LIMIT 1');
    $stmt->execute([':id' => $episodeOfCareId]);
    $episode = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$episode) {
        throw new InvalidArgumentException('The selected episode of care was not found.');
    }
    if ((int)$episode['patientId'] !== (int)$data['patientId']) {
        throw new InvalidArgumentException('The selected episode of care belongs to another patient.');
    }
    $day = (string)$data['registrationDate'];
    if ($baseEpisodeId !== false) {
        if ($day > (string)$episode['episodeOfCareStart']) {
            throw new InvalidArgumentException('The initial visit date of an episode of care must not be later than its start date (' . patientFormatDate($episode['episodeOfCareStart']) . ').');
        }
        return;
    }
    $isNewLink = (int)($current['episodeOfCareId'] ?? 0) !== (int)$episodeOfCareId;
    if ($isNewLink && in_array($episode['episodeOfCareStatus'], ['cancelled', 'entered-in-error'], true)) {
        throw new InvalidArgumentException('Visits cannot be added to an episode of care that is cancelled or entered in error.');
    }
    $end = (string)($episode['episodeOfCareEnd'] ?? '');
    if ($day < (string)$episode['episodeOfCareStart'] || ($end !== '' && $day > $end)) {
        throw new InvalidArgumentException('The visit date must be within the episode of care period ('
            . patientFormatDate($episode['episodeOfCareStart']) . ' to ' . ($end !== '' ? patientFormatDate($end) : 'now') . ').');
    }
}

// ---------- Label Episode Of Care untuk detail kunjungan ----------
function encounterEpisodeOfCareLabel(array $data): string
{
    if (empty($data['episodeOfCareId'])) {
        return '-';
    }
    $period = patientFormatDate($data['episodeOfCareStart'] ?? null) . ' s/d '
        . (empty($data['episodeOfCareEnd']) ? 'sekarang' : patientFormatDate($data['episodeOfCareEnd']));
    return trim((string)($data['episodeOfCareTypeName'] ?? '')) . ' (' . $period . ', ' . ($data['episodeOfCareStatus'] ?? '-') . ')'
        . (!empty($data['isEpisodeOfCareBase']) ? ' - kunjungan awal' : '');
}

// ---------- Kolom yang ditulis pada insert/update ----------
function encounterWritableColumns(): array
{
    return [
        'EncounterCode', 'satuSehatCode', 'registrationDatetime', 'patientId', 'reasonForVisit',
        'chiefComplaint', 'priority', 'destination', 'polyclinicId', 'inpatientClassId',
        'inpatientRoomId', 'inpatientBedId', 'assurance', 'assuranceName', 'assuranceNumber',
        'emergencyContactName', 'emergencyContactPhone', 'status', 'episodeOfCareId',
    ];
}

function encounterWritableParameters(array $data): array
{
    $parameters = [];
    foreach (encounterWritableColumns() as $column) {
        $parameters[':' . $column] = $data[$column] ?? null;
    }
    return $parameters;
}

// ---------- Riwayat status (tabel encounter_status) ----------
function encounterLogStatus(int $encounterId, string $status, int $accountId): void
{
    global $Conn;
    $stmt = $Conn->prepare(
        'INSERT INTO encounter_status (encounterId, encounterStatus, updateAt, updateBy)
         VALUES (:encounterId, :status, :updateAt, :updateBy)'
    );
    $stmt->execute([
        ':encounterId' => $encounterId,
        ':status'      => $status,
        ':updateAt'    => gmdate('Y-m-d H:i:s'),
        ':updateBy'    => $accountId,
    ]);
}

// ---------- DPJP disimpan sebagai performer tipe ATND (satu per kunjungan) ----------
function encounterSaveAttender(int $encounterId, ?int $medicalPersonelId, int $accountId): void
{
    global $Conn;
    $Conn->prepare("DELETE FROM encounter_performer WHERE encounterId = :id AND performerType = 'ATND'")
        ->execute([':id' => $encounterId]);
    if ($medicalPersonelId === null) {
        return;
    }
    $stmt = $Conn->prepare(
        "INSERT INTO encounter_performer (encounterId, performerType, medicalPersonelId, updateAt, updateBy)
         VALUES (:encounterId, 'ATND', :medicalPersonelId, :updateAt, :updateBy)"
    );
    $stmt->execute([
        ':encounterId'       => $encounterId,
        ':medicalPersonelId' => $medicalPersonelId,
        ':updateAt'          => gmdate('Y-m-d H:i:s'),
        ':updateBy'          => $accountId,
    ]);
}

// ---------- Mengambil satu kunjungan beserta pasien, lokasi, DPJP, dan akun ----------
function encounterGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(
        "SELECT e.*,
                p.noMedicalRecord, p.motherMedicalRecord, p.nik, p.name AS patientName, p.gender,
                p.birthPlace, p.birthDate, p.isInfant, p.satuSehatCode AS patientIhs,
                po.polyclinicName, po.satuSehatCode AS polyclinicIhs,
                ic.inpatientClassName, ir.inpatientRoomName,
                ib.inpatientBedCode, ib.satuSehatCode AS bedIhs,
                mp.medicalPersonelId, mp.name AS attenderName, mp.id_practitioner AS attenderIhs,
                ca.name AS createName, ua.name AS updateName,
                eoc.episodeOfCareCode, eoc.satuSehatCode AS episodeOfCareIhs, eoc.episodeOfCareTypeName,
                eoc.episodeOfCareStatus, eoc.episodeOfCareStart, eoc.episodeOfCareEnd,
                (eoc.encounterId = e.encounterId) AS isEpisodeOfCareBase
         FROM encounter AS e
         INNER JOIN patient AS p ON p.patientId = e.patientId
         LEFT JOIN polyclinic AS po ON po.polyclinicId = e.polyclinicId
         LEFT JOIN inpatient_class AS ic ON ic.inpatientClassId = e.inpatientClassId
         LEFT JOIN inpatient_room AS ir ON ir.inpatientRoomId = e.inpatientRoomId
         LEFT JOIN inpatient_bed AS ib ON ib.inpatientBedId = e.inpatientBedId
         LEFT JOIN encounter_performer AS ep
                ON ep.encounterPerformerId = (
                    SELECT MAX(x.encounterPerformerId) FROM encounter_performer AS x
                    WHERE x.encounterId = e.encounterId AND x.performerType = 'ATND'
                )
         LEFT JOIN medical_personel AS mp ON mp.medicalPersonelId = ep.medicalPersonelId
         LEFT JOIN account AS ca ON ca.accountId = e.createBy
         LEFT JOIN account AS ua ON ua.accountId = e.updateBy
         LEFT JOIN episode_of_care AS eoc ON eoc.episodeOfCareId = e.episodeOfCareId
         WHERE e.encounterId = :id
         LIMIT 1"
    );
    $stmt->execute([':id' => $id]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);
    return $record ?: null;
}

// ---------- Membuat kode kunjungan 20 digit: waktu lokal (14) + acak (6) ----------
function encounterGenerateCode(): string
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT 1 FROM encounter WHERE EncounterCode = :code LIMIT 1');
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $code = (new DateTimeImmutable('now', encounterUserTimezone()))->format('YmdHis')
            . str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $stmt->execute([':code' => $code]);
        if (!$stmt->fetchColumn()) {
            return $code;
        }
    }
    throw new RuntimeException('Unable to generate a unique visit code.');
}

// ====================================================================
// FORMAT TAMPILAN
// ====================================================================

function encounterDestinationLabel($code): string
{
    $item = encounterDestinations()[(string)$code] ?? null;
    return $item ? $code . ' - ' . $item[0] : '-';
}

function encounterPriorityLabel($code): string
{
    $item = encounterPriorities()[(string)$code] ?? null;
    return $item ? $code . ' - ' . $item[0] : '-';
}

function encounterStatusLabel($status): string
{
    return encounterStatuses()[(string)$status][0] ?? '-';
}

function encounterStatusBadge($status): string
{
    $item = encounterStatuses()[(string)$status] ?? ['-', 'text-bg-secondary'];
    return '<span class="badge ' . $item[1] . '" title="' . patientEscape($status) . '">' . patientEscape($item[0]) . '</span>';
}

// ---------- Kelas/Ruangan ----------
function encounterRoomLabel(array $row): string
{
    $parts = array_filter([
        (string)($row['inpatientClassName'] ?? ''),
        (string)($row['inpatientRoomName'] ?? ''),
    ], static fn ($value) => $value !== '');
    return $parts ? implode(' / ', $parts) : '-';
}

// ---------- Usia pasien pada tanggal pendaftaran (zona waktu pengguna) ----------
function encounterAgeAt($birthDate, $registrationUtc): string
{
    $birth = DateTimeImmutable::createFromFormat('!Y-m-d', (string)($birthDate ?? ''));
    $registration = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string)($registrationUtc ?? ''), new DateTimeZone('UTC'));
    if (!$birth || !$registration) {
        return '-';
    }
    $registrationDate = new DateTimeImmutable($registration->setTimezone(encounterUserTimezone())->format('Y-m-d'));
    if ($birth > $registrationDate) {
        return '-';
    }
    $diff = $birth->diff($registrationDate);
    if ($diff->y < 1 && $diff->m < 1) {
        return $diff->days . ' Hari';
    }
    if ($diff->y < 1) {
        return $diff->m . ' Bulan';
    }
    return $diff->y . ' Tahun';
}

// ---------- Segmen informasi detail kunjungan (dipakai modal detail dan section detail) ----------
function encounterDetailSections(array $data, bool $complete = false): array
{
    $hasAssurance = (int)($data['assurance'] ?? 0) === 1;

    $patient = [
        'Kategori Pasien'       => patientCategoryLabel($data['isInfant']),
        'No.RM'                 => $data['noMedicalRecord'],
        'No.RM Ibu'             => $data['motherMedicalRecord'],
        'NIK'                   => $data['nik'],
        'Nama Pasien'           => $data['patientName'],
        'Gender'                => patientGenderLabel($data['gender']),
        'Tempat Lahir'          => $data['birthPlace'],
        'Tanggal Lahir'         => patientFormatDate($data['birthDate']),
        'Usia Saat Pendaftaran' => encounterAgeAt($data['birthDate'], $data['registrationDatetime']),
    ];

    $visit = [
        'No.Kunjungan'       => $data['EncounterCode'],
        'ID Encounter'       => $data['satuSehatCode'],
        'Tanggal/Jam Daftar' => patientFormatDateTime($data['registrationDatetime'], 'd/m/Y H:i T'),
    ];
    if ($complete) {
        $visit['Alasan Kunjungan'] = $data['reasonForVisit'];
    }
    $visit += [
        'Keluhan Pasien' => $data['chiefComplaint'],
        'Prioritas'      => encounterPriorityLabel($data['priority']),
        'Tujuan'         => encounterDestinationLabel($data['destination']),
        'Poliklinik'     => $data['polyclinicName'],
        'Kelas/Ruangan'  => encounterRoomLabel($data),
    ];
    if ($complete) {
        $visit['Tempat Tidur'] = $data['inpatientBedCode'];
        $visit['Asuransi'] = $hasAssurance ? 'Ya' : 'Tidak (Umum)';
    }
    // Nama dan nomor asuransi hanya ditampilkan untuk pasien asuransi
    if ($hasAssurance) {
        $visit['Nama Asuransi'] = $data['assuranceName'];
        $visit['No Asuransi'] = $data['assuranceNumber'];
    }
    $visit += [
        'Nama Kontak Darurat' => $data['emergencyContactName'],
        'No.Kontak Darurat'   => $data['emergencyContactPhone'],
        'Status'              => encounterStatusLabel($data['status']) . ' (' . $data['status'] . ')',
        'Episode Of Care'     => encounterEpisodeOfCareLabel($data),
    ];

    return [
        'Informasi Pasien'    => $patient,
        'Informasi Kunjungan' => $visit,
        'Metadata'            => [
            'Dibuat Oleh'       => $data['createName'] ?? '-',
            'Dibuat Pada'       => patientFormatDateTime($data['createAt']),
            'Diperbaharui Oleh' => $data['updateName'] ?? '-',
            'Diperbaharui Pada' => patientFormatDateTime($data['updateAt']),
        ],
    ];
}

// ---------- Render segmen: label kiri, nilai kanan, dipisah <hr> ----------
// Nilai berupa ['html' => '...'] dicetak apa adanya (HTML yang sudah di-escape oleh pemanggil).
function encounterRenderSections(array $sections): void
{
    $index = 0;
    foreach ($sections as $title => $fields) {
        if ($index++ > 0) {
            echo '<hr>';
        }
        echo '<h6 class="fw-bold mb-3">' . patientEscape($title) . '</h6>';
        foreach ($fields as $label => $value) {
            if (is_array($value) && isset($value['html'])) {
                $content = (string)$value['html'];
            } else {
                $content = nl2br(patientEscape(($value ?? '') !== '' ? (string)$value : '-'));
            }
            echo '<div class="row mb-2">'
                . '<div class="col-sm-4 text-muted">' . patientEscape($label) . '</div>'
                . '<div class="col-sm-8 text-break">' . $content . '</div>'
                . '</div>';
        }
    }
}

// ---------- Memuat kunjungan dari POST encounterId; menghentikan proses dengan pesan HTML bila gagal ----------
function encounterLoadForFragment(string $feature): array
{
    if (!encounterHasAccess($feature)) {
        http_response_code(403);
        exit('<div class="alert alert-danger">Access denied.</div>');
    }
    $id = filter_var($_POST['encounterId'] ?? '', FILTER_VALIDATE_INT);
    try {
        $data = $id && $id > 0 ? encounterGetRecord((int)$id) : null;
    } catch (Throwable $exception) {
        error_log('[Encounter fragment] ' . $exception->getMessage());
        http_response_code(500);
        exit('<div class="alert alert-danger">Unable to load the visit record.</div>');
    }
    if (!$data) {
        http_response_code(404);
        exit('<div class="alert alert-danger">Visit was not found.</div>');
    }
    return $data;
}

// ====================================================================
// SATUSEHAT: KIRIM RESOURCE ENCOUNTER
// ====================================================================

// ---------- Cek kelengkapan kode SATUSEHAT sebelum data disimpan ----------
function encounterCheckSatusehatPrerequisites(array $data): void
{
    global $Conn;

    $value = static function (string $sql, ?int $id) use ($Conn): string {
        if ($id === null) {
            return '';
        }
        $stmt = $Conn->prepare($sql);
        $stmt->execute([':id' => $id]);
        return trim((string)$stmt->fetchColumn());
    };

    if ($value('SELECT satuSehatCode FROM patient WHERE patientId = :id', $data['patientId']) === '') {
        throw new InvalidArgumentException('The patient has no IHS ID yet. Fill in the patient IHS ID before sending to SATUSEHAT.');
    }
    if ($value('SELECT id_practitioner FROM medical_personel WHERE medicalPersonelId = :id', $data['medicalPersonelId']) === '') {
        throw new InvalidArgumentException('The attending practitioner (DPJP) has no SATUSEHAT practitioner ID.');
    }
    $location = $value('SELECT satuSehatCode FROM inpatient_bed WHERE inpatientBedId = :id', $data['inpatientBedId']);
    if ($location === '') {
        $location = $value('SELECT satuSehatCode FROM polyclinic WHERE polyclinicId = :id', $data['polyclinicId']);
    }
    if ($location === '') {
        throw new InvalidArgumentException('Select a polyclinic or inpatient bed that has a SATUSEHAT location ID.');
    }
}

// ---------- Mengirim kunjungan ke SATUSEHAT (POST baru atau PUT bila sudah punya ID) ----------
// Mengembalikan ID Encounter. UnexpectedValueException berisi pesan yang aman ditampilkan.
function encounterSendSatusehat(int $encounterId): string
{
    global $Conn;

    $record = encounterGetRecord($encounterId);
    if (!$record) {
        throw new UnexpectedValueException('The visit was not found.');
    }
    if (empty($record['patientIhs'])) {
        throw new UnexpectedValueException('The patient has no IHS ID yet.');
    }
    if (empty($record['attenderIhs'])) {
        throw new UnexpectedValueException('The attending practitioner (DPJP) has no SATUSEHAT practitioner ID.');
    }
    $locationId = (string)($record['bedIhs'] ?: ($record['polyclinicIhs'] ?? ''));
    $locationName = !empty($record['bedIhs'])
        ? 'Bed ' . $record['inpatientBedCode']
        : (string)($record['polyclinicName'] ?? '');
    if ($locationId === '') {
        throw new UnexpectedValueException('The polyclinic or inpatient bed has no SATUSEHAT location ID.');
    }

    $tokenResult = generateTokenSatusehat($Conn);
    if (($tokenResult['status'] ?? '') !== 'success') {
        error_log('[Encounter SATUSEHAT] Token generation failed.');
        throw new UnexpectedValueException('SATUSEHAT is unavailable. Check its active credentials.');
    }
    $organizationStmt = $Conn->prepare('SELECT organizationId FROM satusehat WHERE credentialId = :id LIMIT 1');
    $organizationStmt->execute([':id' => (int)($tokenResult['credentialId'] ?? 0)]);
    $organizationId = (string)$organizationStmt->fetchColumn();
    $baseUrl = rtrim((string)($tokenResult['baseUrl'] ?? ''), '/');
    $token = (string)($tokenResult['token'] ?? '');
    if ($organizationId === '' || $baseUrl === '' || $token === '') {
        throw new UnexpectedValueException('SATUSEHAT is unavailable. Check its active credentials.');
    }

    $start = gmdate('Y-m-d\TH:i:s\Z', strtotime($record['registrationDatetime'] . ' UTC'));
    $destination = encounterDestinations()[$record['destination']] ?? ['', $record['destination']];
    $priority = encounterPriorities()[$record['priority']] ?? ['', $record['priority']];
    $resource = [
        'resourceType' => 'Encounter',
        'identifier'   => [[
            'system' => 'http://sys-ids.kemkes.go.id/encounter/' . $organizationId,
            'value'  => (string)$record['EncounterCode'],
        ]],
        'status'       => (string)$record['status'],
        'class'        => [
            'system'  => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
            'code'    => (string)$record['destination'],
            'display' => $destination[1],
        ],
        'priority'     => ['coding' => [[
            'system'  => 'http://terminology.hl7.org/CodeSystem/v3-ActPriority',
            'code'    => (string)$record['priority'],
            'display' => $priority[1],
        ]]],
        'subject'      => [
            'reference' => 'Patient/' . $record['patientIhs'],
            'display'   => (string)$record['patientName'],
        ],
        'participant'  => [[
            'type'       => [['coding' => [[
                'system'  => 'http://terminology.hl7.org/CodeSystem/v3-ParticipationType',
                'code'    => 'ATND',
                'display' => 'attender',
            ]]]],
            'individual' => [
                'reference' => 'Practitioner/' . $record['attenderIhs'],
                'display'   => (string)$record['attenderName'],
            ],
        ]],
        'period'        => ['start' => $start],
        'location'      => [[
            'location' => ['reference' => 'Location/' . $locationId, 'display' => $locationName],
        ]],
        'statusHistory' => [[
            'status' => (string)$record['status'],
            'period' => ['start' => $start],
        ]],
        'serviceProvider' => ['reference' => 'Organization/' . $organizationId],
    ];
    // Kunjungan bagian dari Episode Of Care yang sudah terkirim (K14)
    if (trim((string)($record['episodeOfCareIhs'] ?? '')) !== '') {
        $resource['episodeOfCare'] = [['reference' => 'EpisodeOfCare/' . $record['episodeOfCareIhs']]];
    }

    $existingId = (string)($record['satuSehatCode'] ?? '');
    $url = $baseUrl . '/fhir-r4/v1/Encounter';
    if ($existingId !== '') {
        $resource['id'] = $existingId;
        $url .= '/' . rawurlencode($existingId);
    }

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $existingId !== '' ? 'PUT' : 'POST',
        CURLOPT_POSTFIELDS     => json_encode($resource, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json',
            'Accept: application/fhir+json',
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $response = curl_exec($curl);
    $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    unset($curl);

    if ($response === false) {
        error_log('[Encounter SATUSEHAT] Request failed: ' . $curlError);
        throw new UnexpectedValueException('Unable to reach SATUSEHAT right now.');
    }
    $body = json_decode((string)$response, true);
    if (($httpCode !== 200 && $httpCode !== 201) || !is_array($body) || empty($body['id'])) {
        error_log('[Encounter SATUSEHAT] HTTP ' . $httpCode . ': ' . substr((string)$response, 0, 500));
        $detail = '';
        if (is_array($body) && !empty($body['issue'][0])) {
            $issue = $body['issue'][0];
            $detail = (string)($issue['details']['text'] ?? $issue['diagnostics'] ?? $issue['code'] ?? '');
        }
        throw new UnexpectedValueException('SATUSEHAT rejected the visit (HTTP ' . $httpCode . ')' . ($detail !== '' ? ': ' . mb_substr($detail, 0, 200) : '.'));
    }

    $encounterIhs = (string)$body['id'];
    $Conn->prepare('UPDATE encounter SET satuSehatCode = :code WHERE encounterId = :id')
        ->execute([':code' => $encounterIhs, ':id' => $encounterId]);
    return $encounterIhs;
}
