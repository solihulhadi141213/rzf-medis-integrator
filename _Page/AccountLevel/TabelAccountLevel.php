<?php
/**
 * TabelAccountLevel.php
 * Memuat daftar Level Akses, filter, paging, dan izin aksi akun.
 */

require_once __DIR__ . '/Common.php';

// ---------- Akses dan token ----------
accountLevelRequireAccess('List Account Level');
accountLevelRequireCsrf();

// ---------- Ambil dan validasi parameter tabel ----------
$keyword = accountLevelPost('keyword', 5000);
$keywordBy = accountLevelPost('keyword_by');
$orderBy = accountLevelPost('order_by');
$sortBy = strtoupper(accountLevelPost('sort_by'));
$allowedSearch = ['all', 'level_name', 'level_description'];
$allowedOrder = ['id_account_level', 'level_name', 'account_count'];

if (!in_array($keywordBy, $allowedSearch, true)) {
    $keywordBy = 'all';
}
if (!in_array($orderBy, $allowedOrder, true)) {
    $orderBy = 'id_account_level';
}
if (!in_array($sortBy, ['ASC', 'DESC'], true)) {
    $sortBy = 'DESC';
}
if ($orderBy === 'id_account_level' && !isset($_POST['order_by'])) {
    $sortBy = 'DESC';
}

$limitValue = filter_var($_POST['limit'] ?? 10, FILTER_VALIDATE_INT);
$limit = in_array($limitValue, [10, 25, 50, 100], true) ? $limitValue : 10;
$pageValue = filter_var($_POST['page'] ?? 1, FILTER_VALIDATE_INT);
$page = max(1, $pageValue === false ? 1 : $pageValue);

// ---------- Susun kondisi pencarian dengan prepared statement ----------
$conditions = [];
$params = [];
if ($keyword !== '') {
    $columns = $keywordBy === 'all'
        ? ['level_name', 'level_description']
        : [$keywordBy];
    $terms = [];

    foreach ($columns as $index => $column) {
        $parameter = ':keyword_' . $index;
        $terms[] = 'al.' . $column . ' LIKE ' . $parameter;
        $params[$parameter] = '%' . $keyword . '%';
    }

    $conditions[] = '(' . implode(' OR ', $terms) . ')';
}

$whereSql = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$accountCountSql = '(SELECT COUNT(*) FROM account AS a WHERE a.id_account_level = al.id_account_level)';

// ---------- Ambil daftar, jumlah, dan permission ----------
try {
    $countStmt = $Conn->prepare('SELECT COUNT(*) FROM account_level AS al' . $whereSql);
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $pageCount = (int) ceil($total / $limit);
    $rows = [];

    if ($pageCount === 0 || $page <= $pageCount) {
        $offset = ($page - 1) * $limit;
        $orderExpression = $orderBy === 'account_count' ? 'account_count' : 'al.' . $orderBy;
        $sql = 'SELECT al.id_account_level, al.level_name, al.level_description, '
            . $accountCountSql . ' AS account_count '
            . 'FROM account_level AS al' . $whereSql
            . ' ORDER BY ' . $orderExpression . ' ' . $sortBy . ', al.id_account_level DESC'
            . ' LIMIT :limit OFFSET :offset';
        $stmt = $Conn->prepare($sql);

        foreach ($params as $parameter => $value) {
            $stmt->bindValue($parameter, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    accountLevelJson([
        'status' => 'success',
        'data' => [
            'rows' => $rows,
            'permissions' => [
                'detail' => accountLevelHasAccess('Detail Account Level'),
                'update' => accountLevelHasAccess('Update Account Level'),
                'delete' => accountLevelHasAccess('Delete Account Level'),
            ],
            'current_level_id' => (int) ($SessionIdAccountLevel ?: 0),
            'total' => $total,
            'page' => $page,
            'page_count' => $pageCount,
            'limit' => $limit,
        ],
    ]);
} catch (Throwable $exception) {
    error_log('[Account level list] ' . $exception->getMessage());
    accountLevelJson(['status' => 'error', 'message' => 'The account level list could not be loaded.'], 500);
}
