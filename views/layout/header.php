<?php

declare(strict_types=1);

if (!defined('APP_WEB_ENTRY')) {
    http_response_code(404);
    exit;
}

$pageTitle = $pageTitle ?? 'POS Apotek';
$page = $page ?? 'dashboard';
$userRole = $userRole ?? '';
$employee = $employee ?? [];
$pageLabels = ['dashboard' => 'Dashboard', 'employees' => 'Master Pegawai', 'products' => 'Master Produk', 'suppliers' => 'Master Supplier', 'purchases' => 'Pembelian', 'sales' => 'Penjualan'];
$roleLabels = ['admin' => 'Admin Apotek', 'apoteker' => 'Apoteker', 'kasir' => 'Kasir'];
$pageLabel = $pageLabels[$page] ?? 'Halaman';
$roleLabel = $roleLabels[$userRole] ?? 'Pengguna';
$employeeName = (string)($employee['employee_name'] ?? $roleLabel);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="assets/css/output.css">
    <link rel="stylesheet" href="assets/css/sidebar.css">
    <link rel="stylesheet" href="assets/css/tooltip.css">
</head>
<body class="min-h-dvh bg-slate-50 text-slate-800 antialiased">
    <div id="app-shell" class="min-h-dvh lg:flex">
        <?php require __DIR__ . '/sidebar.php'; ?>
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white/95 px-4 backdrop-blur-xs sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    <button id="sidebar-toggle" type="button" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false" class="grid size-10 cursor-pointer place-items-center rounded-xl border border-slate-200 text-slate-600 transition-colors hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 lg:hidden">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="size-5"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="text-xs text-slate-500"><span class="hidden sm:inline">POS Apotek / </span><span class="font-semibold text-slate-800"><?= htmlspecialchars($pageLabel, ENT_QUOTES, 'UTF-8') ?></span></div>
                </div>
                <div class="flex items-center gap-3">
                    <span class="hidden text-sm text-slate-500 sm:inline"><?= htmlspecialchars($employeeName, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></span>
                    <button id="logout-button" type="button" class="cursor-pointer rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 shadow-2xs transition-colors hover:bg-slate-50 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">Keluar</button>
                </div>
            </header>
            <main id="main-content" class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto w-full max-w-7xl">