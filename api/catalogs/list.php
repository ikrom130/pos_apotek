<?php

declare(strict_types=1);

if (!defined('APP_TESTING')) {
    define('CATALOG_API_ENTRY', true);
}
require_once __DIR__ . '/_bootstrap.php';

function handleListCatalog(PDO $db, array $apiActor): never
{
    apiRequireMethod('GET');
    apiRequireRole($apiActor, ['admin', 'apoteker']);

    $config = catalogConfig();

    $page = filter_var(
        apiQueryValue('page', '1'),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 1000000]]
    );
    if ($page === false) {
        authJson(422, ['status' => 'error', 'message' => 'page harus 1–1000000.']);
    }

    $limit = filter_var(
        apiQueryValue('limit', '20'),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 100]]
    );
    if ($limit === false) {
        authJson(422, ['status' => 'error', 'message' => 'limit harus 1–100.']);
    }

    $where = [];
    $params = [];

    $active = apiQueryValue('active');
    if ($active !== '') {
        if (!in_array($active, ['0', '1'], true)) {
            authJson(422, ['status' => 'error', 'message' => 'Filter active harus 0 atau 1.']);
        }

        $where[] = 'is_active = ?';
        $params[] = (int) $active;
    }

    $search = apiQueryValue('search');
    if ($search !== '') {
        if (mb_strlen($search, 'UTF-8') > 100) {
            authJson(422, ['status' => 'error', 'message' => 'search maksimal 100 karakter.']);
        }

        $searchFields = [$config['name']];
        if ($config['description'] !== null) {
            $searchFields[] = $config['description'];
        }
        if ($config['symbol'] !== null) {
            $searchFields[] = $config['symbol'];
        }

        $where[] = '(' . implode(' OR ', array_map(
            static fn(string $field): string => "{$field} LIKE ?",
            $searchFields
        )) . ')';

        $needle = '%' . $search . '%';
        foreach ($searchFields as $_) {
            $params[] = $needle;
        }
    }

    $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
    $columns = [
        $config['id'],
        $config['name'],
        $config['description'],
        $config['symbol'],
        'is_active',
        'created_at',
        'updated_at',
    ];
    $columns = array_values(array_filter($columns));
    $selectColumns = implode(', ', $columns);

    try {
        $count = $db->prepare(
            "SELECT COUNT(*) FROM {$config['table']}{$whereSql}"
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $db->prepare(
            "SELECT {$selectColumns}
             FROM {$config['table']}{$whereSql}
             ORDER BY {$config['name']}, {$config['id']}
             LIMIT ? OFFSET ?"
        );

        foreach ($params as $index => $value) {
            $stmt->bindValue(
                $index + 1,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }

        $stmt->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
        $stmt->bindValue(count($params) + 2, ($page - 1) * $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $error) {
        catalogHandleDatabaseError($error, 'Daftar master katalog gagal dimuat');
    }

    authJson(200, [
        'status' => 'success',
        'data' => $rows,
        'pagination' => ['page' => $page, 'limit' => $limit, 'total' => $total],
    ]);
}

if (!defined('APP_TESTING')) {
    handleListCatalog($db, $apiActor);
}