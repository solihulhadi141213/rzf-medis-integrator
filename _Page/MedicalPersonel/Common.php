<?php
/**
 * Common.php
 * Bootstrap dan helper bersama untuk fitur Tenaga Medis.
 */

if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

function medicalPersonelCategories(): array
{
    return [
        'Dokter Umum',
        'Dokter Spesialis',
        'Perawat',
        'Bidan',
        'Rekam Medis',
        'Administrasi',
        'Apoteker',
        'Analis Laboratorium',
        'Radiografer',
        'Terapis',
        'Gizi',
        'Penata Anestesi',
        'Elektromedis',
        'Sanitarian',
        'Epidemiolog',
    ];
}

function medicalPersonelColumnLimits(): array
{
    return [
        'medicalPersonelCode' => 20,
        'id_practitioner' => 50,
        'medicalPersonelCategory' => 50,
        'nik' => 16,
        'name' => 255,
        'gender' => 6,
        'email' => 255,
        'phone' => 20,
        'citizenshipStatus' => 3,
        'postalCode' => 5,
        'address' => 65535,
    ];
}

function medicalPersonelEscape($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function medicalPersonelHasAccess(string $feature): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int)$SessionIdAkses, $feature);
}

function medicalPersonelJson(array $payload, int $httpCode = 200): void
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

function medicalPersonelRequireCsrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    $submitted = is_string($submitted) ? $submitted : '';
    $expected = (string)($_SESSION['csrf_medical_personel'] ?? '');
    if ($submitted === '' || $expected === '' || !hash_equals($expected, $submitted)) {
        medicalPersonelJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.'], 403);
    }
}

function medicalPersonelCsrfToken(): string
{
    if (empty($_SESSION['csrf_medical_personel'])) {
        $_SESSION['csrf_medical_personel'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['csrf_medical_personel'];
}

function medicalPersonelInput(string $key): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        throw new InvalidArgumentException('Invalid form input.');
    }
    return trim($value);
}

function medicalPersonelOptionalInput(string $key): ?string
{
    $value = medicalPersonelInput($key);
    return $value === '' ? null : $value;
}

function medicalPersonelOptionalId(string $key): ?int
{
    $value = medicalPersonelInput($key);
    if ($value === '') {
        return null;
    }

    $id = filter_var($value, FILTER_VALIDATE_INT);
    if ($id === false || $id < 1) {
        throw new InvalidArgumentException('Invalid region selection.');
    }
    return (int)$id;
}

function medicalPersonelReadFormData(): array
{
    return [
        'medicalPersonelCode' => medicalPersonelInput('medicalPersonelCode'),
        'id_practitioner' => medicalPersonelOptionalInput('id_practitioner'),
        'medicalPersonelCategory' => medicalPersonelInput('medicalPersonelCategory'),
        'nik' => medicalPersonelOptionalInput('nik'),
        'name' => medicalPersonelInput('name'),
        'gender' => medicalPersonelInput('gender'),
        'email' => medicalPersonelOptionalInput('email'),
        'phone' => medicalPersonelOptionalInput('phone'),
        'citizenshipStatus' => medicalPersonelInput('citizenshipStatus'),
        'provinceId' => medicalPersonelOptionalId('provinceId'),
        'cityId' => medicalPersonelOptionalId('cityId'),
        'districtId' => medicalPersonelOptionalId('districtId'),
        'villageId' => medicalPersonelOptionalId('villageId'),
        'postalCode' => medicalPersonelOptionalInput('postalCode'),
        'address' => medicalPersonelOptionalInput('address'),
    ];
}

function medicalPersonelGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare(
        'SELECT mp.*,
                rp.name AS provinceName,
                rc.name AS cityName,
                rd.name AS districtName,
                rv.name AS villageName,
                ca.name AS createdName,
                ua.name AS updatedName
         FROM medical_personel AS mp
         LEFT JOIN region_province AS rp ON rp.provinceId = mp.provinceId
         LEFT JOIN region_city AS rc ON rc.cityId = mp.cityId
         LEFT JOIN region_district AS rd ON rd.districtId = mp.districtId
         LEFT JOIN region_village AS rv ON rv.villageId = mp.villageId
         LEFT JOIN account AS ca ON ca.accountId = mp.createdBy
         LEFT JOIN account AS ua ON ua.accountId = mp.updatedBy
         WHERE mp.medicalPersonelId = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $record = $stmt->fetch(PDO::FETCH_ASSOC);
    return $record ?: null;
}

function medicalPersonelValidateRecord(array $data): ?string
{
    foreach (['medicalPersonelCode', 'medicalPersonelCategory', 'name', 'gender', 'citizenshipStatus'] as $field) {
        if (trim((string)($data[$field] ?? '')) === '') {
            return 'Medical personel code, category, name, gender, and citizenship status are required.';
        }
    }

    if (!in_array($data['medicalPersonelCategory'], medicalPersonelCategories(), true)) {
        return 'The selected medical personel category is invalid.';
    }
    if (!in_array($data['gender'], ['Male', 'Female'], true)) {
        return 'The selected gender is invalid.';
    }
    if (!in_array($data['citizenshipStatus'], ['WNI', 'WNA'], true)) {
        return 'The selected citizenship status is invalid.';
    }

    $nik = (string)($data['nik'] ?? '');
    if ($nik !== '' && !preg_match('/^[0-9]{16}$/', $nik)) {
        return 'NIK must contain exactly 16 digits.';
    }
    $email = (string)($data['email'] ?? '');
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return 'The email address is invalid.';
    }
    $phone = (string)($data['phone'] ?? '');
    if ($phone !== '' && !preg_match('/^[0-9]+$/', $phone)) {
        return 'Phone number may contain digits only.';
    }
    $postalCode = (string)($data['postalCode'] ?? '');
    if ($postalCode !== '' && !preg_match('/^[0-9]+$/', $postalCode)) {
        return 'Postal code may contain digits only.';
    }

    foreach (medicalPersonelColumnLimits() as $field => $limit) {
        $value = (string)($data[$field] ?? '');
        $length = $field === 'address' ? strlen($value) : mb_strlen($value, 'UTF-8');
        if ($length > $limit) {
            $unit = $field === 'address' ? 'bytes' : 'characters';
            return 'The ' . $field . ' field exceeds its maximum length of ' . $limit . ' ' . $unit . '.';
        }
    }
    return null;
}

function medicalPersonelValidateRegions(array $data): bool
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

    if ($provinceId !== null) {
        $stmt = $Conn->prepare('SELECT 1 FROM region_province WHERE provinceId = :id LIMIT 1');
        $stmt->execute([':id' => $provinceId]);
        if (!$stmt->fetchColumn()) {
            return false;
        }
    }
    if ($cityId !== null) {
        $stmt = $Conn->prepare('SELECT 1 FROM region_city WHERE cityId = :id AND provinceId = :parent LIMIT 1');
        $stmt->execute([':id' => $cityId, ':parent' => $provinceId]);
        if (!$stmt->fetchColumn()) {
            return false;
        }
    }
    if ($districtId !== null) {
        $stmt = $Conn->prepare('SELECT 1 FROM region_district WHERE districtId = :id AND cityId = :parent LIMIT 1');
        $stmt->execute([':id' => $districtId, ':parent' => $cityId]);
        if (!$stmt->fetchColumn()) {
            return false;
        }
    }
    if ($villageId !== null) {
        $stmt = $Conn->prepare('SELECT 1 FROM region_village WHERE villageId = :id AND districtId = :parent LIMIT 1');
        $stmt->execute([':id' => $villageId, ':parent' => $districtId]);
        if (!$stmt->fetchColumn()) {
            return false;
        }
    }
    return true;
}

function medicalPersonelListRegions(string $level, ?int $parentId = null): array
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

function medicalPersonelCheckDuplicates(array $data, int $excludeId = 0): ?string
{
    global $Conn;
    $messages = [
        'medicalPersonelCode' => 'Medical personel code is already in use.',
        'id_practitioner' => 'Practitioner ID is already in use.',
        'nik' => 'NIK is already in use.',
        'email' => 'Email address is already in use.',
        'phone' => 'Phone number is already in use.',
    ];

    foreach ($messages as $field => $message) {
        $value = trim((string)($data[$field] ?? ''));
        if ($value === '') {
            continue;
        }
        $sql = 'SELECT 1 FROM medical_personel WHERE `' . $field . '` = :value';
        $parameters = [':value' => $value];
        if ($excludeId > 0) {
            $sql .= ' AND medicalPersonelId <> :id';
            $parameters[':id'] = $excludeId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $Conn->prepare($sql);
        $stmt->execute($parameters);
        if ($stmt->fetchColumn()) {
            return $message;
        }
    }
    return null;
}

function medicalPersonelFormatDateTime($value): string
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
    return $date ? $date->setTimezone($timezone)->format('d/m/Y H:i T') : '-';
}

function medicalPersonelStorePhoto(?array $upload): ?string
{
    if ($upload === null || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string)($upload['tmp_name'] ?? ''))) {
        throw new InvalidArgumentException('The photo upload failed.');
    }

    $temporaryPath = (string)$upload['tmp_name'];
    $size = filesize($temporaryPath);
    if ($size === false || $size < 1 || $size > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('The photo must be no larger than 5 MB.');
    }

    $extension = strtolower(pathinfo((string)($upload['name'] ?? ''), PATHINFO_EXTENSION));
    $allowedMime = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
        'svg' => ['image/svg+xml', 'application/xml', 'text/xml'],
    ];
    if (!isset($allowedMime[$extension])) {
        throw new InvalidArgumentException('Allowed photo formats are JPG, PNG, GIF, SVG, and WEBP.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    if (!is_string($mime) || !in_array($mime, $allowedMime[$extension], true)) {
        throw new InvalidArgumentException('The photo content does not match its file extension.');
    }

    $contents = file_get_contents($temporaryPath);
    if ($contents === false) {
        throw new RuntimeException('Unable to read the uploaded photo.');
    }
    if ($extension === 'svg') {
        $contents = medicalPersonelSanitizeSvg($contents);
    }

    $directory = __DIR__ . '/../../Storage/Img/MedicalPersonel';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Unable to create the medical personel photo directory.');
    }

    $filename = bin2hex(random_bytes(8)) . '.' . ($extension === 'jpeg' ? 'jpg' : $extension);
    $destination = $directory . DIRECTORY_SEPARATOR . $filename;
    $saved = $extension === 'svg'
        ? file_put_contents($destination, $contents, LOCK_EX) !== false
        : move_uploaded_file($temporaryPath, $destination);
    if (!$saved) {
        throw new RuntimeException('Unable to save the uploaded photo.');
    }
    return $filename;
}

function medicalPersonelSanitizeSvg(string $contents): string
{
    if (stripos($contents, '<!DOCTYPE') !== false || stripos($contents, '<!ENTITY') !== false) {
        throw new InvalidArgumentException('SVG files with document declarations are not allowed.');
    }

    $document = new DOMDocument();
    $document->resolveExternals = false;
    $document->substituteEntities = false;
    if (!@$document->loadXML($contents, LIBXML_NONET | LIBXML_NOBLANKS) || !$document->documentElement) {
        throw new InvalidArgumentException('The uploaded SVG is not valid XML.');
    }

    $allowedElements = ['svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'defs', 'linearGradient', 'radialGradient', 'stop', 'title', 'desc', 'clipPath', 'mask'];
    $allowedAttributes = ['xmlns', 'width', 'height', 'viewBox', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'd', 'points', 'fill', 'fill-rule', 'fill-opacity', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-opacity', 'opacity', 'transform', 'offset', 'stop-color', 'stop-opacity', 'gradientUnits', 'gradientTransform', 'clip-rule', 'clip-path', 'mask', 'preserveAspectRatio'];
    if (strtolower($document->documentElement->localName) !== 'svg') {
        throw new InvalidArgumentException('The uploaded vector photo must have an SVG root element.');
    }

    $sanitizeNode = static function (DOMNode $node) use (&$sanitizeNode, $allowedElements, $allowedAttributes): void {
        for ($child = $node->firstChild; $child !== null;) {
            $next = $child->nextSibling;
            if ($child instanceof DOMElement) {
                if (!in_array($child->localName, $allowedElements, true)) {
                    $node->removeChild($child);
                } else {
                    for ($index = $child->attributes->length - 1; $index >= 0; $index--) {
                        $attribute = $child->attributes->item($index);
                        $name = $attribute->localName;
                        $value = trim($attribute->value);
                        $isSvgNamespace = $name === 'xmlns' && $value === 'http://www.w3.org/2000/svg';
                        if (!in_array($name, $allowedAttributes, true)
                            || (!$isSvgNamespace && preg_match('/(?:javascript:|data:|https?:|url\((?!\s*#))/i', $value))) {
                            $child->removeAttributeNode($attribute);
                        }
                    }
                    $sanitizeNode($child);
                }
            } elseif (!($child instanceof DOMText)) {
                $node->removeChild($child);
            }
            $child = $next;
        }
    };
    $sanitizeNode($document->documentElement);

    $sanitized = $document->saveXML($document->documentElement);
    if ($sanitized === false || $sanitized === '') {
        throw new RuntimeException('Unable to sanitize the uploaded SVG.');
    }
    return $sanitized;
}

function medicalPersonelPhotoPath(?string $filename): ?string
{
    if ($filename === null || !preg_match('/^[A-Za-z0-9._-]{1,50}$/', $filename)) {
        return null;
    }
    return __DIR__ . '/../../Storage/Img/MedicalPersonel/' . $filename;
}

function medicalPersonelRemovePhoto(?string $filename): void
{
    $path = medicalPersonelPhotoPath($filename);
    if ($path !== null && is_file($path) && !unlink($path)) {
        error_log('[MedicalPersonel photo] Unable to delete an obsolete photo.');
    }
}
