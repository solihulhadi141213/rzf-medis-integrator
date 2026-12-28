<?php
// Menyimpan kredensial baru atau memperbarui konfigurasi Google API.
require_once __DIR__ . '/Common.php';
$idRaw = googleApiPost('id_setting_google', 20);
$id = $idRaw === '' ? 0 : filter_var($idRaw, FILTER_VALIDATE_INT);
$isEdit = $idRaw !== '';
if ($isEdit && (!$id || $id < 1)) googleApiJson(['status' => 'error', 'message' => 'The Google API setting ID is invalid.']);
googleApiRequireAccess();
googleApiRequireCsrf();
$data = [
    'credential_env' => googleApiPost('credential_env', 255),
    'client_id' => googleApiPost('client_id', 2048),
    'client_secret' => googleApiPost('client_secret', 4096),
    'status' => googleApiPost('status', 1),
];
$error = googleApiValidate($data, $isEdit);
if ($error !== null) googleApiJson(['status' => 'error', 'message' => $error]);
try {
    $Conn->beginTransaction();
    // Mengunci baris konfigurasi agar status aktif tetap tunggal.
    $Conn->query('SELECT id_setting_google FROM setting_google ORDER BY id_setting_google FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
    $existing = $isEdit ? googleApiGetRecord((int) $id) : null;
    if ($isEdit && !$existing) {
        $Conn->rollBack();
        googleApiJson(['status' => 'error', 'message' => 'The Google API setting was not found.']);
    }
    if ($data['status'] === '1') {
        $deactivate = $Conn->prepare('UPDATE setting_google SET status = 0 WHERE status = 1');
        $deactivate->execute();
    }
    if ($isEdit) {
        if ($data['client_secret'] === '') $data['client_secret'] = (string) $existing['client_secret'];
        $stmt = $Conn->prepare('UPDATE setting_google SET credential_env = :environment, client_id = :client_id, client_secret = :client_secret, status = :status WHERE id_setting_google = :id');
        $stmt->execute([':environment' => $data['credential_env'], ':client_id' => $data['client_id'], ':client_secret' => $data['client_secret'], ':status' => (int) $data['status'], ':id' => (int) $id]);
    } else {
        $stmt = $Conn->prepare('INSERT INTO setting_google (credential_env, client_id, client_secret, status) VALUES (:environment, :client_id, :client_secret, :status)');
        $stmt->execute([':environment' => $data['credential_env'], ':client_id' => $data['client_id'], ':client_secret' => $data['client_secret'], ':status' => (int) $data['status']]);
    }
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Google API');
    googleApiJson(['status' => 'success', 'message' => 'Google API setting saved successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) $Conn->rollBack();
    error_log('[Google API save] ' . $exception->getMessage());
    googleApiJson(['status' => 'error', 'message' => 'The Google API setting could not be saved.']);
}
?>
