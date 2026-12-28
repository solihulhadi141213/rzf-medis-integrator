<?php
/**
 * ProsesHapus.php
 * Memproses penghapusan data referensi episode perawatan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!episodeHasAccess('Delete Episode Of Care Reference')) {
    episodeJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$id = filter_var($_POST['id_episode_of_care_reference'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    episodeJson(['status' => 'error', 'message' => 'ID referensi episode perawatan tidak valid.']);
}

// ---------- Proses Database ----------
try {
    $stmt = $Conn->prepare('DELETE FROM episode_of_care_reference WHERE EpisodeOfCareReferenceId = :id');
    $stmt->execute([':id' => (int)$id]);

    if ($stmt->rowCount() < 1) {
        episodeJson(['status' => 'error', 'message' => 'Data referensi episode perawatan tidak ditemukan.']);
    }

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Delete Episode Of Care Reference');
    episodeJson(['status' => 'success', 'message' => 'Referensi episode perawatan berhasil dihapus.']);
} catch (PDOException $exception) {
    error_log('[Episode delete] ' . $exception->getMessage());
    $message = (string)$exception->getCode() === '23000'
        ? 'Data ini sudah digunakan pada data lain sehingga tidak dapat dihapus.'
        : 'Gagal menghapus data referensi episode perawatan.';
    episodeJson(['status' => 'error', 'message' => $message]);
} catch (Throwable $exception) {
    error_log('[Episode delete] ' . $exception->getMessage());
    episodeJson(['status' => 'error', 'message' => 'Gagal menghapus data referensi episode perawatan.']);
}
