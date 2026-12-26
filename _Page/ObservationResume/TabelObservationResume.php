<?php
/**
 * TabelObservationResume.php
 * Menampilkan baris tabel hasil pemeriksaan pasien beserta metadata paginasi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('List Observation Resume')) {
    echo '<tr><td colspan="9" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Query ----------
[$whereSql, $params] = observationResumeBuildFilter($_POST);
$orderSql = observationResumeBuildOrder($_POST);
$limit = min(500, max(1, (int) observationInput('batas') ?: 10));
$page  = max(1, (int) observationInput('page_filter'));

// ---------- Query Database ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*)' . observationResumeJoinSql() . $whereSql);
    $countStmt->execute($params);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = max(1, (int) ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT r.observationResumeId, r.patientId, r.encounterId, r.observationReferenceId, r.satuSehatCode, r.observationAt,
                p.noMedicalRecord, p.name AS patientName, e.registrationDatetime, o.categoryName, o.observationName'
        . observationResumeJoinSql() . $whereSql . $orderSql . '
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
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="9" class="text-center text-muted py-4">Data hasil pemeriksaan tidak ditemukan.</td></tr>';
        exit;
    }

    // ---------- Hak akses ----------
    $canDetail    = observationHasAccess('Detail Observation Resume');
    $canEdit      = observationHasAccess('Edit Observation Resume');
    $canDelete    = observationHasAccess('Hapus Observation Resume');
    $canPatient   = observationHasAccess('List Patient');                 // detail pasien memakai fitur Pasien
    $canEncounter = observationHasAccess('Detail Encounter');             // detail kunjungan memakai fitur Kunjungan
    $canReference = observationHasAccess('Detail Observation Reference'); // detail referensi memakai fitur Observation

    // Tombol teks (tampil seperti tautan) untuk membuka modal
    $linkButton = static function (string $class, string $attributes, string $content, string $colorClass): string {
        return '<button type="button" class="btn btn-link p-0 text-start text-decoration-none ' . $colorClass . ' ' . $class . '" ' . $attributes . '>' . $content . '</button>';
    };

    foreach ($rows as $index => $row) {
        $id   = (int) $row['observationResumeId'];
        $attr = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';

        // Opsi dropdown sesuai izin
        $options = [];
        if ($canDetail) {
            $options[] = '<li><button type="button" class="dropdown-item modal_detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</button></li>';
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

        // No.RM -> detail pasien; Tgl.Kunjungan -> detail kunjungan; Pemeriksaan -> detail referensi; ID Observation -> SATUSEHAT
        $noRm = observationTruncate($row['noMedicalRecord']);
        $noRmCell = $canPatient ? $linkButton('modal_detail_pasien', 'data-patient-id="' . (int) $row['patientId'] . '"', $noRm, 'text-primary') : $noRm;
        $visitDate = observationEscape(observationResumeFormatDate($row['registrationDatetime']));
        $visitCell = $canEncounter ? $linkButton('modal_detail_kunjungan', 'data-encounter-id="' . (int) $row['encounterId'] . '"', $visitDate, 'text-primary') : $visitDate;
        $observation = observationTruncate($row['observationName']);
        $observationCell = $canReference
            ? $linkButton('modal_detail_referensi', 'data-reference-id="' . (int) $row['observationReferenceId'] . '"', $observation, 'text-secondary')
            : '<span class="text-secondary">' . $observation . '</span>';
        $satusehatCode = trim((string) ($row['satuSehatCode'] ?? ''));
        if ($satusehatCode === '') {
            // Belum terkirim: badge Kirim membuka modal persiapan pengiriman (izin edit)
            $satusehatCell = $canEdit
                ? '<button type="button" class="badge text-bg-warning border-0 modal_kirim" data-id="' . $id . '"><i class="bi bi-send me-1" aria-hidden="true"></i>Kirim</button>'
                : '-';
        } elseif ($canDetail) {
            $satusehatCell = $linkButton('modal_detail_satusehat', 'data-id="' . $id . '"', observationTruncate($satusehatCode), 'text-success');
        } else {
            $satusehatCell = '<span class="text-success">' . observationTruncate($satusehatCode) . '</span>';
        }

        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td>' . $noRmCell . '</td>
            <td>' . observationTruncate($row['patientName']) . '</td>
            <td>' . $visitCell . '</td>
            <td>' . observationEscape(observationResumeFormatDate($row['observationAt'])) . '</td>
            <td>' . observationTruncate($row['categoryName']) . '</td>
            <td>' . $observationCell . '</td>
            <td>' . $satusehatCell . '</td>
            <td class="text-center">' . $optionCell . '</td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[Observation Resume table] ' . $exception->getMessage());
    echo '<tr><td colspan="9" class="text-center text-danger">Gagal memuat data hasil pemeriksaan.</td></tr>';
}
