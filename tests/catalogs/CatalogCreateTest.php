<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/api/catalogs/create.php';
require_once __DIR__ . '/CatalogEndpointTestCase.php';

final class CatalogCreateTest extends CatalogEndpointTestCase
{
    public function test_membuat_record_semua_resource(): void
    {
        foreach (['categories', 'dosage_forms', 'units'] as $resource) {
            $payload = $this->validCatalogPayload($resource);
            $meta = $this->catalogMeta($resource);

            $response = $this->createCatalog($resource, $payload);

            $this->assertSame(201, $response->statusCode);
            $this->assertSame('success', $response->payload['status']);
            $this->assertGreaterThan(0, (int) $response->payload['id']);

            $id = (int) $response->payload['id'];
            $this->trackCatalogFixture($resource, $id);
            $row = $this->fetchCatalogFixture($resource, $id);

            $this->assertSame(
                $payload[$meta['name']],
                $row[$meta['name']]
            );
            $this->assertSame(1, (int) $row['is_active']);

            if ($meta['description'] !== null) {
                $this->assertSame(
                    $payload['description'],
                    $row['description']
                );
            }

            if ($meta['symbol'] !== null) {
                $this->assertSame(
                    $payload['unit_symbol'],
                    $row['unit_symbol']
                );
            }
        }
    }

    public function test_field_opsional_kosong_disimpan_sebagai_null(): void
    {
        $category = $this->createCatalog('categories', [
            'category_name' => $this->catalogName('categories', 'No Description'),
            'description' => '',
        ]);
        $this->assertSame(201, $category->statusCode);
        $this->trackCatalogFixture('categories', (int) $category->payload['id']);

        $unit = $this->createCatalog('units', [
            'unit_name' => $this->catalogName('units', 'No Symbol'),
            'unit_symbol' => '',
        ]);
        $this->assertSame(201, $unit->statusCode);
        $this->trackCatalogFixture('units', (int) $unit->payload['id']);

        $this->assertNull(
            $this->fetchCatalogFixture('categories', (int) $category->payload['id'])['description']
        );
        $this->assertNull(
            $this->fetchCatalogFixture('units', (int) $unit->payload['id'])['unit_symbol']
        );
    }

    public function test_menolak_payload_tidak_valid(): void
    {
        $cases = [
            ['categories', ['category_name' => '   ']],
            ['categories', ['category_name' => str_repeat('x', 101)]],
            ['dosage_forms', ['form_name' => str_repeat('x', 101)]],
            ['units', ['unit_name' => str_repeat('x', 51)]],
            ['categories', [
                'category_name' => $this->catalogName('categories', 'Long Description'),
                'description' => str_repeat('x', 256),
            ]],
            ['units', [
                'unit_name' => $this->catalogName('units', 'Long Symbol'),
                'unit_symbol' => str_repeat('x', 21),
            ]],
            ['units', [
                'unit_name' => $this->catalogName('units', 'Unknown Field'),
                'description' => 'Field ini tidak didukung.',
            ]],
        ];

        foreach ($cases as [$resource, $payload]) {
            $response = $this->createCatalog($resource, $payload);
            $this->assertSame(422, $response->statusCode);
        }

        $this->assertSame(
            422,
            $this->createCatalog('unknown', ['name' => 'Invalid'])->statusCode
        );
    }

    public function test_menolak_nama_duplikat_dan_simbol_unit_duplikat(): void
    {
        foreach (['categories', 'dosage_forms', 'units'] as $resource) {
            $this->insertCatalogFixture($resource, 'Duplicate');

            $payload = $this->validCatalogPayload($resource, 'New');
            $meta = $this->catalogMeta($resource);
            $payload[$meta['name']] = $this->catalogName($resource, 'Duplicate');

            $response = $this->createCatalog($resource, $payload);

            $this->assertSame(409, $response->statusCode);
            $this->assertSame(
                'Nama atau simbol sudah digunakan.',
                $response->payload['message']
            );
        }

        $symbol = strtoupper('T' . substr($this->token, 0, 8) . 'X');
        $this->insertCatalogFixture('units', 'Symbol Existing', 1, [
            'unit_symbol' => $symbol,
        ]);

        $payload = $this->validCatalogPayload('units', 'Symbol New');
        $payload['unit_symbol'] = $symbol;

        $this->assertSame(
            409,
            $this->createCatalog('units', $payload)->statusCode
        );
    }

    public function test_menolak_csrf_metode_dan_role_tidak_valid(): void
    {
        $payload = $this->validCatalogPayload('categories');

        $csrfResponse = $this->createCatalog(
            'categories',
            $payload,
            $this->adminActor,
            'POST',
            'csrf-salah'
        );
        $this->assertSame(403, $csrfResponse->statusCode);

        $methodResponse = $this->createCatalog(
            'categories',
            $payload,
            $this->adminActor,
            'GET'
        );
        $this->assertSame(405, $methodResponse->statusCode);

        $cashierResponse = $this->createCatalog(
            'categories',
            $payload,
            ['employee_role' => 'kasir']
        );
        $this->assertSame(403, $cashierResponse->statusCode);
    }
}