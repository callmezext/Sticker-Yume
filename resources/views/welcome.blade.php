<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>YUME STICKER - Kirim media, dapat stiker WhatsApp</title>
    <meta name="description" content="Unggah gambar, GIF, atau video {{ $maxDurationSeconds ?? 10 }} detik dengan audio opsional atau rekaman VN. Dikonversi ke stiker WebP 512x512 siap pakai.">
    <script>window.__YUME_CONFIG__ = { maxDurationSeconds: {{ (int) ($maxDurationSeconds ?? 10) }}, botPhone: '{{ $botPhone ?? '6285713150253' }}' };</script>
    {{ \Illuminate\Support\Facades\Vite::fonts() }}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="yumeSticker()" @keydown.escape.window="closeAllModals()">
    <!-- Fullscreen Video Background (Landscape on desktop >=768px, Portrait on mobile <768px) + Neutral Scrim -->
    <div class="pointer-events-none fixed inset-0 -z-20 overflow-hidden bg-black" aria-hidden="true">
        <video
            src="/media/bg.mp4?v=3"
            autoplay
            muted
            loop
            playsinline
            preload="auto"
            class="hidden h-full w-full object-cover md:block"
        ></video>
        <video
            src="/media/bg-portrait.mp4?v=3"
            autoplay
            muted
            loop
            playsinline
            preload="auto"
            class="block h-full w-full object-cover md:hidden"
        ></video>
    </div>
    <div class="yg-video-scrim pointer-events-none fixed inset-0 -z-10" aria-hidden="true"></div>

    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 hs-btn hs-btn-primary">
        Lewati ke konten
    </a>

    <!-- Live Toast -->
    <div
        x-show="toast"
        x-cloak
        role="status"
        aria-live="polite"
        class="hs-dock fixed right-4 top-4 z-50 max-w-sm px-4 py-3 text-sm font-medium"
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

    <!-- Centered Single-Column Container (max-w-lg = 512px) -->
    <main id="main" class="mx-auto min-h-[100dvh] w-full max-w-lg overflow-x-hidden px-4 pb-36 pt-5 sm:pt-10">

        <!-- VIEW 1: BIKIN STIKER -->
        <section
            x-show="activeTab === 'studio'"
            :class="activeTab === 'studio' ? (slideDir === 'next' ? 'yg-tab-enter-next' : 'yg-tab-enter-prev') : ''"
        >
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

                <h1 class="yg-display mt-3 text-[min(1.65rem,6.8vw)] font-semibold leading-snug tracking-tight sm:mt-5 sm:text-[1.85rem]">
                    Unggah media, dapat stiker.
                </h1>
                <p class="mt-1.5 text-xs leading-relaxed text-[var(--color-muted)] sm:mt-2.5 sm:text-sm">
                    Pilih gambar, GIF, atau video maksimal <span x-text="maxDurationSeconds">{{ $maxDurationSeconds ?? 10 }}</span> detik. Tambahkan audio atau rekam VN langsung (opsional jika video sudah bersuara).
                </p>
            </div>

            <!-- Main Studio Card -->
            <div class="hs-card mt-4 p-4 sm:mt-7 sm:p-5">
                <form @submit.prevent="submitCreate()" class="space-y-3 sm:space-y-4" novalidate>
                        <div class="flex items-baseline justify-between gap-3">
                            <label for="st-image" class="text-sm font-semibold">Gambar, GIF, atau Video (maks <span x-text="maxDurationSeconds">{{ $maxDurationSeconds ?? 10 }}</span> dtk)</label>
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
                            <input
                                id="st-image"
                                type="file"
                                accept="image/png,image/jpeg,image/webp,image/gif,video/mp4,video/webm,video/quicktime"
                                @change="onMediaPicked($event)"
                                class="sr-only"
                                required
                            >
                            <label for="st-image" class="yg-choose group">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white transition-transform duration-200 group-hover:-translate-y-0.5">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                            <polyline points="17 8 12 3 7 8"/>
                                            <line x1="12" y1="3" x2="12" y2="15"/>
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-semibold text-white" x-text="mediaFile ? mediaFile.name : 'Pilih gambar, GIF, atau video'"></p>
                                        <p class="truncate text-[11px] text-[var(--color-muted)]" x-text="mediaFile ? formatBytes(mediaFile.size) : 'PNG, JPG, WebP, GIF, MP4, WebM, MOV'"></p>
                                    </div>
                                </div>
                                <span class="yg-choose-pill" x-text="mediaFile ? 'Ganti' : 'Choose File'"></span>
                            </label>
                            <p x-show="createErrors.image" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="createErrors.image?.[0]"></p>
                        </div>

                        <!-- Optional Audio: Choose File OR Record VN -->
                        <div class="space-y-2">
                            <div class="flex items-baseline justify-between gap-3">
                                <span class="text-sm font-semibold">Suara / VN (maks <span x-text="maxDurationSeconds">{{ $maxDurationSeconds ?? 10 }}</span> dtk)</span>
                                <span class="text-xs text-[var(--color-muted)]" x-text="mediaIsVideo ? 'Opsional (otomatis ambil audio video)' : 'Opsional'"></span>
                            </div>

                            <div class="grid grid-cols-2 gap-1 rounded-lg border border-[var(--color-line)] bg-[var(--color-bg)] p-1">
                                <button
                                    type="button"
                                    @click="audioMode = 'file'"
                                    class="min-h-[36px] rounded-md text-xs font-semibold transition"
                                    :class="audioMode === 'file' ? 'bg-[var(--color-surface2)] text-[var(--color-ink)]' : 'text-[var(--color-muted)]'"
                                >
                                    Pilih File Audio
                                </button>
                                <button
                                    type="button"
                                    @click="audioMode = 'vn'"
                                    class="min-h-[36px] rounded-md text-xs font-semibold transition"
                                    :class="audioMode === 'vn' ? 'bg-[var(--color-surface2)] text-[var(--color-ink)]' : 'text-[var(--color-muted)]'"
                                >
                                    Rekam VN
                                </button>
                            </div>

                            <div x-show="audioMode === 'file'">
                                <input
                                    id="st-audio"
                                    type="file"
                                    accept="audio/mpeg,audio/ogg,audio/wav,audio/mp4,audio/webm"
                                    @change="onAudioPicked($event)"
                                    class="sr-only"
                                >
                                <label for="st-audio" class="yg-choose group">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/15 text-white transition-transform duration-200 group-hover:scale-105">
                                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M9 18V5l12-2v13"/>
                                                <circle cx="6" cy="18" r="3"/>
                                                <circle cx="18" cy="16" r="3"/>
                                            </svg>
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-semibold text-white" x-text="audioFile ? audioFile.name : 'Pilih file suara / audio'"></p>
                                            <p class="truncate text-[11px] text-[var(--color-muted)]" x-text="audioFile ? formatBytes(audioFile.size) : 'MP3, OGG, WAV, M4A, WebM (maks ' + maxDurationSeconds + ' dtk)'"></p>
                                        </div>
                                    </div>
                                    <span class="yg-choose-pill" x-text="audioFile ? 'Ganti' : 'Choose Audio'"></span>
                                </label>
                            </div>

                            <div x-show="audioMode === 'vn'" x-cloak class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="toggleVnRecording()"
                                    class="hs-btn flex-1 text-xs"
                                    :class="vnRecording ? 'hs-btn-danger' : ''"
                                >
                                    <span x-text="vnRecording ? 'Hentikan Rekaman (' + (vnElapsedMs / 1000).toFixed(1) + 's / ' + maxDurationSeconds.toFixed(1) + 's)' : 'Mulai Rekam VN (maks ' + maxDurationSeconds + ' detik)'"></span>
                                </button>
                                <button
                                    x-show="audioFile && !vnRecording"
                                    type="button"
                                    @click="clearAudio()"
                                    class="hs-btn text-xs"
                                >
                                    Reset
                                </button>
                            </div>

                            <p x-show="createErrors.audio" x-cloak class="text-xs font-medium text-[var(--color-danger)]" x-text="createErrors.audio?.[0]"></p>
                            <p x-show="createForm.audio_duration_ms" x-cloak class="text-xs text-[var(--color-muted)] yg-tabular">
                                Audio siap (<span x-text="(createForm.audio_duration_ms / 1000).toFixed(1) + ' detik'"></span>)
                                <button type="button" @click="clearAudio()" class="ml-2 underline">Hapus audio</button>
                            </p>
                        </div>

                        <!-- Live Media + Audio Preview + Trim Depan/Belakang -->
                        <div x-show="mediaPreviewUrl || audioPreviewUrl" x-cloak class="space-y-3 rounded-lg border border-[var(--color-line)] bg-[var(--color-bg)] p-3">
                            <div class="flex items-center gap-3">
                                <template x-if="mediaPreviewUrl && !mediaIsVideo">
                                    <img :src="mediaPreviewUrl" alt="Preview stiker" class="h-16 w-16 shrink-0 rounded object-contain">
                                </template>
                                <template x-if="mediaPreviewUrl && mediaIsVideo">
                                    <video x-ref="studioVideoPreview" :src="mediaPreviewUrl" @timeupdate="onPreviewTimeUpdate('media', $event)" muted autoplay loop playsinline class="h-16 w-16 shrink-0 rounded object-cover"></video>
                                </template>
                                <div class="min-w-0 flex-1 space-y-1.5">
                                    <p class="text-xs text-[var(--color-muted)]" x-text="mediaIsVideo ? 'Video akan dikonversi ke WebP animasi 512x512.' : 'Gambar akan dikonversi ke WebP 512x512.'"></p>
                                    <audio x-ref="studioAudioPreview" x-show="audioPreviewUrl" :src="audioPreviewUrl" @timeupdate="onPreviewTimeUpdate('audio', $event)" controls class="h-8 w-full"></audio>
                                </div>
                            </div>

                            <!-- Video Trim Controls -->
                            <div x-show="mediaIsVideo && mediaDurationMs > 0" x-cloak class="space-y-2 border-t border-[var(--color-line)] pt-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-semibold">Potong Video (Depan &amp; Belakang)</span>
                                    <span class="yg-mono text-[11px] text-[var(--color-muted)]" x-text="formatTrimTime(mediaStartMs) + ' – ' + formatTrimTime(mediaEndMs) + ' (' + ((mediaEndMs - mediaStartMs) / 1000).toFixed(1) + ' / ' + maxDurationSeconds + ' dtk)'"></span>
                                </div>
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <div class="space-y-1">
                                        <div class="flex items-center justify-between text-[11px] text-[var(--color-muted)]">
                                            <label for="vid-trim-start">Mulai (depan)</label>
                                            <input type="number" step="0.1" min="0" :max="Math.max(0, (mediaDurationMs - 200) / 1000).toFixed(1)" :value="(mediaStartMs / 1000).toFixed(1)" @change="setTrimSeconds('media', 'start', $event.target.value)" class="hs-input yg-mono w-16 px-1.5 py-0.5 text-right text-[11px]">
                                        </div>
                                        <input id="vid-trim-start" type="range" min="0" :max="Math.max(0, mediaDurationMs - 200)" step="100" :value="mediaStartMs" @input="updateTrim('media', 'start', $event.target.value)" class="w-full accent-[var(--color-ink)]">
                                    </div>
                                    <div class="space-y-1">
                                        <div class="flex items-center justify-between text-[11px] text-[var(--color-muted)]">
                                            <label for="vid-trim-end">Selesai (belakang)</label>
                                            <input type="number" step="0.1" min="0.2" :max="(mediaDurationMs / 1000).toFixed(1)" :value="(mediaEndMs / 1000).toFixed(1)" @change="setTrimSeconds('media', 'end', $event.target.value)" class="hs-input yg-mono w-16 px-1.5 py-0.5 text-right text-[11px]">
                                        </div>
                                        <input id="vid-trim-end" type="range" :min="Math.min(200, mediaDurationMs)" :max="mediaDurationMs" step="100" :value="mediaEndMs" @input="updateTrim('media', 'end', $event.target.value)" class="w-full accent-[var(--color-ink)]">
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="previewTrim('media')" class="hs-btn px-2.5 py-1 text-[11px]">Preview Potongan Video</button>
                                    <button type="button" @click="resetTrim('media')" class="text-[11px] text-[var(--color-muted)] underline">Reset</button>
                                </div>
                                <p x-show="createErrors.media_end_ms" x-cloak class="text-xs font-medium text-[var(--color-danger)]" x-text="createErrors.media_end_ms?.[0]"></p>
                            </div>

                            <!-- Audio Trim Controls -->
                            <div x-show="audioPreviewUrl && audioDurationTotalMs > 0" x-cloak class="space-y-2 border-t border-[var(--color-line)] pt-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-semibold">Potong Suara / Audio (Depan &amp; Belakang)</span>
                                    <span class="yg-mono text-[11px] text-[var(--color-muted)]" x-text="formatTrimTime(audioStartMs) + ' – ' + formatTrimTime(audioEndMs) + ' (' + ((audioEndMs - audioStartMs) / 1000).toFixed(1) + ' / ' + maxDurationSeconds + ' dtk)'"></span>
                                </div>
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <div class="space-y-1">
                                        <div class="flex items-center justify-between text-[11px] text-[var(--color-muted)]">
                                            <label for="aud-trim-start">Mulai (depan)</label>
                                            <input type="number" step="0.1" min="0" :max="Math.max(0, (audioDurationTotalMs - 200) / 1000).toFixed(1)" :value="(audioStartMs / 1000).toFixed(1)" @change="setTrimSeconds('audio', 'start', $event.target.value)" class="hs-input yg-mono w-16 px-1.5 py-0.5 text-right text-[11px]">
                                        </div>
                                        <input id="aud-trim-start" type="range" min="0" :max="Math.max(0, audioDurationTotalMs - 200)" step="100" :value="audioStartMs" @input="updateTrim('audio', 'start', $event.target.value)" class="w-full accent-[var(--color-ink)]">
                                    </div>
                                    <div class="space-y-1">
                                        <div class="flex items-center justify-between text-[11px] text-[var(--color-muted)]">
                                            <label for="aud-trim-end">Selesai (belakang)</label>
                                            <input type="number" step="0.1" min="0.2" :max="(audioDurationTotalMs / 1000).toFixed(1)" :value="(audioEndMs / 1000).toFixed(1)" @change="setTrimSeconds('audio', 'end', $event.target.value)" class="hs-input yg-mono w-16 px-1.5 py-0.5 text-right text-[11px]">
                                        </div>
                                        <input id="aud-trim-end" type="range" :min="Math.min(200, audioDurationTotalMs)" :max="audioDurationTotalMs" step="100" :value="audioEndMs" @input="updateTrim('audio', 'end', $event.target.value)" class="w-full accent-[var(--color-ink)]">
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="previewTrim('audio')" class="hs-btn px-2.5 py-1 text-[11px]">Putar Potongan Audio</button>
                                    <button type="button" @click="resetTrim('audio')" class="text-[11px] text-[var(--color-muted)] underline">Reset</button>
                                </div>
                                <p x-show="createErrors.audio_end_ms" x-cloak class="text-xs font-medium text-[var(--color-danger)]" x-text="createErrors.audio_end_ms?.[0]"></p>
                            </div>
                        </div>

                        <div>
                            <label for="st-title" class="block text-sm font-semibold">Judul stiker</label>
                            <input id="st-title" type="text" x-model="createForm.title" placeholder="Kucing kaget" class="hs-input mt-1.5 w-full min-h-[44px] px-3 py-2 text-sm" required>
                            <p x-show="createErrors.title" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="createErrors.title?.[0]"></p>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="st-pack" class="block text-sm font-semibold">Author / Nama Pack</label>
                                <input id="st-pack" type="text" x-model="createForm.pack_name" placeholder="Nama Anda / Nama pack" class="hs-input mt-1.5 w-full min-h-[44px] px-3 py-2 text-sm" required>
                                <p x-show="createErrors.pack_name" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="createErrors.pack_name?.[0]"></p>
                            </div>
                            <div>
                                <label for="st-author" class="block text-sm font-semibold">Watermark Author</label>
                                <input id="st-author" type="text" x-model="createForm.author_name" :readonly="!isAdmin()" :class="!isAdmin() ? 'opacity-75 cursor-not-allowed' : ''" placeholder="https://sticker.yume.tech" class="hs-input yg-mono mt-1.5 w-full min-h-[44px] px-3 py-2 text-xs" required>
                                <p x-show="!isAdmin()" class="mt-1 text-[11px] text-[var(--color-muted)]">
                                    Dilarang menghilangkan watermark. Ingin ubah?
                                    <a :href="adminWatermarkChatUrl()" target="_blank" rel="noopener" class="font-semibold text-[var(--color-ink)] underline">Chat Admin</a>
                                </p>
                                <p x-show="createErrors.author_name" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="createErrors.author_name?.[0]"></p>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <span class="block text-xs font-semibold">Ukuran Stiker</span>
                            <div class="grid grid-cols-2 gap-1.5 rounded-lg border border-[var(--color-line)] bg-[var(--color-bg)] p-1">
                                <button
                                    type="button"
                                    @click="setAspectMode('square')"
                                    class="min-h-[36px] rounded-md text-xs font-semibold transition"
                                    :class="createForm.aspect_mode === 'square' ? 'bg-white/90 text-[#111114]' : 'text-[var(--color-muted)]'"
                                >
                                    1:1 (512x512)
                                </button>
                                <button
                                    type="button"
                                    @click="setAspectMode('original')"
                                    class="min-h-[36px] rounded-md text-xs font-semibold transition"
                                    :class="createForm.aspect_mode === 'original' ? 'bg-white/90 text-[#111114]' : 'text-[var(--color-muted)]'"
                                >
                                    Ukuran Asli
                                </button>
                            </div>
                        </div>

                        <label x-show="token" class="flex cursor-pointer items-center gap-2 text-xs text-[var(--color-muted)]">
                            <input type="checkbox" x-model="createForm.is_public" class="h-4 w-4 accent-[var(--color-accent)]">
                            <span>Tampilkan di galeri publik</span>
                        </label>

                        <button type="submit" :disabled="createLoading" class="hs-btn hs-btn-primary w-full">
                            <span x-text="createLoading ? 'Sedang memproses...' : (token ? 'Buat & simpan stiker' : 'Buat stiker sekarang')"></span>
                        </button>
                    </form>

                <div
                    x-show="!token"
                    class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-[var(--color-line)] pt-2.5 text-[11px]"
                >
                    <span class="text-[var(--color-muted)]">Mode Tamu: buat, unduh, &amp; kirim WA tanpa login.</span>
                    <button type="button" @click="switchTab('account')" class="font-semibold text-white underline underline-offset-2">
                        Masuk untuk simpan
                    </button>
                </div>
            </div>

            <!-- Guest Result Card -->
            <div x-show="guestResult" x-cloak class="hs-card mt-5 p-5 space-y-3.5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold">Hasil Stiker Anda</h2>
                    <span class="yg-mono rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase" style="background-color: var(--color-ok-bg); color: var(--color-ok-text);" x-text="guestResult?.sticker_type"></span>
                </div>
                <div class="flex items-center gap-4">
                    <div class="flex h-24 w-24 shrink-0 items-center justify-center rounded-xl border border-[var(--color-line)] bg-[var(--color-bg)] p-2">
                        <img :src="guestResult?.image_url" :alt="guestResult?.title" class="h-full w-full object-contain">
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold" x-text="guestResult?.title"></p>
                        <p class="truncate text-xs text-[var(--color-muted)]">Author: <span class="text-[var(--color-ink)]" x-text="guestResult?.pack_name"></span> · <span class="yg-mono text-[11px]" x-text="guestResult?.author_name"></span></p>
                        <p class="mt-0.5 text-[11px] text-[var(--color-muted)] yg-tabular" x-text="formatBytes(guestResult?.file_size)"></p>
                    </div>
                </div>
                <div x-show="guestResult?.audio_url">
                    <audio :src="guestResult?.audio_url" controls class="h-9 w-full"></audio>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a :href="guestResult?.image_url" :download="(guestResult?.title || 'sticker') + '.webp'" class="hs-btn hs-btn-primary flex-1 text-xs">Unduh .webp</a>
                    <button type="button" @click="openSendModal(guestResult)" class="hs-btn flex-1 text-xs">Kirim ke WA</button>
                </div>
            </div>

            <!-- Local Device Guest Stickers History (Persistent in localStorage) -->
            <div x-show="!token && guestStickers.length > 0" x-cloak class="hs-card mt-5 p-4 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold">Tersimpan di Perangkat (<span class="yg-tabular" x-text="guestStickers.length"></span>)</h2>
                    <span class="text-[11px] text-[var(--color-muted)]">Lokal</span>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <template x-for="(gst, gIdx) in guestStickers" :key="'gst-' + gIdx + '-' + gst.image_url">
                        <div class="relative rounded-xl border border-[var(--color-line)] bg-[var(--color-bg)] p-2 text-center">
                            <button
                                type="button"
                                @click="removeGuestSticker(gIdx)"
                                aria-label="Hapus dari riwayat perangkat"
                                class="absolute right-1 top-1 flex h-5 w-5 items-center justify-center rounded-full bg-black/45 text-[10px] text-white hover:bg-black/70"
                            >&times;</button>
                            <img :src="gst.image_url" :alt="gst.title" class="mx-auto h-14 w-14 object-contain">
                            <p class="mt-1 truncate text-[11px] font-medium" x-text="gst.title"></p>
                            <div class="mt-1.5 flex gap-1">
                                <a :href="gst.image_url" :download="(gst.title || 'sticker') + '.webp'" class="hs-btn min-h-[28px] flex-1 px-1 py-0.5 text-[10px]">Unduh</a>
                                <button type="button" @click="openSendModal(gst)" class="hs-btn min-h-[28px] flex-1 px-1 py-0.5 text-[10px]">WA</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Cara Pakainya -->
            <div class="hs-card mt-6 p-5">
                <h2 class="text-sm font-semibold">Cara pakainya</h2>
                <ol class="mt-3 space-y-2.5 text-sm text-[var(--color-muted)]">
                    <li class="flex gap-2.5">
                        <span class="yg-mono text-xs font-semibold text-[var(--color-ink)]">1.</span>
                        <span>Pilih gambar, GIF, atau video <span x-text="maxDurationSeconds">{{ $maxDurationSeconds ?? 10 }}</span> detik, lalu tambahkan audio atau rekam VN langsung (bisa tanpa login).</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="yg-mono text-xs font-semibold text-[var(--color-ink)]">2.</span>
                        <span>Unduh hasil .webp secara langsung, atau masuk di tab Akun untuk menyimpan ke galeri global.</span>
                    </li>
                    <li class="flex gap-2.5">
                        <span class="yg-mono text-xs font-semibold text-[var(--color-ink)]">3.</span>
                        <span>Tautkan WhatsApp atau klik Ambil di WA untuk mengirim stiker dan stiker bersuara langsung ke chat Anda.</span>
                    </li>
                </ol>
            </div>

            <!-- Latest Gallery Strip -->
            <div x-show="stickers.length > 0" x-cloak class="hs-card mt-6 p-5">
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
        <section
            x-show="activeTab === 'gallery'"
            x-cloak
            :class="activeTab === 'gallery' ? (slideDir === 'next' ? 'yg-tab-enter-next' : 'yg-tab-enter-prev') : ''"
            class="space-y-5"
        >
            <div>
                <h1 class="yg-display text-[min(1.75rem,7.2vw)] font-semibold leading-snug tracking-tight" x-text="t('gallery_title')">Galeri stiker</h1>
                <p class="mt-1.5 text-sm text-[var(--color-muted)]" x-text="t('gallery_sub')">Putar audio, unduh .webp, ubah metadata, atau kirim ke WhatsApp.</p>
            </div>

            <div class="hs-card p-4 space-y-3">
                <div x-show="token" class="flex gap-2">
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

            <div x-show="stickersLoading" x-cloak class="hs-card p-5">
                <p class="text-sm text-[var(--color-muted)]">Memuat galeri stiker...</p>
            </div>

            <div x-show="!stickersLoading && stickersError" x-cloak role="alert" class="hs-card p-5">
                <p class="text-sm font-medium text-[var(--color-danger)]" x-text="'HTTP ' + (stickersErrorStatus || 'ERR') + ': ' + stickersError"></p>
                <button type="button" @click="fetchStickers()" class="hs-btn hs-btn-primary mt-3">Muat ulang</button>
            </div>

            <div x-show="!stickersLoading && !stickersError && stickers.length === 0" x-cloak class="hs-card p-5">
                <p class="text-sm font-semibold">Belum ada stiker</p>
                <p class="mt-1 text-xs text-[var(--color-muted)]">Buat stiker pertama Anda di tab Bikin stiker.</p>
                <div class="mt-3 flex gap-2">
                    <button x-show="searchQuery.trim() || filterType" type="button" @click="searchQuery = ''; filterType = ''; filterMine = false; fetchStickers();" class="hs-btn text-xs">Reset filter</button>
                    <button type="button" @click="switchTab('studio')" class="hs-btn hs-btn-primary text-xs">Bikin stiker</button>
                </div>
            </div>

            <div x-show="!stickersLoading && !stickersError && stickers.length > 0" x-cloak class="grid grid-cols-3 gap-2.5 sm:grid-cols-4">
                <template x-for="sticker in stickers" :key="sticker.id">
                    <article
                        @click="inspectSticker(sticker)"
                        @keydown.enter.prevent="inspectSticker(sticker)"
                        tabindex="0"
                        role="button"
                        :aria-label="'Lihat dan ambil stiker ' + sticker.title"
                        class="hs-card group relative flex cursor-pointer flex-col items-center p-2 transition hover:border-[var(--color-accent)] focus:outline-none focus:ring-2 focus:ring-[var(--color-accent)]"
                    >
                        <div class="relative flex aspect-square w-full items-center justify-center rounded-lg bg-[var(--color-bg)] p-1.5">
                            <img :src="sticker.image_url" :alt="sticker.title" class="h-full w-full object-contain" loading="lazy">

                            <span
                                x-show="!sticker.is_public"
                                class="absolute left-1.5 top-1.5 rounded px-1.5 py-0.5 text-[9px] font-semibold"
                                style="background-color: var(--color-warn-bg); color: var(--color-warn-text);"
                            >Privat</span>

                            <button
                                x-show="sticker.audio_url"
                                type="button"
                                @click.stop="toggleStickerAudio(sticker)"
                                :aria-label="playingStickerId === sticker.id ? 'Hentikan suara ' + sticker.title : 'Putar suara ' + sticker.title"
                                class="absolute right-1.5 top-1.5 flex h-7 w-7 items-center justify-center rounded-full border backdrop-blur-sm transition"
                                :class="playingStickerId === sticker.id
                                    ? 'border-[var(--color-accent)] bg-[var(--color-accent)]/85 text-[var(--color-on-accent)]'
                                    : 'border-white/25 bg-black/45 text-white hover:bg-black/65'"
                            >
                                <svg x-show="playingStickerId !== sticker.id" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
                                    <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
                                </svg>
                                <svg x-show="playingStickerId === sticker.id" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5" fill="currentColor"/>
                                    <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
                                    <path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>
                                </svg>
                            </button>
                        </div>

                        <p class="mt-1.5 w-full truncate text-center text-[11px] font-medium text-[var(--color-ink)]" x-text="sticker.title"></p>
                    </article>
                </template>
            </div>
        </section>

        <!-- VIEW 3: AKUN (Simplified Auth + User Dashboard) -->
        <section
            x-show="activeTab === 'account'"
            x-cloak
            :class="activeTab === 'account' ? (slideDir === 'next' ? 'yg-tab-enter-next' : 'yg-tab-enter-prev') : ''"
            class="space-y-5"
        >
            <div>
                <h1 class="yg-display text-[min(1.75rem,7.2vw)] font-semibold leading-snug tracking-tight" x-text="token ? t('account_title') : t('account_login_title')"></h1>
                <p class="mt-1.5 text-sm text-[var(--color-muted)]" x-text="token ? t('account_sub') : t('account_login_sub')"></p>
            </div>

            <div class="hs-card p-5">
                <template x-if="!token">
                    <div class="space-y-4">
                        <button type="button" @click="loginWithGoogle()" :disabled="authLoading || !firebaseReady" class="hs-btn w-full">
                            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.51h6.47a5.54 5.54 0 0 1-2.4 3.63v3h3.88c2.27-2.09 3.54-5.17 3.54-8.87Z"/>
                                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.9l-3.88-3c-1.07.72-2.45 1.15-4.05 1.15-3.12 0-5.76-2.1-6.7-4.93H1.3v3.09A12 12 0 0 0 12 24Z"/>
                                <path fill="#FBBC05" d="M5.3 14.32a7.2 7.2 0 0 1 0-4.64V6.59H1.3a12 12 0 0 0 0 10.82l4-3.09Z"/>
                                <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.3 6.59l4 3.09c.94-2.83 3.58-4.93 6.7-4.93Z"/>
                            </svg>
                            <span>Lanjutkan dengan Google</span>
                        </button>

                        <div class="grid grid-cols-2 gap-1 rounded-lg border border-[var(--color-line)] bg-[var(--color-bg)] p-1" role="tablist" aria-label="Metode autentikasi">
                            <button type="button" role="tab" :aria-selected="authTab === 'login'" @click="authTab = 'login'; authError = ''; authErrors = {}; authSuccess = '';" class="min-h-[40px] rounded-md text-xs font-semibold transition" :class="authTab === 'login' ? 'bg-[var(--color-accent)] text-[var(--color-on-accent)]' : 'text-[var(--color-muted)]'">Masuk</button>
                            <button type="button" role="tab" :aria-selected="authTab === 'register'" @click="authTab = 'register'; authError = ''; authErrors = {}; authSuccess = '';" class="min-h-[40px] rounded-md text-xs font-semibold transition" :class="authTab === 'register' ? 'bg-[var(--color-accent)] text-[var(--color-on-accent)]' : 'text-[var(--color-muted)]'">Daftar</button>
                        </div>

                        <div x-show="authSuccess" x-cloak class="rounded-lg px-3 py-2 text-xs font-medium" style="background-color: var(--color-ok-bg); color: var(--color-ok-text);" x-text="authSuccess"></div>
                        <div x-show="authError" x-cloak role="alert" class="rounded-lg px-3 py-2 text-xs font-medium" style="background-color: var(--color-err-bg); color: var(--color-danger);" x-text="authError"></div>

                        <div x-show="authTab === 'login'" class="space-y-3">
                            <form x-show="!showLoginOtp" @submit.prevent="submitLogin()" class="space-y-3" novalidate>
                                <div>
                                    <label for="login-email" class="block text-xs font-semibold">Email</label>
                                    <input id="login-email" type="email" autocomplete="email" x-model="loginForm.email" placeholder="email@example.com" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                                    <p x-show="authErrors.email" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="authErrors.email?.[0]"></p>
                                </div>
                                <div>
                                    <label for="login-password" class="block text-xs font-semibold">Password</label>
                                    <input id="login-password" type="password" autocomplete="current-password" x-model="loginForm.password" placeholder="Masukkan password" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                                    <p x-show="authErrors.password" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="authErrors.password?.[0]"></p>
                                </div>
                                <button type="submit" :disabled="authLoading" class="hs-btn hs-btn-primary w-full">
                                    <span x-text="authLoading ? 'Memverifikasi...' : 'Masuk'"></span>
                                </button>
                            </form>

                            <div x-show="showLoginOtp" x-cloak class="space-y-3">
                                <div class="grid grid-cols-2 gap-1 rounded-lg border border-[var(--color-line)] bg-[var(--color-bg)] p-1">
                                    <button type="button" @click="otpChannel = 'email'; authError = ''; authSuccess = '';" class="min-h-[36px] rounded-md text-xs font-semibold transition" :class="otpChannel === 'email' ? 'bg-[var(--color-surface2)] text-[var(--color-ink)]' : 'text-[var(--color-muted)]'">Email OTP</button>
                                    <button type="button" @click="otpChannel = 'phone'; authError = ''; authSuccess = '';" class="min-h-[36px] rounded-md text-xs font-semibold transition" :class="otpChannel === 'phone' ? 'bg-[var(--color-surface2)] text-[var(--color-ink)]' : 'text-[var(--color-muted)]'">SMS HP</button>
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
                                        <button type="button" @click="requestEmailOtp()" class="text-xs font-medium text-[var(--color-accent-text)] underline">Kirim ulang kode</button>
                                    </div>
                                    <button type="submit" :disabled="authLoading" class="hs-btn hs-btn-primary w-full">
                                        <span x-text="authLoading ? 'Memproses...' : (emailOtpForm.sent ? 'Verifikasi &amp; Masuk' : 'Kirim Kode OTP')"></span>
                                    </button>
                                </form>

                                <form x-show="otpChannel === 'phone'" x-cloak @submit.prevent="phoneOtpForm.sent ? verifyPhoneOtp() : requestPhoneOtp()" class="space-y-3" novalidate>
                                    <div>
                                        <label for="otp-phone" class="block text-xs font-semibold">Nomor HP (+62)</label>
                                        <input id="otp-phone" type="tel" x-model="phoneOtpForm.phone" placeholder="+6281234567890" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                                    </div>
                                    <div x-show="phoneOtpForm.sent" x-cloak>
                                        <label for="otp-sms-code" class="block text-xs font-semibold">Kode OTP SMS</label>
                                        <input id="otp-sms-code" type="text" inputmode="numeric" maxlength="6" x-model="phoneOtpForm.code" placeholder="123456" class="hs-input yg-mono mt-1 w-full min-h-[44px] px-3 py-2 text-sm tracking-widest" required>
                                    </div>
                                    <div id="firebase-recaptcha-container"></div>
                                    <button type="submit" :disabled="authLoading || !firebaseReady" class="hs-btn hs-btn-primary w-full">
                                        <span x-text="authLoading ? 'Memproses...' : (phoneOtpForm.sent ? 'Verifikasi &amp; Masuk' : 'Kirim OTP SMS')"></span>
                                    </button>
                                </form>
                            </div>

                            <div class="pt-1 text-center">
                                <button type="button" @click="showLoginOtp = !showLoginOtp; authError = ''; authErrors = {}; authSuccess = '';" class="text-xs font-semibold text-[var(--color-accent-text)] underline underline-offset-2" x-text="showLoginOtp ? 'Kembali ke Email &amp; Password' : 'Atau masuk cepat via OTP Email / SMS'"></button>
                            </div>
                        </div>

                        <form x-show="authTab === 'register'" x-cloak @submit.prevent="submitRegisterWithOtp()" class="space-y-3" novalidate>
                            <div>
                                <label for="reg-email" class="block text-xs font-semibold">Email</label>
                                <div class="mt-1 flex gap-2">
                                    <input id="reg-email" type="email" autocomplete="email" x-model="registerForm.email" placeholder="email@example.com" class="hs-input min-h-[44px] flex-1 px-3 py-2 text-sm" required>
                                    <button type="button" @click="requestRegisterOtp()" :disabled="authLoading || !registerForm.email" class="hs-btn shrink-0 text-xs">
                                        <span x-text="registerForm.otpSent ? 'Kirim Ulang' : 'Kirim OTP'"></span>
                                    </button>
                                </div>
                                <p x-show="authErrors.email" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="authErrors.email?.[0]"></p>
                            </div>
                            <div>
                                <label for="reg-otp" class="block text-xs font-semibold">Kode OTP Email (6 Digit)</label>
                                <input id="reg-otp" type="text" inputmode="numeric" maxlength="6" x-model="registerForm.code" placeholder="Masukkan kode OTP dari email" class="hs-input yg-mono mt-1 w-full min-h-[44px] px-3 py-2 text-sm tracking-widest" required>
                                <p x-show="authErrors.code" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="authErrors.code?.[0]"></p>
                            </div>
                            <div>
                                <label for="reg-password" class="block text-xs font-semibold">Password</label>
                                <input id="reg-password" type="password" autocomplete="new-password" x-model="registerForm.password" placeholder="Min. 8 karakter" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                                <p x-show="authErrors.password" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="authErrors.password?.[0]"></p>
                            </div>
                            <button type="submit" :disabled="authLoading" class="hs-btn hs-btn-primary w-full">
                                <span x-text="authLoading ? 'Memverifikasi...' : 'Konfirmasi &amp; Daftar'"></span>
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
                                <div class="flex items-center gap-2">
                                    <p class="truncate text-base font-semibold" x-text="user?.name || 'Pengguna Aktif'"></p>
                                    <span
                                        class="yg-mono rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase"
                                        :style="isAdmin()
                                            ? 'background-color: var(--color-ok-bg); color: var(--color-ok-text);'
                                            : 'background-color: var(--color-surface2); color: var(--color-muted);'"
                                        x-text="user?.role || 'user'"
                                    ></span>
                                </div>
                                <p class="truncate text-xs text-[var(--color-muted)]">
                                    <span x-text="user?.email || user?.phone_number"></span>
                                    <span class="yg-mono ml-1" x-text="'(' + (user?.auth_provider || 'local') + ')'"></span>
                                </p>
                            </div>
                        </div>

                        <div class="rounded-lg border border-[var(--color-line)] bg-[var(--color-bg)] p-3 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold">Tautan WhatsApp Permanen</span>
                                <span
                                    class="yg-mono rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase"
                                    :style="waLinkInfo.whatsapp_linked
                                        ? 'background-color: var(--color-ok-bg); color: var(--color-ok-text);'
                                        : 'background-color: var(--color-warn-bg); color: var(--color-warn-text);'"
                                    x-text="waLinkInfo.whatsapp_linked ? 'Tertaut' : 'Belum tertaut'"
                                ></span>
                            </div>
                            <p class="text-xs text-[var(--color-muted)]">
                                Klik tombol di bawah untuk membuka WhatsApp dan kirim kode <span class="yg-mono font-semibold text-[var(--color-ink)]" x-text="'LINK ' + (waLinkInfo.link_code || '...')"></span> ke bot agar stiker bisa langsung dikirim ke WA Anda selamanya.
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <a
                                    x-show="waLinkInfo.wa_link_url"
                                    :href="waLinkInfo.wa_link_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="hs-btn hs-btn-primary flex-1 text-xs"
                                >
                                    Tautkan via WhatsApp
                                </a>
                                <button type="button" @click="fetchWaLinkCode()" class="hs-btn text-xs">Cek Status</button>
                            </div>
                        </div>

                        <div class="rounded-lg border border-[var(--color-line)] bg-[var(--color-bg)] p-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-[var(--color-muted)]">Bearer Token API</span>
                                <div class="flex gap-3">
                                    <button type="button" @click="showFullToken = !showFullToken" class="text-xs font-semibold text-[var(--color-accent-text)] underline" x-text="showFullToken ? 'Sembunyikan' : 'Tampilkan'"></button>
                                    <button type="button" @click="copyToken()" class="text-xs font-semibold text-[var(--color-accent-text)] underline" x-text="copiedToken ? 'Tersalin' : 'Salin'"></button>
                                </div>
                            </div>
                            <p class="yg-mono mt-1.5 break-all text-xs" x-text="maskedToken()"></p>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <button x-show="isAdmin()" type="button" @click="activeTab = 'admin'; fetchAdminBot();" class="hs-btn hs-btn-primary flex-1 text-xs">Buka Panel Admin</button>
                            <button type="button" @click="checkProfile()" class="hs-btn flex-1 text-xs">Cek Profil</button>
                            <button type="button" @click="logout()" class="hs-btn flex-1 text-xs text-[var(--color-danger)]">Keluar</button>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Compact Language Setting -->
            <div class="hs-card flex items-center justify-between gap-3 px-4 py-3">
                <span class="text-xs font-semibold" x-text="t('lang_title')">Pengaturan Bahasa</span>
                <div class="flex gap-1.5">
                    <button
                        type="button"
                        @click="setLang('id')"
                        class="min-h-[34px] rounded-lg border px-3 text-xs font-semibold transition"
                        :class="lang === 'id' ? 'border-white/90 bg-white/90 text-[#111114]' : 'border-white/25 bg-white/10 text-[var(--color-muted)]'"
                    >
                        ID
                    </button>
                    <button
                        type="button"
                        @click="setLang('en')"
                        class="min-h-[34px] rounded-lg border px-3 text-xs font-semibold transition"
                        :class="lang === 'en' ? 'border-white/90 bg-white/90 text-[#111114]' : 'border-white/25 bg-white/10 text-[var(--color-muted)]'"
                    >
                        EN
                    </button>
                </div>
            </div>
        </section>

        <!-- VIEW 4: DONASI -->
        <section
            x-show="activeTab === 'donate'"
            x-cloak
            :class="activeTab === 'donate' ? (slideDir === 'next' ? 'yg-tab-enter-next' : 'yg-tab-enter-prev') : ''"
            class="space-y-5"
        >
            <div>
                <h1 class="yg-display text-[min(1.75rem,7.2vw)] font-semibold leading-snug tracking-tight" x-text="t('donate_title')">Dukung Developer (Saweria)</h1>
                <p class="mt-1.5 text-sm text-[var(--color-muted)]" x-text="t('donate_sub')">Suka dengan YUME STICKER? Dukung biaya server &amp; pengembangan bot lewat Saweria.</p>
            </div>

            <div class="hs-card p-5 space-y-4">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-white/30 bg-white/15 text-white">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold">Saweria - Guntur Afandy</p>
                        <p class="yg-mono truncate text-xs text-[var(--color-muted)]">{{ config('services.saweria.url') }}</p>
                    </div>
                </div>
                <p class="text-xs leading-relaxed text-[var(--color-muted)]">
                    Dukungan Anda membantu menjaga server studio WebP/Audio dan bot WhatsApp tetap aktif 24 jam tanpa iklan.
                </p>
                <a
                    href="{{ config('services.saweria.url') }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="hs-btn hs-btn-primary w-full text-xs"
                    x-text="t('donate_btn')"
                >
                    Donasi via Saweria
                </a>
            </div>
        </section>

        <!-- VIEW 5: ADMIN BOT DASHBOARD (role === 'admin', gunturafandy5@gmail.com) -->
        <section
            x-show="activeTab === 'admin' && isAdmin()"
            x-cloak
            :class="activeTab === 'admin' ? (slideDir === 'next' ? 'yg-tab-enter-next' : 'yg-tab-enter-prev') : ''"
            class="space-y-5"
        >
            <div>
                <h1 class="yg-display text-[min(1.75rem,7.2vw)] font-semibold leading-snug tracking-tight">Dashboard Admin Bot</h1>
                <p class="mt-1.5 text-sm text-[var(--color-muted)]">Nyalakan/matikan bot WhatsApp (<span class="yg-mono">ourin-baileys</span>), atur worker URL, dan kelola batas studio.</p>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="hs-card p-4">
                    <p class="text-xs text-[var(--color-muted)]">Total Pengguna</p>
                    <p class="yg-display yg-tabular mt-1 text-2xl font-bold" x-text="adminStats.total_users"></p>
                </div>
                <div class="hs-card p-4">
                    <p class="text-xs text-[var(--color-muted)]">Total Stiker</p>
                    <p class="yg-display yg-tabular mt-1 text-2xl font-bold" x-text="adminStats.total_stickers"></p>
                </div>
            </div>

            <div class="hs-card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold">Status Bot WhatsApp</p>
                        <p class="text-xs text-[var(--color-muted)]">
                            Status koneksi: <span class="yg-mono font-semibold text-[var(--color-ink)]" x-text="botForm.connection_status"></span>
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <button
                            type="button"
                            @click="connectAdminBot()"
                            :disabled="adminSaving"
                            class="hs-btn hs-btn-primary text-xs"
                        >
                            <span x-text="botForm.connection_status === 'connected' ? 'Terhubung' : 'Scan QR Login Bot WA'"></span>
                        </button>
                        <button
                            type="button"
                            @click="toggleAdminBot()"
                            :disabled="adminSaving"
                            class="hs-btn text-xs"
                        >
                            <span x-text="botForm.bot_enabled ? 'Matikan Bot' : 'Nyalakan Bot'"></span>
                        </button>
                    </div>
                </div>

                <div x-show="adminSuccess" x-cloak class="rounded-lg px-3 py-2 text-xs font-medium" style="background-color: var(--color-ok-bg); color: var(--color-ok-text);" x-text="adminSuccess"></div>
                <div x-show="adminError" x-cloak role="alert" class="rounded-lg px-3 py-2 text-xs font-medium" style="background-color: var(--color-err-bg); color: var(--color-danger);" x-text="adminError"></div>

                <div x-show="adminQr" x-cloak class="flex flex-col items-center gap-2 rounded-xl border border-[var(--color-line)] bg-[var(--color-bg)] p-4 text-center">
                    <img :src="adminQr" alt="QR Code WhatsApp" class="h-56 w-56 rounded-lg bg-white p-2">
                    <p class="text-xs text-[var(--color-muted)]">Buka WhatsApp -> Perangkat Tertaut -> Tautkan Perangkat, lalu scan QR ini. Setelah scan, klik lagi "Hubungkan Worker WA" untuk memastikan status <span class="yg-mono">connected</span>.</p>
                </div>

                <form @submit.prevent="saveAdminBotSettings()" class="space-y-3 border-t border-[var(--color-line)] pt-4" novalidate>
                    <div>
                        <label for="bot-name" class="block text-xs font-semibold">Nama Bot</label>
                        <input id="bot-name" type="text" x-model="botForm.bot_name" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                    </div>
                    <div>
                        <label for="bot-phone" class="block text-xs font-semibold">Nomor WhatsApp Bot (untuk link wa.me)</label>
                        <input id="bot-phone" type="text" x-model="botForm.bot_phone" placeholder="6285713150253" class="hs-input yg-mono mt-1 w-full min-h-[44px] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="bot-worker-url" class="block text-xs font-semibold">URL Worker ourin-baileys</label>
                        <input id="bot-worker-url" type="url" x-model="botForm.worker_url" placeholder="http://192.168.1.105:4010" class="hs-input yg-mono mt-1 w-full min-h-[44px] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="bot-max-dur" class="block text-xs font-semibold">Batas Durasi Video/Audio (detik)</label>
                        <input id="bot-max-dur" type="number" min="1" max="10" x-model="botForm.max_duration_seconds" class="hs-input yg-tabular mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                    </div>
                    <label class="flex cursor-pointer items-center gap-2 text-xs text-[var(--color-muted)]">
                        <input type="checkbox" x-model="botForm.allow_public_gallery" class="h-4 w-4 accent-[var(--color-accent)]">
                        <span>Izinkan stiker tampil di galeri publik</span>
                    </label>
                    <div class="flex flex-col gap-2 pt-1 sm:flex-row">
                        <button type="submit" :disabled="adminSaving" class="hs-btn hs-btn-primary flex-1 text-xs">Simpan Pengaturan</button>
                        <button type="button" @click="connectAdminBot()" :disabled="adminSaving" class="hs-btn flex-1 text-xs">Hubungkan Worker WA</button>
                    </div>
                </form>
            </div>
        </section>

        <!-- Compact API Telemetry Footer -->
        <div class="hs-card mt-6 p-4">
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

    <!-- Floating Centered Bottom Pill Dock -->
    <nav class="pointer-events-none fixed inset-x-0 bottom-0 z-40 flex transform-gpu justify-center px-2 pb-[max(env(safe-area-inset-bottom),0.75rem)]" aria-label="Navigasi utama">
        <div x-ref="dock" class="hs-dock relative pointer-events-auto flex max-w-full items-center gap-0.5 p-1">
            <div
                aria-hidden="true"
                class="pointer-events-none absolute bottom-1 top-1 left-0 rounded-xl border border-white/30 bg-white/20 shadow-[inset_0_1px_0_rgba(255,255,255,0.4)] transition-[transform,width] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]"
                :style="dockPillStyle"
            ></div>

            <button
                type="button"
                data-tab="studio"
                @click="switchTab('studio')"
                class="relative z-10 flex min-h-[44px] w-[3.55rem] shrink-0 flex-col items-center justify-center gap-1 rounded-xl px-1 py-1.5 text-[11px] font-semibold transition-colors duration-200 sm:w-[4.15rem]"
                :class="activeTab === 'studio' ? 'text-white' : 'text-[var(--color-muted)] hover:text-white'"
            >
                <span class="wave wave-mini flex h-[14px] items-end" aria-hidden="true">
                    <i style="height:10px"></i><i style="height:5px"></i><i style="height:12px"></i><i style="height:6px"></i><i style="height:9px"></i>
                </span>
                <span class="truncate" x-text="t('nav_studio')">Bikin</span>
            </button>

            <button
                type="button"
                data-tab="gallery"
                @click="switchTab('gallery')"
                class="relative z-10 flex min-h-[44px] w-[3.55rem] shrink-0 flex-col items-center justify-center gap-1 rounded-xl px-1 py-1.5 text-[11px] font-semibold transition-colors duration-200 sm:w-[4.15rem]"
                :class="activeTab === 'gallery' ? 'text-white' : 'text-[var(--color-muted)] hover:text-white'"
            >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="18" height="18" rx="3"></rect>
                    <circle cx="9" cy="9" r="2"></circle>
                    <path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"></path>
                </svg>
                <span class="truncate" x-text="t('nav_gallery')">Galeri</span>
            </button>

            <button
                type="button"
                data-tab="account"
                @click="switchTab('account')"
                class="relative z-10 flex min-h-[44px] w-[3.55rem] shrink-0 flex-col items-center justify-center gap-1 rounded-xl px-1 py-1.5 text-[11px] font-semibold transition-colors duration-200 sm:w-[4.15rem]"
                :class="activeTab === 'account' ? 'text-white' : 'text-[var(--color-muted)] hover:text-white'"
            >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="8" r="4"></circle>
                    <path d="M20 21a8 8 0 1 0-16 0"></path>
                </svg>
                <span class="truncate" x-text="token ? t('nav_account') : t('nav_login')"></span>
            </button>

            <button
                type="button"
                data-tab="donate"
                @click="switchTab('donate')"
                class="relative z-10 flex min-h-[44px] w-[3.55rem] shrink-0 flex-col items-center justify-center gap-1 rounded-xl px-1 py-1.5 text-[11px] font-semibold transition-colors duration-200 sm:w-[4.15rem]"
                :class="activeTab === 'donate' ? 'text-white' : 'text-[var(--color-muted)] hover:text-white'"
            >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                </svg>
                <span class="truncate" x-text="t('nav_donate')">Donasi</span>
            </button>

            <button
                x-show="isAdmin()"
                x-cloak
                type="button"
                data-tab="admin"
                @click="switchTab('admin')"
                class="relative z-10 flex min-h-[44px] w-[3.55rem] shrink-0 flex-col items-center justify-center gap-1 rounded-xl px-1 py-1.5 text-[11px] font-semibold transition-colors duration-200 sm:w-[4.15rem]"
                :class="activeTab === 'admin' ? 'text-white' : 'text-[var(--color-muted)] hover:text-white'"
            >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 20a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z"></path>
                    <path d="M12 14a2 2 0 1 0 0-4 2 2 0 0 0 0 4Z"></path>
                    <path d="M12 2v2m0 16v2m8-10h2M2 12h2"></path>
                </svg>
                <span class="truncate" x-text="t('nav_admin')">Admin</span>
            </button>

            <button
                type="button"
                @click="toggleTheme()"
                class="relative z-10 flex min-h-[44px] w-[3.55rem] shrink-0 flex-col items-center justify-center gap-1 rounded-xl px-1 py-1.5 text-[11px] font-semibold text-[var(--color-muted)] transition hover:text-white sm:w-[4.15rem]"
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

    <!-- Modals (Edit, Detail, Send WA, Delete) -->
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
                        <label for="edit-pack" class="block text-xs font-semibold">Author / Nama Pack</label>
                        <input id="edit-pack" type="text" x-model="editForm.pack_name" class="hs-input mt-1 w-full min-h-[44px] px-3 py-2 text-sm" required>
                        <p x-show="editErrors.pack_name" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="editErrors.pack_name?.[0]"></p>
                    </div>
                    <div>
                        <label for="edit-author" class="block text-xs font-semibold">Watermark Author</label>
                        <input id="edit-author" type="text" x-model="editForm.author_name" :readonly="!isAdmin()" :class="!isAdmin() ? 'opacity-75 cursor-not-allowed' : ''" class="hs-input yg-mono mt-1 w-full min-h-[44px] px-3 py-2 text-xs" required>
                        <p x-show="!isAdmin()" class="mt-1 text-[11px] text-[var(--color-muted)]">
                            Wajib watermark. Ubah?
                            <a :href="adminWatermarkChatUrl()" target="_blank" rel="noopener" class="font-semibold text-[var(--color-ink)] underline">Chat Admin</a>
                        </p>
                        <p x-show="editErrors.author_name" x-cloak class="mt-1 text-xs font-medium text-[var(--color-danger)]" x-text="editErrors.author_name?.[0]"></p>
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
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="yg-mono rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase"
                                :style="detailSticker.sticker_type === 'audio'
                                    ? 'background-color: var(--color-ok-bg); color: var(--color-ok-text);'
                                    : 'background-color: var(--color-surface2); color: var(--color-muted);'"
                                x-text="detailSticker.sticker_type"
                            ></span>
                            <span x-show="detailSticker.share_code" class="yg-mono rounded bg-[var(--color-bg)] px-1.5 py-0.5 text-[10px] text-[var(--color-ink)]" x-text="detailSticker.share_code"></span>
                        </div>
                        <h3 class="mt-1.5 text-lg font-bold" x-text="detailSticker.title"></h3>
                        <p class="text-xs text-[var(--color-muted)]">Author: <span class="text-[var(--color-ink)]" x-text="detailSticker.pack_name"></span> · Watermark: <span class="yg-mono text-[var(--color-ink)]" x-text="detailSticker.author_name"></span></p>
                        <p class="yg-mono mt-1 text-[11px] text-[var(--color-muted)] yg-tabular">ID #<span x-text="detailSticker.id"></span> / <span x-text="detailSticker.mime_type"></span> / <span x-text="formatBytes(detailSticker.file_size)"></span></p>
                    </div>
                    <div x-show="detailSticker.audio_url"><audio :src="detailSticker.audio_url" controls class="w-full"></audio></div>
                    <div class="grid grid-cols-2 gap-2 pt-1 sm:grid-cols-3">
                        <a x-show="detailSticker.wa_claim_url" :href="detailSticker.wa_claim_url" target="_blank" rel="noopener noreferrer" class="hs-btn hs-btn-primary text-xs">Ambil di WA</a>
                        <button type="button" @click="openSendModal(detailSticker)" class="hs-btn text-xs">Kirim WA</button>
                        <a :href="detailSticker.image_url" :download="detailSticker.title + '.webp'" class="hs-btn text-xs">Unduh .webp</a>
                    </div>
                    <div x-show="token && detailSticker.is_owner" class="grid grid-cols-2 gap-2 border-t border-[var(--color-line)] pt-2">
                        <button type="button" @click="openEditModal(detailSticker)" class="hs-btn text-xs">Ubah Metadata</button>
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
            <p class="mt-2 text-xs text-[var(--color-muted)]">
                Kirim stiker <span class="font-semibold text-[var(--color-ink)]" x-text="sendTarget?.title"></span> atau ambil langsung dengan chat ke bot.
            </p>
            <div x-show="sendTarget?.wa_claim_url" class="mt-3 rounded-lg border border-[var(--color-line)] bg-[var(--color-bg)] p-3">
                <p class="text-[11px] text-[var(--color-muted)]">Cara tercepat (user chat bot):</p>
                <a :href="sendTarget?.wa_claim_url" target="_blank" rel="noopener noreferrer" class="hs-btn mt-2 w-full text-xs text-[var(--color-ok-text)]">
                    Buka WA &amp; Kirim Kode (<span class="yg-mono ml-1" x-text="'AMBIL ' + sendTarget?.share_code"></span>)
                </a>
            </div>
            <div x-show="sendSuccess" x-cloak class="mt-3 rounded-lg px-3 py-2 text-xs font-medium" style="background-color: var(--color-ok-bg); color: var(--color-ok-text);" x-text="sendSuccess"></div>
            <div x-show="sendError" x-cloak role="alert" class="mt-3 rounded-lg px-3 py-2 text-xs font-medium" style="background-color: var(--color-warn-bg); color: var(--color-warn-text);" x-text="sendError"></div>
            <form @submit.prevent="submitSendWhatsApp()" class="mt-4 space-y-3" novalidate>
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <label for="wa-phone" class="block text-xs font-semibold">
                            <span x-text="waLinkInfo.whatsapp_linked ? 'Nomor WA Lain (opsional, akun Anda sudah tertaut)' : 'Nomor WhatsApp Tujuan'"></span>
                        </label>
                        <button
                            x-show="savedWaPhone"
                            x-cloak
                            type="button"
                            @click="clearSavedWaPhone()"
                            class="text-[11px] text-[var(--color-muted)] underline"
                        >
                            Hapus tersimpan
                        </button>
                    </div>
                    <div class="mt-1 flex gap-2">
                        <input id="wa-phone" type="tel" x-model="sendPhone" :placeholder="waLinkInfo.whatsapp_linked ? 'Kosongkan untuk kirim ke WA tertaut Anda' : '081234567890'" class="hs-input min-h-[44px] flex-1 px-3 py-2 text-sm">
                        <button type="button" @click="saveWaPhone()" class="hs-btn shrink-0 px-3 text-xs">
                            Simpan Nomor
                        </button>
                    </div>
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
