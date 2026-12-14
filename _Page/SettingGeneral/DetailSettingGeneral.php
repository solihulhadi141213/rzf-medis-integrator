<?php
// Menyediakan detail satu data setting untuk modal halaman.
require_once __DIR__ . '/Common.php';
settingGeneralRequireAccess();

$id = filter_var($_POST['id_setting'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    settingGeneralJson(['status' => 'error', 'message' => 'The setting ID is invalid.']);
}

try {
    $row = settingGeneralGetRecord((int) $id);
    if (!$row) {
        settingGeneralJson(['status' => 'error', 'message' => 'The setting was not found.']);
    }

    // Kirim hanya kolom yang diperlukan oleh tampilan detail.
    settingGeneralJson([
        'status' => 'success',
        'data' => [
            'id_setting' => (int) $row['id_setting'],
            'setting_name' => (string) $row['setting_name'],
            'base_url' => (string) $row['base_url'],
            'hospital_name' => (string) $row['hospital_name'],
            'hospital_address' => (string) $row['hospital_address'],
            'hospital_contact' => (string) $row['hospital_contact'],
            'hospital_email' => (string) $row['hospital_email'],
            'hospital_code' => (string) ($row['hospital_code'] ?? ''),
            'hospital_manager' => (string) ($row['hospital_manager'] ?? ''),
            'logo_horizontal' => basename((string) ($row['logo_horizontal'] ?? '')),
            'logo_square' => basename((string) ($row['logo_square'] ?? '')),
            'status' => (int) $row['status'],
        ],
    ]);
} catch (Throwable $exception) {
    error_log('[General setting detail] ' . $exception->getMessage());
    settingGeneralJson(['status' => 'error', 'message' => 'The setting details could not be loaded.']);
}
?>
