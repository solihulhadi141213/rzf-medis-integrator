<?php
/**
 * Select2Referensi.php
 * Sumber data Select2 dengan infinite scroll (10 data per halaman):
 * - type=kategori : kategori bawaan HL7 + kategori distinct dari observation_reference yang belum ada pada bawaan
 * - type=unit     : satuan dari tabel unit_reference
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses ----------
if (!observationHasAccess('List Observation Reference')) {
    observationJson(['results' => [], 'pagination' => ['more' => false]]);
}

// ---------- Ambil Input ----------
$type   = trim((string) ($_GET['type'] ?? ''));
$search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100, 'UTF-8');
$page   = max(1, (int) ($_GET['page'] ?? 1));
$limit  = 10;
$offset = ($page - 1) * $limit;
$needle = mb_strtolower($search, 'UTF-8');
$like   = '%' . $needle . '%';

try {
    // ==========================================================
    // KATEGORI: bawaan terlebih dahulu, lalu data distinct tabel
    // ==========================================================
    if ($type === 'kategori') {
        $defaults = observationDefaultCategories();
        $defaultNames = array_column($defaults, 'name');
        $matched = array_values(array_filter($defaults, static function (array $item) use ($needle): bool {
            return $needle === '' || mb_strpos(mb_strtolower($item['name'] . ' ' . $item['code'] . ' ' . $item['display'], 'UTF-8'), $needle) !== false;
        }));
        $toResult = static function (array $item): array {
            return [
                'id'      => $item['name'],
                'text'    => $item['name'] . ($item['code'] !== '' ? ' (' . $item['code'] . ')' : ''),
                'code'    => $item['code'],
                'display' => $item['display'],
                'system'  => $item['system'],
            ];
        };

        // Halaman yang masih berisi kategori bawaan saja
        $defaultSlice = array_slice($matched, $offset, $limit);
        if ($offset + $limit < count($matched)) {
            observationJson(['results' => array_map($toResult, $defaultSlice), 'pagination' => ['more' => true]]);
        }

        // Sisa halaman diisi kategori dari tabel (kode/display/system dari baris terakhir kategori tersebut)
        $remaining = $limit - count($defaultSlice);
        $placeholders = [];
        foreach ($defaultNames as $index => $name) {
            $placeholders[] = ':default' . $index;
        }
        $stmt = $Conn->prepare(
            'SELECT o.categoryName, o.categoryCode, o.categoryDisplay, o.categorySystem
             FROM observation_reference o
             INNER JOIN (SELECT MAX(observationReferenceId) AS lastId FROM observation_reference GROUP BY categoryName) latest
                ON latest.lastId = o.observationReferenceId
             WHERE o.categoryName NOT IN (' . implode(', ', $placeholders) . ')
               AND LOWER(o.categoryName) LIKE :search
             ORDER BY o.categoryName ASC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($defaultNames as $index => $name) {
            $stmt->bindValue(':default' . $index, $name, PDO::PARAM_STR);
        }
        $stmt->bindValue(':search', $like, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $remaining + 1, PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset - count($matched)), PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $more = count($rows) > $remaining;

        $results = array_map($toResult, $defaultSlice);
        foreach (array_slice($rows, 0, $remaining) as $row) {
            $results[] = $toResult([
                'name'    => (string) $row['categoryName'],
                'code'    => (string) ($row['categoryCode'] ?? ''),
                'display' => (string) ($row['categoryDisplay'] ?? ''),
                'system'  => (string) ($row['categorySystem'] ?? ''),
            ]);
        }
        observationJson(['results' => $results, 'pagination' => ['more' => $more]]);
    }

    // ==========================================================
    // SATUAN: referensi unit_reference
    // ==========================================================
    if ($type === 'unit') {
        $stmt = $Conn->prepare(
            'SELECT unitName, unitCode, unitDisplay, unitSystem
             FROM unit_reference
             WHERE LOWER(CONCAT_WS(\' \', unitName, unitCode, unitDisplay)) LIKE :search
             ORDER BY unitName ASC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':search', $like, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit + 1, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $more = count($rows) > $limit;

        $results = [];
        foreach (array_slice($rows, 0, $limit) as $row) {
            $results[] = [
                'id'      => (string) $row['unitName'],
                'text'    => $row['unitName'] . ' (' . $row['unitCode'] . ')',
                'code'    => (string) $row['unitCode'],
                'display' => (string) $row['unitDisplay'],
                'system'  => (string) $row['unitSystem'],
            ];
        }
        observationJson(['results' => $results, 'pagination' => ['more' => $more]]);
    }

    observationJson(['results' => [], 'pagination' => ['more' => false]]);
} catch (Throwable $exception) {
    error_log('[Observation select2 ' . $type . '] ' . $exception->getMessage());
    observationJson(['results' => [], 'pagination' => ['more' => false]]);
}
