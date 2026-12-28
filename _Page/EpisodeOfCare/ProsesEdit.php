<?php
/**
 * ProsesEdit.php
 * Memproses pembaruan data referensi episode perawatan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!episodeHasAccess('Update Episode Of Care Reference')) {
    episodeJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input ----------
$id = filter_var($_POST['id_episode_of_care_reference'] ?? '', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    episodeJson(['status' => 'error', 'message' => 'ID referensi episode perawatan tidak valid.']);
}

$data = episodeCollectInput();

// ---------- Validasi dan Proses Database ----------
try {
    if (!episodeGetRecord((int)$id)) {
        episodeJson(['status' => 'error', 'message' => 'Data referensi episode perawatan tidak ditemukan.']);
    }

    $validationError = episodeValidateInput($data, (int)$id);
    if ($validationError !== null) {
        episodeJson(['status' => 'error', 'message' => $validationError]);
    }

    $stmt = $Conn->prepare(
        'UPDATE episode_of_care_reference SET
            EpisodeOfCareReferenceCategory = :category,
            EpisodeOfCareReferenceName = :name,
            EpisodeOfCareReferenceDisplay = :display,
            EpisodeOfCareReferenceCode = :code,
            EpisodeOfCareReferenceSystem = :system,
            UpdateBy = :updateBy,
            UpdateAt = :updateAt
         WHERE EpisodeOfCareReferenceId = :id'
    );
    $stmt->execute([
        ':category' => $data['category'],
        ':name'     => $data['name'],
        ':display'  => $data['display'],
        ':code'     => $data['code'],
        ':system'   => $data['system'],
        ':updateBy' => (int)$SessionIdAkses,
        ':updateAt' => gmdate('Y-m-d H:i:s'),
        ':id'       => (int)$id,
    ]);

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Episode Of Care Reference');
    episodeJson(['status' => 'success', 'message' => 'Referensi episode perawatan berhasil diperbarui.']);
} catch (Throwable $exception) {
    error_log('[Episode update] ' . $exception->getMessage());
    episodeJson(['status' => 'error', 'message' => 'Gagal memperbarui data referensi episode perawatan.']);
}
