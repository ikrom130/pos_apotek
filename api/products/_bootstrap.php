<?php

declare(strict_types=1);

if (!defined('APP_TESTING') && !defined('PRODUCT_API_ENTRY')) {
    http_response_code(404);
    exit;
}

if (!defined('API_BOOTSTRAP_ENTRY')) {
    define('API_BOOTSTRAP_ENTRY', true);
}

require_once dirname(__DIR__) . '/_shared/bootstrap.php';

if (!defined('APP_TESTING')) {
    $db = $apiDb;
}

function productRequireId(): string
{
    $id = strtoupper(apiQueryValue('id'));

    if (preg_match('/\APRD-[0-9]{5,11}\z/', $id) !== 1) {
        authJson(422, [
            'status' => 'error',
            'message' => 'product_id harus berformat PRD-00001.',
        ]);
    }

    return $id;
}

function productOptionalId(mixed $value, string $field): ?int
{
    if ($value === null || $value === '') {
        return null;
    }

    $id = filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($id === false) {
        authJson(422, [
            'status' => 'error',
            'message' => "{$field} harus berupa ID positif atau null.",
        ]);
    }

    return $id;
}

function productReadProfile(array $input): array
{
    if (array_key_exists('product_stock', $input)) {
        authJson(422, [
            'status' => 'error',
            'message' => 'Stok produk tidak dapat diatur dari master produk.',
        ]);
    }

    $name = trim(is_string($input['product_name'] ?? null) ? $input['product_name'] : '');
    if (preg_match('/\A[^\p{C}]{1,180}\z/u', $name) !== 1) {
        authJson(422, [
            'status' => 'error',
            'message' => 'product_name wajib diisi, maksimal 180 karakter.',
        ]);
    }

    $code = strtoupper(trim(is_string($input['product_code'] ?? null) ? $input['product_code'] : ''));
    if (preg_match('/\A[A-Z0-9][A-Z0-9._\/-]{0,49}\z/', $code) !== 1) {
        authJson(422, [
            'status' => 'error',
            'message' => 'product_code wajib diisi dan hanya boleh berisi huruf, angka, titik, garis bawah, garis miring, atau tanda hubung.',
        ]);
    }

    $barcode = trim(is_string($input['barcode'] ?? null) ? $input['barcode'] : '');
    if (mb_strlen($barcode, 'UTF-8') > 100 || preg_match('/\A[^\p{C}]*\z/u', $barcode) !== 1) {
        authJson(422, [
            'status' => 'error',
            'message' => 'barcode maksimal 100 karakter dan tidak boleh berisi karakter kontrol.',
        ]);
    }

    $storageLocation = trim(
        is_string($input['storage_location'] ?? null) ? $input['storage_location'] : ''
    );
    if (
        mb_strlen($storageLocation, 'UTF-8') > 100 ||
        preg_match('/\A[^\p{C}]*\z/u', $storageLocation) !== 1
    ) {
        authJson(422, [
            'status' => 'error',
            'message' => 'storage_location maksimal 100 karakter dan tidak boleh berisi karakter kontrol.',
        ]);
    }

    $fractional = $input['allows_fractional_stock'] ?? null;
    if (!in_array($fractional, [true, false, 0, 1], true)) {
        authJson(422, [
            'status' => 'error',
            'message' => 'allows_fractional_stock harus berupa boolean.',
        ]);
    }

    return [
        'product_name' => $name,
        'product_code' => $code,
        'barcode' => $barcode === '' ? null : $barcode,
        'category_id' => productOptionalId($input['category_id'] ?? null, 'category_id'),
        'dosage_form_id' => productOptionalId($input['dosage_form_id'] ?? null, 'dosage_form_id'),
        'storage_location' => $storageLocation === '' ? null : $storageLocation,
        'allows_fractional_stock' => (int) $fractional,
    ];
}

function productReadUnits(array $input, int $stockUnitId): array
{
    $units = $input['units'] ?? null;

    if (!is_array($units) || !array_is_list($units) || count($units) < 1 || count($units) > 20) {
        authJson(422, [
            'status' => 'error',
            'message' => 'units harus berupa daftar berisi 1 sampai 20 satuan produk.',
        ]);
    }

    $result = [];
    $seenUnitIds = [];
    $stockUnitFound = false;

    foreach ($units as $index => $unit) {
        $number = $index + 1;

        if (!is_array($unit)) {
            authJson(422, [
                'status' => 'error',
                'message' => "units nomor {$number} harus berupa object.",
            ]);
        }

        if (
            array_key_exists('selling_price', $unit) ||
            array_key_exists('purchase_price_reference', $unit)
        ) {
            authJson(422, [
                'status' => 'error',
                'message' => 'Harga produk tidak diatur melalui pembuatan master produk.',
            ]);
        }

        $unitId = filter_var(
            $unit['unit_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($unitId === false) {
            authJson(422, [
                'status' => 'error',
                'message' => "unit_id satuan nomor {$number} tidak valid.",
            ]);
        }

        if (isset($seenUnitIds[$unitId])) {
            authJson(422, [
                'status' => 'error',
                'message' => "unit_id satuan nomor {$number} duplikat.",
            ]);
        }
        $seenUnitIds[$unitId] = true;

        $factor = filter_var(
            $unit['conversion_factor'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($factor === false) {
            authJson(422, [
                'status' => 'error',
                'message' => "conversion_factor satuan nomor {$number} harus bilangan bulat positif.",
            ]);
        }

        $isStockUnit = (int) $unitId === $stockUnitId;
        if ($isStockUnit) {
            $stockUnitFound = true;

            if ((int) $factor !== 1) {
                authJson(422, [
                    'status' => 'error',
                    'message' => 'Faktor konversi satuan dasar harus 1.',
                ]);
            }
        } elseif ((int) $factor < 2) {
            authJson(422, [
                'status' => 'error',
                'message' => 'Faktor konversi satuan selain satuan dasar harus minimal 2.',
            ]);
        }

        $result[] = [
            'unit_id' => (int) $unitId,
            'conversion_factor' => (int) $factor,
            'is_stock_unit' => $isStockUnit ? 1 : 0,
        ];
    }

    if (!$stockUnitFound) {
        authJson(422, [
            'status' => 'error',
            'message' => 'Satuan dasar harus disertakan di dalam daftar units.',
        ]);
    }

    return $result;
}

function productReadMargin(mixed $value): string
{
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        authJson(422, [
            'status' => 'error',
            'message' => 'target_margin_percent wajib diisi dengan angka 0 sampai kurang dari 100.',
        ]);
    }

    $value = (string) $value;

    if (
        preg_match('/\A(?:0|[1-9][0-9]?)(?:\.[0-9]{1,2})?\z/', $value) !== 1 ||
        (float) $value >= 100
    ) {
        authJson(422, [
            'status' => 'error',
            'message' => 'target_margin_percent harus berupa angka 0 sampai kurang dari 100, maksimal 2 desimal.',
        ]);
    }

    return number_format((float) $value, 2, '.', '');
}

function productCheckReferences(PDO $db, array $profile, array $unitRows = []): void
{
    if ($profile['category_id'] !== null) {
        $stmt = $db->prepare(
            'SELECT category_id FROM categories WHERE category_id = ? AND is_active = 1 FOR UPDATE'
        );
        $stmt->execute([$profile['category_id']]);

        if (!$stmt->fetchColumn()) {
            authJson(422, [
                'status' => 'error',
                'message' => 'Kategori tidak ditemukan atau tidak aktif.',
            ]);
        }
    }

    if ($profile['dosage_form_id'] !== null) {
        $stmt = $db->prepare(
            'SELECT dosage_form_id FROM dosage_forms WHERE dosage_form_id = ? AND is_active = 1 FOR UPDATE'
        );
        $stmt->execute([$profile['dosage_form_id']]);

        if (!$stmt->fetchColumn()) {
            authJson(422, [
                'status' => 'error',
                'message' => 'Bentuk sediaan tidak ditemukan atau tidak aktif.',
            ]);
        }
    }

    $unitStmt = $db->prepare(
        'SELECT unit_id FROM units WHERE unit_id = ? AND is_active = 1 FOR UPDATE'
    );

    foreach ($unitRows as $unit) {
        $unitStmt->execute([$unit['unit_id']]);

        if (!$unitStmt->fetchColumn()) {
            authJson(422, [
                'status' => 'error',
                'message' => 'Satuan tidak ditemukan atau tidak aktif.',
            ]);
        }
    }
}

function productHandleDatabaseError(Throwable $error, string $context): never
{
    if (
        $error instanceof PDOException &&
        ((string) $error->getCode() === '23000' || ($error->errorInfo[0] ?? null) === '23000')
    ) {
        authJson(409, [
            'status' => 'error',
            'message' => 'product_code atau barcode sudah digunakan.',
        ]);
    }

    apiHandleDatabaseError($error, $context);
}