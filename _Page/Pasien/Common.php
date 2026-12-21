<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur Master Pasien.
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// ====================================================================
// DAFTAR PILIHAN (ENUM) SESUAI SKEMA TABEL `patient`
// ====================================================================

// ---------- Agama ----------
function patientReligions(): array
{
    return ['Islam', 'Kristen Protestan', 'Kristen Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Lainnya'];
}

// ---------- Status Pernikahan (nilai database => label) ----------
function patientMaritalStatuses(): array
{
    return [
        'Single'   => 'Belum Menikah',
        'Married'  => 'Menikah',
        'Widowed'  => 'Cerai Mati',
        'Divorced' => 'Cerai Hidup',
    ];
}

// ---------- Pendidikan Terakhir ----------
function patientEducations(): array
{
    return ['Tidak Sekolah', 'SD', 'SMP', 'SMA', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3'];
}

// ---------- Pekerjaan ----------
function patientOccupations(): array
{
    return ['Tidak Bekerja', 'Wirausaha', 'Karyawan Swasta', 'ASN', 'TNI', 'POLRI'];
}

// ---------- Status Rekam Medis ----------
function patientMedicalRecordStatuses(): array
{
    return ['Terdaftar', 'Meninggal', 'Retensi'];
}

// ---------- Jenis Kelamin (nilai database => label) ----------
function patientGenders(): array
{
    return [
        'Male'   => 'Laki-laki',
        'Female' => 'Perempuan',
    ];
}

// ---------- Batas panjang kolom sesuai skema ----------
function patientColumnLimits(): array
{
    return [
        'noMedicalRecord'     => 20,
        'satuSehatCode'       => 50,
        'name'                => 255,
        'email'               => 255,
        'phone'               => 15,
        'birthPlace'          => 255,
        'nik'                 => 16,
        'language'            => 50,
        'ethnic'              => 20,
        'rt'                  => 3,
        'rw'                  => 3,
        'postalCode'          => 5,
        'address'             => 65535,
        'oldMedicalRecord'    => 20,
        'motherMedicalRecord' => 20,
        'kkNumber'            => 16,
        'kkName'              => 50,
    ];
}

// ====================================================================
// HELPER UMUM (ESCAPE, AKSES, JSON, CSRF, INPUT)
// ====================================================================

function patientEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function patientHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int)$SessionIdAkses, $feature);
}

function patientJson(array $payload, int $httpCode = 200): void
{
    if (ob_get_level() > 0) {
        ob_clean();
    }
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function patientCsrfToken(): string
{
    if (empty($_SESSION['csrf_patient'])) {
        $_SESSION['csrf_patient'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_patient'];
}

function patientRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected = (string)($_SESSION['csrf_patient'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        patientJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

function patientInput(string $key): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        throw new InvalidArgumentException('Invalid form input.');
    }
    return trim($value);
}

function patientOptionalInput(string $key): ?string
{
    $value = patientInput($key);
    return $value === '' ? null : $value;
}

function patientOptionalId(string $key): ?int
{
    $value = patientInput($key);
    if ($value === '') {
        return null;
    }

    $id = filter_var($value, FILTER_VALIDATE_INT);
    if ($id === false || $id < 1) {
        throw new InvalidArgumentException('Invalid region selection.');
    }
    return (int)$id;
}

// ====================================================================
// FORM DATA DAN VALIDASI
// ====================================================================

// ---------- Membaca seluruh field form tambah/edit ----------
function patientReadFormData(): array
{
    return [
        'isInfant'            => patientInput('isInfant') === '1' ? 1 : 0,
        'noMedicalRecord'     => patientInput('noMedicalRecord'),
        'motherMedicalRecord' => patientOptionalInput('motherMedicalRecord'),
        'nik'                 => patientOptionalInput('nik'),
        'satuSehatCode'       => patientOptionalInput('satuSehatCode'),
        'name'                => patientInput('name'),
        'email'               => patientOptionalInput('email'),
        'phone'               => patientOptionalInput('phone'),
        'gender'              => patientInput('gender'),
        'birthPlace'          => patientOptionalInput('birthPlace'),
        'birthDate'           => patientInput('birthDate'),
        'religion'            => patientOptionalInput('religion'),
        'martialStatus'       => patientOptionalInput('martialStatus'),
        'lastEducation'       => patientOptionalInput('lastEducation'),
        'occupation'          => patientOptionalInput('occupation'),
        'language'            => patientOptionalInput('language'),
        'ethnic'              => patientOptionalInput('ethnic'),
        'citizenshipStatus'   => patientInput('citizenshipStatus'),
        'provinceId'          => patientOptionalId('provinceId'),
        'cityId'              => patientOptionalId('cityId'),
        'districtId'          => patientOptionalId('districtId'),
        'villageId'           => patientOptionalId('villageId'),
        'rt'                  => patientOptionalInput('rt'),
        'rw'                  => patientOptionalInput('rw'),
        'postalCode'          => patientOptionalInput('postalCode'),
        'address'             => patientOptionalInput('address'),
        'medicalRecordStatus' => patientInput('medicalRecordStatus'),
        'oldMedicalRecord'    => patientOptionalInput('oldMedicalRecord'),
        'kkNumber'            => patientOptionalInput('kkNumber'),
        'kkName'              => patientOptionalInput('kkName'),
    ];
}

// ---------- Validasi wajib, enum, format, dan panjang ----------
function patientValidateRecord(array $data): ?string
{
    // Field wajib
    foreach (['noMedicalRecord', 'name', 'gender', 'birthDate', 'citizenshipStatus', 'medicalRecordStatus'] as $field) {
        if (trim((string)($data[$field] ?? '')) === '') {
            return 'No. RM, name, gender, birth date, citizenship status, and medical record status are required.';
        }
    }

    // No. RM hanya karakter aman
    if (!preg_match('/^[A-Za-z0-9.\-\/]+$/', (string)$data['noMedicalRecord'])) {
        return 'No. RM may contain letters, digits, dots, dashes, and slashes only.';
    }

    // Enum
    if (!array_key_exists($data['gender'], patientGenders())) {
        return 'The selected gender is invalid.';
    }
    if (!in_array($data['citizenshipStatus'], ['WNI', 'WNA'], true)) {
        return 'The selected citizenship status is invalid.';
    }
    if (!in_array($data['medicalRecordStatus'], patientMedicalRecordStatuses(), true)) {
        return 'The selected medical record status is invalid.';
    }
    if ($data['religion'] !== null && !in_array($data['religion'], patientReligions(), true)) {
        return 'The selected religion is invalid.';
    }
    if ($data['martialStatus'] !== null && !array_key_exists($data['martialStatus'], patientMaritalStatuses())) {
        return 'The selected marital status is invalid.';
    }
    if ($data['lastEducation'] !== null && !in_array($data['lastEducation'], patientEducations(), true)) {
        return 'The selected education is invalid.';
    }
    if ($data['occupation'] !== null && !in_array($data['occupation'], patientOccupations(), true)) {
        return 'The selected occupation is invalid.';
    }

    // Tanggal lahir: format Y-m-d dan tidak di masa depan
    $birthDate = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$data['birthDate']);
    if (!$birthDate || $birthDate->format('Y-m-d') !== $data['birthDate']) {
        return 'Birth date must be a valid date (YYYY-MM-DD).';
    }
    if ($birthDate > new DateTimeImmutable('today')) {
        return 'Birth date cannot be in the future.';
    }

    // Format angka dan email
    $nik = (string)($data['nik'] ?? '');
    if ($nik !== '' && !preg_match('/^[0-9]{16}$/', $nik)) {
        return 'NIK must contain exactly 16 digits.';
    }
    $kkNumber = (string)($data['kkNumber'] ?? '');
    if ($kkNumber !== '' && !preg_match('/^[0-9]{16}$/', $kkNumber)) {
        return 'Family card number (KK) must contain exactly 16 digits.';
    }
    $phone = (string)($data['phone'] ?? '');
    if ($phone !== '' && !preg_match('/^[0-9]+$/', $phone)) {
        return 'Phone number may contain digits only.';
    }
    $postalCode = (string)($data['postalCode'] ?? '');
    if ($postalCode !== '' && !preg_match('/^[0-9]+$/', $postalCode)) {
        return 'Postal code may contain digits only.';
    }
    $email = (string)($data['email'] ?? '');
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return 'The email address is invalid.';
    }
    $ihs = (string)($data['satuSehatCode'] ?? '');
    if ($ihs !== '' && !preg_match('/^[A-Za-z0-9\-]+$/', $ihs)) {
        return 'IHS ID may contain letters, digits, and dashes only.';
    }

    // Pasien bayi wajib memilih No. RM Ibu
    if ((int)$data['isInfant'] === 1 && trim((string)($data['motherMedicalRecord'] ?? '')) === '') {
        return 'Mother\'s No. RM is required for an infant patient.';
    }

    // Panjang karakter
    foreach (patientColumnLimits() as $field => $limit) {
        $value = (string)($data[$field] ?? '');
        $length = $field === 'address' ? strlen($value) : mb_strlen($value, 'UTF-8');
        if ($length > $limit) {
            $unit = $field === 'address' ? 'bytes' : 'characters';
            return 'The ' . $field . ' field exceeds its maximum length of ' . $limit . ' ' . $unit . '.';
        }
    }
    return null;
}

// ---------- Validasi data ibu; NIK bayi diisi dari NIK ibu ----------
function patientApplyMother(array $data): array
{
    global $Conn;

    if ((int)$data['isInfant'] !== 1) {
        $data['motherMedicalRecord'] = null;
        return $data;
    }

    if ($data['motherMedicalRecord'] === $data['noMedicalRecord']) {
        throw new InvalidArgumentException('Mother\'s No. RM cannot be the same as the patient\'s No. RM.');
    }

    $stmt = $Conn->prepare('SELECT nik, isInfant FROM patient WHERE noMedicalRecord = :rm LIMIT 1');
    $stmt->execute([':rm' => $data['motherMedicalRecord']]);
    $mother = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$mother) {
        throw new InvalidArgumentException('Mother\'s No. RM was not found.');
    }
    if ((int)$mother['isInfant'] === 1) {
        throw new InvalidArgumentException('Mother\'s No. RM must belong to a non-infant patient.');
    }

    // Sesuai ketentuan, NIK bayi memakai NIK ibu
    $data['nik'] = ($mother['nik'] ?? '') !== '' ? (string)$mother['nik'] : null;
    return $data;
}

// ---------- Validasi wilayah bertingkat ----------
function patientValidateRegions(array $data): bool
{
    global $Conn;
    $provinceId = $data['provinceId'];
    $cityId = $data['cityId'];
    $districtId = $data['districtId'];
    $villageId = $data['villageId'];

    if (($cityId !== null && $provinceId === null)
        || ($districtId !== null && $cityId === null)
        || ($villageId !== null && $districtId === null)) {
        return false;
    }

    $checks = [
        ['SELECT 1 FROM region_province WHERE provinceId = :id LIMIT 1', $provinceId, null],
        ['SELECT 1 FROM region_city WHERE cityId = :id AND provinceId = :parent LIMIT 1', $cityId, $provinceId],
        ['SELECT 1 FROM region_district WHERE districtId = :id AND cityId = :parent LIMIT 1', $districtId, $cityId],
        ['SELECT 1 FROM region_village WHERE villageId = :id AND districtId = :parent LIMIT 1', $villageId, $districtId],
    ];
    foreach ($checks as [$sql, $id, $parent]) {
        if ($id === null) {
            continue;
        }
        $parameters = [':id' => $id];
        if ($parent !== null) {
            $parameters[':parent'] = $parent;
        }
        $stmt = $Conn->prepare($sql);
        $stmt->execute($parameters);
        if (!$stmt->fetchColumn()) {
            return false;
        }
    }
    return true;
}

// ---------- Daftar wilayah per tingkat ----------
function patientListRegions(string $level, ?int $parentId = null): array
{
    global $Conn;
    if ($level === 'province') {
        $stmt = $Conn->query('SELECT provinceId AS id, name FROM region_province ORDER BY name ASC');
    } elseif ($level === 'city' && $parentId !== null) {
        $stmt = $Conn->prepare('SELECT cityId AS id, name FROM region_city WHERE provinceId = :parent ORDER BY name ASC');
        $stmt->execute([':parent' => $parentId]);
    } elseif ($level === 'district' && $parentId !== null) {
        $stmt = $Conn->prepare('SELECT districtId AS id, name FROM region_district WHERE cityId = :parent ORDER BY name ASC');
        $stmt->execute([':parent' => $parentId]);
    } elseif ($level === 'village' && $parentId !== null) {
        $stmt = $Conn->prepare('SELECT villageId AS id, name FROM region_village WHERE districtId = :parent ORDER BY name ASC');
        $stmt->execute([':parent' => $parentId]);
    } else {
        throw new InvalidArgumentException('Invalid region level or parent.');
    }
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------- Validasi data duplikat ----------
function patientCheckDuplicates(array $data, int $excludeId = 0): ?string
{
    global $Conn;
    $messages = [
        'noMedicalRecord' => 'No. RM is already in use.',
        'satuSehatCode'   => 'IHS ID is already in use.',
        'email'           => 'Email address is already in use.',
        'phone'           => 'Phone number is already in use.',
        'nik'             => 'NIK is already in use.',
    ];

    foreach ($messages as $field => $message) {
        $value = trim((string)($data[$field] ?? ''));
        if ($value === '') {
            continue;
        }

        // NIK bayi sama dengan NIK ibu, sehingga hanya dicek antar pasien non-bayi
        if ($field === 'nik') {
            if ((int)$data['isInfant'] === 1) {
                continue;
            }
            $sql = 'SELECT 1 FROM patient WHERE nik = :value AND isInfant = 0';
        } else {
            $sql = 'SELECT 1 FROM patient WHERE `' . $field . '` = :value';
        }

        $parameters = [':value' => $value];
        if ($excludeId > 0) {
            $sql .= ' AND patientId <> :id';
            $parameters[':id'] = $excludeId;
        }
        $stmt = $Conn->prepare($sql . ' LIMIT 1');
        $stmt->execute($parameters);
        if ($stmt->fetchColumn()) {
            return $message;
        }
    }
    return null;
}

// ---------- Kolom data pasien yang ditulis pada insert/update ----------
function patientWritableColumns(): array
{
    return [
        'noMedicalRecord', 'satuSehatCode', 'isInfant', 'name', 'email', 'phone', 'gender',
        'birthPlace', 'birthDate', 'nik', 'religion', 'martialStatus', 'lastEducation', 'occupation',
        'language', 'ethnic', 'citizenshipStatus', 'provinceId', 'cityId', 'districtId', 'villageId',
        'rt', 'rw', 'postalCode', 'address', 'medicalRecordStatus', 'oldMedicalRecord',
        'motherMedicalRecord', 'kkNumber', 'kkName',
    ];
}

// ---------- Parameter terikat (:kolom => nilai) dari data form ----------
function patientWritableParameters(array $data): array
{
    $parameters = [];
    foreach (patientWritableColumns() as $column) {
        $parameters[':' . $column] = $data[$column] ?? null;
    }
    return $parameters;
}

// ---------- Menyisipkan satu record pasien baru, mengembalikan ID ----------
function patientInsert(array $data, ?string $photo, int $accountId): int
{
    global $Conn;
    $columns = patientWritableColumns();
    $now = gmdate('Y-m-d H:i:s');
    $stmt = $Conn->prepare(
        'INSERT INTO patient (' . implode(', ', $columns) . ', photo, createBy, updateBy, createAt, updateAt)
         VALUES (:' . implode(', :', $columns) . ', :photo, :createBy, :updateBy, :createAt, :updateAt)'
    );
    $stmt->execute(patientWritableParameters($data) + [
        ':photo'    => $photo,
        ':createBy' => $accountId,
        ':updateBy' => $accountId,
        ':createAt' => $now,
        ':updateAt' => $now,
    ]);
    return (int)$Conn->lastInsertId();
}

// ---------- Mengambil satu record pasien beserta relasi ----------
function patientGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT p.*,
                rp.name AS provinceName,
                rc.name AS cityName,
                rd.name AS districtName,
                rv.name AS villageName,
                ca.name AS createName,
                ua.name AS updateName,
                m.name AS motherName,
                m.nik AS motherNik
         FROM patient AS p
         LEFT JOIN region_province AS rp ON rp.provinceId = p.provinceId
         LEFT JOIN region_city AS rc ON rc.cityId = p.cityId
         LEFT JOIN region_district AS rd ON rd.districtId = p.districtId
         LEFT JOIN region_village AS rv ON rv.villageId = p.villageId
         LEFT JOIN account AS ca ON ca.accountId = p.createBy
         LEFT JOIN account AS ua ON ua.accountId = p.updateBy
         LEFT JOIN patient AS m ON m.noMedicalRecord = p.motherMedicalRecord
         WHERE p.patientId = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);
    return $record ?: null;
}

// ---------- Membuat No. RM berikutnya (angka urut 8 digit) ----------
function patientNextMedicalRecord(): string
{
    global $Conn;
    $max = $Conn->query(
        "SELECT MAX(CAST(noMedicalRecord AS UNSIGNED)) FROM patient WHERE noMedicalRecord REGEXP '^[0-9]+$'"
    )->fetchColumn();
    return str_pad((string)((int)$max + 1), 8, '0', STR_PAD_LEFT);
}

// ====================================================================
// FORMAT TAMPILAN
// ====================================================================

// ---------- Konversi waktu UTC ke zona waktu pengguna ----------
function patientFormatDateTime($value, string $format = 'd/m/Y H:i:s T'): string
{
    if (empty($value)) {
        return '-';
    }
    $timezoneName = (string)($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        $timezone = new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        $timezone = new DateTimeZone('UTC');
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string)$value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone($timezone)->format($format) : '-';
}

// ---------- Format tanggal lahir dd/mm/YYYY ----------
function patientFormatDate($value): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$value);
    return $date ? $date->format('d/m/Y') : '-';
}

// ---------- Usia: hari (< 1 bulan), bulan (< 1 tahun), atau tahun ----------
function patientAge($birthDate): string
{
    if (empty($birthDate)) {
        return '-';
    }
    $birth = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$birthDate);
    if (!$birth) {
        return '-';
    }
    $today = new DateTimeImmutable('today');
    if ($birth > $today) {
        return '-';
    }
    $diff = $birth->diff($today);
    if ($diff->y < 1 && $diff->m < 1) {
        return $diff->days . ' Hari';
    }
    if ($diff->y < 1) {
        return $diff->m . ' Bulan';
    }
    return $diff->y . ' Tahun';
}

// ---------- Sensor 4 karakter terakhir NIK ----------
function patientMaskNik($nik): string
{
    $nik = (string)($nik ?? '');
    if ($nik === '') {
        return '-';
    }
    $visible = max(0, strlen($nik) - 4);
    return substr($nik, 0, $visible) . str_repeat('*', strlen($nik) - $visible);
}

// ---------- Label kategori dan gender ----------
function patientCategoryLabel($isInfant): string
{
    return (int)$isInfant === 1 ? 'Neonatal' : 'Non-Bayi';
}

function patientGenderLabel($gender): string
{
    return patientGenders()[(string)$gender] ?? '-';
}

// ---------- Kelas badge status rekam medis ----------
function patientStatusBadgeClass($status): string
{
    $map = [
        'Terdaftar' => 'text-bg-success',
        'Meninggal' => 'text-bg-dark',
        'Retensi'   => 'text-bg-warning',
    ];
    return $map[(string)$status] ?? 'text-bg-secondary';
}

// ====================================================================
// FOTO PASIEN
// ====================================================================

function patientPhotoDirectory(): string
{
    return __DIR__ . '/../../Storage/Img/Patient';
}

function patientPhotoPath(?string $filename): ?string
{
    if ($filename === null || !preg_match('/^[A-Za-z0-9._-]{1,100}$/', $filename)) {
        return null;
    }
    return patientPhotoDirectory() . '/' . $filename;
}

// ---------- Simpan foto: maksimal 2 MB, JPG/PNG/GIF/WEBP, nama unik ----------
function patientStorePhoto(?array $upload): ?string
{
    global $Conn;

    if ($upload === null || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string)($upload['tmp_name'] ?? ''))) {
        throw new InvalidArgumentException('The photo upload failed.');
    }

    $temporaryPath = (string)$upload['tmp_name'];
    $size = filesize($temporaryPath);
    if ($size === false || $size < 1 || $size > 2 * 1024 * 1024) {
        throw new InvalidArgumentException('The photo must be no larger than 2 MB.');
    }

    $extension = strtolower(pathinfo((string)($upload['name'] ?? ''), PATHINFO_EXTENSION));
    $allowedMime = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'gif'  => 'image/gif',
        'webp' => 'image/webp',
    ];
    if (!isset($allowedMime[$extension])) {
        throw new InvalidArgumentException('Allowed photo formats are JPG, PNG, GIF, and WEBP.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    if ($mime !== $allowedMime[$extension]) {
        throw new InvalidArgumentException('The photo content does not match its file extension.');
    }

    $directory = patientPhotoDirectory();
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create the patient photo directory.');
    }

    // Nama file acak; ulangi bila sudah dipakai di disk atau database
    $checkStmt = $Conn->prepare('SELECT 1 FROM patient WHERE photo = :photo LIMIT 1');
    $suffix = $extension === 'jpeg' ? 'jpg' : $extension;
    do {
        $filename = bin2hex(random_bytes(12)) . '.' . $suffix;
        $checkStmt->execute([':photo' => $filename]);
        $exists = is_file($directory . DIRECTORY_SEPARATOR . $filename) || (bool)$checkStmt->fetchColumn();
    } while ($exists);

    if (!move_uploaded_file($temporaryPath, $directory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('Unable to save the uploaded photo.');
    }
    return $filename;
}

function patientRemovePhoto(?string $filename): void
{
    $path = patientPhotoPath($filename);
    if ($path !== null && is_file($path) && !unlink($path)) {
        error_log('[Patient photo] Unable to delete an obsolete photo.');
    }
}

// ====================================================================
// SATUSEHAT
// ====================================================================

// ---------- GET ke FHIR SATUSEHAT; mengembalikan [httpCode, body array|null] ----------
// UnexpectedValueException berisi pesan yang aman ditampilkan ke pengguna.
function patientSatusehatGet(string $path): array
{
    global $Conn;

    $tokenResult = generateTokenSatusehat($Conn);
    if (($tokenResult['status'] ?? '') !== 'success') {
        error_log('[Patient SATUSEHAT] Token generation failed.');
        throw new UnexpectedValueException('SATUSEHAT is unavailable. Check its active credentials.');
    }
    $baseUrl = rtrim((string)($tokenResult['baseUrl'] ?? ''), '/');
    $token = (string)($tokenResult['token'] ?? '');
    if ($baseUrl === '' || $token === '') {
        throw new UnexpectedValueException('SATUSEHAT is unavailable. Check its active credentials.');
    }

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => $baseUrl . '/fhir-r4/v1/' . ltrim($path, '/'),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $token,
            'Accept: application/fhir+json',
        ],
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
    ]);
    $response = curl_exec($curl);
    $httpCode = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $curlError = curl_error($curl);
    unset($curl);

    if ($response === false) {
        error_log('[Patient SATUSEHAT] Request failed: ' . $curlError);
        throw new UnexpectedValueException('Unable to reach SATUSEHAT right now.');
    }
    $body = json_decode((string)$response, true);
    return [$httpCode, is_array($body) ? $body : null];
}
