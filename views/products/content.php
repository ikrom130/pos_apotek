<?php

declare(strict_types=1);

if (!defined('APP_WEB_ENTRY')) {
    http_response_code(404);
    exit;
}

if (!in_array(($userRole ?? ''), ['admin', 'apoteker'], true)) {
    http_response_code(403);
    exit;
}
?>
<link rel="stylesheet" href="assets/css/products.css">

<section id="products-page" aria-labelledby="products-title" class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <h1 id="products-title" class="text-2xl font-bold tracking-tight text-slate-900 sm:text-[28px]">Master Produk</h1>
            <p class="mt-1.5 text-sm text-slate-600">Kelola profil produk, satuan konversi, margin target, dan status aktif (nonaktifkan jika sudah bertransaksi).</p>
        </div>
        <button id="product-create" type="button" data-tooltip="Tambah produk baru" data-tooltip-placement="bottom" class="inline-flex h-10 cursor-pointer items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 text-sm font-semibold text-white shadow-xs transition-all duration-150 hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 active:scale-[0.98]">
            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
            </svg>
            Tambah produk
        </button>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs">
        <div class="border-b border-slate-100 bg-slate-50/70 p-4 sm:px-6 sm:py-5">
            <form id="product-search-form" class="flex flex-col gap-3 sm:flex-row sm:items-center" role="search">
                <div class="relative min-w-0 flex-1 max-w-md">
                    <label for="product-search" class="sr-only">Cari produk</label>
                    <input id="product-search" type="search" maxlength="100" placeholder="Cari ID PRD-, kode, barcode, atau nama..." class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 placeholder:text-slate-400 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
                </div>

                <div class="flex items-center gap-2.5">
                    <div class="relative flex-1 sm:w-44">
                        <label for="product-active-filter" class="sr-only">Filter status produk</label>
                        <select id="product-active-filter" class="h-10 w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white pr-9 pl-3.5 text-sm font-medium text-slate-700 shadow-2xs outline-none transition-all duration-150 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
                            <option value="">Semua status</option>
                            <option value="1" selected>Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                        <svg class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                        </svg>
                    </div>

                    <button type="submit" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-2xs transition-all duration-150 hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 active:scale-[0.98]">Cari</button>
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-215 text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/50 text-xs font-semibold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th class="py-3.5 pr-4 pl-6">Produk &amp; ID</th>
                        <th class="py-3.5 pr-4">Kategori &amp; Sediaan</th>
                        <th class="py-3.5 pr-4">Stok &amp; Satuan</th>
                        <th class="py-3.5 pr-4">Aksi</th>
                        <th class="py-3.5 pr-6 pl-4 text-right">Status</th>
                    </tr>
                </thead>
                <tbody id="product-list" class="divide-y divide-slate-100 bg-white"></tbody>
            </table>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/50 px-4 py-3.5 sm:flex-row sm:px-6">
            <p id="product-list-status" class="text-sm text-slate-600" role="status" aria-live="polite">Memuat data produk...</p>
            <div class="flex items-center gap-2">
                <button id="product-previous" type="button" class="inline-flex h-9 cursor-pointer items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 shadow-2xs transition-all duration-150 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:pointer-events-none disabled:opacity-40">Sebelumnya</button>
                <button id="product-next" type="button" class="inline-flex h-9 cursor-pointer items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 shadow-2xs transition-all duration-150 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:pointer-events-none disabled:opacity-40">Berikutnya</button>
            </div>
        </div>
    </div>
</section>

<!-- Modal Detail Produk -->
<dialog id="product-detail-dialog" data-prd-dialog class="m-auto max-h-[calc(100dvh-2rem)] w-[min(100%-2rem,40rem)] overflow-hidden overscroll-contain rounded-2xl border border-slate-200/80 bg-white p-0 shadow-2xl">
    <div class="flex max-h-[calc(100dvh-2rem)] flex-col">
        <div class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-slate-900">Detail produk</h2>
                <p class="mt-1 text-sm text-slate-500">Profil produk, satuan konversi aktif, dan margin.</p>
            </div>
            <button id="product-detail-close-icon" type="button" data-tooltip="Tutup detail" data-tooltip-placement="left" class="cursor-pointer rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600" aria-label="Tutup detail">
                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                </svg>
            </button>
        </div>

        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain px-6 py-5">
            <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Nama produk</dt>
                    <dd id="prd-d-name" class="mt-1 text-sm font-semibold text-slate-900"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">ID Produk</dt>
                    <dd id="prd-d-id" class="mt-1 font-mono text-xs font-medium text-slate-700"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Kode / Barcode</dt>
                    <dd id="prd-d-code-barcode" class="mt-1 font-mono text-xs text-slate-700"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Stok dasar</dt>
                    <dd id="prd-d-stock" class="mt-1 text-sm font-semibold text-slate-900"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Kategori</dt>
                    <dd id="prd-d-category" class="mt-1 text-sm text-slate-800"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Bentuk sediaan</dt>
                    <dd id="prd-d-dosage" class="mt-1 text-sm text-slate-800"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Lokasi simpan</dt>
                    <dd id="prd-d-location" class="mt-1 text-sm text-slate-800"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Target margin</dt>
                    <dd id="prd-d-margin" class="mt-1 text-sm text-slate-800"></dd>
                </div>
            </dl>

            <div>
                <h3 class="mb-2 text-xs font-semibold tracking-wider text-slate-500 uppercase">Satuan konversi produk</h3>
                <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-slate-500 uppercase">
                            <tr>
                                <th class="px-3 py-2">Satuan</th>
                                <th class="px-3 py-2">Faktor</th>
                                <th class="px-3 py-2">Harga jual</th>
                                <th class="px-3 py-2">Peran</th>
                            </tr>
                        </thead>
                        <tbody id="prd-d-units" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="flex shrink-0 justify-end border-t border-slate-100 bg-slate-50/70 px-6 py-4">
            <button id="product-detail-close" type="button" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-2xs transition-all duration-150 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 active:scale-[0.98]">Tutup</button>
        </div>
    </div>
</dialog>

<!-- Modal Tambah / Ubah Produk -->
<dialog id="product-dialog" data-prd-dialog class="m-auto max-h-[calc(100dvh-2rem)] w-[min(100%-2rem,42rem)] overflow-hidden overscroll-contain rounded-2xl border border-slate-200/80 bg-white p-0 shadow-2xl">
    <form id="product-form" class="flex max-h-[calc(100dvh-2rem)] flex-col" novalidate>
        <div class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
            <div>
                <h2 id="product-dialog-title" class="text-xl font-bold tracking-tight text-slate-900">Tambah produk</h2>
                <p id="product-dialog-subtitle" class="mt-1 text-sm text-slate-500">Stok awal otomatis 0.000 saat pembuatan produk baru.</p>
            </div>
            <button id="product-dialog-close-icon" type="button" data-tooltip="Tutup form" data-tooltip-placement="left" class="cursor-pointer rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600" aria-label="Tutup form">
                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                </svg>
            </button>
        </div>

        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain px-6 py-5">
            <input id="product-id" type="hidden">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="product-code" class="mb-1.5 block text-sm font-medium text-slate-700">Kode produk</label>
                    <input id="product-code" required maxlength="30" placeholder="contoh: PCT-500" class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 placeholder:text-slate-400 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
                </div>
                <div>
                    <label for="product-barcode" class="mb-1.5 block text-sm font-medium text-slate-700">Barcode <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="product-barcode" maxlength="50" placeholder="899xxxxxxxxxx" class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 placeholder:text-slate-400 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
                </div>
            </div>

            <div>
                <label for="product-name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama produk</label>
                <input id="product-name" required maxlength="150" placeholder="contoh: Paracetamol 500 mg" class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 placeholder:text-slate-400 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
            </div>

            <!-- Pintasan Buat Katalog + Panel Inline -->
            <div class="space-y-2.5 rounded-xl border border-emerald-200/80 bg-emerald-50/60 px-3.5 py-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-medium text-emerald-900">Belum ada kategori, bentuk sediaan, atau satuan?</span>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button" data-catalog-open="categories" class="cursor-pointer rounded-lg border border-emerald-300/80 bg-white px-2.5 py-1 text-xs font-semibold text-emerald-800 transition-colors hover:bg-emerald-100">+ Kategori</button>
                        <button type="button" data-catalog-open="dosage_forms" class="cursor-pointer rounded-lg border border-emerald-300/80 bg-white px-2.5 py-1 text-xs font-semibold text-emerald-800 transition-colors hover:bg-emerald-100">+ Sediaan</button>
                        <button type="button" data-catalog-open="units" class="cursor-pointer rounded-lg border border-emerald-300/80 bg-white px-2.5 py-1 text-xs font-semibold text-emerald-800 transition-colors hover:bg-emerald-100">+ Satuan</button>
                    </div>
                </div>

                <div id="catalog-inline-panel" class="hidden space-y-2 border-t border-emerald-200/70 pt-2.5">
                    <input id="catalog-type" type="hidden">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <input id="catalog-name" placeholder="Nama katalog baru" class="h-9 min-w-0 flex-1 rounded-lg border border-emerald-200 bg-white px-3 text-xs text-slate-800 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20">
                        <input id="catalog-symbol" maxlength="20" placeholder="Simbol (opsional)" class="hidden h-9 w-full rounded-lg border border-emerald-200 bg-white px-3 text-xs text-slate-800 outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-500/20 sm:w-36">
                        <div class="flex shrink-0 items-center gap-1.5">
                            <button id="catalog-save" type="button" class="h-9 cursor-pointer rounded-lg bg-emerald-600 px-3 text-xs font-semibold text-white hover:bg-emerald-700">Simpan</button>
                            <button id="catalog-cancel" type="button" class="h-9 cursor-pointer rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                        </div>
                    </div>
                    <p id="catalog-error" class="hidden text-xs font-medium text-red-700" role="alert"></p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="product-category" class="mb-1.5 block text-sm font-medium text-slate-700">Kategori <span class="font-normal text-slate-400">(opsional)</span></label>
                    <select id="product-category" class="h-10 w-full cursor-pointer rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
                        <option value="">-- Tanpa kategori --</option>
                    </select>
                </div>
                <div>
                    <label for="product-dosage-form" class="mb-1.5 block text-sm font-medium text-slate-700">Bentuk sediaan <span class="font-normal text-slate-400">(opsional)</span></label>
                    <select id="product-dosage-form" class="h-10 w-full cursor-pointer rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
                        <option value="">-- Tanpa bentuk sediaan --</option>
                    </select>
                </div>
            </div>

            <div id="product-create-only-fields" class="space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="product-stock-unit" class="mb-1.5 block text-sm font-medium text-slate-700">Satuan dasar stok</label>
                        <select id="product-stock-unit" required class="h-10 w-full cursor-pointer rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15"></select>
                    </div>
                    <div>
                        <label for="product-margin" class="mb-1.5 block text-sm font-medium text-slate-700">Target margin (%) <span class="font-normal text-slate-400">(opsional)</span></label>
                        <input id="product-margin" type="number" step="0.01" min="0" placeholder="contoh: 20" class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 placeholder:text-slate-400 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
                    </div>
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between">
                        <label class="block text-sm font-medium text-slate-700">Konversi satuan (`product_units`)</label>
                        <button id="product-add-unit-row" type="button" class="cursor-pointer rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">+ Satuan turunan</button>
                    </div>
                    <p class="mb-2 text-xs text-slate-500">Satuan dasar otomatis bernilai 1. Satuan turunan wajib bilangan bulat positif (contoh: 1 Box = 10 Strip).</p>
                    <div id="product-extra-units" class="space-y-2"></div>
                </div>
            </div>

            <div>
                <label for="product-storage-location" class="mb-1.5 block text-sm font-medium text-slate-700">Lokasi simpan <span class="font-normal text-slate-400">(opsional)</span></label>
                <input id="product-storage-location" maxlength="100" placeholder="contoh: Rak A-02 / Kulkas Obat 2-8°C" class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 placeholder:text-slate-400 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
                <p class="mt-1.5 text-xs text-slate-500">Isi keterangan rak, etalase, atau lemari pendingin untuk memudahkan pengambilan stok di gudang/apotek.</p>
            </div>

            <label class="flex cursor-pointer items-center gap-2.5 text-sm font-medium text-slate-700">
                <input id="product-fractional" type="checkbox" class="size-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>Izinkan stok pecahan (desimal)</span>
            </label>

            <p id="product-form-error" class="hidden rounded-xl border border-red-200 bg-red-50/90 px-3.5 py-2.5 text-sm font-medium text-red-700" role="alert" aria-live="polite"></p>
        </div>

        <div class="flex shrink-0 justify-end gap-2.5 border-t border-slate-100 bg-slate-50/70 px-6 py-4">
            <button id="product-cancel" type="button" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-2xs transition-all duration-150 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 active:scale-[0.98]">Batal</button>
            <button id="product-save" type="submit" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl bg-emerald-600 px-4 text-sm font-semibold text-white shadow-xs transition-all duration-150 hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:opacity-50 active:scale-[0.98]">Simpan</button>
        </div>
    </form>
</dialog>

<!-- Modal Konfirmasi Status -->
<dialog id="product-confirm-dialog" data-prd-dialog class="m-auto max-h-[calc(100dvh-2rem)] w-[min(100%-2rem,28rem)] overflow-hidden overscroll-contain rounded-2xl border border-slate-200/80 bg-white p-0 shadow-2xl">
    <div class="px-6 py-5">
        <h2 id="product-confirm-title" class="text-lg font-bold tracking-tight text-slate-900">Konfirmasi status produk</h2>
        <p id="product-confirm-message" class="mt-1.5 text-sm text-slate-600"></p>
    </div>
    <div class="flex justify-end gap-2.5 border-t border-slate-100 bg-slate-50/70 px-6 py-4">
        <button id="product-confirm-cancel" type="button" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
        <button id="product-confirm-submit" type="button" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl bg-emerald-600 px-4 text-sm font-semibold text-white hover:bg-emerald-700">Lanjutkan</button>
    </div>
</dialog>

<script src="assets/js/products.js" defer></script>