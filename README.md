# YUME STICKER

Aplikasi full-stack **Sticker & Audio Sticker Studio** berbasis **Laravel 13**, **Laravel Sanctum v4**, **Pest v4**, `ffmpeg`, worker WhatsApp (`@whiskeysockets/baileys`), dan antarmuka **Colorless Liquid Glass** (Blade + Alpine.js v3 + Tailwind CSS v4 + Vite 8).

- **Live Demo:** https://sticker.yume.tech
- **OpenAPI Docs:** https://sticker.yume.tech/docs/api
- **Repository:** https://github.com/callmezext/Sticker-Yume
- - **Saluran:** [https://github.com/callmezext/Sticker-Yume](https://whatsapp.com/channel/0029Vb9eUss2UPBAs5r0QC1s)

---

## Fitur Utama

1. **Sticker & Audio Sticker Studio (Mode Tamu & Login)**
   - Mendukung unggah gambar (`PNG`, `JPG`, `WebP`), animasi (`GIF`), dan video pendek (`MP4`, `WebM`, `MOV`), lengkap dengan **pemotongan durasi (trimming)** `media_start_ms`–`media_end_ms` dan `audio_start_ms`–`audio_end_ms` hingga **maks 10 detik** (`10000 ms`, dapat dikonfigurasi lewat `BotSetting`).
   - Konversi otomatis ke kanvas stiker **WebP 512x512** via `ffmpeg` dengan pilihan `aspect_mode`, optimasi ukuran agar sesuai batas WhatsApp (`<= 950 KiB`), serta pembatasan proses `ffmpeg` konkuren (`MAX_CONCURRENT_FFMPEG = 2`).
   - Dukungan **Audio Sticker** (unggah audio `MP3`/`OGG`/`WAV`/`M4A`/`WebM`, ekstrak audio dari video, atau rekam VN langsung maks 10 detik) yang dinormalisasi ke **OGG Opus mono 48 kHz**.
   - **Mode Tamu & Galeri Publik:**
     - `POST /api/studio/guest` untuk membuat dan mengunduh `.webp` tanpa login.
     - `POST /api/studio/guest/send-whatsapp` untuk mengirim stiker tamu langsung ke WhatsApp.
     - `GET /api/gallery/public`, `GET /api/gallery/public/{id}`, dan `POST /api/gallery/public/{id}/send-whatsapp` untuk menjelajah & mengirim stiker publik tanpa harus login.

2. **Galeri Grid & Pemutar Suara**
   - Tampilan grid responsif (`3` kolom di mobile, `4` kolom di desktop) dengan tombol **ikon speaker semi-transparan** untuk memutar suara langsung.
   - Klik kartu stiker untuk membuka **pop-up detail** berisi pratinjau besar, pemutar audio, `share_code` (`STK-...`), serta aksi **Ambil di WA**, **Kirim WA**, **Unduh .webp**, **Ubah Metadata**, dan **Hapus**.

3. **Integrasi WhatsApp Bot & Saluran (`wa-worker`)**
   - **Native Audio Sticker (`AudioStickerMessage`):** mengirim gambar stiker dan suara dalam **1 pesan** stiker WhatsApp bersuara.
   - **Watermark EXIF Otomatis:** menyematkan metadata `sticker-pack-name` (custom dari pengguna) dan `sticker-pack-publisher` / author yang secara default terkunci ke `https://sticker.yume.tech` (khusus `admin` dapat melakukan override) serta `emojis` ke chunk `EXIF` WebP.
   - **Tautan Permanen (`LINK <kode>`):** pengguna cukup klik tautan `wa.me` di tab Akun untuk menautkan `whatsapp_jid` secara permanen tanpa kendala cold-chat.
   - **Klaim Kode (`AMBIL <kode>`):** pengguna dapat mengambil stiker langsung dari chat WhatsApp dengan mengirim `AMBIL STK-...`.
   - **WhatsApp Channel (`@newsletter`) & Auto-Relay:** siaran stiker baru secara asinkron (`async: true`) ke saluran target, lengkap dengan endpoint `/channel-info`, `/channel-follow`, `/channel-messages`, `/channel-relay-latest`, serta pengendali **Auto-Relay** (`/auto-relay`) dengan batas kuota per jam, interval minimum, dan jitter.

4. **Autentikasi, Otorisasi, Rate Limiting & Performa**
   - **Google Sign-In** (Firebase ID Token RS256 -> Sanctum Bearer Token).
   - **Daftar dengan Email + OTP 6 Digit + Password (`POST /api/register/otp`):** cukup email, verifikasi OTP email, dan password.
   - **Masuk Klasik & OTP (`POST /api/login`, `/api/auth/otp/request`, `/api/auth/otp/verify`)** + SMS HP Firebase.
   - **Sanctum Token Abilities & Ownership:** `stickers:create`, `stickers:read`, `stickers:update`, `stickers:delete`, `stickers:send`, role `admin` untuk Dashboard Bot, serta `EnsureOwnerTrait` + `StickerOwnership`.
   - **Rate Limiting (`429 Too Many Requests`):** `sticker-create` (10 permintaan/menit per user atau IP) dan `sticker-send` (6 permintaan/menit per user atau IP).
   - **SQLite WAL Tuning:** konfigurasi default `DB_JOURNAL_MODE=WAL`, `DB_SYNCHRONOUS=NORMAL`, dan `DB_BUSY_TIMEOUT=15000` pada `config/database.php` untuk menjaga kestabilan akses konkuren.

5. **Antarmuka Liquid Glass & Pengaturan**
   - Tema kaca transparan tanpa warna dengan background video responsif (Landscape `1024x576` di desktop, Portrait `576x1024` di mobile).
   - Dock navigasi bawah dengan animasi pill geser mulus (`Bikin | Galeri | Masuk/Akun | Donasi | Admin`) dan persistensi tab saat refresh.
   - Pengaturan bahasa (**Indonesia / English**) di tab **Akun**, menu **Donasi (Saweria)**, serta sinkronisasi `maxDurationSeconds` dan `botPhone` langsung dari `BotSetting`.

---

## Checklist Penugasan Praktikum (Yang Harus Ditempel di Laporan)

Gunakan daftar ini saat menyusun atau mengumpulkan laporan praktikum:

1. **Identitas Praktikan** pada [LAPORAN_PRAKTIKUM.md](./LAPORAN_PRAKTIKUM.md):
   - Isi Nama Lengkap, NIM, Kelas, Mata Kuliah, dan Nama Dosen/Asisten.
2. **Tautan Proyek:**
   - Repository GitHub: `https://github.com/callmezext/Sticker-Yume`
   - URL Aplikasi Live: `https://sticker.yume.tech`
   - Dokumentasi OpenAPI: `https://sticker.yume.tech/docs/api`
3. **Screenshot Pengujian 6 Syarat Wajib API (Postman / Web / Terminal):**
   - **Authentikasi:** screenshot proses Register (`POST /api/register/otp` / `POST /api/register`), Login (`POST /api/login`), dan Get Profile (`GET /api/profile`) yang menampilkan Bearer Token & User.
   - **Otorisasi:** screenshot response `401 Unauthorized` (tanpa token) dan `403 Forbidden` (akses dengan token ability terbatas ke endpoint `POST`/`PUT`/`DELETE`, atau akses stiker privat milik user lain).
   - **CRUD + Media:** screenshot Create (`201 Created`), Browse/Read (`200 OK`), Update metadata (`200 OK`), dan Delete (`200 OK`).
   - **Validation & Rate Limit:** screenshot response `422 Unprocessable Entity` (contoh: judul kosong, format file salah, author selain watermark default oleh non-admin, atau durasi audio > 10000 ms) serta `429 Too Many Requests` saat melewati batas rate limiter.
   - **Automated Testing (Integration & Unit):** jalankan `php artisan test --compact` pada environment development (dengan dependency dev terpasang).
   - **OpenAPI & Antarmuka:** screenshot halaman `/docs/api`, tampilan Studio/Galeri di `https://sticker.yume.tech`, dan contoh stiker bersuara yang terkirim di WhatsApp.

---

## Ringkasan Endpoint API (Laravel)

| Method | Endpoint | Akses / Middleware | Fungsi |
| --- | --- | --- | --- |
| `POST` | `/api/register` | Publik | Registrasi klasik (Postman/API) |
| `POST` | `/api/register/otp` | Publik | Registrasi web via Email + OTP 6 digit + Password |
| `POST` | `/api/login` | Publik | Login dan terbitkan Bearer Token (`mode`) |
| `POST` | `/api/auth/firebase` | Publik | Bridge Google / Email / Phone Firebase ke Sanctum |
| `POST` | `/api/auth/otp/request` | Publik | Kirim kode OTP 6 digit ke email |
| `POST` | `/api/auth/otp/verify` | Publik | Verifikasi OTP 6 digit & login |
| `POST` | `/api/studio/guest` | Publik (`throttle:sticker-create`) | Konversi stiker WebP/Audio mode tamu (maks 10x/menit) |
| `POST` | `/api/studio/guest/send-whatsapp` | Publik (`throttle:sticker-send`) | Kirim stiker tamu ke WhatsApp (maks 6x/menit) |
| `GET` | `/api/gallery/public` | Publik | Jelajah galeri stiker publik |
| `GET` | `/api/gallery/public/{id}` | Publik | Detail stiker publik |
| `POST` | `/api/gallery/public/{id}/send-whatsapp` | Publik (`throttle:sticker-send`) | Kirim stiker publik ke WhatsApp (maks 6x/menit) |
| `POST` | `/api/wa-worker/link` | Internal Worker | Sinkronisasi tautan `whatsapp_jid` dari worker |
| `GET` | `/api/wa-worker/sticker/{code}` | Internal Worker | Klaim stiker berdasarkan `share_code` (`STK-...`) |
| `GET` | `/api/profile` | `auth:sanctum` | Profil user & abilities aktif |
| `POST` | `/api/logout` | `auth:sanctum` | Cabut token aktif |
| `POST` | `/api/whatsapp/link-code` | `auth:sanctum` | Buat kode tautan permanen `LINK YUME-...` |
| `GET` | `/api/stickers` | `stickers:read` | Daftar stiker (`?mine=1`, `?type=`, `?q=`) |
| `POST` | `/api/stickers` | `stickers:create`, `throttle:sticker-create` | Buat & simpan stiker ke galeri (maks 10x/menit) |
| `GET` | `/api/stickers/{id}` | `stickers:read` | Detail stiker |
| `PUT` | `/api/stickers/{id}` | `stickers:update` | Ubah metadata stiker (khusus pemilik) |
| `DELETE` | `/api/stickers/{id}` | `stickers:delete` | Hapus stiker & file media (khusus pemilik) |
| `POST` | `/api/stickers/{id}/send-whatsapp` | `stickers:send`, `throttle:sticker-send` | Kirim stiker ke WhatsApp via `wa-worker` (maks 6x/menit) |
| `GET/PUT/POST` | `/api/admin/bot*` | `admin` | Kelola bot WhatsApp, QR login, & batas durasi |

### Endpoint Internal Worker WhatsApp (`wa-worker`, default `127.0.0.1:4010`)

- `GET /health` — Status koneksi worker, QR/state bot, dan ringkasan konfigurasi.
- `POST /connect` — Memulai / menghubungkan ulang sesi Baileys.
- `POST /send-sticker` — Mengirim stiker statis/animasi/audio sticker ke chat atau `@newsletter` (mendukung mode `async: true`).
- `GET /auto-relay` & `POST /auto-relay` — Membaca atau memperbarui status Auto-Relay antarsaluran WhatsApp.
- `GET /channel-info`, `POST /channel-follow`, `GET /channel-messages`, `POST /channel-relay-latest` — Utilitas inspeksi, follow, dan relay pesan saluran `@newsletter`.

---

## Instalasi & Menjalankan Lokal

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan test --compact
php artisan serve --port=8091
```

Opsional (untuk worker WhatsApp lokal):
```bash
cd wa-worker
npm install
node server.js
```

## Dokumentasi Terkait
- Laporan Praktikum Lengkap: [LAPORAN_PRAKTIKUM.md](./LAPORAN_PRAKTIKUM.md)
- Panduan Sistem Desain: [DESIGN.md](./DESIGN.md)
