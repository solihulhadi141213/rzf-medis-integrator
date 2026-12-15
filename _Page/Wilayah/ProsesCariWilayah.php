<?php
/** ProsesCariWilayah.php - Pencarian global semua tingkatan wilayah. */
require_once __DIR__ . '/Common.php';
wilayahRequireCsrf();
$keyword = wilayahPost('keyword', 100);
if ($keyword === '') wilayahJson(['status' => 'error', 'message' => 'Masukkan nama atau kode BPS untuk mencari.'], 422);
$queries = [
    ['province', 'SELECT provinceId AS id, name, bps FROM region_province WHERE name LIKE :name_keyword OR bps LIKE :bps_keyword', 'region_province.name'],
    ['city', 'SELECT c.cityId AS id, c.name, c.bps, p.name AS province_name FROM region_city c INNER JOIN region_province p ON p.provinceId = c.provinceId WHERE c.name LIKE :name_keyword OR c.bps LIKE :bps_keyword', 'c.name'],
    ['district', 'SELECT d.districtId AS id, d.name, d.bps, c.name AS city_name, p.name AS province_name FROM region_district d INNER JOIN region_city c ON c.cityId = d.cityId INNER JOIN region_province p ON p.provinceId = c.provinceId WHERE d.name LIKE :name_keyword OR d.bps LIKE :bps_keyword', 'd.name'],
    ['village', 'SELECT v.villageId AS id, v.name, v.bps, d.name AS district_name, c.name AS city_name, p.name AS province_name FROM region_village v INNER JOIN region_district d ON d.districtId = v.districtId INNER JOIN region_city c ON c.cityId = d.cityId INNER JOIN region_province p ON p.provinceId = c.provinceId WHERE v.name LIKE :name_keyword OR v.bps LIKE :bps_keyword', 'v.name'],
];
$results = [];
try {
    $levels = wilayahLevels();
    foreach ($queries as [$level, $sql, $orderColumn]) {
        $meta = $levels[$level];
        if (!wilayahHasAccess('List ' . $meta['permission'])) {
            continue;
        }
        $stmt = $Conn->prepare($sql . ' ORDER BY ' . $orderColumn . ' ASC LIMIT 100');
        $keywordPattern = '%' . $keyword . '%';
        $stmt->execute([
            ':name_keyword' => $keywordPattern,
            ':bps_keyword' => $keywordPattern,
        ]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['level'] = $level;
            $row['label'] = $meta['label'];
            $row['id'] = (int) $row['id'];
            $row['can_edit'] = wilayahHasAccess('Update ' . $meta['permission']);
            $row['can_delete'] = wilayahHasAccess('Delete ' . $meta['permission']);
            $results[] = $row;
        }
    }
} catch (Throwable $exception) {
    error_log('[Wilayah search] ' . $exception->getMessage());
    wilayahJson(['status' => 'error', 'message' => 'The region search could not be completed.'], 500);
}
wilayahJson(['status' => 'success', 'data' => $results]);
