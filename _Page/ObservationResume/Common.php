<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur rekam medis hasil pemeriksaan pasien (tabel `observation_result`).
 * Memakai ulang helper fitur Referensi Pemeriksaan (prefix observation*) untuk escape, JSON, format angka, dan waktu.
 */

require_once __DIR__ . '/../Observation/Common.php';

// ====================================================================
// DAFTAR PILIHAN
// ====================================================================

// ---------- Tujuan kunjungan (sama dengan fitur Kunjungan) ----------
function observationResumeDestinations(): array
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

// ---------- Nilai hasil Boolean (nilai simpan => label) ----------
function observationResumeBooleanValues(): array
{
    return [
        'true'  => 'Ya',
        'false' => 'Tidak',
    ];
}

// ====================================================================
// HELPER UMUM (CSRF, FORMAT)
// ====================================================================

function observationResumeCsrfToken(): string
{
    if (empty($_SESSION['csrf_observation_resume'])) {
        $_SESSION['csrf_observation_resume'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_observation_resume'];
}

function observationResumeRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_observation_resume'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        observationJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

function observationResumeText($value): string
{
    $text = trim((string) ($value ?? ''));
    return observationEscape($text !== '' ? $text : '-');
}

function observationResumeDestinationLabel($code): string
{
    $code = (string) ($code ?? '');
    return $code === '' ? '-' : (observationResumeDestinations()[$code] ?? $code);
}

function observationResumeGenderLabel($gender): string
{
    return ['Male' => 'Laki-laki', 'Female' => 'Perempuan'][(string) $gender] ?? '-';
}

// ---------- Waktu UTC tersimpan dengan format bebas pada zona waktu pengguna ----------
function observationResumeFormatDate($value, string $format = 'd/m/Y H:i T'): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone(observationUserTimezone())->format($format) : '-';
}

// ---------- Label kunjungan: tanggal (tujuan) ----------
function observationResumeEncounterLabel($registrationUtc, $destination): string
{
    return observationResumeFormatDate($registrationUtc) . ' (' . observationResumeDestinationLabel($destination) . ')';
}

// ---------- Usia pasien pada tanggal pemeriksaan (zona waktu pengguna) dalam tahun, bulan, dan hari ----------
// Mengembalikan null bila tanggal lahir tidak valid atau setelah tanggal pemeriksaan.
function observationResumeAgeParts($birthDate, $observationUtc): ?array
{
    $birth = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($birthDate ?? ''));
    $observed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) ($observationUtc ?? ''), new DateTimeZone('UTC'));
    if (!$birth || !$observed) {
        return null;
    }
    $reference = new DateTimeImmutable($observed->setTimezone(observationUserTimezone())->format('Y-m-d'));
    if ($birth > $reference) {
        return null;
    }
    $diff = $birth->diff($reference);
    return ['Year' => $diff->y, 'Month' => $diff->y * 12 + $diff->m, 'Day' => (int) $diff->days];
}

// ---------- Teks usia saat periksa (Hari/Bulan/Tahun, sama dengan fitur Pasien) ----------
function observationResumeAgeText($birthDate, $observationUtc): string
{
    $parts = observationResumeAgeParts($birthDate, $observationUtc);
    if ($parts === null) {
        return '-';
    }
    if ($parts['Month'] < 1) {
        return $parts['Day'] . ' Hari';
    }
    if ($parts['Year'] < 1) {
        return $parts['Month'] . ' Bulan';
    }
    return $parts['Year'] . ' Tahun';
}

// ---------- Hasil pemeriksaan siap tampil sesuai tipe hasil referensi ----------
function observationResumeResultText(array $record, bool $withUnit = true): string
{
    $unit = $withUnit ? trim((string) ($record['unitName'] ?? '')) : '';
    switch ((string) $record['resultType']) {
        case 'Numeric':
            $value = $record['resultNumeric'] === null ? '' : observationNumber($record['resultNumeric']);
            break;
        case 'Decimal':
            $value = $record['resultDecimal'] === null ? '' : observationNumber($record['resultDecimal']);
            break;
        case 'Boolean':
            $value = observationResumeBooleanValues()[(string) $record['resultCoded']] ?? (string) ($record['resultCoded'] ?? '');
            $unit = '';
            break;
        case 'Coded':
            $value = (string) ($record['resultCoded'] ?? '');
            $unit = '';
            break;
        default:
            $value = (string) ($record['resultText'] ?? '');
            $unit = '';
    }
    if (trim($value) === '') {
        return '-';
    }
    return trim($value . ' ' . $unit);
}

// ---------- Ringkasan interpretasi (label, kesimpulan, normal) atau '-' ----------
function observationResumeInterpretationText(array $record): string
{
    if (!empty($record['InterpertationByRange'])) {
        $label = trim((string) ($record['rangeLabel'] ?? ''));
        $conclusion = trim((string) ($record['rangeConclusion'] ?? ''));
        $normal = (int) ($record['rangeNormal'] ?? 0) === 1;
    } elseif (!empty($record['InterpertationByCoded'])) {
        $label = trim((string) ($record['codedLabel'] ?? ''));
        $conclusion = '';
        $normal = (int) ($record['codedNormal'] ?? 0) === 1;
    } else {
        return '-';
    }
    $parts = array_filter([$label, $conclusion !== '' && $conclusion !== $label ? $conclusion : '']);
    return implode(' – ', $parts) . ($normal ? ' (Normal)' : ' (Tidak Normal)');
}

// ---------- Nama tenaga medis: dari medical_personel, atau salinan medicalPersonelName bila record sudah dihapus ----------
function observationResumePersonelName(array $record): string
{
    $current = trim((string) ($record['personelCurrentName'] ?? ''));
    return $current !== '' ? $current : trim((string) ($record['medicalPersonelName'] ?? ''));
}

// ====================================================================
// AKSES DATA
// ====================================================================

// ---------- SELECT lengkap satu hasil pemeriksaan (pasien, kunjungan, referensi, interpretasi, akun) ----------
function observationResumeSelectSql(): string
{
    return 'SELECT r.*,
                o.categoryName, o.categoryCode, o.categoryDisplay, o.categorySystem,
                o.observationName, o.observationCode, o.observationDisplay, o.observationSystem,
                o.unitName, o.unitCode, o.unitDisplay, o.unitSystem,
                o.resultType, o.InterpretationType, o.allowSex, o.allowAge, o.status AS referenceStatus,
                p.noMedicalRecord, p.satuSehatCode AS patientIhs, p.nik AS patientNik, p.name AS patientName,
                p.gender AS patientGender, p.birthDate AS patientBirthDate,
                e.EncounterCode, e.satuSehatCode AS encounterIhs, e.registrationDatetime, e.destination,
                m.name AS personelCurrentName, m.medicalPersonelCategory, m.id_practitioner, m.status AS personelStatus,
                age.ageCategory, age.ageMin, age.ageMax, age.ageUnit,
                coded.valueResult AS codedValue, coded.labelResult AS codedLabel, coded.displayResult AS codedDisplay,
                coded.codeResult AS codedCode, coded.systemResult AS codedSystem, coded.normalResult AS codedNormal,
                rng.minValue AS rangeMin, rng.maxValue AS rangeMax, rng.rangeOperator,
                rng.InterpertationLabel AS rangeLabel, rng.InterpertationDisplay AS rangeDisplay,
                rng.InterpertationCode AS rangeCode, rng.InterpertationSystem AS rangeSystem,
                rng.InterpertationConclusion AS rangeConclusion, rng.normalResult AS rangeNormal,
                creator.name AS createByName, updater.name AS updateByName
         FROM observation_result r
         INNER JOIN observation_reference o ON o.observationReferenceId = r.observationReferenceId
         INNER JOIN patient p ON p.patientId = r.patientId
         INNER JOIN encounter e ON e.encounterId = r.encounterId
         LEFT JOIN medical_personel m ON m.medicalPersonelId = r.medicalPersonelId
         LEFT JOIN observation_reference_age age ON age.observationReferenceAgeId = r.InterpertationByAge
         LEFT JOIN observation_reference_coded coded ON coded.observationReferenceCodedId = r.InterpertationByCoded
         LEFT JOIN observation_reference_range rng ON rng.observationResultRangeId = r.InterpertationByRange
         LEFT JOIN account creator ON creator.accountId = r.createBy
         LEFT JOIN account updater ON updater.accountId = r.updateBy';
}

function observationResumeGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(observationResumeSelectSql() . ' WHERE r.observationResumeId = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Mengambil data untuk fragmen HTML, berhenti bila tidak valid ----------
function observationResumeLoadForFragment(string $feature): array
{
    if (!observationHasAccess($feature)) {
        echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
        exit;
    }
    $id = observationPostId('observationResumeId');
    $record = null;
    if ($id > 0) {
        try {
            $record = observationResumeGetRecord($id);
        } catch (Throwable $exception) {
            error_log('[Observation Resume fragment] ' . $exception->getMessage());
            $record = null;
        }
    }
    if (!$record) {
        echo '<div class="alert alert-danger mb-0">Data hasil pemeriksaan tidak ditemukan.</div>';
        exit;
    }
    return $record;
}

// ---------- Daftar kunjungan milik pasien (terbaru lebih dulu) ----------
function observationResumePatientEncounters(int $patientId): array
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

// ---------- Kategori pemeriksaan dari referensi aktif (A-Z) ----------
function observationResumeCategories(): array
{
    global $Conn;
    return $Conn->query('SELECT DISTINCT categoryName FROM observation_reference WHERE status = 1 ORDER BY categoryName ASC')
        ->fetchAll(PDO::FETCH_COLUMN);
}

// ---------- Referensi pemeriksaan aktif pada satu kategori (A-Z) ----------
function observationResumeReferencesByCategory(string $category): array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT observationReferenceId, observationName, observationCode, unitName, resultType
         FROM observation_reference
         WHERE status = 1 AND categoryName = :category
         ORDER BY observationName ASC, observationReferenceId ASC'
    );
    $stmt->execute([':category' => $category]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------- Satu referensi pemeriksaan ----------
function observationResumeGetReference(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT * FROM observation_reference WHERE observationReferenceId = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Pilihan hasil Coded: nilai unik dari observation_reference_coded milik referensi ----------
function observationResumeCodedValues(int $referenceId): array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT valueResult, MIN(observationReferenceCodedId) AS firstId
         FROM observation_reference_coded WHERE observationReferenceId = :id
         GROUP BY valueResult ORDER BY firstId ASC'
    );
    $stmt->execute([':id' => $referenceId]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// ====================================================================
// INTERPRETASI OTOMATIS (KELOMPOK USIA, GENDER, CODED, RANGE)
// ====================================================================

// ---------- Kelompok usia yang cocok dengan usia pasien saat periksa ----------
// Usia dihitung dalam satuan kelompok (Tahun/Bulan/Hari) dan dibandingkan inklusif (min <= usia <= maks).
// Bila dua kelompok bersentuhan batas (contoh 0–1 dan 1–5 Tahun), dipilih kelompok dengan batas bawah terbesar.
function observationResumeMatchAge(int $referenceId, $birthDate, string $observationUtc): ?int
{
    global $Conn;
    $parts = observationResumeAgeParts($birthDate, $observationUtc);
    if ($parts === null) {
        return null;
    }
    $stmt = $Conn->prepare('SELECT observationReferenceAgeId, ageMin, ageMax, ageUnit FROM observation_reference_age WHERE observationReferenceId = :id');
    $stmt->execute([':id' => $referenceId]);
    $best = null;
    $bestLow = -1.0;
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $age) {
        $value = $parts[$age['ageUnit']] ?? null;
        if ($value === null) {
            continue;
        }
        if ($age['ageMin'] !== null && $value < (int) $age['ageMin']) {
            continue;
        }
        if ($age['ageMax'] !== null && $value > (int) $age['ageMax']) {
            continue;
        }
        $multiplier = ['Year' => 365, 'Month' => 30, 'Day' => 1][$age['ageUnit']] ?? 1;
        $low = $age['ageMin'] === null ? 0.0 : (float) ((int) $age['ageMin'] * $multiplier);
        if ($best === null || $low > $bestLow) {
            $best = (int) $age['observationReferenceAgeId'];
            $bestLow = $low;
        }
    }
    return $best;
}

// ---------- Baris coded/range pada kelompok usia + gender (gender pasien diutamakan, lalu All) ----------
function observationResumeGroupRows(string $table, int $referenceId, ?int $ageId, string $gender): array
{
    global $Conn;
    $idColumn = $table === 'observation_reference_coded' ? 'observationReferenceCodedId' : 'observationResultRangeId';
    $sql = 'SELECT * FROM ' . $table . '
            WHERE observationReferenceId = :id
              AND ' . ($ageId === null ? 'observationReferenceAgeId IS NULL' : 'observationReferenceAgeId = :ageId') . '
              AND groupGender IN (:gender, \'All\')
            ORDER BY (groupGender = \'All\') ASC, ' . $idColumn . ' ASC';
    $stmt = $Conn->prepare($sql);
    $stmt->bindValue(':id', $referenceId, PDO::PARAM_INT);
    if ($ageId !== null) {
        $stmt->bindValue(':ageId', $ageId, PDO::PARAM_INT);
    }
    $stmt->bindValue(':gender', $gender, PDO::PARAM_STR);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Bila ada baris khusus gender pasien, baris All diabaikan
    $specific = array_values(array_filter($rows, static fn(array $row): bool => $row['groupGender'] !== 'All'));
    return $specific ?: $rows;
}

// ---------- Menetapkan kolom interpretasi (InterpertationByAge/Coded/Range) dari hasil ----------
// Tanpa referensi yang cocok, kolom bernilai NULL tanpa peringatan (contoh tinggi atau berat badan).
function observationResumeInterpret(array $reference, array $patient, string $observationUtc, array $result): array
{
    $referenceId = (int) $reference['observationReferenceId'];
    $interpretation = ['InterpertationByAge' => null, 'InterpertationByCoded' => null, 'InterpertationByRange' => null];

    // Kelompok usia: hanya bila referensi dikelompokkan berdasarkan usia
    $ageId = null;
    if ((int) $reference['allowAge'] === 1) {
        $ageId = observationResumeMatchAge($referenceId, $patient['birthDate'], $observationUtc);
        if ($ageId === null) {
            return $interpretation; // usia pasien di luar semua kelompok: tanpa interpretasi
        }
        $interpretation['InterpertationByAge'] = $ageId;
    }
    $gender = (int) $reference['allowSex'] === 1 && in_array($patient['gender'], ['Male', 'Female'], true)
        ? (string) $patient['gender']
        : 'All';

    if ($reference['InterpretationType'] === 'Coded' && $result['resultCoded'] !== null) {
        foreach (observationResumeGroupRows('observation_reference_coded', $referenceId, $ageId, $gender) as $row) {
            if ((string) $row['valueResult'] === (string) $result['resultCoded']) {
                $interpretation['InterpertationByCoded'] = (int) $row['observationReferenceCodedId'];
                break;
            }
        }
    }

    if ($reference['InterpretationType'] === 'Range') {
        $value = $result['resultNumeric'] ?? $result['resultDecimal'];
        if ($value !== null) {
            $x = (float) $value;
            $rows = observationResumeGroupRows('observation_reference_range', $referenceId, $ageId, $gender);
            usort($rows, static fn(array $a, array $b): int => ((float) ($a['minValue'] ?? -INF)) <=> ((float) ($b['minValue'] ?? -INF)));
            foreach ($rows as $row) {
                $min = $row['minValue'] === null ? null : (float) $row['minValue'];
                $max = $row['maxValue'] === null ? null : (float) $row['maxValue'];
                $match = false;
                if ($row['rangeOperator'] === 'Less') {
                    $match = $max !== null && $x < $max;          // x < batas atas
                } elseif ($row['rangeOperator'] === 'More') {
                    $match = $min !== null && $x > $min;          // x > batas bawah
                } elseif ($row['rangeOperator'] === 'Between') {
                    $match = $min !== null && $max !== null && $x >= $min && $x <= $max; // batas bawah <= x <= batas atas
                }
                if ($match) {
                    $interpretation['InterpertationByRange'] = (int) $row['observationResultRangeId'];
                    break;
                }
            }
        }
    }
    return $interpretation;
}

// ====================================================================
// FILTER TABEL
// ====================================================================

// ---------- Tanggal lokal (Y-m-d) pada zona waktu pengguna menjadi batas UTC ----------
function observationResumeLocalDateToUtc(string $date, bool $endOfDay): ?string
{
    $local = DateTimeImmutable::createFromFormat('!Y-m-d', $date, observationUserTimezone());
    if (!$local || $local->format('Y-m-d') !== $date) {
        return null;
    }
    if ($endOfDay) {
        $local = $local->modify('+1 day');
    }
    return $local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
}

// ---------- Menyusun WHERE dari parameter filter ----------
function observationResumeBuildFilter(array $source): array
{
    $where  = [];
    $params = [];

    $keyword = mb_substr(observationInput('keyword', $source), 0, 255, 'UTF-8');
    if ($keyword !== '') {
        $searchColumns = [
            'noMedicalRecord' => 'p.noMedicalRecord',
            'patientName'     => 'p.name',
            'observationName' => 'o.observationName',
            'personelName'    => 'COALESCE(m.name, r.medicalPersonelName)',
            'satuSehatCode'   => 'r.satuSehatCode',
        ];
        $basis = observationInput('keyword_by', $source);
        $columns = isset($searchColumns[$basis]) ? [$searchColumns[$basis]] : array_values($searchColumns);
        $like = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
        $parts = [];
        foreach ($columns as $index => $column) {
            $parts[] = 'LOWER(COALESCE(' . $column . ", '')) LIKE :keyword" . $index;
            $params[':keyword' . $index] = $like;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }

    $category = mb_substr(observationInput('categoryName', $source), 0, 255, 'UTF-8');
    if ($category !== '') {
        $where[] = 'o.categoryName = :category';
        $params[':category'] = $category;
    }
    $referenceId = observationPostIdFrom('observationReferenceId', $source);
    if ($referenceId > 0) {
        $where[] = 'r.observationReferenceId = :referenceId';
        $params[':referenceId'] = (string) $referenceId;
    }

    $from = observationResumeLocalDateToUtc(observationInput('date_from', $source), false);
    if ($from !== null) {
        $where[] = 'r.observationAt >= :dateFrom';
        $params[':dateFrom'] = $from;
    }
    $to = observationResumeLocalDateToUtc(observationInput('date_to', $source), true);
    if ($to !== null) {
        $where[] = 'r.observationAt < :dateTo';
        $params[':dateTo'] = $to;
    }

    $sent = observationInput('satusehat_status', $source);
    if ($sent === 'sent') {
        $where[] = "COALESCE(r.satuSehatCode, '') <> ''";
    } elseif ($sent === 'unsent') {
        $where[] = "COALESCE(r.satuSehatCode, '') = ''";
    }
    return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $params];
}

// ---------- ID positif dari array sumber tertentu ----------
function observationPostIdFrom(string $key, array $source): int
{
    $id = filter_var($source[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

// ---------- Urutan data (default observationResumeId terbaru) ----------
function observationResumeBuildOrder(array $source): string
{
    $columns = [
        'noMedicalRecord'      => 'p.noMedicalRecord',
        'patientName'          => 'p.name',
        'registrationDatetime' => 'e.registrationDatetime',
        'observationAt'        => 'r.observationAt',
        'categoryName'         => 'o.categoryName',
        'observationName'      => 'o.observationName',
        'satuSehatCode'        => 'r.satuSehatCode',
    ];
    $orderBy   = $columns[observationInput('OrderBy', $source)] ?? 'r.observationResumeId';
    $direction = strtoupper(observationInput('ShortBy', $source)) === 'ASC' ? 'ASC' : 'DESC';
    return ' ORDER BY ' . $orderBy . ' ' . $direction . ', r.observationResumeId DESC';
}

// ---------- JOIN standar untuk tabel ----------
function observationResumeJoinSql(): string
{
    return ' FROM observation_result r
             INNER JOIN observation_reference o ON o.observationReferenceId = r.observationReferenceId
             INNER JOIN patient p ON p.patientId = r.patientId
             INNER JOIN encounter e ON e.encounterId = r.encounterId
             LEFT JOIN medical_personel m ON m.medicalPersonelId = r.medicalPersonelId';
}

// ====================================================================
// VALIDASI DATA HASIL PEMERIKSAAN (TAMBAH DAN EDIT)
// ====================================================================

// ---------- Validasi lengkap; mengembalikan data siap simpan ----------
// $existing berisi data tersimpan saat edit (pasien dan kunjungan diambil dari sana, bukan dari input).
// Melempar InvalidArgumentException dengan pesan yang aman ditampilkan.
function observationResumeValidate(?array $existing, bool $sendSatusehat): array
{
    global $Conn;
    $data = [];
    $excludeId = $existing ? (int) $existing['observationResumeId'] : 0;

    // ---------- Pasien dan kunjungan ----------
    if ($existing) {
        $data['patientId'] = (int) $existing['patientId'];
        $data['encounterId'] = (int) $existing['encounterId'];
    } else {
        $data['patientId'] = observationPostId('patientId');
        if ($data['patientId'] < 1) {
            throw new InvalidArgumentException('Patient is required.');
        }
        $data['encounterId'] = observationPostId('encounterId');
        if ($data['encounterId'] < 1) {
            throw new InvalidArgumentException('Visit is required.');
        }
    }
    $encounterStmt = $Conn->prepare(
        'SELECT e.registrationDatetime, p.birthDate, p.gender
         FROM encounter e INNER JOIN patient p ON p.patientId = e.patientId
         WHERE e.encounterId = :encounterId AND e.patientId = :patientId LIMIT 1'
    );
    $encounterStmt->execute([':encounterId' => $data['encounterId'], ':patientId' => $data['patientId']]);
    $encounter = $encounterStmt->fetch(PDO::FETCH_ASSOC);
    if (!$encounter) {
        throw new InvalidArgumentException('The selected visit does not belong to the selected patient.');
    }

    // ---------- Referensi pemeriksaan (harus aktif, kecuali referensi lama pada edit) ----------
    $data['observationReferenceId'] = observationPostId('observationReferenceId');
    if ($data['observationReferenceId'] < 1) {
        throw new InvalidArgumentException('Observation is required.');
    }
    $reference = observationResumeGetReference($data['observationReferenceId']);
    $keepsReference = $existing && (int) $existing['observationReferenceId'] === $data['observationReferenceId'];
    if (!$reference || ((int) $reference['status'] !== 1 && !$keepsReference)) {
        throw new InvalidArgumentException('The selected observation was not found or is no longer active.');
    }

    // ---------- Tenaga medis (wajib; bukan berstatus dihapus, kecuali tenaga medis lama pada edit) ----------
    $data['medicalPersonelId'] = observationPostId('medicalPersonelId');
    if ($data['medicalPersonelId'] < 1) {
        throw new InvalidArgumentException('Medical personnel is required.');
    }
    $personelStmt = $Conn->prepare('SELECT name, status FROM medical_personel WHERE medicalPersonelId = :id LIMIT 1');
    $personelStmt->execute([':id' => $data['medicalPersonelId']]);
    $personel = $personelStmt->fetch(PDO::FETCH_ASSOC);
    $keepsPersonel = $existing && (int) ($existing['medicalPersonelId'] ?? 0) === $data['medicalPersonelId'];
    if (!$personel || ((int) $personel['status'] === 0 && !$keepsPersonel)) {
        throw new InvalidArgumentException('The selected medical personnel was not found.');
    }
    $data['medicalPersonelName'] = mb_substr(trim((string) $personel['name']), 0, 255, 'UTF-8');
    if ($data['medicalPersonelName'] === '') {
        throw new InvalidArgumentException('The selected medical personnel has no name.');
    }

    // ---------- Waktu periksa (zona waktu pengguna -> UTC), tidak boleh sebelum waktu pendaftaran ----------
    $date = observationInput('observationDate');
    $time = observationInput('observationTime');
    if ($date === '' || $time === '') {
        throw new InvalidArgumentException('Observation date and time are required.');
    }
    $local = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . substr($time, 0, 5), observationUserTimezone());
    if (!$local || $local->format('Y-m-d H:i') !== $date . ' ' . substr($time, 0, 5)) {
        throw new InvalidArgumentException('Observation date or time is invalid.');
    }
    $data['observationAt'] = $local->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    if ($data['observationAt'] < substr((string) $encounter['registrationDatetime'], 0, 16) . ':00') {
        throw new InvalidArgumentException('Observation time must not be earlier than the visit registration time ('
            . observationResumeFormatDate($encounter['registrationDatetime']) . ').');
    }

    // ---------- Hasil sesuai tipe hasil referensi ----------
    $data['resultNumeric'] = null;
    $data['resultDecimal'] = null;
    $data['resultCoded'] = null;
    $data['resultText'] = null;
    $raw = observationInput('resultValue');
    switch ((string) $reference['resultType']) {
        case 'Numeric':
            $value = observationParseDecimal($raw, 'Result', true);
            if ($value === null) {
                throw new InvalidArgumentException('Result is required.');
            }
            if ((float) $value < -2147483648 || (float) $value > 2147483647) {
                throw new InvalidArgumentException('Result must be between -2.147.483.648 and 2.147.483.647.');
            }
            $data['resultNumeric'] = (int) $value;
            break;
        case 'Decimal':
            $value = observationParseDecimal($raw, 'Result');
            if ($value === null) {
                throw new InvalidArgumentException('Result is required.');
            }
            $data['resultDecimal'] = $value;
            break;
        case 'Boolean':
            if (!isset(observationResumeBooleanValues()[$raw])) {
                throw new InvalidArgumentException('Result must be Ya or Tidak.');
            }
            $data['resultCoded'] = $raw;
            break;
        case 'Coded':
            if ($raw === '') {
                throw new InvalidArgumentException('Result is required.');
            }
            if (!in_array($raw, array_map('strval', observationResumeCodedValues((int) $reference['observationReferenceId'])), true)) {
                throw new InvalidArgumentException('The selected result is not registered for this observation.');
            }
            $data['resultCoded'] = $raw;
            break;
        default:
            if ($raw === '') {
                throw new InvalidArgumentException('Result is required.');
            }
            if (strlen($raw) > 65535) {
                throw new InvalidArgumentException('Result must not exceed 65535 bytes.');
            }
            $data['resultText'] = $raw;
    }

    // ---------- Keterangan ----------
    $detail = observationInput('OtherDetail');
    if (strlen($detail) > 65535) {
        throw new InvalidArgumentException('Note must not exceed 65535 bytes.');
    }
    $data['OtherDetail'] = $detail !== '' ? $detail : null;

    // ---------- ID Observation manual (dikosongkan bila dikirim ke SATUSEHAT) ----------
    $code = $sendSatusehat ? '' : observationInput('satuSehatCode');
    if ($code !== '') {
        if (!preg_match('/^[A-Za-z0-9\-]{1,50}$/', $code)) {
            throw new InvalidArgumentException('Observation ID may only contain letters, numbers, and hyphens (max 50 characters).');
        }
        $used = $Conn->prepare('SELECT 1 FROM observation_result WHERE satuSehatCode = :code AND observationResumeId <> :id LIMIT 1');
        $used->execute([':code' => $code, ':id' => $excludeId]);
        if ($used->fetchColumn()) {
            throw new InvalidArgumentException('Observation ID "' . $code . '" is already used by another record.');
        }
    }
    $data['satuSehatCode'] = $code !== '' ? $code : null;

    // ---------- Interpretasi otomatis ----------
    $data += observationResumeInterpret(
        $reference,
        ['birthDate' => $encounter['birthDate'], 'gender' => $encounter['gender']],
        $data['observationAt'],
        $data
    );
    return $data;
}

// ---------- Kolom yang ditulis saat insert/update ----------
function observationResumeWritableColumns(): array
{
    return [
        'observationReferenceId', 'satuSehatCode', 'patientId', 'encounterId', 'medicalPersonelId', 'medicalPersonelName',
        'observationAt', 'resultNumeric', 'resultDecimal', 'resultCoded', 'resultText',
        'InterpertationByAge', 'InterpertationByCoded', 'InterpertationByRange', 'OtherDetail',
    ];
}

function observationResumeWritableParameters(array $data): array
{
    $parameters = [];
    foreach (observationResumeWritableColumns() as $column) {
        $parameters[':' . $column] = $data[$column] ?? null;
    }
    return $parameters;
}

// ====================================================================
// SATUSEHAT: RESOURCE OBSERVATION
// ====================================================================

// ---------- Organization ID dari kredensial SATUSEHAT aktif (tanpa membuat token) ----------
function observationResumeActiveOrganizationId(): string
{
    global $Conn;
    try {
        return trim((string) $Conn->query('SELECT organizationId FROM satusehat WHERE status = 1 LIMIT 1')->fetchColumn());
    } catch (Throwable $exception) {
        error_log('[Observation Resume organization] ' . $exception->getMessage());
        return '';
    }
}

// ---------- Waktu UTC tersimpan menjadi format FHIR (ISO 8601) ----------
function observationResumeFhirDateTime($utc): string
{
    try {
        return (new DateTimeImmutable((string) $utc, new DateTimeZone('UTC')))->format('Y-m-d\TH:i:sP');
    } catch (Throwable $exception) {
        return '';
    }
}

// ---------- Baris coded untuk valueCodeableConcept: baris interpretasi, atau baris pertama dengan nilai yang sama ----------
function observationResumeCodedConcept(array $record): ?array
{
    global $Conn;
    if (!empty($record['InterpertationByCoded']) && trim((string) $record['codedCode']) !== '') {
        return ['code' => $record['codedCode'], 'display' => $record['codedDisplay'], 'system' => $record['codedSystem']];
    }
    $stmt = $Conn->prepare(
        "SELECT codeResult AS code, displayResult AS display, systemResult AS `system`
         FROM observation_reference_coded
         WHERE observationReferenceId = :id AND valueResult = :value AND COALESCE(codeResult, '') <> ''
         ORDER BY observationReferenceCodedId ASC LIMIT 1"
    );
    $stmt->execute([':id' => (int) $record['observationReferenceId'], ':value' => (string) $record['resultCoded']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Daftar kekurangan data sebelum dikirim ke SATUSEHAT (kosong = siap) ----------
function observationResumeMissing(array $record): array
{
    $missing = [];
    $empty = static fn($value): bool => trim((string) ($value ?? '')) === '';
    if ($empty($record['patientIhs'])) {
        $missing[] = 'The patient has no IHS ID yet.';
    }
    if ($empty($record['encounterIhs'])) {
        $missing[] = 'The visit has no SATUSEHAT Encounter ID yet. Send the visit through Encounter Resume first.';
    }
    if ($empty($record['id_practitioner'])) {
        $missing[] = 'The medical personnel has no SATUSEHAT practitioner ID.';
    }
    if ($empty($record['observationCode']) || $empty($record['observationSystem'])) {
        $missing[] = 'The observation reference has no FHIR code or code system.';
    }
    if ($empty($record['categoryCode']) || $empty($record['categorySystem'])) {
        $missing[] = 'The observation reference has no FHIR category code or category system.';
    }
    if (in_array($record['resultType'], ['Numeric', 'Decimal'], true) && ($empty($record['unitCode']) || $empty($record['unitSystem']))) {
        $missing[] = 'The observation reference has no FHIR unit code or unit system.';
    }
    if ($record['resultType'] === 'Coded') {
        $concept = observationResumeCodedConcept($record);
        if (!$concept || $empty($concept['system'])) {
            $missing[] = 'The selected coded result has no FHIR code or code system.';
        }
    }
    if (observationResumeActiveOrganizationId() === '') {
        $missing[] = 'There is no active SATUSEHAT credential with an Organization ID.';
    }
    return $missing;
}

// ---------- Menyusun resource Observation dari data tersimpan ----------
function observationResumeResource(array $record, string $organizationId, string $status = 'final'): array
{
    $effective = observationResumeFhirDateTime($record['observationAt']);
    $resource = [
        'resourceType' => 'Observation',
        'identifier'   => [[
            'system' => 'http://sys-ids.kemkes.go.id/observation/' . $organizationId,
            'value'  => (string) $record['observationResumeId'],
        ]],
        'status'       => $status,
        'category'     => [[
            'coding' => [[
                'system'  => (string) $record['categorySystem'],
                'code'    => (string) $record['categoryCode'],
                'display' => (string) ($record['categoryDisplay'] ?: $record['categoryName']),
            ]],
        ]],
        'code'         => [
            'coding' => [[
                'system'  => (string) $record['observationSystem'],
                'code'    => (string) $record['observationCode'],
                'display' => (string) ($record['observationDisplay'] ?: $record['observationName']),
            ]],
        ],
        'subject'      => ['reference' => 'Patient/' . $record['patientIhs'], 'display' => (string) $record['patientName']],
        'performer'    => [['reference' => 'Practitioner/' . $record['id_practitioner'], 'display' => observationResumePersonelName($record)]],
        'encounter'    => ['reference' => 'Encounter/' . $record['encounterIhs'], 'display' => 'Kunjungan ' . $record['EncounterCode']],
        'effectiveDateTime' => $effective,
        'issued'       => $effective,
    ];

    // ---------- Nilai hasil sesuai tipe ----------
    switch ((string) $record['resultType']) {
        case 'Numeric':
        case 'Decimal':
            $value = $record['resultType'] === 'Numeric' ? (int) $record['resultNumeric'] : (float) $record['resultDecimal'];
            $resource['valueQuantity'] = [
                'value'  => $value,
                'unit'   => (string) ($record['unitDisplay'] ?: $record['unitName']),
                'system' => (string) $record['unitSystem'],
                'code'   => (string) $record['unitCode'],
            ];
            break;
        case 'Boolean':
            $resource['valueBoolean'] = (string) $record['resultCoded'] === 'true';
            break;
        case 'Coded':
            $concept = observationResumeCodedConcept($record) ?? [];
            $resource['valueCodeableConcept'] = [
                'coding' => [[
                    'system'  => (string) ($concept['system'] ?? ''),
                    'code'    => (string) ($concept['code'] ?? ''),
                    'display' => (string) (($concept['display'] ?? '') ?: $record['resultCoded']),
                ]],
                'text'   => (string) $record['resultCoded'],
            ];
            break;
        default:
            $resource['valueString'] = (string) $record['resultText'];
    }

    // ---------- Interpretasi range (tidak dikirim bila tanpa interpretasi) ----------
    if (!empty($record['InterpertationByRange']) && trim((string) $record['rangeCode']) !== '') {
        $resource['interpretation'] = [[
            'coding' => [[
                'system'  => (string) ($record['rangeSystem'] ?: observationInterpretationSystem()),
                'code'    => (string) $record['rangeCode'],
                'display' => (string) ($record['rangeDisplay'] ?: $record['rangeLabel']),
            ]],
            'text'   => (string) ($record['rangeLabel'] ?? ''),
        ]];
    }
    if (trim((string) ($record['OtherDetail'] ?? '')) !== '') {
        $resource['note'] = [['text' => (string) $record['OtherDetail']]];
    }
    return $resource;
}

// ---------- Token, base URL, dan organisasi dari kredensial SATUSEHAT aktif ----------
function observationResumeSatusehatContext(): array
{
    global $Conn;
    $tokenResult = generateTokenSatusehat($Conn);
    if (($tokenResult['status'] ?? '') !== 'success') {
        error_log('[Observation Resume SATUSEHAT] Token generation failed.');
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

// ---------- Permintaan HTTP ke /fhir-r4/v1/Observation; mengembalikan [kode HTTP, body JSON, body mentah] ----------
function observationResumeSatusehatRequest(array $context, string $method, string $path = '', ?array $body = null): array
{
    $curl = curl_init();
    $options = [
        CURLOPT_URL            => $context['baseUrl'] . '/fhir-r4/v1/Observation' . $path,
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
        error_log('[Observation Resume SATUSEHAT] Request failed: ' . $curlError);
        throw new UnexpectedValueException('Unable to reach SATUSEHAT right now.');
    }
    if ($httpCode < 200 || $httpCode >= 300) {
        error_log('[Observation Resume SATUSEHAT] ' . $method . ' HTTP ' . $httpCode . ': ' . substr((string) $response, 0, 500));
    }
    $decoded = json_decode((string) $response, true);
    return [$httpCode, is_array($decoded) ? $decoded : [], (string) $response];
}

// ---------- Respons SATUSEHAT apa adanya untuk ditampilkan (JSON rapi, atau teks mentah) ----------
function observationResumeRawResponse(array $body, string $raw): string
{
    if ($body) {
        return (string) json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    $raw = trim($raw);
    return $raw !== '' ? mb_substr($raw, 0, 5000, 'UTF-8') : '(empty response body)';
}

// ---------- Pesan singkat dari OperationOutcome / fault SATUSEHAT ----------
function observationResumeErrorMessage(int $httpCode, array $body): string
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

// ---------- Kirim hasil pemeriksaan (POST baru atau PUT bila sudah punya ID) ----------
// Mengembalikan ['ok' => bool, 'id' => string, 'message' => string, 'http_code' => int, 'response' => string].
function observationResumeSend(int $id): array
{
    global $Conn;
    $record = observationResumeGetRecord($id);
    if (!$record) {
        return ['ok' => false, 'message' => 'The observation result was not found.'];
    }
    $missing = observationResumeMissing($record);
    if ($missing) {
        return ['ok' => false, 'message' => 'The data is not complete for SATUSEHAT.', 'missing' => $missing];
    }
    try {
        $context = observationResumeSatusehatContext();
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }
    if ($context['organizationId'] === '') {
        return ['ok' => false, 'message' => 'The active SATUSEHAT credential has no organization ID.'];
    }

    $resource = observationResumeResource($record, $context['organizationId']);
    $existingId = trim((string) ($record['satuSehatCode'] ?? ''));
    $path = '';
    if ($existingId !== '') {
        $resource['id'] = $existingId;
        $path = '/' . rawurlencode($existingId);
    }
    try {
        [$httpCode, $body, $raw] = observationResumeSatusehatRequest($context, $existingId !== '' ? 'PUT' : 'POST', $path, $resource);
    } catch (UnexpectedValueException $exception) {
        return ['ok' => false, 'message' => $exception->getMessage()];
    }
    if (($httpCode !== 200 && $httpCode !== 201) || ($body['resourceType'] ?? '') !== 'Observation' || empty($body['id'])) {
        return [
            'ok'        => false,
            'message'   => observationResumeErrorMessage($httpCode, $body),
            'http_code' => $httpCode,
            'response'  => observationResumeRawResponse($body, $raw),
        ];
    }
    $observationIhs = mb_substr((string) $body['id'], 0, 50, 'UTF-8');
    $Conn->prepare('UPDATE observation_result SET satuSehatCode = :code WHERE observationResumeId = :id')
        ->execute([':code' => $observationIhs, ':id' => $id]);
    return ['ok' => true, 'id' => $observationIhs];
}

// ====================================================================
// RENDER FRAGMEN
// ====================================================================

// ---------- Menampilkan baris label/nilai (nilai sudah aman HTML) ----------
function observationResumeRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . observationEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

// ---------- Judul segmen ----------
function observationResumeRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . observationEscape($title) . '</h6>';
}
