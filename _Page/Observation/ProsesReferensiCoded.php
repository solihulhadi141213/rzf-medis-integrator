<?php
/**
 * ProsesReferensiCoded.php
 * Memproses tambah, edit, dan hapus nilai coded (tabel observation_reference_coded).
 */

require_once __DIR__ . '/Common.php';

// ---------- Ambil Input dan Akses Sesuai Aksi ----------
$action = observationInput('action');
$permissions = [
    'create' => 'Create Coded Reference',
    'update' => 'Update Coded Reference',
    'delete' => 'Delete Coded Reference',
];
if (!isset($permissions[$action])) {
    observationJson(['status' => 'error', 'message' => 'The coded value request is invalid.'], 422);
}
if (!observationHasAccess($permissions[$action])) {
    observationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
observationRequireCsrf();

$observationId = observationPostId('observationReferenceId');
$codedId = observationPostId('observationReferenceCodedId');
if ($observationId < 1 || ($action !== 'create' && $codedId < 1)) {
    observationJson(['status' => 'error', 'message' => 'The coded value request is invalid.'], 422);
}

try {
    // ---------- Pastikan data induk dan nilai coded ada ----------
    $parent = observationLoadParentForReference($observationId);
    if ($action !== 'create') {
        $owned = $Conn->prepare('SELECT 1 FROM observation_reference_coded WHERE observationReferenceCodedId = :id AND observationReferenceId = :observationId LIMIT 1');
        $owned->execute([':id' => $codedId, ':observationId' => $observationId]);
        if (!$owned->fetchColumn()) {
            observationJson(['status' => 'error', 'message' => 'The coded value was not found.'], 404);
        }
    }

    // ---------- Hapus ----------
    if ($action === 'delete') {
        $Conn->prepare('DELETE FROM observation_reference_coded WHERE observationReferenceCodedId = :id AND observationReferenceId = :observationId')
            ->execute([':id' => $codedId, ':observationId' => $observationId]);
        LogFeatureActivity($Conn, (int) $SessionIdAkses, $permissions[$action]);
        observationJson(['status' => 'success', 'message' => 'Coded value deleted successfully.']);
    }
    if ($parent['InterpretationType'] !== 'Coded') {
        observationJson(['status' => 'error', 'message' => 'Coded values can only be added when the interpretation is Coded.'], 422);
    }

    // ---------- Validasi Input Tambah/Edit ----------
    try {
        [$ageId, $gender] = observationValidateGroupTarget($parent, observationInput('observationReferenceAgeId'), observationInput('groupGender'));
        $value   = observationReadText('valueResult', 'Value', 255, true);
        $label   = observationReadText('labelResult', 'Label', 255, true);
        $display = observationReadText('displayResult', 'Display', 255);
        $code    = observationReadText('codeResult', 'Code', 255);
        $system  = observationReadText('systemResult', 'System', 1000);
        if ($system !== null && !observationIsUrl($system)) {
            throw new InvalidArgumentException('System must be a valid URL.');
        }
    } catch (InvalidArgumentException $exception) {
        observationJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
    }
    $normal = observationInput('normalResult') === '1' ? 1 : 0;

    // ---------- Nilai unik per kelompok usia + gender; Boolean maksimal 2 nilai ----------
    $others = $Conn->prepare(
        'SELECT observationReferenceAgeId, groupGender, valueResult FROM observation_reference_coded
         WHERE observationReferenceId = :observationId AND observationReferenceCodedId <> :id'
    );
    $others->execute([':observationId' => $observationId, ':id' => $codedId]);
    $sameGroupCount = 0;
    foreach ($others->fetchAll(PDO::FETCH_ASSOC) as $other) {
        if (!observationSameGroup($ageId, $gender, $other['observationReferenceAgeId'], $other['groupGender'])) {
            continue;
        }
        $sameGroupCount++;
        if (mb_strtolower($other['valueResult'], 'UTF-8') === mb_strtolower($value, 'UTF-8')) {
            observationJson(['status' => 'error', 'message' => 'Value "' . $value . '" is already registered for the same age and gender group.'], 422);
        }
    }
    if ($parent['resultType'] === 'Boolean' && $sameGroupCount >= 2) {
        observationJson(['status' => 'error', 'message' => 'A Boolean result can have at most 2 values for the same age and gender group.'], 422);
    }

    // ---------- Simpan ----------
    $parameters = [
        ':observationId' => $observationId,
        ':ageId'         => $ageId,
        ':gender'        => $gender,
        ':value'         => $value,
        ':label'         => $label,
        ':display'       => $display,
        ':code'          => $code,
        ':system'        => $system,
        ':normal'        => $normal,
    ];
    if ($action === 'create') {
        $Conn->prepare(
            'INSERT INTO observation_reference_coded
                (observationReferenceId, observationReferenceAgeId, groupGender, valueResult, labelResult, displayResult, codeResult, systemResult, normalResult)
             VALUES (:observationId, :ageId, :gender, :value, :label, :display, :code, :system, :normal)'
        )->execute($parameters);
        LogFeatureActivity($Conn, (int) $SessionIdAkses, $permissions[$action]);
        observationJson(['status' => 'success', 'message' => 'Coded value added successfully.']);
    }
    $Conn->prepare(
        'UPDATE observation_reference_coded
         SET observationReferenceAgeId = :ageId, groupGender = :gender, valueResult = :value, labelResult = :label,
             displayResult = :display, codeResult = :code, systemResult = :system, normalResult = :normal
         WHERE observationReferenceCodedId = :id AND observationReferenceId = :observationId'
    )->execute($parameters + [':id' => $codedId]);
    LogFeatureActivity($Conn, (int) $SessionIdAkses, $permissions[$action]);
    observationJson(['status' => 'success', 'message' => 'Coded value updated successfully.']);
} catch (Throwable $exception) {
    error_log('[Observation coded] ' . $exception->getMessage());
    observationJson(['status' => 'error', 'message' => 'The coded value could not be saved.'], 500);
}
