<?php
/**
 * Select2SatuSehat.php
 * Sumber data Select2 dari resource SATUSEHAT:
 * - type=kfa          : produk KFA berdasarkan nama obat/alkes atau kandungan (infinite scroll)
 * - type=ingredient   : zat aktif (active_ingredients) dari hasil pencarian produk KFA farmasi
 * - type=manufacturer : resource Organization berdasarkan nama manufaktur
 */

require_once __DIR__ . '/Common.php';

// ---------- Ambil Input ----------
$type   = trim((string) ($_GET['type'] ?? ''));
$search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100, 'UTF-8');
$page   = max(1, min(100, (int) ($_GET['page'] ?? 1)));
$group  = trim((string) ($_GET['group'] ?? ''));
$size   = 10;
$empty  = ['results' => [], 'pagination' => ['more' => false]];

// ---------- Akses ----------
$canWrite = medicationHasAccess('Create Medication (Non Racikan)') || medicationHasAccess('Update Medication');
$feature  = $type === 'manufacturer' ? 'Search Manufacturer' : 'Search KFA';
if (!$canWrite || !in_array($type, ['kfa', 'ingredient', 'manufacturer'], true) || !medicationHasAccess($feature)) {
    medicationJson($empty + ['message' => 'Access denied.']);
}

// ---------- Validasi kata kunci (minimal 3 karakter agar tidak membebani SATUSEHAT) ----------
if (mb_strlen($search, 'UTF-8') < 3) {
    medicationJson($empty);
}

// ---------- Proses Pencarian ----------
try {
    if ($type === 'manufacturer') {
        [$httpCode, $body] = medicationSatusehatRequest('GET', '/fhir-r4/v1/Organization', ['name' => $search]);
        if ($httpCode !== 200) {
            error_log('[Medication manufacturer search] HTTP ' . $httpCode);
            medicationJson($empty + ['message' => 'SATUSEHAT returned HTTP ' . $httpCode . '.']);
        }
        $results = [];
        foreach ($body['entry'] ?? [] as $entry) {
            $resource = $entry['resource'] ?? [];
            $id   = trim((string) ($resource['id'] ?? ''));
            $name = trim((string) ($resource['name'] ?? ''));
            if ($id === '' || $name === '' || mb_strlen($id, 'UTF-8') > 50) {
                continue;
            }
            $typeName = (string) ($resource['type'][0]['coding'][0]['display'] ?? '');
            $results[] = [
                'id'   => $id,
                'text' => $id . ' - ' . $name . ($typeName !== '' ? ' (' . $typeName . ')' : ''),
                'name' => $name,
            ];
        }
        medicationJson(['results' => $results, 'pagination' => ['more' => false]]);
    }

    // Produk KFA: Device mencari alkes, selain itu farmasi. Ingredient selalu dari produk farmasi.
    $productType = ($type === 'kfa' && $group === 'Device') ? 'alkes' : 'farmasi';
    [$httpCode, $body] = medicationSatusehatRequest('GET', '/kfa-v2/products/all', [
        'keyword'      => $search,
        'page'         => $page,
        'size'         => $size,
        'product_type' => $productType,
    ]);
    if ($httpCode !== 200) {
        error_log('[Medication KFA search] HTTP ' . $httpCode);
        medicationJson($empty + ['message' => 'SATUSEHAT returned HTTP ' . $httpCode . '.']);
    }

    $items = $body['items']['data'] ?? [];
    $more  = ((int) ($body['total'] ?? 0)) > $page * $size;
    $results = [];

    if ($type === 'kfa') {
        foreach ($items as $item) {
            $code = trim((string) ($item['kfa_code'] ?? ''));
            $name = trim((string) ($item['name'] ?? ''));
            if ($code === '' || $name === '') {
                continue;
            }
            $results[] = [
                'id'           => $code,
                'text'         => $code . ' - ' . $name,
                'display'      => $name,
                'system'       => medicationKfaSystem(),
                'manufacturer' => trim((string) ($item['manufacturer'] ?? '')),
            ];
        }
    } else {
        // Kumpulkan zat aktif unik dari seluruh produk pada halaman ini
        $seen = [];
        foreach ($items as $item) {
            foreach ($item['active_ingredients'] ?? [] as $ingredient) {
                $code = trim((string) ($ingredient['kfa_code'] ?? ''));
                $name = trim((string) ($ingredient['zat_aktif'] ?? ''));
                if ($code === '' || $name === '' || isset($seen[$code])) {
                    continue;
                }
                $seen[$code] = true;
                $results[] = [
                    'id'       => $code,
                    'text'     => $code . ' - ' . $name,
                    'name'     => $name,
                    'strength' => trim((string) ($ingredient['kekuatan_zat_aktif'] ?? '')),
                ];
            }
        }
    }

    medicationJson(['results' => $results, 'pagination' => ['more' => $more]]);
} catch (UnexpectedValueException $exception) {
    medicationJson($empty + ['message' => $exception->getMessage()]);
} catch (Throwable $exception) {
    error_log('[Medication SATUSEHAT search] ' . $exception->getMessage());
    medicationJson($empty + ['message' => 'The SATUSEHAT search could not be completed.']);
}
