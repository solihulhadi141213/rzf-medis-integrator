<?php
    require_once __DIR__ . '/Common.php';

    if (!procedureHasAccess('Update Procedure Reference')) {
        procedureJson(['status' => 'error', 'message' => 'Akses ditolak.']);
    }

    $id = filter_var($_POST['procedureReferenceId'] ?? '', FILTER_VALIDATE_INT);

    if (!$id || $id < 1) {
        procedureJson(['status' => 'error', 'message' => 'ID referensi tindakan tidak valid.']);
    }

    $procedureCategoryName       = procedureInput('procedureCategoryName');
    $procedureCategoryCode       = procedureInput('procedureCategoryCode');
    $procedureCategoryDipsplay   = procedureInput('procedureCategoryDipsplay');
    $procedureCategorySystem     = procedureInput('procedureCategorySystem');
    $procedureName               = procedureInput('procedureName');
    $procedureCode               = procedureInput('procedureCode');
    $procedureDisplay            = procedureInput('procedureDisplay');
    $procedureSystem             = procedureInput('procedureSystem');
    $bodySiteName                = procedureInput('bodySiteName');
    $bodySiteCode                = procedureInput('bodySiteCode');
    $bodySiteDisplay             = procedureInput('bodySiteDisplay');
    $bodySiteSystem              = procedureInput('bodySiteSystem');
    $icd9Code                    = procedureInput('icd9Code');
    $icd9Description             = procedureInput('icd9Description');
    $status                      = isset($_POST['status']) ? (int)$_POST['status'] : 1;

    if ($procedureCategoryName === '') {
        procedureJson(['status' => 'error', 'message' => 'Kategori tindakan wajib diisi.']);
    }
    if ($procedureName === '') {
        procedureJson(['status' => 'error', 'message' => 'Nama tindakan wajib diisi.']);
    }
    if ($bodySiteName === '') {
        procedureJson(['status' => 'error', 'message' => 'Body site wajib diisi.']);
    }
    if (!in_array($status, [0, 1], true)) {
        procedureJson(['status' => 'error', 'message' => 'Status hanya boleh 0 atau 1.']);
    }

    try {
        if (!procedureGetRecord((int)$id)) {
            procedureJson(['status' => 'error', 'message' => 'Data referensi tindakan tidak ditemukan.']);
        }

        if (!empty($procedureCode)) {
            $check = $Conn->prepare('SELECT 1 FROM procedure_reference WHERE procedureCode = :code AND procedureReferenceId <> :id LIMIT 1');
            $check->execute([':code' => $procedureCode, ':id' => (int)$id]);
            if ($check->fetchColumn()) {
                procedureJson(['status' => 'error', 'message' => 'Kode tindakan sudah digunakan.']);
            }
        }

        $stmt = $Conn->prepare('UPDATE procedure_reference SET
                    procedureCategoryName = :procedureCategoryName,
                    procedureCategoryCode = :procedureCategoryCode,
                    procedureCategoryDipsplay = :procedureCategoryDipsplay,
                    procedureCategorySystem = :procedureCategorySystem,
                    procedureName = :procedureName,
                    procedureCode = :procedureCode,
                    procedureDisplay = :procedureDisplay,
                    procedureSystem = :procedureSystem,
                    bodySiteName = :bodySiteName,
                    bodySiteCode = :bodySiteCode,
                    bodySiteDisplay = :bodySiteDisplay,
                    bodySiteSystem = :bodySiteSystem,
                    icd9Code = :icd9Code,
                    icd9Description = :icd9Description,
                    status = :status,
                    updateAt = :updateAt,
                    updateBy = :updateBy
                WHERE procedureReferenceId = :id');
        $stmt->execute([
            ':procedureCategoryName'       => $procedureCategoryName,
            ':procedureCategoryCode'       => $procedureCategoryCode !== '' ? $procedureCategoryCode : null,
            ':procedureCategoryDipsplay'   => $procedureCategoryDipsplay !== '' ? $procedureCategoryDipsplay : null,
            ':procedureCategorySystem'     => $procedureCategorySystem !== '' ? $procedureCategorySystem : null,
            ':procedureName'               => $procedureName,
            ':procedureCode'               => $procedureCode !== '' ? $procedureCode : null,
            ':procedureDisplay'            => $procedureDisplay !== '' ? $procedureDisplay : null,
            ':procedureSystem'             => $procedureSystem !== '' ? $procedureSystem : null,
            ':bodySiteName'                => $bodySiteName,
            ':bodySiteCode'                => $bodySiteCode !== '' ? $bodySiteCode : null,
            ':bodySiteDisplay'             => $bodySiteDisplay !== '' ? $bodySiteDisplay : null,
            ':bodySiteSystem'              => $bodySiteSystem !== '' ? $bodySiteSystem : null,
            ':icd9Code'                    => $icd9Code !== '' ? $icd9Code : null,
            ':icd9Description'             => $icd9Description !== '' ? $icd9Description : null,
            ':status'                      => $status,
            ':updateAt'                    => gmdate('Y-m-d H:i:s'),
            ':updateBy'                    => (int)$SessionIdAkses,
            ':id'                          => (int)$id,
        ]);
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Update Procedure Reference');
        procedureJson(['status' => 'success', 'message' => 'Referensi tindakan berhasil diperbarui.']);
    } catch (Throwable $exception) {
        error_log('[Procedure update] ' . $exception->getMessage());
        procedureJson(['status' => 'error', 'message' => 'Gagal memperbarui data referensi tindakan.']);
    }