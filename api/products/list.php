<?php

declare(strict_types=1);

if (!defined('APP_TESTING')) {
    define('PRODUCT_API_ENTRY', true);
}
require_once __DIR__ . '/_bootstrap.php';

function handleListProducts(PDO $db, array $apiActor): never
{
    apiRequireMethod('GET');
    apiRequireRole($apiActor, ['admin', 'apoteker']);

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

    $search = apiQueryValue('search');
    if ($search !== '') {
        if (mb_strlen($search, 'UTF-8') > 100) {
            authJson(422, ['status' => 'error', 'message' => 'search maksimal 100 karakter.']);
        }

        $where[] = '(p.product_id LIKE ? OR p.product_code LIKE ? OR p.barcode LIKE ? OR p.product_name LIKE ?)';
        $needle = '%' . $search . '%';
        array_push($params, $needle, $needle, $needle, $needle);
    }

    $active = apiQueryValue('active');
    if ($active !== '') {
        if (!in_array($active, ['0', '1'], true)) {
            authJson(422, ['status' => 'error', 'message' => 'Filter active harus 0 atau 1.']);
        }

        $where[] = 'p.is_active = ?';
        $params[] = (int) $active;
    }

    $whereSql = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

    try {
        $count = $db->prepare(
            'SELECT COUNT(*) FROM products p' . $whereSql
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $db->prepare(
            'SELECT p.product_id, p.product_code, p.barcode, p.product_name,
                    c.category_name, df.form_name,
                    p.stock_unit_id, u.unit_name AS stock_unit_name,
                    p.storage_location, p.allows_fractional_stock,
                    p.product_stock
             FROM products p
             LEFT JOIN categories c ON c.category_id = p.category_id
             LEFT JOIN dosage_forms df ON df.dosage_form_id = p.dosage_form_id
             JOIN units u ON u.unit_id = p.stock_unit_id' .
            $whereSql .
            ' ORDER BY p.product_name, p.product_id
              LIMIT ? OFFSET ?'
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
        productHandleDatabaseError($error, 'Daftar produk gagal dimuat');
    }

    authJson(200, [
        'status' => 'success',
        'data' => $rows,
        'pagination' => ['page' => $page, 'limit' => $limit, 'total' => $total],
    ]);
}

if (!defined('APP_TESTING')) {
    handleListProducts($db, $apiActor);
}