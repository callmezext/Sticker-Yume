import Alpine from 'alpinejs';
import {
    firebaseConfirmPhoneOtp,
    firebaseRegisterEmail,
    firebaseSendPhoneOtp,
    firebaseSignInEmail,
    firebaseSignInWithGoogle,
    firebaseSignOutSafe,
    formatFirebaseError,
    isFirebaseConfigured,
} from './firebase';

const DEFAULT_WATERMARK_AUTHOR = 'https://sticker.yume.tech';

const STORAGE_KEYS = {
    theme: 'yume_sticker_theme',
    lang: 'yume_sticker_lang',
    token: 'yume_sticker_token',
    mode: 'yume_sticker_mode',
    user: 'yume_sticker_user',
    abilities: 'yume_sticker_abilities',
    activeTab: 'yume_sticker_active_tab',
    savedWaPhone: 'yume_sticker_saved_wa_phone',
    aspectMode: 'yume_sticker_aspect_mode',
    studioDefaults: 'yume_sticker_studio_defaults',
    guestStickers: 'yume_sticker_guest_stickers',
};

const I18N = {
    id: {
        nav_studio: 'Bikin',
        nav_gallery: 'Galeri',
        nav_account: 'Akun',
        nav_login: 'Masuk',
        nav_donate: 'Donasi',
        nav_admin: 'Admin',
        studio_title: 'Buat stiker WhatsApp',
        studio_sub: 'Ubah gambar, GIF, atau video pendek {max} detik menjadi stiker 512x512 WebP atau stiker bersuara.',
        gallery_title: 'Galeri stiker',
        gallery_sub: 'Putar audio, unduh .webp, ubah metadata, atau kirim ke WhatsApp.',
        account_title: 'Akun Anda',
        account_login_title: 'Masuk ke YUME STICKER',
        account_sub: 'Informasi akun, pengaturan bahasa, dan sesi login aktif.',
        account_login_sub: 'Pilih metode masuk yang paling cepat untuk Anda.',
        lang_title: 'Pengaturan Bahasa',
        lang_sub: 'Pilih bahasa tampilan aplikasi.',
        donate_title: 'Dukung Developer (Saweria)',
        donate_sub: 'Suka dengan YUME STICKER? Dukung biaya server & pengembangan bot lewat Saweria.',
        donate_btn: 'Donasi via Saweria',
    },
    en: {
        nav_studio: 'Create',
        nav_gallery: 'Gallery',
        nav_account: 'Account',
        nav_login: 'Sign in',
        nav_donate: 'Donate',
        nav_admin: 'Admin',
        studio_title: 'Create WhatsApp sticker',
        studio_sub: 'Convert images, GIFs, or {max}-second clips into 512x512 WebP or sound stickers.',
        gallery_title: 'Sticker gallery',
        gallery_sub: 'Preview audio, download .webp, edit metadata, or send to WhatsApp.',
        account_title: 'Your Account',
        account_login_title: 'Sign in to YUME STICKER',
        account_sub: 'Account details, language settings, and active session.',
        account_login_sub: 'Choose the fastest sign-in method for you.',
        lang_title: 'Language Settings',
        lang_sub: 'Choose your preferred interface language.',
        donate_title: 'Support Developer (Saweria)',
        donate_sub: 'Enjoying YUME STICKER? Support server & WhatsApp bot hosting via Saweria.',
        donate_btn: 'Donate via Saweria',
    },
};

function yumeSticker() {
    return {
        theme: 'light',
        lang: 'id',
        activeTab: 'studio',
        slideDir: 'next',
        dockPillStyle: 'width: 0px; transform: translate3d(0px, 0, 0); opacity: 0;',
        authTab: 'login',
        showLoginOtp: false,
        otpChannel: 'email',
        firebaseReady: isFirebaseConfigured(),

        token: '',
        mode: 'manage',
        user: null,
        abilities: [],
        showFullToken: false,
        copiedToken: false,

        loginForm: {
            email: '',
            password: '',
            mode: 'manage',
        },
        registerForm: {
            email: '',
            code: '',
            password: '',
            otpSent: false,
        },
        emailOtpForm: {
            email: '',
            name: '',
            code: '',
            sent: false,
            devOtp: '',
        },
        phoneOtpForm: {
            phone: '+62',
            code: '',
            sent: false,
        },
        authLoading: false,
        authError: '',
        authErrors: {},
        authSuccess: '',

        stickers: [],
        stickersLoading: false,
        stickersError: '',
        stickersErrorStatus: null,
        filterMine: false,
        filterType: '',
        searchQuery: '',

        createForm: {
            title: '',
            pack_name: 'Yume Pack',
            author_name: DEFAULT_WATERMARK_AUTHOR,
            emojis: '',
            aspect_mode: 'square',
            is_public: true,
            audio_duration_ms: null,
        },
        mediaFile: null,
        mediaPreviewUrl: '',
        mediaIsVideo: false,
        mediaDurationMs: 0,
        mediaStartMs: 0,
        mediaEndMs: 0,
        audioMode: 'file',
        audioDurationTotalMs: 0,
        audioStartMs: 0,
        audioEndMs: 0,
        audioFile: null,
        audioPreviewUrl: '',
        vnRecording: false,
        vnElapsedMs: 0,
        vnRecorder: null,
        vnTimer: null,
        vnChunks: [],
        createLoading: false,
        createError: '',
        createErrors: {},
        guestResult: null,
        guestStickers: [],
        savedWaPhone: '',

        adminLoading: false,
        adminSaving: false,
        adminError: '',
        adminSuccess: '',
        adminQr: '',
        adminQrTimer: null,
        adminStats: { total_users: 0, total_stickers: 0 },
        maxDurationSeconds: Math.max(1, Math.min(10, Number(window.__YUME_CONFIG__?.maxDurationSeconds) || 10)),
        botForm: {
            bot_name: 'YUME WA Bot',
            bot_phone: '6285713150253',
            bot_enabled: false,
            worker_url: '',
            max_duration_seconds: Math.max(1, Math.min(10, Number(window.__YUME_CONFIG__?.maxDurationSeconds) || 10)),
            allow_public_gallery: true,
            connection_status: 'disconnected',
            last_connected_at: null,
        },
        waLinkInfo: {
            link_code: '',
            bot_phone: '',
            whatsapp_linked: false,
            wa_link_url: '',
        },

        editOpen: false,
        editingId: null,
        editForm: {
            title: '',
            pack_name: '',
            author_name: '',
            emojis: '',
            is_public: true,
        },
        editLoading: false,
        editError: '',
        editErrors: {},

        detailOpen: false,
        detailLoading: false,
        detailError: '',
        detailSticker: null,
        playingStickerId: null,
        activeAudioEl: null,

        sendOpen: false,
        sendTarget: null,
        sendPhone: '',
        sendLoading: false,
        sendError: '',
        sendErrors: {},
        sendSuccess: '',

        deleteOpen: false,
        deleteTarget: null,
        deleteLoading: false,
        deleteError: '',

        toast: null,
        toastTimer: null,
        lastApi: null,
        showRawPayload: false,

        init() {
            const savedTheme = localStorage.getItem(STORAGE_KEYS.theme);
            if (savedTheme === 'dark' || savedTheme === 'light') {
                this.theme = savedTheme;
            }
            this.applyTheme();

            const savedLang = localStorage.getItem(STORAGE_KEYS.lang);
            if (savedLang === 'id' || savedLang === 'en') {
                this.lang = savedLang;
            }

            this.savedWaPhone = localStorage.getItem(STORAGE_KEYS.savedWaPhone) || '';
            const savedAspect = localStorage.getItem(STORAGE_KEYS.aspectMode);
            if (savedAspect === 'square' || savedAspect === 'original') {
                this.createForm.aspect_mode = savedAspect;
            }
            try {
                const defs = JSON.parse(localStorage.getItem(STORAGE_KEYS.studioDefaults) || 'null');
                if (defs?.pack_name) {
                    this.createForm.pack_name = defs.pack_name;
                }
                if (defs?.author_name && this.isAdmin()) {
                    this.createForm.author_name = defs.author_name;
                } else {
                    this.createForm.author_name = DEFAULT_WATERMARK_AUTHOR;
                }
                const savedGuest = JSON.parse(localStorage.getItem(STORAGE_KEYS.guestStickers) || '[]');
                if (Array.isArray(savedGuest)) {
                    this.guestStickers = savedGuest;
                }
            } catch {
                this.guestStickers = [];
            }

            this.token = localStorage.getItem(STORAGE_KEYS.token) || '';
            this.mode = localStorage.getItem(STORAGE_KEYS.mode) || 'manage';

            try {
                this.user = JSON.parse(localStorage.getItem(STORAGE_KEYS.user) || 'null');
                this.abilities = JSON.parse(localStorage.getItem(STORAGE_KEYS.abilities) || '[]');
            } catch {
                this.user = null;
                this.abilities = [];
            }

            const validTabs = ['studio', 'gallery', 'account', 'donate', 'admin'];
            const hashTab = window.location.hash.replace('#', '');
            const savedTab = localStorage.getItem(STORAGE_KEYS.activeTab);
            const initialTab = validTabs.includes(hashTab)
                ? hashTab
                : (validTabs.includes(savedTab) ? savedTab : 'studio');
            this.activeTab = (initialTab === 'admin' && !this.isAdmin()) ? 'studio' : initialTab;

            this.$watch('activeTab', (tab) => {
                if (!validTabs.includes(tab)) {
                    return;
                }
                localStorage.setItem(STORAGE_KEYS.activeTab, tab);
                this.$nextTick(() => this.updateDockPill());
            });

            this.$watch('token', () => this.$nextTick(() => this.updateDockPill()));
            this.$watch('lang', () => this.$nextTick(() => this.updateDockPill()));
            window.addEventListener('resize', () => this.updateDockPill());
            this.$nextTick(() => this.updateDockPill());

            if (this.token) {
                this.refreshProfileAndStickers();
                if (this.activeTab === 'admin' && this.isAdmin()) {
                    this.fetchAdminBot();
                }
            } else {
                this.fetchStickers();
            }
        },

        isAdmin() {
            return this.user?.role === 'admin';
        },

        adminWatermarkChatUrl() {
            const raw = String(this.botForm.bot_phone || window.__YUME_CONFIG__?.botPhone || '6285713150253').replace(/\D+/g, '') || '6285713150253';
            const phone = raw.startsWith('0') ? `62${raw.slice(1)}` : raw;
            const msg = encodeURIComponent('Halo Admin YUME STICKER, saya ingin mengajukan perubahan watermark author stiker.');
            return `https://wa.me/${phone}?text=${msg}`;
        },

        switchTab(nextTab) {
            const order = ['studio', 'gallery', 'account', 'donate', 'admin'];
            const fromIdx = order.indexOf(this.activeTab);
            const toIdx = order.indexOf(nextTab);
            this.slideDir = toIdx >= fromIdx ? 'next' : 'prev';
            this.activeTab = nextTab;
            this.$nextTick(() => this.updateDockPill());
            if (nextTab === 'admin') {
                this.fetchAdminBot();
            }
        },

        updateDockPill() {
            const dock = this.$refs?.dock;
            if (!dock) {
                return;
            }
            const btn = dock.querySelector(`[data-tab="${this.activeTab}"]`);
            if (!btn) {
                return;
            }
            this.dockPillStyle = `width: ${btn.offsetWidth}px; transform: translate3d(${btn.offsetLeft}px, 0, 0); opacity: 1;`;
        },

        applyTheme() {
            document.documentElement.setAttribute('data-theme', this.theme);
        },

        toggleTheme() {
            this.theme = this.theme === 'dark' ? 'light' : 'dark';
            localStorage.setItem(STORAGE_KEYS.theme, this.theme);
            this.applyTheme();
        },

        setLang(code) {
            if (code !== 'id' && code !== 'en') {
                return;
            }
            this.lang = code;
            localStorage.setItem(STORAGE_KEYS.lang, code);
        },

        t(key) {
            const text = I18N[this.lang]?.[key] || I18N.id[key] || key;
            return text.replaceAll('{max}', String(this.maxDurationSeconds));
        },

        initials(name) {
            if (!name || typeof name !== 'string') {
                return 'YS';
            }
            const parts = name.trim().split(/\s+/);
            return parts.slice(0, 2).map((p) => p.charAt(0).toUpperCase()).join('') || 'YS';
        },

        maskedToken() {
            if (!this.token) {
                return '';
            }
            if (this.showFullToken || this.token.length <= 16) {
                return this.token;
            }
            return `${this.token.slice(0, 10)}...${this.token.slice(-6)}`;
        },

        formatBytes(bytes) {
            if (!bytes || bytes <= 0) {
                return '0 B';
            }
            if (bytes < 1024) {
                return `${bytes} B`;
            }
            return `${(bytes / 1024).toFixed(1)} KB`;
        },

        async copyToken() {
            if (!this.token) {
                return;
            }
            try {
                await navigator.clipboard.writeText(this.token);
                this.copiedToken = true;
                setTimeout(() => {
                    this.copiedToken = false;
                }, 1800);
            } catch {
                this.notify('Salin token secara manual dari kolom token.', 'warn');
            }
        },

        notify(message, tone = 'ok') {
            this.toast = { message, tone };
            if (this.toastTimer) {
                clearTimeout(this.toastTimer);
            }
            this.toastTimer = setTimeout(() => {
                this.toast = null;
            }, 4200);
        },

        closeAllModals() {
            this.editOpen = false;
            this.detailOpen = false;
            this.sendOpen = false;
            this.deleteOpen = false;
        },

        persistSession() {
            if (this.token) {
                localStorage.setItem(STORAGE_KEYS.token, this.token);
                localStorage.setItem(STORAGE_KEYS.mode, this.mode);
                localStorage.setItem(STORAGE_KEYS.user, JSON.stringify(this.user));
                localStorage.setItem(STORAGE_KEYS.abilities, JSON.stringify(this.abilities));
            } else {
                localStorage.removeItem(STORAGE_KEYS.token);
                localStorage.removeItem(STORAGE_KEYS.mode);
                localStorage.removeItem(STORAGE_KEYS.user);
                localStorage.removeItem(STORAGE_KEYS.abilities);
            }
        },

        clearSession() {
            this.token = '';
            this.user = null;
            this.abilities = [];
            this.stickers = [];
            this.stickersError = '';
            this.stickersErrorStatus = null;
            this.showFullToken = false;
            this.persistSession();
        },

        async activateSessionFromResponse(data) {
            this.token = data.token;
            this.mode = data.mode || 'manage';
            this.abilities = data.abilities || [];
            this.user = data.user || null;
            if (!this.createForm.pack_name || this.createForm.pack_name === 'Yume Pack') {
                this.createForm.pack_name = this.user?.name || 'Yume Pack';
            }
            if (!this.isAdmin()) {
                this.createForm.author_name = DEFAULT_WATERMARK_AUTHOR;
            } else if (!this.createForm.author_name) {
                this.createForm.author_name = DEFAULT_WATERMARK_AUTHOR;
            }
            this.persistSession();

            this.loginForm.password = '';
            this.activeTab = 'studio';
            this.notify(`Selamat datang, ${this.user?.name || 'Pengguna'}.`, 'ok');
            await this.fetchStickers();
            await this.fetchWaLinkCode();
            if (this.isAdmin()) {
                await this.fetchAdminBot();
            }
        },

        async exchangeFirebaseIdToken(idToken) {
            const res = await this.apiRequest('POST', '/api/auth/firebase', {
                id_token: idToken,
                mode: 'manage',
            });

            if (!res.ok) {
                this.authErrors = res.data?.errors || {};
                this.authError = res.data?.message || 'Verifikasi Firebase ID Token di server gagal.';
                return;
            }

            await this.activateSessionFromResponse(res.data);
        },

        async apiRequest(method, path, body = null, isMultipart = false) {
            const started = performance.now();
            const headers = {
                Accept: 'application/json',
            };
            if (!isMultipart && body !== null) {
                headers['Content-Type'] = 'application/json';
            }
            if (this.token) {
                headers.Authorization = `Bearer ${this.token}`;
            }

            let response;
            let data = null;
            try {
                response = await fetch(path, {
                    method,
                    headers,
                    body: body !== null ? (isMultipart ? body : JSON.stringify(body)) : undefined,
                });
                const text = await response.text();
                data = text ? JSON.parse(text) : {};
            } catch {
                const duration = Math.round(performance.now() - started);
                this.lastApi = {
                    method,
                    path,
                    status: 0,
                    ok: false,
                    duration,
                    payload: { message: 'Gagal terhubung ke server API.' },
                };
                return { ok: false, status: 0, data: { message: 'Gagal terhubung ke server API.' } };
            }

            const duration = Math.round(performance.now() - started);
            this.lastApi = {
                method,
                path,
                status: response.status,
                ok: response.ok,
                duration,
                payload: data,
            };

            return { ok: response.ok, status: response.status, data };
        },

        async loginWithGoogle() {
            this.authLoading = true;
            this.authError = '';
            this.authErrors = {};
            this.authSuccess = '';

            try {
                const { idToken } = await firebaseSignInWithGoogle();
                await this.exchangeFirebaseIdToken(idToken);
            } catch (error) {
                this.authError = formatFirebaseError(error);
            } finally {
                this.authLoading = false;
            }
        },

        async requestRegisterOtp() {
            this.authLoading = true;
            this.authError = '';
            this.authErrors = {};
            this.authSuccess = '';

            const res = await this.apiRequest('POST', '/api/auth/otp/request', {
                email: this.registerForm.email,
            });
            this.authLoading = false;

            if (!res.ok) {
                this.authErrors = res.data?.errors || {};
                this.authError = res.data?.message || 'Gagal mengirim kode OTP ke email.';
                return;
            }

            this.registerForm.otpSent = true;
            this.authSuccess = res.data?.dev_otp
                ? `Kode OTP 6 digit dibuat (mode lokal: ${res.data.dev_otp}).`
                : 'Kode OTP 6 digit telah dikirim ke email Anda. Cek kotak masuk atau spam.';
        },

        async submitRegisterWithOtp() {
            this.authLoading = true;
            this.authError = '';
            this.authErrors = {};
            this.authSuccess = '';

            const res = await this.apiRequest('POST', '/api/register/otp', {
                email: this.registerForm.email,
                code: this.registerForm.code,
                password: this.registerForm.password,
            });
            this.authLoading = false;

            if (!res.ok) {
                this.authErrors = res.data?.errors || {};
                this.authError = res.data?.message || 'Pendaftaran gagal. Periksa email, OTP, dan password.';
                return;
            }

            this.registerForm = { email: '', code: '', password: '', otpSent: false };
            await this.activateSessionFromResponse(res.data);
        },

        async submitLogin() {
            this.authLoading = true;
            this.authError = '';
            this.authErrors = {};
            this.authSuccess = '';

            if (this.firebaseReady && this.loginForm.email && this.loginForm.password) {
                try {
                    const { idToken } = await firebaseSignInEmail(this.loginForm.email, this.loginForm.password);
                    await this.exchangeFirebaseIdToken(idToken);
                    this.authLoading = false;
                    return;
                } catch (error) {
                    const fallbackCodes = ['auth/user-not-found', 'auth/invalid-credential', 'auth/operation-not-allowed'];
                    if (!fallbackCodes.includes(error?.code)) {
                        this.authError = formatFirebaseError(error);
                        this.authLoading = false;
                        return;
                    }
                }
            }

            const res = await this.apiRequest('POST', '/api/login', {
                email: this.loginForm.email,
                password: this.loginForm.password,
                mode: 'manage',
            });
            this.authLoading = false;

            if (!res.ok) {
                this.authErrors = res.data?.errors || {};
                this.authError = res.data?.message || 'Login gagal. Periksa email dan password.';
                return;
            }

            await this.activateSessionFromResponse(res.data);
        },

        async requestEmailOtp() {
            this.authLoading = true;
            this.authError = '';
            this.authErrors = {};
            this.authSuccess = '';

            const res = await this.apiRequest('POST', '/api/auth/otp/request', {
                email: this.emailOtpForm.email,
            });
            this.authLoading = false;

            if (!res.ok) {
                this.authErrors = res.data?.errors || {};
                this.authError = res.data?.message || 'Gagal mengirim kode OTP email.';
                return;
            }

            this.emailOtpForm.sent = true;
            this.emailOtpForm.devOtp = res.data?.dev_otp || '';
            this.authSuccess = res.data?.dev_otp
                ? `Kode OTP 6 digit dibuat (mode lokal: ${res.data.dev_otp}).`
                : 'Kode OTP 6 digit dikirim ke email Anda. Berlaku 5 menit.';
        },

        async verifyEmailOtp() {
            this.authLoading = true;
            this.authError = '';
            this.authErrors = {};
            this.authSuccess = '';

            const res = await this.apiRequest('POST', '/api/auth/otp/verify', {
                email: this.emailOtpForm.email,
                name: this.emailOtpForm.name || undefined,
                code: this.emailOtpForm.code,
                mode: 'manage',
            });
            this.authLoading = false;

            if (!res.ok) {
                this.authErrors = res.data?.errors || {};
                this.authError = res.data?.message || 'Verifikasi kode OTP gagal.';
                return;
            }

            this.emailOtpForm = { email: '', name: '', code: '', sent: false, devOtp: '' };
            await this.activateSessionFromResponse(res.data);
        },

        async requestPhoneOtp() {
            this.authLoading = true;
            this.authError = '';
            this.authErrors = {};
            this.authSuccess = '';

            try {
                await firebaseSendPhoneOtp(this.phoneOtpForm.phone.trim(), 'firebase-recaptcha-container');
                this.phoneOtpForm.sent = true;
                this.authSuccess = 'Kode OTP SMS dikirim melalui Firebase Auth.';
            } catch (error) {
                this.authError = formatFirebaseError(error);
            } finally {
                this.authLoading = false;
            }
        },

        async verifyPhoneOtp() {
            this.authLoading = true;
            this.authError = '';
            this.authErrors = {};
            this.authSuccess = '';

            try {
                const { idToken } = await firebaseConfirmPhoneOtp(this.phoneOtpForm.code.trim());
                this.phoneOtpForm = { phone: '+62', code: '', sent: false };
                await this.exchangeFirebaseIdToken(idToken);
            } catch (error) {
                this.authError = formatFirebaseError(error);
            } finally {
                this.authLoading = false;
            }
        },

        async checkProfile() {
            const res = await this.apiRequest('GET', '/api/profile');
            if (!res.ok) {
                if (res.status === 401) {
                    this.clearSession();
                    this.notify('Sesi token berakhir. Silakan masuk kembali.', 'warn');
                } else {
                    this.notify(res.data?.message || 'Gagal mengambil profil.', 'err');
                }
                return;
            }
            this.user = res.data.user || this.user;
            this.abilities = res.data.abilities || this.abilities;
            this.persistSession();
            this.notify(`Profil aktif: ${this.user?.name || 'User'} (${this.user?.role || 'user'})`, 'ok');
        },

        async logout() {
            if (this.token) {
                await this.apiRequest('POST', '/api/logout');
            }
            await firebaseSignOutSafe();
            this.clearSession();
            this.activeTab = 'studio';
            this.notify('Anda telah keluar.', 'ok');
        },

        async refreshProfileAndStickers() {
            const profileRes = await this.apiRequest('GET', '/api/profile');
            if (!profileRes.ok) {
                if (profileRes.status === 401) {
                    this.clearSession();
                }
                return;
            }
            this.user = profileRes.data.user || this.user;
            this.abilities = profileRes.data.abilities || this.abilities;
            if ((!this.createForm.pack_name || this.createForm.pack_name === 'Yume Pack') && this.user?.name) {
                this.createForm.pack_name = this.user.name;
            }
            if (!this.isAdmin()) {
                this.createForm.author_name = DEFAULT_WATERMARK_AUTHOR;
            } else if (!this.createForm.author_name) {
                this.createForm.author_name = DEFAULT_WATERMARK_AUTHOR;
            }
            this.persistSession();
            await this.fetchStickers();
            await this.fetchWaLinkCode();
            if (this.isAdmin()) {
                await this.fetchAdminBot();
            }
        },

        async fetchStickers() {
            this.stickersLoading = true;
            this.stickersError = '';
            this.stickersErrorStatus = null;

            const params = new URLSearchParams();
            if (this.token && this.filterMine) {
                params.set('mine', '1');
            }
            if (this.filterType) {
                params.set('type', this.filterType);
            }
            if (this.searchQuery.trim() !== '') {
                params.set('q', this.searchQuery.trim());
            }
            const qs = params.toString();
            const baseEndpoint = this.token ? '/api/stickers' : '/api/gallery/public';
            const path = qs ? `${baseEndpoint}?${qs}` : baseEndpoint;

            const res = await this.apiRequest('GET', path);
            this.stickersLoading = false;

            if (!res.ok) {
                this.stickersErrorStatus = res.status;
                this.stickersError = res.data?.message || 'Gagal memuat daftar stiker dari server.';
                return;
            }

            this.stickers = Array.isArray(res.data?.data) ? res.data.data : [];
        },

        onMediaPicked(event) {
            const file = event.target.files?.[0] || null;
            this.mediaFile = file;
            this.mediaIsVideo = Boolean(file && file.type.startsWith('video/'));
            this.mediaDurationMs = 0;
            this.mediaStartMs = 0;
            this.mediaEndMs = 0;
            if (this.mediaPreviewUrl) {
                URL.revokeObjectURL(this.mediaPreviewUrl);
                this.mediaPreviewUrl = '';
            }
            if (file) {
                const url = URL.createObjectURL(file);
                this.mediaPreviewUrl = url;
                if (this.mediaIsVideo) {
                    const probe = document.createElement('video');
                    probe.preload = 'metadata';
                    probe.src = url;
                    probe.addEventListener('loadedmetadata', () => {
                        if (Number.isFinite(probe.duration) && probe.duration > 0) {
                            const totalMs = Math.max(200, Math.round(probe.duration * 1000));
                            this.mediaDurationMs = totalMs;
                            this.mediaStartMs = 0;
                            this.mediaEndMs = Math.min(totalMs, this.maxDurationSeconds * 1000);
                        }
                    });
                }
            }
        },

        onAudioPicked(event) {
            const file = event.target.files?.[0] || null;
            this.setPickedAudio(file);
        },

        setPickedAudio(file, fallbackDurationMs = 0) {
            this.audioFile = file;
            this.createForm.audio_duration_ms = null;
            this.audioDurationTotalMs = 0;
            this.audioStartMs = 0;
            this.audioEndMs = 0;
            if (this.audioPreviewUrl) {
                URL.revokeObjectURL(this.audioPreviewUrl);
                this.audioPreviewUrl = '';
            }
            if (file) {
                const url = URL.createObjectURL(file);
                this.audioPreviewUrl = url;
                const applyDuration = (totalMs) => {
                    const safeTotal = Math.max(200, Math.round(totalMs));
                    this.audioDurationTotalMs = safeTotal;
                    this.audioStartMs = 0;
                    this.audioEndMs = Math.min(safeTotal, this.maxDurationSeconds * 1000);
                    this.createForm.audio_duration_ms = Math.max(200, this.audioEndMs - this.audioStartMs);
                };
                const probe = new Audio(url);
                probe.addEventListener('loadedmetadata', () => {
                    if (Number.isFinite(probe.duration) && probe.duration > 0) {
                        applyDuration(probe.duration * 1000);
                    } else if (fallbackDurationMs > 0) {
                        applyDuration(fallbackDurationMs);
                    }
                });
                if (fallbackDurationMs > 0) {
                    applyDuration(fallbackDurationMs);
                }
            }
        },

        formatTrimTime(ms) {
            const safeMs = Math.max(0, Number(ms) || 0);
            const totalSec = safeMs / 1000;
            const mins = Math.floor(totalSec / 60);
            const secs = (totalSec % 60).toFixed(1).padStart(4, '0');
            return `${String(mins).padStart(2, '0')}:${secs}`;
        },

        trimConfig(kind) {
            return kind === 'media'
                ? { totalKey: 'mediaDurationMs', startKey: 'mediaStartMs', endKey: 'mediaEndMs', ref: 'studioVideoPreview' }
                : { totalKey: 'audioDurationTotalMs', startKey: 'audioStartMs', endKey: 'audioEndMs', ref: 'studioAudioPreview' };
        },

        updateTrim(kind, changed, rawMs) {
            const cfg = this.trimConfig(kind);
            const totalMs = Number(this[cfg.totalKey]) || 0;
            if (totalMs <= 0) {
                return;
            }
            const maxSpan = this.maxDurationSeconds * 1000;
            const minSpan = Math.min(200, totalMs);
            let start = Number(this[cfg.startKey]) || 0;
            let end = Number(this[cfg.endKey]) || Math.min(totalMs, maxSpan);

            if (changed === 'start') {
                start = Math.max(0, Math.min(Math.round(Number(rawMs) || 0), totalMs - minSpan));
                if (end - start < minSpan) {
                    end = Math.min(totalMs, start + minSpan);
                }
                if (end - start > maxSpan) {
                    end = Math.min(totalMs, start + maxSpan);
                }
                start = Math.max(0, Math.min(start, end - minSpan));
            } else {
                end = Math.min(totalMs, Math.max(Math.round(Number(rawMs) || 0), minSpan));
                if (end - start < minSpan) {
                    start = Math.max(0, end - minSpan);
                }
                if (end - start > maxSpan) {
                    start = Math.max(0, end - maxSpan);
                }
                end = Math.min(totalMs, Math.max(end, start + minSpan));
            }

            this[cfg.startKey] = start;
            this[cfg.endKey] = end;

            if (kind === 'audio') {
                this.createForm.audio_duration_ms = Math.max(200, Math.min(end - start, maxSpan));
            }

            const el = this.$refs?.[cfg.ref];
            if (el) {
                const targetSec = (changed === 'end' ? Math.max(start, end - 800) : start) / 1000;
                if (Number.isFinite(targetSec)) {
                    el.currentTime = targetSec;
                }
            }
        },

        setTrimSeconds(kind, edge, rawSeconds) {
            const parsed = Number.parseFloat(String(rawSeconds).replace(',', '.'));
            if (!Number.isFinite(parsed)) {
                return;
            }
            this.updateTrim(kind, edge, Math.round(parsed * 1000));
        },

        resetTrim(kind) {
            const cfg = this.trimConfig(kind);
            const totalMs = Number(this[cfg.totalKey]) || 0;
            if (totalMs <= 0) {
                return;
            }
            this[cfg.startKey] = 0;
            this[cfg.endKey] = Math.min(totalMs, this.maxDurationSeconds * 1000);
            if (kind === 'audio') {
                this.createForm.audio_duration_ms = Math.max(200, this.audioEndMs);
            }
            const el = this.$refs?.[cfg.ref];
            if (el) {
                el.currentTime = 0;
            }
        },

        previewTrim(kind) {
            const cfg = this.trimConfig(kind);
            const el = this.$refs?.[cfg.ref];
            if (!el) {
                return;
            }
            const startMs = Number(this[cfg.startKey]) || 0;
            el.currentTime = startMs / 1000;
            el.play().catch(() => {});
        },

        onPreviewTimeUpdate(kind, event) {
            const el = event?.target;
            if (!el) {
                return;
            }
            const cfg = this.trimConfig(kind);
            const totalMs = Number(this[cfg.totalKey]) || 0;
            if (totalMs <= 0) {
                return;
            }
            const startMs = Number(this[cfg.startKey]) || 0;
            const endMs = Number(this[cfg.endKey]) || totalMs;
            const curMs = el.currentTime * 1000;
            if (curMs < Math.max(0, startMs - 150)) {
                el.currentTime = startMs / 1000;
            } else if (curMs >= endMs) {
                if (kind === 'media') {
                    el.currentTime = startMs / 1000;
                } else {
                    el.pause();
                    el.currentTime = startMs / 1000;
                }
            }
        },

        clearAudio() {
            this.setPickedAudio(null);
            const input = document.getElementById('st-audio');
            if (input) {
                input.value = '';
            }
        },

        async toggleVnRecording() {
            if (this.vnRecording) {
                this.stopVnRecording();
                return;
            }

            if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
                this.createError = 'Browser tidak mendukung perekam mikrofon (MediaRecorder). Pilih file audio sebagai alternatif.';
                return;
            }

            this.createError = '';
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                this.vnChunks = [];
                this.vnElapsedMs = 0;
                const recorder = new MediaRecorder(stream);
                this.vnRecorder = recorder;

                recorder.ondataavailable = (e) => {
                    if (e.data && e.data.size > 0) {
                        this.vnChunks.push(e.data);
                    }
                };

                recorder.onstop = () => {
                    stream.getTracks().forEach((t) => t.stop());
                    const mimeType = recorder.mimeType || 'audio/webm';
                    const ext = mimeType.includes('ogg') ? 'ogg' : 'webm';
                    const blob = new Blob(this.vnChunks, { type: mimeType });
                    const vnFile = new File([blob], `voice-note-${Date.now()}.${ext}`, { type: mimeType });
                    const recordedMs = Math.max(500, this.vnElapsedMs || 1000);
                    this.setPickedAudio(vnFile, recordedMs);
                    this.createForm.audio_duration_ms = Math.max(500, Math.min(recordedMs, this.maxDurationSeconds * 1000));
                    this.vnRecording = false;
                    if (this.vnTimer) {
                        clearInterval(this.vnTimer);
                        this.vnTimer = null;
                    }
                };

                recorder.start();
                this.vnRecording = true;
                const startedAt = Date.now();
                this.vnTimer = setInterval(() => {
                    this.vnElapsedMs = Date.now() - startedAt;
                    if (this.vnElapsedMs >= this.maxDurationSeconds * 1000) {
                        this.stopVnRecording();
                    }
                }, 100);
            } catch {
                this.createError = 'Izin mikrofon ditolak atau tidak tersedia.';
                this.vnRecording = false;
            }
        },

        stopVnRecording() {
            if (this.vnRecorder && this.vnRecorder.state !== 'inactive') {
                this.vnRecorder.stop();
            }
            if (this.vnTimer) {
                clearInterval(this.vnTimer);
                this.vnTimer = null;
            }
        },

        async submitCreate() {
            this.createLoading = true;
            this.createError = '';
            this.createErrors = {};

            const fd = new FormData();
            fd.append('title', this.createForm.title);
            fd.append('pack_name', this.createForm.pack_name);
            const effectiveAuthor = this.isAdmin() ? (this.createForm.author_name || DEFAULT_WATERMARK_AUTHOR) : DEFAULT_WATERMARK_AUTHOR;
            fd.append('author_name', effectiveAuthor);
            if (this.createForm.emojis) {
                fd.append('emojis', this.createForm.emojis);
            }
            fd.append('aspect_mode', this.createForm.aspect_mode || 'square');
            fd.append('is_public', this.createForm.is_public ? '1' : '0');
            if (this.mediaFile) {
                fd.append('image', this.mediaFile);
                if (this.mediaIsVideo && this.mediaDurationMs > 0) {
                    fd.append('media_start_ms', String(this.mediaStartMs));
                    fd.append('media_end_ms', String(this.mediaEndMs));
                }
            }
            if (this.audioFile) {
                fd.append('audio', this.audioFile);
                if (this.audioDurationTotalMs > 0) {
                    fd.append('audio_start_ms', String(this.audioStartMs));
                    fd.append('audio_end_ms', String(this.audioEndMs));
                }
                if (this.createForm.audio_duration_ms) {
                    fd.append('audio_duration_ms', String(this.createForm.audio_duration_ms));
                }
            }

            const endpoint = this.token ? '/api/stickers' : '/api/studio/guest';
            const res = await this.apiRequest('POST', endpoint, fd, true);
            this.createLoading = false;

            if (!res.ok) {
                this.createErrors = res.data?.errors || {};
                this.createError = res.data?.message || 'Gagal membuat stiker. Periksa kembali isian dan file.';
                return;
            }

            const keptAspect = this.createForm.aspect_mode || 'square';
            const keptPack = this.createForm.pack_name || this.user?.name || 'Yume Pack';
            const keptAuthor = this.isAdmin() ? (this.createForm.author_name || DEFAULT_WATERMARK_AUTHOR) : DEFAULT_WATERMARK_AUTHOR;
            localStorage.setItem(STORAGE_KEYS.aspectMode, keptAspect);
            localStorage.setItem(STORAGE_KEYS.studioDefaults, JSON.stringify({ pack_name: keptPack, author_name: keptAuthor }));

            const wasGuest = !this.token;
            if (wasGuest) {
                this.guestResult = res.data?.data || null;
                if (this.guestResult) {
                    this.guestStickers = [this.guestResult, ...this.guestStickers].slice(0, 24);
                    localStorage.setItem(STORAGE_KEYS.guestStickers, JSON.stringify(this.guestStickers));
                }
            } else {
                this.guestResult = null;
            }

            this.createForm = {
                title: '',
                pack_name: keptPack,
                author_name: keptAuthor,
                emojis: '',
                aspect_mode: keptAspect,
                is_public: true,
                audio_duration_ms: null,
            };
            this.mediaFile = null;
            this.mediaPreviewUrl = '';
            this.mediaIsVideo = false;
            this.mediaDurationMs = 0;
            this.mediaStartMs = 0;
            this.mediaEndMs = 0;
            this.clearAudio();
            const mediaInput = document.getElementById('st-image');
            if (mediaInput) {
                mediaInput.value = '';
            }
            if (wasGuest) {
                this.notify('Stiker selesai dibuat! Unduh .webp atau masuk untuk simpan & kirim ke WA.', 'ok');
                return;
            }
            this.notify('Stiker berhasil dikonversi dan disimpan.', 'ok');
            this.activeTab = 'gallery';
            await this.fetchStickers();
        },

        async fetchAdminBot() {
            if (!this.isAdmin()) {
                return;
            }
            this.adminLoading = true;
            this.adminError = '';
            const res = await this.apiRequest('GET', '/api/admin/bot');
            this.adminLoading = false;

            if (!res.ok) {
                this.adminError = res.data?.message || 'Gagal memuat pengaturan bot admin.';
                return;
            }
            if (res.data?.data) {
                this.botForm = { ...this.botForm, ...res.data.data };
                this.maxDurationSeconds = Math.max(1, Math.min(10, Number(this.botForm.max_duration_seconds) || 10));
                if (!this.botForm.worker_url) {
                    this.botForm.worker_url = 'http://127.0.0.1:4010';
                }
            }
            if (res.data?.stats) {
                this.adminStats = res.data.stats;
            }
        },

        async toggleAdminBot() {
            this.adminSaving = true;
            this.adminError = '';
            this.adminSuccess = '';
            const res = await this.apiRequest('POST', '/api/admin/bot/toggle');
            this.adminSaving = false;

            if (!res.ok) {
                this.adminError = res.data?.message || 'Gagal mengubah status bot.';
                return;
            }
            this.botForm = { ...this.botForm, ...res.data.data };
            this.adminSuccess = res.data?.message || 'Status bot diperbarui.';
            this.notify(this.adminSuccess, 'ok');
        },

        async fetchWaLinkCode() {
            if (!this.token) {
                return;
            }
            const res = await this.apiRequest('POST', '/api/whatsapp/link-code');
            if (res.ok && res.data) {
                this.waLinkInfo = res.data;
                if (this.user) {
                    this.user.whatsapp_linked = Boolean(res.data.whatsapp_linked);
                    this.user.whatsapp_jid = res.data.whatsapp_jid || null;
                    this.user.whatsapp_link_code = res.data.link_code || null;
                    this.persistSession();
                }
            }
        },

        async saveAdminBotSettings() {
            this.adminSaving = true;
            this.adminError = '';
            this.adminSuccess = '';
            const res = await this.apiRequest('PUT', '/api/admin/bot', {
                bot_name: this.botForm.bot_name,
                bot_phone: this.botForm.bot_phone || null,
                worker_url: this.botForm.worker_url || null,
                max_duration_seconds: Number(this.botForm.max_duration_seconds),
                allow_public_gallery: Boolean(this.botForm.allow_public_gallery),
            });
            this.adminSaving = false;

            if (!res.ok) {
                this.adminError = res.data?.message || 'Gagal menyimpan pengaturan bot.';
                return;
            }
            this.botForm = { ...this.botForm, ...res.data.data };
            this.maxDurationSeconds = Math.max(1, Math.min(10, Number(this.botForm.max_duration_seconds) || 10));
            this.adminSuccess = res.data?.message || 'Pengaturan disimpan.';
            this.notify(this.adminSuccess, 'ok');
        },

        async connectAdminBot(silent = false) {
            if (!silent) {
                this.adminSaving = true;
                this.adminError = '';
                this.adminSuccess = '';
            }
            const res = await this.apiRequest('POST', '/api/admin/bot/connect');
            if (!silent) {
                this.adminSaving = false;
            }

            if (!res.ok) {
                if (res.data?.data) {
                    this.botForm = { ...this.botForm, ...res.data.data };
                }
                this.stopAdminQrPolling();
                this.adminError = res.data?.message || 'Gagal menghubungkan ke worker WhatsApp.';
                return;
            }
            this.botForm = { ...this.botForm, ...res.data.data };
            this.adminQr = res.data?.qr || '';
            if (this.adminQr) {
                this.adminSuccess = 'Scan QR Code di bawah ini menggunakan WhatsApp (Perangkat Tertaut).';
                this.startAdminQrPolling();
            } else if (this.botForm.connection_status !== 'connected') {
                this.adminSuccess = 'Menyiapkan QR Code WhatsApp...';
                this.startAdminQrPolling();
            } else {
                this.stopAdminQrPolling();
                this.adminSuccess = res.data?.message || 'Bot WhatsApp terhubung.';
                if (!silent) {
                    this.notify(this.adminSuccess, 'ok');
                }
            }
        },

        startAdminQrPolling() {
            if (this.adminQrTimer) {
                return;
            }
            this.adminQrTimer = setInterval(() => {
                if (this.activeTab === 'admin' && this.botForm.connection_status !== 'connected') {
                    this.connectAdminBot(true);
                } else {
                    this.stopAdminQrPolling();
                }
            }, 2500);
        },

        stopAdminQrPolling() {
            if (this.adminQrTimer) {
                clearInterval(this.adminQrTimer);
                this.adminQrTimer = null;
            }
        },

        openEditModal(sticker) {
            this.editingId = sticker.id;
            this.editForm = {
                title: sticker.title || '',
                pack_name: sticker.pack_name || '',
                author_name: this.isAdmin() ? (sticker.author_name || DEFAULT_WATERMARK_AUTHOR) : DEFAULT_WATERMARK_AUTHOR,
                emojis: sticker.emojis || '',
                is_public: Boolean(sticker.is_public),
            };
            this.editError = '';
            this.editErrors = {};
            this.detailOpen = false;
            this.editOpen = true;
        },

        async submitEdit() {
            if (!this.editingId) {
                return;
            }
            this.editLoading = true;
            this.editError = '';
            this.editErrors = {};

            const res = await this.apiRequest('PUT', `/api/stickers/${this.editingId}`, this.editForm);
            this.editLoading = false;

            if (!res.ok) {
                this.editErrors = res.data?.errors || {};
                this.editError = res.data?.message || 'Gagal memperbarui metadata stiker.';
                return;
            }

            this.editOpen = false;
            this.notify('Metadata stiker diperbarui.', 'ok');
            await this.fetchStickers();
        },

        toggleStickerAudio(sticker) {
            if (!sticker?.audio_url) {
                return;
            }
            if (this.playingStickerId === sticker.id && this.activeAudioEl) {
                this.activeAudioEl.pause();
                this.activeAudioEl.currentTime = 0;
                this.playingStickerId = null;
                return;
            }
            if (this.activeAudioEl) {
                this.activeAudioEl.pause();
                this.activeAudioEl.currentTime = 0;
            }
            const audio = new Audio(sticker.audio_url);
            this.activeAudioEl = audio;
            this.playingStickerId = sticker.id;
            const clear = () => {
                if (this.playingStickerId === sticker.id) {
                    this.playingStickerId = null;
                }
            };
            audio.addEventListener('ended', clear);
            audio.addEventListener('error', clear);
            audio.play().catch(clear);
        },

        async inspectSticker(sticker) {
            this.detailOpen = true;
            this.detailLoading = false;
            this.detailError = '';
            this.detailSticker = sticker;

            const detailPath = this.token ? `/api/stickers/${sticker.id}` : `/api/gallery/public/${sticker.id}`;
            const res = await this.apiRequest('GET', detailPath);

            if (!res.ok) {
                if (!this.detailSticker) {
                    this.detailError = res.data?.message || 'Gagal mengambil detail stiker.';
                }
                return;
            }

            this.detailSticker = res.data?.data || this.detailSticker;
        },

        setAspectMode(mode) {
            if (mode !== 'square' && mode !== 'original') {
                return;
            }
            this.createForm.aspect_mode = mode;
            localStorage.setItem(STORAGE_KEYS.aspectMode, mode);
        },

        saveWaPhone() {
            const cleaned = String(this.sendPhone || '').trim();
            if (!cleaned) {
                this.notify('Masukkan nomor WhatsApp terlebih dahulu.', 'warn');
                return;
            }
            this.savedWaPhone = cleaned;
            localStorage.setItem(STORAGE_KEYS.savedWaPhone, cleaned);
            this.notify('Nomor WhatsApp tersimpan di perangkat ini.', 'ok');
        },

        clearSavedWaPhone() {
            this.savedWaPhone = '';
            this.sendPhone = '';
            localStorage.removeItem(STORAGE_KEYS.savedWaPhone);
            this.notify('Nomor tersimpan dihapus dari perangkat.', 'ok');
        },

        removeGuestSticker(index) {
            this.guestStickers.splice(index, 1);
            localStorage.setItem(STORAGE_KEYS.guestStickers, JSON.stringify(this.guestStickers));
        },

        openSendModal(sticker) {
            this.sendTarget = sticker;
            this.sendPhone = this.savedWaPhone || '';
            this.sendError = '';
            this.sendErrors = {};
            this.sendSuccess = '';
            this.detailOpen = false;
            this.sendOpen = true;
        },

        async submitSendWhatsApp() {
            if (!this.sendTarget) {
                return;
            }
            this.sendLoading = true;
            this.sendError = '';
            this.sendErrors = {};
            this.sendSuccess = '';

            let res;
            if (this.sendTarget.guest) {
                res = await this.apiRequest('POST', '/api/studio/guest/send-whatsapp', {
                    phone: this.sendPhone,
                    image_path: this.sendTarget.image_path,
                    audio_path: this.sendTarget.audio_path,
                    sticker_type: this.sendTarget.sticker_type,
                    pack_name: this.sendTarget.pack_name,
                    author_name: this.isAdmin() ? (this.sendTarget.author_name || DEFAULT_WATERMARK_AUTHOR) : DEFAULT_WATERMARK_AUTHOR,
                });
            } else {
                const sendPath = this.token
                    ? `/api/stickers/${this.sendTarget.id}/send-whatsapp`
                    : `/api/gallery/public/${this.sendTarget.id}/send-whatsapp`;
                res = await this.apiRequest('POST', sendPath, {
                    phone: this.sendPhone,
                });
            }
            this.sendLoading = false;

            if (!res.ok) {
                this.sendErrors = res.data?.errors || {};
                this.sendError = res.data?.message || 'Gagal mengirim stiker ke WhatsApp.';
                return;
            }

            this.sendSuccess = `Diteruskan ke nomor ${res.data?.target || this.sendPhone}.`;
            this.notify('Permintaan kirim stiker WhatsApp berhasil.', 'ok');
        },

        openDeleteModal(sticker) {
            this.deleteTarget = sticker;
            this.deleteError = '';
            this.detailOpen = false;
            this.deleteOpen = true;
        },

        async confirmDelete() {
            if (!this.deleteTarget) {
                return;
            }
            this.deleteLoading = true;
            this.deleteError = '';

            const res = await this.apiRequest('DELETE', `/api/stickers/${this.deleteTarget.id}`);
            this.deleteLoading = false;

            if (!res.ok) {
                this.deleteError = res.data?.message || 'Gagal menghapus stiker.';
                return;
            }

            this.deleteOpen = false;
            this.deleteTarget = null;
            this.notify('Stiker dan file medianya berhasil dihapus.', 'ok');
            await this.fetchStickers();
        },
    };
}

window.Alpine = Alpine;
Alpine.data('yumeSticker', yumeSticker);
Alpine.start();
