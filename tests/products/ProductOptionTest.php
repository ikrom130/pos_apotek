<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/api/products/options.php';
require_once __DIR__ . '/ProductEndpointTestCase.php';

final class ProductOptionTest extends ProductEndpointTestCase
{
    public function test_mengembalikan_kategori_bentuk_dan_satuan_aktif(): void
    {
        $this->setRequest('GET');

        $response = $this->invoke(
            fn() => handleProductOptions($this->db, $this->adminActor)
        );

        $this->assertSame(200, $response->statusCode);
        $this->assertSame('success', $response->payload['status']);
        $this->assertContains(
            $this->categoryId,
            array_column($response->payload['data']['categories'], 'category_id')
        );
        $this->assertContains(
            $this->dosageFormId,
            array_column($response->payload['data']['dosage_forms'], 'dosage_form_id')
        );
        $this->assertContains(
            $this->stockUnitId,
            array_column($response->payload['data']['units'], 'unit_id')
        );
    }

    public function test_menolak_metode_selain_get(): void
    {
        $this->setRequest('POST');

        $response = $this->invoke(
            fn() => handleProductOptions($this->db, $this->adminActor)
        );

        $this->assertSame(405, $response->statusCode);
    }

    public function test_menolak_role_kasir(): void
    {
        $this->setRequest('GET');
        $cashier = ['employee_role' => 'kasir'];

        $response = $this->invoke(
            fn() => handleProductOptions($this->db, $cashier)
        );

        $this->assertSame(403, $response->statusCode);
    }
}