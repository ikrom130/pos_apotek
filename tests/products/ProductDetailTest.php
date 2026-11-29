<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/api/products/detail.php';
require_once __DIR__ . '/ProductEndpointTestCase.php';

final class ProductDetailTest extends ProductEndpointTestCase
{
    public function test_mengembalikan_produk_satuan_dan_margin(): void
    {
        $productId = $this->insertProductFixture();

        $this->setRequest('GET', ['id' => $productId]);

        $response = $this->invoke(
            fn() => handleDetailProduct($this->db, $this->adminActor)
        );

        $this->assertSame(200, $response->statusCode);
        $this->assertSame($productId, $response->payload['data']['product_id']);
        $this->assertSame('35.00', $response->payload['data']['target_margin_percent']);
        $this->assertCount(2, $response->payload['data']['units']);
        $this->assertSame(
            '0.000',
            $response->payload['data']['product_stock']
        );
    }

    public function test_menolak_id_tidak_valid_dan_produk_tidak_ditemukan(): void
    {
        $this->setRequest('GET', ['id' => 'ID-SALAH']);

        $invalidResponse = $this->invoke(
            fn() => handleDetailProduct($this->db, $this->adminActor)
        );
        $this->assertSame(422, $invalidResponse->statusCode);

        $this->setRequest('GET', ['id' => $this->productIdAt($this->sequenceBase + 1)]);

        $missingResponse = $this->invoke(
            fn() => handleDetailProduct($this->db, $this->adminActor)
        );
        $this->assertSame(404, $missingResponse->statusCode);
    }

    public function test_menolak_metode_dan_role_tidak_valid(): void
    {
        $productId = $this->insertProductFixture();

        $this->setRequest('POST', ['id' => $productId]);
        $methodResponse = $this->invoke(
            fn() => handleDetailProduct($this->db, $this->adminActor)
        );
        $this->assertSame(405, $methodResponse->statusCode);

        $this->setRequest('GET', ['id' => $productId]);
        $cashierResponse = $this->invoke(
            fn() => handleDetailProduct($this->db, ['employee_role' => 'kasir'])
        );
        $this->assertSame(403, $cashierResponse->statusCode);
    }
}