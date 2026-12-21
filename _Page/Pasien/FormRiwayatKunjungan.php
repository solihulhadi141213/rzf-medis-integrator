<?php
/**
 * FormRiwayatKunjungan.php
 * Menampilkan riwayat kunjungan pasien dari tabel encounter, terbaru lebih dahulu.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Riwayat Kunjungan')) {
    http_response_code(403);
    exit('<div class="alert alert-danger">Access denied.</div>');
}

// ---------- Ambil Data ----------
$id = filter_var($_POST['patientId'] ?? '', FILTER_VALIDATE_INT);
try {
    $patientStmt = $Conn->prepare('SELECT noMedicalRecord, name FROM patient WHERE patientId = :id LIMIT 1');
    $patientStmt->execute([':id' => $id && $id > 0 ? (int)$id : 0]);
    $patient = $patientStmt->fetch(PDO::FETCH_ASSOC);
    if (!$patient) {
        http_response_code(404);
        exit('<div class="alert alert-danger">Patient was not found.</div>');
    }

    $stmt = $Conn->prepare(
        'SELECT e.EncounterCode, e.registrationDatetime, e.reasonForVisit, e.destination,
                e.status, e.satuSehatCode, pc.polyclinicName
         FROM encounter AS e
         LEFT JOIN polyclinic AS pc ON pc.polyclinicId = e.polyclinicId
         WHERE e.patientId = :id
         ORDER BY e.registrationDatetime DESC, e.encounterId DESC'
    );
    $stmt->execute([':id' => (int)$id]);
    $encounters = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $exception) {
    error_log('[Patient encounter history] ' . $exception->getMessage());
    http_response_code(500);
    exit('<div class="alert alert-danger">Unable to load the visit history.</div>');
}

// Label tujuan kunjungan (HL7 v3 ActCode)
$destinations = [
    'AMB'    => 'Rawat Jalan',
    'IMP'    => 'Rawat Inap',
    'EMER'   => 'IGD',
    'OBSENC' => 'Observasi',
    'VR'     => 'Virtual',
    'HH'     => 'Home Health',
];
?>
<div class="mb-3">
    <div class="small text-muted">Pasien</div>
    <div class="fw-semibold"><?= patientEscape($patient['noMedicalRecord']) ?> - <?= patientEscape($patient['name']) ?></div>
</div>
<?php if (!$encounters): ?>
    <div class="alert alert-info mb-0">Pasien belum memiliki riwayat kunjungan.</div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="text-center">No</th>
                    <th>Kode Kunjungan</th>
                    <th>Tanggal Daftar</th>
                    <th>Tujuan</th>
                    <th>Poliklinik</th>
                    <th>Alasan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($encounters as $index => $encounter): ?>
                    <tr>
                        <td class="text-center"><?= $index + 1 ?></td>
                        <td><?= patientEscape($encounter['EncounterCode']) ?></td>
                        <td class="text-nowrap"><?= patientEscape(patientFormatDateTime($encounter['registrationDatetime'], 'd/m/Y H:i T')) ?></td>
                        <td><?= patientEscape($destinations[$encounter['destination']] ?? $encounter['destination']) ?></td>
                        <td><?= patientEscape($encounter['polyclinicName'] ?: '-') ?></td>
                        <td><?= patientEscape($encounter['reasonForVisit']) ?></td>
                        <td><span class="badge text-bg-secondary"><?= patientEscape($encounter['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
