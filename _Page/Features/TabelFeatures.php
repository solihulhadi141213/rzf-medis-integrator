<?php
/**
 * TabelFeatures.php
 * Memuat daftar kode fitur, filter, paging, dan izin aksi pengguna.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan token ----------
featureRequireAccess('List Kode Fitur');
featureRequireCsrf();

// ---------- Ambil dan validasi filter ----------
$keyword = featurePost('keyword', 5000);
$keywordBy = featurePost('keyword_by', 30);
$category = featurePost('category', 255);
$orderBy = featurePost('order_by', 30);
$sortBy = strtoupper(featurePost('short_by', 4));
$allowedSearch = ['all', 'feature_name', 'feature_category', 'feature_description'];
$allowedOrder = ['id_service_feature', 'feature_name', 'feature_category'];

if (!in_array($keywordBy, $allowedSearch, true)) {
    $keywordBy = 'all';
}
if (!in_array($orderBy, $allowedOrder, true)) {
    $orderBy = 'id_service_feature';
}
if (!in_array($sortBy, ['ASC', 'DESC'], true)) {
    $sortBy = 'DESC';
}

$limitValue = filter_var($_POST['limit'] ?? 10, FILTER_VALIDATE_INT);
$limit = in_array($limitValue, [10, 25, 50, 100], true) ? $limitValue : 10;
$pageValue = filter_var($_POST['page'] ?? 1, FILTER_VALIDATE_INT);
$page = max(1, $pageValue === false ? 1 : $pageValue);

// ---------- Susun kondisi query dengan parameter terikat ----------
$conditions = [];
$params = [];

if ($keyword !== '') {
    $searchColumns = $keywordBy === 'all'
        ? ['feature_name', 'feature_category', 'feature_description']
        : [$keywordBy];
    $searchTerms = [];

    foreach ($searchColumns as $index => $column) {
        $parameter = ':keyword_' . $index;
        $searchTerms[] = $column . ' LIKE ' . $parameter;
        $params[$parameter] = '%' . $keyword . '%';
    }

    $conditions[] = '(' . implode(' OR ', $searchTerms) . ')';
}

if ($category !== '') {
    $conditions[] = 'feature_category = :category';
    $params[':category'] = $category;
}

$whereSql = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

// ---------- Ambil hasil dan kirim metadata paging ----------
try {
    $count = $Conn->prepare('SELECT COUNT(*) FROM service_feature' . $whereSql);
    $count->execute($params);
    $total = (int) $count->fetchColumn();
    $pageCount = (int) ceil($total / $limit);
    $rows = [];

    if ($pageCount === 0 || $page <= $pageCount) {
        $offset = ($page - 1) * $limit;
        $sql = 'SELECT id_service_feature, feature_name, feature_category, feature_description FROM service_feature'
            . $whereSql
            . ' ORDER BY ' . $orderBy . ' ' . $sortBy
            . ', id_service_feature DESC LIMIT :limit OFFSET :offset';
        $stmt = $Conn->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    featureJson([
        'status' => 'success',
        'data' => [
            'rows' => $rows,
            'categories' => featureGetCategories(),
            'permissions' => [
                'detail' => featureHasAccess('Detail Kode Fitur'),
                'update' => featureHasAccess('Update Kode Fitur'),
                'delete' => featureHasAccess('Delete Kode Fitur'),
            ],
            'total' => $total,
            'page' => $page,
            'page_count' => $pageCount,
            'limit' => $limit,
        ],
    ]);
} catch (Throwable $exception) {
    error_log('[Feature code list] ' . $exception->getMessage());
    featureJson(['status' => 'error', 'message' => 'The feature code list could not be loaded.'], 500);
}
