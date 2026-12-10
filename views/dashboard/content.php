<?php

declare(strict_types=1);

if (!defined('APP_WEB_ENTRY')) {
    http_response_code(404);
    exit;
}
?>
<section aria-labelledby="page-title">
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="mb-2 text-sm font-semibold text-emerald-700">Ringkasan apotek</p>
            <h1 id="page-title" class="text-2xl font-bold tracking-tight text-slate-900">Dashboard</h1>
            <p class="mt-1 text-sm text-slate-500">Pantau ringkasan operasional apotek.</p>
        </div>

        <?php if (in_array($userRole, ['admin', 'kasir'], true)): ?>
            <a href="index.php?page=sales" data-tooltip="Buat transaksi penjualan baru" data-tooltip-placement="bottom" class="inline-flex h-10 items-center gap-2 rounded-xl bg-emerald-600 px-4 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="size-4">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
                Transaksi baru
            </a>
        <?php endif; ?>
    </div>

    <p class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-5 text-amber-900">
        <strong>Data contoh:</strong> sambungkan metrik dan aktivitas ke API sebelum digunakan operasional.
    </p>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan metrik">
        <article id="penjualan" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-sm text-slate-500">Penjualan hari ini</p>
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="size-5 text-emerald-700">
                    <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                </svg>
            </div>
            <p class="mt-4 text-2xl font-bold text-slate-900">Rp 2.450.000</p>
            <p class="mt-1 text-xs text-slate-400">Nilai contoh</p>
        </article>

        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-sm text-slate-500">Transaksi hari ini</p>
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="size-5 text-sky-700">
                    <path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>
                </svg>
            </div>
            <p class="mt-4 text-2xl font-bold text-slate-900">38</p>
            <p class="mt-1 text-xs text-slate-400">Jumlah contoh</p>
        </article>

        <article id="produk" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-sm text-slate-500">Produk aktif</p>
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="size-5 text-violet-700">
                    <path d="m12 3 9 5-9 5-9-5 9-5Z"/>
                    <path d="m3 8 9 5 9-5M3 8v8l9 5 9-5V8M12 13v8"/>
                </svg>
            </div>
            <p class="mt-4 text-2xl font-bold text-slate-900">248</p>
            <p class="mt-1 text-xs text-slate-400">Jumlah contoh</p>
        </article>

        <article id="supplier" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-sm text-slate-500">Supplier aktif</p>
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" class="size-5 text-orange-700">
                    <path d="M10 17h4V5H2v12h3"/>
                    <path d="M14 9h4l4 4v4h-2"/>
                    <circle cx="7.5" cy="17.5" r="2.5"/>
                    <circle cx="17.5" cy="17.5" r="2.5"/>
                </svg>
            </div>
            <p class="mt-4 text-2xl font-bold text-slate-900">12</p>
            <p class="mt-1 text-xs text-slate-400">Jumlah contoh</p>
        </article>
    </div>

    <div class="mt-5 grid gap-5 xl:grid-cols-3">
        <section id="laporan" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-6 xl:col-span-2">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="font-bold text-slate-900">Aktivitas terbaru</h2>
                    <p class="mt-1 text-xs text-slate-500">Contoh transaksi dan perubahan data</p>
                </div>
                <span class="rounded-lg bg-slate-50 px-3 py-2 text-xs font-medium text-slate-500">Hari ini</span>
            </div>

            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-130 text-left text-sm">
                    <thead class="text-xs text-slate-400">
                        <tr>
                            <th class="pb-3 font-medium">Aktivitas</th>
                            <th class="pb-3 font-medium">Pengguna</th>
                            <th class="pb-3 font-medium">Waktu</th>
                            <th class="pb-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="py-3 font-medium text-slate-700">Penjualan <span class="text-slate-400">#TRX-00241</span></td>
                            <td class="py-3 text-slate-500">Kasir</td>
                            <td class="py-3 text-slate-500">09:42</td>
                            <td class="py-3"><span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Selesai</span></td>
                        </tr>
                        <tr>
                            <td class="py-3 font-medium text-slate-700">Produk diperbarui</td>
                            <td class="py-3 text-slate-500">Apoteker</td>
                            <td class="py-3 text-slate-500">09:18</td>
                            <td class="py-3"><span class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700">Tersimpan</span></td>
                        </tr>
                        <tr>
                            <td class="py-3 font-medium text-slate-700">Supplier diperbarui</td>
                            <td class="py-3 text-slate-500">Admin</td>
                            <td class="py-3 text-slate-500">Kemarin</td>
                            <td class="py-3"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Diperbarui</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:p-6">
            <h2 class="font-bold text-slate-900">Akses cepat</h2>
            <p class="mt-1 text-xs text-slate-500">Menu yang tersedia untuk role Anda</p>

            <div class="mt-4 space-y-2">
                <?php if (in_array($userRole, ['admin', 'apoteker'], true)): ?>
                    <a href="index.php?page=products" data-tooltip="Buka Master Produk" data-tooltip-placement="left" class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium text-slate-700 transition-colors hover:bg-emerald-50 hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                        <span>Kelola produk</span><span aria-hidden="true">→</span>
                    </a>
                    <a href="index.php?page=suppliers" data-tooltip="Buka Master Supplier" data-tooltip-placement="left" class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium text-slate-700 transition-colors hover:bg-emerald-50 hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                        <span>Data supplier</span><span aria-hidden="true">→</span>
                    </a>
                <?php endif; ?>

                <?php if ($userRole === 'admin'): ?>
                    <a href="index.php?page=employees" data-tooltip="Buka Master Pegawai" data-tooltip-placement="left" class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium text-slate-700 transition-colors hover:bg-emerald-50 hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                        <span>Data pegawai</span><span aria-hidden="true">→</span>
                    </a>
                <?php endif; ?>

                <?php if (in_array($userRole, ['admin', 'apoteker'], true)): ?>
                    <a href="index.php?page=purchases" data-tooltip="Buka halaman Pembelian" data-tooltip-placement="left" class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium text-slate-700 transition-colors hover:bg-emerald-50 hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                        <span>Halaman pembelian</span><span aria-hidden="true">→</span>
                    </a>
                <?php endif; ?>

                <?php if (in_array($userRole, ['admin', 'kasir'], true)): ?>
                    <a href="index.php?page=sales" data-tooltip="Buka halaman Penjualan" data-tooltip-placement="left" class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm font-medium text-slate-700 transition-colors hover:bg-emerald-50 hover:text-emerald-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600">
                        <span>Halaman penjualan</span><span aria-hidden="true">→</span>
                    </a>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <footer class="py-6 text-center text-xs text-slate-400">POS Apotek</footer>
</section>

<script src="assets/js/dashboard.js" defer></script>