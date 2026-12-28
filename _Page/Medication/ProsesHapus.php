<?php
/**
 * ProsesHapus.php
 * Memproses penghapusan obat/alkes: soft (mengubah status menjadi Deleted) atau hard (menghapus permanen).
 * Bila obat memiliki ID Medication (satuSehatCode), resource Medication SATUSEHAT diperbarui menjadi inactive (PUT).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationHasAccess('Delete Medication')) {
    medicationJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
medicationRequireCsrf();

// ---------- Ambil Input ----------
$medicationId = medicationPostId('medicationId');
$mode = medicationInput('mode');
if ($medicationId < 1 || !in_array($mode, ['soft', 'hard'], true)) {
    medicationJson(['status' => 'error', 'message' => 'The delete request is invalid.'], 422);
}

// ---------- Cek Data ----------
try {
    $check = $Conn->prepare('SELECT medicationStatus, satuSehatCode FROM medication WHERE medicationId = :id LIMIT 1');
    $check->execute([':id' => $medicationId]);
    $record = $check->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('[Medication delete] ' . $exception->getMessage());
    medicationJson(['status' => 'error', 'message' => 'The medication could not be deleted.'], 500);
}
if (!$record) {
    medicationJson(['status' => 'error', 'message' => 'The medication was not found.'], 404);
}
$hasSatusehat = trim((string) ($record['satuSehatCode'] ?? '')) !== '';

// ---------- Hapus Permanen: perbarui SATUSEHAT lebih dulu ----------
// Data lokal hanya dihapus bila resource berhasil ditandai inactive, agar ID Medication tidak hilang sebelum sinkron.
if ($mode === 'hard' && $hasSatusehat) {
    try {
        medicationSendSatusehat($medicationId, true);
    } catch (UnexpectedValueException $exception) {
        medicationJson([
            'status'  => 'error',
            'message' => 'Updating SATUSEHAT failed, so the medication was not deleted: ' . $exception->getMessage(),
        ], 502);
    } catch (Throwable $exception) {
        error_log('[Medication delete SATUSEHAT] ' . $exception->getMessage());
        medicationJson(['status' => 'error', 'message' => 'Updating SATUSEHAT failed, so the medication was not deleted.'], 502);
    }
}

// ---------- Proses Database ----------
try {
    $Conn->beginTransaction();

    $lock = $Conn->prepare('SELECT medicationStatus FROM medication WHERE medicationId = :id FOR UPDATE');
    $lock->execute([':id' => $medicationId]);
    $status = $lock->fetchColumn();
    if ($status === false) {
        $Conn->rollBack();
        medicationJson(['status' => 'error', 'message' => 'The medication was not found.'], 404);
    }

    if ($mode === 'soft') {
        if ($status === 'Deleted') {
            $Conn->rollBack();
            medicationJson(['status' => 'error', 'message' => 'The medication is already deleted.'], 409);
        }
        $Conn->prepare(
            "UPDATE medication SET medicationStatus = 'Deleted', updateAt = :updateAt, updateBy = :updateBy WHERE medicationId = :id"
        )->execute([
            ':updateAt' => gmdate('Y-m-d H:i:s'),
            ':updateBy' => !empty($SessionIdAkses) ? (int) $SessionIdAkses : null,
            ':id'       => $medicationId,
        ]);
        $message = 'Medication status changed to Deleted.';
    } else {
        // medication_multi_form tidak memiliki foreign key, sehingga dihapus manual.
        // medication_selling_price terhapus otomatis melalui ON DELETE CASCADE.
        $Conn->prepare('DELETE FROM medication_multi_form WHERE medicationId = :id')->execute([':id' => $medicationId]);
        $Conn->prepare('DELETE FROM medication WHERE medicationId = :id')->execute([':id' => $medicationId]);
        $message = $hasSatusehat
            ? 'Medication deleted permanently and set to inactive in SATUSEHAT.'
            : 'Medication deleted permanently.';
    }

    $Conn->commit();
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    error_log('[Medication delete] ' . $exception->getMessage());
    $message = $exception instanceof PDOException && $exception->getCode() === '23000'
        ? 'The medication is still referenced by other data and cannot be deleted permanently.'
        : 'The medication could not be deleted.';
    medicationJson(['status' => 'error', 'message' => $message], 500);
}

// ---------- Soft Delete: perbarui SATUSEHAT setelah status tersimpan ----------
// Status lokal tetap Deleted bila pengiriman gagal; peringatan ditampilkan.
if ($mode === 'soft' && $hasSatusehat) {
    try {
        medicationSendSatusehat($medicationId);
        $message = 'Medication status changed to Deleted and set to inactive in SATUSEHAT.';
    } catch (UnexpectedValueException $exception) {
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Medication');
        medicationJson([
            'status'  => 'success',
            'warning' => true,
            'message' => 'Medication status changed to Deleted, but updating SATUSEHAT failed: ' . $exception->getMessage(),
        ]);
    } catch (Throwable $exception) {
        error_log('[Medication delete SATUSEHAT] ' . $exception->getMessage());
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Medication');
        medicationJson([
            'status'  => 'success',
            'warning' => true,
            'message' => 'Medication status changed to Deleted, but updating SATUSEHAT failed.',
        ]);
    }
}

LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Medication');
medicationJson(['status' => 'success', 'message' => $message]);
