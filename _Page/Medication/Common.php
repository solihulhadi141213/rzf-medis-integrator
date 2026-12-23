<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur Master Obat & Alkes (tabel `medication`).
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

// ====================================================================
// DAFTAR PILIHAN (ENUM) SESUAI SKEMA DAN SPESIFIKASI
// ====================================================================

// ---------- Group (nilai database => label) ----------
function medicationGroups(): array
{
    return [
        'Medication' => 'Obat',
        'Device'     => 'Alkes',
    ];
}

// ---------- Status (nilai database => [label, kelas badge]) ----------
function medicationStatuses(): array
{
    return [
        'Available'  => ['Tersedia', 'text-bg-success'],
        'Registered' => ['Terdaftar', 'text-bg-info'],
        'Deleted'    => ['Dihapus', 'text-bg-danger'],
    ];
}

// ---------- Tipe racikan (kode => [display resmi, keterangan]) ----------
function medicationTypes(): array
{
    return [
        'NC' => ['Non-compound', 'Non Racikan'],
        'SD' => ['Gives of such doses', 'Racikan dengan dosis per unit yang ditentukan'],
        'EP' => ['Divide into equal parts', 'Racikan yang dibagi menjadi bagian sama'],
    ];
}

// ---------- Sistem referensi tetap ----------
function medicationTypeSystem(): string
{
    return 'http://terminology.kemkes.go.id/CodeSystem/medication-type';
}

function medicationKfaSystem(): string
{
    return 'http://sys-ids.kemkes.go.id/kfa';
}

// ---------- Batas panjang kolom teks sesuai skema ----------
function medicationColumnLimits(): array
{
    return [
        'satuSehatCode'         => 100,
        'medicationLocalCode'   => 50,
        'medicationName'        => 255,
        'medicationCategory'    => 100,
        'kfaCode'               => 50,
        'kfaDisplay'            => 255,
        'kfaSystem'             => 255,
        'medicationFormName'    => 100,
        'medicationFormCode'    => 50,
        'medicationFormDisplay' => 255,
        'medicationFormSystem'  => 255,
        'medicationTypeCode'    => 50,
        'medicationTypeDisplay' => 255,
        'medicationTypeSystem'  => 255,
        'manufacturerId'        => 50,
        'manufacturerName'      => 255,
    ];
}

// ---------- Label kolom untuk pesan validasi ----------
function medicationColumnLabels(): array
{
    return [
        'satuSehatCode'         => 'Medication ID',
        'medicationLocalCode'   => 'Code',
        'medicationName'        => 'Name/Brand',
        'medicationGroup'       => 'Group',
        'medicationCategory'    => 'Category',
        'kfaCode'               => 'KFA code',
        'kfaDisplay'            => 'KFA display',
        'kfaSystem'             => 'KFA system',
        'medicationFormName'    => 'Dosage form name',
        'medicationFormCode'    => 'Dosage form code',
        'medicationFormDisplay' => 'Dosage form display',
        'medicationFormSystem'  => 'Dosage form system',
        'medicationTypeCode'    => 'Compound type',
        'medicationTypeDisplay' => 'Compound type display',
        'medicationTypeSystem'  => 'Compound type system',
        'manufacturerId'        => 'Manufacturer ID',
        'manufacturerName'      => 'Manufacturer name',
        'CostPrice'             => 'Cost price',
        'ActualStock'           => 'Actual stock',
        'MinimumStock'          => 'Minimum stock',
        'medicationStatus'      => 'Status',
    ];
}

// ====================================================================
// HELPER UMUM (ESCAPE, AKSES, JSON, INPUT, CSRF)
// ====================================================================

function medicationEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function medicationHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, $feature);
}

function medicationJson(array $payload, int $httpCode = 200): void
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

function medicationInput(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function medicationCsrfToken(): string
{
    if (empty($_SESSION['csrf_medication'])) {
        $_SESSION['csrf_medication'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_medication'];
}

function medicationRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected  = (string) ($_SESSION['csrf_medication'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        medicationJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

// ---------- ID positif dari POST (0 bila tidak valid) ----------
function medicationPostId(string $key): int
{
    $id = filter_var($_POST[$key] ?? '', FILTER_VALIDATE_INT);
    return ($id !== false && $id > 0) ? (int) $id : 0;
}

// ====================================================================
// FORMAT TAMPILAN
// ====================================================================

// ---------- Memotong teks maksimal 20 karakter dengan teks lengkap pada title ----------
function medicationTruncate($value, int $limit = 20): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '') {
        return '-';
    }
    if (mb_strlen($text, 'UTF-8') <= $limit) {
        return medicationEscape($text);
    }
    return '<span title="' . medicationEscape($text) . '">'
        . medicationEscape(mb_substr($text, 0, $limit, 'UTF-8')) . '...</span>';
}

// ---------- Format angka desimal Indonesia tanpa ,00 berlebih ----------
function medicationNumber($value): string
{
    if ($value === null || $value === '') {
        return '-';
    }
    $number = (float) $value;
    $hasFraction = abs($number - floor($number)) > 0.0001;
    return number_format($number, $hasFraction ? 2 : 0, ',', '.');
}

// ---------- Format Rupiah (Rp x.xxx) ----------
function medicationRupiah($value): string
{
    if ($value === null || $value === '') {
        return '-';
    }
    return 'Rp ' . medicationNumber($value);
}

// ---------- Rentang harga jual (Rp min - Rp max) ----------
function medicationPriceRange($min, $max): string
{
    if ($min === null || $min === '') {
        return '-';
    }
    if ((float) $min === (float) $max) {
        return medicationRupiah($min);
    }
    return medicationRupiah($min) . ' - ' . medicationRupiah($max);
}

function medicationGroupBadge($group): string
{
    $label = medicationGroups()[(string) $group] ?? (string) $group;
    $class = $group === 'Device' ? 'text-bg-warning' : 'text-bg-primary';
    return '<span class="badge ' . $class . '">' . medicationEscape($label) . '</span>';
}

function medicationStatusBadge($status): string
{
    $item = medicationStatuses()[(string) $status] ?? [(string) $status, 'text-bg-secondary'];
    return '<span class="badge ' . $item[1] . '">' . medicationEscape($item[0]) . '</span>';
}

// ---------- Zona waktu pengguna dan format waktu dari UTC ----------
function medicationUserTimezone(): DateTimeZone
{
    $timezoneName = (string) ($_SESSION['SessionUserTimezone'] ?? 'UTC');
    try {
        return new DateTimeZone($timezoneName !== '' ? $timezoneName : 'UTC');
    } catch (Throwable $exception) {
        return new DateTimeZone('UTC');
    }
}

function medicationFormatDate($value): string
{
    if (empty($value)) {
        return '-';
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $value, new DateTimeZone('UTC'));
    return $date ? $date->setTimezone(medicationUserTimezone())->format('d/m/Y H:i T') : '-';
}

function medicationFormatUser($name, $userId): string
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

// ---------- Mengambil satu data medication beserta nama pembuat dan pengubah ----------
function medicationGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT m.*, creator.name AS createByName, updater.name AS updateByName
         FROM medication m
         LEFT JOIN account creator ON creator.accountId = m.createBy
         LEFT JOIN account updater ON updater.accountId = m.updateBy
         WHERE m.medicationId = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ---------- Mengambil data medication untuk fragmen HTML, berhenti bila tidak valid ----------
function medicationLoadForFragment(string $feature, string $key = 'medicationId'): array
{
    if (!medicationHasAccess($feature)) {
        echo '<div class="alert alert-danger mb-0">Sesi berakhir atau akses ditolak.</div>';
        exit;
    }
    $id = medicationPostId($key);
    $record = null;
    if ($id > 0) {
        try {
            $record = medicationGetRecord($id);
        } catch (Throwable $exception) {
            error_log('[Medication fragment] ' . $exception->getMessage());
            $record = null;
        }
    }
    if (!$record) {
        echo '<div class="alert alert-danger mb-0">Data obat/alkes tidak ditemukan.</div>';
        exit;
    }
    return $record;
}

// ---------- Mendekode kolom JSON ingredient menjadi array ----------
function medicationDecodeIngredients($json): array
{
    if ($json === null || $json === '') {
        return [];
    }
    $decoded = json_decode((string) $json, true);
    return is_array($decoded) ? array_values(array_filter($decoded, 'is_array')) : [];
}

// ---------- Cek duplikat sesuai aturan soft delete ----------
// medicationName tidak membandingkan data berstatus Deleted; kolom lain tetap membandingkan semua data.
function medicationIsDuplicate(string $field, string $value, int $excludeId = 0): bool
{
    global $Conn;
    $allowed = ['satuSehatCode', 'medicationName', 'medicationLocalCode', 'kfaCode'];
    if ($value === '' || !in_array($field, $allowed, true)) {
        return false;
    }
    $sql = 'SELECT 1 FROM medication WHERE ' . $field . ' = :value AND medicationId <> :id';
    if ($field === 'medicationName') {
        $sql .= " AND medicationStatus <> 'Deleted'";
    }
    $stmt = $Conn->prepare($sql . ' LIMIT 1');
    $stmt->execute([':value' => $value, ':id' => $excludeId]);
    return (bool) $stmt->fetchColumn();
}

// ---------- Membuat kode lokal unik MED-/DEV- + 12 digit angka ----------
function medicationGenerateCode(string $group): string
{
    global $Conn;
    $prefix = $group === 'Device' ? 'DEV-' : 'MED-';
    $stmt = $Conn->prepare('SELECT 1 FROM medication WHERE medicationLocalCode = :code LIMIT 1');
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $digits = (string) random_int(1, 9);
        for ($index = 0; $index < 11; $index++) {
            $digits .= (string) random_int(0, 9);
        }
        $code = $prefix . $digits;
        $stmt->execute([':code' => $code]);
        if (!$stmt->fetchColumn()) {
            return $code;
        }
    }
    throw new RuntimeException('Unable to generate a unique code.');
}

// ====================================================================
// VALIDASI DATA MEDICATION (DIPAKAI TAMBAH, EDIT, DAN IMPORT)
// ====================================================================

// ---------- Validasi angka desimal(15,2) UNSIGNED, kosong menjadi NULL ----------
function medicationParseDecimal($value, string $label, bool $positive = false): ?string
{
    $text = str_replace(' ', '', trim((string) ($value ?? '')));
    if ($text === '') {
        return null;
    }
    $text = str_replace(',', '.', $text);
    if (!preg_match('/^\d{1,13}(\.\d{1,2})?$/', $text)) {
        throw new InvalidArgumentException($label . ' must be a number of at most 13 digits with up to 2 decimals.');
    }
    if ($positive && (float) $text <= 0) {
        throw new InvalidArgumentException($label . ' must be greater than zero.');
    }
    return $text;
}

// ---------- Format angka form (1.234,5) untuk isian awal input teks ----------
function medicationFormatInputNumber($value): string
{
    $text = trim((string) ($value ?? ''));
    if ($text === '' || !is_numeric($text)) {
        return '';
    }
    [$integer, $fraction] = array_pad(explode('.', $text, 2), 2, '');
    $integer  = number_format((float) $integer, 0, ',', '.');
    $fraction = rtrim($fraction, '0');
    return $fraction !== '' ? $integer . ',' . $fraction : $integer;
}

// ---------- Ubah angka format Indonesia (1.234,56) menjadi format database (1234.56) ----------
function medicationNormalizeInputNumber(string $value): string
{
    $text = str_replace([' ', '.'], '', trim($value));
    return str_replace(',', '.', $text);
}

// ---------- Membaca field medication dari POST form tambah/edit ----------
// Harga dan stok dikirim dengan titik ribuan dan koma desimal, lalu dinormalisasi ke format database.
function medicationReadFormData(): array
{
    $data = medicationReadPostData();
    foreach (['CostPrice', 'ActualStock', 'MinimumStock'] as $field) {
        $data[$field] = medicationNormalizeInputNumber($data[$field]);
    }
    return $data;
}

// ---------- Membaca field medication dari POST ----------
function medicationReadPostData(): array
{
    $data = [];
    foreach (array_keys(medicationColumnLabels()) as $field) {
        $data[$field] = medicationInput($field);
    }
    $data['medicationIngredient'] = medicationInput('medicationIngredient');
    return $data;
}

// ---------- Validasi daftar ingredient (JSON list) ----------
function medicationValidateIngredients($raw): ?array
{
    if (is_string($raw)) {
        $raw = trim($raw);
        if ($raw === '' || $raw === '[]') {
            return null;
        }
        $raw = json_decode($raw, true);
        if (!is_array($raw)) {
            throw new InvalidArgumentException('Ingredient must be a valid JSON list.');
        }
    }
    if (!is_array($raw) || $raw === []) {
        return null;
    }
    if (count($raw) > 50) {
        throw new InvalidArgumentException('A medication can have at most 50 ingredients.');
    }

    $textFields = [
        'kode_kfa'         => 50,
        'nama_kfa'         => 255,
        'kode_numerator'   => 50,
        'nama_numerator'   => 255,
        'kode_denominator' => 50,
        'nama_denominator' => 255,
    ];
    $result = [];
    foreach (array_values($raw) as $index => $item) {
        $position = $index + 1;
        if (!is_array($item)) {
            throw new InvalidArgumentException('Ingredient #' . $position . ' is invalid.');
        }
        $clean = [];
        foreach ($textFields as $key => $limit) {
            $value = trim((string) ($item[$key] ?? ''));
            if ($value === '' || mb_strlen($value, 'UTF-8') > $limit) {
                throw new InvalidArgumentException('Ingredient #' . $position . ': ' . $key . ' is required and must not exceed ' . $limit . ' characters.');
            }
            $clean[$key] = $value;
        }
        foreach (['jumlah_numerator', 'jumlah_denominator'] as $key) {
            $amount = str_replace(',', '.', trim((string) ($item[$key] ?? '')));
            if (!preg_match('/^\d{1,13}(\.\d{1,4})?$/', $amount) || (float) $amount <= 0) {
                throw new InvalidArgumentException('Ingredient #' . $position . ': ' . $key . ' must be a number greater than zero.');
            }
            $clean[$key] = $amount;
        }
        // Susun ulang sesuai urutan format yang ditetapkan
        $result[] = [
            'kode_kfa'           => $clean['kode_kfa'],
            'nama_kfa'           => $clean['nama_kfa'],
            'kode_numerator'     => $clean['kode_numerator'],
            'nama_numerator'     => $clean['nama_numerator'],
            'jumlah_numerator'   => $clean['jumlah_numerator'],
            'kode_denominator'   => $clean['kode_denominator'],
            'nama_denominator'   => $clean['nama_denominator'],
            'jumlah_denominator' => $clean['jumlah_denominator'],
        ];
    }
    return $result;
}

// ---------- Validasi lengkap satu data medication ----------
// Mengembalikan data siap simpan (nilai kosong menjadi NULL). Melempar InvalidArgumentException bila gagal.
function medicationValidateRecord(array $data, int $excludeId = 0, bool $sendSatusehat = false): array
{
    $labels = medicationColumnLabels();
    $limits = medicationColumnLimits();

    // Trim seluruh kolom teks
    foreach ($limits as $field => $limit) {
        $data[$field] = trim((string) ($data[$field] ?? ''));
    }

    // Kolom wajib
    foreach (['medicationLocalCode', 'medicationName', 'medicationCategory', 'medicationFormName'] as $field) {
        if ($data[$field] === '') {
            throw new InvalidArgumentException($labels[$field] . ' is required.');
        }
    }

    // Enum group dan status
    $data['medicationGroup'] = trim((string) ($data['medicationGroup'] ?? ''));
    if (!isset(medicationGroups()[$data['medicationGroup']])) {
        throw new InvalidArgumentException('Group must be Medication or Device.');
    }
    $data['medicationStatus'] = trim((string) ($data['medicationStatus'] ?? ''));
    if (!isset(medicationStatuses()[$data['medicationStatus']])) {
        throw new InvalidArgumentException('Status must be Available, Registered, or Deleted.');
    }

    // Tipe racikan: alkes selalu NC; display dan system mengikuti kode bila kosong
    $types = medicationTypes();
    if ($data['medicationGroup'] === 'Device') {
        $data['medicationTypeCode']    = 'NC';
        $data['medicationTypeDisplay'] = $types['NC'][0];
        $data['medicationTypeSystem']  = medicationTypeSystem();
    }
    // Tipe racikan wajib diisi meskipun kolom database mengizinkan NULL
    $data['medicationTypeCode'] = trim((string) ($data['medicationTypeCode'] ?? ''));
    if (!isset($types[$data['medicationTypeCode']])) {
        throw new InvalidArgumentException('Compound type is required and must be NC, SD, or EP.');
    }
    if ($data['medicationTypeDisplay'] === '') {
        $data['medicationTypeDisplay'] = $types[$data['medicationTypeCode']][0];
    }
    if ($data['medicationTypeSystem'] === '') {
        $data['medicationTypeSystem'] = medicationTypeSystem();
    }

    // System KFA mengikuti kode KFA bila kosong
    if ($data['kfaCode'] !== '' && $data['kfaSystem'] === '') {
        $data['kfaSystem'] = medicationKfaSystem();
    }

    // Panjang karakter
    foreach ($limits as $field => $limit) {
        if (mb_strlen($data[$field], 'UTF-8') > $limit) {
            throw new InvalidArgumentException($labels[$field] . ' must not exceed ' . $limit . ' characters.');
        }
    }

    // Format URL untuk kolom system
    foreach (['kfaSystem', 'medicationFormSystem', 'medicationTypeSystem'] as $field) {
        if ($data[$field] !== '' && !filter_var($data[$field], FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException($labels[$field] . ' must be a valid URL.');
        }
    }

    // Angka desimal(15,2) UNSIGNED
    foreach (['CostPrice', 'ActualStock', 'MinimumStock'] as $field) {
        $data[$field] = medicationParseDecimal($data[$field] ?? '', $labels[$field]);
    }

    // Ingredient hanya untuk obat racikan (SD / EP)
    $isCompound = $data['medicationGroup'] === 'Medication' && in_array($data['medicationTypeCode'], ['SD', 'EP'], true);
    $data['medicationIngredient'] = $isCompound
        ? medicationValidateIngredients($data['medicationIngredient'] ?? null)
        : null;

    // ID Medication diisi manual hanya bila tidak dikirim ke SATUSEHAT
    if ($sendSatusehat) {
        $data['satuSehatCode'] = '';
        $required = ['kfaCode', 'kfaDisplay', 'medicationFormCode', 'medicationFormDisplay', 'medicationFormSystem', 'medicationTypeCode'];
        foreach ($required as $field) {
            if ($data[$field] === '') {
                throw new InvalidArgumentException($labels[$field] . ' is required to send the data to SATUSEHAT.');
            }
        }
    }

    // Duplikat
    foreach (['medicationLocalCode', 'medicationName', 'kfaCode', 'satuSehatCode'] as $field) {
        if (medicationIsDuplicate($field, $data[$field], $excludeId)) {
            throw new InvalidArgumentException($labels[$field] . ' "' . $data[$field] . '" is already registered.');
        }
    }

    // Kosong menjadi NULL untuk kolom opsional
    foreach ($limits as $field => $limit) {
        if ($data[$field] === '') {
            $data[$field] = null;
        }
    }

    return $data;
}

// ---------- Kolom yang ditulis saat insert/update ----------
function medicationWritableColumns(): array
{
    return [
        'satuSehatCode', 'medicationLocalCode', 'medicationName', 'medicationGroup', 'medicationCategory',
        'kfaCode', 'kfaDisplay', 'kfaSystem',
        'medicationFormName', 'medicationFormCode', 'medicationFormDisplay', 'medicationFormSystem',
        'medicationTypeCode', 'medicationTypeDisplay', 'medicationTypeSystem',
        'manufacturerId', 'manufacturerName', 'medicationIngredient',
        'CostPrice', 'ActualStock', 'MinimumStock', 'medicationStatus',
    ];
}

// ---------- Parameter terikat untuk kolom yang ditulis ----------
function medicationWritableParameters(array $data): array
{
    $parameters = [];
    foreach (medicationWritableColumns() as $column) {
        $value = $data[$column] ?? null;
        if ($column === 'medicationIngredient') {
            $value = $value === null ? null : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $parameters[':' . $column] = $value;
    }
    return $parameters;
}

// ---------- Menyimpan data baru, mengembalikan ID ----------
function medicationInsert(array $data, ?int $accountId): int
{
    global $Conn;
    $columns = medicationWritableColumns();
    $now = gmdate('Y-m-d H:i:s');
    $stmt = $Conn->prepare(
        'INSERT INTO medication (' . implode(', ', $columns) . ', createAt, createBy, updateAt, updateBy)
         VALUES (:' . implode(', :', $columns) . ', :createAt, :createBy, :updateAt, :updateBy)'
    );
    $stmt->execute(medicationWritableParameters($data) + [
        ':createAt' => $now,
        ':createBy' => $accountId,
        ':updateAt' => $now,
        ':updateBy' => $accountId,
    ]);
    return (int) $Conn->lastInsertId();
}

// ====================================================================
// INTEGRASI SATUSEHAT (KFA, ORGANIZATION, MEDICATION)
// ====================================================================

// ---------- Konteks kredensial aktif; token tersimpan dipakai ulang sampai hampir kedaluwarsa ----------
function medicationSatusehatContext(): array
{
    global $Conn;
    $credential = $Conn->query(
        'SELECT credentialId, baseUrl, organizationId, token, tokenExpired FROM satusehat WHERE status = 1 LIMIT 1'
    )->fetch(PDO::FETCH_ASSOC);
    if (!$credential) {
        throw new UnexpectedValueException('No active SATUSEHAT credential is configured.');
    }

    $token = trim((string) ($credential['token'] ?? ''));
    $expired = !empty($credential['tokenExpired']) ? strtotime($credential['tokenExpired'] . ' UTC') : 0;
    if ($token === '' || $expired <= time() + 60) {
        $result = generateTokenSatusehat($Conn, (int) $credential['credentialId']);
        if (($result['status'] ?? '') !== 'success') {
            error_log('[Medication SATUSEHAT] Token generation failed: ' . ($result['message'] ?? ''));
            throw new UnexpectedValueException('SATUSEHAT is unavailable. Check its active credentials.');
        }
        $token = (string) $result['token'];
    }

    return [
        'baseUrl'        => rtrim(trim((string) $credential['baseUrl']), '/'),
        'token'          => $token,
        'organizationId' => trim((string) $credential['organizationId']),
    ];
}

// ---------- Request HTTP ke SATUSEHAT, mengembalikan [httpCode, body array] ----------
function medicationSatusehatRequest(string $method, string $path, array $query = [], ?array $body = null): array
{
    $context = medicationSatusehatContext();
    $url = $context['baseUrl'] . $path . ($query ? '?' . http_build_query($query) : '');

    $curl = curl_init();
    $options = [
        CURLOPT_URL            => $url,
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
        error_log('[Medication SATUSEHAT] Request failed: ' . $curlError);
        throw new UnexpectedValueException('Unable to reach SATUSEHAT right now.');
    }
    $decoded = json_decode((string) $response, true);
    return [$httpCode, is_array($decoded) ? $decoded : []];
}

// ---------- Mengirim resource Medication (POST baru atau PUT bila sudah punya ID) ----------
// Mengembalikan ID Medication SATUSEHAT. UnexpectedValueException berisi pesan yang aman ditampilkan.
// $forceInactive dipakai saat hapus permanen agar resource ditandai inactive sebelum data lokal dihapus.
function medicationSendSatusehat(int $medicationId, bool $forceInactive = false): string
{
    global $Conn;

    $record = medicationGetRecord($medicationId);
    if (!$record) {
        throw new UnexpectedValueException('The medication was not found.');
    }
    $context = medicationSatusehatContext();
    if ($context['organizationId'] === '') {
        throw new UnexpectedValueException('The active SATUSEHAT credential has no organization ID.');
    }

    $resource = [
        'resourceType' => 'Medication',
        'meta'         => ['profile' => ['https://fhir.kemkes.go.id/r4/StructureDefinition/Medication']],
        'identifier'   => [[
            'system' => 'http://sys-ids.kemkes.go.id/medication/' . $context['organizationId'],
            'use'    => 'official',
            'value'  => (string) $record['medicationLocalCode'],
        ]],
        'code'         => ['coding' => [[
            'system'  => (string) ($record['kfaSystem'] ?: medicationKfaSystem()),
            'code'    => (string) $record['kfaCode'],
            'display' => (string) $record['kfaDisplay'],
        ]]],
        'status'       => ($forceInactive || $record['medicationStatus'] === 'Deleted') ? 'inactive' : 'active',
        'form'         => ['coding' => [[
            'system'  => (string) $record['medicationFormSystem'],
            'code'    => (string) $record['medicationFormCode'],
            'display' => (string) $record['medicationFormDisplay'],
        ]]],
        'extension'    => [[
            'url'                  => 'https://fhir.kemkes.go.id/r4/StructureDefinition/MedicationType',
            'valueCodeableConcept' => ['coding' => [[
                'system'  => (string) $record['medicationTypeSystem'],
                'code'    => (string) $record['medicationTypeCode'],
                'display' => (string) $record['medicationTypeDisplay'],
            ]]],
        ]],
    ];
    if (!empty($record['manufacturerId'])) {
        $resource['manufacturer'] = ['reference' => 'Organization/' . $record['manufacturerId']];
    }

    // Ingredient beserta kekuatan; system satuan diambil dari tabel referensi numerator/denominator
    $ingredients = medicationDecodeIngredients($record['medicationIngredient'] ?? null);
    if ($ingredients) {
        $numeratorSystem = $Conn->prepare('SELECT medicationNumeratorSystem FROM medication_numerator WHERE medicationNumeratorCode = :code LIMIT 1');
        $denominatorSystem = $Conn->prepare('SELECT medicationDenominatorSystem FROM medication_denominator WHERE medicationDenominatorCode = :code LIMIT 1');
        $resource['ingredient'] = [];
        foreach ($ingredients as $item) {
            $numeratorSystem->execute([':code' => (string) $item['kode_numerator']]);
            $denominatorSystem->execute([':code' => (string) $item['kode_denominator']]);
            $resource['ingredient'][] = [
                'itemCodeableConcept' => ['coding' => [[
                    'system'  => medicationKfaSystem(),
                    'code'    => (string) $item['kode_kfa'],
                    'display' => (string) $item['nama_kfa'],
                ]]],
                'isActive' => true,
                'strength' => [
                    'numerator'   => [
                        'value'  => (float) $item['jumlah_numerator'],
                        'system' => (string) ($numeratorSystem->fetchColumn() ?: 'http://unitsofmeasure.org'),
                        'code'   => (string) $item['kode_numerator'],
                    ],
                    'denominator' => [
                        'value'  => (float) $item['jumlah_denominator'],
                        'system' => (string) ($denominatorSystem->fetchColumn() ?: 'http://terminology.hl7.org/CodeSystem/v3-orderableDrugForm'),
                        'code'   => (string) $item['kode_denominator'],
                    ],
                ],
            ];
        }
    }

    $existingId = trim((string) ($record['satuSehatCode'] ?? ''));
    $path = '/fhir-r4/v1/Medication';
    if ($existingId !== '') {
        $resource['id'] = $existingId;
        $path .= '/' . rawurlencode($existingId);
    }

    [$httpCode, $body] = medicationSatusehatRequest($existingId !== '' ? 'PUT' : 'POST', $path, [], $resource);
    if (($httpCode !== 200 && $httpCode !== 201) || empty($body['id'])) {
        error_log('[Medication SATUSEHAT] HTTP ' . $httpCode . ': ' . substr(json_encode($body), 0, 500));
        $detail = '';
        if (!empty($body['issue'][0])) {
            $issue = $body['issue'][0];
            $detail = (string) ($issue['details']['text'] ?? $issue['diagnostics'] ?? $issue['code'] ?? '');
        }
        throw new UnexpectedValueException('SATUSEHAT rejected the medication (HTTP ' . $httpCode . ')' . ($detail !== '' ? ': ' . mb_substr($detail, 0, 200) : '.'));
    }

    $satusehatId = (string) $body['id'];
    if (mb_strlen($satusehatId, 'UTF-8') > 100) {
        throw new UnexpectedValueException('SATUSEHAT returned an invalid medication ID.');
    }
    $Conn->prepare('UPDATE medication SET satuSehatCode = :code WHERE medicationId = :id')
        ->execute([':code' => $satusehatId, ':id' => $medicationId]);
    return $satusehatId;
}

// ====================================================================
// FRAGMEN TAMPILAN BERSAMA
// ====================================================================

// ---------- Baris informasi umum (detail, hapus, multi satuan, harga jual) ----------
// $withCostPrice menampilkan Harga Pokok setelah Stok Minimum (dipakai pada modal harga jual).
function medicationGeneralRows(array $record, bool $withCostPrice = false): array
{
    $unit = trim((string) ($record['medicationFormName'] ?? ''));
    $stock = static function ($value) use ($unit): string {
        $number = medicationNumber($value);
        return $number === '-' ? '-' : medicationEscape(trim($number . ' ' . $unit));
    };
    $rows = [
        'ID Medication' => medicationEscape($record['satuSehatCode'] ?: '-'),
        'Kode'          => medicationEscape($record['medicationLocalCode'] ?: '-'),
        'Nama/Merek'    => medicationEscape($record['medicationName'] ?: '-'),
        'Group'         => medicationGroupBadge($record['medicationGroup']),
        'Kategori'      => medicationEscape($record['medicationCategory'] ?: '-'),
        'Stok Aktual'   => $stock($record['ActualStock'] ?? null),
        'Stok Minimum'  => $stock($record['MinimumStock'] ?? null),
    ];
    if ($withCostPrice) {
        $rows['Harga Pokok'] = medicationEscape(medicationRupiah($record['CostPrice'] ?? null));
    }
    $rows['Status'] = medicationStatusBadge($record['medicationStatus']);
    return $rows;
}

// ====================================================================
// SATUAN DEFAULT (medication_multi_form dengan conversionFactor = 1)
// ====================================================================

// ---------- Validasi nama satuan default dari form tambah ----------
function medicationValidateDefaultUnit(string $name): string
{
    $name = trim($name);
    if ($name === '') {
        throw new InvalidArgumentException('Unit is required.');
    }
    if (mb_strlen($name, 'UTF-8') > 100) {
        throw new InvalidArgumentException('Unit must not exceed 100 characters.');
    }
    return $name;
}

// ---------- Simpan satuan default; kode/display/system diambil dari referensi bila namanya terdaftar ----------
// Satuan yang tidak terdaftar pada medication_form_reference (mis. Strip, Dus, Box) disimpan tanpa kode SATUSEHAT.
function medicationInsertDefaultUnit(int $medicationId, string $name): void
{
    global $Conn;
    $reference = $Conn->prepare(
        'SELECT medicationFormCode, medicationFormDisplay, medicationFormSystem
         FROM medication_form_reference WHERE medicationFormName = :name LIMIT 1'
    );
    $reference->execute([':name' => $name]);
    $form = $reference->fetch(PDO::FETCH_ASSOC) ?: [];

    $text = static function ($value, int $limit): ?string {
        $value = trim((string) ($value ?? ''));
        return ($value === '' || mb_strlen($value, 'UTF-8') > $limit) ? null : $value;
    };
    $Conn->prepare(
        'INSERT INTO medication_multi_form (medicationId, medicationFormName, medicationFormCode, medicationFormDisplay, medicationFormSystem, conversionFactor)
         VALUES (:medicationId, :name, :code, :display, :system, 1)'
    )->execute([
        ':medicationId' => $medicationId,
        ':name'         => $name,
        ':code'         => $text($form['medicationFormCode'] ?? null, 50),
        ':display'      => $text($form['medicationFormDisplay'] ?? null, 255),
        ':system'       => $text($form['medicationFormSystem'] ?? null, 255),
    ]);
}

// ---------- Menampilkan baris label/nilai (nilai sudah aman HTML) ----------
function medicationRenderRows(array $rows): void
{
    foreach ($rows as $label => $value) {
        echo '<div class="row mb-2">'
            . '<div class="col-sm-4 text-muted">' . medicationEscape($label) . '</div>'
            . '<div class="col-sm-8 text-break">' . $value . '</div>'
            . '</div>';
    }
}

// ---------- Judul segmen detail ----------
function medicationRenderSection(string $title): void
{
    echo '<h6 class="fw-semibold mt-3 mb-2 pb-1 border-bottom">' . medicationEscape($title) . '</h6>';
}
