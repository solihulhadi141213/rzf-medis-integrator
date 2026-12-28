<?php
/**
 * ProsesPerformer.php
 * Menambah (tanpa encounterPerformerId) atau mengubah (dengan encounterPerformerId) performer kunjungan.
 * Satu kunjungan hanya memiliki satu DPJP (ATND), dan tenaga kesehatan yang sama tidak boleh dicatat dua kali pada peran yang sama.
 * Bila kunjungan sudah memiliki satuSehatCode, perubahan DPJP diperbarui ke resource Encounter SATUSEHAT (PUT)
 * dan peran DPJP tidak dapat diubah menjadi peran lain.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Update Encounter')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    patientJson(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}
encounterRequireCsrf();

$accountId = (int)$SessionIdAkses;

// ---------- Ambil dan Validasi Input ----------
try {
    $encounterId = encounterOptionalId('encounterId', 'visit');
    $performerId = encounterOptionalId('encounterPerformerId', 'performer');
    $medicalPersonelId = encounterOptionalId('medicalPersonelId', 'medical personnel');
    $performerType = patientInput('performerType');
} catch (InvalidArgumentException $exception) {
    patientJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}
if ($encounterId === null || $medicalPersonelId === null || $performerType === '') {
    patientJson(['status' => 'error', 'message' => 'Role and medical personnel are required.'], 422);
}
if (!array_key_exists($performerType, encounterPerformerTypes())) {
    patientJson(['status' => 'error', 'message' => 'The selected role is invalid.'], 422);
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    $lockStmt = $Conn->prepare(
        'SELECT encounterId, patientId, polyclinicId, inpatientBedId, satuSehatCode
         FROM encounter WHERE encounterId = :id FOR UPDATE'
    );
    $lockStmt->execute([':id' => $encounterId]);
    $encounter = $lockStmt->fetch(PDO::FETCH_ASSOC);
    if (!$encounter) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'Visit was not found.'], 404);
    }
    $isSentToSatusehat = (string)($encounter['satuSehatCode'] ?? '') !== '';

    $currentType = null;
    if ($performerId !== null) {
        $ownStmt = $Conn->prepare('SELECT performerType FROM encounter_performer WHERE encounterPerformerId = :id AND encounterId = :encounterId');
        $ownStmt->execute([':id' => $performerId, ':encounterId' => $encounterId]);
        $currentType = $ownStmt->fetchColumn();
        if ($currentType === false) {
            $Conn->rollBack();
            patientJson(['status' => 'error', 'message' => 'Performer was not found.'], 404);
        }
    }

    // DPJP kunjungan yang sudah terkirim ke SATUSEHAT tidak boleh diubah perannya
    if ($isSentToSatusehat && $currentType === 'ATND' && $performerType !== 'ATND') {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'The role of the attending practitioner (DPJP) cannot be changed because the visit has already been sent to SATUSEHAT.'], 409);
    }

    $personelStmt = $Conn->prepare('SELECT 1 FROM medical_personel WHERE medicalPersonelId = :id');
    $personelStmt->execute([':id' => $medicalPersonelId]);
    if (!$personelStmt->fetchColumn()) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'The selected medical personnel was not found.'], 422);
    }

    // DPJP kunjungan yang sudah terkirim akan diperbarui di SATUSEHAT: pastikan kodenya lengkap
    $syncSatusehat = $isSentToSatusehat && $performerType === 'ATND';
    if ($syncSatusehat) {
        try {
            encounterCheckSatusehatPrerequisites([
                'patientId'         => (int)$encounter['patientId'],
                'medicalPersonelId' => $medicalPersonelId,
                'polyclinicId'      => $encounter['polyclinicId'] !== null ? (int)$encounter['polyclinicId'] : null,
                'inpatientBedId'    => $encounter['inpatientBedId'] !== null ? (int)$encounter['inpatientBedId'] : null,
            ]);
        } catch (InvalidArgumentException $exception) {
            $Conn->rollBack();
            patientJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
        }
    }

    // DPJP hanya satu per kunjungan
    $exclude = $performerId !== null ? ' AND encounterPerformerId <> :exclude' : '';
    $parameters = [':encounterId' => $encounterId];
    if ($performerId !== null) {
        $parameters[':exclude'] = $performerId;
    }
    if ($performerType === 'ATND') {
        $attenderStmt = $Conn->prepare("SELECT 1 FROM encounter_performer WHERE encounterId = :encounterId AND performerType = 'ATND'" . $exclude);
        $attenderStmt->execute($parameters);
        if ($attenderStmt->fetchColumn()) {
            $Conn->rollBack();
            patientJson(['status' => 'error', 'message' => 'This visit already has an attending practitioner (DPJP). Edit the existing one instead.'], 409);
        }
    }

    // Tenaga kesehatan yang sama tidak dicatat dua kali pada peran yang sama
    $duplicateStmt = $Conn->prepare(
        'SELECT 1 FROM encounter_performer
         WHERE encounterId = :encounterId AND performerType = :type AND medicalPersonelId = :personel' . $exclude
    );
    $duplicateStmt->execute($parameters + [':type' => $performerType, ':personel' => $medicalPersonelId]);
    if ($duplicateStmt->fetchColumn()) {
        $Conn->rollBack();
        patientJson(['status' => 'error', 'message' => 'This medical personnel is already recorded with the same role.'], 409);
    }

    $now = gmdate('Y-m-d H:i:s');
    if ($performerId === null) {
        $stmt = $Conn->prepare(
            'INSERT INTO encounter_performer (encounterId, performerType, medicalPersonelId, updateAt, updateBy)
             VALUES (:encounterId, :type, :personel, :updateAt, :updateBy)'
        );
        $stmt->execute([
            ':encounterId' => $encounterId,
            ':type'        => $performerType,
            ':personel'    => $medicalPersonelId,
            ':updateAt'    => $now,
            ':updateBy'    => $accountId,
        ]);
        $message = 'Performer was added successfully.';
    } else {
        $stmt = $Conn->prepare(
            'UPDATE encounter_performer
             SET performerType = :type, medicalPersonelId = :personel, updateAt = :updateAt, updateBy = :updateBy
             WHERE encounterPerformerId = :id AND encounterId = :encounterId'
        );
        $stmt->execute([
            ':type'        => $performerType,
            ':personel'    => $medicalPersonelId,
            ':updateAt'    => $now,
            ':updateBy'    => $accountId,
            ':id'          => $performerId,
            ':encounterId' => $encounterId,
        ]);
        $message = 'Performer was updated successfully.';
    }

    // Perubahan performer turut memperbarui metadata kunjungan
    $Conn->prepare('UPDATE encounter SET updateAt = :updateAt, updateBy = :updateBy WHERE encounterId = :id')
        ->execute([':updateAt' => $now, ':updateBy' => $accountId, ':id' => $encounterId]);
    $Conn->commit();
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Encounter performer save] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'Unable to save the performer.'], 500);
}

// ---------- Perbarui resource Encounter di SATUSEHAT bila DPJP kunjungan terkirim berubah ----------
if ($syncSatusehat) {
    try {
        $encounterIhs = encounterSendSatusehat((int)$encounterId);
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Encounter');
        patientJson([
            'status'  => 'success',
            'message' => $message . ' SATUSEHAT Encounter ' . $encounterIhs . ' was updated.',
        ]);
    } catch (UnexpectedValueException $exception) {
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Encounter');
        patientJson([
            'status'  => 'success',
            'warning' => true,
            'message' => $message . ' However, updating SATUSEHAT failed: ' . $exception->getMessage(),
        ]);
    } catch (Throwable $exception) {
        error_log('[Encounter performer SATUSEHAT] ' . $exception->getMessage());
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Encounter');
        patientJson([
            'status'  => 'success',
            'warning' => true,
            'message' => $message . ' However, updating SATUSEHAT failed.',
        ]);
    }
}

LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Encounter');
patientJson(['status' => 'success', 'message' => $message]);
