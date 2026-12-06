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
<link rel="stylesheet" href="assets/css/suppliers.css">

<section id="suppliers-page" aria-labelledby="suppliers-title" class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <div class="mb-2 inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-600/20 ring-inset">
                <span class="size-1.5 rounded-full bg-emerald-600"></span>
                Katalog &amp; pengadaan
            </div>
            <h1 id="suppliers-title" class="text-2xl font-bold tracking-tight text-slate-900 sm:text-[28px]">Master Supplier</h1>
            <p class="mt-1.5 text-sm text-slate-600">Kelola data pemasok, kontak, alamat, dan status aktif supplier.</p>
        </div>
        <button id="supplier-create" type="button" data-tooltip="Tambah supplier baru" data-tooltip-placement="bottom" class="inline-flex h-10 cursor-pointer items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 text-sm font-semibold text-white shadow-xs transition-all duration-150 hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 active:scale-[0.98]">
            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z" />
            </svg>
            Tambah supplier
        </button>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs">
        <div class="border-b border-slate-100 bg-slate-50/70 p-4 sm:px-6 sm:py-5">
            <form id="supplier-search-form" class="flex flex-col gap-3 sm:flex-row sm:items-center" role="search">
                <div class="relative min-w-0 flex-1 max-w-md">
                    <label for="supplier-search" class="sr-only">Cari supplier</label>
                    <svg class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
                    </svg>
                    <input id="supplier-search" type="search" maxlength="100" placeholder="Cari nama, ID SUP-, telepon, atau email..." class="h-10 w-full rounded-xl border border-slate-200 bg-white pr-9 pl-10 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 placeholder:text-slate-400 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
                    <button id="supplier-search-clear" type="button" aria-label="Bersihkan pencarian" data-tooltip="Bersihkan pencarian" data-tooltip-placement="top" class="absolute top-1/2 right-2.5 hidden -translate-y-1/2 cursor-pointer rounded-md p-1 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600">
                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                        </svg>
                    </button>
                </div>

                <div class="flex items-center gap-2.5">
                    <div class="relative flex-1 sm:w-44">
                        <label for="supplier-active-filter" class="sr-only">Filter status supplier</label>
                        <select id="supplier-active-filter" class="h-10 w-full cursor-pointer appearance-none rounded-xl border border-slate-200 bg-white pr-9 pl-3.5 text-sm font-medium text-slate-700 shadow-2xs outline-none transition-all duration-150 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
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
                        <th class="py-3.5 pr-4 pl-6">Supplier &amp; ID</th>
                        <th class="py-3.5 pr-4">Telepon</th>
                        <th class="py-3.5 pr-4">Email</th>
                        <th class="py-3.5 pr-4">Aksi</th>
                        <th class="py-3.5 pr-6 pl-4 text-right">Status akun</th>
                    </tr>
                </thead>
                <tbody id="supplier-list" class="divide-y divide-slate-100 bg-white"></tbody>
            </table>
        </div>

        <div class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 bg-slate-50/50 px-4 py-3.5 sm:flex-row sm:px-6">
            <p id="supplier-list-status" class="text-sm text-slate-600" role="status" aria-live="polite">Memuat data supplier...</p>
            <div class="flex items-center gap-2">
                <button id="supplier-previous" type="button" class="inline-flex h-9 cursor-pointer items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 shadow-2xs transition-all duration-150 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:pointer-events-none disabled:opacity-40">Sebelumnya</button>
                <button id="supplier-next" type="button" class="inline-flex h-9 cursor-pointer items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 shadow-2xs transition-all duration-150 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:pointer-events-none disabled:opacity-40">Berikutnya</button>
            </div>
        </div>
    </div>
</section>

<dialog id="supplier-detail-dialog" data-sup-dialog class="m-auto max-h-[calc(100dvh-2rem)] w-[min(100%-2rem,36rem)] overflow-hidden overscroll-contain rounded-2xl border border-slate-200/80 bg-white p-0 shadow-2xl">
    <div class="flex max-h-[calc(100dvh-2rem)] flex-col">
        <div class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
            <div>
                <h2 class="text-xl font-bold tracking-tight text-slate-900">Detail supplier</h2>
                <p class="mt-1 text-sm text-slate-500">Informasi lengkap profil dan kontak pemasok.</p>
            </div>
            <button id="supplier-detail-close-icon" type="button" data-tooltip="Tutup detail" data-tooltip-placement="left" class="cursor-pointer rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600" aria-label="Tutup detail">
                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                </svg>
            </button>
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-6 py-5">
            <dl class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Nama supplier</dt>
                    <dd id="supplier-detail-name" class="mt-1 text-sm font-semibold text-slate-900"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Status</dt>
                    <dd id="supplier-detail-status" class="mt-1 text-sm font-medium text-slate-800"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3 sm:col-span-2">
                    <div class="flex items-center justify-between gap-2">
                        <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">ID Supplier</dt>
                        <button id="supplier-detail-copy-id" type="button" data-tooltip="Salin ID ke clipboard" data-tooltip-placement="top" class="cursor-pointer rounded-md border border-slate-200 bg-white px-2 py-0.5 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600">Salin ID</button>
                    </div>
                    <dd id="supplier-detail-id" class="mt-1 overflow-x-auto font-mono text-xs font-medium whitespace-nowrap text-slate-700"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Telepon</dt>
                    <dd id="supplier-detail-phone" class="mt-1 text-sm font-medium text-slate-800"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Email</dt>
                    <dd id="supplier-detail-email" class="mt-1 text-sm font-medium break-all text-slate-800"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3 sm:col-span-2">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">NPWP / Tax ID</dt>
                    <dd id="supplier-detail-tax-id" class="mt-1 font-mono text-xs font-medium text-slate-700"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3 sm:col-span-2">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Alamat</dt>
                    <dd id="supplier-detail-address" class="mt-1 text-sm leading-relaxed text-slate-700"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Dibuat</dt>
                    <dd id="supplier-detail-created" class="mt-1 text-sm text-slate-700"></dd>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3">
                    <dt class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Terakhir diperbarui</dt>
                    <dd id="supplier-detail-updated" class="mt-1 text-sm text-slate-700"></dd>
                </div>
            </dl>
        </div>

        <div class="flex shrink-0 justify-end border-t border-slate-100 bg-slate-50/70 px-6 py-4">
            <button id="supplier-detail-close" type="button" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-2xs transition-all duration-150 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 active:scale-[0.98]">Tutup</button>
        </div>
    </div>
</dialog>

<dialog id="supplier-dialog" data-sup-dialog class="m-auto max-h-[calc(100dvh-2rem)] w-[min(100%-2rem,36rem)] overflow-hidden overscroll-contain rounded-2xl border border-slate-200/80 bg-white p-0 shadow-2xl">
    <form id="supplier-form" class="flex max-h-[calc(100dvh-2rem)] flex-col" novalidate>
        <div class="flex shrink-0 items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
            <div>
                <h2 id="supplier-dialog-title" class="text-xl font-bold tracking-tight text-slate-900">Tambah supplier</h2>
                <p id="supplier-dialog-subtitle" class="mt-1 text-sm text-slate-500">Isi data pemasok sesuai dokumen resmi.</p>
            </div>
            <button id="supplier-dialog-close-icon" type="button" data-tooltip="Tutup form" data-tooltip-placement="left" class="cursor-pointer rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600" aria-label="Tutup form">
                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                </svg>
            </button>
        </div>

        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain px-6 py-5">
            <input id="supplier-id" type="hidden">
            <div>
                <label for="supplier-name" class="mb-1.5 block text-sm font-medium text-slate-700">Nama supplier</label>
                <input id="supplier-name" required minlength="2" maxlength="100" placeholder="contoh: PT Kimia Farma Trading" class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 placeholder:text-slate-400 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
                <p class="mt-1.5 text-xs text-slate-500">Wajib diisi (2–100 karakter).</p>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="supplier-phone" class="mb-1.5 block text-sm font-medium text-slate-700">Telepon <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="supplier-phone" maxlength="15" autocomplete="tel" placeholder="0812xxxxxxxx" class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 placeholder:text-slate-400 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
                    <p class="mt-1.5 text-xs text-slate-500">8–15 karakter (angka, spasi, <code class="font-mono">+</code>, <code class="font-mono">-</code>, <code class="font-mono">.</code>, <code class="font-mono">()</code>).</p>
                </div>
                <div>
                    <label for="supplier-email" class="mb-1.5 block text-sm font-medium text-slate-700">Email <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="supplier-email" type="email" maxlength="120" autocomplete="email" placeholder="sales@supplier.co.id" class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 placeholder:text-slate-400 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15">
                </div>
            </div>
            <div>
                <label for="supplier-address" class="mb-1.5 block text-sm font-medium text-slate-700">Alamat <span class="font-normal text-slate-400">(opsional)</span></label>
                <textarea id="supplier-address" rows="3" maxlength="255" placeholder="Jl. Jenderal Sudirman No. 12..." class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs outline-none transition-all duration-150 placeholder:text-slate-400 hover:border-slate-300 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-500/15"></textarea>
                <p class="mt-1.5 text-xs text-slate-500">Maksimal 255 karakter.</p>
            </div>
            <p id="supplier-form-error" class="hidden rounded-xl border border-red-200 bg-red-50/90 px-3.5 py-2.5 text-sm font-medium text-red-700" role="alert" aria-live="polite"></p>
        </div>

        <div class="flex shrink-0 justify-end gap-2.5 border-t border-slate-100 bg-slate-50/70 px-6 py-4">
            <button id="supplier-cancel" type="button" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-2xs transition-all duration-150 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 active:scale-[0.98]">Batal</button>
            <button id="supplier-save" type="submit" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl bg-emerald-600 px-4 text-sm font-semibold text-white shadow-xs transition-all duration-150 hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 disabled:opacity-50 active:scale-[0.98]">Simpan</button>
        </div>
    </form>
</dialog>

<dialog id="supplier-confirm-dialog" data-sup-dialog class="m-auto max-h-[calc(100dvh-2rem)] w-[min(100%-2rem,28rem)] overflow-hidden overscroll-contain rounded-2xl border border-slate-200/80 bg-white p-0 shadow-2xl">
    <div class="flex max-h-[calc(100dvh-2rem)] flex-col">
        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain border-b border-slate-100 px-6 py-5">
            <h2 id="supplier-confirm-title" class="text-lg font-bold tracking-tight text-slate-900">Konfirmasi status supplier</h2>
            <p id="supplier-confirm-message" class="mt-1.5 text-sm text-slate-600"></p>
        </div>
        <div class="flex shrink-0 justify-end gap-2.5 bg-slate-50/70 px-6 py-4">
            <button id="supplier-confirm-cancel" type="button" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-2xs transition-all duration-150 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 active:scale-[0.98]">Batal</button>
            <button id="supplier-confirm-submit" type="button" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-xl bg-emerald-600 px-4 text-sm font-semibold text-white shadow-xs transition-all duration-150 hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 active:scale-[0.98]">Lanjutkan</button>
        </div>
    </div>
</dialog>

<script src="assets/js/suppliers.js" defer></script>