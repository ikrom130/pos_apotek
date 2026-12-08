<?php

declare(strict_types=1);

define('APP_WEB_ENTRY', true);
define('AUTH_WEB_REQUEST', true);
require_once __DIR__ . '/auth/bootstrap.php';

$employee = authRequireEmployee();
$userRole = $employee['employee_role'];
$page = $_GET['page'] ?? 'dashboard';

$routes = [
    'dashboard' => ['title' => 'Dashboard | POS Apotek', 'view' => __DIR__ . '/views/dashboard/content.php', 'roles' => ['admin', 'apoteker']],
    'employees' => ['title' => 'Master Pegawai | POS Apotek', 'view' => __DIR__ . '/views/employees/content.php', 'roles' => ['admin']],
    'products' => ['title' => 'Master Produk | POS Apotek', 'view' => __DIR__ . '/views/products/content.php', 'roles' => ['admin', 'apoteker']],
    'catalogs' => ['title' => 'Master Katalog | POS Apotek', 'view' => __DIR__ . '/views/catalogs/content.php', 'roles' => ['admin', 'apoteker']],
    'suppliers' => ['title' => 'Master Supplier | POS Apotek', 'view' => __DIR__ . '/views/suppliers/content.php', 'roles' => ['admin', 'apoteker']],
    'purchases' => ['title' => 'Pembelian | POS Apotek', 'view' => __DIR__ . '/views/purchases/content.php', 'roles' => ['admin', 'apoteker']],
    'sales' => ['title' => 'Penjualan | POS Apotek', 'view' => __DIR__ . '/views/sales/content.php', 'roles' => ['admin', 'kasir']],
];

function renderMessagePage(int $status, string $title, string $message, array $employee, string $userRole, string $page): never
{
    http_response_code($status);
    $pageTitle = $title;
    require __DIR__ . '/views/layout/header.php';
    ?>
    <section class="rounded-2xl border border-slate-200 bg-white p-6">
        <h1 class="text-xl font-bold text-slate-900"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h1>
        <p class="mt-2 text-sm text-slate-600"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php if ($status === 403): ?>
            <a class="mt-4 inline-flex text-sm font-semibold text-emerald-700" href="index.php">Kembali ke halaman utama</a>
        <?php endif; ?>
    </section>
    <?php
    require __DIR__ . '/views/layout/footer.php';
    exit;
}

if (!is_string($page) || !isset($routes[$page])) {
    renderMessagePage(404, 'Halaman tidak ditemukan', 'Halaman yang diminta tidak tersedia.', $employee, $userRole, '');
}

$route = $routes[$page];
if (!in_array($userRole, $route['roles'], true)) {
    $roleLabels = ['admin' => 'Admin', 'apoteker' => 'Apoteker', 'kasir' => 'Kasir'];
    $pageLabels = [
        'dashboard' => 'Dashboard',
        'employees' => 'Master Pegawai',
        'products' => 'Master Produk',
        'catalogs' => 'Master Katalog',
        'suppliers' => 'Master Supplier',
        'purchases' => 'Pembelian',
        'sales' => 'Penjualan',
    ];
    $roleLabel = $roleLabels[$userRole] ?? 'akun Anda';
    $requestedPage = $pageLabels[$page] ?? 'halaman ini';
    $message = 'Role ' . $roleLabel . ' tidak diizinkan membuka ' . $requestedPage . '.';
    renderMessagePage(403, 'Akses ditolak', $message, $employee, $userRole, $page);
}

if (!is_file($route['view'])) {
    renderMessagePage(404, 'Halaman belum tersedia', 'Konten web untuk fitur ini belum dibuat.', $employee, $userRole, $page);
}

$pageTitle = $route['title'];
require __DIR__ . '/views/layout/header.php';
require $route['view'];
require __DIR__ . '/views/layout/footer.php';