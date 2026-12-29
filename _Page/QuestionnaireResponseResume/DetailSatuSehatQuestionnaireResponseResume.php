<?php
/**
 * DetailSatuSehatQuestionnaireResponseResume.php
 * Isi modal Detail Questionnaire Response (SATUSEHAT): resource QuestionnaireResponse berdasarkan ID tersimpan
 * dan respons mentah SATUSEHAT.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data (ID diambil dari database, bukan dari input klien) ----------
$data = questionnaireResponseResumeLoadForFragment('Detail Questionnaire Response');

// ---------- Preview data lokal (selalu tampil, termasuk saat SATUSEHAT gagal) ----------
questionnaireResponseResumeRenderSection('Informasi Questionnaire Response');
questionnaireResponseResumeRenderRows([
    'ID Questionnaire Response' => questionnaireResponseResumeText($data['SatuSehatCode']),
    'No.RM'                     => questionnaireResponseResumeText($data['noMedicalRecord']),
    'Nama Pasien'               => questionnaireResponseResumeText($data['patientName']),
    'Kuesioner'                 => questionnaireResponseResumeText($data['questionnaireTitle']),
    'Status'                    => questionnaireResponseResumeStatusBadge($data['status']),
]);
questionnaireResponseResumeRenderSection('Resource QuestionnaireResponse SATUSEHAT');

$satusehatId = trim((string) ($data['SatuSehatCode'] ?? ''));
if ($satusehatId === '' || !preg_match('/^[A-Za-z0-9\-.]{1,255}$/', $satusehatId)) {
    exit('<div class="alert alert-danger mb-0">This record does not have a valid Questionnaire Response ID.</div>');
}

// ---------- Permintaan ke SATUSEHAT ----------
$responseBlock = static function (string $response): string {
    return '<small class="d-block mt-2 fw-semibold">Respons SATUSEHAT:</small>'
        . '<pre class="bg-white border rounded p-2 small mb-0 mt-1 text-dark gc-response-pre">' . questionnaireResponseResumeEscape($response) . '</pre>';
};
try {
    [$httpCode, $resource, $raw] = questionnaireResponseResumeSatusehatRequest(questionnaireResponseResumeSatusehatContext(), 'GET', '/' . rawurlencode($satusehatId));
} catch (UnexpectedValueException $exception) {
    exit('<div class="alert alert-danger mb-0">' . questionnaireResponseResumeEscape($exception->getMessage()) . '</div>');
} catch (Throwable $exception) {
    error_log('[Questionnaire Response Resume SATUSEHAT detail] ' . $exception->getMessage());
    exit('<div class="alert alert-danger mb-0">Unable to reach SATUSEHAT right now.</div>');
}
if ($httpCode < 200 || $httpCode >= 300 || ($resource['resourceType'] ?? '') !== 'QuestionnaireResponse') {
    exit('<div class="alert alert-danger mb-0"><small>' . questionnaireResponseResumeEscape(questionnaireResponseResumeErrorMessage($httpCode, $resource)) . '</small>'
        . $responseBlock(questionnaireResponseResumeRawResponse($resource, $raw)) . '</div>');
}

// ---------- Ringkas data resource ----------
$text = static fn($value): string => is_scalar($value) ? (is_bool($value) ? ($value ? 'true' : 'false') : (string) $value) : '';
$reference = static function ($item) use ($text): string {
    if (!is_array($item)) {
        return '';
    }
    $value = $text($item['reference'] ?? '');
    $display = $text($item['display'] ?? '');
    return trim($value . ($display !== '' ? ' (' . $display . ')' : ''));
};
// Jawaban: satu baris per linkId (bertingkat dengan indentasi)
$answerLines = static function ($items, int $depth = 0) use (&$answerLines, $text): array {
    $lines = [];
    foreach ((is_array($items) ? $items : []) as $item) {
        if (!is_array($item)) {
            continue;
        }
        $values = [];
        foreach ((is_array($item['answer'] ?? null) ? $item['answer'] : []) as $answer) {
            foreach ((is_array($answer) ? $answer : []) as $key => $value) {
                if (strpos((string) $key, 'value') !== 0) {
                    continue;
                }
                if (is_array($value)) {
                    $values[] = trim($text($value['code'] ?? $value['value'] ?? $value['reference'] ?? '') . ' ' . $text($value['display'] ?? $value['unit'] ?? ''));
                } else {
                    $values[] = $text($value);
                }
            }
        }
        $lines[] = str_repeat('  ', $depth) . $text($item['linkId'] ?? '') . ($values ? ': ' . implode(', ', $values) : '');
        $lines = array_merge($lines, $answerLines($item['item'] ?? [], $depth + 1));
        foreach ((is_array($item['answer'] ?? null) ? $item['answer'] : []) as $answer) {
            if (is_array($answer) && !empty($answer['item'])) {
                $lines = array_merge($lines, $answerLines($answer['item'], $depth + 1));
            }
        }
    }
    return $lines;
};

$fields = [
    'ID Questionnaire Response'       => $text($resource['id'] ?? ''),
    'Kuesioner'                       => $text($resource['questionnaire'] ?? ''),
    'Status'                          => $text($resource['status'] ?? ''),
    'Pasien'                          => $reference($resource['subject'] ?? null),
    'Encounter'                       => $reference($resource['encounter'] ?? null),
    'Waktu Pengisian'                 => $text($resource['authored'] ?? ''),
    'Author'                          => $reference($resource['author'] ?? null),
    'Sumber Jawaban'                  => $reference($resource['source'] ?? null),
    'Jawaban'                         => implode("\n", $answerLines($resource['item'] ?? [])),
    'Terakhir Diperbarui (SATUSEHAT)' => $text($resource['meta']['lastUpdated'] ?? ''),
];
foreach ($fields as $label => $fieldValue) {
    echo '<div class="row mb-2">'
        . '<div class="col-sm-4 text-muted">' . questionnaireResponseResumeEscape($label) . '</div>'
        . '<div class="col-sm-8 text-break">' . nl2br(questionnaireResponseResumeEscape($fieldValue !== '' ? $fieldValue : '-')) . '</div>'
        . '</div>';
}
echo $responseBlock(questionnaireResponseResumeRawResponse($resource, $raw));
exit;
