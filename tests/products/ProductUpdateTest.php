<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/api/products/update.php';
require_once __DIR__ . '/ProductEndpointTestCase.php';

final class ProductUpdateTest extends ProductEndpointTestCase
{
    public function test_memperbarui_profil_tanpa_mengubah_stok_atau_harga_satuan(): void
    {
        $productId = $this->insertProductFixture();

        $payload = [
            'product_code' => 'UPD-' . $this->token,
            'barcode' => null,
            'product_name' => 'Updated Product ' . $this->token,
            'category_id' => null,
            'dosage_form_id' => null,
            'storage_location' => 'Rak Baru',
            'allows_fractional_stock' => true,
        ];

        $this->setRequest('PUT', ['id' => $productId]);
        $response = $this->invoke(
            fn() => handleUpdateProduct(
                $this->db,
                $this->adminActor,
                json_encode($payload, JSON_THROW_ON_ERROR)
            )
        );

        $this->assertSame(200, $response->statusCode);

        $stmt = $this->db->prepare(
            'SELECT product_name, category_id, dosage_form_id,
                    product_stock, allows_fractional_stock
             FROM products
             WHERE product_id = ?'
        );
        $stmt->execute([$productId]);
        $product = $stmt->fetch();

        $this->assertSame($payload['product_name'], $product['product_name']);
        $this->assertNull($product['category_id']);
        $this->assertNull($product['dosage_form_id']);
        $this->assertSame('0.000', $product['product_stock']);
        $this->assertSame(1, (int) $product['allows_fractional_stock']);

        $stmt = $this->db->prepare(
            'SELECT conversion_factor, selling_price
             FROM product_units
             WHERE product_id = ? AND unit_id = ?'
        );
        $stmt->execute([$productId, $this->stockUnitId]);
        $unit = $stmt->fetch();

        $this->assertSame(1, (int) $unit['conversion_factor']);
        $this->assertSame('200.00', $unit['selling_price']);
    }

    public function test_menolak_update_stok_dan_reference_tidak_valid(): void
    {
        $productId = $this->insertProductFixture();
        $payload = [
            'product_code' => 'UPD-' . $this->token,
            'product_name' => 'Updated Product',
            'category_id' => $this->categoryId,
            'dosage_form_id' => $this->dosageFormId,
            'allows_fractional_stock' => false,
        ];

        $this->setRequest('PUT', ['id' => $productId]);
        $stockResponse = $this->invoke(
            fn() => handleUpdateProduct(
                $this->db,
                $this->adminActor,
                json_encode($payload + ['product_stock' => 50], JSON_THROW_ON_ERROR)
            )
        );
        $this->assertSame(422, $stockResponse->statusCode);

        $payload['category_id'] = 999999999;
        $referenceResponse = $this->invoke(
            fn() => handleUpdateProduct(
                $this->db,
                $this->adminActor,
                json_encode($payload, JSON_THROW_ON_ERROR)
            )
        );
        $this->assertSame(422, $referenceResponse->statusCode);
    }

    public function test_duplikasi_product_code_mengembalikan_409(): void
    {
        $firstId = $this->insertProductFixture();
        $secondId = $this->insertProductFixture();

        $stmt = $this->db->prepare(
            'SELECT product_code FROM products WHERE product_id = ?'
        );
        $stmt->execute([$secondId]);
        $duplicateCode = $stmt->fetchColumn();

        $payload = [
            'product_code' => $duplicateCode,
            'product_name' => 'Updated Product',
            'category_id' => $this->categoryId,
            'dosage_form_id' => $this->dosageFormId,
            'allows_fractional_stock' => false,
        ];

        $this->setRequest('PUT', ['id' => $firstId]);
        $response = $this->invoke(
            fn() => handleUpdateProduct(
                $this->db,
                $this->adminActor,
                json_encode($payload, JSON_THROW_ON_ERROR)
            )
        );

        $this->assertSame(409, $response->statusCode);
    }

    public function test_menolak_csrf_metode_role_dan_id_tidak_valid(): void
    {
        $productId = $this->insertProductFixture();
        $payload = [
            'product_code' => 'UPD-' . $this->token,
            'product_name' => 'Updated Product',
            'category_id' => null,
            'dosage_form_id' => null,
            'allows_fractional_stock' => false,
        ];

        $this->setRequest('PUT', ['id' => $productId]);
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'csrf-salah';
        $csrfResponse = $this->invoke(
            fn() => handleUpdateProduct(
                $this->db,
                $this->adminActor,
                json_encode($payload, JSON_THROW_ON_ERROR)
            )
        );
        $this->assertSame(403, $csrfResponse->statusCode);

        $this->setRequest('GET', ['id' => $productId]);
        $methodResponse = $this->invoke(
            fn() => handleUpdateProduct(
                $this->db,
                $this->adminActor,
                json_encode($payload, JSON_THROW_ON_ERROR)
            )
        );
        $this->assertSame(405, $methodResponse->statusCode);

        $this->setRequest('PUT', ['id' => 'ID-SALAH']);
        $invalidId = $this->invoke(
            fn() => handleUpdateProduct(
                $this->db,
                $this->adminActor,
                json_encode($payload, JSON_THROW_ON_ERROR)
            )
        );
        $this->assertSame(422, $invalidId->statusCode);

        $this->setRequest('PUT', ['id' => $productId]);
        $cashierResponse = $this->invoke(
            fn() => handleUpdateProduct(
                $this->db,
                ['employee_role' => 'kasir'],
                json_encode($payload, JSON_THROW_ON_ERROR)
            )
        );
        $this->assertSame(403, $cashierResponse->statusCode);
    }

    public function test_produk_tidak_ditemukan_mengembalikan_404(): void
    {
        $this->setRequest('PUT', [
            'id' => $this->productIdAt($this->sequenceBase + 1),
        ]);

        $payload = [
            'product_code' => 'UPD-' . $this->token,
            'product_name' => 'Updated Product',
            'category_id' => null,
            'dosage_form_id' => null,
            'allows_fractional_stock' => false,
        ];

        $response = $this->invoke(
            fn() => handleUpdateProduct(
                $this->db,
                $this->adminActor,
                json_encode($payload, JSON_THROW_ON_ERROR)
            )
        );

        $this->assertSame(404, $response->statusCode);
    }
}