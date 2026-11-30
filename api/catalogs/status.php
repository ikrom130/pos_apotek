<?php

declare(strict_types=1);

if (!defined('APP_TESTING')) {
    define('CATALOG_API_ENTRY', true);
}
require_once __DIR__ . '/_bootstrap.php';

function handleCatalogStatus(PDO $db, array $apiActor, ?string $rawBody = null): never
{
    authRequireCsrf();
    apiRequireMethod('PATCH');
    apiRequireRole($apiActor, ['admin', 'apoteker']);

    $config = catalogConfig();
    $id = catalogRequireId($config);
    $input = authReadJson($rawBody);
    $active = $input['is_active'] ?? null;

    if (count($input) !== 1 || !in_array($active, [true, false, 0, 1], true)) {
        authJson(422, [
            'status' => 'error',
            'message' => 'Body hanya boleh berisi is_active boolean.',
        ]);
    }

    $active = (int) $active;

    try {
        $db->beginTransaction();

        $check = $db->prepare(
            "SELECT {$config['id']}
             FROM {$config['table']}
             WHERE {$config['id']} = ?
             FOR UPDATE"
        );
        $check->execute([$id]);

        if (!$check->fetchColumn()) {
            $db->rollBack();
            authJson(404, [
                'status' => 'error',
                'message' => 'Data katalog tidak ditemukan.',
            ]);
        }

        $stmt = $db->prepare(
            "UPDATE {$config['table']}
             SET is_active = ?
             WHERE {$config['id']} = ?"
        );
        $stmt->execute([$active, $id]);
        $db->commit();
    } catch (AuthResponseException $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        catalogHandleDatabaseError($error, 'Perubahan status master katalog gagal');
    }

    authJson(200, [
        'status' => 'success',
        'message' => $active ? 'Data katalog diaktifkan.' : 'Data katalog dinonaktifkan.',
    ]);
}

if (!defined('APP_TESTING')) {
    handleCatalogStatus($db, $apiActor);
}