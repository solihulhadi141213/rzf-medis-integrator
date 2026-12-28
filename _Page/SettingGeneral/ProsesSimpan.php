<?php
// Memvalidasi, menyimpan, dan mengaktifkan satu data pengaturan bila diminta.
require_once __DIR__ . '/Common.php';
settingGeneralRequireAccess();
settingGeneralRequireCsrf();

$readText = static function (string $key): string {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
};

$idValue = $readText('id_setting');
$id = $idValue === '' ? null : filter_var($idValue, FILTER_VALIDATE_INT);
$settingName = $readText('setting_name');
$baseUrl = $readText('base_url');
$hospitalName = $readText('hospital_name');
$hospitalAddress = $readText('hospital_address');
$hospitalContact = $readText('hospital_contact');
$hospitalEmail = $readText('hospital_email');
$hospitalCode = $readText('hospital_code');
$hospitalManager = $readText('hospital_manager');
$statusValue = $readText('status');
$removeSquare = $readText('remove_logo_square') === '1';
$removeHorizontal = $readText('remove_logo_horizontal') === '1';
$allowedEnvironments = ['Development', 'Staging', 'Production'];

// Validasi format dan batas kolom mengikuti DB/schema.sql.
if (($idValue !== '' && (!$id || $id < 1))
    || !in_array($settingName, $allowedEnvironments, true)
    || !in_array($statusValue, ['0', '1'], true)
    || $baseUrl === ''
    || filter_var($baseUrl, FILTER_VALIDATE_URL) === false
    || !in_array(strtolower((string) parse_url($baseUrl, PHP_URL_SCHEME)), ['http', 'https'], true)
    || $hospitalName === ''
    || $hospitalAddress === ''
    || $hospitalContact === ''
    || $hospitalEmail === ''
    || filter_var($hospitalEmail, FILTER_VALIDATE_EMAIL) === false) {
    settingGeneralJson(['status' => 'error', 'message' => 'Required fields or their formats are invalid.']);
}

$lengthLimits = [
    'setting_name' => [$settingName, 20],
    'base_url' => [$baseUrl, 255],
    'hospital_name' => [$hospitalName, 255],
    'hospital_address' => [$hospitalAddress, 255],
    'hospital_contact' => [$hospitalContact, 255],
    'hospital_email' => [$hospitalEmail, 255],
    'hospital_code' => [$hospitalCode, 255],
    'hospital_manager' => [$hospitalManager, 255],
];
foreach ($lengthLimits as [$value, $maximum]) {
    if (mb_strlen($value, 'UTF-8') > $maximum) {
        settingGeneralJson(['status' => 'error', 'message' => 'One or more fields exceed the maximum allowed length.']);
    }
}

// Pastikan target edit tersedia sebelum file baru disimpan.
$oldRecord = null;
if ($id !== null) {
    $oldRecord = settingGeneralGetRecord((int) $id);
    if (!$oldRecord) {
        settingGeneralJson(['status' => 'error', 'message' => 'The setting was not found.']);
    }
}

$newSquare = null;
$newHorizontal = null;
try {
    $newSquare = settingGeneralUploadLogo('logo_square');
    $newHorizontal = settingGeneralUploadLogo('logo_horizontal');
} catch (SettingGeneralValidationException $exception) {
    settingGeneralRemoveLogo($newSquare);
    settingGeneralRemoveLogo($newHorizontal);
    settingGeneralJson(['status' => 'error', 'message' => $exception->getMessage()]);
} catch (Throwable $exception) {
    error_log('[General setting logo upload] ' . $exception->getMessage());
    settingGeneralRemoveLogo($newSquare);
    settingGeneralRemoveLogo($newHorizontal);
    settingGeneralJson(['status' => 'error', 'message' => 'The logo files could not be processed.']);
}

$square = $newSquare
    ?? ($removeSquare ? null : ($oldRecord['logo_square'] ?? null));
$horizontal = $newHorizontal
    ?? ($removeHorizontal ? null : ($oldRecord['logo_horizontal'] ?? null));
$oldSquare = $oldRecord['logo_square'] ?? null;
$oldHorizontal = $oldRecord['logo_horizontal'] ?? null;

try {
    $Conn->beginTransaction();

    // Kunci daftar setting agar perubahan status aktif berjalan berurutan.
    $lockStmt = $Conn->prepare('SELECT id_setting FROM setting ORDER BY id_setting FOR UPDATE');
    $lockStmt->execute();
    $lockStmt->fetchAll(PDO::FETCH_COLUMN);

    if ($id !== null && !settingGeneralGetRecord((int) $id)) {
        throw new SettingGeneralValidationException('The setting was not found.');
    }

    if ($statusValue === '1') {
        $deactivateStmt = $Conn->prepare('UPDATE setting SET status = 0 WHERE status = 1');
        $deactivateStmt->execute();
    }

    if ($id === null) {
        $stmt = $Conn->prepare(
            'INSERT INTO setting
                (setting_name, base_url, hospital_name, hospital_address, hospital_contact, hospital_email, hospital_code, hospital_manager, logo_horizontal, logo_square, status)
             VALUES
                (:setting_name, :base_url, :hospital_name, :hospital_address, :hospital_contact, :hospital_email, :hospital_code, :hospital_manager, :logo_horizontal, :logo_square, :status)'
        );
    } else {
        $stmt = $Conn->prepare(
            'UPDATE setting
             SET setting_name = :setting_name,
                 base_url = :base_url,
                 hospital_name = :hospital_name,
                 hospital_address = :hospital_address,
                 hospital_contact = :hospital_contact,
                 hospital_email = :hospital_email,
                 hospital_code = :hospital_code,
                 hospital_manager = :hospital_manager,
                 logo_horizontal = :logo_horizontal,
                 logo_square = :logo_square,
                 status = :status
             WHERE id_setting = :id'
        );
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
    }

    $stmt->bindValue(':setting_name', $settingName, PDO::PARAM_STR);
    $stmt->bindValue(':base_url', $baseUrl, PDO::PARAM_STR);
    $stmt->bindValue(':hospital_name', $hospitalName, PDO::PARAM_STR);
    $stmt->bindValue(':hospital_address', $hospitalAddress, PDO::PARAM_STR);
    $stmt->bindValue(':hospital_contact', $hospitalContact, PDO::PARAM_STR);
    $stmt->bindValue(':hospital_email', $hospitalEmail, PDO::PARAM_STR);
    $stmt->bindValue(':hospital_code', $hospitalCode === '' ? null : $hospitalCode, $hospitalCode === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmt->bindValue(':hospital_manager', $hospitalManager === '' ? null : $hospitalManager, $hospitalManager === '' ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmt->bindValue(':logo_horizontal', $horizontal, $horizontal === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmt->bindValue(':logo_square', $square, $square === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
    $stmt->bindValue(':status', (int) $statusValue, PDO::PARAM_INT);
    $stmt->execute();

    $Conn->commit();

    // Hapus file lama hanya jika tidak lagi digunakan oleh data setting lain.
    try {
        if ($oldSquare !== $square) {
            settingGeneralCleanupIfUnused($oldSquare);
        }
        if ($oldHorizontal !== $horizontal && $oldHorizontal !== $oldSquare) {
            settingGeneralCleanupIfUnused($oldHorizontal);
        }
    } catch (Throwable $exception) {
        error_log('[General setting logo cleanup] ' . $exception->getMessage());
    }

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Pengaturan Umum');
    settingGeneralJson([
        'status' => 'success',
        'message' => $id === null ? 'The setting was created successfully.' : 'The setting was updated successfully.',
    ]);
} catch (SettingGeneralValidationException $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    settingGeneralRemoveLogo($newSquare);
    settingGeneralRemoveLogo($newHorizontal);
    settingGeneralJson(['status' => 'error', 'message' => $exception->getMessage()]);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[General setting save] ' . $exception->getMessage());
    settingGeneralRemoveLogo($newSquare);
    settingGeneralRemoveLogo($newHorizontal);
    settingGeneralJson(['status' => 'error', 'message' => 'The setting could not be saved.']);
}
?>
