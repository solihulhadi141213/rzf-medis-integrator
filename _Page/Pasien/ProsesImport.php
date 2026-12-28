<?php
/**
 * ProsesImport.php
 * Mengimpor data pasien dari file Excel (.xlsx / .xls) ke tabel patient, baris per baris.
 */

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!patientHasAccess('Import Patient')) {
    patientJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    patientJson(['status' => 'error', 'message' => 'Method not allowed.'], 405);
}
patientRequireCsrf();

// ---------- Validasi File ----------
$upload = $_FILES['file_import'] ?? null;
if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string)($upload['tmp_name'] ?? ''))) {
    patientJson(['status' => 'error', 'message' => 'Select a valid Excel file.'], 422);
}
$extension = strtolower(pathinfo((string)$upload['name'], PATHINFO_EXTENSION));
if (!in_array($extension, ['xlsx', 'xls'], true)) {
    patientJson(['status' => 'error', 'message' => 'The file must be .xlsx or .xls.'], 422);
}
if ((int)$upload['size'] > 2 * 1024 * 1024) {
    patientJson(['status' => 'error', 'message' => 'The file must be no larger than 2 MB.'], 422);
}

// ---------- Peta judul kolom template => field ----------
$headerMap = [
    'no.rm'                  => 'noMedicalRecord',
    'kategori'               => 'isInfant',
    'no.rm ibu'              => 'motherMedicalRecord',
    'nik'                    => 'nik',
    'id ihs'                 => 'satuSehatCode',
    'nama lengkap'           => 'name',
    'email'                  => 'email',
    'no.kontak'              => 'phone',
    'gender'                 => 'gender',
    'tempat lahir'           => 'birthPlace',
    'tanggal lahir'          => 'birthDate',
    'agama'                  => 'religion',
    'status pernikahan'      => 'martialStatus',
    'pendidikan terakhir'    => 'lastEducation',
    'pekerjaan'              => 'occupation',
    'bahasa'                 => 'language',
    'etnis'                  => 'ethnic',
    'status warga negara'    => 'citizenshipStatus',
    'rt'                     => 'rt',
    'rw'                     => 'rw',
    'kode pos'               => 'postalCode',
    'alamat'                 => 'address',
    'status rm'              => 'medicalRecordStatus',
    'no.rm lama'             => 'oldMedicalRecord',
    'no.kk'                  => 'kkNumber',
    'nama kepala keluarga'   => 'kkName',
];

// ---------- Normalisasi nilai sel menjadi teks ----------
$cellText = static function ($value): string {
    if ($value === null) {
        return '';
    }
    if (is_float($value) && floor($value) === $value) {
        return sprintf('%.0f', $value);
    }
    return trim((string)$value);
};

// ---------- Normalisasi tanggal lahir (serial Excel, YYYY-MM-DD, atau DD/MM/YYYY) ----------
$normalizeDate = static function ($value): string {
    if (is_int($value) || is_float($value)) {
        return ExcelDate::excelToDateTimeObject($value)->format('Y-m-d');
    }
    $text = trim((string)$value);
    $date = DateTimeImmutable::createFromFormat('!d/m/Y', $text);
    return $date ? $date->format('Y-m-d') : $text;
};

// ---------- Proses Impor ----------
try {
    require_once __DIR__ . '/../../vendor/autoload.php';
    $rows = IOFactory::load((string)$upload['tmp_name'])->getActiveSheet()->toArray(null, true, false, false);
    if (count($rows) < 2) {
        patientJson(['status' => 'error', 'message' => 'The file does not contain any data rows.'], 422);
    }

    // Baca baris judul dan petakan ke field
    $columnFields = [];
    foreach ($rows[0] as $index => $title) {
        $key = mb_strtolower(trim((string)$title), 'UTF-8');
        if (isset($headerMap[$key])) {
            $columnFields[$index] = $headerMap[$key];
        }
    }
    foreach (['noMedicalRecord', 'name', 'gender', 'birthDate'] as $requiredField) {
        if (!in_array($requiredField, $columnFields, true)) {
            patientJson(['status' => 'error', 'message' => 'The file does not match the patient import template.'], 422);
        }
    }

    // Label tampilan yang diterima selain nilai database
    $genderMap = ['l' => 'Male', 'laki-laki' => 'Male', 'male' => 'Male', 'p' => 'Female', 'perempuan' => 'Female', 'female' => 'Female'];
    $maritalMap = [];
    foreach (patientMaritalStatuses() as $value => $label) {
        $maritalMap[mb_strtolower($value, 'UTF-8')] = $value;
        $maritalMap[mb_strtolower($label, 'UTF-8')] = $value;
    }

    $success = 0;
    $failed = 0;
    $results = [];
    $emptyData = array_fill_keys(array_merge(patientWritableColumns(), ['isInfant']), null);

    foreach (array_slice($rows, 1, null, true) as $rowIndex => $row) {
        $excelRow = $rowIndex + 1;

        // Lewati baris kosong
        if (trim(implode('', array_map($cellText, $row))) === '') {
            continue;
        }

        // Susun data dari kolom yang dikenali
        $data = $emptyData;
        foreach ($columnFields as $index => $field) {
            $raw = $row[$index] ?? null;
            $text = $field === 'birthDate' ? $normalizeDate($raw) : $cellText($raw);
            $data[$field] = $text === '' ? null : $text;
        }
        $data['isInfant'] = in_array(mb_strtolower((string)$data['isInfant'], 'UTF-8'), ['bayi', '1', 'neonatal'], true) ? 1 : 0;
        $data['gender'] = $genderMap[mb_strtolower((string)$data['gender'], 'UTF-8')] ?? (string)$data['gender'];
        if ($data['martialStatus'] !== null) {
            $data['martialStatus'] = $maritalMap[mb_strtolower($data['martialStatus'], 'UTF-8')] ?? $data['martialStatus'];
        }
        $data['noMedicalRecord'] = (string)$data['noMedicalRecord'];
        $data['name'] = (string)$data['name'];
        $data['birthDate'] = (string)$data['birthDate'];
        $data['citizenshipStatus'] = strtoupper((string)($data['citizenshipStatus'] ?? 'WNI'));
        $data['medicalRecordStatus'] = $data['medicalRecordStatus'] ?? 'Terdaftar';

        // Validasi baris
        $message = patientValidateRecord($data);
        if ($message === null) {
            try {
                $data = patientApplyMother($data);
                $message = patientCheckDuplicates($data);
            } catch (InvalidArgumentException $exception) {
                $message = $exception->getMessage();
            }
        }
        if ($message !== null) {
            $failed++;
            $results[] = ['row' => $excelRow, 'status' => 'error', 'message' => $message];
            continue;
        }

        // Simpan baris
        try {
            patientInsert($data, null, (int)$SessionIdAkses);
            $success++;
            $results[] = ['row' => $excelRow, 'status' => 'success', 'message' => 'Imported (' . $data['noMedicalRecord'] . ').'];
        } catch (PDOException $exception) {
            $failed++;
            error_log('[Patient import row] ' . $exception->getMessage());
            $results[] = [
                'row'     => $excelRow,
                'status'  => 'error',
                'message' => $exception->getCode() === '23000' ? 'One or more values already exist.' : 'Unable to save this row.',
            ];
        }
    }

    LogFeatureActivity($Conn, (int) $SessionIdAkses, 'Import Patient');
    patientJson([
        'status'  => 'success',
        'message' => 'Import finished. Success: ' . $success . ', failed: ' . $failed . '.',
        'summary' => ['success' => $success, 'failed' => $failed],
        'results' => $results,
    ]);
} catch (Throwable $exception) {
    error_log('[Patient import] ' . $exception->getMessage());
    patientJson(['status' => 'error', 'message' => 'Unable to read or save the Excel file.'], 500);
}
