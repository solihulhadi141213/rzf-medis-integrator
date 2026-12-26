<?php
/**
 * CetakGeneralConsentResume.php
 * Halaman cetak dokumen General Consent (dibuka pada tab baru dari modal detail):
 * kop fasilitas kesehatan, data pasien dan kunjungan, pernyataan, penanggung jawab, dan tanda tangan.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
if (!patientHasAccess('Detail General Consent Resume')) {
    http_response_code(403);
    exit('Access denied.');
}
$id = consentPostId('id', $_GET);
$data = null;
try {
    $data = $id > 0 ? consentGetRecord($id) : null;
} catch (Throwable $exception) {
    error_log('[General Consent print] ' . $exception->getMessage());
}
if (!$data) {
    http_response_code(404);
    exit('The General Consent document was not found.');
}

// ---------- Kop: profil fasilitas kesehatan dari pengaturan aktif ----------
require __DIR__ . '/../../_Config/SettingGeneral.php';
$logoName = basename(str_replace('\\', '/', trim((string) ($logo_square ?? ''))));
if ($logoName === '' || !is_file(__DIR__ . '/../../Storage/Img/logo/' . $logoName)) {
    $logoName = 'Default.png';
}
$contactParts = [];
if (trim((string) $hospital_contact) !== '') {
    $contactParts[] = 'Telp : ' . trim((string) $hospital_contact);
}
if (trim((string) $hospital_email) !== '') {
    $contactParts[] = 'Email : ' . trim((string) $hospital_email);
}

// ---------- Nilai tampilan ----------
$destination = encounterDestinations()[(string) $data['destination']] ?? null;
$text = static fn($value): string => consentText($value);
$identityRows = [
    'No. RM'              => $text($data['noMedicalRecord']),
    'Nama Pasien'         => $text($data['patientName']),
    'NIK'                 => $text($data['patientNik']),
    'Gender'              => patientEscape(patientGenderLabel($data['patientGender'])),
    'Tanggal Lahir'       => patientEscape(patientFormatDate($data['patientBirthDate'])),
    'No. Registrasi'      => $text($data['EncounterCode']),
    'Jenis Kunjungan'     => patientEscape($destination ? $destination[0] : '-'),
    'Tanggal Pendaftaran' => patientEscape(patientFormatDateTime($data['registrationDatetime'], 'd/m/Y H:i')),
    'ID Encounter'        => $text($data['encounterIhs']),
    'Metode Consent'      => $text($data['metode_consent']),
    'Policy Rule'         => $text(strtoupper((string) $data['policy_rule'])),
];
$signerRows = [
    'Jenis Penanggung Jawab' => $text($data['penandatangan_tipe']),
    'Nama Lengkap'           => $text($data['penandatangan_nama']),
    'NIK / KTP'              => $text($data['penandatangan_nik']),
];
$renderRows = static function (array $rows): void {
    echo '<table class="gc-doc-table"><tbody>';
    foreach ($rows as $label => $value) {
        echo '<tr><td class="gc-doc-label">' . patientEscape($label) . '</td><td class="gc-doc-colon">:</td><td>' . $value . '</td></tr>';
    }
    echo '</tbody></table>';
};
$printedAt = patientFormatDateTime(gmdate('Y-m-d H:i:s'), 'd/m/Y H:i:s');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>General Consent - <?= patientEscape($data['noMedicalRecord']) ?></title>
    <link rel="stylesheet" href="../../node_modules/bootstrap/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../node_modules/bootstrap-icons/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../../assets/fonts/fonts.css?v=2">
    <link rel="stylesheet" href="../../assets/css/main.css?v=37">
</head>
<body class="gc-print-page">
    <main class="gc-doc">
        <div class="d-flex justify-content-end mb-3 d-print-none">
            <button type="button" class="btn btn-simpan btn-rounded" id="ButtonPrint"><i class="bi bi-printer me-1" aria-hidden="true"></i>Cetak</button>
        </div>

        <!-- ========== Kop ========== -->
        <header class="gc-doc-header">
            <img src="../../Storage/Img/logo/<?= rawurlencode($logoName) ?>" alt="Logo <?= patientEscape($hospital_name) ?>" class="gc-doc-logo">
            <div class="gc-doc-identity">
                <div class="gc-doc-hospital"><?= patientEscape($hospital_name) ?></div>
                <?php if (trim((string) $hospital_address) !== ''): ?>
                    <div><?= patientEscape($hospital_address) ?></div>
                <?php endif; ?>
                <?php if ($contactParts): ?>
                    <div><?= patientEscape(implode(' | ', $contactParts)) ?></div>
                <?php endif; ?>
            </div>
        </header>

        <h1 class="gc-doc-title">GENERAL CONSENT / PERSETUJUAN UMUM</h1>

        <!-- ========== Pasien dan Kunjungan ========== -->
        <?php $renderRows($identityRows); ?>

        <!-- ========== Pernyataan ========== -->
        <h2 class="gc-doc-section">Pernyataan / Persetujuan</h2>
        <ol class="gc-doc-statements">
            <?php foreach (consentStoredStatements($data['pernyataan_pasien']) as $statement): ?>
                <li><?= patientEscape($statement) ?></li>
            <?php endforeach; ?>
        </ol>

        <!-- ========== Penanggung Jawab ========== -->
        <h2 class="gc-doc-section">Penanggung Jawab</h2>
        <?php $renderRows($signerRows); ?>

        <!-- ========== Tanda Tangan (tanpa garis pinggir) ========== -->
        <div class="gc-doc-signatures">
            <?php foreach ([
                ['Penanggung Jawab', 'penandatangan_ttd', 'penandatangan_nama'],
                ['Petugas Pemberi Edukasi', 'petugas_edukasi_ttd', 'petugas_edukasi_nama'],
            ] as [$caption, $signatureField, $nameField]): ?>
                <div class="gc-doc-signature">
                    <div><?= patientEscape($caption) ?></div>
                    <div class="gc-doc-signature-space">
                        <?= consentSignatureImage($data[$signatureField] ?? '', 'Tanda tangan ' . $caption) ?>
                    </div>
                    <div class="fw-bold"><?= $text($data[$nameField]) ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <p class="gc-doc-footer">Dokumen ini dicetak otomatis oleh sistem pada <?= patientEscape($printedAt) ?></p>
    </main>
    <script src="CetakGeneralConsentResume.js"></script>
</body>
</html>
