<?php

declare(strict_types=1);

if (!defined('APP_TESTING')) {
    define('PRODUCT_API_ENTRY', true);
}
require_once __DIR__ . '/_bootstrap.php';

function handleUpdateProduct(PDO $db, array $apiActor, ?string $rawBody = null): never
{
    authRequireCsrf();
    apiRequireMethod('PUT');
    apiRequireRole($apiActor, ['admin', 'apoteker']);

    $productId = productRequireId();
    $profile = productReadProfile(authReadJson($rawBody));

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

        productCheckReferences($db, $profile);

        $stmt = $db->prepare(
            'UPDATE products
             SET product_code = ?, barcode = ?, product_name = ?,
                 category_id = ?, dosage_form_id = ?, storage_location = ?,
                 allows_fractional_stock = ?
             WHERE product_id = ?'
        );
        $stmt->execute([
            $profile['product_code'],
            $profile['barcode'],
            $profile['product_name'],
            $profile['category_id'],
            $profile['dosage_form_id'],
            $profile['storage_location'],
            $profile['allows_fractional_stock'],
            $productId,
        ]);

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
        productHandleDatabaseError($error, 'Pembaruan produk gagal');
    }

    authJson(200, [
        'status' => 'success',
        'message' => 'Profil produk diperbarui.',
    ]);
}

if (!defined('APP_TESTING')) {
    handleUpdateProduct($db, $apiActor);
}