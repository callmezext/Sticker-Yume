# Laporan Praktikum API: YUME STICKER

## Identitas Praktikan

| Field | Keterangan |
| --- | --- |
| Nama Lengkap | `[NAMA LENGKAP]` |
| NIM | `[NIM]` |
| Kelas | `[KELAS]` |
| Mata Kuliah | `[MATA KULIAH]` |
| Dosen / Asisten | `[DOSEN / ASISTEN]` |
| Repository GitHub | https://github.com/callmezext/YUME-API |

---

## 1. Deskripsi Proyek dan Arsitektur

**YUME STICKER** adalah aplikasi full-stack **Sticker & Audio Sticker Studio** berbasis REST API (**Laravel 13**, **PHP 8.3**, **Laravel Sanctum v4**, **Pest v4**) dengan antarmuka klien web responsif (**Blade + Alpine.js v3 + Tailwind CSS v4 + Vite 8**).

Aplikasi ini memungkinkan pengguna mengunggah gambar (`PNG`, `JPG`, `WebP`) atau animasi (`GIF`) untuk dikonversi otomatis menjadi kanvas stiker **WebP 512x512** menggunakan `ffmpeg`, menyisipkan **audio maksimal 5 detik** (dikonversi ke Opus OGG), mengelola metadata pack stiker, mengunduh hasil `.webp`, serta meneruskan stiker ke worker WhatsApp (`ourin-baileys`) melalui endpoint API.

Seluruh 6 syarat wajib praktikum terpenuhi:
1. **Authentikasi** berbasis Personal Access Token (Bearer Token) melalui Laravel Sanctum.
2. **Otorisasi** berlapis menggunakan Sanctum Token Abilities (`stickers:*`) dan validasi kepemilikan resource (`StickerOwnership` & `EnsureOwnerTrait`).
3. **CRUD (BREAD)** lengkap untuk entitas `Sticker` beserta filter kepemilikan (`?mine=1`), filter tipe (`?type=static|animated|audio`), dan pencarian (`?q=`).
4. **Validation** terstruktur melalui Laravel Form Requests (`RegisterRequest`, `LoginRequest`, `StoreStickerRequest`, `UpdateStickerRequest`, `SendStickerRequest`).
5. **Integration Testing (Feature Tests)** untuk autentikasi, upload media (`Storage::fake`), CRUD, validasi `422`, otorisasi `401`/`403`, dan integrasi worker WhatsApp (`Http::fake`).
6. **Unit Testing** untuk logika murni kepemilikan stiker, pemetaan ability token, dan validasi metadata/durasi audio/nomor WhatsApp.

---

## 2. Daftar Endpoint API

| Method | Endpoint | Middleware / Ability | Deskripsi |
| --- | --- | --- | --- |
| `POST` | `/api/register` | Publik | Mendaftarkan pengguna baru |
| `POST` | `/api/login` | Publik | Login dan menerbitkan Bearer token sesuai `mode` |
| `GET` | `/api/profile` | `auth:sanctum` | Mengambil data profil user dan daftar ability aktif |
| `POST` | `/api/logout` | `auth:sanctum` | Mencabut token aktif dari database |
| `GET` | `/api/stickers` | `auth:sanctum`, `abilities:stickers:read` | Daftar stiker (`?mine=1`, `?type=`, `?q=`) |
| `POST` | `/api/stickers` | `auth:sanctum`, `abilities:stickers:create` | Unggah & konversi stiker gambar/GIF/audio (`multipart/form-data`) |
| `GET` | `/api/stickers/{id}` | `auth:sanctum`, `abilities:stickers:read` | Detail stiker (stiker privat hanya untuk pemilik) |
| `PUT` | `/api/stickers/{id}` | `auth:sanctum`, `abilities:stickers:update` | Memperbarui metadata stiker (khusus pemilik) |
| `DELETE` | `/api/stickers/{id}` | `auth:sanctum`, `abilities:stickers:delete` | Menghapus stiker beserta file medianya (khusus pemilik) |
| `POST` | `/api/stickers/{id}/send-whatsapp` | `auth:sanctum`, `abilities:stickers:send` | Meneruskan stiker ke worker WhatsApp `ourin-baileys` (khusus pemilik) |

Dokumentasi OpenAPI interaktif tersedia pada route `/docs/api` melalui paket `dedoc/scramble`.

---

## 3. Implementasi 6 Komponen Wajib

### 3.1 Authentikasi

Implementasi berada di `app/Http/Controllers/Api/AuthController.php`:
- **Register (`POST /api/register`):** memvalidasi nama, email unik, dan password terkonfirmasi, lalu melakukan hashing dengan `Hash::make()` (HTTP `201 Created`).
- **Login (`POST /api/login`):** memverifikasi kredensial lalu memetakan `mode` (`read`, `edit`, `delete`, `manage`) ke daftar Sanctum abilities lewat `TokenAbilityResolver::resolve()` dan menerbitkan Bearer token.
- **Profile (`GET /api/profile`):** mengembalikan identitas pengguna terautentikasi dan abilities token aktif.
- **Logout (`POST /api/logout`):** menghapus token aktif dengan `$request->user()->currentAccessToken()?->delete()`.

### 3.2 Otorisasi

Otorisasi diterapkan dalam dua lapis:
1. **Lapis Token Abilities (`routes/api.php` dan `app/Support/TokenAbilityResolver.php`):**
   - `read`: `['stickers:read']`
   - `edit`: `['stickers:read', 'stickers:update']`
   - `delete`: `['stickers:read', 'stickers:delete']`
   - `manage`: `['stickers:read', 'stickers:create', 'stickers:update', 'stickers:delete', 'stickers:send']`
   - Token tanpa ability yang dipersyaratkan pada endpoint otomatis ditolak dengan HTTP `403 Forbidden`.
2. **Lapis Kepemilikan Resource (`app/Trait/EnsureOwnerTrait.php` dan `app/Support/StickerOwnership.php`):**
   - Operasi `edit`, `delete`, `sendWhatsApp`, serta `read` pada stiker privat (`is_public = false`) memanggil `$this->ensureOwner($request, $sticker)`.
   - Jika `$sticker->user_id !== $request->user()->id`, sistem mengembalikan HTTP `403 Forbidden`.

### 3.3 CRUD dan Pemrosesan Media

Implementasi berada di `app/Http/Controllers/Api/StickerController.php` dan `app/Services/StickerMediaProcessor.php`:
- **Create (`POST /api/stickers`):** mengonversi gambar/GIF ke kanvas `512x512` `image/webp` via `ffmpeg` (`libwebp`) serta memangkas/mengonversi audio opsional ke `<= 5 detik` Opus OGG (`libopus`), lalu mengikat `user_id` ke pengguna yang sedang login (`201 Created`).
- **Browse (`GET /api/stickers`):** menampilkan stiker publik serta stiker privat milik user login, mendukung `?mine=1`, `?type=static|animated|audio`, dan `?q=`.
- **Read (`GET /api/stickers/{id}`):** menampilkan detail stiker dan URL unduh/preview.
- **Update (`PUT /api/stickers/{id}`):** memperbarui `title`, `pack_name`, `author_name`, `emojis`, dan visibilitas `is_public`.
- **Delete (`DELETE /api/stickers/{id}`):** menghapus record database sekaligus file gambar dan audio dari disk `public`.

### 3.4 Validation

Seluruh validasi dipisahkan ke kelas Form Request di `app/Http/Requests/Api/`:
- `RegisterRequest` dan `LoginRequest`: validasi akun dan daftar `mode` yang sah (`Rule::in`).
- `StoreStickerRequest`: validasi `title`, `pack_name`, `author_name`, file `image` (`mimes:png,jpg,jpeg,webp,gif`, maks 5 MB), file `audio` opsional (`mimes:mp3,ogg,wav,m4a,webm`, maks 3 MB), dan `audio_duration_ms` (maks `5000` ms / 5 detik).
- `UpdateStickerRequest`: validasi pembaruan metadata stiker.
- `SendStickerRequest`: validasi format nomor WhatsApp (08... / 628...) menggunakan `StickerMetadataValidator::normalizeWhatsAppTarget()`.

Setiap input tidak valid mengembalikan HTTP `422 Unprocessable Content` dalam format JSON.

### 3.5 Integration Testing (Feature Tests)

Ditulis dengan **Pest v4** (`LazilyRefreshDatabase` pada SQLite in-memory):
- `tests/Feature/Api/AuthTest.php`: register valid & 4 kasus gagal (422), login semua mode + kredensial salah + mode asing (422), profile (401 vs 200), logout pencabutan token.
- `tests/Feature/Api/StickerCrudTest.php`: upload stiker statis & audio sticker dengan `Storage::fake('public')` & `UploadedFile::fake()`, filter browse (`?mine=1`, `?type=`, `?q=`), detail, update metadata, delete beserta penghapusan file fisik, validasi 422, 404, serta pengiriman WA dengan `Http::fake()` (200 & 503).
- `tests/Feature/Api/StickerAuthorizationTest.php`: penolakan tamu (401), penolakan token tanpa ability (403), dan penolakan pengguna lain mengakses stiker privat / mengubah / menghapus / mengirim stiker milik orang lain (403).

### 3.6 Unit Testing

Menguji logika murni tanpa ketergantungan HTTP atau database:
- `tests/Unit/StickerOwnershipTest.php`: memverifikasi `StickerOwnership::allows()`.
- `tests/Unit/TokenAbilityResolverTest.php`: memverifikasi pemetaan seluruh mode, default fallback, normalisasi, dan `InvalidArgumentException`.
- `tests/Unit/StickerMetadataValidatorTest.php`: memverifikasi batas durasi audio <= 5000 ms, normalisasi nomor WhatsApp ke `62...`, deteksi tipe stiker (`static`/`animated`/`audio`), dan sanitasi nama pack.

---

## 4. Hasil Pengujian

### 4.1 Hasil Automated Testing (Pest)

```bash
php artisan test --compact
```

- **Total test:** 56 test
- **Lulus:** 56 passed (0 failed)
- **Total assertions:** 167 assertions
- **Durasi:** ~1.42 detik

### 4.2 Hasil Pengujian Antarmuka & Responsif (YUME STICKER)

Antarmuka web **YUME STICKER** (`Tactile Micro-UI / Neumorphic-Glass Hybrid`, detail di `DESIGN.md`) diverifikasi langsung pada Chrome DevTools:

| Aspek Uji | Target / Ukuran | Hasil |
| --- | --- | --- |
| Kontras WCAG AA (`contrast-check.py`) | 19 pasangan Light & Dark | **PASS** (rasio terendah 5.66:1, seluruhnya >= 4.5:1) |
| Desktop Viewport | `1440 x 900` | **PASS** (`scrollWidth: 1440 <= 1440`, nol overflow) |
| Tablet Viewport | `768 x 1024` | **PASS** (`scrollWidth: 768 <= 768`) |
| Mobile Viewport (Touch Emulated) | `375 x 812` | **PASS** (`scrollWidth: 375 <= 375`, target tap `44x87px`) |
| Tipografi Self-Hosted (`Vite::fonts()`) | Bricolage Grotesque, Onest, Azeret Mono | **PASS** (seluruh keluarga font aktif) |
| Alur Interaktif & Konversi Nyata | Register -> Login -> 422 -> Upload PNG -> Konversi `ffmpeg` WebP 512x512 -> Detail + Escape -> Edit -> Delete -> Logout | **PASS** (nol error JavaScript runtime) |

---

## 5. Cara Menjalankan Proyek Secara Lokal

```bash
git clone https://github.com/callmezext/YUME-API.git
cd YUME-API
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan storage:link
npm run build
php artisan test --compact
php artisan serve
```

Opsional: atur `WHATSAPP_WORKER_URL` pada `.env` jika ingin menyambungkan endpoint `/api/stickers/{id}/send-whatsapp` ke worker `ourin-baileys`.

---

## 6. Kesimpulan

Seluruh 6 pilar praktikum API (Authentikasi Sanctum, Otorisasi berlapis, CRUD + pemrosesan media stiker WebP/Audio, Validation Form Request, Integration Testing, dan Unit Testing) telah terimplementasi pada **YUME STICKER** dan terverifikasi oleh 56 automated test Pest serta pengujian antarmuka responsif lintas perangkat.
