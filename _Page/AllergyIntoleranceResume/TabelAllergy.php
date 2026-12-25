<?php
/**
 * TabelAllergy.php
 * Menampilkan baris tabel data alergi pasien beserta metadata paginasi.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!allergyHasAccess('List Allergy')) {
    echo '<tr><td colspan="11" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Parameter Query ----------
[$whereSql, $params] = allergyBuildFilter($_POST);
$orderSql = allergyBuildOrder($_POST);
$limit = min(500, max(1, (int) allergyInput('batas') ?: 10));
$page  = max(1, (int) allergyInput('page_filter'));

// ---------- Query Database ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*)' . allergyJoinSql() . $whereSql);
    $countStmt->execute($params);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = max(1, (int) ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        'SELECT a.allergyId, a.patientId, a.encounterId, a.satuSehatCode, a.allergenCategory, a.allergenName, a.clinicalStatus, a.verificationStatus,
                p.noMedicalRecord, p.name AS patientName, e.registrationDatetime, m.name AS medicalPersonelName'
        . allergyJoinSql() . $whereSql . $orderSql . '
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
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="11" class="text-center text-muted py-4">Data alergi tidak ditemukan.</td></tr>';
        exit;
    }

    // ---------- Hak akses (detail mengikuti izin List karena tidak ada izin Detail Allergy) ----------
    $canUpdate = allergyHasAccess('Update Allergy');
    $canDelete = allergyHasAccess('Delete Allergy');
    $canPatient   = allergyHasAccess('List Patient');     // detail pasien memakai fitur Pasien
    $canEncounter = allergyHasAccess('Detail Encounter'); // detail kunjungan memakai fitur Kunjungan

    // Tombol teks (tampil seperti tautan) untuk membuka modal
    $linkButton = static function (string $class, string $attributes, string $content, string $extraClass = 'text-primary'): string {
        return '<button type="button" class="btn btn-link p-0 text-start text-decoration-none ' . $extraClass . ' ' . $class . '" ' . $attributes . '>' . $content . '</button>';
    };

    foreach ($rows as $index => $row) {
        $id   = (int) $row['allergyId'];
        $attr = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';

        // Opsi dropdown sesuai izin
        $options = '<li><button type="button" class="dropdown-item modal_detail" data-id="' . $id . '"><i class="bi bi-eye me-1" aria-hidden="true"></i>Detail</button></li>';
        if ($canUpdate) {
            $options .= '<li><button type="button" class="dropdown-item modal_edit" data-id="' . $id . '"><i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Edit</button></li>';
        }
        if ($canDelete) {
            $options .= '<li><hr class="dropdown-divider"></li>'
                . '<li><button type="button" class="dropdown-item text-danger modal_hapus" data-id="' . $id . '"><i class="bi bi-trash3 me-1" aria-hidden="true"></i>Hapus</button></li>';
        }

        // ID Allergy (hijau) membuka detail resource AllergyIntolerance SATUSEHAT
        $satusehatCode = trim((string) ($row['satuSehatCode'] ?? ''));
        $satusehatCell = $satusehatCode !== ''
            ? $linkButton('modal_detail_satusehat', 'data-id="' . $id . '"', allergyTruncate($satusehatCode), 'text-success')
            : '-';

        // No.RM membuka detail pasien; Tgl Kunjungan membuka detail kunjungan
        $noRm = allergyTruncate($row['noMedicalRecord']);
        $noRmCell = $canPatient ? $linkButton('modal_detail_pasien', 'data-patient-id="' . (int) $row['patientId'] . '"', $noRm) : $noRm;
        $visitDate = allergyEscape(allergyFormatDate($row['registrationDatetime'], 'd/m/Y H:i'));
        $visitCell = ($canEncounter && !empty($row['encounterId']))
            ? $linkButton('modal_detail_kunjungan', 'data-encounter-id="' . (int) $row['encounterId'] . '"', $visitDate)
            : $visitDate;

        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td>' . $noRmCell . '</td>
            <td>' . allergyTruncate($row['patientName']) . '</td>
            <td>' . $visitCell . '</td>
            <td>' . allergyTruncate($row['medicalPersonelName']) . '</td>
            <td>' . allergyTruncate($row['allergenCategory']) . '</td>
            <td>' . allergyTruncate($row['allergenName']) . '</td>
            <td class="text-center">' . allergyClinicalBadge($row['clinicalStatus']) . '</td>
            <td class="text-center">' . allergyVerificationBadge($row['verificationStatus']) . '</td>
            <td>' . $satusehatCell . '</td>
            <td class="text-center">
                <div class="dropdown">
                    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="dropdown" aria-label="Opsi"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">' . $options . '</ul>
                </div>
            </td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[Allergy table] ' . $exception->getMessage());
    echo '<tr><td colspan="11" class="text-center text-danger">Gagal memuat data alergi.</td></tr>';
}
