<?php

declare(strict_types=1);

if (!defined('APP_TESTING')) {
    define('PRODUCT_API_ENTRY', true);
}
require_once __DIR__ . '/_bootstrap.php';

function handleCreateProduct(PDO $db, array $apiActor, ?string $rawBody = null): never
{
    authRequireCsrf();
    apiRequireMethod('POST');
    apiRequireRole($apiActor, ['admin', 'apoteker']);

    $input = authReadJson($rawBody);
    $profile = productReadProfile($input);

    $stockUnitId = filter_var(
        $input['stock_unit_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if ($stockUnitId === false) {
        authJson(422, [
            'status' => 'error',
            'message' => 'stock_unit_id wajib berupa ID satuan positif.',
        ]);
    }

    $units = productReadUnits($input, (int) $stockUnitId);
    $margin = productReadMargin($input['target_margin_percent'] ?? null);

    try {
        $db->beginTransaction();

        productCheckReferences($db, $profile, $units);

        $productId = nextSequentialId($db, 'product', 'PRD-', 5, 15);

        $insertProduct = $db->prepare(
            'INSERT INTO products (
                product_id, product_code, barcode, product_name,
                category_id, dosage_form_id, stock_unit_id,
                storage_location, allows_fractional_stock, product_stock, is_active
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0.000, 1)'
        );
        $insertProduct->execute([
            $productId,
            $profile['product_code'],
            $profile['barcode'],
            $profile['product_name'],
            $profile['category_id'],
            $profile['dosage_form_id'],
            (int) $stockUnitId,
            $profile['storage_location'],
            $profile['allows_fractional_stock'],
        ]);

        $insertUnit = $db->prepare(
            'INSERT INTO product_units (
                product_id, unit_id, conversion_factor, is_stock_unit,
                purchase_price_reference, selling_price, is_active
             ) VALUES (?, ?, ?, ?, 0.00, 0.00, 1)'
        );

        foreach ($units as $unit) {
            $insertUnit->execute([
                $productId,
                $unit['unit_id'],
                $unit['conversion_factor'],
                $unit['is_stock_unit'],
            ]);
        }

        $insertPricing = $db->prepare(
            'INSERT INTO product_pricing_settings (
                product_id, target_margin_percent, updated_by
             ) VALUES (?, ?, ?)'
        );
        $insertPricing->execute([
            $productId,
            $margin,
            $apiActor['employee_id'],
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
        productHandleDatabaseError($error, 'Pembuatan produk gagal');
    }

    authJson(201, [
        'status' => 'success',
        'message' => 'Produk dibuat tanpa stok.',
        'product_id' => $productId,
    ]);
}

if (!defined('APP_TESTING')) {
    handleCreateProduct($db, $apiActor);
}