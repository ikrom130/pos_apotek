<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/api/catalogs/update.php';
require_once __DIR__ . '/CatalogEndpointTestCase.php';

final class CatalogUpdateTest extends CatalogEndpointTestCase
{
    public function test_memperbarui_record_semua_resource(): void
    {
        foreach (['categories', 'dosage_forms', 'units'] as $resource) {
            $id = $this->insertCatalogFixture($resource, 'Before Update');
            $meta = $this->catalogMeta($resource);
            $payload = $this->validCatalogPayload($resource, 'After Update');

            $response = $this->updateCatalog($resource, $id, $payload);

            $this->assertSame(200, $response->statusCode);
            $this->assertSame('success', $response->payload['status']);
            $this->assertSame(
                'Data katalog diperbarui.',
                $response->payload['message']
            );

            $row = $this->fetchCatalogFixture($resource, $id);
            $this->assertSame($payload[$meta['name']], $row[$meta['name']]);

            if ($meta['description'] !== null) {
                $this->assertSame($payload['description'], $row['description']);
            }

            if ($meta['symbol'] !== null) {
                $this->assertSame($payload['unit_symbol'], $row['unit_symbol']);
            }
        }
    }

    public function test_menolak_id_resource_dan_payload_tidak_valid(): void
    {
        $this->assertSame(
            422,
            $this->updateCatalog(
                'categories',
                'abc',
                ['category_name' => 'Valid']
            )->statusCode
        );

        $this->assertSame(
            422,
            $this->updateCatalog(
                'categories',
                1,
                ['category_name' => '']
            )->statusCode
        );

        $this->assertSame(
            422,
            $this->updateCatalog(
                'unknown',
                1,
                ['name' => 'Invalid']
            )->statusCode
        );

        $missingId = $this->missingCatalogId('categories');
        $notFound = $this->updateCatalog(
            'categories',
            $missingId,
            ['category_name' => $this->catalogName('categories', 'Missing')]
        );

        $this->assertSame(404, $notFound->statusCode);
    }

    public function test_menolak_nama_duplikat_dan_simbol_unit_duplikat(): void
    {
        foreach (['categories', 'dosage_forms', 'units'] as $resource) {
            $firstId = $this->insertCatalogFixture($resource, 'Conflict First');
            $this->insertCatalogFixture($resource, 'Conflict Second');

            $meta = $this->catalogMeta($resource);
            $payload = $this->validCatalogPayload($resource, 'Conflict Update');
            $payload[$meta['name']] = $this->catalogName($resource, 'Conflict Second');

            $response = $this->updateCatalog($resource, $firstId, $payload);
            $this->assertSame(409, $response->statusCode);
        }

        $firstId = $this->insertCatalogFixture('units', 'Symbol First');
        $secondId = $this->insertCatalogFixture('units', 'Symbol Second');
        $second = $this->fetchCatalogFixture('units', $secondId);

        $payload = $this->validCatalogPayload('units', 'Symbol Conflict');
        $payload['unit_symbol'] = $second['unit_symbol'];

        $this->assertSame(
            409,
            $this->updateCatalog('units', $firstId, $payload)->statusCode
        );
    }

    public function test_menolak_csrf_metode_dan_role_tidak_valid(): void
    {
        $id = $this->insertCatalogFixture('dosage_forms', 'Update Guard');
        $payload = $this->validCatalogPayload('dosage_forms', 'Update Guard New');

        $csrfResponse = $this->updateCatalog(
            'dosage_forms',
            $id,
            $payload,
            $this->adminActor,
            'PUT',
            'csrf-salah'
        );
        $this->assertSame(403, $csrfResponse->statusCode);

        $methodResponse = $this->updateCatalog(
            'dosage_forms',
            $id,
            $payload,
            $this->adminActor,
            'POST'
        );
        $this->assertSame(405, $methodResponse->statusCode);

        $cashierResponse = $this->updateCatalog(
            'dosage_forms',
            $id,
            $payload,
            ['employee_role' => 'kasir']
        );
        $this->assertSame(403, $cashierResponse->statusCode);
    }
}