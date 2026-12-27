<?php
/**
 * FormKirimImunisasi.php
 * Isi modal persiapan kirim imunisasi ke SATUSEHAT: ringkasan data lokal, parameter resource Immunization
 * yang akan dikirim, dan hasil pemeriksaan kelengkapan. Tombol kirim hanya aktif bila data lengkap.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = imunisasiLoadForFragment('Edit Imunisasi');
$missing = imunisasiMissing($data);
if (trim((string) ($data['id_immunization'] ?? '')) !== '') {
    array_unshift($missing, 'This record already has an Immunization ID. Use the edit form to update it on SATUSEHAT.');
}
$resource = imunisasiResource($data, imunisasiActiveOrganizationId());
$codingText = static function (array $item): string {
    return trim(($item['system'] ?? '') . ' | ' . ($item['code'] ?? '') . (($item['display'] ?? '') !== '' ? ' - ' . $item['display'] : ''), ' |');
};
$rows = [
    ['identifier[0]', $resource['identifier'][0]['system'] . ' | ' . $resource['identifier'][0]['value'], 'Organization ID kredensial aktif dan ID imunisasi lokal'],
    ['status', $resource['status'], 'Status imunisasi'],
];
foreach ($resource['vaccineCode']['coding'] as $index => $item) {
    $rows[] = ['vaccineCode.coding[' . $index . ']', $codingText($item), $item['system'] === imunisasiKfaSystem() ? 'Kode KFA referensi imunisasi' : 'Kode CVX referensi imunisasi'];
}
$rows[] = ['vaccineCode.text', $resource['vaccineCode']['text'], 'Nama vaksin'];
$rows[] = ['patient.reference', $resource['patient']['reference'], 'ID IHS pasien'];
$rows[] = ['encounter.reference', $resource['encounter']['reference'], 'ID Encounter kunjungan'];
$rows[] = ['occurrenceDateTime', $resource['occurrenceDateTime'], 'Waktu pemberian (UTC)'];
$rows[] = ['recorded', $resource['recorded'], 'Waktu pencatatan (UTC)'];
$rows[] = ['primarySource', 'true', 'Dicatat langsung oleh fasilitas kesehatan'];
if (isset($resource['lotNumber'])) {
    $rows[] = ['lotNumber', $resource['lotNumber'], 'Nomor batch'];
}
if (isset($resource['expirationDate'])) {
    $rows[] = ['expirationDate', $resource['expirationDate'], 'Tanggal kedaluwarsa'];
}
if (isset($resource['site'])) {
    $rows[] = ['site.coding[0]', $codingText($resource['site']['coding'][0]), 'Body site tersimpan'];
}
if (isset($resource['performer'])) {
    $rows[] = ['performer[0].actor', $resource['performer'][0]['actor']['reference'] . ' (' . $resource['performer'][0]['actor']['display'] . ')', 'ID Practitioner tenaga medis'];
}
$rows[] = ['performer[0].function', 'Dipilih pada form di bawah (AP/OP)', 'Peran tenaga medis'];
$rows[] = ['reasonCode', 'Dipilih pada form di bawah', 'Kategori imunisasi (dan waktu pemberian untuk imunisasi rutin)'];
if (isset($resource['note'])) {
    $rows[] = ['note[0].text', $resource['note'][0]['text'], 'Catatan'];
}
if (isset($resource['protocolApplied'])) {
    $rows[] = ['protocolApplied[0].doseNumberPositiveInt', (string) $resource['protocolApplied'][0]['doseNumberPositiveInt'], 'Dosis ke'];
}
?>
<input type="hidden" name="id_imunisasi" value="<?= (int) $data['id_imunisasi'] ?>">
<div class="imunisasi-send-state d-none" data-ready="<?= $missing ? '0' : '1' ?>"></div>
<?php imunisasiRenderSummary($data); ?>
<?php imunisasiRenderSection('Parameter yang Dikirim'); ?>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-2">
        <thead class="table-light">
            <tr><th scope="col">Elemen</th><th scope="col">Nilai</th><th scope="col">Sumber Data</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as [$element, $value, $source]): ?>
                <tr>
                    <td><code><?= imunisasiEscape($element) ?></code></td>
                    <td class="text-break"><?= imunisasiText($value) ?></td>
                    <td><small class="text-muted"><?= imunisasiEscape($source) ?></small></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<details class="mb-1">
    <summary class="small text-muted">Resource lengkap (<code>POST /fhir-r4/v1/Immunization</code>, tanpa peran tenaga medis dan kategori imunisasi)</summary>
    <pre class="bg-light border rounded p-2 small mb-0 mt-2 gc-response-pre"><?= imunisasiEscape(json_encode($resource, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?></pre>
</details>
<?php if (!$missing): ?>
    <?php imunisasiRenderSection('Pilihan Pengiriman'); ?>
    <div class="imunisasi-send-options">
        <?php imunisasiRenderSendOptions('send'); ?>
    </div>
<?php endif; ?>
<?php imunisasiRenderSection('Kelengkapan Data'); ?>
<?php if ($missing): ?>
    <div class="alert alert-danger mb-0">
        <small>Data belum layak dikirim ke SATUSEHAT. Lengkapi data berikut:</small>
        <ul class="mb-0 mt-1 small">
            <?php foreach ($missing as $message): ?>
                <li><?= imunisasiEscape($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php else: ?>
    <div class="alert alert-success mb-0"><small>Data lengkap dan siap dikirim ke SATUSEHAT.</small></div>
<?php endif; ?>
<?php exit; ?>
