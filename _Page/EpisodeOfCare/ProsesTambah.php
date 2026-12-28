<?php
/**
 * ProsesTambah.php
 * Memproses penambahan data referensi episode perawatan baru.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!episodeHasAccess('Create Episode Of Care Reference')) {
    episodeJson(['status' => 'error', 'message' => 'Akses ditolak.']);
}

// ---------- Ambil Input dan Validasi ----------
$data = episodeCollectInput();

try {
    $validationError = episodeValidateInput($data);
    if ($validationError !== null) {
        episodeJson(['status' => 'error', 'message' => $validationError]);
    }

    // ---------- Proses Database ----------
    $now = gmdate('Y-m-d H:i:s');
    $stmt = $Conn->prepare(
        'INSERT INTO episode_of_care_reference (
            EpisodeOfCareReferenceCategory, EpisodeOfCareReferenceName, EpisodeOfCareReferenceDisplay,
            EpisodeOfCareReferenceCode, EpisodeOfCareReferenceSystem,
            CreateBy, CreateAt, UpdateBy, UpdateAt
        ) VALUES (
            :category, :name, :display, :code, :system,
            :createBy, :createAt, :updateBy, :updateAt
        )'
    );
    $stmt->execute([
        ':category' => $data['category'],
        ':name'     => $data['name'],
        ':display'  => $data['display'],
        ':code'     => $data['code'],
        ':system'   => $data['system'],
        ':createBy' => (int)$SessionIdAkses,
        ':createAt' => $now,
        ':updateBy' => (int)$SessionIdAkses,
        ':updateAt' => null,
    ]);

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Episode Of Care Reference');
    episodeJson(['status' => 'success', 'message' => 'Referensi episode perawatan berhasil ditambahkan.']);
} catch (Throwable $exception) {
    error_log('[Episode create] ' . $exception->getMessage());
    episodeJson(['status' => 'error', 'message' => 'Gagal menyimpan data referensi episode perawatan.']);
}
