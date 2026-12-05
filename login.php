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
<body class="min-h-dvh bg-gradient-to-br from-slate-50 via-emerald-50/40 to-slate-100 text-slate-800 antialiased selection:bg-emerald-100 selection:text-emerald-900">
    <!-- Loading State saat mengecek sesi aktif -->
    <div id="session-loader" class="fixed inset-0 z-50 flex flex-col items-center justify-center bg-slate-50/90 backdrop-blur-sm transition-opacity duration-300">
        <svg class="size-7 animate-spin text-emerald-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
        <p class="mt-2.5 text-xs font-medium text-slate-500">Memeriksa sesi...</p>
    </div>

    <main class="flex min-h-dvh flex-col items-center justify-center px-4 py-4 sm:px-6">
        <section class="w-full max-w-md rounded-2xl border border-slate-200/80 bg-white/95 p-5 shadow-xl shadow-slate-200/50 backdrop-blur-md sm:p-7" aria-labelledby="login-title">
            <!-- Header Brand -->
            <div class="mb-5 text-center">
                <div class="mx-auto mb-2.5 flex size-10 items-center justify-center rounded-xl bg-gradient-to-tr from-emerald-600 to-teal-500 text-white shadow-sm shadow-emerald-600/20" aria-hidden="true">
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                </div>
                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold tracking-wider text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                    POS APOTEK
                </span>
                <h1 id="login-title" class="mt-2 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Masuk ke akun Anda</h1>
                <p class="mt-1 text-xs text-slate-500 sm:text-sm">Gunakan username dan kata sandi akun pegawai.</p>
            </div>

            <!-- Form Login -->
            <form id="login-form" class="space-y-4" novalidate>
                <div>
                    <label for="username" class="mb-1 block text-sm font-medium text-slate-700">Username</label>
                    <div class="relative">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                            </svg>
                        </div>
                        <input
                            id="username"
                            name="username"
                            type="text"
                            autocomplete="username"
                            autocapitalize="none"
                            spellcheck="false"
                            autofocus
                            required
                            maxlength="50"
                            placeholder="Contoh: kasir.andi"
                            class="h-10 w-full rounded-xl border border-slate-300 bg-white pl-10 pr-3.5 text-sm text-slate-900 placeholder:text-slate-400 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-500/10 sm:h-11"
                        >
                    </div>
                </div>

                <div>
                    <div class="mb-1 flex items-center justify-between">
                        <label for="password" class="block text-sm font-medium text-slate-700">Kata sandi</label>
                        <span id="caps-warning" class="hidden text-xs font-medium text-amber-600">Caps Lock aktif</span>
                    </div>
                    <div class="relative">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-400">
                            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                            </svg>
                        </div>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            placeholder="••••••••"
                            class="h-10 w-full rounded-xl border border-slate-300 bg-white pl-10 pr-11 text-sm text-slate-900 placeholder:text-slate-400 outline-none transition focus:border-emerald-600 focus:ring-4 focus:ring-emerald-500/10 sm:h-11"
                        >
                        <button
                            type="button"
                            id="toggle-password"
                            aria-label="Tampilkan kata sandi"
                            data-tooltip="Tampilkan kata sandi"
                            class="group/tip absolute inset-y-0 right-1.5 my-auto flex size-8 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 focus-visible:bg-slate-100 focus-visible:text-slate-700 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-emerald-600"
                        >
                            <!-- Tooltip -->
                            <span
                                id="password-tooltip"
                                role="tooltip"
                                class="pointer-events-none invisible absolute -top-9 left-1/2 z-20 -translate-x-1/2 whitespace-nowrap rounded-lg bg-slate-900 px-2.5 py-1 text-[11px] font-medium text-white opacity-0 shadow-md transition-all duration-150 group-hover/tip:visible group-hover/tip:opacity-100 group-focus-visible/tip:visible group-focus-visible/tip:opacity-100"
                            >
                                Tampilkan kata sandi
                                <span class="absolute -bottom-1 left-1/2 size-2 -translate-x-1/2 rotate-45 bg-slate-900" aria-hidden="true"></span>
                            </span>

                            <!-- Icon Eye -->
                            <svg id="eye-open" class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <!-- Icon Eye Slash -->
                            <svg id="eye-closed" class="hidden size-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Alert Message -->
                <div id="login-message" class="hidden flex items-start gap-2.5 rounded-xl border px-3.5 py-2.5 text-sm transition-all" role="alert" aria-live="polite">
                    <svg class="mt-0.5 size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                    <span id="login-message-text"></span>
                </div>

                <button
                    id="login-submit"
                    type="submit"
                    class="inline-flex h-10 w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 text-sm font-semibold text-white shadow-sm shadow-emerald-600/20 transition-all hover:bg-emerald-700 active:scale-[0.99] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700 disabled:cursor-wait disabled:opacity-70 sm:h-11"
                >
                    <svg id="submit-spinner" class="hidden size-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span id="submit-text">Masuk</span>
                </button>
            </form>
        </section>

        <!-- Footer Info -->
        <p class="mt-4 text-center text-xs text-slate-400">
            &copy; <?= date('Y') ?> Sistem Kasir Apotek &bull; Akses Terbatas Pegawai
        </p>
    </main>

    <script src="assets/js/auth.js" defer></script>
    <script src="assets/js/login.js" defer></script>
</body>
</html>