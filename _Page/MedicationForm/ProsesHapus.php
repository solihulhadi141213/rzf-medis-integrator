<?php
/**
 * ProsesHapus.php
 * Memproses penghapusan data referensi medication form berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!medicationFormHasAccess('Delete Medication Form')) {
    medicationFormJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$id = filter_var($_POST['medicationFormId'] ?? '', FILTER_VALIDATE_INT);

// ---------- Validasi Input ----------
if (!$id || $id < 1) {
    medicationFormJson(['status' => 'error', 'message' => 'ID referensi medication form tidak valid.']);
}

// ---------- Proses Database ----------
try {
    $existing = medicationFormGetRecord((int) $id);
    if (!$existing) {
        medicationFormJson(['status' => 'error', 'message' => 'Data referensi medication form tidak ditemukan.']);
    }

    $stmt = $Conn->prepare('DELETE FROM medication_form_reference WHERE medicationFormId = :id');
    $stmt->execute([':id' => (int) $id]);

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Medication Form');
    medicationFormJson(['status' => 'success', 'message' => 'Referensi medication form berhasil dihapus.']);
} catch (Throwable $exception) {
    error_log('[MedicationForm delete] ' . $exception->getMessage());
    medicationFormJson(['status' => 'error', 'message' => 'Gagal menghapus data referensi medication form.']);
}
