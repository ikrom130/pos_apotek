<?php

declare(strict_types=1);

if (!defined('APP_TESTING')) {
    define('CATALOG_API_ENTRY', true);
}
require_once __DIR__ . '/_bootstrap.php';

function handleDetailCatalog(PDO $db, array $apiActor): never
{
    apiRequireMethod('GET');
    apiRequireRole($apiActor, ['admin', 'apoteker']);

    $config = catalogConfig();
    $id = catalogRequireId($config);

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
        $stmt = $db->prepare(
            "SELECT {$selectColumns}
             FROM {$config['table']}
             WHERE {$config['id']} = ?
             LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $error) {
        catalogHandleDatabaseError($error, 'Detail master katalog gagal dimuat');
    }

    if (!$row) {
        authJson(404, [
            'status' => 'error',
            'message' => 'Data katalog tidak ditemukan.',
        ]);
    }

    authJson(200, ['status' => 'success', 'data' => $row]);
}

if (!defined('APP_TESTING')) {
    handleDetailCatalog($db, $apiActor);
}