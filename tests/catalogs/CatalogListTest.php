<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/api/catalogs/list.php';
require_once __DIR__ . '/CatalogEndpointTestCase.php';

final class CatalogListTest extends CatalogEndpointTestCase
{
    public function test_mencari_memfilter_dan_mempaginasi_semua_resource(): void
    {
        foreach (['categories', 'dosage_forms', 'units'] as $resource) {
            $firstId = $this->insertCatalogFixture($resource, 'Active A', 1);
            $secondId = $this->insertCatalogFixture($resource, 'Active B', 1);
            $this->insertCatalogFixture($resource, 'Inactive C', 0);

            $pageOne = $this->listCatalog($resource, [
                'page' => '1',
                'limit' => '1',
                'search' => $this->token,
                'active' => '1',
            ]);

            $this->assertSame(200, $pageOne->statusCode);
            $this->assertSame('success', $pageOne->payload['status']);
            $this->assertSame(
                ['page' => 1, 'limit' => 1, 'total' => 2],
                $pageOne->payload['pagination']
            );
            $this->assertCount(1, $pageOne->payload['data']);

            $meta = $this->catalogMeta($resource);
            $this->assertSame(
                $firstId,
                (int) $pageOne->payload['data'][0][$meta['id']]
            );

            $pageTwo = $this->listCatalog($resource, [
                'page' => '2',
                'limit' => '1',
                'search' => $this->token,
                'active' => '1',
            ]);

            $this->assertSame(200, $pageTwo->statusCode);
            $this->assertCount(1, $pageTwo->payload['data']);
            $this->assertSame(
                $secondId,
                (int) $pageTwo->payload['data'][0][$meta['id']]
            );

            $inactive = $this->listCatalog($resource, [
                'search' => $this->token,
                'active' => '0',
            ]);

            $this->assertSame(200, $inactive->statusCode);
            $this->assertSame(1, $inactive->payload['pagination']['total']);
        }
    }

    public function test_menolak_resource_dan_filter_tidak_valid(): void
    {
        $this->assertSame(422, $this->listCatalog('unknown')->statusCode);

        foreach ([
            ['page' => '0'],
            ['page' => '1000001'],
            ['page' => 'abc'],
            ['limit' => '0'],
            ['limit' => '101'],
            ['active' => '2'],
            ['search' => str_repeat('x', 101)],
            ['search' => ['bukan string']],
        ] as $query) {
            $this->assertSame(
                422,
                $this->listCatalog('categories', $query)->statusCode
            );
        }
    }

    public function test_menolak_metode_dan_role_tidak_diizinkan(): void
    {
        $methodResponse = $this->listCatalog(
            'categories',
            [],
            $this->adminActor,
            'POST'
        );
        $this->assertSame(405, $methodResponse->statusCode);

        $cashierResponse = $this->listCatalog(
            'categories',
            [],
            ['employee_role' => 'kasir']
        );
        $this->assertSame(403, $cashierResponse->statusCode);
    }
}