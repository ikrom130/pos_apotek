<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/api/catalogs/detail.php';
require_once __DIR__ . '/CatalogEndpointTestCase.php';

final class CatalogDetailTest extends CatalogEndpointTestCase
{
    public function test_mengambil_detail_semua_resource(): void
    {
        foreach (['categories', 'dosage_forms', 'units'] as $resource) {
            $id = $this->insertCatalogFixture($resource, 'Detail');
            $meta = $this->catalogMeta($resource);

            $response = $this->detailCatalog($resource, $id);

            $this->assertSame(200, $response->statusCode);
            $this->assertSame('success', $response->payload['status']);
            $this->assertSame($id, (int) $response->payload['data'][$meta['id']]);
            $this->assertSame(
                $this->catalogName($resource, 'Detail'),
                $response->payload['data'][$meta['name']]
            );
            $this->assertArrayHasKey('created_at', $response->payload['data']);
            $this->assertArrayHasKey('updated_at', $response->payload['data']);

            if ($resource === 'units') {
                $this->assertArrayHasKey('unit_symbol', $response->payload['data']);
            } else {
                $this->assertArrayHasKey('description', $response->payload['data']);
            }
        }
    }

    public function test_menolak_id_dan_resource_tidak_valid(): void
    {
        $this->assertSame(422, $this->detailCatalog('categories', null)->statusCode);
        $this->assertSame(422, $this->detailCatalog('categories', 'abc')->statusCode);
        $this->assertSame(422, $this->detailCatalog('unknown', 1)->statusCode);
    }

    public function test_mengembalikan_404_jika_record_tidak_ditemukan(): void
    {
        $missingId = $this->missingCatalogId('categories');

        $response = $this->detailCatalog('categories', $missingId);

        $this->assertSame(404, $response->statusCode);
        $this->assertSame(
            'Data katalog tidak ditemukan.',
            $response->payload['message']
        );
    }

    public function test_menolak_metode_dan_role_tidak_diizinkan(): void
    {
        $id = $this->insertCatalogFixture('units', 'Guard');

        $methodResponse = $this->detailCatalog(
            'units',
            $id,
            $this->adminActor,
            'POST'
        );
        $this->assertSame(405, $methodResponse->statusCode);

        $cashierResponse = $this->detailCatalog(
            'units',
            $id,
            ['employee_role' => 'kasir']
        );
        $this->assertSame(403, $cashierResponse->statusCode);
    }
}