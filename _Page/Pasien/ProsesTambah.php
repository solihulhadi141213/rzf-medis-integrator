<?php
/**
 * ProsesTambah.php
 * Menambahkan data master pasien baru.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Create Patient')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    patientJson(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}
patientRequireCsrf();

// ---------- Ambil Input ----------
try {
    $data = patientReadFormData();
} catch (InvalidArgumentException $exception) {
    patientJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}

// ---------- Validasi Input ----------
$validationMessage = patientValidateRecord($data);
if ($validationMessage !== null) {
    patientJson(['status' => 'error', 'message' => $validationMessage], 422);
}

$upload = $_FILES['photo'] ?? null;
if ($upload !== null && !is_array($upload)) {
    patientJson(['status' => 'error', 'message' => 'Invalid photo upload.'], 422);
}
$photoName = null;

// ---------- Proses Database ----------
try {
    $data = patientApplyMother($data);
    if (!patientValidateRegions($data)) {
        patientJson(['status' => 'error', 'message' => 'The selected address regions are invalid.'], 422);
    }

    $Conn->beginTransaction();
    $duplicateMessage = patientCheckDuplicates($data);
    if ($duplicateMessage !== null) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => $duplicateMessage], 409);
    }

    $photoName = patientStorePhoto($upload);
    $patientId = patientInsert($data, $photoName, (int)$SessionIdAkses);
    $Conn->commit();

    // patientId dipakai modal tambah kunjungan untuk langsung memilih pasien baru
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Patient');
    patientJson(['status' => 'success', 'message' => 'Patient was added successfully.', 'patientId' => $patientId]);
} catch (InvalidArgumentException $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    patientRemovePhoto($photoName);
    patientJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    patientRemovePhoto($photoName);
    error_log('[Patient create] ' . $exception->getMessage());
    $isConflict = $exception instanceof PDOException && $exception->getCode() === '23000';
    $message = $isConflict ? 'One or more values already exist.' : 'Unable to save the patient record.';
    patientJson(['status' => 'error', 'message' => $message], $isConflict ? 409 : 500);
}
