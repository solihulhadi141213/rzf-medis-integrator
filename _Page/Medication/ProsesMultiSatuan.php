<?php
/**
 * ProsesMultiSatuan.php
 * Memproses tambah, edit, dan hapus multi satuan obat/alkes (tabel medication_multi_form).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationHasAccess('Update Medication')) {
    medicationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
medicationRequireCsrf();

// ---------- Ambil Input ----------
$action       = medicationInput('action');
$medicationId = medicationPostId('medicationId');
$multiFormId  = medicationPostId('medicationMultiFormId');
if (!in_array($action, ['create', 'update', 'delete'], true) || $medicationId < 1 || ($action !== 'create' && $multiFormId < 1)) {
    medicationJson(['status' => 'error', 'message' => 'The unit request is invalid.'], 422);
}

try {
    // ---------- Pastikan data induk dan satuan ada ----------
    $parent = $Conn->prepare('SELECT 1 FROM medication WHERE medicationId = :id LIMIT 1');
    $parent->execute([':id' => $medicationId]);
    if (!$parent->fetchColumn()) {
        medicationJson(['status' => 'error', 'message' => 'The medication was not found.'], 404);
    }
    if ($action !== 'create') {
        $owned = $Conn->prepare('SELECT 1 FROM medication_multi_form WHERE medicationMultiFormId = :id AND medicationId = :medicationId LIMIT 1');
        $owned->execute([':id' => $multiFormId, ':medicationId' => $medicationId]);
        if (!$owned->fetchColumn()) {
            medicationJson(['status' => 'error', 'message' => 'The unit was not found.'], 404);
        }
    }

    // ---------- Hapus ----------
    if ($action === 'delete') {
        $Conn->prepare('DELETE FROM medication_multi_form WHERE medicationMultiFormId = :id AND medicationId = :medicationId')
            ->execute([':id' => $multiFormId, ':medicationId' => $medicationId]);
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Medication');
        medicationJson(['status' => 'success', 'message' => 'Unit deleted successfully.']);
    }

    // ---------- Validasi Input Tambah/Edit ----------
    $name    = medicationInput('medicationFormName');
    $code    = medicationInput('medicationFormCode');
    $display = medicationInput('medicationFormDisplay');
    $system  = medicationInput('medicationFormSystem');
    if ($name === '' || mb_strlen($name, 'UTF-8') > 100) {
        medicationJson(['status' => 'error', 'message' => 'Unit name is required and must not exceed 100 characters.'], 422);
    }
    if (mb_strlen($code, 'UTF-8') > 50 || mb_strlen($display, 'UTF-8') > 255 || mb_strlen($system, 'UTF-8') > 255) {
        medicationJson(['status' => 'error', 'message' => 'Unit code, display, or system exceeds the maximum length.'], 422);
    }
    if ($system !== '' && !filter_var($system, FILTER_VALIDATE_URL)) {
        medicationJson(['status' => 'error', 'message' => 'Unit system must be a valid URL.'], 422);
    }
    try {
        $factor = medicationParseDecimal(medicationInput('conversionFactor'), 'Conversion factor', true);
    } catch (InvalidArgumentException $exception) {
        medicationJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }
    if ($factor === null) {
        medicationJson(['status' => 'error', 'message' => 'Conversion factor is required.'], 422);
    }

    // Satu satuan hanya boleh terdaftar sekali pada obat/alkes yang sama
    $duplicate = $Conn->prepare(
        'SELECT 1 FROM medication_multi_form WHERE medicationId = :medicationId AND medicationFormName = :name AND medicationMultiFormId <> :id LIMIT 1'
    );
    $duplicate->execute([':medicationId' => $medicationId, ':name' => $name, ':id' => $multiFormId]);
    if ($duplicate->fetchColumn()) {
        medicationJson(['status' => 'error', 'message' => 'Unit "' . $name . '" is already registered for this medication.'], 422);
    }

    // Faktor konversi 1 adalah satuan default dan hanya boleh ada satu per obat/alkes
    if ((float) $factor === 1.0) {
        $defaultUnit = $Conn->prepare(
            'SELECT medicationFormName FROM medication_multi_form
             WHERE medicationId = :medicationId AND conversionFactor = 1 AND medicationMultiFormId <> :id LIMIT 1'
        );
        $defaultUnit->execute([':medicationId' => $medicationId, ':id' => $multiFormId]);
        $existingDefault = $defaultUnit->fetchColumn();
        if ($existingDefault !== false) {
            medicationJson([
                'status'  => 'error',
                'message' => 'A default unit (conversion factor 1) already exists: "' . $existingDefault . '".',
            ], 422);
        }
    }

    // ---------- Simpan ----------
    $parameters = [
        ':medicationId' => $medicationId,
        ':name'         => $name,
        ':code'         => $code !== '' ? $code : null,
        ':display'      => $display !== '' ? $display : null,
        ':system'       => $system !== '' ? $system : null,
        ':factor'       => $factor,
    ];
    if ($action === 'create') {
        $Conn->prepare(
            'INSERT INTO medication_multi_form (medicationId, medicationFormName, medicationFormCode, medicationFormDisplay, medicationFormSystem, conversionFactor)
             VALUES (:medicationId, :name, :code, :display, :system, :factor)'
        )->execute($parameters);
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Medication');
        medicationJson(['status' => 'success', 'message' => 'Unit added successfully.']);
    }

    $Conn->prepare(
        'UPDATE medication_multi_form
         SET medicationFormName = :name, medicationFormCode = :code, medicationFormDisplay = :display,
             medicationFormSystem = :system, conversionFactor = :factor
         WHERE medicationMultiFormId = :id AND medicationId = :medicationId'
    )->execute($parameters + [':id' => $multiFormId]);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Medication');
    medicationJson(['status' => 'success', 'message' => 'Unit updated successfully.']);
} catch (Throwable $exception) {
    error_log('[Medication multi form] ' . $exception->getMessage());
    medicationJson(['status' => 'error', 'message' => 'The unit could not be saved.'], 500);
}
