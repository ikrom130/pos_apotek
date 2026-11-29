<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/api/products/status.php';
require_once __DIR__ . '/ProductEndpointTestCase.php';

final class ProductStatusTest extends ProductEndpointTestCase
{
    public function test_dapat_menonaktifkan_dan_mengaktifkan_produk(): void
    {
        $productId = $this->insertProductFixture();

        $this->setRequest('PATCH', ['id' => $productId]);
        $inactive = $this->invoke(
            fn() => handleProductStatus(
                $this->db,
                $this->adminActor,
                json_encode(['is_active' => false], JSON_THROW_ON_ERROR)
            )
        );

        $this->assertSame(200, $inactive->statusCode);
        $this->assertSame(
            0,
            (int) $this->db->query(
                'SELECT is_active FROM products WHERE product_id = ' .
                $this->db->quote($productId)
            )->fetchColumn()
        );

        $this->setRequest('PATCH', ['id' => $productId]);
        $active = $this->invoke(
            fn() => handleProductStatus(
                $this->db,
                $this->adminActor,
                json_encode(['is_active' => true], JSON_THROW_ON_ERROR)
            )
        );

        $this->assertSame(200, $active->statusCode);
        $this->assertSame(
            1,
            (int) $this->db->query(
                'SELECT is_active FROM products WHERE product_id = ' .
                $this->db->quote($productId)
            )->fetchColumn()
        );
    }

    public function test_menolak_is_active_tidak_valid(): void
    {
        $productId = $this->insertProductFixture();
        $this->setRequest('PATCH', ['id' => $productId]);

        $response = $this->invoke(
            fn() => handleProductStatus(
                $this->db,
                $this->adminActor,
                json_encode(['is_active' => 'yes'], JSON_THROW_ON_ERROR)
            )
        );

        $this->assertSame(422, $response->statusCode);
    }

    public function test_menolak_csrf_metode_dan_role_tidak_valid(): void
    {
        $productId = $this->insertProductFixture();
        $body = json_encode(['is_active' => false], JSON_THROW_ON_ERROR);

        $this->setRequest('PATCH', ['id' => $productId]);
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'csrf-salah';
        $csrfResponse = $this->invoke(
            fn() => handleProductStatus($this->db, $this->adminActor, $body)
        );
        $this->assertSame(403, $csrfResponse->statusCode);

        $this->setRequest('GET', ['id' => $productId]);
        $methodResponse = $this->invoke(
            fn() => handleProductStatus($this->db, $this->adminActor, $body)
        );
        $this->assertSame(405, $methodResponse->statusCode);

        $this->setRequest('PATCH', ['id' => $productId]);
        $cashierResponse = $this->invoke(
            fn() => handleProductStatus(
                $this->db,
                ['employee_role' => 'kasir'],
                $body
            )
        );
        $this->assertSame(403, $cashierResponse->statusCode);
    }

    public function test_menolak_id_tidak_valid_dan_produk_tidak_ditemukan(): void
    {
        $this->setRequest('PATCH', ['id' => 'ID-SALAH']);
        $invalidId = $this->invoke(
            fn() => handleProductStatus(
                $this->db,
                $this->adminActor,
                json_encode(['is_active' => false], JSON_THROW_ON_ERROR)
            )
        );
        $this->assertSame(422, $invalidId->statusCode);

        $this->setRequest('PATCH', [
            'id' => $this->productIdAt($this->sequenceBase + 1),
        ]);
        $missing = $this->invoke(
            fn() => handleProductStatus(
                $this->db,
                $this->adminActor,
                json_encode(['is_active' => false], JSON_THROW_ON_ERROR)
            )
        );
        $this->assertSame(404, $missing->statusCode);
    }
}