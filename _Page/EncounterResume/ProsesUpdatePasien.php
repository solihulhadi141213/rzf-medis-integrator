<?php
/**
 * ProsesUpdatePasien.php
 * Menyimpan ID IHS pasien (patient.satuSehatCode). Memakai izin Update Patient.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Update Patient')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
encounterResumeRequireCsrf();

// ---------- Ambil dan Validasi Input ----------
$patientId = encounterResumePostId('patientId');
$ihs = is_string($_POST['satuSehatCode'] ?? null) ? trim($_POST['satuSehatCode']) : '';
if ($patientId < 1) {
    patientJson(['status' => 'error', 'message' => 'The patient ID is invalid.'], 422);
}
if ($ihs === '') {
    patientJson(['status' => 'error', 'message' => 'IHS ID is required.'], 422);
}
if (!preg_match('/^[A-Za-z0-9\-]{1,50}$/', $ihs)) {
    patientJson(['status' => 'error', 'message' => 'IHS ID may only contain letters, numbers, and hyphens (maximum 50 characters).'], 422);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();
    $exists = $Conn->prepare('SELECT 1 FROM patient WHERE patientId = :id FOR UPDATE');
    $exists->execute([':id' => $patientId]);
    if (!$exists->fetchColumn()) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'The patient was not found.'], 404);
    }
    // ID IHS tidak boleh dipakai pasien lain
    $used = $Conn->prepare('SELECT noMedicalRecord FROM patient WHERE satuSehatCode = :ihs AND patientId <> :id LIMIT 1');
    $used->execute([':ihs' => $ihs, ':id' => $patientId]);
    $usedBy = $used->fetchColumn();
    if ($usedBy !== false) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'IHS ID ' . $ihs . ' is already used by patient ' . $usedBy . '.'], 409);
    }
    $Conn->prepare('UPDATE patient SET satuSehatCode = :ihs, updateAt = :updateAt, updateBy = :updateBy WHERE patientId = :id')
        ->execute([
            ':ihs'      => $ihs,
            ':updateAt' => gmdate('Y-m-d H:i:s'),
            ':updateBy' => !empty($SessionIdAkses) ? (int) $SessionIdAkses : null,
            ':id'       => $patientId,
        ]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Patient');
    patientJson(['status' => 'success', 'message' => 'Patient IHS ID saved successfully.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Encounter Resume patient IHS update] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'The patient IHS ID could not be saved.'], 500);
}
