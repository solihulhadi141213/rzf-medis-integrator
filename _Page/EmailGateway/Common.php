<?php
// Shared bootstrap and helpers for the email gateway feature.
if (ob_get_level() === 0) {
    ob_start();
}

require_once __DIR__ . '/../../_Config/Connection.php';
require_once __DIR__ . '/../../_Config/Session.php';
require_once __DIR__ . '/../../_Config/Helper.php';

class EmailGatewayValidationException extends RuntimeException
{
}

function emailGatewayEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function emailGatewayHasAccess(): bool
{
    global $Conn, $SessionIdAkses;

    return !empty($SessionIdAkses)
        && GetStatusAccess($Conn, (int) $SessionIdAkses, 'Email Gateway');
}

function emailGatewayJson(array $payload): void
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

function emailGatewayRequireAccess(): void
{
    if (!emailGatewayHasAccess()) {
        emailGatewayJson(['status' => 'error', 'message' => 'Access denied.']);
    }
}

function emailGatewayCsrfToken(): string
{
    if (empty($_SESSION['csrf_email_gateway'])) {
        $_SESSION['csrf_email_gateway'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_email_gateway'];
}

function emailGatewayCsrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . emailGatewayEscape(emailGatewayCsrfToken()) . '">';
}

function emailGatewayRequireCsrf(): void
{
    $tokenValue = $_POST['csrf_token'] ?? '';
    $token = is_string($tokenValue) ? $tokenValue : '';
    $sessionToken = (string) ($_SESSION['csrf_email_gateway'] ?? '');

    if ($token === '' || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        emailGatewayJson(['status' => 'error', 'message' => 'The request token is invalid. Reload the page and try again.']);
    }
}

function emailGatewayInput(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

function emailGatewayGetRecord(int $id): ?array
{
    global $Conn;

    $stmt = $Conn->prepare(
        'SELECT id_setting_email_gateway, email_gateway, url_provider, port_gateway, nama_pengirim, url_service, status
         FROM setting_email_gateway
         WHERE id_setting_email_gateway = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

// Internal helper: selalu menyertakan password. Hanya dipakai untuk proses simpan dan pengiriman.
function emailGatewayGetRecordWithPassword(int $id): ?array
{
    global $Conn;

    $stmt = $Conn->prepare('SELECT * FROM setting_email_gateway WHERE id_setting_email_gateway = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

function emailGatewayParseForm(): array
{
    $idValue = $_POST['id_setting_email_gateway'] ?? '';
    $id = is_string($idValue) ? filter_var($idValue, FILTER_VALIDATE_INT) : false;
    if ($id === false || $id < 1) {
        $id = null;
    }

    return [
        'id' => $id,
        'email_gateway' => emailGatewayInput('email_gateway'),
        'password_gateway' => (string) ($_POST['password_gateway'] ?? ''),
        'url_provider' => emailGatewayInput('url_provider'),
        'port_gateway' => emailGatewayInput('port_gateway'),
        'nama_pengirim' => emailGatewayInput('nama_pengirim'),
        'url_service' => emailGatewayInput('url_service'),
        'status' => (string) ($_POST['status'] ?? '0') === '1' ? 1 : 0,
    ];
}

function emailGatewayValidateForm(array $data, bool $isEdit): ?string
{
    if ($isEdit && $data['id'] === null) {
        return 'The email gateway ID is invalid.';
    }

    if (!filter_var($data['email_gateway'], FILTER_VALIDATE_EMAIL)) {
        return 'The email gateway address is invalid.';
    }
    if (mb_strlen($data['email_gateway'], 'UTF-8') > 255) {
        return 'The email gateway address exceeds the maximum length.';
    }

    if ($data['password_gateway'] === '' && !$isEdit) {
        return 'The gateway password is required.';
    }
    if (mb_strlen($data['password_gateway'], 'UTF-8') > 255) {
        return 'The gateway password exceeds the maximum length.';
    }

    if ($data['url_provider'] === '' || mb_strlen($data['url_provider'], 'UTF-8') > 2048) {
        return 'The provider host is required and must not exceed 2048 characters.';
    }

    if (!filter_var($data['url_service'], FILTER_VALIDATE_URL)) {
        return 'The service URL is invalid.';
    }
    if (!in_array(strtolower((string) parse_url($data['url_service'], PHP_URL_SCHEME)), ['http', 'https'], true)) {
        return 'The service URL must use HTTP or HTTPS.';
    }

    $port = filter_var($data['port_gateway'], FILTER_VALIDATE_INT);
    if ($port === false || $port < 1 || $port > 65535) {
        return 'The port must be between 1 and 65535.';
    }

    if ($data['nama_pengirim'] === '') {
        return 'The sender name is required.';
    }
    if (mb_strlen($data['nama_pengirim'], 'UTF-8') > 2555) {
        return 'The sender name exceeds the maximum length.';
    }

    if ($data['status'] !== 0 && $data['status'] !== 1) {
        return 'The status is invalid.';
    }

    return null;
}

function emailGatewayPersist(array $data): array
{
    global $Conn;

    $isEdit = $data['id'] !== null;
    $old = $isEdit ? emailGatewayGetRecordWithPassword((int) $data['id']) : null;

    if ($isEdit && !$old) {
        return ['status' => 'error', 'message' => 'The email gateway was not found.'];
    }

    $password = $data['password_gateway'];
    if ($isEdit && $password === '') {
        $password = $old['password_gateway'];
    }

    try {
        $Conn->beginTransaction();

        // Kunci baris agar perubahan status berjalan berurutan.
        $lockStmt = $Conn->prepare('SELECT id_setting_email_gateway FROM setting_email_gateway ORDER BY id_setting_email_gateway FOR UPDATE');
        $lockStmt->execute();
        $lockStmt->fetchAll(PDO::FETCH_COLUMN);

        if ($data['status'] === 1) {
            $deactivateStmt = $Conn->prepare('UPDATE setting_email_gateway SET status = 0');
            $deactivateStmt->execute();
        }

        if ($isEdit) {
            $stmt = $Conn->prepare(
                'UPDATE setting_email_gateway
                 SET email_gateway = :email,
                     password_gateway = :password,
                     url_provider = :url_provider,
                     port_gateway = :port,
                     nama_pengirim = :nama_pengirim,
                     url_service = :url_service,
                     status = :status
                 WHERE id_setting_email_gateway = :id'
            );
            $stmt->bindValue(':id', (int) $data['id'], PDO::PARAM_INT);
        } else {
            $stmt = $Conn->prepare(
                'INSERT INTO setting_email_gateway
                    (email_gateway, password_gateway, url_provider, port_gateway, nama_pengirim, url_service, status)
                 VALUES
                    (:email, :password, :url_provider, :port, :nama_pengirim, :url_service, :status)'
            );
        }

        $stmt->bindValue(':email', $data['email_gateway'], PDO::PARAM_STR);
        $stmt->bindValue(':password', $password, PDO::PARAM_STR);
        $stmt->bindValue(':url_provider', $data['url_provider'], PDO::PARAM_STR);
        $stmt->bindValue(':port', (int) $data['port_gateway'], PDO::PARAM_INT);
        $stmt->bindValue(':nama_pengirim', $data['nama_pengirim'], PDO::PARAM_STR);
        $stmt->bindValue(':url_service', $data['url_service'], PDO::PARAM_STR);
        $stmt->bindValue(':status', $data['status'], PDO::PARAM_INT);
        $stmt->execute();

        $Conn->commit();

        return [
            'status' => 'success',
            'message' => $isEdit ? 'The email gateway was updated successfully.' : 'The email gateway was created successfully.',
        ];
    } catch (Throwable $exception) {
        if ($Conn->inTransaction()) {
            $Conn->rollBack();
        }
        error_log('[Email gateway save] ' . $exception->getMessage());

        return ['status' => 'error', 'message' => 'The email gateway could not be saved.'];
    }
}

function emailGatewayDelete(int $id): array
{
    global $Conn;

    try {
        $stmt = $Conn->prepare('DELETE FROM setting_email_gateway WHERE id_setting_email_gateway = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() !== 1) {
            return ['status' => 'error', 'message' => 'The email gateway was not found.'];
        }

        return ['status' => 'success', 'message' => 'The email gateway was deleted successfully.'];
    } catch (Throwable $exception) {
        error_log('[Email gateway delete] ' . $exception->getMessage());

        return ['status' => 'error', 'message' => 'The email gateway could not be deleted.'];
    }
}

/**
 * Mengirim email melalui provider gateway menggunakan cURL.
 * Return array berisi success dan message; sensitif data tidak dikembalikan.
 */
function emailGatewaySendMail(array $gateway, string $subject, string $emailTo, string $nameTo, string $message): array
{
    $url = rtrim((string) $gateway['url_service'], '/') . '/index.php';
    $payload = [
        'subjek' => $subject,
        'email_asal' => $gateway['email_gateway'],
        'password_email_asal' => $gateway['password_gateway'],
        'url_provider' => $gateway['url_provider'],
        'nama_pengirim' => $gateway['nama_pengirim'],
        'email_tujuan' => $emailTo,
        'nama_tujuan' => $nameTo,
        'pesan' => $message,
        'port' => (string) $gateway['port_gateway'],
    ];

    $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
    if ($body === false) {
        return ['success' => false, 'message' => 'The email payload could not be encoded.'];
    }

    $ch = curl_init($url);
    if ($ch === false) {
        return ['success' => false, 'message' => 'The email request could not be initialized.'];
    }

    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_HTTPHEADER => [
            'Content-Type: Application/json',
            'Accept: Application/json',
        ],
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
    ]);

    $response = curl_exec($ch);
    if ($response === false) {
        $error = curl_error($ch);

        return ['success' => false, 'message' => 'The email could not be sent: ' . $error];
    }

    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

    $decoded = json_decode((string) $response, true);
    $providerMessage = is_array($decoded) && isset($decoded['message']) ? (string) $decoded['message'] : '';

    if ($status >= 200 && $status < 300) {
        return [
            'success' => true,
            'message' => $providerMessage !== '' ? $providerMessage : 'Email sent successfully.',
        ];
    }

    $detail = $providerMessage !== '' ? $providerMessage : substr((string) $response, 0, 300);

    return [
        'success' => false,
        'message' => 'The email could not be sent (HTTP ' . $status . '): ' . $detail,
    ];
}
