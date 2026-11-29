<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/api/products/list.php';
require_once __DIR__ . '/ProductEndpointTestCase.php';

final class ProductListTest extends ProductEndpointTestCase
{
    public function test_mencari_produk_dan_menerapkan_filter_aktif(): void
    {
        $productId = $this->insertProductFixture();

        $this->setRequest('GET', [
            'page' => '1',
            'limit' => '20',
            'search' => 'TST-' . $this->token,
            'active' => '1',
        ]);

        $response = $this->invoke(
            fn() => handleListProducts($this->db, $this->adminActor)
        );

        $this->assertSame(200, $response->statusCode);
        $this->assertSame(1, $response->payload['pagination']['total']);
        $this->assertSame($productId, $response->payload['data'][0]['product_id']);
        $this->assertSame(
            $this->stockUnitId,
            (int) $response->payload['data'][0]['stock_unit_id']
        );

        $this->setRequest('GET', [
            'page' => '1',
            'limit' => '20',
            'search' => 'TST-' . $this->token,
            'active' => '0',
        ]);

        $inactiveResponse = $this->invoke(
            fn() => handleListProducts($this->db, $this->adminActor)
        );

        $this->assertSame(200, $inactiveResponse->statusCode);
        $this->assertSame(0, $inactiveResponse->payload['pagination']['total']);
        $this->assertSame([], $inactiveResponse->payload['data']);
    }

    public function test_menolak_filter_pagination_tidak_valid(): void
    {
        $this->setRequest('GET', ['page' => '0']);

        $response = $this->invoke(
            fn() => handleListProducts($this->db, $this->adminActor)
        );

        $this->assertSame(422, $response->statusCode);
    }

    public function test_menolak_metode_dan_role_tidak_valid(): void
    {
        $this->setRequest('POST');
        $methodResponse = $this->invoke(
            fn() => handleListProducts($this->db, $this->adminActor)
        );
        $this->assertSame(405, $methodResponse->statusCode);

        $this->setRequest('GET');
        $cashierResponse = $this->invoke(
            fn() => handleListProducts($this->db, ['employee_role' => 'kasir'])
        );
        $this->assertSame(403, $cashierResponse->statusCode);
    }
}