<?php

declare(strict_types=1);

require_once __DIR__ . '/auth/bootstrap.php';

// Memvalidasi access token dan sesi aktif.
// Catatan: authRequireEmployee() mengirim respons JSON 401 jika pengguna
// belum login atau sesinya tidak valid.
$employee = authRequireEmployee();
$userRole = $employee['employee_role'];

$routes = [
    'dashboard' => [
        'title' => 'Dashboard | POS Apotek',
        'view' => __DIR__ . '/views/dashboard/content.php',
        'roles' => ['admin', 'apoteker'],
    ],
    'employees' => [
        'title' => 'Master Pegawai | POS Apotek',
        'view' => __DIR__ . '/views/employees/content.php',
        'roles' => ['admin'],
    ],
    'products' => [
        'title' => 'Master Produk | POS Apotek',
        'view' => __DIR__ . '/views/products/content.php',
        'roles' => ['admin', 'apoteker'],
    ],
    'suppliers' => [
        'title' => 'Master Supplier | POS Apotek',
        'view' => __DIR__ . '/views/suppliers/content.php',
        'roles' => ['admin', 'apoteker'],
    ],
    'purchases' => [
        'title' => 'Pembelian | POS Apotek',
        'view' => __DIR__ . '/views/purchases/content.php',
        'roles' => ['admin', 'apoteker'],
    ],
    'sales' => [
        'title' => 'Penjualan | POS Apotek',
        'view' => __DIR__ . '/views/sales/content.php',
        'roles' => ['admin', 'kasir'],
    ],
];

$page = $_GET['page'] ?? 'dashboard';

if (!is_string($page) || !isset($routes[$page])) {
    http_response_code(404);
    $pageTitle = 'Halaman Tidak Ditemukan | POS Apotek';
    require __DIR__ . '/views/layout/header.php';
    ?>
    <section class="rounded-2xl border border-slate-200 bg-white p-6">
        <h1 class="text-xl font-bold text-slate-900">Halaman tidak ditemukan</h1>
        <p class="mt-2 text-sm text-slate-600">
            Halaman yang diminta tidak tersedia.
        </p>
    </section>
    <?php
    require __DIR__ . '/views/layout/footer.php';
    exit;
}

$route = $routes[$page];

if (!in_array($userRole, $route['roles'], true)) {
    http_response_code(403);
    $pageTitle = 'Akses Ditolak | POS Apotek';
    require __DIR__ . '/views/layout/header.php';
    ?>
    <section class="rounded-2xl border border-amber-200 bg-amber-50 p-6">
        <h1 class="text-xl font-bold text-amber-900">Akses ditolak</h1>
        <p class="mt-2 text-sm text-amber-800">
            Role Anda tidak memiliki akses ke halaman ini.
        </p>
    </section>
    <?php
    require __DIR__ . '/views/layout/footer.php';
    exit;
}

if (!is_file($route['view'])) {
    http_response_code(404);
    $pageTitle = 'Halaman Belum Tersedia | POS Apotek';
    require __DIR__ . '/views/layout/header.php';
    ?>
    <section class="rounded-2xl border border-slate-200 bg-white p-6">
        <h1 class="text-xl font-bold text-slate-900">Halaman belum tersedia</h1>
        <p class="mt-2 text-sm text-slate-600">
            Endpoint data untuk fitur ini mungkin sudah tersedia, tetapi konten
            halaman web-nya belum dibuat.
        </p>
    </section>
    <?php
    require __DIR__ . '/views/layout/footer.php';
    exit;
}

$pageTitle = $route['title'];

require __DIR__ . '/views/layout/header.php';
require $route['view'];
require __DIR__ . '/views/layout/footer.php';