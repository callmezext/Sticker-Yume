<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>YUME STICKER | Studio Stiker &amp; Audio API</title>
    <meta name="description" content="Ubah gambar PNG, JPG, GIF, dan klip suara hingga 5 detik menjadi stiker WebP 512x512 siap pakai melalui REST API Sanctum.">
    {{ \Illuminate\Support\Facades\Vite::fonts() }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="yumeSticker()" @keydown.escape.window="closeAllModals()">
    <a href="#main-workspace" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 yg-key yg-key-primary">
        Lompat ke konten utama
    </a>

    <!-- Glass Element #1 (R-10): Centered Compact Topbar -->
    <header class="yg-glass-bar sticky top-0 z-30">
        <div class="mx-auto flex w-full max-w-3xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <a href="#main-workspace" @click.prevent="activeTab = 'studio'" class="flex items-center gap-2.5 rounded-xl py-0.5 focus-visible:outline-offset-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[var(--yg-accent)] text-[var(--yg-accent-ink)] shadow-sm" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="4" width="16" height="16" rx="4" />
                        <path d="M9 15V9l6-1.5V14" />
                        <circle cx="8" cy="15" r="1.5" />
                        <circle cx="14" cy="14" r="1.5" />
                    </svg>
                </span>
                <span class="yg-display text-base font-bold tracking-tight sm:text-lg">YUME STICKER</span>
            </a>

            <!-- Desktop & Tablet Inline Tabs -->
            <nav aria-label="Navigasi utama" class="hidden items-center gap-1.5 sm:flex">
                <button
                    type="button"
                    @click="activeTab = 'studio'"
                    class="min-h-[40px] rounded-xl px-3.5 text-sm font-semibold transition"
                    :class="activeTab === 'studio' ? 'bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]' : 'text-[var(--yg-muted)] hover:text-[var(--yg-ink)]'"
                >
                    Studio
                </button>
                <button
                    type="button"
                    @click="activeTab = 'gallery'"
                    class="min-h-[40px] rounded-xl px-3.5 text-sm font-semibold transition"
                    :class="activeTab === 'gallery' ? 'bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]' : 'text-[var(--yg-muted)] hover:text-[var(--yg-ink)]'"
                >
                    Galeri
                </button>
                <button
                    type="button"
                    @click="activeTab = 'account'"
                    class="min-h-[40px] rounded-xl px-3.5 text-sm font-semibold transition"
                    :class="activeTab === 'account' ? 'bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]' : 'text-[var(--yg-muted)] hover:text-[var(--yg-ink)]'"
                    x-text="token ? 'Akun' : 'Masuk'"
                ></button>
            </nav>

            <div class="flex items-center gap-2">
                <a href="/docs/api" target="_blank" rel="noopener noreferrer" class="yg-key hidden text-xs sm:inline-flex">
                    Docs
                </a>
                <button
                    type="button"
                    @click="toggleTheme()"
                    class="yg-key text-xs sm:text-sm"
                    :aria-label="theme === 'dark' ? 'Aktifkan tema terang' : 'Aktifkan tema gelap'"
                >
                    <svg x-show="theme === 'light'" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
                    </svg>
                    <svg x-show="theme === 'dark'" x-cloak width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41" />
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <!-- Live Toast -->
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

    <!-- Centered Single-Column Studio (Inspired by sticker.hisoka.net) -->
    <main id="main-workspace" class="mx-auto w-full max-w-3xl space-y-6 px-4 pb-28 pt-7 sm:px-6 sm:pb-16 sm:pt-10">

        <!-- VIEW 1: STUDIO -->
        <section x-show="activeTab === 'studio'" class="space-y-6">
            <div class="space-y-2">
                <h1 class="yg-display text-3xl font-bold leading-tight sm:text-4xl">
                    Buat stiker suara, siap kirim.
                </h1>
                <p class="max-w-2xl text-sm leading-relaxed text-[var(--yg-muted)] sm:text-base">
                    Unggah gambar PNG, JPG, atau GIF dan klip audio hingga 5 detik. Server mengonversi ke WebP 512x512 dan menyimpannya ke koleksi pack Anda.
                </p>
            </div>

            <!-- Inline Creator Card -->
            <div class="yg-plate p-5 sm:p-6">
                <template x-if="!token">
                    <div class="space-y-4">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <h2 class="yg-display text-lg font-bold">Masuk untuk mulai membuat stiker</h2>
                                <p class="mt-1 text-sm text-[var(--yg-muted)]">
                                    Gunakan Google, Email &amp; Password Firebase, atau kode OTP 6 digit untuk menerbitkan token akses API.
                                </p>
                            </div>
                            <button type="button" @click="activeTab = 'account'" class="yg-key yg-key-primary shrink-0">
                                Masuk / Daftar
                            </button>
                        </div>

                        <div class="grid grid-cols-1 gap-3 pt-2 sm:grid-cols-3">
                            <div class="yg-well p-3.5">
                                <p class="text-xs font-semibold">1. Pilih Media</p>
                                <p class="mt-1 text-xs text-[var(--yg-muted)]">PNG, JPG, WebP, atau GIF animasi, plus audio opsional 5 detik.</p>
                            </div>
                            <div class="yg-well p-3.5">
                                <p class="text-xs font-semibold">2. Konversi Otomatis</p>
                                <p class="mt-1 text-xs text-[var(--yg-muted)]">Diproses ke kanvas 512x512 WebP dan audio Opus OGG.</p>
                            </div>
                            <div class="yg-well p-3.5">
                                <p class="text-xs font-semibold">3. Unduh atau Kirim WA</p>
                                <p class="mt-1 text-xs text-[var(--yg-muted)]">Simpan ke galeri pack, unduh .webp, atau teruskan ke WhatsApp.</p>
                            </div>
                        </div>
                    </div>
                </template>

                <template x-if="token">
                    <form @submit.prevent="submitCreate()" class="space-y-4" novalidate>
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="yg-display text-lg font-bold">Studio Stiker Baru</h2>
                            <span class="yg-mono text-xs text-[var(--yg-muted)]" x-text="user?.email"></span>
                        </div>

                        <div
                            x-show="createError"
                            x-cloak
                            role="alert"
                            class="rounded-xl px-3.5 py-2.5 text-sm font-medium"
                            style="background-color: var(--yg-err-bg); color: var(--yg-err);"
                            x-text="createError"
                        ></div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="st-image" class="block text-sm font-medium">Gambar / GIF (Wajib)</label>
                                <input
                                    id="st-image"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp,image/gif"
                                    @change="onImagePicked($event)"
                                    class="yg-well mt-1.5 w-full min-h-[44px] px-3 py-2 text-xs"
                                    required
                                >
                                <p x-show="createErrors.image" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="createErrors.image?.[0]"></p>
                            </div>

                            <div>
                                <label for="st-audio" class="block text-sm font-medium">Audio &lt;= 5 Detik (Opsional)</label>
                                <input
                                    id="st-audio"
                                    type="file"
                                    accept="audio/mpeg,audio/ogg,audio/wav,audio/mp4,audio/webm"
                                    @change="onAudioPicked($event)"
                                    class="yg-well mt-1.5 w-full min-h-[44px] px-3 py-2 text-xs"
                                >
                                <p x-show="createErrors.audio" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="createErrors.audio?.[0]"></p>
                                <p x-show="createForm.audio_duration_ms" x-cloak class="mt-1 text-xs text-[var(--yg-muted)] yg-tabular">
                                    Durasi: <span x-text="(createForm.audio_duration_ms / 1000).toFixed(1) + ' detik'"></span>
                                </p>
                            </div>
                        </div>

                        <div x-show="imagePreviewUrl" x-cloak class="yg-well flex flex-col gap-3 p-3.5 sm:flex-row sm:items-center">
                            <img :src="imagePreviewUrl" alt="Preview stiker" class="h-20 w-20 shrink-0 rounded-lg object-contain">
                            <div class="min-w-0 flex-1 space-y-2">
                                <p class="text-xs font-medium text-[var(--yg-muted)]">Siap dikonversi ke kanvas WebP 512x512.</p>
                                <audio x-show="audioPreviewUrl" :src="audioPreviewUrl" controls class="h-8 w-full"></audio>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div>
                                <label for="st-title" class="block text-sm font-medium">Judul Stiker</label>
                                <input id="st-title" type="text" x-model="createForm.title" placeholder="Kucing Kaget" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2 text-sm" required>
                                <p x-show="createErrors.title" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="createErrors.title?.[0]"></p>
                            </div>
                            <div>
                                <label for="st-pack" class="block text-sm font-medium">Nama Pack</label>
                                <input id="st-pack" type="text" x-model="createForm.pack_name" placeholder="Yume Pack" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2 text-sm" required>
                                <p x-show="createErrors.pack_name" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="createErrors.pack_name?.[0]"></p>
                            </div>
                            <div>
                                <label for="st-author" class="block text-sm font-medium">Author</label>
                                <input id="st-author" type="text" x-model="createForm.author_name" placeholder="Nama pembuat" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2 text-sm" required>
                                <p x-show="createErrors.author_name" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="createErrors.author_name?.[0]"></p>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center sm:justify-between">
                            <label class="flex cursor-pointer items-center gap-2 text-sm">
                                <input type="checkbox" x-model="createForm.is_public" class="h-4 w-4 accent-[var(--yg-accent)]">
                                <span>Tampilkan di galeri publik</span>
                            </label>
                            <button type="submit" :disabled="createLoading" class="yg-key yg-key-primary w-full sm:w-auto">
                                <span x-text="createLoading ? 'Memproses stiker...' : 'Buat &amp; Simpan Stiker'"></span>
                            </button>
                        </div>
                    </form>
                </template>
            </div>

            <!-- Compact Latest Stickers Preview on Studio -->
            <div x-show="token && stickers.length > 0" x-cloak class="yg-plate p-5 sm:p-6">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="yg-display text-base font-bold">Koleksi Terbaru (<span class="yg-tabular" x-text="stickers.length"></span>)</h2>
                    <button type="button" @click="activeTab = 'gallery'" class="text-sm font-medium text-[var(--yg-accent-text)] underline underline-offset-4">
                        Lihat semua di Galeri
                    </button>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <template x-for="st in stickers.slice(0, 4)" :key="'preview-' + st.id">
                        <button type="button" @click="inspectSticker(st)" class="yg-well flex flex-col items-center gap-2 p-3 text-center transition hover:opacity-90">
                            <img :src="st.image_url" :alt="st.title" class="h-16 w-16 object-contain">
                            <span class="w-full truncate text-xs font-semibold" x-text="st.title"></span>
                        </button>
                    </template>
                </div>
            </div>
        </section>

        <!-- VIEW 2: GALERI -->
        <section x-show="activeTab === 'gallery'" x-cloak class="space-y-5">
            <div class="yg-plate p-5 sm:p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="yg-display text-2xl font-bold">Galeri Stiker</h1>
                        <p class="mt-1 text-sm text-[var(--yg-muted)]">Cari, putar audio, unduh WebP, ubah metadata, atau kirim ke WhatsApp.</p>
                    </div>
                    <button type="button" @click="activeTab = 'studio'" class="yg-key yg-key-primary shrink-0">
                        Buat Stiker Baru
                    </button>
                </div>

                <div x-show="token" class="mt-5 space-y-3">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <div class="yg-well inline-grid grid-cols-2 gap-1 p-1 sm:w-auto">
                            <button
                                type="button"
                                @click="filterMine = false; fetchStickers();"
                                class="min-h-[40px] rounded-lg px-3.5 text-sm font-medium transition"
                                :class="!filterMine ? 'bg-[var(--yg-surface)] text-[var(--yg-ink)] shadow-sm' : 'text-[var(--yg-muted)]'"
                            >
                                Semua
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
                            <label for="sticker-search" class="sr-only">Cari judul, pack, atau pembuat stiker</label>
                            <input
                                id="sticker-search"
                                type="search"
                                x-model="searchQuery"
                                placeholder="Cari judul, pack, atau author..."
                                class="yg-well min-h-[44px] w-full flex-1 px-3.5 py-2 text-sm"
                            >
                            <button type="submit" class="yg-key text-sm">Cari</button>
                        </form>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <template x-for="t in [{v:'', l:'Semua Tipe'}, {v:'static', l:'Static'}, {v:'animated', l:'Animated'}, {v:'audio', l:'Audio Sticker'}]" :key="t.v">
                            <button
                                type="button"
                                @click="filterType = t.v; fetchStickers();"
                                class="min-h-[36px] rounded-lg border px-3 text-xs font-semibold transition"
                                :class="filterType === t.v
                                    ? 'border-[var(--yg-accent)] bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]'
                                    : 'border-[var(--yg-border)] bg-[var(--yg-well)] text-[var(--yg-muted)]'"
                                x-text="t.l"
                            ></button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Unauthenticated -->
            <div x-show="!token" class="yg-plate p-6">
                <h2 class="yg-display text-lg font-bold">Autentikasi Diperlukan</h2>
                <p class="mt-1.5 text-sm text-[var(--yg-muted)]">Masuk terlebih dahulu untuk melihat dan mengelola koleksi stiker.</p>
                <button type="button" @click="activeTab = 'account'" class="yg-key yg-key-primary mt-4">Masuk Sekarang</button>
            </div>

            <!-- Loading -->
            <div x-show="token && stickersLoading" x-cloak class="yg-plate p-6" aria-live="polite">
                <p class="text-sm text-[var(--yg-muted)]">Memuat galeri stiker dari <span class="yg-mono">/api/stickers</span>...</p>
            </div>

            <!-- Error -->
            <div x-show="token && !stickersLoading && stickersError" x-cloak role="alert" class="yg-plate p-6">
                <p class="text-sm font-semibold text-[var(--yg-err)]" x-text="'HTTP ' + (stickersErrorStatus || 'ERR') + ': ' + stickersError"></p>
                <button type="button" @click="fetchStickers()" class="yg-key yg-key-primary mt-4">Coba Muat Ulang</button>
            </div>

            <!-- Empty -->
            <div x-show="token && !stickersLoading && !stickersError && stickers.length === 0" x-cloak class="yg-plate p-6">
                <h2 class="yg-display text-lg font-bold">Belum Ada Stiker</h2>
                <p class="mt-1.5 text-sm text-[var(--yg-muted)]">Belum ada stiker untuk filter ini. Buat stiker pertama Anda di tab Studio.</p>
                <div class="mt-4 flex flex-wrap gap-2.5">
                    <button x-show="searchQuery.trim() || filterType" type="button" @click="searchQuery = ''; filterType = ''; filterMine = false; fetchStickers();" class="yg-key">Reset Filter</button>
                    <button type="button" @click="activeTab = 'studio'" class="yg-key yg-key-primary">Ke Studio</button>
                </div>
            </div>

            <!-- Populated Grid -->
            <div x-show="token && !stickersLoading && !stickersError && stickers.length > 0" x-cloak class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <template x-for="sticker in stickers" :key="sticker.id">
                    <article class="yg-plate flex flex-col justify-between p-4 sm:p-5">
                        <div>
                            <div class="flex items-start gap-3.5">
                                <div class="yg-well flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden p-1.5">
                                    <img :src="sticker.image_url" :alt="sticker.title" class="h-full w-full object-contain" loading="lazy">
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="yg-mono rounded-md px-2 py-0.5 text-[11px] font-semibold uppercase"
                                            :style="sticker.sticker_type === 'audio'
                                                ? 'background-color: var(--yg-ok-bg); color: var(--yg-ok);'
                                                : 'background-color: var(--yg-well); color: var(--yg-muted);'"
                                            x-text="sticker.sticker_type"
                                        ></span>
                                        <span x-show="!sticker.is_public" class="rounded-md px-2 py-0.5 text-[11px] font-semibold" style="background-color: var(--yg-warn-bg); color: var(--yg-warn);">Privat</span>
                                    </div>
                                    <h3 class="yg-display mt-1.5 truncate text-base font-bold" x-text="sticker.title"></h3>
                                    <p class="truncate text-xs text-[var(--yg-muted)]">Pack: <span class="font-medium text-[var(--yg-ink)]" x-text="sticker.pack_name"></span></p>
                                    <p class="mt-0.5 text-xs text-[var(--yg-muted)] yg-tabular"><span x-text="sticker.author_name"></span> / <span x-text="formatBytes(sticker.file_size)"></span></p>
                                </div>
                            </div>

                            <div x-show="sticker.audio_url" class="mt-3">
                                <audio :src="sticker.audio_url" controls preload="none" class="h-9 w-full"></audio>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-[var(--yg-border)] pt-3">
                            <a :href="sticker.image_url" :download="sticker.title + '.webp'" class="yg-key flex-1 text-xs">Unduh</a>
                            <button type="button" @click="inspectSticker(sticker)" class="yg-key flex-1 text-xs">Detail</button>
                            <button type="button" @click="openSendModal(sticker)" class="yg-key flex-1 text-xs">Kirim WA</button>
                            <button type="button" @click="openEditModal(sticker)" class="yg-key flex-1 text-xs">Ubah</button>
                            <button type="button" @click="openDeleteModal(sticker)" class="yg-key flex-1 text-xs text-[var(--yg-err)]">Hapus</button>
                        </div>
                    </article>
                </template>
            </div>
        </section>

        <!-- VIEW 3: AKUN & AUTENTIKASI (Firebase + OTP + Sanctum) -->
        <section x-show="activeTab === 'account'" x-cloak class="yg-plate p-5 sm:p-6">
            <template x-if="!token">
                <div class="space-y-4">
                    <div>
                        <h1 class="yg-display text-2xl font-bold">Masuk ke YUME STICKER</h1>
                        <p class="mt-1 text-sm text-[var(--yg-muted)]">
                            Pilih Google Sign-In, Email &amp; Password Firebase, atau kode OTP 6 digit untuk menerbitkan token akses API.
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="loginWithGoogle()"
                        :disabled="authLoading || !firebaseReady"
                        class="yg-key w-full text-sm font-semibold"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.47a5.54 5.54 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87Z"/>
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.9l-3.88-3c-1.07.72-2.45 1.15-4.05 1.15-3.12 0-5.76-2.1-6.7-4.93H1.3v3.09A12 12 0 0 0 12 24Z"/>
                            <path fill="#FBBC05" d="M5.3 14.32a7.2 7.2 0 0 1 0-4.64V6.59H1.3a12 12 0 0 0 0 10.82l4-3.09Z"/>
                            <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.3 6.59l4 3.09c.94-2.83 3.58-4.93 6.7-4.93Z"/>
                        </svg>
                        <span>Lanjutkan dengan Google</span>
                    </button>

                    <div class="yg-well grid grid-cols-3 gap-1 p-1.5" role="tablist" aria-label="Metode autentikasi">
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

                    <div x-show="authSuccess" x-cloak class="rounded-xl px-3.5 py-2.5 text-sm font-medium" style="background-color: var(--yg-ok-bg); color: var(--yg-ok);" x-text="authSuccess"></div>
                    <div x-show="authError" x-cloak role="alert" class="rounded-xl px-3.5 py-2.5 text-sm font-medium" style="background-color: var(--yg-err-bg); color: var(--yg-err);" x-text="authError"></div>

                    <!-- Mode Ability Token -->
                    <fieldset>
                        <legend class="text-xs font-semibold text-[var(--yg-muted)]">Mode Ability Token Sanctum</legend>
                        <div class="mt-1.5 grid grid-cols-2 gap-2 sm:grid-cols-4">
                            <template x-for="opt in modeOptions" :key="opt.value">
                                <label
                                    class="flex min-h-[44px] cursor-pointer flex-col justify-center rounded-xl border px-3 py-1.5 text-left transition"
                                    :class="loginForm.mode === opt.value
                                        ? 'border-[var(--yg-accent)] bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]'
                                        : 'border-[var(--yg-border)] bg-[var(--yg-well)] text-[var(--yg-ink)]'"
                                >
                                    <input type="radio" name="login_mode" :value="opt.value" x-model="loginForm.mode" class="sr-only">
                                    <span class="text-xs font-semibold" x-text="opt.label"></span>
                                    <span class="yg-mono text-[11px]" :class="loginForm.mode === opt.value ? 'opacity-90' : 'text-[var(--yg-muted)]'" x-text="opt.abilities.length + ' ability'"></span>
                                </label>
                            </template>
                        </div>
                    </fieldset>

                    <!-- Email & Password -->
                    <form x-show="authTab === 'login'" @submit.prevent="submitLogin()" class="space-y-3.5" novalidate>
                        <div>
                            <label for="login-email" class="block text-sm font-medium">Email</label>
                            <input id="login-email" type="email" autocomplete="email" x-model="loginForm.email" placeholder="email@example.com" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm" required>
                            <p x-show="authErrors.email" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="authErrors.email?.[0]"></p>
                        </div>
                        <div>
                            <label for="login-password" class="block text-sm font-medium">Password</label>
                            <input id="login-password" type="password" autocomplete="current-password" x-model="loginForm.password" placeholder="Minimal 8 karakter" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm" required>
                            <p x-show="authErrors.password" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="authErrors.password?.[0]"></p>
                        </div>
                        <button type="submit" :disabled="authLoading" class="yg-key yg-key-primary w-full">
                            <span x-text="authLoading ? 'Memverifikasi...' : 'Masuk dengan Email'"></span>
                        </button>
                    </form>

                    <!-- OTP (Email 6 digit & SMS Firebase) -->
                    <div x-show="authTab === 'otp'" x-cloak class="space-y-4">
                        <div class="yg-well grid grid-cols-2 gap-1 p-1">
                            <button type="button" @click="otpChannel = 'email'; authError = ''; authSuccess = '';" class="min-h-[38px] rounded-lg px-2 text-xs font-semibold transition" :class="otpChannel === 'email' ? 'bg-[var(--yg-surface)] text-[var(--yg-ink)] shadow-sm' : 'text-[var(--yg-muted)]'">
                                Email OTP (6 Digit)
                            </button>
                            <button type="button" @click="otpChannel = 'phone'; authError = ''; authSuccess = '';" class="min-h-[38px] rounded-lg px-2 text-xs font-semibold transition" :class="otpChannel === 'phone' ? 'bg-[var(--yg-surface)] text-[var(--yg-ink)] shadow-sm' : 'text-[var(--yg-muted)]'">
                                SMS HP (Firebase)
                            </button>
                        </div>

                        <form x-show="otpChannel === 'email'" @submit.prevent="emailOtpForm.sent ? verifyEmailOtp() : requestEmailOtp()" class="space-y-3.5" novalidate>
                            <div>
                                <label for="otp-email" class="block text-sm font-medium">Email</label>
                                <input id="otp-email" type="email" x-model="emailOtpForm.email" placeholder="email@example.com" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm" required>
                                <p x-show="authErrors.email" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="authErrors.email?.[0]"></p>
                            </div>
                            <div x-show="emailOtpForm.sent" x-cloak class="space-y-2">
                                <label for="otp-code" class="block text-sm font-medium">Kode OTP 6 Digit</label>
                                <input id="otp-code" type="text" inputmode="numeric" maxlength="6" x-model="emailOtpForm.code" placeholder="123456" class="yg-well yg-mono w-full min-h-[44px] px-3.5 py-2.5 text-sm tracking-widest" required>
                                <p x-show="authErrors.code" x-cloak class="text-xs font-medium text-[var(--yg-err)]" x-text="authErrors.code?.[0]"></p>
                                <button type="button" @click="requestEmailOtp()" class="text-xs font-medium text-[var(--yg-accent-text)] underline underline-offset-2">Kirim ulang kode OTP</button>
                            </div>
                            <button type="submit" :disabled="authLoading" class="yg-key yg-key-primary w-full">
                                <span x-text="authLoading ? 'Memproses...' : (emailOtpForm.sent ? 'Verifikasi OTP &amp; Masuk' : 'Kirim Kode OTP ke Email')"></span>
                            </button>
                        </form>

                        <form x-show="otpChannel === 'phone'" x-cloak @submit.prevent="phoneOtpForm.sent ? verifyPhoneOtp() : requestPhoneOtp()" class="space-y-3.5" novalidate>
                            <div>
                                <label for="otp-phone" class="block text-sm font-medium">Nomor HP (+62)</label>
                                <input id="otp-phone" type="tel" x-model="phoneOtpForm.phone" placeholder="+6281234567890" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm" required>
                            </div>
                            <div x-show="phoneOtpForm.sent" x-cloak>
                                <label for="otp-sms-code" class="block text-sm font-medium">Kode OTP SMS (6 Digit)</label>
                                <input id="otp-sms-code" type="text" inputmode="numeric" maxlength="6" x-model="phoneOtpForm.code" placeholder="123456" class="yg-well yg-mono mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm tracking-widest" required>
                            </div>
                            <div id="firebase-recaptcha-container"></div>
                            <button type="submit" :disabled="authLoading || !firebaseReady" class="yg-key yg-key-primary w-full">
                                <span x-text="authLoading ? 'Memproses...' : (phoneOtpForm.sent ? 'Verifikasi SMS &amp; Masuk' : 'Kirim OTP SMS Firebase')"></span>
                            </button>
                        </form>
                    </div>

                    <!-- Register -->
                    <form x-show="authTab === 'register'" x-cloak @submit.prevent="submitRegister()" class="space-y-3.5" novalidate>
                        <div>
                            <label for="reg-name" class="block text-sm font-medium">Nama Lengkap</label>
                            <input id="reg-name" type="text" autocomplete="name" x-model="registerForm.name" placeholder="Nama Anda" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm" required>
                            <p x-show="authErrors.name" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="authErrors.name?.[0]"></p>
                        </div>
                        <div>
                            <label for="reg-email" class="block text-sm font-medium">Email</label>
                            <input id="reg-email" type="email" autocomplete="email" x-model="registerForm.email" placeholder="email@example.com" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm" required>
                            <p x-show="authErrors.email" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="authErrors.email?.[0]"></p>
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="reg-password" class="block text-sm font-medium">Password</label>
                                <input id="reg-password" type="password" autocomplete="new-password" x-model="registerForm.password" placeholder="Min. 8 karakter" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm" required>
                                <p x-show="authErrors.password" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="authErrors.password?.[0]"></p>
                            </div>
                            <div>
                                <label for="reg-password-confirm" class="block text-sm font-medium">Konfirmasi</label>
                                <input id="reg-password-confirm" type="password" autocomplete="new-password" x-model="registerForm.password_confirmation" placeholder="Ulangi password" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm" required>
                            </div>
                        </div>
                        <button type="submit" :disabled="authLoading" class="yg-key yg-key-primary w-full">
                            <span x-text="authLoading ? 'Mendaftarkan...' : 'Buat Akun Baru'"></span>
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
                            <h2 class="yg-display truncate text-lg font-bold" x-text="user?.name || 'Pengguna Aktif'"></h2>
                            <p class="truncate text-sm text-[var(--yg-muted)]">
                                <span x-text="user?.email || user?.phone_number"></span>
                                <span class="yg-mono ml-1.5 text-xs" x-text="'(' + (user?.auth_provider || 'local') + ')'"></span>
                            </p>
                        </div>
                    </div>

                    <div class="yg-well p-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-[var(--yg-muted)]">Bearer Token (<span class="yg-mono" x-text="mode"></span>)</span>
                            <div class="flex items-center gap-3">
                                <button type="button" @click="showFullToken = !showFullToken" class="text-xs font-medium text-[var(--yg-accent-text)] underline underline-offset-2" x-text="showFullToken ? 'Sembunyikan' : 'Tampilkan'"></button>
                                <button type="button" @click="copyToken()" class="text-xs font-medium text-[var(--yg-accent-text)] underline underline-offset-2" x-text="copiedToken ? 'Tersalin' : 'Salin'"></button>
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

                    <div class="flex flex-wrap gap-2.5 pt-1">
                        <button type="button" @click="checkProfile()" class="yg-key text-sm">Cek Profil</button>
                        <button type="button" @click="logout()" class="yg-key text-sm text-[var(--yg-err)]">Keluar</button>
                    </div>
                </div>
            </template>
        </section>

        <!-- Compact Collapsible API Response Inspector -->
        <section class="yg-plate p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <h2 class="yg-display text-sm font-bold">Respons API Terakhir</h2>
                    <template x-if="lastApi">
                        <span
                            class="yg-mono rounded-md px-2 py-0.5 text-xs font-semibold yg-tabular"
                            :style="lastApi.ok
                                ? 'background-color: var(--yg-ok-bg); color: var(--yg-ok);'
                                : (lastApi.status === 401 || lastApi.status === 403
                                    ? 'background-color: var(--yg-warn-bg); color: var(--yg-warn);'
                                    : 'background-color: var(--yg-err-bg); color: var(--yg-err);')"
                            x-text="lastApi.method + ' ' + lastApi.path + ' -> ' + lastApi.status + ' (' + lastApi.duration + 'ms)'"
                        ></span>
                    </template>
                </div>
                <button
                    x-show="lastApi"
                    x-cloak
                    type="button"
                    @click="showRawPayload = !showRawPayload"
                    class="text-xs font-medium text-[var(--yg-accent-text)] underline underline-offset-2"
                    x-text="showRawPayload ? 'Tutup JSON' : 'Lihat JSON'"
                ></button>
            </div>
            <p x-show="!lastApi" class="mt-1 text-xs text-[var(--yg-muted)]">Belum ada request API pada sesi ini.</p>
            <pre x-show="lastApi && showRawPayload" x-cloak class="yg-well yg-mono mt-3 max-h-60 overflow-auto p-3 text-xs leading-relaxed" x-text="JSON.stringify(lastApi?.payload, null, 2)"></pre>
        </section>
    </main>

    <!-- Mobile Bottom Navigation (< 640px) -->
    <nav
        aria-label="Navigasi seluler"
        class="fixed inset-x-0 bottom-0 z-30 border-t border-[var(--yg-border)] bg-[var(--yg-surface)] px-2 pt-1.5 sm:hidden"
        style="padding-bottom: max(0.5rem, env(safe-area-inset-bottom));"
    >
        <div class="mx-auto grid max-w-md grid-cols-3 gap-1">
            <button
                type="button"
                @click="activeTab = 'studio'"
                class="flex min-h-[44px] items-center justify-center rounded-xl text-xs font-semibold"
                :class="activeTab === 'studio' ? 'bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]' : 'text-[var(--yg-muted)]'"
            >
                Studio
            </button>
            <button
                type="button"
                @click="activeTab = 'gallery'"
                class="flex min-h-[44px] items-center justify-center rounded-xl text-xs font-semibold"
                :class="activeTab === 'gallery' ? 'bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]' : 'text-[var(--yg-muted)]'"
            >
                Galeri
            </button>
            <button
                type="button"
                @click="activeTab = 'account'"
                class="flex min-h-[44px] items-center justify-center rounded-xl text-xs font-semibold"
                :class="activeTab === 'account' ? 'bg-[var(--yg-accent)] text-[var(--yg-accent-ink)]' : 'text-[var(--yg-muted)]'"
                x-text="token ? 'Akun' : 'Masuk'"
            ></button>
        </div>
    </nav>

    <!-- Edit Metadata Modal (Glass Element #2, R-10) -->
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
                <button type="button" @click="editOpen = false" class="yg-key text-sm" aria-label="Tutup dialog ubah">Tutup</button>
            </div>
            <div x-show="editError" x-cloak role="alert" class="mt-4 rounded-xl px-3.5 py-2.5 text-sm font-medium" style="background-color: var(--yg-err-bg); color: var(--yg-err);" x-text="editError"></div>
            <form @submit.prevent="submitEdit()" class="mt-4 space-y-4" novalidate>
                <div>
                    <label for="edit-title" class="block text-sm font-medium">Judul Stiker</label>
                    <input id="edit-title" type="text" x-model="editForm.title" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm" required>
                    <p x-show="editErrors.title" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="editErrors.title?.[0]"></p>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit-pack" class="block text-sm font-medium">Nama Pack</label>
                        <input id="edit-pack" type="text" x-model="editForm.pack_name" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm" required>
                        <p x-show="editErrors.pack_name" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="editErrors.pack_name?.[0]"></p>
                    </div>
                    <div>
                        <label for="edit-author" class="block text-sm font-medium">Nama Author</label>
                        <input id="edit-author" type="text" x-model="editForm.author_name" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm" required>
                        <p x-show="editErrors.author_name" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="editErrors.author_name?.[0]"></p>
                    </div>
                </div>
                <label class="flex cursor-pointer items-center gap-2.5 text-sm">
                    <input type="checkbox" x-model="editForm.is_public" class="h-4 w-4 accent-[var(--yg-accent)]">
                    <span>Stiker bersifat publik</span>
                </label>
                <div class="flex flex-col-reverse gap-2.5 pt-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="editOpen = false" class="yg-key">Batal</button>
                    <button type="submit" :disabled="editLoading" class="yg-key yg-key-primary">
                        <span x-text="editLoading ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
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
                <h2 id="detail-modal-title" class="yg-display text-xl font-bold">Detail Stiker</h2>
                <button type="button" @click="detailOpen = false" class="yg-key text-sm" aria-label="Tutup dialog detail">Tutup</button>
            </div>
            <div x-show="detailLoading" class="mt-5 text-sm text-[var(--yg-muted)]">Memuat detail dari server...</div>
            <div x-show="!detailLoading && detailError" x-cloak role="alert" class="mt-5 rounded-xl px-4 py-3 text-sm font-medium" style="background-color: var(--yg-warn-bg); color: var(--yg-warn);" x-text="detailError"></div>
            <template x-if="!detailLoading && detailSticker">
                <div class="mt-5 space-y-4">
                    <div class="yg-well flex justify-center p-4">
                        <img :src="detailSticker.image_url" :alt="detailSticker.title" class="h-48 w-48 object-contain">
                    </div>
                    <div class="space-y-1">
                        <h3 class="yg-display text-xl font-bold" x-text="detailSticker.title"></h3>
                        <p class="text-sm text-[var(--yg-muted)]">Pack <span class="font-medium text-[var(--yg-ink)]" x-text="detailSticker.pack_name"></span> oleh <span class="font-medium text-[var(--yg-ink)]" x-text="detailSticker.author_name"></span></p>
                        <p class="yg-mono text-xs text-[var(--yg-muted)] yg-tabular">ID #<span x-text="detailSticker.id"></span> / <span x-text="detailSticker.mime_type"></span> / <span x-text="formatBytes(detailSticker.file_size)"></span></p>
                    </div>
                    <div x-show="detailSticker.audio_url"><audio :src="detailSticker.audio_url" controls class="w-full"></audio></div>
                    <div class="flex flex-wrap justify-end gap-2.5 pt-2">
                        <a :href="detailSticker.image_url" :download="detailSticker.title + '.webp'" class="yg-key yg-key-primary">Unduh WebP</a>
                        <button type="button" @click="openEditModal(detailSticker)" class="yg-key">Ubah</button>
                        <button type="button" @click="openDeleteModal(detailSticker)" class="yg-key text-[var(--yg-err)]">Hapus</button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Send WhatsApp Modal -->
    <div
        x-show="sendOpen"
        x-cloak
        class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 p-3 sm:items-center sm:p-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="send-modal-title"
        @click.self="sendOpen = false"
    >
        <div class="yg-glass-sheet w-full max-w-md p-5 sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 id="send-modal-title" class="yg-display text-xl font-bold">Kirim ke WhatsApp</h2>
                <button type="button" @click="sendOpen = false" class="yg-key text-sm" aria-label="Tutup dialog kirim WhatsApp">Tutup</button>
            </div>
            <p class="mt-2 text-sm text-[var(--yg-muted)]">Kirim stiker <span class="font-semibold text-[var(--yg-ink)]" x-text="sendTarget?.title"></span> melalui worker <span class="yg-mono">ourin-baileys</span>.</p>
            <div x-show="sendSuccess" x-cloak class="mt-4 rounded-xl px-3.5 py-2.5 text-sm font-medium" style="background-color: var(--yg-ok-bg); color: var(--yg-ok);" x-text="sendSuccess"></div>
            <div x-show="sendError" x-cloak role="alert" class="mt-4 rounded-xl px-3.5 py-2.5 text-sm font-medium" style="background-color: var(--yg-warn-bg); color: var(--yg-warn);" x-text="sendError"></div>
            <form @submit.prevent="submitSendWhatsApp()" class="mt-4 space-y-4" novalidate>
                <div>
                    <label for="wa-phone" class="block text-sm font-medium">Nomor WhatsApp Tujuan</label>
                    <input id="wa-phone" type="tel" x-model="sendPhone" placeholder="081234567890 atau 6281234567890" class="yg-well mt-1.5 w-full min-h-[44px] px-3.5 py-2.5 text-sm" required>
                    <p x-show="sendErrors.phone" x-cloak class="mt-1 text-xs font-medium text-[var(--yg-err)]" x-text="sendErrors.phone?.[0]"></p>
                </div>
                <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                    <button type="button" @click="sendOpen = false" class="yg-key">Batal</button>
                    <button type="submit" :disabled="sendLoading" class="yg-key yg-key-primary">
                        <span x-text="sendLoading ? 'Mengirim...' : 'Kirim Stiker'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Modal -->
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
            <p class="mt-2 text-sm leading-relaxed text-[var(--yg-muted)]">Stiker <span class="font-semibold text-[var(--yg-ink)]" x-text="deleteTarget?.title"></span> beserta file gambar dan audionya akan dihapus permanen.</p>
            <div x-show="deleteError" x-cloak role="alert" class="mt-4 rounded-xl px-3.5 py-2.5 text-sm font-medium" style="background-color: var(--yg-err-bg); color: var(--yg-err);" x-text="deleteError"></div>
            <div class="mt-6 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                <button type="button" @click="deleteOpen = false" class="yg-key">Batal</button>
                <button type="button" @click="confirmDelete()" :disabled="deleteLoading" class="yg-key yg-key-danger">
                    <span x-text="deleteLoading ? 'Menghapus...' : 'Ya, Hapus Permanen'"></span>
                </button>
            </div>
        </div>
    </div>
</body>
</html>
