<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/api/products/create.php';
require_once __DIR__ . '/ProductEndpointTestCase.php';

final class ProductCreateTest extends ProductEndpointTestCase
{
    public function test_membuat_produk_dengan_stok_nol_dan_satuan_terkonversi(): void
    {
        $this->setRequest('POST');

        $response = $this->createProductPayload();

        $expectedId = $this->productIdAt($this->sequenceBase + 1);
        $this->productIds[] = $expectedId;

        $this->assertSame(201, $response->statusCode);
        $this->assertSame($expectedId, $response->payload['product_id']);

        $stmt = $this->db->prepare(
            'SELECT product_stock, stock_unit_id, is_active
             FROM products
             WHERE product_id = ?'
        );
        $stmt->execute([$expectedId]);
        $product = $stmt->fetch();

        $this->assertIsArray($product);
        $this->assertSame('0.000', $product['product_stock']);
        $this->assertSame($this->stockUnitId, (int) $product['stock_unit_id']);
        $this->assertSame(1, (int) $product['is_active']);

        $stmt = $this->db->prepare(
            'SELECT unit_id, conversion_factor, is_stock_unit,
                    purchase_price_reference, selling_price
             FROM product_units
             WHERE product_id = ?
             ORDER BY is_stock_unit DESC'
        );
        $stmt->execute([$expectedId]);
        $units = $stmt->fetchAll();

        $this->assertCount(2, $units);
        $this->assertSame($this->stockUnitId, (int) $units[0]['unit_id']);
        $this->assertSame(1, (int) $units[0]['conversion_factor']);
        $this->assertSame(1, (int) $units[0]['is_stock_unit']);
        $this->assertSame($this->purchaseUnitId, (int) $units[1]['unit_id']);
        $this->assertSame(10, (int) $units[1]['conversion_factor']);
        $this->assertSame(0, (int) $units[1]['is_stock_unit']);
        $this->assertSame('0.00', $units[0]['selling_price']);
        $this->assertSame('0.00', $units[1]['purchase_price_reference']);

        $stmt = $this->db->prepare(
            'SELECT target_margin_percent, updated_by
             FROM product_pricing_settings
             WHERE product_id = ?'
        );
        $stmt->execute([$expectedId]);
        $pricing = $stmt->fetch();

        $this->assertSame('35.00', $pricing['target_margin_percent']);
        $this->assertSame($this->employeeId, $pricing['updated_by']);
    }

    public function test_mengizinkan_category_dan_dosage_form_null(): void
    {
        $this->setRequest('POST');

        $response = $this->createProductPayload([
            'product_code' => 'NULL-' . $this->token,
            'category_id' => null,
            'dosage_form_id' => null,
            'units' => [
                [
                    'unit_id' => $this->stockUnitId,
                    'conversion_factor' => 1,
                ],
            ],
        ]);

        $productId = $response->payload['product_id'];
        $this->productIds[] = $productId;

        $this->assertSame(201, $response->statusCode);

        $stmt = $this->db->prepare(
            'SELECT category_id, dosage_form_id, product_stock
             FROM products
             WHERE product_id = ?'
        );
        $stmt->execute([$productId]);
        $product = $stmt->fetch();

        $this->assertNull($product['category_id']);
        $this->assertNull($product['dosage_form_id']);
        $this->assertSame('0.000', $product['product_stock']);
    }

    public function test_menolak_csrf_metode_dan_role_tidak_valid(): void
    {
        $this->setRequest('POST');
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'csrf-salah';

        $csrfResponse = $this->createProductPayload();
        $this->assertSame(403, $csrfResponse->statusCode);

        $this->setRequest('GET');
        $methodResponse = $this->createProductPayload();
        $this->assertSame(405, $methodResponse->statusCode);

        $this->setRequest('POST');
        $cashierResponse = $this->invoke(
            fn() => handleCreateProduct(
                $this->db,
                ['employee_role' => 'kasir'],
                json_encode($this->validPayload(), JSON_THROW_ON_ERROR)
            )
        );
        $this->assertSame(403, $cashierResponse->statusCode);
    }

    public function test_menolak_stok_duplikasi_satuan_faktor_dan_margin_tidak_valid(): void
    {
        $this->setRequest('POST');

        $stockResponse = $this->createProductPayload([
            'product_stock' => 10,
        ]);
        $this->assertSame(422, $stockResponse->statusCode);

        $duplicateUnits = $this->validPayload([
            'units' => [
                ['unit_id' => $this->stockUnitId, 'conversion_factor' => 1],
                ['unit_id' => $this->stockUnitId, 'conversion_factor' => 1],
            ],
        ]);
        $duplicateResponse = $this->invoke(
            fn() => handleCreateProduct(
                $this->db,
                $this->adminActor,
                json_encode($duplicateUnits, JSON_THROW_ON_ERROR)
            )
        );
        $this->assertSame(422, $duplicateResponse->statusCode);

        $factorResponse = $this->createProductPayload([
            'units' => [
                ['unit_id' => $this->stockUnitId, 'conversion_factor' => 2],
            ],
        ]);
        $this->assertSame(422, $factorResponse->statusCode);

        $marginResponse = $this->createProductPayload([
            'target_margin_percent' => 100,
        ]);
        $this->assertSame(422, $marginResponse->statusCode);
    }

    public function test_menolak_reference_yang_tidak_aktif_atau_tidak_ada(): void
    {
        $this->setRequest('POST');

        $response = $this->createProductPayload([
            'category_id' => 999999999,
        ]);

        $this->assertSame(422, $response->statusCode);
    }

    public function test_duplikasi_product_code_mengembalikan_409_dan_rollback_sequence(): void
    {
        $existingId = $this->insertProductFixture();
        $stmt = $this->db->prepare(
            'SELECT product_code FROM products WHERE product_id = ?'
        );
        $stmt->execute([$existingId]);
        $duplicateCode = $stmt->fetchColumn();

        $this->setRequest('POST');
        $response = $this->createProductPayload([
            'product_code' => $duplicateCode,
        ]);

        $this->assertSame(409, $response->statusCode);
        $this->assertSame(
            $this->sequenceBase,
            (int) $this->db->query(
                "SELECT last_id_recorded FROM id_sequences WHERE sequence_key = 'product'"
            )->fetchColumn()
        );

        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM products WHERE product_id = ?'
        );
        $stmt->execute([$this->productIdAt($this->sequenceBase + 1)]);
        $this->assertSame(0, (int) $stmt->fetchColumn());
    }
}