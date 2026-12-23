<?php
/**
 * FormDetail.php
 * Menampilkan detail referensi pemeriksaan: kategori, pemeriksaan, satuan, hasil & interpretasi,
 * ringkasan referensi turunan (usia, coded, range), dan audit.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan Data ----------
$data = observationLoadForFragment('Detail Observation Reference');
$id   = (int) $data['observationReferenceId'];
$text = static function ($value): string {
    return observationEscape(($value ?? '') !== '' ? $value : '-');
};
[$ageLabel, $ageClass] = observationAgeBadgeInfo($data['allowAge'], (int) $data['ageCount']);
$problems = observationProblems($data);

// ---------- Tombol ringkasan referensi (membuka modal referensi bila diizinkan) ----------
$summaryButton = static function (string $feature, string $class, int $count, bool $relevant) use ($id): string {
    $label = $count . ' record';
    if (!$relevant) {
        return '<span class="text-muted">' . observationEscape($label) . ' (tidak digunakan)</span>';
    }
    if (!observationHasAccess($feature)) {
        return observationEscape($label);
    }
    return '<button type="button" class="btn btn-link p-0 text-decoration-none ' . $class . '" data-id="' . $id . '" data-from-detail="1">'
        . observationEscape($label) . ' <i class="bi bi-box-arrow-up-right small" aria-hidden="true"></i></button>';
};

// ---------- Kategori ----------
observationRenderSection('Kategori');
observationRenderRows([
    'Nama'    => $text($data['categoryName']),
    'Kode'    => $text($data['categoryCode']),
    'Display' => $text($data['categoryDisplay']),
    'System'  => $text($data['categorySystem']),
]);

// ---------- Pemeriksaan ----------
observationRenderSection('Pemeriksaan');
observationRenderRows([
    'Nama'    => $text($data['observationName']),
    'Kode'    => $text($data['observationCode']),
    'Display' => $text($data['observationDisplay']),
    'System'  => $text($data['observationSystem']),
]);

// ---------- Satuan ----------
observationRenderSection('Satuan');
observationRenderRows([
    'Nama'    => $text($data['unitName']),
    'Kode'    => $text($data['unitCode']),
    'Display' => $text($data['unitDisplay']),
    'System'  => $text($data['unitSystem']),
]);

// ---------- Hasil & Interpretasi ----------
observationRenderSection('Hasil & Interpretasi');
observationRenderRows([
    'Tipe Hasil'   => $text($data['resultType']),
    'Interpretasi' => $text($data['InterpretationType']),
    'Gender'       => observationSexBadge($data['allowSex']),
    'Kelas Usia'   => observationBadge($ageLabel, $ageClass),
    'Status'       => observationStatusBadge($data['status']),
]);

// ---------- Ringkasan Referensi ----------
observationRenderSection('Ringkasan Referensi');
observationRenderRows([
    'Kelompok Usia'     => $summaryButton('List Age Group Reference', 'modal_ref_usia', (int) $data['ageCount'], (int) $data['allowAge'] === 1),
    'Coded'             => $summaryButton('List Coded Reference', 'modal_ref_coded', (int) $data['codedCount'], $data['InterpretationType'] === 'Coded'),
    'Range'             => $summaryButton('List Range Reference', 'modal_ref_range', (int) $data['rangeCount'], $data['InterpretationType'] === 'Range'),
    'Dipakai Hasil Pasien' => observationEscape(number_format((int) $data['resultCount'], 0, ',', '.') . ' hasil'),
]);
if ($problems) {
    echo '<div class="alert alert-warning mb-0 mt-2"><ul class="mb-0 ps-3">';
    foreach (array_unique(array_values($problems)) as $problem) {
        echo '<li>' . observationEscape($problem) . '</li>';
    }
    echo '</ul></div>';
}

// ---------- Audit ----------
observationRenderSection('Audit');
observationRenderRows([
    'Dibuat'          => observationEscape(observationFormatDate($data['createAt'])),
    'Dibuat Oleh'     => observationEscape(observationFormatUser($data['createByName'], $data['createBy'])),
    'Diperbarui'      => observationEscape(observationFormatDate($data['updateAt'])),
    'Diperbarui Oleh' => observationEscape(observationFormatUser($data['updateByName'], $data['updateBy'])),
]);
exit;
