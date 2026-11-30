<?php

declare(strict_types=1);

if (!defined('APP_TESTING')) {
    define('CATALOG_API_ENTRY', true);
}
require_once __DIR__ . '/_bootstrap.php';

function handleUpdateCatalog(PDO $db, array $apiActor, ?string $rawBody = null): never
{
    authRequireCsrf();
    apiRequireMethod('PUT');
    apiRequireRole($apiActor, ['admin', 'apoteker']);

    $config = catalogConfig();
    $id = catalogRequireId($config);
    $data = catalogReadData(authReadJson($rawBody), $config);

    $setSql = implode(
        ', ',
        array_map(static fn(string $column): string => "{$column} = ?", array_keys($data))
    );

    try {
        $check = $db->prepare(
            "SELECT {$config['id']}
             FROM {$config['table']}
             WHERE {$config['id']} = ?
             LIMIT 1"
        );
        $check->execute([$id]);

        if (!$check->fetchColumn()) {
            authJson(404, [
                'status' => 'error',
                'message' => 'Data katalog tidak ditemukan.',
            ]);
        }

        $stmt = $db->prepare(
            "UPDATE {$config['table']}
             SET {$setSql}
             WHERE {$config['id']} = ?"
        );
        $stmt->execute([...array_values($data), $id]);
    } catch (AuthResponseException $error) {
        throw $error;
    } catch (Throwable $error) {
        catalogHandleDatabaseError($error, 'Pembaruan master katalog gagal');
    }

    authJson(200, [
        'status' => 'success',
        'message' => 'Data katalog diperbarui.',
    ]);
}

if (!defined('APP_TESTING')) {
    handleUpdateCatalog($db, $apiActor);
}