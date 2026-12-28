<?php
// Menghapus satu pengaturan dan logo yang tidak lagi dipakai.
require_once __DIR__ . '/Common.php';
settingGeneralRequireAccess();
settingGeneralRequireCsrf();

$id = filter_var($_POST['id_setting'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    settingGeneralJson(['status' => 'error', 'message' => 'The setting ID is invalid.']);
}

try {
    $row = settingGeneralGetRecord((int) $id);
    if (!$row) {
        settingGeneralJson(['status' => 'error', 'message' => 'The setting was not found.']);
    }

    $stmt = $Conn->prepare('DELETE FROM setting WHERE id_setting = :id');
    $stmt->execute([':id' => (int) $id]);
    if ($stmt->rowCount() !== 1) {
        settingGeneralJson(['status' => 'error', 'message' => 'The setting could not be deleted.']);
    }

    try {
        settingGeneralCleanupIfUnused($row['logo_square'] ?? null);
        if (($row['logo_horizontal'] ?? null) !== ($row['logo_square'] ?? null)) {
            settingGeneralCleanupIfUnused($row['logo_horizontal'] ?? null);
        }
    } catch (Throwable $exception) {
        error_log('[General setting logo cleanup] ' . $exception->getMessage());
    }

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Pengaturan Umum');
    settingGeneralJson(['status' => 'success', 'message' => 'The setting was deleted successfully.']);
} catch (Throwable $exception) {
    error_log('[General setting delete] ' . $exception->getMessage());
    settingGeneralJson(['status' => 'error', 'message' => 'The setting could not be deleted.']);
}
?>
