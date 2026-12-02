# YUME STICKER

Aplikasi full-stack **Sticker & Audio Sticker Studio** berbasis **Laravel 13**, **Laravel Sanctum v4**, **Pest v4**, `ffmpeg`, worker WhatsApp (`@whiskeysockets/baileys`), dan antarmuka **Colorless Liquid Glass** (Blade + Alpine.js v3 + Tailwind CSS v4 + Vite 8).

- **Live Demo:** https://sticker.yume.tech
- **OpenAPI Docs:** https://sticker.yume.tech/docs/api
- **Repository:** https://github.com/callmezext//Sticker-Yume

---

## Fitur Utama

1. **Sticker & Audio Sticker Studio (Mode Tamu & Login)**
   - Mendukung unggah gambar (`PNG`, `JPG`, `WebP`), animasi (`GIF`), dan video pendek (`MP4`, `WebM`, `MOV` maks 5 detik).
   - Konversi otomatis ke kanvas stiker **WebP 512x512** via `ffmpeg`.
   - Dukungan **Audio Sticker** (unggah audio `MP3`/`OGG`/`WAV`/`M4A`/`WebM`, ekstrak audio dari video, atau rekam VN langsung maks 5 detik) yang dinormalisasi ke **OGG Opus mono 48 kHz**.
   - **Mode Tamu (`POST /api/studio/guest`):** pengguna dapat langsung membuat dan mengunduh `.webp` tanpa login. Login hanya diperlukan untuk menyimpan ke galeri global dan mengirim ke WhatsApp.

2. **Galeri Grid & Pemutar Suara**
   - Tampilan grid responsif (`3` kolom di mobile, `4` kolom di desktop) dengan tombol **ikon speaker semi-transparan** untuk memutar suara langsung.
   - Klik kartu stiker untuk membuka **pop-up detail** berisi pratinjau besar, pemutar audio, `share_code` (`STK-...`), serta aksi **Ambil di WA**, **Kirim WA**, **Unduh .webp**, **Ubah Metadata**, dan **Hapus**.

3. **Integrasi WhatsApp Bot (`wa-worker`)**
   - **Native Audio Sticker (`AudioStickerMessage`):** mengirim gambar stiker dan suara dalam **1 pesan** stiker WhatsApp bersuara.
   - **Watermark EXIF Otomatis:** menyematkan metadata `sticker-pack-name`, `sticker-pack-publisher` (author), dan `emojis` ke chunk `EXIF` WebP saat dikirim.
   - **Tautan Permanen (`LINK <kode>`):** pengguna cukup klik tautan `wa.me` di tab Akun untuk menautkan `whatsapp_jid` secara permanen tanpa kendala cold-chat.
   - **Klaim Kode (`AMBIL <kode>`):** pengguna dapat mengambil stiker langsung dari chat WhatsApp dengan mengirim `AMBIL STK-...`.

4. **Autentikasi & Otorisasi Berlapis**
   - **Google Sign-In** (Firebase ID Token RS256 -> Sanctum Bearer Token).
   - **Daftar dengan Email + OTP 6 Digit + Password (`POST /api/register/otp`):** cukup email, verifikasi OTP email, dan password.
   - **Masuk Klasik & OTP (`POST /api/login`, `/api/auth/otp/request`, `/api/auth/otp/verify`)** + SMS HP Firebase.
   - **Sanctum Token Abilities & Ownership:** `read`, `edit`, `delete`, `manage`, role `admin` untuk Dashboard Bot, serta `EnsureOwnerTrait` + `StickerOwnership`.

5. **Antarmuka Liquid Glass & Pengaturan**
   - Tema kaca transparan tanpa warna dengan background video responsif (Landscape `1024x576` di desktop, Portrait `576x1024` di mobile).
   - Dock navigasi bawah dengan animasi pill geser mulus (`Bikin | Galeri | Masuk/Akun | Donasi | Admin`) dan persistensi tab saat refresh.
   - Pengaturan bahasa (**Indonesia / English**) di tab **Akun** dan menu **Donasi (Saweria)**.

---

## Checklist Penugasan Praktikum (Yang Harus Ditempel di Laporan)

Gunakan daftar ini saat menyusun atau mengumpulkan laporan praktikum:

1. **Identitas Praktikan** pada [LAPORAN_PRAKTIKUM.md](./LAPORAN_PRAKTIKUM.md):
   - Isi Nama Lengkap, NIM, Kelas, Mata Kuliah, dan Nama Dosen/Asisten.
2. **Tautan Proyek:**
   - Repository GitHub: `https://github.com/callmezext/YUME-API`
   - URL Aplikasi Live: `https://sticker.yume.tech`
   - Dokumentasi OpenAPI: `https://sticker.yume.tech/docs/api`
3. **Screenshot Pengujian 6 Syarat Wajib API (Postman / Web / Terminal):**
   - **Authentikasi:** screenshot proses Register (`POST /api/register/otp` / `POST /api/register`), Login (`POST /api/login`), dan Get Profile (`GET /api/profile`) yang menampilkan Bearer Token & User.
   - **Otorisasi:** screenshot response `401 Unauthorized` (tanpa token) dan `403 Forbidden` (akses dengan token ability `read` ke endpoint `POST`/`PUT`/`DELETE`, atau akses stiker privat milik user lain).
   - **CRUD + Media:** screenshot Create (`201 Created`), Browse/Read (`200 OK`), Update metadata (`200 OK`), dan Delete (`200 OK`).
   - **Validation:** screenshot response `422 Unprocessable Entity` (contoh: judul kosong, format file salah, atau durasi audio > 5000 ms).
   - **Automated Testing (Integration & Unit):** screenshot hasil terminal `php artisan test --compact` (**79 passed, 284 assertions**).
   - **OpenAPI & Antarmuka:** screenshot halaman `/docs/api`, tampilan Studio/Galeri di `https://sticker.yume.tech`, dan contoh stiker bersuara yang terkirim di WhatsApp.

---

## Ringkasan Endpoint API

| Method | Endpoint | Akses | Fungsi |
| --- | --- | --- | --- |
| `POST` | `/api/register` | Publik | Registrasi klasik (Postman/API) |
| `POST` | `/api/register/otp` | Publik | Registrasi web via Email + OTP 6 digit + Password |
| `POST` | `/api/login` | Publik | Login dan terbitkan Bearer Token (`mode`) |
| `POST` | `/api/auth/firebase` | Publik | Bridge Google / Email / Phone Firebase ke Sanctum |
| `POST` | `/api/auth/otp/request` | Publik | Kirim kode OTP 6 digit ke email |
| `POST` | `/api/auth/otp/verify` | Publik | Verifikasi OTP 6 digit & login |
| `POST` | `/api/studio/guest` | Publik | Konversi stiker WebP/Audio mode tamu (tanpa simpan DB) |
| `GET` | `/api/profile` | `auth:sanctum` | Profil user & abilities aktif |
| `POST` | `/api/logout` | `auth:sanctum` | Cabut token aktif |
| `GET` | `/api/stickers` | `stickers:read` | Daftar stiker (`?mine=1`, `?type=`, `?q=`) |
| `POST` | `/api/stickers` | `stickers:create` | Buat & simpan stiker ke galeri |
| `GET` | `/api/stickers/{id}` | `stickers:read` | Detail stiker |
| `PUT` | `/api/stickers/{id}` | `stickers:update` | Ubah metadata stiker (khusus pemilik) |
| `DELETE` | `/api/stickers/{id}` | `stickers:delete` | Hapus stiker & file media (khusus pemilik) |
| `POST` | `/api/stickers/{id}/send-whatsapp` | `stickers:send` | Kirim stiker ke WhatsApp via `wa-worker` |
| `POST` | `/api/whatsapp/link-code` | `auth:sanctum` | Buat kode tautan permanen `LINK YUME-...` |
| `GET/PUT/POST` | `/api/admin/bot*` | `admin` | Kelola bot WhatsApp, QR login, & batas durasi |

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
