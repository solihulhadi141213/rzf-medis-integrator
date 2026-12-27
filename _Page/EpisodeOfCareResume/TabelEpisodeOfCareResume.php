<?php
/**
 * TabelEpisodeOfCareResume.php
 * Menampilkan baris tabel episode of care pasien beserta metadata paginasi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!eocResumeHasAccess('List Episode Of Care')) {
    echo '<tr><td colspan="10" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Query ----------
[$whereSql, $params] = eocResumeBuildFilter($_POST);
$orderSql = eocResumeBuildOrder($_POST);
$limit = min(500, max(1, (int) eocResumeInput('batas') ?: 10));
$page  = max(1, (int) eocResumeInput('page_filter'));

// ---------- Query Database ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*)' . eocResumeJoinSql() . $whereSql);
    $countStmt->execute($params);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = max(1, (int) ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT c.episodeOfCareId, c.patientId, c.encounterId, c.satuSehatCode, c.episodeOfCareStatus,
                p.noMedicalRecord, p.name AS patientName, e.registrationDatetime,
                d.icdCode, d.icdDescription,
                r.EpisodeOfCareReferenceId AS referenceId,
                COALESCE(r.EpisodeOfCareReferenceName, c.episodeOfCareTypeName) AS referenceName,
                COALESCE(m.name, c.medicalPersonelName) AS personelName'
        . eocResumeJoinSql() . $whereSql . $orderSql . '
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
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="10" class="text-center text-muted py-4">Data episode of care tidak ditemukan.</td></tr>';
        exit;
    }

    // ---------- Hak akses ----------
    $canDetail    = eocResumeHasAccess('Detail Episode Of Care');
    $canEdit      = eocResumeHasAccess('Update Episode Of Care');
    $canDelete    = eocResumeHasAccess('Delete Episode Of Care');
    $canPatient   = eocResumeHasAccess('List Patient');                     // detail pasien memakai fitur Pasien
    $canEncounter = eocResumeHasAccess('Detail Encounter');                 // detail kunjungan memakai fitur Kunjungan
    $canReference = eocResumeHasAccess('List Episode Of Care Reference');   // detail referensi memakai fitur Episode Perawatan

    // Tombol teks (tampil seperti tautan) untuk membuka modal
    $linkButton = static function (string $class, string $attributes, string $content, string $colorClass): string {
        return '<button type="button" class="btn btn-link p-0 text-start text-decoration-none ' . $colorClass . ' ' . $class . '" ' . $attributes . '>' . $content . '</button>';
    };

    foreach ($rows as $index => $row) {
        $id   = (int) $row['episodeOfCareId'];
        $attr = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';

        // Opsi dropdown sesuai izin
        $options = [];
        if ($canDetail) {
            $options[] = '<li><button type="button" class="dropdown-item modal_detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</button></li>';
        }
        if ($canEdit) {
            $options[] = '<li><button type="button" class="dropdown-item modal_edit" data-id="' . $id . '"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit</button></li>';
            $options[] = '<li><button type="button" class="dropdown-item modal_kunjungan" data-id="' . $id . '"><i class="bi bi-link-45deg me-1" aria-hidden="true"></i>Encounter</button></li>';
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

        // No.RM -> detail pasien; Tgl.Kunjungan -> detail kunjungan awal; Episode Of Care -> detail referensi
        $noRm = eocResumeTruncate($row['noMedicalRecord']);
        $noRmCell = $canPatient ? $linkButton('modal_detail_pasien', 'data-patient-id="' . (int) $row['patientId'] . '"', $noRm, 'text-primary') : $noRm;
        $visitDate = eocResumeEscape(eocResumeFormatDate($row['registrationDatetime']));
        $visitCell = $canEncounter ? $linkButton('modal_detail_kunjungan', 'data-encounter-id="' . (int) $row['encounterId'] . '"', $visitDate, 'text-primary') : $visitDate;
        $reference = eocResumeTruncate($row['referenceName']);
        $referenceCell = ($canReference && !empty($row['referenceId']))
            ? $linkButton('modal_detail_referensi', 'data-reference-id="' . (int) $row['referenceId'] . '"', $reference, 'text-primary')
            : $reference;

        $episodeId = trim((string) ($row['satuSehatCode'] ?? ''));
        if ($episodeId === '') {
            // Belum terkirim: badge Kirim membuka modal persiapan pengiriman (izin update)
            $episodeCell = $canEdit
                ? '<button type="button" class="badge text-bg-warning border-0 modal_kirim" data-id="' . $id . '"><i class="bi bi-send me-1" aria-hidden="true"></i>Kirim</button>'
                : '-';
        } elseif ($canDetail) {
            $episodeCell = $linkButton('modal_detail_satusehat', 'data-id="' . $id . '"', eocResumeTruncate($episodeId), 'text-success');
        } else {
            $episodeCell = '<span class="text-success">' . eocResumeTruncate($episodeId) . '</span>';
        }

        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td>' . $noRmCell . '</td>
            <td>' . eocResumeTruncate($row['patientName']) . '</td>
            <td>' . $visitCell . '</td>
            <td>' . eocResumeTruncate($row['icdDescription']) . '</td>
            <td>' . $referenceCell . '</td>
            <td>' . eocResumeTruncate($row['personelName']) . '</td>
            <td>' . $episodeCell . '</td>
            <td>' . eocResumeStatusBadge($row['episodeOfCareStatus']) . '</td>
            <td class="text-center">' . $optionCell . '</td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[EOC Resume table] ' . $exception->getMessage());
    echo '<tr><td colspan="10" class="text-center text-danger">Gagal memuat data episode of care.</td></tr>';
}
