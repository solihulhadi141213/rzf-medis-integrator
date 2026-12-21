<?php
/**
 * FormEdit.php
 * Menampilkan formulir edit master pasien yang terisi sesuai record database.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Update Patient')) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Access denied.</div>');
}

// ---------- Ambil Data ----------
$id = filter_var($_POST['patientId'] ?? '', FILTER_VALIDATE_INT);
try {
    $data = $id && $id > 0 ? patientGetRecord((int)$id) : null;
} catch (Throwable $exception) {
    error_log('[Patient edit form] ' . $exception->getMessage());
    http_response_code(500);
    exit('<div class="alert alert-danger">Unable to load the patient record.</div>');
}
if (!$data) {
    http_response_code(404);
    exit('<div class="alert alert-danger">Patient was not found.</div>');
}
?>
<input type="hidden" name="csrf_token" value="<?= patientEscape(patientCsrfToken()) ?>">
<input type="hidden" name="patientId" value="<?= (int)$data['patientId'] ?>">
<?php
    $formData = $data;
    $formSuffix = '_edit';
    $formCanSearchNik = patientHasAccess('Search Patient By NIK');
    include __DIR__ . '/FormPasien.php';
?>
