<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

abstract class ProductEndpointTestCase extends TestCase
{
    protected PDO $db;
    protected array $adminActor;

    protected int $categoryId = 0;
    protected int $dosageFormId = 0;
    protected int $stockUnitId = 0;
    protected int $purchaseUnitId = 0;
    protected string $employeeId = '';

    protected string $token = '';
    protected int $sequenceBase = 0;
    protected bool $productSequenceExisted = false;
    protected ?int $productSequenceBefore = null;
    protected int $fixtureProductOffset = 2;

    /** @var string[] */
    protected array $productIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $dbCfg = $GLOBALS['testDbConfig'];
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $dbCfg['host'],
            $dbCfg['dbname'],
            $dbCfg['charset']
        );

        $this->db = new PDO($dsn, $dbCfg['user'], $dbCfg['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        if ($this->db->query('SELECT DATABASE()')->fetchColumn() !== 'test_pos_apotek_target') {
            throw new RuntimeException('Product test hanya boleh memakai database test_pos_apotek_target.');
        }

        $this->token = bin2hex(random_bytes(5));
        $this->prepareProductSequence();
        $this->createReferenceFixtures();

        $this->employeeId = 'EMP-' . (string) random_int(10000000000, 99999999999);
        $username = 'product_test_' . $this->token;

        $employee = $this->db->prepare(
            'INSERT INTO employees (
                employee_id, employee_name, employee_role, employee_phone,
                employee_username, employee_password, is_active
             ) VALUES (?, ?, \'admin\', NULL, ?, ?, 1)'
        );
        $employee->execute([
            $this->employeeId,
            'Product Test Actor',
            $username,
            password_hash('TestOnlyPassword123!', PASSWORD_DEFAULT),
        ]);

        $this->adminActor = [
            'employee_id' => $this->employeeId,
            'employee_name' => 'Product Test Actor',
            'employee_role' => 'admin',
            'employee_username' => $username,
        ];

        $this->setRequest('GET');
    }

    protected function tearDown(): void
    {
        if (isset($this->db) && $this->db instanceof PDO) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            $productIds = array_values(array_unique($this->productIds));
            if ($productIds !== []) {
                $placeholders = implode(',', array_fill(0, count($productIds), '?'));

                $stmt = $this->db->prepare(
                    "DELETE FROM product_price_proposals WHERE product_id IN ({$placeholders})"
                );
                $stmt->execute($productIds);

                $stmt = $this->db->prepare(
                    "DELETE FROM product_units WHERE product_id IN ({$placeholders})"
                );
                $stmt->execute($productIds);

                $stmt = $this->db->prepare(
                    "DELETE FROM product_pricing_settings WHERE product_id IN ({$placeholders})"
                );
                $stmt->execute($productIds);

                $stmt = $this->db->prepare(
                    "DELETE FROM products WHERE product_id IN ({$placeholders})"
                );
                $stmt->execute($productIds);
            }

            if ($this->employeeId !== '') {
                $stmt = $this->db->prepare('DELETE FROM employees WHERE employee_id = ?');
                $stmt->execute([$this->employeeId]);
            }

            if ($this->categoryId > 0) {
                $stmt = $this->db->prepare('DELETE FROM categories WHERE category_id = ?');
                $stmt->execute([$this->categoryId]);
            }

            if ($this->dosageFormId > 0) {
                $stmt = $this->db->prepare('DELETE FROM dosage_forms WHERE dosage_form_id = ?');
                $stmt->execute([$this->dosageFormId]);
            }

            if ($this->stockUnitId > 0) {
                $stmt = $this->db->prepare('DELETE FROM units WHERE unit_id = ?');
                $stmt->execute([$this->stockUnitId]);
            }

            if ($this->purchaseUnitId > 0) {
                $stmt = $this->db->prepare('DELETE FROM units WHERE unit_id = ?');
                $stmt->execute([$this->purchaseUnitId]);
            }

            if ($this->productSequenceExisted) {
                $stmt = $this->db->prepare(
                    'UPDATE id_sequences SET last_id_recorded = ? WHERE sequence_key = \'product\''
                );
                $stmt->execute([$this->productSequenceBefore]);
            } else {
                $this->db->exec(
                    'DELETE FROM id_sequences WHERE sequence_key = \'product\''
                );
            }
        }

        parent::tearDown();
    }

    protected function setRequest(string $method, array $query = []): void
    {
        $config = $GLOBALS['authConfig'];

        $_SERVER = [
            'REQUEST_METHOD' => $method,
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ORIGIN' => $config['app_origin'],
            'HTTP_X_CSRF_TOKEN' => 'valid-product-test-csrf',
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_USER_AGENT' => 'PHPUnit Product Test',
        ];

        $_COOKIE = ['csrf_token' => 'valid-product-test-csrf'];
        $_GET = $query;
    }

    protected function invoke(callable $handler): AuthResponseException
    {
        try {
            $handler();
            $this->fail('Expected AuthResponseException was not thrown.');
        } catch (AuthResponseException $error) {
            return $error;
        }
    }

    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'product_code' => 'TST-' . $this->token,
            'barcode' => null,
            'product_name' => 'Product Test ' . $this->token,
            'category_id' => $this->categoryId,
            'dosage_form_id' => $this->dosageFormId,
            'stock_unit_id' => $this->stockUnitId,
            'storage_location' => 'Rak Test',
            'allows_fractional_stock' => false,
            'target_margin_percent' => 35,
            'units' => [
                [
                    'unit_id' => $this->stockUnitId,
                    'conversion_factor' => 1,
                ],
                [
                    'unit_id' => $this->purchaseUnitId,
                    'conversion_factor' => 10,
                ],
            ],
        ], $overrides);
    }

    protected function insertProductFixture(array $overrides = []): string
    {
        $number = $this->sequenceBase + $this->fixtureProductOffset;
        $this->fixtureProductOffset++;

        if ($number > 99999999999) {
            throw new RuntimeException('Sequence product mendekati batas format ID.');
        }

        $productId = 'PRD-' . str_pad((string) $number, 5, '0', STR_PAD_LEFT);
        $this->productIds[] = $productId;

        $data = array_merge([
            'product_code' => 'TST-' . $this->token . '-' . $number,
            'product_name' => 'Product Fixture ' . $number,
            'category_id' => $this->categoryId,
            'dosage_form_id' => $this->dosageFormId,
            'stock_unit_id' => $this->stockUnitId,
            'storage_location' => 'Rak Fixture',
            'allows_fractional_stock' => 0,
            'product_stock' => '0.000',
            'is_active' => 1,
        ], $overrides);

        $stmt = $this->db->prepare(
            'INSERT INTO products (
                product_id, product_code, barcode, product_name,
                category_id, dosage_form_id, stock_unit_id,
                storage_location, allows_fractional_stock, product_stock, is_active
             ) VALUES (?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $productId,
            $data['product_code'],
            $data['product_name'],
            $data['category_id'],
            $data['dosage_form_id'],
            $data['stock_unit_id'],
            $data['storage_location'],
            $data['allows_fractional_stock'],
            $data['product_stock'],
            $data['is_active'],
        ]);

        $unit = $this->db->prepare(
            'INSERT INTO product_units (
                product_id, unit_id, conversion_factor, is_stock_unit,
                purchase_price_reference, selling_price, is_active
             ) VALUES (?, ?, 1, 1, 100.00, 200.00, 1)'
        );
        $unit->execute([$productId, $this->stockUnitId]);

        $unit = $this->db->prepare(
            'INSERT INTO product_units (
                product_id, unit_id, conversion_factor, is_stock_unit,
                purchase_price_reference, selling_price, is_active
             ) VALUES (?, ?, 10, 0, 1000.00, 2000.00, 1)'
        );
        $unit->execute([$productId, $this->purchaseUnitId]);

        $pricing = $this->db->prepare(
            'INSERT INTO product_pricing_settings (
                product_id, target_margin_percent, updated_by
             ) VALUES (?, 35.00, ?)'
        );
        $pricing->execute([$productId, $this->employeeId]);

        return $productId;
    }

    protected function createProductPayload(array $overrides = []): AuthResponseException
    {
        $payload = $this->validPayload($overrides);

        return $this->invoke(
            fn() => handleCreateProduct(
                $this->db,
                $this->adminActor,
                json_encode($payload, JSON_THROW_ON_ERROR)
            )
        );
    }

    protected function productIdAt(int $number): string
    {
        return 'PRD-' . str_pad((string) $number, 5, '0', STR_PAD_LEFT);
    }

    private function prepareProductSequence(): void
    {
        $stmt = $this->db->prepare(
            'SELECT last_id_recorded
             FROM id_sequences
             WHERE sequence_key = ?'
        );
        $stmt->execute(['product']);
        $sequence = $stmt->fetchColumn();

        $this->productSequenceExisted = $sequence !== false;
        $this->productSequenceBefore = $sequence === false ? null : (int) $sequence;

        $maximumProductNumber = (int) $this->db->query(
            "SELECT COALESCE(MAX(CAST(SUBSTRING(product_id, 5) AS UNSIGNED)), 0)
             FROM products
             WHERE product_id REGEXP '^PRD-[0-9]{5,11}$'"
        )->fetchColumn();

        $maximumProductUnitNumber = (int) $this->db->query(
            "SELECT COALESCE(MAX(CAST(SUBSTRING(product_id, 5) AS UNSIGNED)), 0)
             FROM product_units
             WHERE product_id REGEXP '^PRD-[0-9]{5,11}$'"
        )->fetchColumn();

        $this->sequenceBase = max(
            $maximumProductNumber,
            $maximumProductUnitNumber,
            $this->productSequenceBefore ?? 0
        );

        if ($this->sequenceBase > 99999999997) {
            throw new RuntimeException('Sequence product mendekati batas format ID.');
        }

        $stmt = $this->db->prepare(
            'INSERT INTO id_sequences (sequence_key, last_id_recorded)
             VALUES (\'product\', ?)
             ON DUPLICATE KEY UPDATE last_id_recorded = VALUES(last_id_recorded)'
        );
        $stmt->execute([$this->sequenceBase]);
    }

    private function createReferenceFixtures(): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO categories (category_name, description, is_active)
             VALUES (?, ?, 1)'
        );
        $stmt->execute(['Test Category ' . $this->token, 'Product endpoint test']);
        $this->categoryId = (int) $this->db->lastInsertId();

        $stmt = $this->db->prepare(
            'INSERT INTO dosage_forms (form_name, description, is_active)
             VALUES (?, ?, 1)'
        );
        $stmt->execute(['Test Form ' . $this->token, 'Product endpoint test']);
        $this->dosageFormId = (int) $this->db->lastInsertId();

        $stmt = $this->db->prepare(
            'INSERT INTO units (unit_name, unit_symbol, is_active)
             VALUES (?, ?, 1)'
        );
        $stmt->execute(['Test Stock Unit ' . $this->token, 'S' . $this->token]);
        $this->stockUnitId = (int) $this->db->lastInsertId();

        $stmt->execute(['Test Purchase Unit ' . $this->token, 'P' . $this->token]);
        $this->purchaseUnitId = (int) $this->db->lastInsertId();
    }
}