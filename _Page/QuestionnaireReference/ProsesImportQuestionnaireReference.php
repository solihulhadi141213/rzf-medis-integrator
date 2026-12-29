<?php
/**
 * ProsesImportQuestionnaireReference.php
 * Import kuesioner dari file Excel (template TemplateQuestionnaireReference.xlsx, maks. 2 MB) dengan 3 sheet (K7):
 * - Kuesioner : satu baris per kuesioner; kolom Kunci menghubungkan baris ke sheet Pertanyaan dan Pilihan
 * - Pertanyaan: pertanyaan per kuesioner; LinkId Induk (opsional) harus merujuk pertanyaan bertipe group
 * - Pilihan   : pilihan jawaban per pertanyaan bertipe choice/open-choice
 * Setiap kuesioner divalidasi seperti form (kuesioner, pertanyaan, pilihan) dan disimpan dalam satu transaksi:
 * satu baris gagal membatalkan kuesioner tersebut. Hasil dikembalikan per baris sheet Kuesioner.
 */

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!questionnaireReferenceHasAccess('Import Questionnaire Reference')) {
    questionnaireReferenceJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    questionnaireReferenceJson(['status' => 'error', 'message' => 'The import request is invalid.'], 405);
}
questionnaireReferenceRequireCsrf();

// ---------- Validasi File ----------
$file = $_FILES['file_questionnaire_reference'] ?? null;
$uploadError = is_array($file) ? (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) : UPLOAD_ERR_NO_FILE;
if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
    questionnaireReferenceJson(['status' => 'error', 'message' => 'The file must not exceed 2 MB. Split the data into several files.'], 422);
}
if ($uploadError !== UPLOAD_ERR_OK) {
    $message = $uploadError === UPLOAD_ERR_NO_FILE ? 'Select an Excel file first.' : 'The file could not be uploaded.';
    questionnaireReferenceJson(['status' => 'error', 'message' => $message], 422);
}
$fileName = (string) ($file['name'] ?? '');
$temporaryPath = (string) ($file['tmp_name'] ?? '');
$fileSize = (int) ($file['size'] ?? 0);
$extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
if (!in_array($extension, ['xlsx', 'xls'], true) || !is_uploaded_file($temporaryPath)) {
    questionnaireReferenceJson(['status' => 'error', 'message' => 'The file must be an .xlsx or .xls file.'], 422);
}
if ($fileSize < 1 || $fileSize > questionnaireReferenceImportMaxBytes()) {
    questionnaireReferenceJson(['status' => 'error', 'message' => 'The file must not exceed 2 MB. Split the data into several files.'], 422);
}

// ---------- Baca ketiga sheet; header harus diawali kolom template ----------
$sheetsData = [];
try {
    require_once __DIR__ . '/../../vendor/autoload.php';
    $reader = IOFactory::createReaderForFile($temporaryPath);
    $reader->setReadDataOnly(true);
    $spreadsheet = $reader->load($temporaryPath);
    foreach (questionnaireReferenceImportSheets() as $sheetName => $expectedHeaders) {
        $sheet = $spreadsheet->getSheetByName($sheetName);
        if ($sheet === null) {
            questionnaireReferenceJson(['status' => 'error', 'message' => 'The sheet "' . $sheetName . '" was not found. Use the questionnaire template.'], 422);
        }
        $lastColumn = Coordinate::stringFromColumnIndex(count($expectedHeaders));
        $headers = array_map(
            static fn($value): string => trim((string) ($value ?? '')),
            $sheet->rangeToArray('A1:' . $lastColumn . '1', null, true, false)[0] ?? []
        );
        if ($headers !== $expectedHeaders) {
            questionnaireReferenceJson(['status' => 'error', 'message' => 'The header of sheet "' . $sheetName . '" does not match the questionnaire template.'], 422);
        }
        $rows = [];
        $lastRow = $sheet->getHighestDataRow();
        for ($rowNumber = 2; $rowNumber <= $lastRow; $rowNumber++) {
            $values = array_map(
                static fn($value): string => trim((string) ($value ?? '')),
                $sheet->rangeToArray('A' . $rowNumber . ':' . $lastColumn . $rowNumber, null, true, false)[0] ?? []
            );
            if (count(array_filter($values, static fn(string $value): bool => $value !== '')) === 0) {
                continue;
            }
            $rows[] = ['row' => $rowNumber, 'values' => array_combine($expectedHeaders, array_pad($values, count($expectedHeaders), ''))];
        }
        $sheetsData[$sheetName] = $rows;
    }
} catch (Throwable $exception) {
    error_log('[QuestionnaireReference import read] ' . $exception->getMessage());
    questionnaireReferenceJson(['status' => 'error', 'message' => 'The Excel file could not be read. Use the questionnaire template.'], 422);
}
if ($sheetsData['Kuesioner'] === []) {
    questionnaireReferenceJson(['status' => 'error', 'message' => 'The sheet "Kuesioner" has no data to import.'], 422);
}

// ---------- Kelompokkan pertanyaan dan pilihan per Kunci ----------
$itemsByKey = [];
foreach ($sheetsData['Pertanyaan'] as $entry) {
    $itemsByKey[mb_strtolower($entry['values']['Kunci'], 'UTF-8')][] = $entry;
}
$optionsByKey = [];
foreach ($sheetsData['Pilihan'] as $entry) {
    $optionsByKey[mb_strtolower($entry['values']['Kunci'], 'UTF-8')][] = $entry;
}

// ---------- Nilai sumber/tipe dari sel (tidak membedakan huruf besar/kecil) ----------
$normalize = static function (string $value, array $allowed): string {
    foreach ($allowed as $option) {
        if (mb_strtolower($option, 'UTF-8') === mb_strtolower($value, 'UTF-8')) {
            return $option;
        }
    }
    return $value;
};

// ---------- Proses per kuesioner ----------
$results = [];
$successCount = 0;
$failedCount = 0;
$usedKeys = [];
$accountId = questionnaireReferenceAccountId();

foreach ($sheetsData['Kuesioner'] as $entry) {
    $values = $entry['values'];
    $key = mb_strtolower($values['Kunci'], 'UTF-8');
    $label = $values['Judul'] !== '' ? $values['Judul'] : '-';
    try {
        if ($key === '') {
            throw new InvalidArgumentException('The Kunci column is required.');
        }
        if (isset($usedKeys[$key])) {
            throw new InvalidArgumentException('The Kunci "' . $values['Kunci'] . '" is used by more than one row in the sheet Kuesioner.');
        }
        $usedKeys[$key] = true;

        $data = questionnaireReferenceValidate([
            'questionnaireSource'  => $normalize($values['Sumber'], array_keys(questionnaireReferenceSources())),
            'questionnaireCode'    => $values['Kode'],
            'questionnaireUrl'     => $values['URL'],
            'questionnaireTitle'   => $values['Judul'],
            'questionnaireVersion' => $values['Versi'],
            'description'          => $values['Keterangan'],
            'status'               => mb_strtolower($values['Status'], 'UTF-8'),
        ]);
        $duplicate = questionnaireReferenceFindDuplicate($data);
        if ($duplicate !== null) {
            throw new InvalidArgumentException($duplicate);
        }

        $Conn->beginTransaction();
        [$questionnaireId, $code] = questionnaireReferenceInsert($data, $accountId);

        // ---------- Pertanyaan: induk disimpan lebih dulu (beberapa putaran sampai tidak ada kemajuan) ----------
        $pending = $itemsByKey[$key] ?? [];
        $savedByLinkId = [];
        $seenLinkIds = [];
        foreach ($pending as $itemEntry) {
            $linkId = $itemEntry['values']['LinkId'];
            if (isset($seenLinkIds[$linkId])) {
                throw new InvalidArgumentException('Sheet Pertanyaan row ' . $itemEntry['row'] . ': linkId "' . $linkId . '" is listed more than once.');
            }
            $seenLinkIds[$linkId] = true;
        }
        while ($pending) {
            $progress = false;
            foreach ($pending as $index => $itemEntry) {
                $itemValues = $itemEntry['values'];
                $parentLinkId = $itemValues['LinkId Induk'];
                if ($parentLinkId !== '' && !isset($savedByLinkId[$parentLinkId])) {
                    continue;
                }
                $parent = $parentLinkId !== '' ? $savedByLinkId[$parentLinkId] : null;
                try {
                    $itemData = questionnaireReferenceValidateItem([
                        'linkId'             => $itemValues['LinkId'],
                        'itemText'           => $itemValues['Teks'],
                        'itemType'           => $normalize($itemValues['Tipe'], array_keys(questionnaireReferenceItemTypes())),
                        'isRequired'         => $itemValues['Wajib'],
                        'isRepeats'          => $itemValues['Berulang'],
                        'maxLength'          => $itemValues['Panjang Maks'],
                        'referenceResource'  => $itemValues['Resource Tujuan'],
                        'quantityUnit'       => $itemValues['Satuan'],
                        'quantityUnitCode'   => $itemValues['Kode Satuan'],
                        'quantityUnitSystem' => $itemValues['System Satuan'],
                        'sortOrder'          => $itemValues['Urutan'],
                    ], null, $parent, false);
                } catch (InvalidArgumentException $exception) {
                    throw new InvalidArgumentException('Sheet Pertanyaan row ' . $itemEntry['row'] . ': ' . $exception->getMessage());
                }
                $itemId = questionnaireReferenceInsertItem($questionnaireId, $parent ? (int) $parent['id_questionnaire_item'] : null, $itemData);
                $savedByLinkId[$itemData['linkId']] = ['id_questionnaire_item' => $itemId, 'itemType' => $itemData['itemType'], 'row' => $itemEntry['row']];
                unset($pending[$index]);
                $progress = true;
            }
            if (!$progress) {
                $first = reset($pending);
                throw new InvalidArgumentException('Sheet Pertanyaan row ' . $first['row'] . ': the parent linkId "' . $first['values']['LinkId Induk'] . '" was not found in this questionnaire.');
            }
        }

        // ---------- Pilihan jawaban per pertanyaan ----------
        $optionRowsByLinkId = [];
        foreach ($optionsByKey[$key] ?? [] as $optionEntry) {
            $linkId = $optionEntry['values']['LinkId'];
            if (!isset($savedByLinkId[$linkId])) {
                throw new InvalidArgumentException('Sheet Pilihan row ' . $optionEntry['row'] . ': linkId "' . $linkId . '" was not found in the sheet Pertanyaan.');
            }
            if (!in_array($savedByLinkId[$linkId]['itemType'], questionnaireReferenceChoiceTypes(), true)) {
                throw new InvalidArgumentException('Sheet Pilihan row ' . $optionEntry['row'] . ': linkId "' . $linkId . '" is not a choice question.');
            }
            $optionRowsByLinkId[$linkId][] = [
                'system'    => $optionEntry['values']['System'],
                'code'      => $optionEntry['values']['Kode'],
                'display'   => $optionEntry['values']['Display'],
                'label'     => $optionEntry['values']['Label'],
                'sortOrder' => $optionEntry['values']['Urutan'],
            ];
        }
        foreach ($savedByLinkId as $linkId => $saved) {
            if (!in_array($saved['itemType'], questionnaireReferenceChoiceTypes(), true)) {
                continue;
            }
            try {
                $options = questionnaireReferenceValidateOptions($optionRowsByLinkId[$linkId] ?? [], [], $saved['itemType']);
            } catch (InvalidArgumentException $exception) {
                throw new InvalidArgumentException('Sheet Pertanyaan row ' . $saved['row'] . ' (linkId ' . $linkId . '): ' . $exception->getMessage());
            }
            questionnaireReferenceSaveOptions((int) $saved['id_questionnaire_item'], $options);
        }

        $Conn->commit();
        $successCount++;
        $results[] = ['row' => $entry['row'], 'name' => $label, 'status' => 'success', 'message' => 'Saved as ' . $code . ' with ' . count($savedByLinkId) . ' question(s).'];
    } catch (InvalidArgumentException $exception) {
        if ($Conn->inTransaction()) {
            $Conn->rollBack();
        }
        $failedCount++;
        $results[] = ['row' => $entry['row'], 'name' => $label, 'status' => 'error', 'message' => $exception->getMessage()];
    } catch (Throwable $exception) {
        if ($Conn->inTransaction()) {
            $Conn->rollBack();
        }
        $failedCount++;
        error_log('[QuestionnaireReference import row ' . $entry['row'] . '] ' . $exception->getMessage());
        $results[] = ['row' => $entry['row'], 'name' => $label, 'status' => 'error', 'message' => 'The questionnaire could not be saved because of a database error.'];
    }
}

// ---------- Baris pertanyaan/pilihan yang Kuncinya tidak ada di sheet Kuesioner ----------
foreach (['Pertanyaan' => $itemsByKey, 'Pilihan' => $optionsByKey] as $sheetName => $grouped) {
    foreach ($grouped as $key => $entries) {
        if (!isset($usedKeys[$key])) {
            $failedCount++;
            $results[] = [
                'row'     => $entries[0]['row'],
                'name'    => 'Sheet ' . $sheetName,
                'status'  => 'error',
                'message' => 'The Kunci "' . $entries[0]['values']['Kunci'] . '" (' . count($entries) . ' row(s)) does not match any row in the sheet Kuesioner.',
            ];
        }
    }
}

LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Import Questionnaire Reference');
questionnaireReferenceJson([
    'status'  => 'success',
    'message' => 'Import selesai: ' . $successCount . ' kuesioner berhasil, ' . $failedCount . ' gagal.',
    'summary' => ['success' => $successCount, 'failed' => $failedCount],
    'results' => $results,
]);
