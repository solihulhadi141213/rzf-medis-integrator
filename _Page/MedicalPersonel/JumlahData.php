<?php
/**
 * JumlahData.php
 * Mengambil jumlah seluruh baris tenaga medis untuk modal ekspor.
 */

require_once __DIR__ . '/Common.php';

if (!medicalPersonelHasAccess('List Medical Personel')) {
    medicalPersonelJson(['status' => 'error', 'message' => 'Access denied.'], 403);
}

try {
    $total = (int)$Conn->query('SELECT COUNT(*) FROM medical_personel')->fetchColumn();
    medicalPersonelJson(['status' => 'success', 'total' => $total]);
} catch (Throwable $exception) {
    error_log('[MedicalPersonel count] ' . $exception->getMessage());
    medicalPersonelJson(['status' => 'error', 'message' => 'Unable to load the medical personel count.'], 500);
}
