<?php
/**
 * FormKirimQuestionnaireResponseResume.php
 * Isi modal persiapan kirim questionnaire response ke SATUSEHAT: ringkasan data lokal, parameter resource
 * QuestionnaireResponse yang akan dikirim, dan hasil pemeriksaan kelengkapan. Tombol kirim hanya aktif bila data lengkap.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = questionnaireResponseResumeLoadForFragment('Edit Questionnaire Response');
try {
    $items = questionnaireResponseResumeItems((int) $data['id_questionnaire']);
    $answersByItem = questionnaireResponseResumeAnswers((int) $data['id_questionnaire_response']);
} catch (Throwable $exception) {
    error_log('[Questionnaire Response Resume send form] ' . $exception->getMessage());
    echo '<div class="alert alert-danger mb-0"><small>Jawaban gagal dimuat.</small></div>';
    exit;
}
$missing = questionnaireResponseResumeMissing($data, $items, $answersByItem);
if (trim((string) ($data['SatuSehatCode'] ?? '')) !== '') {
    array_unshift($missing, 'This record already has a Questionnaire Response ID. Use the edit form to update it on SATUSEHAT.');
}
$resource = questionnaireResponseResumeResource($data, $items, $answersByItem);

// ---------- Baris parameter ----------
$referenceText = static function (?array $reference): string {
    if (!$reference) {
        return '';
    }
    return $reference['reference'] . (isset($reference['display']) ? ' (' . $reference['display'] . ')' : '');
};
$answerCount = 0;
foreach ($answersByItem as $answers) {
    $answerCount += count($answers);
}
$sourceNote = [
    'Patient'       => 'Pasien (sumber jawaban)',
    'Practitioner'  => 'ID Practitioner tenaga kesehatan (sumber jawaban)',
    'RelatedPerson' => 'Keluarga/Pendamping: tidak dikirim',
][(string) $data['sourceType']] ?? '';
$rows = [
    ['questionnaire', $resource['questionnaire'], 'URL kanonik kuesioner Kemenkes'],
    ['status', $resource['status'], 'Status pengisian'],
    ['subject', $referenceText($resource['subject']), 'ID IHS pasien'],
    ['encounter', $resource['encounter']['reference'], 'ID Encounter kunjungan'],
    ['authored', $resource['authored'], 'Waktu pengisian (UTC)'],
    ['author', isset($resource['author']) ? $referenceText($resource['author']) : '(tidak dikirim, tenaga kesehatan kosong)', 'ID Practitioner tenaga kesehatan'],
    ['source', isset($resource['source']) ? $referenceText($resource['source']) : '(tidak dikirim)', $sourceNote],
    ['item', count($resource['item']) . ' item induk, ' . $answerCount . ' jawaban', 'Jawaban per linkId'],
];
?>
<input type="hidden" name="id_questionnaire_response" value="<?= (int) $data['id_questionnaire_response'] ?>">
<div class="qr-resume-send-state d-none" data-ready="<?= $missing ? '0' : '1' ?>"></div>
<?php
questionnaireResponseResumeRenderSection('Informasi Pasien dan Kunjungan');
questionnaireResponseResumeRenderRows([
    'No.RM'             => questionnaireResponseResumeText($data['noMedicalRecord']),
    'Nama Pasien'       => questionnaireResponseResumeText($data['patientName']),
    'Tanggal Kunjungan' => questionnaireResponseResumeEscape(questionnaireResponseResumeEncounterLabel($data['registrationDatetime'], $data['destination'])),
    'Kuesioner'         => questionnaireResponseResumeText($data['questionnaireTitle']) . ' ' . questionnaireResponseResumeQuestionnaireSourceBadge($data['questionnaireSource']),
    'Tenaga Kesehatan'  => questionnaireResponseResumeText($data['personelName']),
]);
questionnaireResponseResumeRenderSection('Parameter yang Dikirim');
?>
<div class="table-responsive">
    <table class="table table-sm align-middle mb-2">
        <thead class="table-light">
            <tr><th scope="col">Elemen</th><th scope="col">Nilai</th><th scope="col">Sumber Data</th></tr>
        </thead>
        <tbody>
            <?php foreach ($rows as [$element, $value, $source]): ?>
                <tr>
                    <td><code><?= questionnaireResponseResumeEscape($element) ?></code></td>
                    <td class="text-break"><?= nl2br(questionnaireResponseResumeText($value)) ?></td>
                    <td><small class="text-muted"><?= questionnaireResponseResumeEscape($source) ?></small></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<details class="mb-1">
    <summary class="small text-muted">Resource lengkap (<code>POST /fhir-r4/v1/QuestionnaireResponse</code>)</summary>
    <pre class="bg-light border rounded p-2 small mb-0 mt-2 gc-response-pre"><?= questionnaireResponseResumeEscape(json_encode($resource, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION)) ?></pre>
</details>
<?php questionnaireResponseResumeRenderSection('Kelengkapan Data'); ?>
<?php if ($missing): ?>
    <div class="alert alert-danger mb-0">
        <small>Data belum layak dikirim ke SATUSEHAT. Lengkapi data berikut:</small>
        <ul class="mb-0 mt-1 small">
            <?php foreach ($missing as $message): ?>
                <li><?= questionnaireResponseResumeEscape($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php else: ?>
    <div class="alert alert-success mb-0"><small>Data lengkap dan siap dikirim ke SATUSEHAT.</small></div>
<?php endif; ?>
<?php exit; ?>
