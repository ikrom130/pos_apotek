<?php

declare(strict_types=1);

if (!defined('APP_TESTING')) {
    define('PRODUCT_API_ENTRY', true);
}
require_once __DIR__ . '/_bootstrap.php';

function handleProductOptions(PDO $db, array $apiActor): never
{
    apiRequireMethod('GET');
    apiRequireRole($apiActor, ['admin', 'apoteker']);

    try {
        $categories = $db->query(
            'SELECT category_id, category_name
             FROM categories
             WHERE is_active = 1
             ORDER BY category_name, category_id'
        )->fetchAll(PDO::FETCH_ASSOC);

        $dosageForms = $db->query(
            'SELECT dosage_form_id, form_name
             FROM dosage_forms
             WHERE is_active = 1
             ORDER BY form_name, dosage_form_id'
        )->fetchAll(PDO::FETCH_ASSOC);

        $units = $db->query(
            'SELECT unit_id, unit_name, unit_symbol
             FROM units
             WHERE is_active = 1
             ORDER BY unit_name, unit_id'
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $error) {
        productHandleDatabaseError($error, 'Pilihan master produk gagal dimuat');
    }

    authJson(200, [
        'status' => 'success',
        'data' => [
            'categories' => $categories,
            'dosage_forms' => $dosageForms,
            'units' => $units,
        ],
    ]);
}

if (!defined('APP_TESTING')) {
    handleProductOptions($db, $apiActor);
}