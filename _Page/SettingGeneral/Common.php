<?php
// Menyiapkan koneksi, sesi, otorisasi, dan helper bersama Pengaturan Umum.
if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

class SettingGeneralValidationException extends RuntimeException
{
}

function settingGeneralEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function settingGeneralHasAccess(): bool
{
    global $Conn, $SessionIdAkses;
    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, 'Pengaturan Umum');
}

function settingGeneralJson(array $payload): void
{
    if (ob_get_level() > 0) {
        ob_clean();
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function settingGeneralRequireAccess(): void
{
    if (!settingGeneralHasAccess()) {
        settingGeneralJson(['status' => 'error', 'message' => 'Access denied.']);
    }
}

function settingGeneralRequireCsrf(): void
{
    $tokenValue = $_POST['csrf_token'] ?? '';
    $token = is_string($tokenValue) ? $tokenValue : '';
    $sessionToken = (string) ($_SESSION['csrf_setting_general'] ?? '');
    if ($token === '' || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        settingGeneralJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.']);
    }
}

function settingGeneralGetRecord(int $id): ?array
{
    global $Conn;
    $stmt = $Conn->prepare('SELECT * FROM setting WHERE id_setting = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function settingGeneralUploadLogo(string $field): ?string
{
    if (!isset($_FILES[$field])) {
        return null;
    }

    $file = $_FILES[$field];
    if (!is_array($file) || !is_int($file['error'] ?? null)) {
        throw new SettingGeneralValidationException('The logo upload data is invalid.');
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK
        || !is_string($file['tmp_name'] ?? null)
        || !is_string($file['name'] ?? null)
        || !is_uploaded_file($file['tmp_name'])) {
        throw new SettingGeneralValidationException('The logo upload could not be received.');
    }
    if ((int) ($file['size'] ?? 0) < 1 || (int) $file['size'] > 2 * 1024 * 1024) {
        throw new SettingGeneralValidationException('Each logo file must be smaller than or equal to 2 MB.');
    }

    $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowedMime = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'gif'  => ['image/gif'],
        'bmp'  => ['image/bmp', 'image/x-ms-bmp', 'image/x-windows-bmp'],
        'webp' => ['image/webp'],
        'svg'  => ['image/svg+xml', 'application/xml', 'text/xml'],
    ];
    if (!isset($allowedMime[$extension])) {
        throw new SettingGeneralValidationException('Allowed logo formats are JPG, PNG, GIF, BMP, WEBP, and SVG.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowedMime[$extension], true)) {
        throw new SettingGeneralValidationException('The logo file content does not match its extension.');
    }

    $contents = file_get_contents($file['tmp_name']);
    if ($contents === false) {
        throw new SettingGeneralValidationException('The logo file could not be read.');
    }
    if ($extension === 'svg') {
        $contents = settingGeneralSanitizeSvg($contents);
    }

    $directory = __DIR__ . '/../../Storage/Img/logo';
    if (!is_dir($directory) || !is_writable($directory)) {
        throw new SettingGeneralValidationException('The logo storage directory is unavailable.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    $destination = $directory . DIRECTORY_SEPARATOR . $filename;
    $saved = $extension === 'svg'
        ? file_put_contents($destination, $contents, LOCK_EX) !== false
        : move_uploaded_file($file['tmp_name'], $destination);

    if (!$saved) {
        throw new SettingGeneralValidationException('The logo file could not be stored.');
    }

    return $filename;
}

function settingGeneralSanitizeSvg(string $contents): string
{
    if (stripos($contents, '<!DOCTYPE') !== false || stripos($contents, '<!ENTITY') !== false) {
        throw new SettingGeneralValidationException('SVG files with document declarations are not allowed.');
    }

    $document = new DOMDocument();
    $document->resolveExternals = false;
    $document->substituteEntities = false;
    if (!@$document->loadXML($contents, LIBXML_NONET | LIBXML_NOBLANKS) || !$document->documentElement) {
        throw new SettingGeneralValidationException('The SVG logo is not valid XML.');
    }

    $allowedElements = ['svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'defs', 'linearGradient', 'radialGradient', 'stop', 'title', 'desc', 'clipPath', 'mask'];
    $allowedAttributes = ['xmlns', 'width', 'height', 'viewBox', 'x', 'y', 'x1', 'y1', 'x2', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'd', 'points', 'fill', 'fill-rule', 'fill-opacity', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'stroke-opacity', 'opacity', 'transform', 'offset', 'stop-color', 'stop-opacity', 'gradientUnits', 'gradientTransform', 'clip-rule', 'clip-path', 'mask', 'preserveAspectRatio'];
    if (strtolower($document->documentElement->localName) !== 'svg') {
        throw new SettingGeneralValidationException('The uploaded vector logo must have an SVG root element.');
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
                            || (!$isSvgNamespace && preg_match('/(?:javascript:|data:|https?:|url\((?!\s*#)/i', $value))) {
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
        throw new SettingGeneralValidationException('The SVG logo could not be sanitized.');
    }
    return $sanitized;
}

function settingGeneralRemoveLogo(?string $filename): void
{
    if ($filename === null || $filename === '' || in_array($filename, ['Default.png', 'Default-Landscape.png'], true)) {
        return;
    }

    $safeFilename = basename($filename);
    if ($safeFilename !== $filename || !preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|gif|bmp|webp|svg)$/', $safeFilename)) {
        return;
    }

    $path = __DIR__ . '/../../Storage/Img/logo/' . $safeFilename;
    if (is_file($path)) {
        unlink($path);
    }
}

function settingGeneralCleanupIfUnused(?string $filename): void
{
    global $Conn;
    if ($filename === null || $filename === '') {
        return;
    }

    $stmt = $Conn->prepare(
        'SELECT COUNT(*) FROM setting
         WHERE logo_horizontal = :horizontal OR logo_square = :square'
    );
    $stmt->execute([':horizontal' => $filename, ':square' => $filename]);
    if ((int) $stmt->fetchColumn() === 0) {
        settingGeneralRemoveLogo($filename);
    }
}
?>
