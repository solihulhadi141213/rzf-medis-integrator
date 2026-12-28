<?php
    require_once __DIR__ . '/Common.php';

    if (!procedureHasAccess('Delete Procedure Reference')) {
        procedureJson(['status' => 'error', 'message' => 'Akses ditolak.']);
    }

    $id = filter_var($_POST['procedureReferenceId'] ?? '', FILTER_VALIDATE_INT);

    if (!$id || $id < 1) {
        procedureJson(['status' => 'error', 'message' => 'ID referensi tindakan tidak valid.']);
    }

    try {
        $stmt = $Conn->prepare('DELETE FROM procedure_reference WHERE procedureReferenceId = :id');
        $stmt->execute([':id' => (int)$id]);

        if ($stmt->rowCount() < 1) {
            procedureJson(['status' => 'error', 'message' => 'Data referensi tindakan tidak ditemukan.']);
        }

        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Procedure Reference');
        procedureJson(['status' => 'success', 'message' => 'Referensi tindakan berhasil dihapus.']);
    } catch (PDOException $exception) {
        error_log('[Procedure delete] ' . $exception->getMessage());
        $message = $exception->getCode() === '23000'
            ? 'Data ini sudah digunakan pada data lain sehingga tidak dapat dihapus.'
            : 'Gagal menghapus data referensi tindakan.';
        procedureJson(['status' => 'error', 'message' => $message]);
    }