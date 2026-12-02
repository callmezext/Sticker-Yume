<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>YUME STICKER - Kirim media, dapat stiker WhatsApp</title>
    <meta name="description" content="Unggah gambar PNG, JPG, atau GIF dan klip audio hingga 5 detik. Dikonversi ke stiker WebP 512x512 siap pakai melalui REST API Sanctum.">
    {{ \Illuminate\Support\Facades\Vite::fonts() }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="yumeSticker()" @keydown.escape.window="closeAllModals()">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 hs-btn hs-btn-primary">
        Lewati ke konten
    </a>

    <!-- Live Toast -->
    <div
        x-show="toast"
        x-cloak
        role="status"
        aria-live="polite"
        class="fixed right-4 top-4 z-50 max-w-sm rounded-xl border border-[var(--color-line)] bg-[var(--color-bg)] px-4 py-3 text-sm font-medium shadow-lg"
    >
        <div class="flex items-start justify-between gap-3">
            <span
                :style="toast?.tone === 'ok'
                    ? 'color: var(--color-ok-text);'
                    : (toast?.tone === 'warn' ? 'color: var(--color-warn-text);' : 'color: var(--color-danger);')"
                x-text="toast?.message"
            ></span>
            <button type="button" @click="toast = null" class="text-xs text-[var(--color-muted)] underline" aria-label="Tutup notifikasi">Tutup</button>
        </div>
    </div>

    <!-- Centered Single-Column Container (max-w-lg = 512px, matching sticker.hisoka.net) -->
    <main id="main" class="mx-auto w-full max-w-lg px-4 pb-28 pt-10">

        <!-- VIEW 1: BIKIN STIKER -->
        <section x-show="activeTab === 'studio'">
            <!-- Hero Waveform + Headline -->
            <div class="mt-1">
                <div class="flex items-center justify-between gap-3">
                    <div class="wave" aria-hidden="true">
                        <i style="height:20px"></i><i style="height:11px"></i><i style="height:16px"></i><i style="height:6px"></i>
                        <i style="height:13px"></i><i style="height:18px"></i><i style="height:8px"></i><i style="height:14px"></i>
                        <i style="height:4px"></i><i style="height:15px"></i><i style="height:10px"></i><i style="height:17px"></i>
                        <i style="height:7px"></i><i style="height:12px"></i>
                    </div>
                    <span class="yg-mono text-xs font-medium text-[var(--color-muted)]">YUME STICKER</span>
                </div>

                <h1 class="yg-display mt-5 text-[min(1.85rem,7.4vw)] font-semibold leading-snug tracking-tight">
                    Unggah media, dapat stiker.
                </h1>
                <p class="mt-2.5 text-sm leading-relaxed text-[var(--color-muted)]">
                    Pilih gambar PNG, JPG, atau GIF dengan klip suara maksimal 5 detik. Dikonversi otomatis ke WebP 512x512 siap pakai dan disimpan ke galeri pack Anda.
                </p>
            </div>

            <!-- Main Form Card -->
            <div class="hs-card mt-7 p-5">
                <template x-if="!token">
                    <div class="space-y-4">
                        <div class="flex items-baseline justify-between gap-3">
                            <h2 class="text-sm font-semibold">Sesi Autentikasi Diperlukan</h2>
                            <span class="text-xs text-[var(--color-muted)]">Sanctum</span>
                        </div>
                        <p class="text-sm leading-relaxed text-[var(--color-muted)]">
                            Masuk dengan Google, Email &amp; Password Firebase, atau OTP 6 digit sebelum membuat stiker.
                        </p>
                        <div class="flex flex-wrap gap-2.5">
                            <button type="button" @click="activeTab = 'account'" class="hs-btn hs-btn-primary flex-1">
                                Masuk / Daftar
                            </button>
                            <a href="/docs/api" target="_blank" rel="noopener noreferrer" class="hs-btn">
                                Docs API
                            </a>
                        </div>
                    </div>
                </template>

                <template x-if="token">
                    <form @submit.prevent="submitCreate()" class="space-y-4" novalidate>
                        <div class="flex items-baseline justify-between gap-3">
                            <span class="text-sm font-semibold">File gambar atau GIF</span>
                            <span class="text-xs text-[var(--color-muted)]">Wajib</span>
                        </div>

                        <div
                            x-show="createError"
                            x-cloak
                            role="alert"
                            class="rounded-lg px-3 py-2 text-xs font-medium"
                            style="background-color: var(--color-err-bg); color: var(--color-danger);"
                            x-text="createError"
                        ></div>

                        <div>
                            <label for="st-image" class="sr-only">Pilih gambar PNG, JPG, WebP, atau GIF</label>
                            <input
                                id="st-image"
                                type="file"
                                accept="image/png,image/jpeg,image/webp,image/gif"
                                @change="onImagePicked($event)"
                                class="hs-input w-full min-h-[44px] px-3 py-2 text-xs"
                                required
                            >
                            <p x-show="createErrors.image" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="createErrors.image?.[0]"></p>
                        </div>

                        <div>
                            <div class="flex items-baseline justify-between gap-3">
                                <label for="st-audio" class="text-sm font-semibold">Klip audio</label>
                                <span class="text-xs text-[var(--color-muted)]">Opsional, maks 5 dtk</span>
                            </div>
                            <input
                                id="st-audio"
                                type="file"
                                accept="audio/mpeg,audio/ogg,audio/wav,audio/mp4,audio/webm"
                                @change="onAudioPicked($event)"
                                class="hs-input mt-1.5 w-full min-h-[44px] px-3 py-2 text-xs"
                            >
                            <p x-show="createErrors.audio" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="createErrors.audio?.[0]"></p>
                            <p x-show="createForm.audio_duration_ms" x-cloak class="mt-1 text-xs text-[var(--color-muted)] yg-tabular">
                                Durasi terdeteksi: <span x-text="(createForm.audio_duration_ms / 1000).toFixed(1) + ' detik'"></span>
                            </p>
                        </div>

                        <div x-show="imagePreviewUrl" x-cloak class="flex items-center gap-3 rounded-lg border border-[var(--color-line)] bg-[var(--color-bg)] p-3">
                            <img :src="imagePreviewUrl" alt="Preview stiker" class="h-16 w-16 shrink-0 rounded object-contain">
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <p class="text-xs text-[var(--color-muted)]">Pratinjau WebP 512x512</p>
                                <audio x-show="audioPreviewUrl" :src="audioPreviewUrl" controls class="h-8 w-full"></audio>
                            </div>
                        </div>

                        <div>
                            <label for="st-title" class="block text-sm font-semibold">Judul stiker</label>
                            <input id="st-title" type="text" x-model="createForm.title" placeholder="Kucing kaget" class="hs-input mt-1.5 w-full min-h-[44px] px-3 py-2 text-sm" required>
                            <p x-show="createErrors.title" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="createErrors.title?.[0]"></p>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="st-pack" class="block text-sm font-semibold">Nama pack</label>
                                <input id="st-pack" type="text" x-model="createForm.pack_name" placeholder="Yume Pack" class="hs-input mt-1.5 w-full min-h-[44px] px-3 py-2 text-sm" required>
                                <p x-show="createErrors.pack_name" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="createErrors.pack_name?.[0]"></p>
                            </div>
                            <div>
                                <label for="st-author" class="block text-sm font-semibold">Author</label>
                                <input id="st-author" type="text" x-model="createForm.author_name" placeholder="Nama pembuat" class="hs-input mt-1.5 w-full min-h-[44px] px-3 py-2 text-sm" required>
                                <p x-show="createErrors.author_name" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="createErrors.author_name?.[0]"></p>
                            </div>
                        </div>

                        <label class="flex cursor-pointer items-center gap-2 text-xs text-[var(--color-muted)]">
                            <input type="checkbox" x-model="createForm.is_public" class="h-4 w-4 accent-[var(--color-accent)]">
                            <span>Tampilkan di galeri publik</span>
                        </label>

                        <button type="submit" :disabled="createLoading" class="hs-btn hs-btn-primary w-full">
                            <span x-text="createLoading ? 'Sedang mengonversi...' : 'Buat stiker sekarang'"></span>
                        </button>
                    </form>
                </template>
            </div>

            <!-- Cara Pakainya Card (matching sticker.hisoka.net section rhythm) -->
            <div class="hs-card mt-6 p-5">
                <h2 class="text-sm font-semibold">Cara pakainya</h2>
                <ol class="mt-3 space-y-2.5 text-sm text-[var(--color-muted)]">
                    <li class="flex gap-2.5">
                        <span class="yg-mono text-xs font-semibold text-[var(--color-ink)]">1.</span>
                        <span>Masuk lewat tab Akun menggunakan Google, Email/Password Firebase, atau kode OTP 6 digit.</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="yg-mono text-xs font-semibold text-[var(--color-ink)]">2.</span>
                        <span>Unggah gambar PNG/JPG/GIF dan klip suara opsional hingga 5 detik pada formulir di atas.</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="yg-mono text-xs font-semibold text-[var(--color-ink)]">3.</span>
                        <span>Server mengonversi media ke WebP 512x512, lalu hasilnya muncul di tab Galeri untuk diunduh atau dikirim ke WhatsApp.</span>
                    </li>
                </ol>
            </div>

            <!-- Latest Gallery Strip -->
            <div x-show="token && stickers.length > 0" x-cloak class="hs-card mt-6 p-5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold">Koleksi terbaru (<span class="yg-tabular" x-text="stickers.length"></span>)</h2>
                    <button type="button" @click="activeTab = 'gallery'" class="text-xs font-semibold text-[var(--color-accent-text)] underline underline-offset-2">
                        Buka galeri
                    </button>
                </div>
                <div class="mt-3 grid grid-cols-3 gap-2.5">
                    <template x-for="st in stickers.slice(0, 3)" :key="'mini-' + st.id">
                        <button type="button" @click="inspectSticker(st)" class="rounded-lg border border-[var(--color-line)] bg-[var(--color-bg)] p-2 text-center transition hover:border-[var(--color-accent)]">
                            <img :src="st.image_url" :alt="st.title" class="mx-auto h-14 w-14 object-contain">
                            <span class="mt-1.5 block truncate text-[11px] font-medium" x-text="st.title"></span>
                        </button>
                    </template>
                </div>
            </div>
        </section>

        <!-- VIEW 2: GALERI -->
        <section x-show="activeTab === 'gallery'" x-cloak class="space-y-5">
            <div>
                <h1 class="yg-display text-[min(1.75rem,7.2vw)] font-semibold leading-snug tracking-tight">Galeri stiker</h1>
                <p class="mt-1.5 text-sm text-[var(--color-muted)]">Putar audio, unduh .webp, ubah metadata, atau kirim langsung ke WhatsApp.</p>
            </div>

            <div x-show="token" class="hs-card p-4 space-y-3">
                <div class="flex gap-2">
                    <button
                        type="button"
                        @click="filterMine = false; fetchStickers();"
                        class="min-h-[40px] flex-1 rounded-lg border text-xs font-semibold transition"
                        :class="!filterMine ? 'border-[var(--color-accent)] bg-[var(--color-accent)] text-[var(--color-on-accent)]' : 'border-[var(--color-line)] bg-[var(--color-bg)] text-[var(--color-muted)]'"
                    >
                        Semua
                    </button>
                    <button
                        type="button"
                        @click="filterMine = true; fetchStickers();"
                        class="min-h-[40px] flex-1 rounded-lg border text-xs font-semibold transition"
                        :class="filterMine ? 'border-[var(--color-accent)] bg-[var(--color-accent)] text-[var(--color-on-accent)]' : 'border-[var(--color-line)] bg-[var(--color-bg)] text-[var(--color-muted)]'"
                    >
                        Milik saya
                    </button>
                </div>

                <form @submit.prevent="fetchStickers()" class="flex gap-2">
                    <label for="sticker-search" class="sr-only">Cari judul atau pack stiker</label>
                    <input id="sticker-search" type="search" x-model="searchQuery" placeholder="Cari judul, pack, atau author..." class="hs-input min-h-[44px] flex-1 px-3 py-2 text-sm">
                    <button type="submit" class="hs-btn text-xs">Cari</button>
                </form>

                <div class="flex flex-wrap gap-1.5">
                    <template x-for="t in [{v:'', l:'Semua'}, {v:'static', l:'Static'}, {v:'animated', l:'Animated'}, {v:'audio', l:'Audio'}]" :key="t.v">
                        <button
                            type="button"
                            @click="filterType = t.v; fetchStickers();"
                            class="min-h-[34px] rounded-md border px-2.5 text-xs font-medium transition"
                            :class="filterType === t.v ? 'border-[var(--color-accent)] bg-[var(--color-accent)] text-[var(--color-on-accent)]' : 'border-[var(--color-line)] bg-[var(--color-bg)] text-[var(--color-muted)]'"
                            x-text="t.l"
                        ></button>
                    </template>
                </div>
            </div>

            <div x-show="!token" class="hs-card p-5">
                <p class="text-sm text-[var(--color-muted)]">Masuk terlebih dahulu untuk melihat dan mengelola koleksi stiker.</p>
                <button type="button" @click="activeTab = 'account'" class="hs-btn hs-btn-primary mt-3 w-full">Masuk sekarang</button>
            </div>

            <div x-show="token && stickersLoading" x-cloak class="hs-card p-5">
                <p class="text-sm text-[var(--color-muted)]">Memuat galeri dari <span class="yg-mono">/api/stickers</span>...</p>
            </div>

            <div x-show="token && !stickersLoading && stickersError" x-cloak role="alert" class="hs-card p-5">
                <p class="text-sm font-medium text-[var(--color-danger)]" x-text="'HTTP ' + (stickersErrorStatus || 'ERR') + ': ' + stickersError"></p>
                <button type="button" @click="fetchStickers()" class="hs-btn hs-btn-primary mt-3">Muat ulang</button>
            </div>

            <div x-show="token && !stickersLoading && !stickersError && stickers.length === 0" x-cloak class="hs-card p-5">
                <p class="text-sm font-semibold">Belum ada stiker</p>
                <p class="mt-1 text-xs text-[var(--color-muted)]">Buat stiker pertama Anda di tab Bikin stiker.</p>
                <div class="mt-3 flex gap-2">
                    <button x-show="searchQuery.trim() || filterType" type="button" @click="searchQuery = ''; filterType = ''; filterMine = false; fetchStickers();" class="hs-btn text-xs">Reset filter</button>
                    <button type="button" @click="activeTab = 'studio'" class="hs-btn hs-btn-primary text-xs">Bikin stiker</button>
                </div>
            </div>

            <div x-show="token && !stickersLoading && !stickersError && stickers.length > 0" x-cloak class="space-y-3">
                <template x-for="sticker in stickers" :key="sticker.id">
                    <article class="hs-card p-4">
                        <div class="flex items-start gap-3.5">
                            <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-lg border border-[var(--color-line)] bg-[var(--color-bg)] p-1.5">
                                <img :src="sticker.image_url" :alt="sticker.title" class="h-full w-full object-contain" loading="lazy">
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span
                                        class="yg-mono rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase"
                                        :style="sticker.sticker_type === 'audio'
                                            ? 'background-color: var(--color-ok-bg); color: var(--color-ok-text);'
                                            : 'background-color: var(--color-surface2); color: var(--color-muted);'"
                                        x-text="sticker.sticker_type"
                                    ></span>
                                    <span x-show="!sticker.is_public" class="rounded px-1.5 py-0.5 text-[10px] font-semibold" style="background-color: var(--color-warn-bg); color: var(--color-warn-text);">Privat</span>
                                </div>
                                <h3 class="mt-1 truncate text-base font-semibold" x-text="sticker.title"></h3>
                                <p class="truncate text-xs text-[var(--color-muted)]">Pack: <span class="text-[var(--color-ink)]" x-text="sticker.pack_name"></span></p>
                                <p class="mt-0.5 text-[11px] text-[var(--color-muted)] yg-tabular"><span x-text="sticker.author_name"></span> / <span x-text="formatBytes(sticker.file_size)"></span></p>
                            </div>
                        </div>

                        <div x-show="sticker.audio_url" class="mt-3">
                            <audio :src="sticker.audio_url" controls preload="none" class="h-9 w-full"></audio>
                        </div>

                        <div class="mt-3 grid grid-cols-5 gap-1.5 border-t border-[var(--color-line)] pt-3">
                            <a :href="sticker.image_url" :download="sticker.title + '.webp'" class="hs-btn min-h-[38px] px-1 text-[11px]">Unduh</a>
                            <button type="button" @click="inspectSticker(sticker)" class="hs-btn min-h-[38px] px-1 text-[11px]">Detail</button>
                            <button type="button" @click="openSendModal(sticker)" class="hs-btn min-h-[38px] px-1 text-[11px]">WA</button>
                            <button type="button" @click="openEditModal(sticker)" class="hs-btn min-h-[38px] px-1 text-[11px]">Ubah</button>
                            <button type="button" @click="openDeleteModal(sticker)" class="hs-btn min-h-[38px] px-1 text-[11px] text-[var(--color-danger)]">Hapus</button>
                        </div>
                    </article>
                </template>
            </div>
        </section>

        <!-- VIEW 3: AKUN & AUTENTIKASI -->
        <section x-show="activeTab === 'account'" x-cloak class="space-y-5">
            <div>
                <h1 class="yg-display text-[min(1.75rem,7.2vw)] font-semibold leading-snug tracking-tight" x-text="token ? 'Akun &amp; Token' : 'Masuk ke YUME STICKER'"></h1>
                <p class="mt-1.5 text-sm text-[var(--color-muted)]" x-text="token ? 'Kelola sesi Bearer token Sanctum dan periksa log respons API.' : 'Gunakan Google Sign-In, Email &amp; Password Firebase, atau kode OTP 6 digit.'"></p>
            </div>

            <div class="hs-card p-5">
                <template x-if="!token">
                    <div class="space-y-4">
                        <button
                            type="button"
                            @click="loginWithGoogle()"
                            :disabled="authLoading || !firebaseReady"
                            class="hs-btn w-full"
                        >
                            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.47a5.54 5.54 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87Z"/>
                                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.9l-3.88-3c-1.07.72-2.45 1.15-4.05 1.15-3.12 0-5.76-2.1-6.7-4.93H1.3v3.09A12 12 0 0 0 12 24Z"/>
                                <path fill="#FBBC05" d="M5.3 14.32a7.2 7.2 0 0 1 0-4.64V6.59H1.3a12 12 0 0 0 0 10.82l4-3.09Z"/>
                                <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.3 6.59l4 3.09c.94-2.83 3.58-4.93 6.7-4.93Z"/>
                            </svg>
                            <span>Lanjutkan dengan Google</span>
                        </button>

                        <div class="grid grid-cols-3 gap-1 rounded-lg border border-[var(--color-line)] bg-[var(--color-bg)] p-1" role="tablist" aria-label="Metode autentikasi">
                            <button type="button" role="tab" :aria-selected="authTab === 'login'" @click="authTab = 'login'; authError = ''; authErrors = {}; authSuccess = '';" class="min-h-[40px] rounded-md text-xs font-semibold transition" :class="authTab === 'login' ? 'bg-[var(--color-accent)] text-[var(--color-on-accent)]' : 'text-[var(--color-muted)]'">Email</button>
                            <button type="button" role="tab" :aria-selected="authTab === 'otp'" @click="authTab = 'otp'; authError = ''; authErrors = {}; authSuccess = '';" class="min-h-[40px] rounded-md text-xs font-semibold transition" :class="authTab === 'otp' ? 'bg-[var(--color-accent)] text-[var(--color-on-accent)]' : 'text-[var(--color-muted)]'">OTP</button>
                            <button type="button" role="tab" :aria-selected="authTab === 'register'" @click="authTab = 'register'; authError = ''; authErrors = {}; authSuccess = '';" class="min-h-[40px] rounded-md text-xs font-semibold transition" :class="authTab === 'register' ? 'bg-[var(--color-accent)] text-[var(--color-on-accent)]' : 'text-[var(--color-muted)]'">Daftar</button>
                        </div>

                        <div x-show="authSuccess" x-cloak class="rounded-lg px-3 py-2 text-xs font-medium" style="background-color: var(--color-ok-bg); color: var(--color-ok-text);" x-text="authSuccess"></div>
                        <div x-show="authError" x-cloak role="alert" class="rounded-lg px-3 py-2 text-xs font-medium" style="background-color: var(--color-err-bg); color: var(--color-danger);" x-text="authError"></div>

                        <fieldset>
                            <legend class="text-xs font-semibold text-[var(--color-muted)]">Mode ability token Sanctum</legend>
                            <div class="mt-1.5 grid grid-cols-4 gap-1.5">
                                <template x-for="opt in modeOptions" :key="opt.value">
                                    <label
                                        class="flex min-h-[40px] cursor-pointer items-center justify-center rounded-lg border text-xs font-semibold transition"
                                        :class="loginForm.mode === opt.value
                                            ? 'border-[var(--color-accent)] bg-[var(--color-accent)] text-[var(--color-on-accent)]'
                                            : 'border-[var(--color-line)] bg-[var(--color-bg)] text-[var(--color-ink)]'"
                                    >
                                        <input type="radio" name="login_mode" :value="opt.value" x-model="loginForm.mode" class="sr-only">
                                        <span x-text="opt.label"></span>
                                    </label>
                                </template>
                            </div>
                        </fieldset>

                        <form x-show="authTab === 'login'" @submit.prevent="submitLogin()" class="space-y-3" novalidate>
                            <div>
                                <label for="login-email" class="block text-xs font-semibold">Email</label>
                                <input id="login-email" type="email" autocomplete="email" x-model="loginForm.email" placeholder="email@example.com" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                                <p x-show="authErrors.email" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="authErrors.email?.[0]"></p>
                            </div>
                            <div>
                                <label for="login-password" class="block text-xs font-semibold">Password</label>
                                <input id="login-password" type="password" autocomplete="current-password" x-model="loginForm.password" placeholder="Minimal 8 karakter" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                                <p x-show="authErrors.password" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="authErrors.password?.[0]"></p>
                            </div>
                            <button type="submit" :disabled="authLoading" class="hs-btn hs-btn-primary w-full">
                                <span x-text="authLoading ? 'Memverifikasi...' : 'Masuk dengan Email'"></span>
                            </button>
                        </form>

                        <div x-show="authTab === 'otp'" x-cloak class="space-y-3">
                            <div class="grid grid-cols-2 gap-1 rounded-lg border border-[var(--color-line)] bg-[var(--color-bg)] p-1">
                                <button type="button" @click="otpChannel = 'email'; authError = ''; authSuccess = '';" class="min-h-[36px] rounded-md text-xs font-semibold transition" :class="otpChannel === 'email' ? 'bg-[var(--color-surface2)] text-[var(--color-ink)]' : 'text-[var(--color-muted)]'">Email OTP (6 Digit)</button>
                                <button type="button" @click="otpChannel = 'phone'; authError = ''; authSuccess = '';" class="min-h-[36px] rounded-md text-xs font-semibold transition" :class="otpChannel === 'phone' ? 'bg-[var(--color-surface2)] text-[var(--color-ink)]' : 'text-[var(--color-muted)]'">SMS HP (Firebase)</button>
                            </div>

                            <form x-show="otpChannel === 'email'" @submit.prevent="emailOtpForm.sent ? verifyEmailOtp() : requestEmailOtp()" class="space-y-3" novalidate>
                                <div>
                                    <label for="otp-email" class="block text-xs font-semibold">Email</label>
                                    <input id="otp-email" type="email" x-model="emailOtpForm.email" placeholder="email@example.com" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                                    <p x-show="authErrors.email" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="authErrors.email?.[0]"></p>
                                </div>
                                <div x-show="emailOtpForm.sent" x-cloak class="space-y-2">
                                    <label for="otp-code" class="block text-xs font-semibold">Kode OTP 6 Digit</label>
                                    <input id="otp-code" type="text" inputmode="numeric" maxlength="6" x-model="emailOtpForm.code" placeholder="123456" class="hs-input yg-mono w-full min-h-[44px] px-3 py-2 text-sm tracking-widest" required>
                                    <p x-show="authErrors.code" x-cloak class="text-xs font-medium text-[var(--color-danger)]" x-text="authErrors.code?.[0]"></p>
                                    <button type="button" @click="requestEmailOtp()" class="text-xs font-medium text-[var(--color-accent-text)] underline">Kirim ulang kode OTP</button>
                                </div>
                                <button type="submit" :disabled="authLoading" class="hs-btn hs-btn-primary w-full">
                                    <span x-text="authLoading ? 'Memproses...' : (emailOtpForm.sent ? 'Verifikasi OTP &amp; Masuk' : 'Kirim Kode OTP ke Email')"></span>
                                </button>
                            </form>

                            <form x-show="otpChannel === 'phone'" x-cloak @submit.prevent="phoneOtpForm.sent ? verifyPhoneOtp() : requestPhoneOtp()" class="space-y-3" novalidate>
                                <div>
                                    <label for="otp-phone" class="block text-xs font-semibold">Nomor HP (+62)</label>
                                    <input id="otp-phone" type="tel" x-model="phoneOtpForm.phone" placeholder="+6281234567890" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                                </div>
                                <div x-show="phoneOtpForm.sent" x-cloak>
                                    <label for="otp-sms-code" class="block text-xs font-semibold">Kode OTP SMS (6 Digit)</label>
                                    <input id="otp-sms-code" type="text" inputmode="numeric" maxlength="6" x-model="phoneOtpForm.code" placeholder="123456" class="hs-input yg-mono mt-1 w-full min-h-[44px] px-3 py-2 text-sm tracking-widest" required>
                                </div>
                                <div id="firebase-recaptcha-container"></div>
                                <button type="submit" :disabled="authLoading || !firebaseReady" class="hs-btn hs-btn-primary w-full">
                                    <span x-text="authLoading ? 'Memproses...' : (phoneOtpForm.sent ? 'Verifikasi SMS &amp; Masuk' : 'Kirim OTP SMS Firebase')"></span>
                                </button>
                            </form>
                        </div>

                        <form x-show="authTab === 'register'" x-cloak @submit.prevent="submitRegister()" class="space-y-3" novalidate>
                            <div>
                                <label for="reg-name" class="block text-xs font-semibold">Nama Lengkap</label>
                                <input id="reg-name" type="text" autocomplete="name" x-model="registerForm.name" placeholder="Nama Anda" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                                <p x-show="authErrors.name" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="authErrors.name?.[0]"></p>
                            </div>
                            <div>
                                <label for="reg-email" class="block text-xs font-semibold">Email</label>
                                <input id="reg-email" type="email" autocomplete="email" x-model="registerForm.email" placeholder="email@example.com" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                                <p x-show="authErrors.email" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="authErrors.email?.[0]"></p>
                            </div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="reg-password" class="block text-xs font-semibold">Password</label>
                                    <input id="reg-password" type="password" autocomplete="new-password" x-model="registerForm.password" placeholder="Min. 8 karakter" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                                    <p x-show="authErrors.password" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="authErrors.password?.[0]"></p>
                                </div>
                                <div>
                                    <label for="reg-password-confirm" class="block text-xs font-semibold">Konfirmasi</label>
                                    <input id="reg-password-confirm" type="password" autocomplete="new-password" x-model="registerForm.password_confirmation" placeholder="Ulangi password" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                                </div>
                            </div>
                            <button type="submit" :disabled="authLoading" class="hs-btn hs-btn-primary w-full">
                                <span x-text="authLoading ? 'Mendaftarkan...' : 'Buat Akun Baru'"></span>
                            </button>
                        </form>
                    </div>
                </template>

                <template x-if="token">
                    <div class="space-y-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[var(--color-accent)] font-bold text-[var(--color-on-accent)]">
                                <span x-text="initials(user?.name)"></span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-base font-semibold" x-text="user?.name || 'Pengguna Aktif'"></p>
                                <p class="truncate text-xs text-[var(--color-muted)]">
                                    <span x-text="user?.email || user?.phone_number"></span>
                                    <span class="yg-mono ml-1" x-text="'(' + (user?.auth_provider || 'local') + ')'"></span>
                                </p>
                            </div>
                        </div>

                        <div class="rounded-lg border border-[var(--color-line)] bg-[var(--color-bg)] p-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-[var(--color-muted)]">Bearer Token (<span class="yg-mono" x-text="mode"></span>)</span>
                                <div class="flex gap-3">
                                    <button type="button" @click="showFullToken = !showFullToken" class="text-xs font-semibold text-[var(--color-accent-text)] underline" x-text="showFullToken ? 'Sembunyikan' : 'Tampilkan'"></button>
                                    <button type="button" @click="copyToken()" class="text-xs font-semibold text-[var(--color-accent-text)] underline" x-text="copiedToken ? 'Tersalin' : 'Salin'"></button>
                                </div>
                            </div>
                            <p class="yg-mono mt-1.5 break-all text-xs" x-text="maskedToken()"></p>
                        </div>

                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="ab in abilities" :key="ab">
                                <span class="yg-mono rounded border border-[var(--color-line)] bg-[var(--color-bg)] px-2 py-0.5 text-[11px]" x-text="ab"></span>
                            </template>
                        </div>

                        <div class="flex gap-2">
                            <button type="button" @click="checkProfile()" class="hs-btn flex-1 text-xs">Cek Profil</button>
                            <button type="button" @click="logout()" class="hs-btn flex-1 text-xs text-[var(--color-danger)]">Keluar</button>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        <!-- Compact API Telemetry Footer -->
        <div class="hs-card p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-semibold text-[var(--color-muted)]">Respons API Terakhir</span>
                <template x-if="lastApi">
                    <div class="flex items-center gap-2">
                        <span
                            class="yg-mono rounded px-1.5 py-0.5 text-[11px] font-semibold yg-tabular"
                            :style="lastApi.ok
                                ? 'background-color: var(--color-ok-bg); color: var(--color-ok-text);'
                                : 'background-color: var(--color-err-bg); color: var(--color-danger);'"
                            x-text="lastApi.method + ' ' + lastApi.path + ' -> ' + lastApi.status + ' (' + lastApi.duration + 'ms)'"
                        ></span>
                        <button type="button" @click="showRawPayload = !showRawPayload" class="text-xs font-semibold text-[var(--color-accent-text)] underline" x-text="showRawPayload ? 'Tutup' : 'JSON'"></button>
                    </div>
                </template>
                <span x-show="!lastApi" class="text-xs text-[var(--color-muted)]">Belum ada request</span>
            </div>
            <pre x-show="lastApi && showRawPayload" x-cloak class="yg-mono mt-3 max-h-56 overflow-auto rounded-lg border border-[var(--color-line)] bg-[var(--color-bg)] p-3 text-xs" x-text="JSON.stringify(lastApi?.payload, null, 2)"></pre>
        </div>
    </main>

    <!-- Floating Centered Bottom Pill Dock (Glass Element #1, matching sticker.hisoka.net) -->
    <nav class="pointer-events-none fixed inset-x-0 bottom-0 z-40 flex justify-center px-3 pb-[max(env(safe-area-inset-bottom),0.9rem)]" aria-label="Navigasi utama">
        <div class="hs-dock pointer-events-auto flex items-center gap-0.5 p-1">
            <button
                type="button"
                @click="activeTab = 'studio'"
                class="flex min-h-[44px] min-w-[4.6rem] flex-col items-center justify-center gap-1 rounded-xl px-2 py-1.5 text-[11px] font-semibold transition"
                :class="activeTab === 'studio' ? 'bg-[var(--color-accent)]/10 text-[var(--color-accent-text)]' : 'text-[var(--color-muted)] hover:text-[var(--color-ink)]'"
            >
                <span class="wave wave-mini flex h-[14px] items-end" aria-hidden="true">
                    <i style="height:10px"></i><i style="height:5px"></i><i style="height:12px"></i><i style="height:6px"></i><i style="height:9px"></i>
                </span>
                <span>Bikin stiker</span>
            </button>

            <button
                type="button"
                @click="activeTab = 'gallery'"
                class="flex min-h-[44px] min-w-[4.6rem] flex-col items-center justify-center gap-1 rounded-xl px-2 py-1.5 text-[11px] font-semibold transition"
                :class="activeTab === 'gallery' ? 'bg-[var(--color-accent)]/10 text-[var(--color-accent-text)]' : 'text-[var(--color-muted)] hover:text-[var(--color-ink)]'"
            >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="18" height="18" rx="3"></rect>
                    <circle cx="9" cy="9" r="2"></circle>
                    <path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"></path>
                </svg>
                <span>Galeri</span>
            </button>

            <button
                type="button"
                @click="activeTab = 'account'"
                class="flex min-h-[44px] min-w-[4.6rem] flex-col items-center justify-center gap-1 rounded-xl px-2 py-1.5 text-[11px] font-semibold transition"
                :class="activeTab === 'account' ? 'bg-[var(--color-accent)]/10 text-[var(--color-accent-text)]' : 'text-[var(--color-muted)] hover:text-[var(--color-ink)]'"
            >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="8" r="4"></circle>
                    <path d="M20 21a8 8 0 1 0-16 0"></path>
                </svg>
                <span x-text="token ? 'Akun' : 'Masuk'"></span>
            </button>

            <button
                type="button"
                @click="toggleTheme()"
                class="flex min-h-[44px] min-w-[4.2rem] flex-col items-center justify-center gap-1 rounded-xl px-2 py-1.5 text-[11px] font-semibold text-[var(--color-muted)] transition hover:text-[var(--color-ink)]"
                :aria-label="theme === 'dark' ? 'Aktifkan tema terang' : 'Aktifkan tema gelap'"
            >
                <svg x-show="theme === 'light'" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
                </svg>
                <svg x-show="theme === 'dark'" x-cloak width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="4" />
                    <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41" />
                </svg>
                <span x-text="theme === 'dark' ? 'Terang' : 'Gelap'"></span>
            </button>
        </div>
    </nav>

    <!-- Modals (Glass Element #2, R-10) -->
    <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 p-3 sm:items-center sm:p-6" role="dialog" aria-modal="true" aria-labelledby="edit-modal-title" @click.self="editOpen = false">
        <div class="hs-sheet max-h-[90dvh] w-full max-w-md overflow-y-auto p-5">
            <div class="flex items-center justify-between gap-3">
                <h2 id="edit-modal-title" class="text-base font-bold">Ubah Metadata Stiker</h2>
                <button type="button" @click="editOpen = false" class="hs-btn min-h-[38px] px-3 text-xs">Tutup</button>
            </div>
            <div x-show="editError" x-cloak role="alert" class="mt-3 rounded-lg px-3 py-2 text-xs font-medium" style="background-color: var(--color-err-bg); color: var(--color-danger);" x-text="editError"></div>
            <form @submit.prevent="submitEdit()" class="mt-4 space-y-3" novalidate>
                <div>
                    <label for="edit-title" class="block text-xs font-semibold">Judul Stiker</label>
                    <input id="edit-title" type="text" x-model="editForm.title" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                    <p x-show="editErrors.title" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="editErrors.title?.[0]"></p>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="edit-pack" class="block text-xs font-semibold">Nama Pack</label>
                        <input id="edit-pack" type="text" x-model="editForm.pack_name" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                    </div>
                    <div>
                        <label for="edit-author" class="block text-xs font-semibold">Author</label>
                        <input id="edit-author" type="text" x-model="editForm.author_name" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                    </div>
                </div>
                <label class="flex cursor-pointer items-center gap-2 text-xs text-[var(--color-muted)]">
                    <input type="checkbox" x-model="editForm.is_public" class="h-4 w-4 accent-[var(--color-accent)]">
                    <span>Stiker bersifat publik</span>
                </label>
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="editOpen = false" class="hs-btn flex-1">Batal</button>
                    <button type="submit" :disabled="editLoading" class="hs-btn hs-btn-primary flex-1">
                        <span x-text="editLoading ? 'Menyimpan...' : 'Simpan'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="detailOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 p-3 sm:items-center sm:p-6" role="dialog" aria-modal="true" aria-labelledby="detail-modal-title" @click.self="detailOpen = false">
        <div class="hs-sheet max-h-[90dvh] w-full max-w-md overflow-y-auto p-5">
            <div class="flex items-center justify-between gap-3">
                <h2 id="detail-modal-title" class="text-base font-bold">Detail Stiker</h2>
                <button type="button" @click="detailOpen = false" class="hs-btn min-h-[38px] px-3 text-xs">Tutup</button>
            </div>
            <div x-show="detailLoading" class="mt-4 text-sm text-[var(--color-muted)]">Memuat detail...</div>
            <div x-show="!detailLoading && detailError" x-cloak role="alert" class="mt-4 rounded-lg px-3 py-2 text-xs font-medium" style="background-color: var(--color-warn-bg); color: var(--color-warn-text);" x-text="detailError"></div>
            <template x-if="!detailLoading && detailSticker">
                <div class="mt-4 space-y-3.5">
                    <div class="flex justify-center rounded-xl border border-[var(--color-line)] bg-[var(--color-bg)] p-4">
                        <img :src="detailSticker.image_url" :alt="detailSticker.title" class="h-44 w-44 object-contain">
                    </div>
                    <div>
                        <h3 class="text-lg font-bold" x-text="detailSticker.title"></h3>
                        <p class="text-xs text-[var(--color-muted)]">Pack <span class="text-[var(--color-ink)]" x-text="detailSticker.pack_name"></span> oleh <span class="text-[var(--color-ink)]" x-text="detailSticker.author_name"></span></p>
                        <p class="yg-mono mt-1 text-[11px] text-[var(--color-muted)] yg-tabular">ID #<span x-text="detailSticker.id"></span> / <span x-text="detailSticker.mime_type"></span> / <span x-text="formatBytes(detailSticker.file_size)"></span></p>
                    </div>
                    <div x-show="detailSticker.audio_url"><audio :src="detailSticker.audio_url" controls class="w-full"></audio></div>
                    <div class="grid grid-cols-3 gap-2 pt-1">
                        <a :href="detailSticker.image_url" :download="detailSticker.title + '.webp'" class="hs-btn hs-btn-primary text-xs">Unduh</a>
                        <button type="button" @click="openEditModal(detailSticker)" class="hs-btn text-xs">Ubah</button>
                        <button type="button" @click="openDeleteModal(detailSticker)" class="hs-btn text-xs text-[var(--color-danger)]">Hapus</button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <div x-show="sendOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 p-3 sm:items-center sm:p-6" role="dialog" aria-modal="true" aria-labelledby="send-modal-title" @click.self="sendOpen = false">
        <div class="hs-sheet w-full max-w-md p-5">
            <div class="flex items-center justify-between gap-3">
                <h2 id="send-modal-title" class="text-base font-bold">Kirim ke WhatsApp</h2>
                <button type="button" @click="sendOpen = false" class="hs-btn min-h-[38px] px-3 text-xs">Tutup</button>
            </div>
            <p class="mt-2 text-xs text-[var(--color-muted)]">Kirim stiker <span class="font-semibold text-[var(--color-ink)]" x-text="sendTarget?.title"></span> via worker <span class="yg-mono">ourin-baileys</span>.</p>
            <div x-show="sendSuccess" x-cloak class="mt-3 rounded-lg px-3 py-2 text-xs font-medium" style="background-color: var(--color-ok-bg); color: var(--color-ok-text);" x-text="sendSuccess"></div>
            <div x-show="sendError" x-cloak role="alert" class="mt-3 rounded-lg px-3 py-2 text-xs font-medium" style="background-color: var(--color-warn-bg); color: var(--color-warn-text);" x-text="sendError"></div>
            <form @submit.prevent="submitSendWhatsApp()" class="mt-4 space-y-3" novalidate>
                <div>
                    <label for="wa-phone" class="block text-xs font-semibold">Nomor WhatsApp Tujuan</label>
                    <input id="wa-phone" type="tel" x-model="sendPhone" placeholder="081234567890" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                    <p x-show="sendErrors.phone" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="sendErrors.phone?.[0]"></p>
                </div>
                <div class="flex gap-2">
                    <button type="button" @click="sendOpen = false" class="hs-btn flex-1">Batal</button>
                    <button type="submit" :disabled="sendLoading" class="hs-btn hs-btn-primary flex-1">
                        <span x-text="sendLoading ? 'Mengirim...' : 'Kirim'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="deleteOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-black/45 p-3 sm:items-center sm:p-6" role="dialog" aria-modal="true" aria-labelledby="delete-modal-title" @click.self="deleteOpen = false">
        <div class="hs-sheet w-full max-w-md p-5">
            <h2 id="delete-modal-title" class="text-base font-bold">Hapus Stiker Ini?</h2>
            <p class="mt-1.5 text-xs leading-relaxed text-[var(--color-muted)]">Stiker <span class="font-semibold text-[var(--color-ink)]" x-text="deleteTarget?.title"></span> beserta file gambar dan audionya akan dihapus permanen.</p>
            <div x-show="deleteError" x-cloak role="alert" class="mt-3 rounded-lg px-3 py-2 text-xs font-medium" style="background-color: var(--color-err-bg); color: var(--color-danger);" x-text="deleteError"></div>
            <div class="mt-5 flex gap-2">
                <button type="button" @click="deleteOpen = false" class="hs-btn flex-1">Batal</button>
                <button type="button" @click="confirmDelete()" :disabled="deleteLoading" class="hs-btn hs-btn-danger flex-1">
                    <span x-text="deleteLoading ? 'Menghapus...' : 'Ya, Hapus Permanen'"></span>
                </button>
            </div>
        </div>
    </div>
</body>
</html>
