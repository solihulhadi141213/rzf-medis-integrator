<?php

declare(strict_types=1);

date_default_timezone_set('UTC');
@set_time_limit(240);

require_once __DIR__ . '/vendor/autoload.php';

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

function sendJsonError(int $code, string $message): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => $message,
        'code'    => $code,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = new PDO(
        'mysql:host=127.0.0.1;port=3306;dbname=wilayah;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );

    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
    }

    // Filter opsional: ?id_prov=32 atau ?id_kab=3208
    $where = [];
    $params = [];

    if (!empty($_GET['id_prov']) && ctype_digit((string) $_GET['id_prov'])) {
        $where[] = 'p.id = :id_prov';
        $params[':id_prov'] = (int) $_GET['id_prov'];
    }
    if (!empty($_GET['id_kab']) && ctype_digit((string) $_GET['id_kab'])) {
        $where[] = 'kab.id = :id_kab';
        $params[':id_kab'] = (int) $_GET['id_kab'];
    }

    $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

    $sql = "SELECT
                p.id            AS prov_id,
                COALESCE(NULLIF(p.nama_dagri, ''), p.nama_bps) AS prov_nama,
                p.kode_bps      AS prov_kode_bps,

                kab.id          AS kab_id,
                COALESCE(NULLIF(kab.nama_dagri, ''), kab.nama_bps) AS kab_nama,
                kab.kode_bps    AS kab_kode_bps,

                kec.id          AS kec_id,
                COALESCE(NULLIF(kec.nama_dagri, ''), kec.nama_bps) AS kec_nama,
                kec.kode_bps    AS kec_kode_bps,

                kel.id          AS kel_id,
                COALESCE(NULLIF(kel.nama_dagri, ''), kel.nama_bps) AS kel_nama,
                kel.kode_bps    AS kel_kode_bps
            FROM m_provinsi p
            LEFT JOIN m_kabupaten kab ON kab.id_prov = p.id
            LEFT JOIN m_kecamatan kec ON kec.id_kab = kab.id AND kec.id_prov = p.id
            LEFT JOIN m_kelurahan kel ON kel.id_kec = kec.id AND kel.id_kab = kab.id AND kel.id_prov = p.id
            {$whereSql}
            ORDER BY p.id ASC, kab.id ASC, kec.id ASC, kel.id ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    $filename = 'wilayah_indonesia_' . gmdate('Ymd_His') . '.xlsx';

    $writer = new Writer();
    $writer->openToBrowser($filename);

    $headers = [
        'Id Provinsi',
        'Nama Provinsi',
        'Kode BPS Provinsi',
        'ID Kabupaten/Kota',
        'Nama Kabupaten/Kota',
        'Kode BPS Kabupaten/Kota',
        'ID Kecamatan',
        'Nama Kecamatan',
        'Kode BPS Kecamatan',
        'ID Desa',
        'Nama Desa',
        'Kode BPS Desa',
    ];
    $writer->addRow(Row::fromValues($headers));

    $keys = [
        'prov_id',
        'prov_nama',
        'prov_kode_bps',
        'kab_id',
        'kab_nama',
        'kab_kode_bps',
        'kec_id',
        'kec_nama',
        'kec_kode_bps',
        'kel_id',
        'kel_nama',
        'kel_kode_bps',
    ];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $values = [];
        foreach ($keys as $key) {
            $values[] = $row[$key] === null ? '' : (string) $row[$key];
        }
        $writer->addRow(Row::fromValues($values));
    }

    $stmt->closeCursor();
    $writer->close();
    exit;
} catch (Throwable $e) {
    error_log('[ExportWilayah12Kolom] ' . $e->getMessage());
    sendJsonError(500, 'Gagal mengekspor data wilayah ke Excel.');
}