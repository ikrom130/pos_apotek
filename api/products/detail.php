<?php

declare(strict_types=1);

if (!defined('APP_TESTING')) {
    define('PRODUCT_API_ENTRY', true);
}
require_once __DIR__ . '/_bootstrap.php';

function handleDetailProduct(PDO $db, array $apiActor): never
{
    apiRequireMethod('GET');
    apiRequireRole($apiActor, ['admin', 'apoteker']);

    $productId = productRequireId();

    try {
        $stmt = $db->prepare(
            'SELECT p.product_id, p.product_code, p.barcode, p.product_name,
                    p.category_id, c.category_name,
                    p.dosage_form_id, df.form_name,
                    p.stock_unit_id, su.unit_name AS stock_unit_name,
                    p.storage_location, p.allows_fractional_stock,
                    p.product_stock, p.is_active, p.created_at, p.updated_at,
                    ps.target_margin_percent
             FROM products p
             LEFT JOIN categories c ON c.category_id = p.category_id
             LEFT JOIN dosage_forms df ON df.dosage_form_id = p.dosage_form_id
             JOIN units su ON su.unit_id = p.stock_unit_id
             LEFT JOIN product_pricing_settings ps ON ps.product_id = p.product_id
             WHERE p.product_id = ?
             LIMIT 1'
        );
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            authJson(404, ['status' => 'error', 'message' => 'Produk tidak ditemukan.']);
        }

        $unitsStmt = $db->prepare(
            'SELECT pu.product_unit_id, pu.unit_id, u.unit_name, u.unit_symbol,
                    pu.conversion_factor, pu.is_stock_unit,
                    pu.purchase_price_reference, pu.selling_price, pu.is_active
             FROM product_units pu
             JOIN units u ON u.unit_id = pu.unit_id
             WHERE pu.product_id = ?
             ORDER BY pu.is_stock_unit DESC, u.unit_name, pu.product_unit_id'
        );
        $unitsStmt->execute([$productId]);
        $product['units'] = $unitsStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (AuthResponseException $error) {
        throw $error;
    } catch (Throwable $error) {
        productHandleDatabaseError($error, 'Detail produk gagal dimuat');
    }

    authJson(200, ['status' => 'success', 'data' => $product]);
}

if (!defined('APP_TESTING')) {
    handleDetailProduct($db, $apiActor);
}