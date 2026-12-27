<?php
/**
 * FormKirimEpisodeOfCareResume.php
 * Isi modal persiapan kirim episode of care ke SATUSEHAT: ringkasan data lokal, parameter resource EpisodeOfCare
 * yang akan dikirim, dan hasil pemeriksaan kelengkapan. Tombol kirim hanya aktif bila data lengkap.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = eocResumeLoadForFragment('Update Episode Of Care');
$missing = eocResumeMissing($data);
if (trim((string) ($data['satuSehatCode'] ?? '')) !== '') {
    array_unshift($missing, 'This record already has an Episode Of Care ID. Use the edit form to update it on SATUSEHAT.');
}
$resource = eocResumeResource($data, eocResumeActiveOrganizationId());
$codingText = static function (array $item): string {
    return trim(($item['system'] ?? '') . ' | ' . ($item['code'] ?? '') . (($item['display'] ?? '') !== '' ? ' - ' . $item['display'] : ''), ' |');
};
$periodText = static fn(array $period): string => ($period['start'] ?? '-') . ' s/d ' . ($period['end'] ?? '-');
$rows = [
    ['identifier[0]', $resource['identifier'][0]['system'] . ' | ' . $resource['identifier'][0]['value'], 'Organization ID kredensial aktif dan kode lokal EOC'],
    ['status', $resource['status'], 'Status episode of care'],
    ['statusHistory[0]', $resource['statusHistory'][0]['status'] . ' (' . $periodText($resource['statusHistory'][0]['period']) . ')', 'Status saat ini dengan periode EOC (riwayat tidak disimpan lokal)'],
    ['type[0].coding[0]', $codingText($resource['type'][0]['coding'][0]), 'Tipe dari referensi episode of care'],
    ['diagnosis[0].condition', $resource['diagnosis'][0]['condition']['reference'] . ' (' . $resource['diagnosis'][0]['condition']['display'] . ')', 'ID Condition diagnosis kunjungan awal'],
    ['diagnosis[0].rank', '1', 'Diagnosis utama'],
    ['patient.reference', $resource['patient']['reference'], 'ID IHS pasien'],
    ['managingOrganization', $resource['managingOrganization']['reference'], 'Organization ID kredensial aktif'],
    ['period', $periodText($resource['period']), 'Tanggal mulai dan selesai'],
];
if (isset($resource['careManager'])) {
    $rows[] = ['careManager', $resource['careManager']['reference'] . ' (' . $resource['careManager']['display'] . ')', 'ID Practitioner tenaga medis'];
}
?>
<input type="hidden" name="episodeOfCareId" value="<?= (int) $data['episodeOfCareId'] ?>">
<div class="eoc-resume-send-state d-none" data-ready="<?= $missing ? '0' : '1' ?>"></div>
<?php eocResumeRenderSummary($data); ?>
<?php eocResumeRenderSection('Parameter yang Dikirim'); ?>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-2">
        <thead class="table-light">
            <tr><th scope="col">Elemen</th><th scope="col">Nilai</th><th scope="col">Sumber Data</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as [$element, $value, $source]): ?>
                <tr>
                    <td><code><?= eocResumeEscape($element) ?></code></td>
                    <td class="text-break"><?= eocResumeText($value) ?></td>
                    <td><small class="text-muted"><?= eocResumeEscape($source) ?></small></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<details class="mb-1">
    <summary class="small text-muted">Resource lengkap (<code>POST /fhir-r4/v1/EpisodeOfCare</code>)</summary>
    <pre class="bg-light border rounded p-2 small mb-0 mt-2 gc-response-pre"><?= eocResumeEscape(json_encode($resource, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?></pre>
</details>
<?php eocResumeRenderSection('Kelengkapan Data'); ?>
<?php if ($missing): ?>
    <div class="alert alert-danger mb-0">
        <small>Data belum layak dikirim ke SATUSEHAT. Lengkapi data berikut:</small>
        <ul class="mb-0 mt-1 small">
            <?php foreach ($missing as $message): ?>
                <li><?= eocResumeEscape($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php else: ?>
    <div class="alert alert-success mb-0"><small>Data lengkap dan siap dikirim ke SATUSEHAT.</small></div>
<?php endif; ?>
<?php exit; ?>
