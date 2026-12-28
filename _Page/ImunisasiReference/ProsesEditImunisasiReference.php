<?php
/**
 * ProsesEditImunisasiReference.php
 * Memperbarui referensi imunisasi dan mencatat waktu (UTC) serta akun pengubah.
 * Status tidak berubah lewat edit (gunakan Hapus Soft / Pulihkan).
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!imunisasiReferenceHasAccess('Edit Imunisasi Reference')) {
    imunisasiReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
imunisasiReferenceRequireCsrf();

// ---------- Ambil dan Validasi Input ----------
$id = imunisasiReferencePostId('id_imunisasi_referensi');
if ($id < 1) {
    imunisasiReferenceJson(['status' => 'error', 'message' => 'The immunization reference ID is invalid.'], 422);
}
try {
    $data = imunisasiReferenceValidate($_POST);
} catch (InvalidArgumentException $exception) {
    imunisasiReferenceJson(['status' => 'error', 'message' => $exception->getMessage()], 422);
}

// ---------- Proses ----------
try {
    $Conn->beginTransaction();
    if (!imunisasiReferenceGetRecord($id, true)) {
        $Conn->rollBack();
        imunisasiReferenceJson(['status' => 'error', 'message' => 'The immunization reference was not found.'], 404);
    }
    $duplicate = imunisasiReferenceFindDuplicate($data, $id);
    if ($duplicate !== null) {
        $Conn->rollBack();
        imunisasiReferenceJson(['status' => 'error', 'message' => $duplicate], 409);
    }

    $stmt = $Conn->prepare(
        'UPDATE imunisasi_referensi SET
            nama_vaksin = :nama, kode_cvx = :cvx, kode_kemenkes = :kfa, display_vaksin = :display,
            system_vaksin = :system, target_penyakit = :target, UpdateAt = :updateAt, UpdateBy = :updateBy
         WHERE id_imunisasi_referensi = :id'
    );
    $stmt->execute([
        ':nama'     => $data['nama_vaksin'],
        ':cvx'      => imunisasiReferenceNullable($data['kode_cvx']),
        ':kfa'      => imunisasiReferenceNullable($data['kode_kemenkes']),
        ':display'  => imunisasiReferenceNullable($data['display_vaksin']),
        ':system'   => imunisasiReferenceNullable($data['system_vaksin']),
        ':target'   => imunisasiReferenceNullable($data['target_penyakit']),
        ':updateAt' => gmdate('Y-m-d H:i:s'),
        ':updateBy' => imunisasiReferenceAccountId(),
        ':id'       => $id,
    ]);
    $Conn->commit();
    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Edit Imunisasi Reference');
    imunisasiReferenceJson(['status' => 'success', 'message' => 'Referensi imunisasi berhasil diperbarui.']);
} catch (Throwable $exception) {
    if ($Conn->inTransaction()) {
        $Conn->rollBack();
    }
    if (imunisasiReferenceIsDuplicateError($exception)) {
        imunisasiReferenceJson(['status' => 'error', 'message' => 'The vaccine name is already registered.'], 409);
    }
    error_log('[ImunisasiReference update] ' . $exception->getMessage());
    imunisasiReferenceJson(['status' => 'error', 'message' => 'The immunization reference could not be updated.'], 500);
}
