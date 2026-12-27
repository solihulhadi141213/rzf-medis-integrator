<?php
/**
 * TabelProcedureResume.php
 * Menampilkan baris tabel tindakan pasien beserta metadata paginasi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!procedureResumeHasAccess('List Procedure')) {
    echo '<tr><td colspan="11" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Query ----------
[$whereSql, $params] = procedureResumeBuildFilter($_POST);
$orderSql = procedureResumeBuildOrder($_POST);
$limit = min(500, max(1, (int) procedureResumeInput('batas') ?: 10));
$page  = max(1, (int) procedureResumeInput('page_filter'));

// ---------- Query Database ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*)' . procedureResumeJoinSql() . $whereSql);
    $countStmt->execute($params);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = max(1, (int) ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT pe.procedureId, pe.patientId, pe.encounterId, pe.procedureReferenceId, pe.satusehatCode, pe.procedureStart, pe.procedureEnd,
                p.noMedicalRecord, p.name AS patientName, e.registrationDatetime,
                r.procedureCategoryName, r.procedureName, r.icd9Code, r.icd9Description'
        . procedureResumeJoinSql() . $whereSql . $orderSql . '
         LIMIT :limit OFFSET :offset'
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="11" class="text-center text-muted py-4">Data tindakan tidak ditemukan.</td></tr>';
        exit;
    }

    // ---------- Hak akses ----------
    $canDetail    = procedureResumeHasAccess('Detail Procedure');
    $canEdit      = procedureResumeHasAccess('Update Procedure');
    $canDelete    = procedureResumeHasAccess('Delete Procedure');
    $canPatient   = procedureResumeHasAccess('List Patient');             // detail pasien memakai fitur Pasien
    $canEncounter = procedureResumeHasAccess('Detail Encounter');         // detail kunjungan memakai fitur Kunjungan
    $canReference = procedureResumeHasAccess('List Procedure Reference'); // detail referensi memakai fitur Referensi Tindakan
    $canIcd       = procedureResumeHasAccess('List ICD');                 // detail ICD9 dari tabel icd (K12)

    // Tombol teks (tampil seperti tautan) untuk membuka modal
    $linkButton = static function (string $class, string $attributes, string $content, string $colorClass): string {
        return '<button type="button" class="btn btn-link p-0 text-start text-decoration-none ' . $colorClass . ' ' . $class . '" ' . $attributes . '>' . $content . '</button>';
    };

    foreach ($rows as $index => $row) {
        $id   = (int) $row['procedureId'];
        $attr = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';

        // Opsi dropdown sesuai izin
        $options = [];
        if ($canDetail) {
            $options[] = '<li><button type="button" class="dropdown-item modal_detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</button></li>';
            $options[] = '<li><button type="button" class="dropdown-item modal_performer" data-id="' . $id . '"><i class="bi bi-people me-1" aria-hidden="true"></i>Performer</button></li>';
        }
        if ($canEdit) {
            $options[] = '<li><button type="button" class="dropdown-item modal_edit" data-id="' . $id . '"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit</button></li>';
        }
        if ($canDelete) {
            if ($options) {
                $options[] = '<li><hr class="dropdown-divider"></li>';
            }
            $options[] = '<li><button type="button" class="dropdown-item text-danger modal_hapus" data-id="' . $id . '"><i class="bi bi-trash3 me-1" aria-hidden="true"></i>Hapus</button></li>';
        }
        $optionCell = $options
            ? '<div class="dropdown">
                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">' . implode('', $options) . '</ul>
                </div>'
            : '-';

        // No.RM -> detail pasien; Tgl.Kunjungan -> detail kunjungan; Tindakan -> detail referensi; ICD9 -> detail ICD
        $noRm = procedureResumeTruncate($row['noMedicalRecord']);
        $noRmCell = $canPatient ? $linkButton('modal_detail_pasien', 'data-patient-id="' . (int) $row['patientId'] . '"', $noRm, 'text-primary') : $noRm;
        $visitDate = procedureResumeEscape(procedureResumeFormatDate($row['registrationDatetime']));
        $visitCell = $canEncounter ? $linkButton('modal_detail_kunjungan', 'data-encounter-id="' . (int) $row['encounterId'] . '"', $visitDate, 'text-primary') : $visitDate;
        $procedure = procedureResumeTruncate($row['procedureName']);
        $procedureCell = $canReference ? $linkButton('modal_detail_referensi', 'data-reference-id="' . (int) $row['procedureReferenceId'] . '"', $procedure, 'text-primary') : $procedure;

        $icd9 = trim((string) ($row['icd9Code'] ?? ''));
        if ($icd9 === '') {
            $icdCell = '-';
        } else {
            $badge = '<span class="badge text-bg-secondary" title="' . procedureResumeEscape($icd9 . ' - ' . $row['icd9Description']) . '">'
                . procedureResumeEscape(mb_strimwidth($icd9, 0, 23, '...', 'UTF-8')) . '</span>';
            $icdCell = $canIcd ? $linkButton('modal_detail_icd', 'data-id="' . $id . '"', $badge, '') : $badge;
        }

        $procedureCode = trim((string) ($row['satusehatCode'] ?? ''));
        if ($procedureCode === '') {
            // Belum terkirim: badge Kirim membuka modal persiapan pengiriman (izin edit)
            $procedureCodeCell = $canEdit
                ? '<button type="button" class="badge text-bg-warning border-0 modal_kirim" data-id="' . $id . '"><i class="bi bi-send me-1" aria-hidden="true"></i>Kirim</button>'
                : '-';
        } elseif ($canDetail) {
            $procedureCodeCell = $linkButton('modal_detail_satusehat', 'data-id="' . $id . '"', procedureResumeTruncate($procedureCode), 'text-success');
        } else {
            $procedureCodeCell = '<span class="text-success">' . procedureResumeTruncate($procedureCode) . '</span>';
        }

        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td>' . $noRmCell . '</td>
            <td>' . procedureResumeTruncate($row['patientName']) . '</td>
            <td>' . $visitCell . '</td>
            <td>' . procedureResumeEscape(procedureResumeFormatDate($row['procedureStart'])) . '</td>
            <td>' . procedureResumeTruncate($row['procedureCategoryName']) . '</td>
            <td>' . $procedureCell . '</td>
            <td>' . $icdCell . '</td>
            <td>' . $procedureCodeCell . '</td>
            <td>' . procedureResumeStatusBadge($row) . '</td>
            <td class="text-center">' . $optionCell . '</td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[Procedure Resume table] ' . $exception->getMessage());
    echo '<tr><td colspan="11" class="text-center text-danger">Gagal memuat data tindakan.</td></tr>';
}
