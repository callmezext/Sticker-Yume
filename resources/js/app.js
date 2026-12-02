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

const STORAGE_KEYS = {
    theme: 'yume_sticker_theme',
    token: 'yume_sticker_token',
    mode: 'yume_sticker_mode',
    user: 'yume_sticker_user',
    abilities: 'yume_sticker_abilities',
};

const MODE_OPTIONS = [
    {
        value: 'read',
        label: 'Read',
        summary: 'Hanya melihat daftar dan detail stiker.',
        abilities: ['stickers:read'],
    },
    {
        value: 'edit',
        label: 'Edit',
        summary: 'Melihat dan mengubah metadata stiker milik sendiri.',
        abilities: ['stickers:read', 'stickers:update'],
    },
    {
        value: 'delete',
        label: 'Delete',
        summary: 'Melihat dan menghapus stiker milik sendiri.',
        abilities: ['stickers:read', 'stickers:delete'],
    },
    {
        value: 'manage',
        label: 'Manage',
        summary: 'Akses penuh CRUD stiker, audio, dan kirim WhatsApp.',
        abilities: ['stickers:read', 'stickers:create', 'stickers:update', 'stickers:delete', 'stickers:send'],
    },
];

function yumeSticker() {
    return {
        theme: 'light',
        mobileTab: 'studio',
        authTab: 'login',
        otpChannel: 'email',
        firebaseReady: isFirebaseConfigured(),
        modeOptions: MODE_OPTIONS,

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
            name: '',
            email: '',
            password: '',
            password_confirmation: '',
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

        createOpen: false,
        createForm: {
            title: '',
            pack_name: 'Yume Pack',
            author_name: '',
            emojis: '',
            is_public: true,
            audio_duration_ms: null,
        },
        imageFile: null,
        imagePreviewUrl: '',
        audioFile: null,
        audioPreviewUrl: '',
        createLoading: false,
        createError: '',
        createErrors: {},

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

            this.token = localStorage.getItem(STORAGE_KEYS.token) || '';
            this.mode = localStorage.getItem(STORAGE_KEYS.mode) || 'manage';

            try {
                this.user = JSON.parse(localStorage.getItem(STORAGE_KEYS.user) || 'null');
                this.abilities = JSON.parse(localStorage.getItem(STORAGE_KEYS.abilities) || '[]');
            } catch {
                this.user = null;
                this.abilities = [];
            }

            if (this.token) {
                this.refreshProfileAndStickers();
            }
        },

        applyTheme() {
            document.documentElement.setAttribute('data-theme', this.theme);
        },

        toggleTheme() {
            this.theme = this.theme === 'dark' ? 'light' : 'dark';
            localStorage.setItem(STORAGE_KEYS.theme, this.theme);
            this.applyTheme();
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
            this.createOpen = false;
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
            this.mode = data.mode || this.loginForm.mode;
            this.abilities = data.abilities || [];
            this.user = data.user || null;
            this.persistSession();

            this.loginForm.password = '';
            this.mobileTab = 'studio';
            this.notify(`Masuk berhasil (${this.user?.auth_provider || 'local'}, mode ${this.mode}).`, 'ok');
            await this.fetchStickers();
        },

        async exchangeFirebaseIdToken(idToken) {
            const res = await this.apiRequest('POST', '/api/auth/firebase', {
                id_token: idToken,
                mode: this.loginForm.mode,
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

        async submitRegister() {
            this.authLoading = true;
            this.authError = '';
            this.authErrors = {};
            this.authSuccess = '';

            if (this.registerForm.password !== this.registerForm.password_confirmation) {
                this.authLoading = false;
                this.authErrors = { password: ['Konfirmasi password tidak cocok.'] };
                this.authError = 'Periksa kembali konfirmasi password Anda.';
                return;
            }

            if (this.firebaseReady) {
                try {
                    const { idToken } = await firebaseRegisterEmail(
                        this.registerForm.name,
                        this.registerForm.email,
                        this.registerForm.password
                    );
                    this.registerForm = { name: '', email: '', password: '', password_confirmation: '' };
                    await this.exchangeFirebaseIdToken(idToken);
                    this.authLoading = false;
                    return;
                } catch (error) {
                    if (error?.code !== 'auth/operation-not-allowed') {
                        this.authError = formatFirebaseError(error);
                        this.authLoading = false;
                        return;
                    }
                }
            }

            const res = await this.apiRequest('POST', '/api/register', this.registerForm);
            this.authLoading = false;

            if (!res.ok) {
                this.authErrors = res.data?.errors || {};
                this.authError = res.data?.message || 'Registrasi gagal. Periksa kembali isian form.';
                return;
            }

            this.loginForm.email = this.registerForm.email;
            this.loginForm.password = this.registerForm.password;
            this.registerForm = { name: '', email: '', password: '', password_confirmation: '' };
            this.authTab = 'login';
            this.authSuccess = 'Akun berhasil dibuat. Pilih mode token lalu masuk.';
            this.notify('Akun terdaftar. Silakan masuk dengan mode token pilihan Anda.', 'ok');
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

            const res = await this.apiRequest('POST', '/api/login', this.loginForm);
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
                mode: this.loginForm.mode,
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
                this.authSuccess = 'Kode OTP SMS dikirim melalui Firebase Auth. Masukkan 6 digit kodenya.';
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
            this.notify(`Profil aktif: ${this.user?.name || 'User'}`, 'ok');
        },

        async logout() {
            if (this.token) {
                await this.apiRequest('POST', '/api/logout');
            }
            await firebaseSignOutSafe();
            this.clearSession();
            this.notify('Token dicabut dan sesi Firebase diakhiri.', 'ok');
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
            this.persistSession();
            await this.fetchStickers();
        },

        async fetchStickers() {
            if (!this.token) {
                return;
            }
            this.stickersLoading = true;
            this.stickersError = '';
            this.stickersErrorStatus = null;

            const params = new URLSearchParams();
            if (this.filterMine) {
                params.set('mine', '1');
            }
            if (this.filterType) {
                params.set('type', this.filterType);
            }
            if (this.searchQuery.trim() !== '') {
                params.set('q', this.searchQuery.trim());
            }
            const qs = params.toString();
            const path = qs ? `/api/stickers?${qs}` : '/api/stickers';

            const res = await this.apiRequest('GET', path);
            this.stickersLoading = false;

            if (!res.ok) {
                this.stickersErrorStatus = res.status;
                if (res.status === 401) {
                    this.stickersError = 'Token tidak valid atau sudah dicabut. Masuk ulang untuk memuat studio.';
                } else if (res.status === 403) {
                    this.stickersError = 'Token aktif tidak memiliki ability stickers:read.';
                } else {
                    this.stickersError = res.data?.message || 'Gagal memuat daftar stiker dari server.';
                }
                return;
            }

            this.stickers = Array.isArray(res.data?.data) ? res.data.data : [];
        },

        openCreateModal() {
            if (!this.token) {
                this.mobileTab = 'session';
                this.notify('Masuk terlebih dahulu untuk membuat stiker.', 'warn');
                return;
            }
            this.createForm = {
                title: '',
                pack_name: 'Yume Pack',
                author_name: this.user?.name || '',
                emojis: '',
                is_public: true,
                audio_duration_ms: null,
            };
            this.imageFile = null;
            this.imagePreviewUrl = '';
            this.audioFile = null;
            this.audioPreviewUrl = '';
            this.createError = '';
            this.createErrors = {};
            this.createOpen = true;
        },

        onImagePicked(event) {
            const file = event.target.files?.[0] || null;
            this.imageFile = file;
            if (this.imagePreviewUrl) {
                URL.revokeObjectURL(this.imagePreviewUrl);
                this.imagePreviewUrl = '';
            }
            if (file) {
                this.imagePreviewUrl = URL.createObjectURL(file);
            }
        },

        onAudioPicked(event) {
            const file = event.target.files?.[0] || null;
            this.audioFile = file;
            this.createForm.audio_duration_ms = null;
            if (this.audioPreviewUrl) {
                URL.revokeObjectURL(this.audioPreviewUrl);
                this.audioPreviewUrl = '';
            }
            if (file) {
                const url = URL.createObjectURL(file);
                this.audioPreviewUrl = url;
                const probe = new Audio(url);
                probe.addEventListener('loadedmetadata', () => {
                    if (Number.isFinite(probe.duration)) {
                        this.createForm.audio_duration_ms = Math.min(Math.round(probe.duration * 1000), 5000);
                    }
                });
            }
        },

        async submitCreate() {
            this.createLoading = true;
            this.createError = '';
            this.createErrors = {};

            const fd = new FormData();
            fd.append('title', this.createForm.title);
            fd.append('pack_name', this.createForm.pack_name);
            fd.append('author_name', this.createForm.author_name);
            if (this.createForm.emojis) {
                fd.append('emojis', this.createForm.emojis);
            }
            fd.append('is_public', this.createForm.is_public ? '1' : '0');
            if (this.imageFile) {
                fd.append('image', this.imageFile);
            }
            if (this.audioFile) {
                fd.append('audio', this.audioFile);
                if (this.createForm.audio_duration_ms) {
                    fd.append('audio_duration_ms', String(this.createForm.audio_duration_ms));
                }
            }

            const res = await this.apiRequest('POST', '/api/stickers', fd, true);
            this.createLoading = false;

            if (!res.ok) {
                this.createErrors = res.data?.errors || {};
                this.createError =
                    res.status === 403
                        ? res.data?.message || 'Aksi ditolak (403). Token membutuhkan ability stickers:create.'
                        : res.data?.message || 'Gagal membuat stiker. Periksa kembali isian dan file.';
                return;
            }

            this.createOpen = false;
            this.notify('Stiker berhasil dikonversi dan disimpan.', 'ok');
            await this.fetchStickers();
        },

        openEditModal(sticker) {
            this.editingId = sticker.id;
            this.editForm = {
                title: sticker.title || '',
                pack_name: sticker.pack_name || '',
                author_name: sticker.author_name || '',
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
                this.editError =
                    res.status === 403
                        ? res.data?.message || 'Aksi ubah ditolak (403). Periksa ability stickers:update atau kepemilikan.'
                        : res.data?.message || 'Gagal memperbarui metadata stiker.';
                return;
            }

            this.editOpen = false;
            this.notify('Metadata stiker diperbarui.', 'ok');
            await this.fetchStickers();
        },

        async inspectSticker(sticker) {
            this.detailOpen = true;
            this.detailLoading = true;
            this.detailError = '';
            this.detailSticker = null;

            const res = await this.apiRequest('GET', `/api/stickers/${sticker.id}`);
            this.detailLoading = false;

            if (!res.ok) {
                this.detailError = res.data?.message || 'Gagal mengambil detail stiker.';
                return;
            }

            this.detailSticker = res.data?.data || null;
        },

        openSendModal(sticker) {
            this.sendTarget = sticker;
            this.sendPhone = '';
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

            const res = await this.apiRequest('POST', `/api/stickers/${this.sendTarget.id}/send-whatsapp`, {
                phone: this.sendPhone,
            });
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
                this.deleteError =
                    res.status === 403
                        ? res.data?.message || 'Aksi hapus ditolak (403). Periksa ability stickers:delete atau kepemilikan.'
                        : res.data?.message || 'Gagal menghapus stiker.';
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
