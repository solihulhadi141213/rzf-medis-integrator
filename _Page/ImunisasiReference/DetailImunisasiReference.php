<?php
/**
 * DetailImunisasiReference.php
 * Fragmen detail referensi imunisasi: informasi referensi, status, dan metadata.
 */

require_once __DIR__ . '/Common.php';

$data = imunisasiReferenceLoadForFragment('Detail Imunisasi Reference');

try {
    $usage = imunisasiReferenceUsageCount((int) $data['id_imunisasi_referensi'], (string) $data['nama_vaksin']);
    $usageText = $usage . ' data imunisasi pasien';
} catch (Throwable $exception) {
    error_log('[ImunisasiReference detail] ' . $exception->getMessage());
    $usageText = 'Tidak dapat dihitung';
}

imunisasiReferenceRenderSummary($data);

imunisasiReferenceRenderSection('Informasi Status');
imunisasiReferenceRenderRows([
    'Status'    => imunisasiReferenceStatusBadge($data['status']),
    'Pemakaian' => imunisasiReferenceEscape($usageText),
]);

imunisasiReferenceRenderSection('Metadata');
imunisasiReferenceRenderRows([
    'Dibuat Pada' => imunisasiReferenceEscape(imunisasiReferenceFormatDate($data['CreateAt'])),
    'Dibuat Oleh' => imunisasiReferenceEscape(imunisasiReferenceFormatUser($data['createByName'], $data['CreateBy'])),
    'Diubah Pada' => imunisasiReferenceEscape(imunisasiReferenceFormatDate($data['UpdateAt'])),
    'Diubah Oleh' => imunisasiReferenceEscape(imunisasiReferenceFormatUser($data['updateByName'], $data['UpdateBy'])),
]);
