<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/api/catalogs/status.php';
require_once __DIR__ . '/CatalogEndpointTestCase.php';

final class CatalogStatusTest extends CatalogEndpointTestCase
{
    public function test_menonaktifkan_dan_mengaktifkan_semua_resource(): void
    {
        foreach (['categories', 'dosage_forms', 'units'] as $resource) {
            $id = $this->insertCatalogFixture($resource, 'Status', 1);

            $deactivate = $this->changeCatalogStatus(
                $resource,
                $id,
                ['is_active' => false]
            );

            $this->assertSame(200, $deactivate->statusCode);
            $this->assertSame('success', $deactivate->payload['status']);
            $this->assertSame(
                0,
                (int) $this->fetchCatalogFixture($resource, $id)['is_active']
            );

            $activate = $this->changeCatalogStatus(
                $resource,
                $id,
                ['is_active' => true]
            );

            $this->assertSame(200, $activate->statusCode);
            $this->assertSame(
                1,
                (int) $this->fetchCatalogFixture($resource, $id)['is_active']
            );
        }
    }

    public function test_menolak_id_body_dan_resource_tidak_valid(): void
    {
        $id = $this->insertCatalogFixture('categories', 'Invalid Status');

        $this->assertSame(
            422,
            $this->changeCatalogStatus(
                'categories',
                'abc',
                ['is_active' => false]
            )->statusCode
        );
        $this->assertSame(
            422,
            $this->changeCatalogStatus('categories', $id, [])->statusCode
        );
        $this->assertSame(
            422,
            $this->changeCatalogStatus(
                'categories',
                $id,
                ['is_active' => 'false']
            )->statusCode
        );
        $this->assertSame(
            422,
            $this->changeCatalogStatus(
                'categories',
                $id,
                ['is_active' => 2]
            )->statusCode
        );
        $this->assertSame(
            422,
            $this->changeCatalogStatus(
                'categories',
                $id,
                ['is_active' => false, 'extra' => true]
            )->statusCode
        );
        $this->assertSame(
            422,
            $this->changeCatalogStatus(
                'unknown',
                $id,
                ['is_active' => false]
            )->statusCode
        );

        $missingId = $this->missingCatalogId('categories');
        $notFound = $this->changeCatalogStatus(
            'categories',
            $missingId,
            ['is_active' => false]
        );

        $this->assertSame(404, $notFound->statusCode);
    }

    public function test_menolak_csrf_metode_dan_role_tidak_valid(): void
    {
        $id = $this->insertCatalogFixture('units', 'Status Guard');

        $csrfResponse = $this->changeCatalogStatus(
            'units',
            $id,
            ['is_active' => false],
            $this->adminActor,
            'PATCH',
            'csrf-salah'
        );
        $this->assertSame(403, $csrfResponse->statusCode);

        $methodResponse = $this->changeCatalogStatus(
            'units',
            $id,
            ['is_active' => false],
            $this->adminActor,
            'PUT'
        );
        $this->assertSame(405, $methodResponse->statusCode);

        $cashierResponse = $this->changeCatalogStatus(
            'units',
            $id,
            ['is_active' => false],
            ['employee_role' => 'kasir']
        );
        $this->assertSame(403, $cashierResponse->statusCode);
    }
}