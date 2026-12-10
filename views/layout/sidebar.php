<?php

declare(strict_types=1);

if (!defined('APP_WEB_ENTRY')) {
    http_response_code(404);
    exit;
}

$userRole = $userRole ?? '';
$page = $page ?? 'dashboard';

$icon = static fn (string $body): string =>
    '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="size-5 shrink-0">'
    . $body
    . '</svg>';

$dashboardIcon = '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>';
$productIcon = '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 8 9 5 9-5"/><path d="M3 8v8l9 5 9-5V8M12 13v8"/>';
$catalogIcon = '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>';
$supplierIcon = '<path d="M10 17h4V5H2v12h3"/><path d="M14 9h4l4 4v4h-2"/><circle cx="7.5" cy="17.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>';
$employeeIcon = '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>';
$purchaseIcon = '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.96-1.6L22 8H5"/>';
$salesIcon = '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1-2-1Z"/><path d="M8 8h8M8 12h8M8 16h5"/>';

$menuByRole = [
    'admin' => [
        'utama' => [
            ['page' => 'dashboard', 'label' => 'Dashboard', 'icon' => $icon($dashboardIcon)],
            ['page' => 'employees', 'label' => 'Pegawai', 'icon' => $icon($employeeIcon)],
            ['page' => 'products', 'label' => 'Produk', 'icon' => $icon($productIcon)],
            ['page' => 'catalogs', 'label' => 'Katalog', 'icon' => $icon($catalogIcon)],
            ['page' => 'suppliers', 'label' => 'Supplier', 'icon' => $icon($supplierIcon)],
        ],
        'operasional' => [
            ['page' => 'purchases', 'label' => 'Pembelian', 'icon' => $icon($purchaseIcon)],
            ['page' => 'sales', 'label' => 'Penjualan', 'icon' => $icon($salesIcon)],
        ],
    ],
    'apoteker' => [
        'utama' => [
            ['page' => 'dashboard', 'label' => 'Dashboard', 'icon' => $icon($dashboardIcon)],
            ['page' => 'products', 'label' => 'Produk', 'icon' => $icon($productIcon)],
            ['page' => 'catalogs', 'label' => 'Katalog', 'icon' => $icon($catalogIcon)],
            ['page' => 'suppliers', 'label' => 'Supplier', 'icon' => $icon($supplierIcon)],
        ],
        'operasional' => [
            ['page' => 'purchases', 'label' => 'Pembelian', 'icon' => $icon($purchaseIcon)],
        ],
    ],
    'kasir' => [
        'operasional' => [
            ['page' => 'sales', 'label' => 'Penjualan', 'icon' => $icon($salesIcon)],
        ],
    ],
];

$sidebarGroups = $menuByRole[$userRole] ?? [];
$roleLabels = [
    'admin' => 'Admin Apotek',
    'apoteker' => 'Apoteker',
    'kasir' => 'Kasir',
];
$roleLabel = $roleLabels[$userRole] ?? 'Pengguna';
$roleInitials = [
    'admin' => 'AD',
    'apoteker' => 'AP',
    'kasir' => 'KS',
][$userRole] ?? 'US';
?>

<aside
    id="sidebar"
    data-collapsed="false"
    class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col border-r border-slate-200 bg-white transition-[width,transform] duration-200 ease-out lg:sticky lg:top-0 lg:h-dvh lg:w-64 lg:shrink-0 lg:translate-x-0"
>
    <div id="sidebar-brand" class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-100 px-5 text-sm font-extrabold tracking-wide text-slate-900">
        <a
            id="sidebar-brand-toggle"
            href="index.php?page=dashboard"
            aria-label="Buka Dashboard"
            class="relative grid size-9 shrink-0 place-items-center rounded-xl bg-emerald-600 text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700"
        >
            <svg id="brand-plus" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="absolute inset-0 m-auto size-5">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            <svg id="brand-menu" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="absolute inset-0 m-auto hidden size-5">
                <path d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
            <span id="brand-tooltip" class="sidebar-brand-tooltip">Buka sidebar</span>
        </a>

        <span data-sidebar-label>POS APOTEK</span>

        <button
            id="sidebar-collapse-toggle"
            type="button"
            aria-label="Ciutkan sidebar"
            aria-controls="sidebar"
            aria-expanded="true"
            data-tooltip="Ciutkan sidebar"
            data-tooltip-placement="bottom"
            class="ml-auto hidden size-9 cursor-pointer place-items-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 lg:grid"
        >
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="size-5">
                <rect x="3" y="3" width="18" height="18" rx="3"/>
                <path d="M9 3v18M15 9l-3 3 3 3"/>
            </svg>
        </button>

        <button
            id="sidebar-mobile-close"
            type="button"
            aria-label="Tutup sidebar"
            aria-controls="sidebar"
            aria-expanded="true"
            class="ml-auto grid size-9 cursor-pointer place-items-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 lg:hidden"
        >
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="size-5">
                <path d="m18 6-12 12M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <nav class="flex-1 space-y-1 px-3 py-6" aria-label="Navigasi utama">
        <?php foreach ($sidebarGroups as $group => $items): ?>
            <p data-sidebar-label class="px-3 pt-4 pb-2 text-[10px] font-bold tracking-widest text-slate-400 uppercase">
                <?= htmlspecialchars(ucfirst($group), ENT_QUOTES, 'UTF-8') ?>
            </p>

            <?php foreach ($items as $item): ?>
                <?php
                $isActive = $page === $item['page'];
                $linkClass = $isActive
                    ? 'bg-emerald-50 font-semibold text-emerald-800'
                    : 'text-slate-600 hover:bg-emerald-50 hover:text-emerald-800';
                ?>
                <a
                    href="<?= htmlspecialchars('index.php?page=' . $item['page'], ENT_QUOTES, 'UTF-8') ?>"
                    aria-label="<?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>"
                    <?= $isActive ? 'aria-current="page"' : '' ?>
                    class="sidebar-link group relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition-colors focus-visible:bg-emerald-50 focus-visible:text-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 lg:justify-start <?= $linkClass ?>"
                >
                    <?= $item['icon'] ?>
                    <span data-sidebar-label><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span aria-hidden="true" class="sidebar-tooltip"><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>

    <div class="border-t border-slate-100 p-4">
        <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-2.5">
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-800">
                <?= htmlspecialchars($roleInitials, ENT_QUOTES, 'UTF-8') ?>
            </span>
            <span data-sidebar-label class="min-w-0">
                <span class="block truncate text-xs font-semibold text-slate-800">
                    <?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?>
                </span>
                <span class="block text-[11px] text-slate-500">
                    <?= htmlspecialchars(ucfirst($userRole), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </span>
        </div>
    </div>
</aside>

<div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-slate-900/40 backdrop-blur-2xs lg:hidden" aria-hidden="true">
</div>