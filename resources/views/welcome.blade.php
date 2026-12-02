<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>YUME STICKER | Audio & WebP Sticker Studio API</title>
    <meta name="description" content="Studio pembuatan dan manajemen Stiker WebP dan Audio Sticker WhatsApp berbasis Laravel Sanctum REST API.">
    {{ \Illuminate\Support\Facades\Vite::fonts() }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="yumeSticker()" @keydown.escape.window="closeAllModals()">
    <a href="#main-workspace" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 yg-key yg-key-primary">
        Lompat ke studio stiker
    </a>

    <!-- Glass Element #1 (R-10): Sticky Topbar -->
    <header class="yg-glass-bar sticky top-0 z-30">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
            <a href="#main-workspace" @click="mobileTab = 'studio'" class="flex items-center gap-3 rounded-xl py-1 focus-visible:outline-offset-4">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[var(--yg-accent)] text-[var(--yg-accent-ink)] shadow-sm" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="4" width="16" height="16" rx="4" />
                        <path d="M9 10v4" />
                        <path d="M12 8v8" />
                        <path d="M15 11v2" />
                    </svg>
                </span>
                <span class="flex flex-col">
                    <span class="yg-display text-base font-bold leading-tight tracking-tight sm:text-lg">YUME STICKER</span>
                    <span class="text-xs text-[var(--yg-muted)]">Audio & WebP Sticker Studio</span>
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
                <section
                    class="yg-plate p-5 sm:p-6"
                    :class="mobileTab === 'telemetry' ? 'hidden lg:block' : 'block'"
                >
                    <template x-if="!token">
                        <div>
                            <h2 class="yg-display text-xl font-bold">Sesi Autentikasi</h2>
                            <p class="mt-1 text-sm text-[var(--yg-muted)]">
                                Masuk dengan Google, Email &amp; Password Firebase, atau kode OTP 6 digit untuk menerbitkan Bearer token Sanctum.
                            </p>

                            <!-- Google Sign-In (Firebase) -->
                            <button
                                type="button"
                                @click="loginWithGoogle()"
                                :disabled="authLoading || !firebaseReady"
                                class="yg-key mt-4 w-full text-sm font-semibold"
                            >
                                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                                    <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.47a5.54 5.54 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87Z"/>
                                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.9l-3.88-3c-1.07.72-2.45 1.15-4.05 1.15-3.12 0-5.76-2.1-6.7-4.93H1.3v3.09A12 12 0 0 0 12 24Z"/>
                                    <path fill="#FBBC05" d="M5.3 14.32a7.2 7.2 0 0 1 0-4.64V6.59H1.3a12 12 0 0 0 0 10.82l4-3.09Z"/>
                                    <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.3 6.59l4 3.09c.94-2.83 3.58-4.93 6.7-4.93Z"/>
                                </svg>
                                <span>Lanjutkan dengan Google</span>
                            </button>

                            <div class="yg-well mt-4 grid grid-cols-3 gap-1 p-1.5" role="tablist" aria-label="Metode autentikasi">
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="authTab === 'login'"
                                    @click="authTab = 'login'; authError = ''; authErrors = {}; authSuccess = '';"
                                    class="min-h-[44px] rounded-lg px-2 text-xs font-semibold transition sm:text-sm"
                                    :class="authTab === 'login' ? 'bg-[var(--yg-surface)] text-[var(--yg-ink)] shadow-sm' : 'text-[var(--yg-muted)]'"
                                >
                                    Email
                                </button>
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="authTab === 'otp'"
                                    @click="authTab = 'otp'; authError = ''; authErrors = {}; authSuccess = '';"
                                    class="min-h-[44px] rounded-lg px-2 text-xs font-semibold transition sm:text-sm"
                                    :class="authTab === 'otp' ? 'bg-[var(--yg-surface)] text-[var(--yg-ink)] shadow-sm' : 'text-[var(--yg-muted)]'"
                                >
                                    OTP
                                </button>
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="authTab === 'register'"
                                    @click="authTab = 'register'; authError = ''; authErrors = {}; authSuccess = '';"
                                    class="min-h-[44px] rounded-lg px-2 text-xs font-semibold transition sm:text-sm"
                                    :class="authTab === 'register' ? 'bg-[var(--yg-surface)] text-[var(--yg-ink)] shadow-sm' : 'text-[var(--yg-muted)]'"
                                >
                                    Daftar
                                </button>
                            </div>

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

                            <!-- Shared Token Ability Mode Picker -->
                            <fieldset class="mt-4">
                                <legend class="text-xs font-semibold text-[var(--yg-muted)]">Mode Ability Token Sanctum</legend>
                                <div class="mt-1.5 grid grid-cols-2 gap-2">
                                    <template x-for="opt in modeOptions" :key="opt.value">
                                        <label
                                            class="flex min-h-[44px] cursor-pointer flex-col justify-center rounded-xl border px-3 py-1.5 text-left transition"
                                            :class="loginForm.mode === opt.value
                                                ? 'border-[var(--yg-accent)] bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]'
                                                : 'border-[var(--yg-border)] bg-[var(--yg-well)] text-[var(--yg-ink)]'"
                                        >
                                            <input type="radio" name="login_mode" :value="opt.value" x-model="loginForm.mode" class="sr-only">
                                            <span class="text-xs font-semibold sm:text-sm" x-text="opt.label"></span>
                                            <span
                                                class="yg-mono text-[11px]"
                                                :class="loginForm.mode === opt.value ? 'opacity-90' : 'text-[var(--yg-muted)]'"
                                                x-text="opt.abilities.length + ' ability'"
                                            ></span>
                                        </label>
                                    </template>
                                </div>
                            </fieldset>

                            <!-- Tab 1: Email & Password (Firebase + API fallback) -->
                            <form x-show="authTab === 'login'" @submit.prevent="submitLogin()" class="mt-4 space-y-3.5" novalidate>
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

                                <button type="submit" :disabled="authLoading" class="yg-key yg-key-primary w-full">
                                    <span x-text="authLoading ? 'Memverifikasi...' : 'Masuk dengan Email'"></span>
                                </button>
                            </form>

                            <!-- Tab 2: OTP (Email OTP 6-digit & Firebase Phone SMS OTP) -->
                            <div x-show="authTab === 'otp'" x-cloak class="mt-4 space-y-4">
                                <div class="yg-well grid grid-cols-2 gap-1 p-1">
                                    <button
                                        type="button"
                                        @click="otpChannel = 'email'; authError = ''; authSuccess = '';"
                                        class="min-h-[38px] rounded-lg px-2 text-xs font-semibold transition"
                                        :class="otpChannel === 'email' ? 'bg-[var(--yg-surface)] text-[var(--yg-ink)] shadow-sm' : 'text-[var(--yg-muted)]'"
                                    >
                                        Email OTP (6 Digit)
                                    </button>
                                    <button
                                        type="button"
                                        @click="otpChannel = 'phone'; authError = ''; authSuccess = '';"
                                        class="min-h-[38px] rounded-lg px-2 text-xs font-semibold transition"
                                        :class="otpChannel === 'phone' ? 'bg-[var(--yg-surface)] text-[var(--yg-ink)] shadow-sm' : 'text-[var(--yg-muted)]'"
                                    >
                                        SMS HP (Firebase)
                                    </button>
                                </div>

                                <!-- Email OTP -->
                                <form x-show="otpChannel === 'email'" @submit.prevent="emailOtpForm.sent ? verifyEmailOtp() : requestEmailOtp()" class="space-y-3.5" novalidate>
                                    <div>
                                        <label for="otp-email" class="block text-sm font-medium">Email</label>
                                        <input
                                            id="otp-email"
                                            type="email"
                                            x-model="emailOtpForm.email"
                                            placeholder="email@example.com"
                                            class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm"
                                            required
                                        >
                                        <p x-show="authErrors.email" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="authErrors.email?.[0]"></p>
                                    </div>

                                    <div x-show="emailOtpForm.sent" x-cloak class="space-y-3">
                                        <div>
                                            <label for="otp-code" class="block text-sm font-medium">Kode OTP 6 Digit</label>
                                            <input
                                                id="otp-code"
                                                type="text"
                                                inputmode="numeric"
                                                maxlength="6"
                                                x-model="emailOtpForm.code"
                                                placeholder="123456"
                                                class="yg-well yg-mono mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm tracking-widest"
                                                required
                                            >
                                            <p x-show="authErrors.code" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="authErrors.code?.[0]"></p>
                                        </div>
                                        <button type="button" @click="requestEmailOtp()" class="text-xs font-medium text-[var(--yg-accent-text)] underline underline-offset-2">
                                            Kirim ulang kode OTP
                                        </button>
                                    </div>

                                    <button type="submit" :disabled="authLoading" class="yg-key yg-key-primary w-full">
                                        <span x-text="authLoading ? 'Memproses...' : (emailOtpForm.sent ? 'Verifikasi OTP & Masuk' : 'Kirim Kode OTP ke Email')"></span>
                                    </button>
                                </form>

                                <!-- Firebase Phone SMS OTP -->
                                <form x-show="otpChannel === 'phone'" x-cloak @submit.prevent="phoneOtpForm.sent ? verifyPhoneOtp() : requestPhoneOtp()" class="space-y-3.5" novalidate>
                                    <div>
                                        <label for="otp-phone" class="block text-sm font-medium">Nomor HP (Format +62)</label>
                                        <input
                                            id="otp-phone"
                                            type="tel"
                                            x-model="phoneOtpForm.phone"
                                            placeholder="+6281234567890"
                                            class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm"
                                            required
                                        >
                                    </div>

                                    <div x-show="phoneOtpForm.sent" x-cloak>
                                        <label for="otp-sms-code" class="block text-sm font-medium">Kode OTP SMS (6 Digit)</label>
                                        <input
                                            id="otp-sms-code"
                                            type="text"
                                            inputmode="numeric"
                                            maxlength="6"
                                            x-model="phoneOtpForm.code"
                                            placeholder="123456"
                                            class="yg-well yg-mono mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm tracking-widest"
                                            required
                                        >
                                    </div>

                                    <div id="firebase-recaptcha-container"></div>

                                    <button type="submit" :disabled="authLoading || !firebaseReady" class="yg-key yg-key-primary w-full">
                                        <span x-text="authLoading ? 'Memproses...' : (phoneOtpForm.sent ? 'Verifikasi SMS & Masuk' : 'Kirim OTP SMS Firebase')"></span>
                                    </button>
                                </form>
                            </div>

                            <!-- Tab 3: Register (Firebase Email/Password + API sync) -->
                            <form x-show="authTab === 'register'" x-cloak @submit.prevent="submitRegister()" class="mt-4 space-y-3.5" novalidate>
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

                <!-- Live API Response Inspector -->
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
                            Belum ada permintaan dikirim. Setiap aksi unggah, baca, ubah, hapus, atau kirim WA akan mencatat status HTTP dan latensinya di sini.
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
                                            : (lastApi.status === 401 || lastApi.status === 403 || lastApi.status === 503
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

            <!-- Main Stage: Sticker & Audio Sticker Studio -->
            <section
                aria-label="Studio Stiker YUME STICKER"
                class="space-y-6 lg:col-span-8"
                :class="mobileTab === 'studio' ? 'block' : 'hidden lg:block'"
            >
                <div class="yg-plate p-5 sm:p-7">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h1 class="yg-display text-2xl font-bold leading-tight sm:text-3xl">
                                Studio Stiker & Audio Pack
                            </h1>
                            <p class="mt-1.5 max-w-2xl text-sm leading-relaxed text-[var(--yg-muted)] sm:text-base">
                                Ubah PNG, JPG, GIF, dan klip suara hingga 5 detik menjadi stiker WebP 512x512 siap pakai, lengkap dengan manajemen pack melalui REST API Sanctum.
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2.5">
                            <button
                                type="button"
                                @click="openCreateModal()"
                                class="yg-key yg-key-primary w-full sm:w-auto"
                            >
                                <span>Buat Stiker Baru</span>
                            </button>
                        </div>
                    </div>

                    <!-- Filter & Search Controls -->
                    <div x-show="token" x-cloak class="mt-6 space-y-3">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                            <div class="yg-well inline-grid grid-cols-2 gap-1 p-1 sm:w-auto">
                                <button
                                    type="button"
                                    @click="filterMine = false; fetchStickers();"
                                    class="min-h-[40px] rounded-lg px-3.5 text-sm font-medium transition"
                                    :class="!filterMine ? 'bg-[var(--yg-surface)] text-[var(--yg-ink)] shadow-sm' : 'text-[var(--yg-muted)]'"
                                >
                                    Galeri Publik
                                </button>
                                <button
                                    type="button"
                                    @click="filterMine = true; fetchStickers();"
                                    class="min-h-[40px] rounded-lg px-3.5 text-sm font-medium transition"
                                    :class="filterMine ? 'bg-[var(--yg-surface)] text-[var(--yg-ink)] shadow-sm' : 'text-[var(--yg-muted)]'"
                                >
                                    Milik Saya
                                </button>
                            </div>

                            <form @submit.prevent="fetchStickers()" class="flex flex-1 gap-2">
                                <label for="sticker-search" class="sr-only">Cari judul stiker, nama pack, atau pembuat</label>
                                <input
                                    id="sticker-search"
                                    type="search"
                                    x-model="searchQuery"
                                    placeholder="Cari stiker, pack, atau pembuat..."
                                    class="yg-well min-h-[44px] w-full flex-1 px-3.5 py-2 text-sm"
                                >
                                <button type="submit" class="yg-key text-sm">
                                    Cari
                                </button>
                            </form>
                        </div>

                        <!-- Type Filter Pills -->
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="filterType = ''; fetchStickers();"
                                class="min-h-[36px] rounded-lg border px-3 text-xs font-semibold transition"
                                :class="filterType === '' ? 'border-[var(--yg-accent)] bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]' : 'border-[var(--yg-border)] bg-[var(--yg-well)] text-[var(--yg-muted)]'"
                            >
                                Semua Tipe
                            </button>
                            <button
                                type="button"
                                @click="filterType = 'static'; fetchStickers();"
                                class="min-h-[36px] rounded-lg border px-3 text-xs font-semibold transition"
                                :class="filterType === 'static' ? 'border-[var(--yg-accent)] bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]' : 'border-[var(--yg-border)] bg-[var(--yg-well)] text-[var(--yg-muted)]'"
                            >
                                Statis
                            </button>
                            <button
                                type="button"
                                @click="filterType = 'animated'; fetchStickers();"
                                class="min-h-[36px] rounded-lg border px-3 text-xs font-semibold transition"
                                :class="filterType === 'animated' ? 'border-[var(--yg-accent)] bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]' : 'border-[var(--yg-border)] bg-[var(--yg-well)] text-[var(--yg-muted)]'"
                            >
                                Animasi
                            </button>
                            <button
                                type="button"
                                @click="filterType = 'audio'; fetchStickers();"
                                class="min-h-[36px] rounded-lg border px-3 text-xs font-semibold transition"
                                :class="filterType === 'audio' ? 'border-[var(--yg-accent)] bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]' : 'border-[var(--yg-border)] bg-[var(--yg-well)] text-[var(--yg-muted)]'"
                            >
                                Audio Sticker
                            </button>
                        </div>
                    </div>
                </div>

                <!-- State 1: Unauthenticated -->
                <div x-show="!token" class="yg-plate p-6 sm:p-8">
                    <h2 class="yg-display text-xl font-bold">Autentikasi Diperlukan</h2>
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-[var(--yg-muted)]">
                        Seluruh endpoint studio (<span class="yg-mono">/api/stickers</span>) dilindungi middleware <span class="yg-mono">auth:sanctum</span>. Masuk atau buat akun terlebih dahulu untuk mengunggah, mengonversi, dan mengelola stiker Anda.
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
                <div x-show="token && stickersLoading" x-cloak class="yg-plate p-6 sm:p-8" aria-live="polite">
                    <p class="text-sm font-medium text-[var(--yg-muted)]">Memuat galeri stiker dari <span class="yg-mono">/api/stickers</span>...</p>
                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2" aria-hidden="true">
                        <div class="h-48 rounded-xl bg-[var(--yg-well)]"></div>
                        <div class="h-48 rounded-xl bg-[var(--yg-well)]"></div>
                    </div>
                </div>

                <!-- State 3: Error -->
                <div x-show="token && !stickersLoading && stickersError" x-cloak role="alert" class="yg-plate p-6 sm:p-8">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="yg-mono rounded-md px-2.5 py-1 text-xs font-semibold" style="background-color: var(--yg-err-bg); color: var(--yg-err);" x-text="'HTTP ' + (stickersErrorStatus || 'ERR')"></span>
                        <h2 class="yg-display text-lg font-bold">Gagal Memuat Galeri Stiker</h2>
                    </div>
                    <p class="mt-2 text-sm text-[var(--yg-muted)]" x-text="stickersError"></p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <button type="button" @click="fetchStickers()" class="yg-key yg-key-primary">
                            Coba Muat Ulang
                        </button>
                        <button type="button" @click="mobileTab = 'session'" class="yg-key lg:hidden">
                            Periksa Sesi Token
                        </button>
                    </div>
                </div>

                <!-- State 4: Empty -->
                <div x-show="token && !stickersLoading && !stickersError && stickers.length === 0" x-cloak class="yg-plate p-6 sm:p-8">
                    <h2 class="yg-display text-lg font-bold" x-text="searchQuery.trim() || filterType ? 'Tidak Ada Stiker yang Cocok' : 'Belum Ada Stiker'"></h2>
                    <p class="mt-2 max-w-lg text-sm text-[var(--yg-muted)]" x-text="searchQuery.trim() || filterType
                        ? 'Tidak ditemukan stiker sesuai filter atau kata kunci tersebut. Reset filter untuk menampilkan semua stiker.'
                        : 'Galeri masih kosong. Unggah gambar PNG, GIF, atau kombinasikan dengan audio hingga 5 detik untuk membuat stiker pertama Anda.'"></p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <button x-show="searchQuery.trim() || filterType" type="button" @click="searchQuery = ''; filterType = ''; filterMine = false; fetchStickers();" class="yg-key">
                            Reset Filter
                        </button>
                        <button type="button" @click="openCreateModal()" class="yg-key yg-key-primary">
                            Buat Stiker Pertama
                        </button>
                    </div>
                </div>

                <!-- Populated Sticker Gallery -->
                <div x-show="token && !stickersLoading && !stickersError && stickers.length > 0" x-cloak class="space-y-4">
                    <div class="flex items-center justify-between px-1">
                        <p class="text-sm text-[var(--yg-muted)] yg-tabular">
                            Menampilkan <span class="font-semibold text-[var(--yg-ink)]" x-text="stickers.length"></span> stiker
                        </p>
                        <button type="button" @click="fetchStickers()" class="text-sm font-medium text-[var(--yg-accent-text)] underline underline-offset-4">
                            Segarkan galeri
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <template x-for="sticker in stickers" :key="sticker.id">
                            <article class="yg-plate flex flex-col justify-between p-4 sm:p-5">
                                <div>
                                    <!-- Recessed Tactile Preview Frame -->
                                    <div class="yg-well relative flex aspect-square items-center justify-center overflow-hidden p-4">
                                        <img
                                            :src="sticker.image_url"
                                            :alt="sticker.title"
                                            loading="lazy"
                                            class="max-h-full max-w-full object-contain"
                                        >
                                        <span
                                            class="yg-mono absolute left-2.5 top-2.5 rounded-md px-2 py-0.5 text-[11px] font-semibold"
                                            :style="sticker.sticker_type === 'audio'
                                                ? 'background-color: var(--yg-accent); color: var(--yg-accent-ink);'
                                                : 'background-color: var(--yg-surface); color: var(--yg-ink); border: 1px solid var(--yg-border);'"
                                            x-text="typeLabel(sticker.sticker_type)"
                                        ></span>
                                    </div>

                                    <div class="mt-3.5">
                                        <div class="flex flex-wrap items-center gap-2 text-xs text-[var(--yg-muted)]">
                                            <span class="yg-mono yg-tabular" x-text="'#' + sticker.id"></span>
                                            <span aria-hidden="true">/</span>
                                            <span x-text="sticker.pack_name"></span>
                                            <span
                                                x-show="sticker.is_owner"
                                                class="rounded-md px-2 py-0.5 text-[11px] font-semibold"
                                                style="background-color: var(--yg-ok-bg); color: var(--yg-ok);"
                                            >
                                                Milik Anda
                                            </span>
                                        </div>

                                        <h3 class="yg-display mt-1.5 text-lg font-bold leading-snug" x-text="sticker.title"></h3>
                                        <p class="mt-0.5 text-xs text-[var(--yg-muted)]">
                                            Oleh <span class="font-medium text-[var(--yg-ink)]" x-text="sticker.author_name"></span>
                                            <span x-show="sticker.audio_duration_ms" class="yg-mono ml-1.5 yg-tabular" x-text="'(' + (sticker.audio_duration_ms / 1000).toFixed(1) + 's)'"></span>
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-4 flex flex-wrap gap-2">
                                    <button
                                        x-show="sticker.audio_url"
                                        type="button"
                                        @click="toggleCardAudio(sticker)"
                                        class="yg-key yg-key-primary flex-1 text-xs"
                                    >
                                        <span x-text="playingAudioId === sticker.id ? 'Hentikan Audio' : 'Putar Audio'"></span>
                                    </button>
                                    <a
                                        :href="sticker.image_url"
                                        :download="(sticker.title || 'sticker') + '.webp'"
                                        class="yg-key flex-1 text-xs"
                                    >
                                        Unduh WebP
                                    </a>
                                    <button type="button" @click="inspectSticker(sticker)" class="yg-key flex-1 text-xs">
                                        Detail
                                    </button>
                                    <button type="button" @click="openEditModal(sticker)" class="yg-key flex-1 text-xs">
                                        Ubah
                                    </button>
                                    <button type="button" @click="openDeleteModal(sticker)" class="yg-key flex-1 text-xs text-[var(--yg-err)]">
                                        Hapus
                                    </button>
                                </div>
                            </article>
                        </template>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Mobile Bottom Navigation (R-03) -->
    <nav
        aria-label="Navigasi seluler"
        class="fixed inset-x-0 bottom-0 z-30 border-t border-[var(--yg-border)] bg-[var(--yg-surface)] px-2 pt-1.5 lg:hidden"
        style="padding-bottom: max(0.5rem, env(safe-area-inset-bottom));"
    >
        <div class="mx-auto grid max-w-md grid-cols-4 gap-1">
            <button
                type="button"
                @click="mobileTab = 'studio'"
                class="flex min-h-[44px] flex-col items-center justify-center rounded-xl text-xs font-semibold"
                :class="mobileTab === 'studio' ? 'bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]' : 'text-[var(--yg-muted)]'"
            >
                <span>Studio</span>
            </button>
            <button
                type="button"
                @click="openCreateModal()"
                class="flex min-h-[44px] flex-col items-center justify-center rounded-xl text-xs font-semibold text-[var(--yg-ink)]"
            >
                <span>Buat</span>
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

    <!-- Glass Element #2 (R-10): Create Sticker Modal -->
    <div
        x-show="createOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 p-3 sm:items-center sm:p-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="create-modal-title"
        @click.self="createOpen = false"
    >
        <div class="yg-glass-sheet max-h-[90dvh] w-full max-w-lg overflow-y-auto p-5 sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 id="create-modal-title" class="yg-display text-xl font-bold">Buat Stiker Baru</h2>
                <button type="button" @click="createOpen = false" class="yg-key text-sm" aria-label="Tutup dialog buat stiker">
                    Tutup
                </button>
            </div>

            <div
                x-show="createError"
                x-cloak
                role="alert"
                class="mt-4 rounded-xl px-3.5 py-2.5 text-sm font-medium"
                style="background-color: var(--yg-err-bg); color: var(--yg-err);"
                x-text="createError"
            ></div>

            <form @submit.prevent="submitCreate()" class="mt-4 space-y-4" novalidate>
                <div>
                    <label for="st-image" class="block text-sm font-medium">Gambar / GIF Stiker (PNG, JPG, WebP, GIF, maks 5 MB)</label>
                    <input
                        id="st-image"
                        type="file"
                        accept=".png,.jpg,.jpeg,.webp,.gif"
                        @change="onImageSelected($event)"
                        class="yg-well mt-1.5 w-full min-h-[44px] px-3 py-2 text-sm"
                        required
                    >
                    <p x-show="createErrors.image" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="createErrors.image?.[0]"></p>
                    <div x-show="imagePreviewUrl" x-cloak class="yg-well mt-2 flex h-32 items-center justify-center p-2">
                        <img :src="imagePreviewUrl" alt="Pratinjau gambar stiker" class="max-h-full max-w-full object-contain">
                    </div>
                </div>

                <div>
                    <label for="st-audio" class="block text-sm font-medium">Audio Opsional untuk Audio Sticker (MP3, OGG, WAV, M4A, maks 5 detik)</label>
                    <input
                        id="st-audio"
                        type="file"
                        accept=".mp3,.ogg,.wav,.m4a,.webm"
                        @change="onAudioSelected($event)"
                        class="yg-well mt-1.5 w-full min-h-[44px] px-3 py-2 text-sm"
                    >
                    <p x-show="createErrors.audio" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="createErrors.audio?.[0]"></p>
                    <audio x-show="audioPreviewUrl" x-cloak :src="audioPreviewUrl" controls class="mt-2 w-full"></audio>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="st-title" class="block text-sm font-medium">Judul Stiker</label>
                        <input
                            id="st-title"
                            type="text"
                            x-model="createForm.title"
                            placeholder="Contoh: Kucing Kaget"
                            class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2 text-sm"
                            required
                        >
                        <p x-show="createErrors.title" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="createErrors.title?.[0]"></p>
                    </div>

                    <div>
                        <label for="st-pack" class="block text-sm font-medium">Nama Pack</label>
                        <input
                            id="st-pack"
                            type="text"
                            x-model="createForm.pack_name"
                            placeholder="Yume Pack"
                            class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2 text-sm"
                            required
                        >
                        <p x-show="createErrors.pack_name" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="createErrors.pack_name?.[0]"></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="st-author" class="block text-sm font-medium">Nama Pembuat</label>
                        <input
                            id="st-author"
                            type="text"
                            x-model="createForm.author_name"
                            placeholder="Nama pembuat pack"
                            class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2 text-sm"
                            required
                        >
                        <p x-show="createErrors.author_name" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="createErrors.author_name?.[0]"></p>
                    </div>

                    <div>
                        <label for="st-emojis" class="block text-sm font-medium">Tag / Kata Kunci (Opsional)</label>
                        <input
                            id="st-emojis"
                            type="text"
                            x-model="createForm.emojis"
                            placeholder="lucu, reaksi"
                            class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2 text-sm"
                        >
                    </div>
                </div>

                <label class="flex min-h-[44px] cursor-pointer items-center gap-2.5 text-sm">
                    <input type="checkbox" x-model="createForm.is_public" class="h-4 w-4 rounded">
                    <span>Tampilkan di Galeri Publik (jika tidak dicentang, stiker bersifat privat)</span>
                </label>

                <div class="flex flex-col-reverse gap-2.5 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="createOpen = false" class="yg-key">
                        Batal
                    </button>
                    <button type="submit" :disabled="createLoading" class="yg-key yg-key-primary">
                        <span x-text="createLoading ? 'Mengonversi WebP...' : 'Simpan & Konversi Stiker'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Metadata Modal -->
    <div
        x-show="editOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 p-3 sm:items-center sm:p-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="edit-modal-title"
        @click.self="editOpen = false"
    >
        <div class="yg-glass-sheet max-h-[90dvh] w-full max-w-lg overflow-y-auto p-5 sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 id="edit-modal-title" class="yg-display text-xl font-bold">Ubah Metadata Stiker</h2>
                <button type="button" @click="editOpen = false" class="yg-key text-sm" aria-label="Tutup dialog ubah stiker">
                    Tutup
                </button>
            </div>

            <div
                x-show="editError"
                x-cloak
                role="alert"
                class="mt-4 rounded-xl px-3.5 py-2.5 text-sm font-medium"
                style="background-color: var(--yg-err-bg); color: var(--yg-err);"
                x-text="editError"
            ></div>

            <form @submit.prevent="submitEdit()" class="mt-4 space-y-4" novalidate>
                <div>
                    <label for="ed-title" class="block text-sm font-medium">Judul Stiker</label>
                    <input id="ed-title" type="text" x-model="editForm.title" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2 text-sm" required>
                    <p x-show="editErrors.title" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="editErrors.title?.[0]"></p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="ed-pack" class="block text-sm font-medium">Nama Pack</label>
                        <input id="ed-pack" type="text" x-model="editForm.pack_name" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2 text-sm" required>
                        <p x-show="editErrors.pack_name" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="editErrors.pack_name?.[0]"></p>
                    </div>
                    <div>
                        <label for="ed-author" class="block text-sm font-medium">Nama Pembuat</label>
                        <input id="ed-author" type="text" x-model="editForm.author_name" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2 text-sm" required>
                        <p x-show="editErrors.author_name" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="editErrors.author_name?.[0]"></p>
                    </div>
                </div>

                <div>
                    <label for="ed-emojis" class="block text-sm font-medium">Tag / Kata Kunci</label>
                    <input id="ed-emojis" type="text" x-model="editForm.emojis" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2 text-sm">
                </div>

                <label class="flex min-h-[44px] cursor-pointer items-center gap-2.5 text-sm">
                    <input type="checkbox" x-model="editForm.is_public" class="h-4 w-4 rounded">
                    <span>Publik (dapat dilihat pengguna lain)</span>
                </label>

                <div class="flex flex-col-reverse gap-2.5 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="editOpen = false" class="yg-key">
                        Batal
                    </button>
                    <button type="submit" :disabled="editLoading" class="yg-key yg-key-primary">
                        <span x-text="editLoading ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Detail & Send WhatsApp Modal -->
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
                <h2 id="detail-modal-title" class="yg-display text-xl font-bold">Detail & Kirim Stiker</h2>
                <button type="button" @click="detailOpen = false" class="yg-key text-sm" aria-label="Tutup dialog detail">
                    Tutup
                </button>
            </div>

            <div x-show="detailLoading" class="mt-5 text-sm text-[var(--yg-muted)]">
                Memuat detail stiker dari server...
            </div>

            <div
                x-show="!detailLoading && detailError"
                x-cloak
                role="alert"
                class="mt-5 rounded-xl px-4 py-3 text-sm font-medium"
                style="background-color: var(--yg-warn-bg); color: var(--yg-warn);"
                x-text="detailError"
            ></div>

            <template x-if="!detailLoading && detailSticker">
                <div class="mt-5 space-y-4">
                    <div class="yg-well flex h-48 items-center justify-center p-4">
                        <img :src="detailSticker.image_url" :alt="detailSticker.title" class="max-h-full max-w-full object-contain">
                    </div>

                    <div>
                        <h3 class="yg-display text-xl font-bold" x-text="detailSticker.title"></h3>
                        <p class="mt-1 text-xs text-[var(--yg-muted)] yg-tabular">
                            Pack: <span class="font-semibold text-[var(--yg-ink)]" x-text="detailSticker.pack_name"></span>
                            | Pembuat: <span class="font-semibold text-[var(--yg-ink)]" x-text="detailSticker.author_name"></span>
                            | Ukuran: <span class="yg-mono" x-text="formatBytes(detailSticker.file_size)"></span>
                        </p>
                    </div>

                    <audio x-show="detailSticker.audio_url" :src="detailSticker.audio_url" controls class="w-full"></audio>

                    <!-- Optional WhatsApp Worker Sender -->
                    <form @submit.prevent="sendToWhatsApp()" class="yg-well space-y-3 p-3.5">
                        <label for="wa-phone" class="block text-xs font-semibold text-[var(--yg-muted)]">
                            Kirim ke WhatsApp (Worker ourin-baileys)
                        </label>
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <input
                                id="wa-phone"
                                type="tel"
                                x-model="waPhone"
                                placeholder="081234567890"
                                class="min-h-[44px] flex-1 rounded-xl border border-[var(--yg-border)] bg-[var(--yg-surface)] px-3 text-sm"
                                required
                            >
                            <button type="submit" :disabled="waLoading" class="yg-key yg-key-primary text-sm">
                                <span x-text="waLoading ? 'Mengirim...' : 'Kirim WA'"></span>
                            </button>
                        </div>
                        <p
                            x-show="waMessage"
                            x-cloak
                            class="text-xs font-medium"
                            :style="waTone === 'ok' ? 'color: var(--yg-ok);' : (waTone === 'warn' ? 'color: var(--yg-warn);' : 'color: var(--yg-err);')"
                            x-text="waMessage"
                        ></p>
                    </form>

                    <div class="flex flex-wrap justify-end gap-2 pt-1">
                        <a :href="detailSticker.image_url" :download="(detailSticker.title || 'sticker') + '.webp'" class="yg-key text-sm">
                            Unduh WebP
                        </a>
                        <button type="button" @click="openEditModal(detailSticker)" class="yg-key text-sm">
                            Ubah
                        </button>
                        <button type="button" @click="openDeleteModal(detailSticker)" class="yg-key text-sm text-[var(--yg-err)]">
                            Hapus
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
            <h2 id="delete-modal-title" class="yg-display text-xl font-bold">Hapus Stiker Ini?</h2>
            <p class="mt-2 text-sm leading-relaxed text-[var(--yg-muted)]">
                Stiker <span class="font-semibold text-[var(--yg-ink)]" x-text="deleteTarget?.title"></span> beserta file gambar/audionya akan dihapus permanen melalui <span class="yg-mono">DELETE /api/stickers/<span x-text="deleteTarget?.id"></span></span>.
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
