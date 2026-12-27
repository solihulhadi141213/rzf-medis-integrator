<?php
/**
 * TabelImunisasi.php
 * Menampilkan baris tabel imunisasi pasien beserta metadata paginasi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!imunisasiHasAccess('List Imunisasi')) {
    echo '<tr><td colspan="10" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Query ----------
[$whereSql, $params] = imunisasiBuildFilter($_POST);
$orderSql = imunisasiBuildOrder($_POST);
$limit = min(500, max(1, (int) imunisasiInput('batas') ?: 10));
$page  = max(1, (int) imunisasiInput('page_filter'));

// ---------- Query Database ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*)' . imunisasiJoinSql() . $whereSql);
    $countStmt->execute($params);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = max(1, (int) ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT i.id_imunisasi, i.patientId, i.encounterId, i.id_immunization, i.tanggal_pemberian, i.status_imunisasi,
                p.noMedicalRecord, p.name AS patientName, e.registrationDatetime,
                r.id_imunisasi_referensi AS referenceId,
                COALESCE(r.nama_vaksin, i.nama_vaksin) AS vaccineName,
                COALESCE(m.name, i.MedicalPersonelName) AS personelName'
        . imunisasiJoinSql() . $whereSql . $orderSql . '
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
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="10" class="text-center text-muted py-4">Data imunisasi tidak ditemukan.</td></tr>';
        exit;
    }

    // ---------- Hak akses ----------
    $canDetail    = imunisasiHasAccess('Detail Imunisasi');
    $canEdit      = imunisasiHasAccess('Edit Imunisasi');
    $canDelete    = imunisasiHasAccess('Hapus Imunisasi');
    $canPatient   = imunisasiHasAccess('List Patient');               // detail pasien memakai fitur Pasien
    $canEncounter = imunisasiHasAccess('Detail Encounter');           // detail kunjungan memakai fitur Kunjungan
    $canReference = imunisasiHasAccess('Detail Imunisasi Reference'); // detail vaksin memakai fitur Referensi Imunisasi (K14)

    // Tombol teks (tampil seperti tautan) untuk membuka modal
    $linkButton = static function (string $class, string $attributes, string $content, string $colorClass): string {
        return '<button type="button" class="btn btn-link p-0 text-start text-decoration-none ' . $colorClass . ' ' . $class . '" ' . $attributes . '>' . $content . '</button>';
    };

    foreach ($rows as $index => $row) {
        $id   = (int) $row['id_imunisasi'];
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

        // No.RM -> detail pasien; Tgl.Kunjungan -> detail kunjungan; Nama Vaksin -> detail referensi imunisasi
        $noRm = imunisasiTruncate($row['noMedicalRecord']);
        $noRmCell = $canPatient ? $linkButton('modal_detail_pasien', 'data-patient-id="' . (int) $row['patientId'] . '"', $noRm, 'text-primary') : $noRm;
        $visitDate = imunisasiEscape(imunisasiFormatDate($row['registrationDatetime']));
        $visitCell = $canEncounter ? $linkButton('modal_detail_kunjungan', 'data-encounter-id="' . (int) $row['encounterId'] . '"', $visitDate, 'text-primary') : $visitDate;
        $vaccine = imunisasiTruncate($row['vaccineName']);
        $vaccineCell = ($canReference && !empty($row['referenceId']))
            ? $linkButton('modal_detail_vaksin', 'data-reference-id="' . (int) $row['referenceId'] . '"', $vaccine, 'text-primary')
            : $vaccine;

        $immunizationId = trim((string) ($row['id_immunization'] ?? ''));
        if ($immunizationId === '') {
            // Belum terkirim: badge Kirim membuka modal persiapan pengiriman (izin edit)
            $immunizationCell = $canEdit
                ? '<button type="button" class="badge text-bg-warning border-0 modal_kirim" data-id="' . $id . '"><i class="bi bi-send me-1" aria-hidden="true"></i>Kirim</button>'
                : '-';
        } elseif ($canDetail) {
            $immunizationCell = $linkButton('modal_detail_satusehat', 'data-id="' . $id . '"', imunisasiTruncate($immunizationId), 'text-success');
        } else {
            $immunizationCell = '<span class="text-success">' . imunisasiTruncate($immunizationId) . '</span>';
        }

        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td>' . $noRmCell . '</td>
            <td>' . imunisasiTruncate($row['patientName']) . '</td>
            <td>' . $visitCell . '</td>
            <td>' . imunisasiEscape(imunisasiFormatDate($row['tanggal_pemberian'])) . '</td>
            <td>' . $vaccineCell . '</td>
            <td>' . imunisasiTruncate($row['personelName']) . '</td>
            <td>' . $immunizationCell . '</td>
            <td>' . imunisasiStatusBadge($row['status_imunisasi']) . '</td>
            <td class="text-center">' . $optionCell . '</td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[Imunisasi table] ' . $exception->getMessage());
    echo '<tr><td colspan="10" class="text-center text-danger">Gagal memuat data imunisasi.</td></tr>';
}
