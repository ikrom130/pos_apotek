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
<link rel="stylesheet" href="assets/css/catalogs.css">

<section id="catalogs-page" aria-labelledby="catalogs-title" class="space-y-6">
    <!-- Header Halaman -->
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <div class="mb-2 inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-600/20 ring-inset">
                <span class="size-1.5 rounded-full bg-emerald-600"></span>
                Katalog &amp; referensi obat
            </div>
            <h1 id="catalogs-title" class="text-2xl font-bold tracking-tight text-slate-900 sm:text-[28px]">Master Katalog</h1>
            <p class="mt-1.5 text-sm text-slate-600">Kelola referensi kategori obat, bentuk sediaan (dosage form), dan satuan unit produk.</p>
        </div>
        <button id="catalog-create" type="button" data-tooltip="Tambah data katalog baru" data-tooltip-placement="bottom" class="inline-flex h-10 cursor-pointer items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 text-sm font-semibold text-white shadow-xs transition-all duration-150 hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 active:scale-[0.98]">
            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
            </svg>
            <span id="catalog-create-label">Tambah kategori</span>
        </button>
    </div>

    <!-- Navigasi Tab Master Katalog -->
    <div class="border-b border-slate-200">
        <nav id="catalog-tabs" class="-mb-px flex space-x-6 overflow-x-auto" aria-label="Jenis Master Katalog" role="tablist">
            <button type="button" role="tab" id="tab-categories" data-catalog-tab="categories" aria-selected="true" class="catalog-tab-btn cursor-pointer border-b-2 border-emerald-600 py-3 text-sm font-semibold whitespace-nowrap text-emerald-700 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                Kategori Produk
            </button>
            <button type="button" role="tab" id="tab-dosage_forms" data-catalog-tab="dosage_forms" aria-selected="false" class="catalog-tab-btn cursor-pointer border-b-2 border-transparent py-3 text-sm font-medium whitespace-nowrap text-slate-500 transition-colors hover:border-slate-300 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                Bentuk Sediaan (Dosage Form)
            </button>
            <button type="button" role="tab" id="tab-units" data-catalog-tab="units" aria-selected="false" class="catalog-tab-btn cursor-pointer border-b-2 border-transparent py-3 text-sm font-medium whitespace-nowrap text-slate-500 transition-colors hover:border-slate-300 hover:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                Satuan (Units)
            </button>
        </nav>
    </div>

    <!-- Card Tabel Utama -->
    <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs">
        <div class="border-b border-slate-100 bg-slate-50/70 p-4 sm:px-6 sm:py-5">
            <form id="catalog-search-form" class="flex flex-col gap-3 sm:flex-row sm:items-center" role="search">
                <div class="relative min-w-0 flex-1 max-w-md">
                    <label for="catalog-search" class="sr-only">Cari data katalog</label>
                    <svg class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                    </svg>
                    <input id="catalog-search" type="search" maxlength="100" placeholder="Cari nama kategori atau deskripsi..." class="h-10 w-full rounded-xl border border-slate-200 bg-white pr-9 pl-10 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 placeholder:text-slate-400 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
                    <button id="catalog-search-clear" type="button" aria-label="Bersihkan pencarian" data-tooltip="Bersihkan pencarian" data-tooltip-placement="top" class="absolute top-1/2 right-2.5 hidden -translate-y-1/2 cursor-pointer rounded-md p-1 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600">
                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                        </svg>
                    </button>
                </div>

                <div class="flex items-center gap-2.5">
                    <div class="relative flex-1 sm:w-44">
                        <label for="catalog-active-filter" class="sr-only">Filter status katalog</label>
                        <select id="catalog-active-filter" class="h-10 w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white pr-9 pl-3.5 text-sm font-medium text-slate-700 shadow-2xs outline-none transition-all duration-150 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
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
            <table class="w-full min-w-180 text-left text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50/50 text-xs font-semibold tracking-wider text-slate-500 uppercase">
                    <tr>
                        <th id="catalog-col-name" class="py-3.5 pr-4 pl-6">Nama Kategori &amp; ID</th>
                        <th id="catalog-col-extra" class="py-3.5 pr-4">Deskripsi</th>
                        <th class="py-3.5 pr-4">Aksi</th>
                        <th class="py-3.5 pr-6 pl-4 text-right">Status</th>
                    </tr>
                </thead>
                <tbody id="catalog-list" class="divide-y divide-slate-100 bg-white"></tbody>
            </table>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/50 px-4 py-3.5 sm:flex-row sm:px-6">
            <p id="catalog-list-status" class="text-sm text-slate-600" role="status" aria-live="polite">Memuat data katalog...</p>
            <div class="flex items-center gap-2">
                <button id="catalog-previous" type="button" class="inline-flex h-9 cursor-pointer items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 shadow-2xs transition-all duration-150 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:pointer-events-none disabled:opacity-40">Sebelumnya</button>
                <button id="catalog-next" type="button" class="inline-flex h-9 cursor-pointer items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 shadow-2xs transition-all duration-150 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:pointer-events-none disabled:opacity-40">Berikutnya</button>
            </div>
        </div>
    </div>
</section>

<!-- Dialog Detail Katalog -->
<dialog id="catalog-detail-dialog" data-cat-dialog class="m-auto max-h-[calc(100dvh-2rem)] w-[min(100%-2rem,34rem)] overflow-hidden overscroll-contain rounded-2xl border border-slate-200/80 bg-white p-0 shadow-2xl">
    <div class="flex max-h-[calc(100dvh-2rem)] flex-col">
        <div class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
            <div>
                <h2 id="catalog-detail-title" class="text-xl font-bold tracking-tight text-slate-900">Detail katalog</h2>
                <p id="catalog-detail-subtitle" class="mt-1 text-sm text-slate-500">Informasi lengkap item master katalog.</p>
            </div>
            <button id="catalog-detail-close-icon" type="button" data-tooltip="Tutup detail" data-tooltip-placement="left" class="cursor-pointer rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600" aria-label="Tutup detail">
                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                </svg>
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-6 py-5">
            <dl class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt id="catalog-detail-name-label" class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Nama</dt>
                    <dd id="catalog-detail-name" class="mt-1 text-sm font-semibold text-slate-900"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Status</dt>
                    <dd id="catalog-detail-status" class="mt-1 text-sm font-medium text-slate-800"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3 sm:col-span-2">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">ID Record</dt>
                        <button id="catalog-detail-copy-id" type="button" data-tooltip="Salin ID ke clipboard" data-tooltip-placement="top" class="cursor-pointer rounded-md border border-slate-200 bg-white px-2 py-0.5 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600">Salin ID</button>
                    </div>
                    <dd id="catalog-detail-id" class="mt-1 font-mono text-xs font-medium text-slate-700"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3 sm:col-span-2">
                    <dt id="catalog-detail-extra-label" class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Deskripsi</dt>
                    <dd id="catalog-detail-extra" class="mt-1 text-sm leading-relaxed text-slate-700"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Dibuat</dt>
                    <dd id="catalog-detail-created" class="mt-1 text-sm text-slate-700"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Terakhir diperbarui</dt>
                    <dd id="catalog-detail-updated" class="mt-1 text-sm text-slate-700"></dd>
                </div>
            </dl>
        </div>

        <div class="flex shrink-0 justify-end border-t border-slate-100 bg-slate-50/70 px-6 py-4">
            <button id="catalog-detail-close" type="button" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-2xs transition-all duration-150 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 active:scale-[0.98]">Tutup</button>
        </div>
    </div>
</dialog>

<!-- Dialog Tambah / Ubah Katalog -->
<dialog id="catalog-dialog" data-cat-dialog class="m-auto max-h-[calc(100dvh-2rem)] w-[min(100%-2rem,32rem)] overflow-hidden overscroll-contain rounded-2xl border border-slate-200/80 bg-white p-0 shadow-2xl">
    <form id="catalog-form" class="flex max-h-[calc(100dvh-2rem)] flex-col" novalidate>
        <div class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
            <div>
                <h2 id="catalog-dialog-title" class="text-xl font-bold tracking-tight text-slate-900">Tambah kategori</h2>
                <p id="catalog-dialog-subtitle" class="mt-1 text-sm text-slate-500">Isi data referensi katalog.</p>
            </div>
            <button id="catalog-dialog-close-icon" type="button" data-tooltip="Tutup form" data-tooltip-placement="left" class="cursor-pointer rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600" aria-label="Tutup form">
                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                </svg>
            </button>
        </div>

        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain px-6 py-5">
            <input id="catalog-id" type="hidden">

            <div>
                <label for="catalog-name" id="catalog-name-label" class="mb-1.5 block text-sm font-medium text-slate-700">Nama kategori</label>
                <input id="catalog-name" required maxlength="100" placeholder="contoh: Analgesik" class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 placeholder:text-slate-400 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
                <p id="catalog-name-hint" class="mt-1.5 text-xs text-slate-500">Wajib diisi dan harus unik (maksimal 100 karakter).</p>
            </div>

            <!-- Field Deskripsi (untuk categories & dosage_forms) -->
            <div id="catalog-description-group">
                <label for="catalog-description" class="mb-1.5 block text-sm font-medium text-slate-700">Deskripsi <span class="font-normal text-slate-400">(opsional)</span></label>
                <textarea id="catalog-description" rows="3" maxlength="255" placeholder="Keterangan singkat..." class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 placeholder:text-slate-400 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15"></textarea>
                <p class="mt-1.5 text-xs text-slate-500">Maksimal 255 karakter.</p>
            </div>

            <!-- Field Simbol (khusus units) -->
            <div id="catalog-symbol-group" class="hidden">
                <label for="catalog-symbol" class="mb-1.5 block text-sm font-medium text-slate-700">Simbol satuan <span class="font-normal text-slate-400">(opsional)</span></label>
                <input id="catalog-symbol" maxlength="20" placeholder="contoh: tab, btl, str" class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 font-mono text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 placeholder:font-sans placeholder:text-slate-400 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
                <p class="mt-1.5 text-xs text-slate-500">Maksimal 20 karakter dan harus unik jika diisi.</p>
            </div>

            <p id="catalog-form-error" class="hidden rounded-xl border border-red-200 bg-red-50/90 px-3.5 py-2.5 text-sm font-medium text-red-700" role="alert" aria-live="polite"></p>
        </div>

        <div class="flex shrink-0 justify-end gap-2.5 border-t border-slate-100 bg-slate-50/70 px-6 py-4">
            <button id="catalog-cancel" type="button" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-2xs transition-all duration-150 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 active:scale-[0.98]">Batal</button>
            <button id="catalog-save" type="submit" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl bg-emerald-600 px-4 text-sm font-semibold text-white shadow-xs transition-all duration-150 hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:opacity-50 active:scale-[0.98]">Simpan</button>
        </div>
    </form>
</dialog>

<!-- Dialog Konfirmasi Status Aktif/Nonaktif -->
<dialog id="catalog-confirm-dialog" data-cat-dialog class="m-auto max-h-[calc(100dvh-2rem)] w-[min(100%-2rem,28rem)] overflow-hidden overscroll-contain rounded-2xl border border-slate-200/80 bg-white p-0 shadow-2xl">
    <div class="flex max-h-[calc(100dvh-2rem)] flex-col">
        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain border-b border-slate-100 px-6 py-5">
            <h2 id="catalog-confirm-title" class="text-lg font-bold tracking-tight text-slate-900">Konfirmasi status katalog</h2>
            <p id="catalog-confirm-message" class="mt-1.5 text-sm text-slate-600"></p>
        </div>
        <div class="flex shrink-0 justify-end gap-2.5 bg-slate-50/70 px-6 py-4">
            <button id="catalog-confirm-cancel" type="button" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-2xs transition-all duration-150 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 active:scale-[0.98]">Batal</button>
            <button id="catalog-confirm-submit" type="button" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl bg-emerald-600 px-4 text-sm font-semibold text-white shadow-xs transition-all duration-150 hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 active:scale-[0.98]">Lanjutkan</button>
        </div>
    </div>
</dialog>

<script src="assets/js/catalogs.js" defer></script>