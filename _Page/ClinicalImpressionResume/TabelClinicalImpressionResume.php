<?php
/**
 * TabelClinicalImpressionResume.php
 * Menampilkan baris tabel clinical impression pasien beserta metadata paginasi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!clinicalImpressionResumeHasAccess('List Clinical Impression Resume')) {
    echo '<tr><td colspan="9" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Query ----------
[$whereSql, $params] = clinicalImpressionResumeBuildFilter($_POST);
$orderSql = clinicalImpressionResumeBuildOrder($_POST);
$limit = min(500, max(1, (int) clinicalImpressionResumeInput('batas') ?: 10));
$page  = max(1, (int) clinicalImpressionResumeInput('page_filter'));

// ---------- Query Database ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*)' . clinicalImpressionResumeJoinSql() . $whereSql);
    $countStmt->execute($params);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = max(1, (int) ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT c.id_clinical_impression, c.patientId, c.encounterId, c.SatuSehatCode, c.clinical_impression_name, c.status,
                p.noMedicalRecord, p.name AS patientName, e.registrationDatetime, COALESCE(m.name, c.medicalPersonelName) AS personelName'
        . clinicalImpressionResumeJoinSql() . $whereSql . $orderSql . '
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
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="9" class="text-center text-muted py-4">Data clinical impression tidak ditemukan.</td></tr>';
        exit;
    }

    // ---------- Hak akses ----------
    $canDetail    = clinicalImpressionResumeHasAccess('Detail Clinical Impression Resume');
    $canEdit      = clinicalImpressionResumeHasAccess('Edit Clinical Impression Resume');
    $canDelete    = clinicalImpressionResumeHasAccess('Hapus Clinical Impression Resume');
    $canPatient   = clinicalImpressionResumeHasAccess('List Patient');       // detail pasien memakai fitur Pasien (K9)
    $canEncounter = clinicalImpressionResumeHasAccess('Detail Encounter');   // detail kunjungan memakai fitur Kunjungan (K9)

    // Tombol teks (tampil seperti tautan) untuk membuka modal
    $linkButton = static function (string $class, string $attributes, string $content, string $colorClass): string {
        return '<button type="button" class="btn btn-link p-0 text-start text-decoration-none ' . $colorClass . ' ' . $class . '" ' . $attributes . '>' . $content . '</button>';
    };

    foreach ($rows as $index => $row) {
        $id   = (int) $row['id_clinical_impression'];
        $attr = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';

        // Opsi dropdown sesuai izin
        $options = [];
        if ($canDetail) {
            $options[] = '<li><button type="button" class="dropdown-item modal_detail" data-id="' . $id . '"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Detail</button></li>';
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

        // No.RM -> detail pasien; Tgl.Kunjungan -> detail kunjungan (K9)
        $noRm = clinicalImpressionResumeTruncate($row['noMedicalRecord']);
        $noRmCell = $canPatient ? $linkButton('modal_detail_pasien', 'data-patient-id="' . (int) $row['patientId'] . '"', $noRm, 'text-primary') : $noRm;
        $visitDate = clinicalImpressionResumeEscape(clinicalImpressionResumeFormatDate($row['registrationDatetime']));
        $visitCell = $canEncounter ? $linkButton('modal_detail_kunjungan', 'data-encounter-id="' . (int) $row['encounterId'] . '"', $visitDate, 'text-primary') : $visitDate;

        $satusehatId = trim((string) ($row['SatuSehatCode'] ?? ''));
        if ($satusehatId === '') {
            // Belum terkirim: badge Kirim membuka modal persiapan pengiriman (izin update)
            $satusehatCell = $canEdit
                ? '<button type="button" class="badge text-bg-warning border-0 modal_kirim" data-id="' . $id . '"><i class="bi bi-send me-1" aria-hidden="true"></i>Kirim</button>'
                : '-';
        } elseif ($canDetail) {
            $satusehatCell = $linkButton('modal_detail_satusehat', 'data-id="' . $id . '"', clinicalImpressionResumeTruncate($satusehatId), 'text-success');
        } else {
            $satusehatCell = '<span class="text-success">' . clinicalImpressionResumeTruncate($satusehatId) . '</span>';
        }

        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td>' . $noRmCell . '</td>
            <td>' . clinicalImpressionResumeTruncate($row['patientName']) . '</td>
            <td>' . $visitCell . '</td>
            <td>' . clinicalImpressionResumeTruncate($row['personelName']) . '</td>
            <td>' . clinicalImpressionResumeTruncate($row['clinical_impression_name']) . '</td>
            <td>' . $satusehatCell . '</td>
            <td>' . clinicalImpressionResumeStatusBadge($row['status']) . '</td>
            <td class="text-center">' . $optionCell . '</td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[Clinical Impression Resume table] ' . $exception->getMessage());
    echo '<tr><td colspan="9" class="text-center text-danger">Gagal memuat data clinical impression.</td></tr>';
}
