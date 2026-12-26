<?php
/**
 * TabelGeneralConsentResume.php
 * Menampilkan baris data kunjungan beserta status dokumen General Consent-nya, dengan filter dan paging.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('List General Consent Resume')) {
    echo '<tr><td colspan="10" class="text-center text-danger">Sesi berakhir atau akses ditolak.</td></tr>';
    exit;
}

// ---------- Peta kolom urutan dan pencarian (mengacu pada kolom tabel) ----------
$columns = [
    'noMedicalRecord'      => 'p.noMedicalRecord',
    'name'                 => 'p.name',
    'registrationDatetime' => 'e.registrationDatetime',
    'destination'          => 'e.destination',
    'petugas'              => 'gc.petugas_edukasi_nama',
    'penandatangan'        => 'gc.penandatangan_nama',
    'id_consent'           => 'gc.id_consent',
    'status'               => 'gc.status',
];
$searchFields = [
    'noMedicalRecord' => 'p.noMedicalRecord',
    'name'            => 'p.name',
    'destination'     => 'e.destination',
    'petugas'         => 'gc.petugas_edukasi_nama',
    'penandatangan'   => 'gc.penandatangan_nama',
    'id_consent'      => 'gc.id_consent',
];
// Satu kunjungan satu dokumen; subquery menjaga tabel tetap satu baris per kunjungan
$fromSql = ' FROM encounter AS e
    INNER JOIN patient AS p ON p.patientId = e.patientId
    LEFT JOIN general_consent AS gc ON gc.id_general_consent = (
        SELECT MAX(x.id_general_consent) FROM general_consent AS x WHERE x.encounterId = e.encounterId
    )';

// ---------- Ambil Input ----------
$text = static function (string $key, string $default = ''): string {
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
};
$keywordBy = $text('keyword_by');
$keyword   = mb_substr($text('keyword'), 0, 255, 'UTF-8');
$orderBy   = $columns[$text('OrderBy')] ?? 'e.encounterId';
$direction = strtoupper($text('ShortBy', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
$limitInput = filter_var($_POST['batas'] ?? 10, FILTER_VALIDATE_INT);
$pageInput  = filter_var($_POST['page_filter'] ?? 1, FILTER_VALIDATE_INT);
$limit = min(500, max(1, $limitInput === false ? 10 : $limitInput));
$page  = max(1, $pageInput === false ? 1 : $pageInput);

// ---------- Susun kondisi ----------
$where = [];
$parameters = [];
if ($keyword !== '') {
    $keywordValue = '%' . mb_strtolower($keyword, 'UTF-8') . '%';
    if ($keywordBy !== '' && isset($searchFields[$keywordBy])) {
        $where[] = 'LOWER(COALESCE(' . $searchFields[$keywordBy] . ", '')) LIKE :keyword";
        $parameters[':keyword'] = $keywordValue;
    } else {
        $parts = [];
        foreach ($searchFields as $index => $field) {
            $parameterName = ':search_' . $index;
            $parts[] = 'LOWER(COALESCE(' . $field . ", '')) LIKE " . $parameterName;
            $parameters[$parameterName] = $keywordValue;
        }
        $where[] = '(' . implode(' OR ', $parts) . ')';
    }
}
// Keadaan dokumen (kolom Opsi): belum dibuat, belum ditandatangani pihak pasien, atau lengkap
$documentFilter = $text('document_status');
if ($documentFilter === 'none') {
    $where[] = 'gc.id_general_consent IS NULL';
} elseif ($documentFilter === 'unsigned') {
    $where[] = "gc.id_general_consent IS NOT NULL AND COALESCE(gc.penandatangan_ttd, '') = ''";
} elseif ($documentFilter === 'signed') {
    $where[] = "COALESCE(gc.penandatangan_ttd, '') <> ''";
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

// ---------- Proses Database ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
    $countStmt->execute($parameters);
    $total  = (int) $countStmt->fetchColumn();
    $pages  = max(1, (int) ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $stmt = $Conn->prepare(
        "SELECT e.encounterId, e.registrationDatetime, e.destination,
                p.patientId, p.noMedicalRecord, p.name, gc.id_consent,
                gc.id_general_consent, gc.petugas_edukasi_nama, gc.penandatangan_nama, gc.status,
                (COALESCE(gc.penandatangan_ttd, '') <> '') AS signerSigned"
        . $fromSql . $whereSql
        . ' ORDER BY ' . $orderBy . ' ' . $direction . ', e.encounterId DESC LIMIT :limit OFFSET :offset'
    );
    foreach ($parameters as $name => $value) {
        $stmt->bindValue($name, $value, PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        echo '<tr data-page-count="' . $pages . '" data-current-page="' . $page . '"><td colspan="10" class="text-center text-muted py-4">Data kunjungan tidak ditemukan.</td></tr>';
        exit;
    }

    // ---------- Hak akses ----------
    $canCreate = patientHasAccess('Creat General Consent Resume');
    $canUpdate = patientHasAccess('Update General Consent Resume');
    $canDetail = patientHasAccess('Detail General Consent Resume');
    $canPatient   = patientHasAccess('List Patient');     // detail pasien memakai fitur Pasien
    $canEncounter = patientHasAccess('Detail Encounter'); // detail kunjungan memakai fitur Kunjungan
    $linkButton = static function (string $class, string $attributes, string $content, string $extraClass = 'text-primary'): string {
        return '<button type="button" class="btn btn-link p-0 text-start text-decoration-none ' . $extraClass . ' ' . $class . '" ' . $attributes . '>' . $content . '</button>';
    };
    $destinations = encounterDestinations();

    foreach ($rows as $index => $row) {
        $attr = $index === 0 ? ' data-page-count="' . $pages . '" data-current-page="' . $page . '"' : '';
        $consentId = (int) ($row['id_general_consent'] ?? 0);

        // Opsi: Buat (belum ada dokumen), Lengkapi (belum ditandatangani pihak pasien), Detail (lengkap)
        if ($consentId < 1) {
            $option = $canCreate
                ? '<button type="button" class="btn btn-sm btn-primary gc-create" data-encounter-id="' . (int) $row['encounterId'] . '"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Buat</button>'
                : '-';
        } elseif ((int) $row['signerSigned'] !== 1) {
            $option = $canUpdate
                ? '<button type="button" class="btn btn-sm btn-warning gc-sign" data-id="' . $consentId . '"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Lengkapi</button>'
                : ($canDetail ? '<button type="button" class="btn btn-sm btn-success gc-detail" data-id="' . $consentId . '"><i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>Detail</button>' : '-');
        } else {
            $option = $canDetail
                ? '<button type="button" class="btn btn-sm btn-success gc-detail" data-id="' . $consentId . '"><i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>Detail</button>'
                : '-';
        }

        // No.RM membuka detail pasien; Tgl Kunjungan membuka detail kunjungan
        $noRm = consentTruncate($row['noMedicalRecord']);
        $noRmCell = $canPatient ? $linkButton('gc-patient-detail', 'data-patient-id="' . (int) $row['patientId'] . '"', $noRm) : $noRm;
        $visitDate = patientEscape(patientFormatDateTime($row['registrationDatetime'], 'd/m/Y H:i T'));
        $visitCell = $canEncounter ? $linkButton('gc-encounter-detail', 'data-encounter-id="' . (int) $row['encounterId'] . '"', $visitDate) : $visitDate;

        // ID Consent: terisi (hijau) membuka detail SATUSEHAT; kosong menjadi badge Kirim
        $consentCode = trim((string) ($row['id_consent'] ?? ''));
        if ($consentId < 1) {
            $consentCell = '-';
        } elseif ($consentCode !== '') {
            $consentCell = $canDetail ? $linkButton('gc-satusehat-detail', 'data-id="' . $consentId . '"', consentTruncate($consentCode), 'text-success') : consentTruncate($consentCode);
        } else {
            $consentCell = $canUpdate
                ? '<button type="button" class="badge text-bg-warning border-0 gc-send" data-id="' . $consentId . '"><i class="bi bi-send me-1" aria-hidden="true"></i>Kirim</button>'
                : '<span class="badge text-bg-warning">Belum dikirim</span>';
        }

        $destination = $destinations[$row['destination']] ?? null;
        $destinationCell = $destination
            ? '<span class="badge text-bg-light border" title="' . patientEscape($destination[1]) . '">' . patientEscape($row['destination']) . '</span> <small class="text-muted">' . patientEscape($destination[0]) . '</small>'
            : '-';

        echo '<tr' . $attr . '>
            <td class="text-center">' . ($offset + $index + 1) . '</td>
            <td>' . $noRmCell . '</td>
            <td>' . consentTruncate($row['name']) . '</td>
            <td>' . $visitCell . '</td>
            <td>' . $destinationCell . '</td>
            <td>' . consentTruncate($row['petugas_edukasi_nama']) . '</td>
            <td>' . consentTruncate($row['penandatangan_nama']) . '</td>
            <td>' . $consentCell . '</td>
            <td class="text-center">' . consentStatusBadge($row['status']) . '</td>
            <td class="text-center">' . $option . '</td>
        </tr>';
    }
} catch (Throwable $exception) {
    error_log('[General Consent table] ' . $exception->getMessage());
    echo '<tr><td colspan="10" class="text-center text-danger">Gagal memuat data General Consent.</td></tr>';
}
