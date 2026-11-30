<?php

declare(strict_types=1);

if (!defined('APP_TESTING')) {
    define('CATALOG_API_ENTRY', true);
}
require_once __DIR__ . '/_bootstrap.php';

function handleCreateCatalog(PDO $db, array $apiActor, ?string $rawBody = null): never
{
    authRequireCsrf();
    apiRequireMethod('POST');
    apiRequireRole($apiActor, ['admin', 'apoteker']);

    $config = catalogConfig();
    $data = catalogReadData(authReadJson($rawBody), $config);

    $columns = array_keys($data);
    $columnSql = implode(', ', $columns);
    $placeholders = implode(', ', array_fill(0, count($columns), '?'));

    try {
        $stmt = $db->prepare(
            "INSERT INTO {$config['table']} ({$columnSql}) VALUES ({$placeholders})"
        );
        $stmt->execute(array_values($data));
        $id = (int) $db->lastInsertId();
    } catch (Throwable $error) {
        catalogHandleDatabaseError($error, 'Pembuatan master katalog gagal');
    }

    authJson(201, [
        'status' => 'success',
        'message' => 'Data katalog dibuat.',
        'id' => $id,
    ]);
}

if (!defined('APP_TESTING')) {
    handleCreateCatalog($db, $apiActor);
}