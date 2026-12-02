import Alpine from 'alpinejs';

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
        summary: 'Hanya membaca galeri dan detail stiker.',
        abilities: ['stickers:read'],
    },
    {
        value: 'edit',
        label: 'Edit',
        summary: 'Membaca dan mengubah metadata stiker milik sendiri.',
        abilities: ['stickers:read', 'stickers:update'],
    },
    {
        value: 'delete',
        label: 'Delete',
        summary: 'Membaca dan menghapus stiker milik sendiri.',
        abilities: ['stickers:read', 'stickers:delete'],
    },
    {
        value: 'manage',
        label: 'Manage',
        summary: 'Akses penuh studio (read, create, update, delete, send WA).',
        abilities: ['stickers:read', 'stickers:create', 'stickers:update', 'stickers:delete', 'stickers:send'],
    },
];

function yumeSticker() {
    return {
        theme: 'light',
        mobileTab: 'studio',
        authTab: 'login',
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
        waPhone: '',
        waLoading: false,
        waMessage: '',
        waTone: 'ok',

        deleteOpen: false,
        deleteTarget: null,
        deleteLoading: false,
        deleteError: '',

        playingAudioId: null,
        activeAudioEl: null,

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

        formatBytes(bytes) {
            const val = Number(bytes || 0);
            if (val < 1024) {
                return `${val} B`;
            }
            return `${(val / 1024).toFixed(1)} KB`;
        },

        typeLabel(type) {
            if (type === 'audio') {
                return 'Audio Sticker';
            }
            if (type === 'animated') {
                return 'Animasi';
            }
            return 'Statis';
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

        async apiRequest(method, path, body = null, isFormData = false) {
            const started = performance.now();
            const headers = { Accept: 'application/json' };
            if (body !== null && !isFormData) {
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
                    body: body !== null ? (isFormData ? body : JSON.stringify(body)) : undefined,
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

        async submitRegister() {
            this.authLoading = true;
            this.authError = '';
            this.authErrors = {};
            this.authSuccess = '';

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
            this.notify('Akun baru terdaftar. Silakan masuk dengan mode token pilihan Anda.', 'ok');
        },

        async submitLogin() {
            this.authLoading = true;
            this.authError = '';
            this.authErrors = {};
            this.authSuccess = '';

            const res = await this.apiRequest('POST', '/api/login', this.loginForm);
            this.authLoading = false;

            if (!res.ok) {
                this.authErrors = res.data?.errors || {};
                this.authError = res.data?.message || 'Login gagal. Periksa email dan password.';
                return;
            }

            this.token = res.data.token;
            this.mode = res.data.mode || this.loginForm.mode;
            this.abilities = res.data.abilities || [];
            this.user = res.data.user || null;
            this.persistSession();

            this.loginForm.password = '';
            this.mobileTab = 'studio';
            this.notify(`Masuk berhasil dengan mode ${this.mode}.`, 'ok');
            await this.fetchStickers();
        },

        async checkProfile() {
            const res = await this.apiRequest('GET', '/api/profile');
            if (!res.ok) {
                if (res.status === 401) {
                    this.clearSession();
                    this.notify('Sesi token sudah tidak berlaku. Silakan masuk kembali.', 'warn');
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
            this.clearSession();
            this.notify('Token dicabut dan sesi berakhir.', 'ok');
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
                    this.stickersError = 'Token tidak valid atau sudah dicabut. Masuk ulang untuk memuat galeri stiker.';
                } else if (res.status === 403) {
                    this.stickersError = 'Token aktif tidak memiliki ability stickers:read.';
                } else {
                    this.stickersError = res.data?.message || 'Gagal memuat galeri stiker dari server.';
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

        onImageSelected(event) {
            const file = event.target.files?.[0] || null;
            this.imageFile = file;
            if (this.imagePreviewUrl) {
                URL.revokeObjectURL(this.imagePreviewUrl);
            }
            this.imagePreviewUrl = file ? URL.createObjectURL(file) : '';
        },

        onAudioSelected(event) {
            const file = event.target.files?.[0] || null;
            this.audioFile = file;
            if (this.audioPreviewUrl) {
                URL.revokeObjectURL(this.audioPreviewUrl);
            }
            this.audioPreviewUrl = file ? URL.createObjectURL(file) : '';
            this.createForm.audio_duration_ms = null;

            if (file) {
                const probe = new Audio(this.audioPreviewUrl);
                probe.addEventListener('loadedmetadata', () => {
                    if (Number.isFinite(probe.duration) && probe.duration > 0) {
                        this.createForm.audio_duration_ms = Math.min(5000, Math.round(probe.duration * 1000));
                    }
                });
            }
        },

        async submitCreate() {
            this.createLoading = true;
            this.createError = '';
            this.createErrors = {};

            const formData = new FormData();
            formData.append('title', this.createForm.title);
            formData.append('pack_name', this.createForm.pack_name);
            formData.append('author_name', this.createForm.author_name);
            if (this.createForm.emojis) {
                formData.append('emojis', this.createForm.emojis);
            }
            formData.append('is_public', this.createForm.is_public ? '1' : '0');
            if (this.imageFile) {
                formData.append('image', this.imageFile);
            }
            if (this.audioFile) {
                formData.append('audio', this.audioFile);
                if (this.createForm.audio_duration_ms) {
                    formData.append('audio_duration_ms', String(this.createForm.audio_duration_ms));
                }
            }

            const res = await this.apiRequest('POST', '/api/stickers', formData, true);
            this.createLoading = false;

            if (!res.ok) {
                this.createErrors = res.data?.errors || {};
                this.createError =
                    res.status === 403
                        ? res.data?.message || 'Aksi ditolak (403). Token tidak memiliki ability stickers:create.'
                        : res.data?.message || 'Gagal mengunggah stiker. Periksa isian form.';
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
            if (this.editingId === null) {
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
                        ? res.data?.message || 'Aksi ubah ditolak (403). Periksa ability token atau kepemilikan stiker.'
                        : res.data?.message || 'Gagal memperbarui metadata stiker.';
                return;
            }

            this.editOpen = false;
            this.notify('Metadata stiker berhasil diperbarui.', 'ok');
            await this.fetchStickers();
        },

        async inspectSticker(sticker) {
            this.detailOpen = true;
            this.detailLoading = true;
            this.detailError = '';
            this.detailSticker = null;
            this.waMessage = '';

            const res = await this.apiRequest('GET', `/api/stickers/${sticker.id}`);
            this.detailLoading = false;

            if (!res.ok) {
                this.detailError =
                    res.status === 403
                        ? res.data?.message || 'Akses ditolak (403). Stiker privat hanya dapat dilihat pemiliknya.'
                        : res.data?.message || 'Gagal mengambil detail stiker.';
                return;
            }

            this.detailSticker = res.data?.data || null;
        },

        async sendToWhatsApp() {
            if (!this.detailSticker) {
                return;
            }
            this.waLoading = true;
            this.waMessage = '';

            const res = await this.apiRequest('POST', `/api/stickers/${this.detailSticker.id}/send-whatsapp`, {
                phone: this.waPhone,
            });
            this.waLoading = false;

            if (!res.ok) {
                this.waTone = res.status === 503 || res.status === 403 ? 'warn' : 'err';
                this.waMessage = res.data?.errors?.phone?.[0] || res.data?.message || 'Gagal mengirim stiker ke WhatsApp.';
                return;
            }

            this.waTone = 'ok';
            this.waMessage = `Stiker diteruskan ke nomor ${res.data?.target}.`;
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
                        ? res.data?.message || 'Aksi hapus ditolak (403). Pastikan token punya ability stickers:delete dan Anda pemiliknya.'
                        : res.data?.message || 'Gagal menghapus stiker.';
                return;
            }

            this.deleteOpen = false;
            this.deleteTarget = null;
            this.notify('Stiker dan file medianya berhasil dihapus.', 'ok');
            await this.fetchStickers();
        },

        toggleCardAudio(sticker) {
            if (!sticker.audio_url) {
                return;
            }
            if (this.activeAudioEl) {
                this.activeAudioEl.pause();
                this.activeAudioEl = null;
            }
            if (this.playingAudioId === sticker.id) {
                this.playingAudioId = null;
                return;
            }
            const audio = new Audio(sticker.audio_url);
            this.activeAudioEl = audio;
            this.playingAudioId = sticker.id;
            audio.addEventListener('ended', () => {
                if (this.playingAudioId === sticker.id) {
                    this.playingAudioId = null;
                }
            });
            audio.play().catch(() => {
                this.playingAudioId = null;
            });
        },
    };
}

window.Alpine = Alpine;
Alpine.data('yumeSticker', yumeSticker);
Alpine.start();
