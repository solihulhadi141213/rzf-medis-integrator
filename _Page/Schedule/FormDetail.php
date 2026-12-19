<?php
/**
 * FormDetail.php
 * Menampilkan detail jadwal praktek dokter berdasarkan ID.
 */

require_once __DIR__ . '/Common.php';

if (!scheduleHasAccess('List Schedule')) {
    echo '<div class="alert alert-danger">Sesi berakhir atau akses ditolak.</div>';
    exit;
}

$id   = filter_var($_POST['id_schedule'] ?? '', FILTER_VALIDATE_INT);
$data = $id ? scheduleGetRecord((int)$id) : null;

if (!$data) {
    echo '<div class="alert alert-danger">Data jadwal tidak ditemukan.</div>';
    exit;
}

scheduleRenderDetail($data);
