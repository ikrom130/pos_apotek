<?php

declare(strict_types=1);

$pageTitle = 'Masuk | POS Apotek';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="assets/css/output.css">
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
    <main class="flex min-h-screen items-center justify-center px-4 py-10">
        <section class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8" aria-labelledby="login-title">
            <div class="mb-8 text-center">
                <div class="mx-auto mb-4 grid size-12 place-items-center rounded-2xl bg-emerald-600 text-xl font-bold text-white" aria-hidden="true">
                    +
                </div>
                <p class="text-sm font-semibold tracking-wide text-emerald-700">POS APOTEK</p>
                <h1 id="login-title" class="mt-2 text-2xl font-bold tracking-tight text-slate-900">Masuk ke akun Anda</h1>
                <p class="mt-2 text-sm text-slate-500">Gunakan username dan kata sandi akun pegawai.</p>
            </div>

            <form id="login-form" class="space-y-5" novalidate>
                <div>
                    <label for="username" class="mb-1.5 block text-sm font-medium text-slate-700">Username</label>
                    <input
                        id="username"
                        name="username"
                        type="text"
                        autocomplete="username"
                        required
                        maxlength="50"
                        class="h-11 w-full rounded-xl border border-slate-300 px-3 text-sm outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"
                    >
                </div>

                <div>
                    <label for="password" class="mb-1.5 block text-sm font-medium text-slate-700">Kata sandi</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                        class="h-11 w-full rounded-xl border border-slate-300 px-3 text-sm outline-none transition focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100"
                    >
                </div>

                <p id="login-message" class="hidden rounded-xl border px-3 py-2 text-sm" role="alert" aria-live="polite"></p>

                <button
                    id="login-submit"
                    type="submit"
                    class="inline-flex h-11 w-full items-center justify-center rounded-xl bg-emerald-600 px-4 text-sm font-semibold text-white transition hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 disabled:cursor-wait disabled:opacity-60"
                >
                    Masuk
                </button>
            </form>
        </section>
    </main>

    <script src="assets/js/auth.js" defer></script>
    <script src="assets/js/login.js" defer></script>
</body>
</html>