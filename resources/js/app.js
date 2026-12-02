import Alpine from 'alpinejs';

const STORAGE_KEYS = {
    theme: 'yume_gateway_theme',
    token: 'yume_gateway_token',
    mode: 'yume_gateway_mode',
    user: 'yume_gateway_user',
    abilities: 'yume_gateway_abilities',
};

const MODE_OPTIONS = [
    {
        value: 'read',
        label: 'Read',
        summary: 'Hanya membaca daftar dan detail blog milik sendiri.',
        abilities: ['blogs:read'],
    },
    {
        value: 'edit',
        label: 'Edit',
        summary: 'Membaca dan mengubah blog milik sendiri.',
        abilities: ['blogs:read', 'blogs:update'],
    },
    {
        value: 'delete',
        label: 'Delete',
        summary: 'Membaca dan menghapus blog milik sendiri.',
        abilities: ['blogs:read', 'blogs:delete'],
    },
    {
        value: 'manage',
        label: 'Manage',
        summary: 'Akses penuh CRUD (read, create, update, delete).',
        abilities: ['blogs:read', 'blogs:create', 'blogs:update', 'blogs:delete'],
    },
];

function yumeGateway() {
    return {
        theme: 'light',
        mobileTab: 'feed',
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

        blogs: [],
        blogsLoading: false,
        blogsError: '',
        blogsErrorStatus: null,
        filterMine: false,
        searchQuery: '',

        editorOpen: false,
        editorMode: 'create',
        editingId: null,
        blogForm: {
            title: '',
            content: '',
        },
        editorLoading: false,
        editorError: '',
        editorErrors: {},

        detailOpen: false,
        detailLoading: false,
        detailError: '',
        detailBlog: null,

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
                this.refreshProfileAndBlogs();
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

        hasAbility(ability) {
            return Array.isArray(this.abilities) && (this.abilities.includes(ability) || this.abilities.includes('*'));
        },

        initials(name) {
            if (!name || typeof name !== 'string') {
                return 'YG';
            }
            const parts = name.trim().split(/\s+/);
            return parts.slice(0, 2).map((p) => p.charAt(0).toUpperCase()).join('') || 'YG';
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
            this.editorOpen = false;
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
            this.blogs = [];
            this.blogsError = '';
            this.blogsErrorStatus = null;
            this.showFullToken = false;
            this.persistSession();
        },

        async apiRequest(method, path, body = null) {
            const started = performance.now();
            const headers = {
                Accept: 'application/json',
            };
            if (body !== null) {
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
                    body: body !== null ? JSON.stringify(body) : undefined,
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
            this.mobileTab = 'feed';
            this.notify(`Masuk berhasil dengan mode ${this.mode}.`, 'ok');
            await this.fetchBlogs();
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

        async refreshProfileAndBlogs() {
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
            await this.fetchBlogs();
        },

        async fetchBlogs() {
            if (!this.token) {
                return;
            }
            this.blogsLoading = true;
            this.blogsError = '';
            this.blogsErrorStatus = null;

            const params = new URLSearchParams();
            if (this.filterMine) {
                params.set('mine', '1');
            }
            if (this.searchQuery.trim() !== '') {
                params.set('q', this.searchQuery.trim());
            }
            const queryString = params.toString();
            const path = queryString ? `/api/blogs?${queryString}` : '/api/blogs';

            const res = await this.apiRequest('GET', path);
            this.blogsLoading = false;

            if (!res.ok) {
                this.blogsErrorStatus = res.status;
                if (res.status === 401) {
                    this.blogsError = 'Token tidak valid atau sudah dicabut. Masuk ulang untuk memuat daftar blog.';
                } else if (res.status === 403) {
                    this.blogsError = 'Token aktif tidak memiliki ability blogs:read.';
                } else {
                    this.blogsError = res.data?.message || 'Gagal memuat daftar blog dari server.';
                }
                return;
            }

            this.blogs = Array.isArray(res.data?.data) ? res.data.data : [];
        },

        openCreateModal() {
            if (!this.token) {
                this.mobileTab = 'session';
                this.notify('Masuk terlebih dahulu untuk menulis blog.', 'warn');
                return;
            }
            this.editorMode = 'create';
            this.editingId = null;
            this.blogForm = { title: '', content: '' };
            this.editorError = '';
            this.editorErrors = {};
            this.editorOpen = true;
        },

        openEditModal(blog) {
            this.editorMode = 'edit';
            this.editingId = blog.id;
            this.blogForm = {
                title: blog.title || '',
                content: blog.content || '',
            };
            this.editorError = '';
            this.editorErrors = {};
            this.detailOpen = false;
            this.editorOpen = true;
        },

        async submitBlog() {
            this.editorLoading = true;
            this.editorError = '';
            this.editorErrors = {};

            const isEdit = this.editorMode === 'edit' && this.editingId !== null;
            const method = isEdit ? 'PUT' : 'POST';
            const path = isEdit ? `/api/blog/${this.editingId}` : '/api/blogs';

            const res = await this.apiRequest(method, path, this.blogForm);
            this.editorLoading = false;

            if (!res.ok) {
                this.editorErrors = res.data?.errors || {};
                if (res.status === 403) {
                    this.editorError = res.data?.message || 'Aksi ditolak (403). Periksa ability token atau kepemilikan blog.';
                } else {
                    this.editorError = res.data?.message || 'Gagal menyimpan blog. Periksa kembali isian form.';
                }
                return;
            }

            this.editorOpen = false;
            this.notify(isEdit ? 'Perubahan blog disimpan.' : 'Blog baru berhasil diterbitkan.', 'ok');
            await this.fetchBlogs();
        },

        async inspectBlog(blog) {
            this.detailOpen = true;
            this.detailLoading = true;
            this.detailError = '';
            this.detailBlog = null;

            const res = await this.apiRequest('GET', `/api/blog/${blog.id}`);
            this.detailLoading = false;

            if (!res.ok) {
                this.detailError =
                    res.status === 403
                        ? res.data?.message || 'Akses ditolak (403). Hanya pemilik blog yang dapat melihat detail ini.'
                        : res.data?.message || 'Gagal mengambil detail blog.';
                return;
            }

            this.detailBlog = res.data?.data || null;
        },

        openDeleteModal(blog) {
            this.deleteTarget = blog;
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

            const res = await this.apiRequest('DELETE', `/api/blog/${this.deleteTarget.id}`);
            this.deleteLoading = false;

            if (!res.ok) {
                this.deleteError =
                    res.status === 403
                        ? res.data?.message || 'Aksi hapus ditolak (403). Pastikan token punya ability blogs:delete dan Anda pemiliknya.'
                        : res.data?.message || 'Gagal menghapus blog.';
                return;
            }

            this.deleteOpen = false;
            this.deleteTarget = null;
            this.notify('Blog berhasil dihapus.', 'ok');
            await this.fetchBlogs();
        },
    };
}

window.Alpine = Alpine;
Alpine.data('yumeGateway', yumeGateway);
Alpine.start();
