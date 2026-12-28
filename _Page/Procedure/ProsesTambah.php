<?php
    require_once __DIR__ . '/Common.php';

    if (!procedureHasAccess('Create Procedure Reference')) {
        procedureJson(['status' => 'error', 'message' => 'Akses ditolak.']);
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

    if (!empty($procedureCode)) {
        try {
            $check = $Conn->prepare('SELECT 1 FROM procedure_reference WHERE procedureCode = :code LIMIT 1');
            $check->execute([':code' => $procedureCode]);
            if ($check->fetchColumn()) {
                procedureJson(['status' => 'error', 'message' => 'Kode tindakan sudah digunakan.']);
            }
        } catch (Throwable $e) {
            procedureJson(['status' => 'error', 'message' => 'Gagal memvalidasi duplikasi kode.']);
        }
    }

    try {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $Conn->prepare('INSERT INTO procedure_reference (
                    procedureCategoryName, procedureCategoryCode, procedureCategoryDipsplay, procedureCategorySystem,
                    procedureName, procedureCode, procedureDisplay, procedureSystem,
                    bodySiteName, bodySiteCode, bodySiteDisplay, bodySiteSystem,
                    icd9Code, icd9Description, status,
                    createAt, updateAt, createBy, updateBy
                ) VALUES (
                    :procedureCategoryName, :procedureCategoryCode, :procedureCategoryDipsplay, :procedureCategorySystem,
                    :procedureName, :procedureCode, :procedureDisplay, :procedureSystem,
                    :bodySiteName, :bodySiteCode, :bodySiteDisplay, :bodySiteSystem,
                    :icd9Code, :icd9Description, :status,
                    :createAt, :updateAt, :createBy, :updateBy
                )');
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
            ':createAt'                    => $now,
            ':updateAt'                    => $now,
            ':createBy'                    => (int)$SessionIdAkses,
            ':updateBy'                    => (int)$SessionIdAkses,
        ]);
        LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Create Procedure Reference');
        procedureJson(['status' => 'success', 'message' => 'Referensi tindakan berhasil ditambahkan.']);
    } catch (Throwable $exception) {
        error_log('[Procedure create] ' . $exception->getMessage());
        procedureJson(['status' => 'error', 'message' => 'Gagal menyimpan data referensi tindakan.']);
    }