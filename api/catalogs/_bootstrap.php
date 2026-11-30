<?php

declare(strict_types=1);

if (!defined('APP_TESTING') && !defined('CATALOG_API_ENTRY')) {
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

function catalogConfig(): array
{
    $resource = apiQueryValue('resource');

    $catalogs = [
        'categories' => [
            'table' => 'categories',
            'id' => 'category_id',
            'name' => 'category_name',
            'description' => 'description',
            'symbol' => null,
            'name_max' => 100,
        ],
        'dosage_forms' => [
            'table' => 'dosage_forms',
            'id' => 'dosage_form_id',
            'name' => 'form_name',
            'description' => 'description',
            'symbol' => null,
            'name_max' => 100,
        ],
        'units' => [
            'table' => 'units',
            'id' => 'unit_id',
            'name' => 'unit_name',
            'description' => null,
            'symbol' => 'unit_symbol',
            'name_max' => 50,
        ],
    ];

    if (!isset($catalogs[$resource])) {
        authJson(422, [
            'status' => 'error',
            'message' => 'resource harus categories, dosage_forms, atau units.',
        ]);
    }

    return $catalogs[$resource];
}

function catalogRequireId(array $config): int
{
    $id = filter_var(
        apiQueryValue('id'),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($id === false) {
        authJson(422, [
            'status' => 'error',
            'message' => 'id harus berupa bilangan bulat positif.',
        ]);
    }

    return $id;
}

function catalogReadData(array $input, array $config): array
{
    $allowed = [$config['name']];
    if ($config['description'] !== null) {
        $allowed[] = $config['description'];
    }
    if ($config['symbol'] !== null) {
        $allowed[] = $config['symbol'];
    }

    foreach (array_keys($input) as $key) {
        if (!in_array($key, $allowed, true)) {
            authJson(422, [
                'status' => 'error',
                'message' => "Field {$key} tidak dikenal untuk resource ini.",
            ]);
        }
    }

    $name = trim(
        is_string($input[$config['name']] ?? null)
            ? $input[$config['name']]
            : ''
    );

    if (
        mb_strlen($name, 'UTF-8') < 1 ||
        mb_strlen($name, 'UTF-8') > $config['name_max'] ||
        preg_match('/\A[^\p{C}]+\z/u', $name) !== 1
    ) {
        authJson(422, [
            'status' => 'error',
            'message' => "{$config['name']} wajib diisi, maksimal {$config['name_max']} karakter.",
        ]);
    }

    $data = [$config['name'] => $name];

    if ($config['description'] !== null) {
        $description = trim(
            is_string($input[$config['description']] ?? null)
                ? $input[$config['description']]
                : ''
        );

        if (
            mb_strlen($description, 'UTF-8') > 255 ||
            preg_match('/\A[^\p{C}]*\z/u', $description) !== 1
        ) {
            authJson(422, [
                'status' => 'error',
                'message' => 'description maksimal 255 karakter.',
            ]);
        }

        $data[$config['description']] = $description === '' ? null : $description;
    }

    if ($config['symbol'] !== null) {
        $symbol = trim(
            is_string($input[$config['symbol']] ?? null)
                ? $input[$config['symbol']]
                : ''
        );

        if (
            mb_strlen($symbol, 'UTF-8') > 20 ||
            preg_match('/\A[^\p{C}]*\z/u', $symbol) !== 1
        ) {
            authJson(422, [
                'status' => 'error',
                'message' => 'unit_symbol maksimal 20 karakter.',
            ]);
        }

        $data[$config['symbol']] = $symbol === '' ? null : $symbol;
    }

    return $data;
}

function catalogHandleDatabaseError(Throwable $error, string $context): never
{
    if (
        $error instanceof PDOException &&
        ((string) $error->getCode() === '23000' || ($error->errorInfo[0] ?? null) === '23000')
    ) {
        authJson(409, [
            'status' => 'error',
            'message' => 'Nama atau simbol sudah digunakan.',
        ]);
    }

    apiHandleDatabaseError($error, $context);
}