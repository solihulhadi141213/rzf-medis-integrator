<?php
/**
 * ProsesHapus.php
 * Menghapus data kunjungan secara permanen (hard delete).
 * Performer, riwayat status, dan data klinis kunjungan ikut terhapus melalui relasi ON DELETE CASCADE.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!encounterHasAccess('Delete Encounter')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    patientJson(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}
encounterRequireCsrf();

$encounterId = filter_var($_POST['encounterId'] ?? '', FILTER_VALIDATE_INT);
if (!$encounterId || $encounterId < 1) {
    patientJson(['status' => 'error', 'message' => 'Invalid visit ID.'], 422);
}

// ---------- Proses Database ----------
try {
    // Kunjungan awal Episode Of Care tidak dihapus: relasi CASCADE akan ikut menghapus EOC tanpa memperbarui SATUSEHAT (K16)
    $baseStmt = $Conn->prepare('SELECT episodeOfCareCode FROM episode_of_care WHERE encounterId = :id LIMIT 1');
    $baseStmt->execute([':id' => $encounterId]);
    $episodeCode = $baseStmt->fetchColumn();
    if ($episodeCode !== false) {
        patientJson([
            'status'  => 'error',
            'message' => 'This visit is the initial visit of episode of care ' . $episodeCode . '. Delete the episode of care first (menu Episode Of Care).',
        ], 409);
    }

    $stmt = $Conn->prepare('DELETE FROM encounter WHERE encounterId = :id');
    $stmt->execute([':id' => $encounterId]);
    if ($stmt->rowCount() < 1) {
        patientJson(['status' => 'error', 'message' => 'Visit was not found.'], 404);
    }
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Encounter');
    patientJson(['status' => 'success', 'message' => 'Visit was deleted successfully.']);
} catch (Throwable $exception) {
    error_log('[Encounter delete] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'Unable to delete the visit record.'], 500);
}
