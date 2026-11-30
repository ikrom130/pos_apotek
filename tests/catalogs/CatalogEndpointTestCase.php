<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

abstract class CatalogEndpointTestCase extends TestCase
{
    protected PDO $db;
    protected array $adminActor;
    protected string $token;

    /** @var array<int, array{string, string, int}> */
    protected array $fixtures = [];

    protected const CSRF_TOKEN = 'valid-catalog-test-csrf';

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
            throw new RuntimeException('Catalog test hanya boleh memakai database test_pos_apotek_target.');
        }

        $this->token = bin2hex(random_bytes(6));
        $this->adminActor = [
            'employee_id' => 'EMP-00000',
            'employee_name' => 'Catalog Test Admin',
            'employee_role' => 'admin',
            'employee_username' => 'catalog_test_admin',
        ];

        $this->setRequest('GET');
    }

    protected function tearDown(): void
    {
        if (isset($this->db) && $this->db instanceof PDO) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            foreach (array_reverse($this->fixtures) as [$table, $idColumn, $id]) {
                $stmt = $this->db->prepare(
                    "DELETE FROM {$table} WHERE {$idColumn} = ?"
                );
                $stmt->execute([$id]);
            }
        }

        parent::tearDown();
    }

    protected function catalogMeta(string $resource): array
    {
        $resources = [
            'categories' => [
                'table' => 'categories',
                'id' => 'category_id',
                'name' => 'category_name',
                'description' => 'description',
                'symbol' => null,
            ],
            'dosage_forms' => [
                'table' => 'dosage_forms',
                'id' => 'dosage_form_id',
                'name' => 'form_name',
                'description' => 'description',
                'symbol' => null,
            ],
            'units' => [
                'table' => 'units',
                'id' => 'unit_id',
                'name' => 'unit_name',
                'description' => null,
                'symbol' => 'unit_symbol',
            ],
        ];

        if (!isset($resources[$resource])) {
            throw new InvalidArgumentException('Resource katalog tidak dikenal.');
        }

        return $resources[$resource];
    }

    protected function catalogName(string $resource, string $suffix): string
    {
        $prefix = [
            'categories' => 'Test Category ',
            'dosage_forms' => 'Test Form ',
            'units' => 'Test Unit ',
        ][$resource];

        return $prefix . $this->token . ' ' . $suffix;
    }

    protected function validCatalogPayload(string $resource, string $suffix = 'Create'): array
    {
        $meta = $this->catalogMeta($resource);
        $payload = [
            $meta['name'] => $this->catalogName($resource, $suffix),
        ];

        if ($meta['description'] !== null) {
            $payload[$meta['description']] = 'Catalog test ' . $this->token . ' ' . $suffix;
        }

        if ($meta['symbol'] !== null) {
            $symbolSuffix = substr(hash('sha256', $suffix), 0, 12);
            $payload[$meta['symbol']] = strtoupper(
                'T' . substr($this->token, 0, 6) . $symbolSuffix
            );
        }

        return $payload;
    }

    protected function insertCatalogFixture(
        string $resource,
        string $suffix,
        int $active = 1,
        array $overrides = []
    ): int {
        $meta = $this->catalogMeta($resource);
        $payload = array_replace(
            $this->validCatalogPayload($resource, $suffix),
            $overrides
        );

        $columns = [$meta['name']];
        $values = [$payload[$meta['name']]];

        if ($meta['description'] !== null) {
            $columns[] = $meta['description'];
            $values[] = $payload[$meta['description']] ?? null;
        }

        if ($meta['symbol'] !== null) {
            $columns[] = $meta['symbol'];
            $values[] = $payload[$meta['symbol']] ?? null;
        }

        $columns[] = 'is_active';
        $values[] = $active;

        $columnSql = implode(', ', $columns);
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));

        $stmt = $this->db->prepare(
            "INSERT INTO {$meta['table']} ({$columnSql})
             VALUES ({$placeholders})"
        );
        $stmt->execute($values);

        $id = (int) $this->db->lastInsertId();
        $this->trackCatalogFixture($resource, $id);

        return $id;
    }

    protected function trackCatalogFixture(string $resource, int $id): void
    {
        $meta = $this->catalogMeta($resource);
        $this->fixtures[] = [$meta['table'], $meta['id'], $id];
    }

    protected function fetchCatalogFixture(string $resource, int $id): array
    {
        $meta = $this->catalogMeta($resource);
        $stmt = $this->db->prepare(
            "SELECT * FROM {$meta['table']} WHERE {$meta['id']} = ?"
        );
        $stmt->execute([$id]);

        return $stmt->fetch();
    }

    protected function missingCatalogId(string $resource): int
    {
        $meta = $this->catalogMeta($resource);

        return (int) $this->db->query(
            "SELECT COALESCE(MAX({$meta['id']}), 0) + 1000000
             FROM {$meta['table']}"
        )->fetchColumn();
    }

    protected function setRequest(
        string $method,
        array $query = [],
        string $csrfHeader = self::CSRF_TOKEN
    ): void {
        $config = $GLOBALS['authConfig'];

        $_SERVER = [
            'REQUEST_METHOD' => $method,
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ORIGIN' => $config['app_origin'],
            'HTTP_X_CSRF_TOKEN' => $csrfHeader,
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_USER_AGENT' => 'PHPUnit Catalog Test',
        ];

        $_COOKIE = ['csrf_token' => self::CSRF_TOKEN];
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

    private function queryId(mixed $id): mixed
    {
        return is_int($id) ? (string) $id : $id;
    }

    protected function listCatalog(
        string $resource,
        array $query = [],
        ?array $actor = null,
        string $method = 'GET'
    ): AuthResponseException {
        $this->setRequest(
            $method,
            array_merge(['resource' => $resource], $query)
        );

        return $this->invoke(
            fn() => handleListCatalog($this->db, $actor ?? $this->adminActor)
        );
    }

    protected function detailCatalog(
        string $resource,
        mixed $id,
        ?array $actor = null,
        string $method = 'GET'
    ): AuthResponseException {
        $this->setRequest($method, [
            'resource' => $resource,
            'id' => $this->queryId($id),
        ]);

        return $this->invoke(
            fn() => handleDetailCatalog($this->db, $actor ?? $this->adminActor)
        );
    }

    protected function createCatalog(
        string $resource,
        array $payload,
        ?array $actor = null,
        string $method = 'POST',
        string $csrfHeader = self::CSRF_TOKEN
    ): AuthResponseException {
        $this->setRequest($method, ['resource' => $resource], $csrfHeader);

        return $this->invoke(
            fn() => handleCreateCatalog(
                $this->db,
                $actor ?? $this->adminActor,
                json_encode($payload, JSON_THROW_ON_ERROR)
            )
        );
    }

    protected function updateCatalog(
        string $resource,
        mixed $id,
        array $payload,
        ?array $actor = null,
        string $method = 'PUT',
        string $csrfHeader = self::CSRF_TOKEN
    ): AuthResponseException {
        $this->setRequest($method, [
            'resource' => $resource,
            'id' => $this->queryId($id),
        ], $csrfHeader);

        return $this->invoke(
            fn() => handleUpdateCatalog(
                $this->db,
                $actor ?? $this->adminActor,
                json_encode($payload, JSON_THROW_ON_ERROR)
            )
        );
    }

    protected function changeCatalogStatus(
        string $resource,
        mixed $id,
        array $payload,
        ?array $actor = null,
        string $method = 'PATCH',
        string $csrfHeader = self::CSRF_TOKEN
    ): AuthResponseException {
        $this->setRequest($method, [
            'resource' => $resource,
            'id' => $this->queryId($id),
        ], $csrfHeader);

        return $this->invoke(
            fn() => handleCatalogStatus(
                $this->db,
                $actor ?? $this->adminActor,
                json_encode($payload, JSON_THROW_ON_ERROR)
            )
        );
    }
}