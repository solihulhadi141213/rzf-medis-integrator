<?php
/**
 * TabelConditionResume.php
 * Menampilkan baris tabel diagnosis pasien beserta metadata paginasi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!conditionHasAccess('List Condition')) {
    echo '<tr><td colspan="11" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Query ----------
[$whereSql, $params] = conditionBuildFilter($_POST);
$orderSql = conditionBuildOrder($_POST);
$limit = min(500, max(1, (int) conditionInput('batas') ?: 10));
$page  = max(1, (int) conditionInput('page_filter'));

// ---------- Query Database ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*)' . conditionJoinSql() . $whereSql);
    $countStmt->execute($params);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = max(1, (int) ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT d.diagnosisId, d.patientId, d.encounterId, d.idCondition, d.category, d.icdVersion, d.icdCode, d.icdDescription,
                d.caseStatus, d.certaintyStatus, p.noMedicalRecord, p.name AS patientName, e.registrationDatetime, m.name AS doctorName'
        . conditionJoinSql() . $whereSql . $orderSql . '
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
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="11" class="text-center text-muted py-4">Data diagnosis tidak ditemukan.</td></tr>';
        exit;
    }

    // ---------- Hak akses ----------
    $canDetail    = conditionHasAccess('Detail Condition');
    $canEdit      = conditionHasAccess('Update Condition');
    $canDelete    = conditionHasAccess('Delete Condition');
    $canPatient   = conditionHasAccess('List Patient');     // detail pasien memakai fitur Pasien
    $canEncounter = conditionHasAccess('Detail Encounter'); // detail kunjungan memakai fitur Kunjungan
    $canIcd       = conditionHasAccess('List ICD');         // detail ICD memakai fitur ICD

    // Tombol teks (tampil seperti tautan) untuk membuka modal
    $linkButton = static function (string $class, string $attributes, string $content, string $colorClass): string {
        return '<button type="button" class="btn btn-link p-0 text-start text-decoration-none ' . $colorClass . ' ' . $class . '" ' . $attributes . '>' . $content . '</button>';
    };

    foreach ($rows as $index => $row) {
        $id   = (int) $row['diagnosisId'];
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

        // No.RM -> detail pasien; Tgl.Kunjungan -> detail kunjungan; ICD Code -> detail ICD; ID Condition -> SATUSEHAT
        $noRm = conditionTruncate($row['noMedicalRecord']);
        $noRmCell = $canPatient ? $linkButton('modal_detail_pasien', 'data-patient-id="' . (int) $row['patientId'] . '"', $noRm, 'text-primary') : $noRm;
        $visitDate = conditionEscape(conditionFormatDate($row['registrationDatetime']));
        $visitCell = $canEncounter ? $linkButton('modal_detail_kunjungan', 'data-encounter-id="' . (int) $row['encounterId'] . '"', $visitDate, 'text-primary') : $visitDate;
        $icdCode = '<span title="' . conditionEscape($row['icdVersion'] . ' ' . $row['icdCode'] . ' - ' . $row['icdDescription']) . '">'
            . conditionEscape(mb_strimwidth((string) $row['icdCode'], 0, 23, '...', 'UTF-8')) . '</span>';
        $icdCell = $canIcd ? $linkButton('modal_detail_icd', 'data-id="' . $id . '"', $icdCode, 'text-primary') : $icdCode;

        $conditionId = trim((string) ($row['idCondition'] ?? ''));
        if ($conditionId === '') {
            // Belum terkirim: badge Kirim membuka modal persiapan pengiriman (izin edit)
            $conditionCell = $canEdit
                ? '<button type="button" class="badge text-bg-warning border-0 modal_kirim" data-id="' . $id . '"><i class="bi bi-send me-1" aria-hidden="true"></i>Kirim</button>'
                : '-';
        } elseif ($canDetail) {
            $conditionCell = $linkButton('modal_detail_satusehat', 'data-id="' . $id . '"', conditionTruncate($conditionId), 'text-success');
        } else {
            $conditionCell = '<span class="text-success">' . conditionTruncate($conditionId) . '</span>';
        }

        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td>' . $noRmCell . '</td>
            <td>' . conditionTruncate($row['patientName']) . '</td>
            <td>' . $visitCell . '</td>
            <td>' . conditionTruncate($row['doctorName']) . '</td>
            <td>' . conditionTruncate($row['category']) . '</td>
            <td>' . $icdCell . '</td>
            <td>' . conditionTruncate($row['caseStatus']) . '</td>
            <td>' . conditionTruncate($row['certaintyStatus']) . '</td>
            <td>' . $conditionCell . '</td>
            <td class="text-center">' . $optionCell . '</td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[Condition Resume table] ' . $exception->getMessage());
    echo '<tr><td colspan="11" class="text-center text-danger">Gagal memuat data diagnosis.</td></tr>';
}
