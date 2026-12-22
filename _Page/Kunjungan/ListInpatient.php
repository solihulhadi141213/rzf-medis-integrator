<?php
/**
 * ListInpatient.php
 * Daftar bertingkat kelas rawat, ruang rawat (per kelas), dan tempat tidur (per ruang) yang aktif.
 * Parameter `selected_id` ikut menyertakan data yang sudah tersimpan walau tidak aktif (form edit).
 * Response: { status, data: [{id, name}] }
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Create Encounter') && !encounterHasAccess('Update Encounter')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

// ---------- Ambil Input ----------
$levelInput = $_GET['level'] ?? '';
$level = is_string($levelInput) ? $levelInput : '';
$parentId = (int)filter_var($_GET['parent_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);
$selectedId = (int)filter_var($_GET['selected_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['default' => 0]]);

$queries = [
    'class' => "SELECT inpatientClassId AS id, CONCAT(inpatientClassName, ' (', inpatientClassCode, ')') AS name
                FROM inpatient_class
                WHERE status = 1 OR inpatientClassId = :selected
                ORDER BY inpatientClassName ASC",
    'room'  => "SELECT inpatientRoomId AS id, CONCAT(inpatientRoomName, ' (', inpatientRoomCode, ')') AS name
                FROM inpatient_room
                WHERE inpatientClassId = :parent AND (status = 1 OR inpatientRoomId = :selected)
                ORDER BY inpatientRoomName ASC",
    'bed'   => "SELECT inpatientBedId AS id, inpatientBedCode AS name
                FROM inpatient_bed
                WHERE inpatientRoomId = :parent AND (status = 1 OR inpatientBedId = :selected)
                ORDER BY inpatientBedCode ASC",
];
if (!isset($queries[$level]) || ($level !== 'class' && $parentId < 1)) {
    patientJson(['status' => 'error', 'message' => 'Invalid inpatient level or parent.'], 422);
}

// ---------- Proses Database ----------
try {
    $stmt = $Conn->prepare($queries[$level]);
    $parameters = [':selected' => $selectedId];
    if ($level !== 'class') {
        $parameters[':parent'] = $parentId;
    }
    $stmt->execute($parameters);
    patientJson(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
} catch (Throwable $exception) {
    error_log('[Encounter inpatient list] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'Unable to load the inpatient list.'], 500);
}
