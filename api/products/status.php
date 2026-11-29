<?php

declare(strict_types=1);

if (!defined('APP_TESTING')) {
    define('PRODUCT_API_ENTRY', true);
}
require_once __DIR__ . '/_bootstrap.php';

function handleProductStatus(PDO $db, array $apiActor, ?string $rawBody = null): never
{
    authRequireCsrf();
    apiRequireMethod('PATCH');
    apiRequireRole($apiActor, ['admin', 'apoteker']);

    $productId = productRequireId();
    $input = authReadJson($rawBody);
    $active = $input['is_active'] ?? null;

    if (!in_array($active, [true, false, 0, 1], true)) {
        authJson(422, [
            'status' => 'error',
            'message' => 'is_active harus berupa boolean.',
        ]);
    }
    $active = (int) $active;

    try {
        $db->beginTransaction();

        $check = $db->prepare(
            'SELECT product_id FROM products WHERE product_id = ? FOR UPDATE'
        );
        $check->execute([$productId]);

        if (!$check->fetchColumn()) {
            $db->rollBack();
            authJson(404, ['status' => 'error', 'message' => 'Produk tidak ditemukan.']);
        }

        $stmt = $db->prepare(
            'UPDATE products SET is_active = ? WHERE product_id = ?'
        );
        $stmt->execute([$active, $productId]);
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
        productHandleDatabaseError($error, 'Perubahan status produk gagal');
    }

    authJson(200, [
        'status' => 'success',
        'message' => $active ? 'Produk diaktifkan.' : 'Produk dinonaktifkan.',
    ]);
}

if (!defined('APP_TESTING')) {
    handleProductStatus($db, $apiActor);
}