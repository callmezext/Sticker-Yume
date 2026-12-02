<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>YUME GATEWAY | Konsol Praktikum Blog API</title>
    <meta name="description" content="Konsol klien REST API Laravel Sanctum untuk autentikasi, otorisasi ability token, validasi, dan manajemen blog.">
    {{ \Illuminate\Support\Facades\Vite::fonts() }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="yumeGateway()" @keydown.escape.window="closeAllModals()">
    <a href="#main-workspace" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 yg-key yg-key-primary">
        Lompat ke ruang kerja utama
    </a>

    <!-- Glass Element #1 (R-10): Sticky Topbar -->
    <header class="yg-glass-bar sticky top-0 z-30">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <a href="#main-workspace" @click="mobileTab = 'feed'" class="flex items-center gap-3 rounded-xl py-1 focus-visible:outline-offset-4">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[var(--yg-accent)] text-[var(--yg-accent-ink)] shadow-sm" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 6l7 6 7-6" />
                        <path d="M12 12v7" />
                        <path d="M6 19h12" />
                    </svg>
                </span>
                <span class="flex flex-col">
                    <span class="yg-display text-base font-bold leading-tight tracking-tight sm:text-lg">YUME GATEWAY</span>
                    <span class="text-xs text-[var(--yg-muted)]">Sanctum Blog API Console</span>
                </span>
            </a>

            <nav aria-label="Navigasi utama" class="flex items-center gap-2 sm:gap-3">
                <a href="/docs/api" target="_blank" rel="noopener noreferrer" class="yg-key hidden sm:inline-flex text-sm">
                    <span>OpenAPI Docs</span>
                </a>

                <button
                    type="button"
                    @click="toggleTheme()"
                    class="yg-key text-sm"
                    :aria-label="theme === 'dark' ? 'Aktifkan tema terang' : 'Aktifkan tema gelap'"
                >
                    <svg x-show="theme === 'light'" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
                    </svg>
                    <svg x-show="theme === 'dark'" x-cloak width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41" />
                    </svg>
                    <span class="hidden sm:inline" x-text="theme === 'dark' ? 'Tema Terang' : 'Tema Gelap'"></span>
                </button>
            </nav>
        </div>
    </header>

    <!-- Live notification toast -->
    <div
        x-show="toast"
        x-cloak
        role="status"
        aria-live="polite"
        class="fixed right-4 top-20 z-40 max-w-sm rounded-xl border px-4 py-3 text-sm font-medium shadow-lg"
        :class="{
            'bg-[var(--yg-surface)] text-[var(--yg-ok)] border-[var(--yg-ok)]': toast?.tone === 'ok',
            'bg-[var(--yg-surface)] text-[var(--yg-warn)] border-[var(--yg-warn)]': toast?.tone === 'warn',
            'bg-[var(--yg-surface)] text-[var(--yg-err)] border-[var(--yg-err)]': toast?.tone === 'err'
        }"
    >
        <div class="flex items-start justify-between gap-3">
            <span x-text="toast?.message"></span>
            <button type="button" @click="toast = null" class="text-xs underline underline-offset-2" aria-label="Tutup notifikasi">Tutup</button>
        </div>
    </div>

    <!-- Main Operate Workspace -->
    <main id="main-workspace" class="mx-auto max-w-7xl px-4 pb-28 pt-6 sm:px-6 sm:pb-12 sm:pt-8 lg:px-8">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start lg:gap-8">
            <!-- Left Rail: Auth Session, Token Abilities, and Live API Telemetry -->
            <aside
                aria-label="Panel autentikasi dan telemetri API"
                class="space-y-6 lg:col-span-4 lg:sticky lg:top-24"
                :class="mobileTab === 'session' || mobileTab === 'telemetry' ? 'block' : 'hidden lg:block'"
            >
                <!-- Auth & Session Plate -->
                <section
                    class="yg-plate p-5 sm:p-6"
                    :class="mobileTab === 'telemetry' ? 'hidden lg:block' : 'block'"
                >
                    <template x-if="!token">
                        <div>
                            <h2 class="yg-display text-xl font-bold">Sesi Autentikasi</h2>
                            <p class="mt-1 text-sm text-[var(--yg-muted)]">
                                Masuk atau buat akun untuk mendapatkan Bearer token Sanctum sesuai mode izin.
                            </p>

                            <!-- Tactile Segmented Auth Switch -->
                            <div class="yg-well mt-5 grid grid-cols-2 gap-1.5 p-1.5" role="tablist" aria-label="Mode autentikasi">
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="authTab === 'login'"
                                    @click="authTab = 'login'; authError = ''; authErrors = {};"
                                    class="min-h-[44px] rounded-lg px-3 text-sm font-semibold transition"
                                    :class="authTab === 'login' ? 'bg-[var(--yg-surface)] text-[var(--yg-ink)] shadow-sm' : 'text-[var(--yg-muted)]'"
                                >
                                    Masuk
                                </button>
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="authTab === 'register'"
                                    @click="authTab = 'register'; authError = ''; authErrors = {};"
                                    class="min-h-[44px] rounded-lg px-3 text-sm font-semibold transition"
                                    :class="authTab === 'register' ? 'bg-[var(--yg-surface)] text-[var(--yg-ink)] shadow-sm' : 'text-[var(--yg-muted)]'"
                                >
                                    Daftar Akun
                                </button>
                            </div>

                            <!-- Feedback Banner -->
                            <div
                                x-show="authSuccess"
                                x-cloak
                                class="mt-4 rounded-xl px-3.5 py-2.5 text-sm font-medium"
                                style="background-color: var(--yg-ok-bg); color: var(--yg-ok);"
                                x-text="authSuccess"
                            ></div>
                            <div
                                x-show="authError"
                                x-cloak
                                role="alert"
                                class="mt-4 rounded-xl px-3.5 py-2.5 text-sm font-medium"
                                style="background-color: var(--yg-err-bg); color: var(--yg-err);"
                                x-text="authError"
                            ></div>

                            <!-- Login Form -->
                            <form x-show="authTab === 'login'" @submit.prevent="submitLogin()" class="mt-5 space-y-4" novalidate>
                                <div>
                                    <label for="login-email" class="block text-sm font-medium">Email</label>
                                    <input
                                        id="login-email"
                                        type="email"
                                        autocomplete="email"
                                        x-model="loginForm.email"
                                        placeholder="email@example.com"
                                        class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm"
                                        required
                                    >
                                    <p x-show="authErrors.email" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="authErrors.email?.[0]"></p>
                                </div>

                                <div>
                                    <label for="login-password" class="block text-sm font-medium">Password</label>
                                    <input
                                        id="login-password"
                                        type="password"
                                        autocomplete="current-password"
                                        x-model="loginForm.password"
                                        placeholder="Minimal 8 karakter"
                                        class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm"
                                        required
                                    >
                                    <p x-show="authErrors.password" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="authErrors.password?.[0]"></p>
                                </div>

                                <fieldset>
                                    <legend class="text-sm font-medium">Mode Ability Token</legend>
                                    <div class="mt-2 grid grid-cols-2 gap-2">
                                        <template x-for="opt in modeOptions" :key="opt.value">
                                            <label
                                                class="flex min-h-[44px] cursor-pointer flex-col justify-center rounded-xl border px-3 py-2 text-left transition"
                                                :class="loginForm.mode === opt.value
                                                    ? 'border-[var(--yg-accent)] bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]'
                                                    : 'border-[var(--yg-border)] bg-[var(--yg-well)] text-[var(--yg-ink)]'"
                                            >
                                                <input type="radio" name="login_mode" :value="opt.value" x-model="loginForm.mode" class="sr-only">
                                                <span class="text-sm font-semibold" x-text="opt.label"></span>
                                                <span
                                                    class="yg-mono mt-0.5 text-[11px]"
                                                    :class="loginForm.mode === opt.value ? 'opacity-90' : 'text-[var(--yg-muted)]'"
                                                    x-text="opt.abilities.length + ' ability'"
                                                ></span>
                                            </label>
                                        </template>
                                    </div>
                                    <p class="mt-2 text-xs text-[var(--yg-muted)]" x-text="modeOptions.find(m => m.value === loginForm.mode)?.summary"></p>
                                </fieldset>

                                <button type="submit" :disabled="authLoading" class="yg-key yg-key-primary w-full">
                                    <span x-text="authLoading ? 'Memverifikasi kredensial...' : 'Masuk ke YUME GATEWAY'"></span>
                                </button>
                            </form>

                            <!-- Register Form -->
                            <form x-show="authTab === 'register'" x-cloak @submit.prevent="submitRegister()" class="mt-5 space-y-4" novalidate>
                                <div>
                                    <label for="reg-name" class="block text-sm font-medium">Nama Lengkap</label>
                                    <input
                                        id="reg-name"
                                        type="text"
                                        autocomplete="name"
                                        x-model="registerForm.name"
                                        placeholder="Nama Anda"
                                        class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm"
                                        required
                                    >
                                    <p x-show="authErrors.name" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="authErrors.name?.[0]"></p>
                                </div>

                                <div>
                                    <label for="reg-email" class="block text-sm font-medium">Email</label>
                                    <input
                                        id="reg-email"
                                        type="email"
                                        autocomplete="email"
                                        x-model="registerForm.email"
                                        placeholder="email@example.com"
                                        class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm"
                                        required
                                    >
                                    <p x-show="authErrors.email" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="authErrors.email?.[0]"></p>
                                </div>

                                <div>
                                    <label for="reg-password" class="block text-sm font-medium">Password</label>
                                    <input
                                        id="reg-password"
                                        type="password"
                                        autocomplete="new-password"
                                        x-model="registerForm.password"
                                        placeholder="Minimal 8 karakter"
                                        class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm"
                                        required
                                    >
                                    <p x-show="authErrors.password" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="authErrors.password?.[0]"></p>
                                </div>

                                <div>
                                    <label for="reg-password-confirm" class="block text-sm font-medium">Konfirmasi Password</label>
                                    <input
                                        id="reg-password-confirm"
                                        type="password"
                                        autocomplete="new-password"
                                        x-model="registerForm.password_confirmation"
                                        placeholder="Ulangi password"
                                        class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm"
                                        required
                                    >
                                </div>

                                <button type="submit" :disabled="authLoading" class="yg-key yg-key-primary w-full">
                                    <span x-text="authLoading ? 'Mendaftarkan akun...' : 'Buat Akun Baru'"></span>
                                </button>
                            </form>
                        </div>
                    </template>

                    <!-- Active Session Inspector -->
                    <template x-if="token">
                        <div class="space-y-4">
                            <div class="flex items-center gap-3.5">
                                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[var(--yg-accent)] font-bold text-[var(--yg-accent-ink)] yg-display text-base">
                                    <span x-text="initials(user?.name)"></span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h2 class="yg-display truncate text-lg font-bold" x-text="user?.name || 'Pengguna Terautentikasi'"></h2>
                                    <p class="truncate text-sm text-[var(--yg-muted)]" x-text="user?.email || 'Sesi Bearer aktif'"></p>
                                </div>
                            </div>

                            <div class="yg-well p-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-semibold text-[var(--yg-muted)]">Bearer Token (<span class="yg-mono" x-text="mode"></span>)</span>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="showFullToken = !showFullToken" class="text-xs font-medium text-[var(--yg-accent-text)] underline underline-offset-2">
                                            <span x-text="showFullToken ? 'Sembunyikan' : 'Tampilkan'"></span>
                                        </button>
                                        <button type="button" @click="copyToken()" class="text-xs font-medium text-[var(--yg-accent-text)] underline underline-offset-2">
                                            <span x-text="copiedToken ? 'Tersalin' : 'Salin'"></span>
                                        </button>
                                    </div>
                                </div>
                                <p class="yg-mono mt-1.5 break-all text-xs leading-relaxed" x-text="maskedToken()"></p>
                            </div>

                            <div>
                                <p class="text-xs font-semibold text-[var(--yg-muted)]">Abilities Token Aktif</p>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <template x-for="ab in abilities" :key="ab">
                                        <span class="yg-mono rounded-lg border border-[var(--yg-border)] bg-[var(--yg-well)] px-2.5 py-1 text-xs font-medium" x-text="ab"></span>
                                    </template>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5 pt-1">
                                <button type="button" @click="checkProfile()" class="yg-key text-sm">
                                    Cek Profil
                                </button>
                                <button type="button" @click="logout()" class="yg-key text-sm text-[var(--yg-err)]">
                                    Keluar
                                </button>
                            </div>
                        </div>
                    </template>
                </section>

                <!-- Real Live API Response Inspector -->
                <section
                    class="yg-plate p-5 sm:p-6"
                    :class="mobileTab === 'session' ? 'hidden lg:block' : 'block'"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="yg-display text-base font-bold">Respons API Terakhir</h2>
                        <button
                            x-show="lastApi"
                            x-cloak
                            type="button"
                            @click="showRawPayload = !showRawPayload"
                            class="text-xs font-medium text-[var(--yg-accent-text)] underline underline-offset-2"
                        >
                            <span x-text="showRawPayload ? 'Ringkas' : 'Lihat JSON'"></span>
                        </button>
                    </div>

                    <template x-if="!lastApi">
                        <p class="mt-2 text-sm text-[var(--yg-muted)]">
                            Belum ada permintaan dikirim. Setiap aksi login, baca, tambah, ubah, atau hapus akan mencatat status HTTP dan latensinya di sini.
                        </p>
                    </template>

                    <template x-if="lastApi">
                        <div class="mt-3 space-y-2.5">
                            <div class="yg-well flex flex-wrap items-center justify-between gap-2 px-3 py-2.5">
                                <div class="min-w-0">
                                    <span class="yg-mono text-xs font-semibold" x-text="lastApi.method"></span>
                                    <span class="yg-mono ml-1.5 break-all text-xs text-[var(--yg-muted)]" x-text="lastApi.path"></span>
                                </div>
                                <div class="flex items-center gap-2 yg-tabular">
                                    <span
                                        class="yg-mono rounded-md px-2 py-0.5 text-xs font-semibold"
                                        :style="lastApi.ok
                                            ? 'background-color: var(--yg-ok-bg); color: var(--yg-ok);'
                                            : (lastApi.status === 401 || lastApi.status === 403
                                                ? 'background-color: var(--yg-warn-bg); color: var(--yg-warn);'
                                                : 'background-color: var(--yg-err-bg); color: var(--yg-err);')"
                                        x-text="lastApi.status === 0 ? 'ERR' : lastApi.status"
                                    ></span>
                                    <span class="yg-mono text-xs text-[var(--yg-muted)]" x-text="lastApi.duration + 'ms'"></span>
                                </div>
                            </div>

                            <pre
                                x-show="showRawPayload"
                                x-cloak
                                class="yg-well yg-mono max-h-60 overflow-auto p-3 text-xs leading-relaxed"
                                x-text="JSON.stringify(lastApi.payload, null, 2)"
                            ></pre>
                        </div>
                    </template>
                </section>
            </aside>

            <!-- Main Stage: Blog CRUD Workspace -->
            <section
                aria-label="Ruang kerja manajemen blog"
                class="space-y-6 lg:col-span-8"
                :class="mobileTab === 'feed' ? 'block' : 'hidden lg:block'"
            >
                <!-- Workspace Header -->
                <div class="yg-plate p-5 sm:p-7">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h1 class="yg-display text-2xl font-bold leading-tight sm:text-3xl">
                                Ruang Kerja Blog API
                            </h1>
                            <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-[var(--yg-muted)] sm:text-base">
                                Kelola entri blog melalui endpoint Laravel Sanctum. Uji hak akses token, kepemilikan resource, dan validasi input secara langsung.
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2.5">
                            <button
                                type="button"
                                @click="openCreateModal()"
                                class="yg-key yg-key-primary w-full sm:w-auto"
                            >
                                <span>Tulis Blog Baru</span>
                            </button>
                        </div>
                    </div>

                    <!-- Filter & Search Controls -->
                    <div x-show="token" x-cloak class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="yg-well inline-grid grid-cols-2 gap-1 p-1 sm:w-auto">
                            <button
                                type="button"
                                @click="filterMine = false; fetchBlogs();"
                                class="min-h-[40px] rounded-lg px-3.5 text-sm font-medium transition"
                                :class="!filterMine ? 'bg-[var(--yg-surface)] text-[var(--yg-ink)] shadow-sm' : 'text-[var(--yg-muted)]'"
                            >
                                Semua Blog
                            </button>
                            <button
                                type="button"
                                @click="filterMine = true; fetchBlogs();"
                                class="min-h-[40px] rounded-lg px-3.5 text-sm font-medium transition"
                                :class="filterMine ? 'bg-[var(--yg-surface)] text-[var(--yg-ink)] shadow-sm' : 'text-[var(--yg-muted)]'"
                            >
                                Milik Saya
                            </button>
                        </div>

                        <form @submit.prevent="fetchBlogs()" class="flex flex-1 gap-2">
                            <label for="blog-search" class="sr-only">Cari judul atau isi blog</label>
                            <input
                                id="blog-search"
                                type="search"
                                x-model="searchQuery"
                                placeholder="Cari judul atau isi blog..."
                                class="yg-well min-h-[44px] w-full flex-1 px-3.5 py-2 text-sm"
                            >
                            <button type="submit" class="yg-key text-sm">
                                Cari
                            </button>
                        </form>
                    </div>
                </div>

                <!-- State 1: Unauthenticated -->
                <div x-show="!token" class="yg-plate p-6 sm:p-8">
                    <h2 class="yg-display text-xl font-bold">Autentikasi Diperlukan</h2>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-[var(--yg-muted)]">
                        Seluruh endpoint blog (<span class="yg-mono">/api/blogs</span> dan <span class="yg-mono">/api/blog/{id}</span>) dilindungi middleware <span class="yg-mono">auth:sanctum</span>. Masuk atau buat akun terlebih dahulu untuk melihat dan mengelola data.
                    </p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <button type="button" @click="mobileTab = 'session'; authTab = 'register';" class="yg-key yg-key-primary lg:hidden">
                            Daftar Akun Baru
                        </button>
                        <button type="button" @click="mobileTab = 'session'; authTab = 'login';" class="yg-key lg:hidden">
                            Masuk dengan Akun
                        </button>
                        <a href="/docs/api" target="_blank" rel="noopener noreferrer" class="yg-key">
                            Buka Dokumentasi OpenAPI
                        </a>
                    </div>
                </div>

                <!-- State 2: Loading -->
                <div x-show="token && blogsLoading" x-cloak class="yg-plate p-6 sm:p-8" aria-live="polite">
                    <p class="text-sm font-medium text-[var(--yg-muted)]">Memuat daftar blog dari <span class="yg-mono">/api/blogs</span>...</p>
                    <div class="mt-4 space-y-3" aria-hidden="true">
                        <div class="h-16 rounded-xl bg-[var(--yg-well)]"></div>
                        <div class="h-16 rounded-xl bg-[var(--yg-well)]"></div>
                    </div>
                </div>

                <!-- State 3: Error -->
                <div x-show="token && !blogsLoading && blogsError" x-cloak role="alert" class="yg-plate p-6 sm:p-8">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="yg-mono rounded-md px-2.5 py-1 text-xs font-semibold" style="background-color: var(--yg-err-bg); color: var(--yg-err);" x-text="'HTTP ' + (blogsErrorStatus || 'ERR')"></span>
                        <h2 class="yg-display text-lg font-bold">Gagal Memuat Data Blog</h2>
                    </div>
                    <p class="mt-2 text-sm text-[var(--yg-muted)]" x-text="blogsError"></p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <button type="button" @click="fetchBlogs()" class="yg-key yg-key-primary">
                            Coba Muat Ulang
                        </button>
                        <button type="button" @click="mobileTab = 'session'" class="yg-key lg:hidden">
                            Periksa Sesi Token
                        </button>
                    </div>
                </div>

                <!-- State 4: Empty -->
                <div x-show="token && !blogsLoading && !blogsError && blogs.length === 0" x-cloak class="yg-plate p-6 sm:p-8">
                    <h2 class="yg-display text-lg font-bold" x-text="searchQuery.trim() ? 'Tidak Ada Hasil Pencarian' : 'Belum Ada Catatan Blog'"></h2>
                    <p class="mt-2 max-w-lg text-sm text-[var(--yg-muted)]" x-text="searchQuery.trim()
                        ? 'Tidak ditemukan blog yang cocok dengan kata kunci tersebut. Ubah kata kunci atau tampilkan semua blog.'
                        : 'Database blog belum memiliki entri untuk filter ini. Tambahkan blog pertama Anda melalui endpoint POST /api/blogs.'"></p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <button x-show="searchQuery.trim()" type="button" @click="searchQuery = ''; filterMine = false; fetchBlogs();" class="yg-key">
                            Reset Pencarian
                        </button>
                        <button type="button" @click="openCreateModal()" class="yg-key yg-key-primary">
                            Tulis Blog Pertama
                        </button>
                    </div>
                </div>

                <!-- Populated Blog List -->
                <div x-show="token && !blogsLoading && !blogsError && blogs.length > 0" x-cloak class="space-y-4">
                    <div class="flex items-center justify-between px-1">
                        <p class="text-sm text-[var(--yg-muted)] yg-tabular">
                            Menampilkan <span class="font-semibold text-[var(--yg-ink)]" x-text="blogs.length"></span> entri blog
                        </p>
                        <button type="button" @click="fetchBlogs()" class="text-sm font-medium text-[var(--yg-accent-text)] underline underline-offset-4">
                            Segarkan daftar
                        </button>
                    </div>

                    <template x-for="blog in blogs" :key="blog.id">
                        <article class="yg-plate p-5 sm:p-6">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-[var(--yg-muted)]">
                                        <span class="yg-mono yg-tabular" x-text="'#' + blog.id"></span>
                                        <span aria-hidden="true">/</span>
                                        <span x-text="blog.user?.name || 'Tanpa Penulis'"></span>
                                        <span aria-hidden="true">/</span>
                                        <span x-text="blog.date || 'Baru saja'"></span>
                                        <span
                                            x-show="blog.is_owner"
                                            class="rounded-md px-2 py-0.5 text-[11px] font-semibold"
                                            style="background-color: var(--yg-ok-bg); color: var(--yg-ok);"
                                        >
                                            Milik Anda
                                        </span>
                                    </div>

                                    <h3 class="yg-display mt-2 text-lg font-bold leading-snug sm:text-xl" x-text="blog.title"></h3>
                                    <p class="mt-2 line-clamp-3 max-w-2xl text-sm leading-relaxed text-[var(--yg-muted)]" x-text="blog.content"></p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2 sm:shrink-0 sm:flex-col sm:items-stretch">
                                    <button type="button" @click="inspectBlog(blog)" class="yg-key flex-1 text-sm sm:flex-none">
                                        Detail
                                    </button>
                                    <button type="button" @click="openEditModal(blog)" class="yg-key flex-1 text-sm sm:flex-none">
                                        Ubah
                                    </button>
                                    <button type="button" @click="openDeleteModal(blog)" class="yg-key flex-1 text-sm text-[var(--yg-err)] sm:flex-none">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </article>
                    </template>
                </div>
            </section>
        </div>
    </main>

    <!-- Mobile Bottom Navigation (R-03: dedicated mobile pattern with safe area) -->
    <nav
        aria-label="Navigasi seluler"
        class="fixed inset-x-0 bottom-0 z-30 border-t border-[var(--yg-border)] bg-[var(--yg-surface)] px-2 pt-1.5 lg:hidden"
        style="padding-bottom: max(0.5rem, env(safe-area-inset-bottom));"
    >
        <div class="mx-auto grid max-w-md grid-cols-4 gap-1">
            <button
                type="button"
                @click="mobileTab = 'feed'"
                class="flex min-h-[44px] flex-col items-center justify-center rounded-xl text-xs font-semibold"
                :class="mobileTab === 'feed' ? 'bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]' : 'text-[var(--yg-muted)]'"
            >
                <span>Blog</span>
            </button>
            <button
                type="button"
                @click="openCreateModal()"
                class="flex min-h-[44px] flex-col items-center justify-center rounded-xl text-xs font-semibold text-[var(--yg-ink)]"
            >
                <span>Tulis</span>
            </button>
            <button
                type="button"
                @click="mobileTab = 'session'"
                class="flex min-h-[44px] flex-col items-center justify-center rounded-xl text-xs font-semibold"
                :class="mobileTab === 'session' ? 'bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]' : 'text-[var(--yg-muted)]'"
            >
                <span>Sesi</span>
            </button>
            <button
                type="button"
                @click="mobileTab = 'telemetry'"
                class="flex min-h-[44px] flex-col items-center justify-center rounded-xl text-xs font-semibold"
                :class="mobileTab === 'telemetry' ? 'bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]' : 'text-[var(--yg-muted)]'"
            >
                <span>Log API</span>
            </button>
        </div>
    </nav>

    <!-- Glass Element #2 (R-10): Editor Modal (Create / Edit Blog) -->
    <div
        x-show="editorOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 p-3 sm:items-center sm:p-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="editor-modal-title"
        @click.self="editorOpen = false"
    >
        <div class="yg-glass-sheet max-h-[90dvh] w-full max-w-lg overflow-y-auto p-5 sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 id="editor-modal-title" class="yg-display text-xl font-bold" x-text="editorMode === 'edit' ? 'Ubah Blog' : 'Tulis Blog Baru'"></h2>
                <button type="button" @click="editorOpen = false" class="yg-key text-sm" aria-label="Tutup dialog editor">
                    Tutup
                </button>
            </div>

            <div
                x-show="editorError"
                x-cloak
                role="alert"
                class="mt-4 rounded-xl px-3.5 py-2.5 text-sm font-medium"
                style="background-color: var(--yg-err-bg); color: var(--yg-err);"
                x-text="editorError"
            ></div>

            <form @submit.prevent="submitBlog()" class="mt-4 space-y-4" novalidate>
                <div>
                    <label for="blog-title-input" class="block text-sm font-medium">Judul Blog</label>
                    <input
                        id="blog-title-input"
                        type="text"
                        x-model="blogForm.title"
                        placeholder="Minimal 3 karakter"
                        class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm"
                        required
                    >
                    <p x-show="editorErrors.title" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="editorErrors.title?.[0]"></p>
                </div>

                <div>
                    <label for="blog-content-input" class="block text-sm font-medium">Isi Konten</label>
                    <textarea
                        id="blog-content-input"
                        rows="5"
                        x-model="blogForm.content"
                        placeholder="Tulis isi catatan blog (minimal 5 karakter)..."
                        class="yg-well mt-1.5 w-full px-3.5 py-2.5 text-sm leading-relaxed"
                        required
                    ></textarea>
                    <p x-show="editorErrors.content" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="editorErrors.content?.[0]"></p>
                </div>

                <div class="flex flex-col-reverse gap-2.5 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="editorOpen = false" class="yg-key">
                        Batal
                    </button>
                    <button type="submit" :disabled="editorLoading" class="yg-key yg-key-primary">
                        <span x-text="editorLoading ? 'Menyimpan...' : (editorMode === 'edit' ? 'Simpan Perubahan' : 'Terbitkan Blog')"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Detail Modal -->
    <div
        x-show="detailOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 p-3 sm:items-center sm:p-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="detail-modal-title"
        @click.self="detailOpen = false"
    >
        <div class="yg-glass-sheet max-h-[90dvh] w-full max-w-lg overflow-y-auto p-5 sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 id="detail-modal-title" class="yg-display text-xl font-bold">Detail Blog</h2>
                <button type="button" @click="detailOpen = false" class="yg-key text-sm" aria-label="Tutup dialog detail">
                    Tutup
                </button>
            </div>

            <div x-show="detailLoading" class="mt-5 text-sm text-[var(--yg-muted)]">
                Memuat detail dari server...
            </div>

            <div
                x-show="!detailLoading && detailError"
                x-cloak
                role="alert"
                class="mt-5 rounded-xl px-4 py-3 text-sm font-medium"
                style="background-color: var(--yg-warn-bg); color: var(--yg-warn);"
                x-text="detailError"
            ></div>

            <template x-if="!detailLoading && detailBlog">
                <div class="mt-5 space-y-4">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-[var(--yg-muted)]">
                        <span class="yg-mono yg-tabular" x-text="'ID #' + detailBlog.id"></span>
                        <span aria-hidden="true">/</span>
                        <span x-text="detailBlog.user?.name || 'Pemilik'"></span>
                    </div>
                    <h3 class="yg-display text-xl font-bold leading-snug" x-text="detailBlog.title"></h3>
                    <div class="yg-well whitespace-pre-wrap p-4 text-sm leading-relaxed" x-text="detailBlog.content"></div>
                    <div class="flex flex-wrap justify-end gap-2.5 pt-2">
                        <button type="button" @click="openEditModal(detailBlog)" class="yg-key">
                            Ubah Blog
                        </button>
                        <button type="button" @click="openDeleteModal(detailBlog)" class="yg-key text-[var(--yg-err)]">
                            Hapus Blog
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div
        x-show="deleteOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 p-3 sm:items-center sm:p-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="delete-modal-title"
        @click.self="deleteOpen = false"
    >
        <div class="yg-glass-sheet w-full max-w-md p-5 sm:p-6">
            <h2 id="delete-modal-title" class="yg-display text-xl font-bold">Hapus Blog Ini?</h2>
            <p class="mt-2 text-sm leading-relaxed text-[var(--yg-muted)]">
                Entri <span class="font-semibold text-[var(--yg-ink)]" x-text="deleteTarget?.title"></span> akan dihapus permanen melalui <span class="yg-mono">DELETE /api/blog/<span x-text="deleteTarget?.id"></span></span>.
            </p>

            <div
                x-show="deleteError"
                x-cloak
                role="alert"
                class="mt-4 rounded-xl px-3.5 py-2.5 text-sm font-medium"
                style="background-color: var(--yg-err-bg); color: var(--yg-err);"
                x-text="deleteError"
            ></div>

            <div class="mt-6 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                <button type="button" @click="deleteOpen = false" class="yg-key">
                    Batal
                </button>
                <button type="button" @click="confirmDelete()" :disabled="deleteLoading" class="yg-key yg-key-danger">
                    <span x-text="deleteLoading ? 'Menghapus...' : 'Ya, Hapus Permanen'"></span>
                </button>
            </div>
        </div>
    </div>
</body>
</html>
