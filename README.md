# YUME STICKER — Sticker & Audio Sticker REST API (Laravel 13 + Sanctum + Pest + Baileys)

Aplikasi full-stack & RESTful API **Sticker & Audio Sticker Studio** berbasis **Laravel 13**, **Laravel Sanctum v4**, **Form Request Validation**, **Pest PHP**, `ffmpeg`, worker WhatsApp (`@whiskeysockets/baileys`), dan antarmuka web **Colorless Liquid Glass** (Blade + Alpine.js v3 + Tailwind CSS v4 + Vite 8).

- **Live Demo:** https://sticker.yume.tech
- **OpenAPI Docs:** https://sticker.yume.tech/docs/api
- **Repository:** https://github.com/callmezext/Sticker-Yume
- **Saluran WhatsApp:** https://whatsapp.com/channel/0029Vb9eUss2UPBAs5r0QC1s

> Dokumen laporan terpisah juga tersedia di [LAPORAN_PRAKTIKUM.md](LAPORAN_PRAKTIKUM.md) dan catatan sistem desain awal di [DESIGN.md](DESIGN.md).

### Identitas

| Field | Keterangan |
| --- | --- |
| Nama Lengkap | `Guntur Afandi` |
| NIM | `362558302129` |
| Kelas | `TRPL 2E` |
| Mata Kuliah | `Interoperabilitas` |
| Dosen Pengampu | `Pak Rivaldi` |

---

## Daftar Isi

1. [Gambaran Umum & Arsitektur](#1-gambaran-umum--arsitektur)
2. [Evolusi & Perbedaan dengan Repository Awal (Blog API)](#2-evolusi--perbedaan-dengan-repository-awal-blog-api)
3. [Skema Database & Relasi](#3-skema-database--relasi)
4. [Penjelasan Mendalam 6 Komponen Wajib API](#4-penjelasan-mendalam-6-komponen-wajib-api)
5. [Dokumentasi Endpoint API & Contoh Request/Response](#5-dokumentasi-endpoint-api--contoh-requestresponse)
6. [Struktur Pengujian (Integration & Unit Testing)](#6-struktur-pengujian-integration--unit-testing)
7. [Cara Instalasi & Menjalankan Secara Lokal](#7-cara-instalasi--menjalankan-secara-lokal)
8. [Antarmuka Web Liquid Glass & Integrasi WhatsApp Live](#8-antarmuka-web-liquid-glass--integrasi-whatsapp-live)

---

## 1. Gambaran Umum & Arsitektur

Setiap request yang masuk ke API **YUME STICKER** diproses melalui lapisan tanggung jawab yang terpisah (*separation of concerns*) — mulai dari routing, rate limiting, autentikasi berlapis, validasi form request + media, otorisasi kepemilikan, konversi `ffmpeg`, hingga integrasi worker WhatsApp:

```mermaid
flowchart LR
    Client["Client / Web Studio"] --> Route["routes/api.php"]
    Route -->|Rate Limiter| Throttle["throttle:sticker-create / sticker-send (429)"]
    Route --> Auth["Middleware auth:sanctum / Firebase / Email OTP"]
    Auth -->|401 Unauthenticated| Error401["JSON 401"]
    Auth --> FormReq["Form Request Validation"]
    FormReq -->|422 Invalid Input / Trim / Author| Error422["JSON 422"]
    FormReq --> Abilities["abilities:stickers:* & EnsureAdminMiddleware"]
    Abilities -->|403 Forbidden| Error403["JSON 403"]
    Abilities --> Controller["StickerController / AuthController / AdminBotController"]
    Controller --> Owner["EnsureOwnerTrait + StickerOwnership"]
    Owner -->|403 Not Owner| Error403
    Owner --> Media["StickerMediaProcessor (ffmpeg WebP 512x512 + Opus OGG)"]
    Media --> Model["Eloquent Models (Sticker, User, BotSetting)"]
    Model --> Response["JSON Response / EXIF WebP"]
    Controller -.->|"HTTP /send-sticker (async / direct)"| Worker["wa-worker (Baileys + @newsletter Auto-Relay)"]
```

**Penjelasan alur:**

1. **Routing ([routes/api.php](routes/api.php))**: Memisahkan endpoint publik (Auth, Firebase, OTP, Guest Studio, Galeri Publik), endpoint internal `wa-worker`, endpoint user terproteksi (`auth:sanctum`), dan endpoint admin (`/api/admin/bot*`).
2. **Rate Limiting ([AppServiceProvider.php](app/Providers/AppServiceProvider.php))**: Membatasi permintaan berat pada pembuatan (`sticker-create`: 10/menit) dan pengiriman stiker (`sticker-send`: 6/menit) per user atau IP dengan respons `429 Too Many Requests`.
3. **Authentication ([AuthController.php](app/Http/Controllers/Api/AuthController.php))**: Mendukung registrasi/login klasik, Email OTP 6 digit (`email_otp_codes`), serta Google / Phone Auth via Firebase ID Token (`FirebaseIdTokenVerifier`) yang seluruhnya bermuara ke Bearer Token Laravel Sanctum.
4. **Validation (Form Requests)**: Memastikan payload teks, file media, rentang potong durasi (`media_start_ms`–`media_end_ms`, `audio_start_ms`–`audio_end_ms`, maks 10 detik), serta aturan watermark `author_name` valid sebelum diproses `ffmpeg`.
5. **Authorization**: Menegakkan dua hingga tiga lapis izin sekaligus — Sanctum token abilities (`stickers:*`), kepemilikan resource (`EnsureOwnerTrait` + `StickerOwnership`), dan role `admin` (`EnsureAdminMiddleware`).
6. **Media Pipeline & WhatsApp Bridge**: [StickerMediaProcessor.php](app/Services/StickerMediaProcessor.php) mengonversi gambar/GIF/video menjadi WebP 512x512 (dengan optimasi ukuran WhatsApp `<= 950 KiB` dan pembatas proses `MAX_CONCURRENT_FFMPEG = 2`) serta menormalkan audio ke OGG Opus mono 48 kHz; sementara `wa-worker/server.js` mengirim native `AudioStickerMessage` beserta EXIF metadata dan menjalankan Auto-Relay saluran `@newsletter`.

---

## 2. Evolusi & Perbedaan dengan Repository Awal (Blog API)

Berdasarkan riwayat commit repository ini, **YUME STICKER** berevolusi dari proyek dasar praktikum (*YUME GATEWAY Blog API*) menjadi platform API & Studio stiker bersuara full-stack dengan worker WhatsApp terintegrasi:

| Aspek | Versi Awal (`Blog` API) | Versi Terbaru (`YUME STICKER` API) |
| --- | --- | --- |
| **Domain Data** | Entitas teks sederhana `Blog` (`title`, `content`) | `Sticker` (`share_code`, `title`, `pack_name`, `author_name`, `emojis`, `sticker_type`, `image_path`, `audio_path`, `audio_duration_ms`, `file_size`, `is_public`), plus `BotSetting` dan `email_otp_codes` |
| **Autentikasi** | Register & Login dasar dengan Sanctum Bearer Token (`mode`) | Register & Login klasik (`mode`), **Register/Login Email OTP 6 digit** (`/api/register/otp`, `/api/auth/otp/*`), serta **Firebase Auth RS256** (Google & Phone OTP) |
| **Otorisasi** | `TokenAbilityResolver` dasar & kepemilikan `Blog` | Sanctum Abilities (`stickers:create/read/update/delete/send`), [EnsureOwnerTrait.php](app/Trait/EnsureOwnerTrait.php) + [StickerOwnership.php](app/Support/StickerOwnership.php), serta role `admin` ([UserRoleResolver.php](app/Support/UserRoleResolver.php) & [EnsureAdminMiddleware.php](app/Http/Middleware/EnsureAdminMiddleware.php)) |
| **CRUD & Media** | CRUD teks standar (`browse/read/edit/add/delete`) | CRUD + konversi media nyata (`ffmpeg` WebP 512x512 & OGG Opus), **trimming video/audio hingga 10 detik**, `aspect_mode` (`square`/`original`), **Mode Tamu** & **Galeri Publik**, serta `share_code` (`STK-...`) |
| **Integrasi & Stabilitas** | Tidak ada layanan eksternal | Worker WhatsApp (`wa-worker/server.js` Baileys), `LINK <kode>`, `AMBIL <kode>`, siaran saluran `@newsletter` & Auto-Relay, **Rate Limiter (`429`)**, dan **SQLite WAL Tuning** |
| **Antarmuka Web** | Console HTML statis / Tactile awal | Studio **Colorless Liquid Glass** responsif ([welcome.blade.php](resources/views/welcome.blade.php) & [app.js](resources/js/app.js)) dengan perekam VN browser, trimmer durasi, dan pemutar suara galeri |

---

## 3. Skema Database & Relasi

Aplikasi menggunakan SQLite dengan tuning konkurensi default di [config/database.php](config/database.php) (`DB_JOURNAL_MODE=WAL`, `DB_SYNCHRONOUS=NORMAL`, `DB_BUSY_TIMEOUT=15000`) dan 5 tabel utama dari [database/migrations/](database/migrations):

1. **`users`**
   - Kolom inti & autentikasi: `id`, `firebase_uid` (nullable, unique), `name`, `email` (unique), `email_verified_at`, `password`, `auth_provider` (default `'local'`), `role` (`'user'` / `'admin'`, default `'user'`), `phone_number`.
   - Kolom penautan WhatsApp: `whatsapp_jid` (nullable), `whatsapp_link_code` (nullable, unique), `whatsapp_linked_at` (nullable), `remember_token`, `timestamps`.
   - Relasi: `User hasMany Sticker`.
2. **`personal_access_tokens`** (Laravel Sanctum)
   - Kolom: `id`, `tokenable` (morph), `name` (contoh: `sticker-manage`), `token` (64-char hash, unique), `abilities` (JSON array izin `stickers:*`), `last_used_at`, `expires_at`, `timestamps`.
3. **`email_otp_codes`**
   - Kolom: `id`, `email` (indexed), `code_hash` (HMAC-SHA256 hash OTP 6 digit), `expires_at`, `used_at` (nullable), `timestamps`.
4. **`stickers`**
   - Kolom: `id`, `share_code` (contoh: `STK-XXXXXX`, nullable unique), `user_id` (foreign key ke `users.id` dengan `cascadeOnDelete`), `title` (max 120), `pack_name` (max 80), `author_name` (max 80), `emojis` (nullable, max 32), `sticker_type` (`static` | `animated` | `audio`), `image_path`, `audio_path` (nullable), `audio_duration_ms` (nullable), `mime_type` (default `'image/webp'`), `file_size`, `is_public` (default `true`), `timestamps`.
   - Relasi: `Sticker belongsTo User`.
5. **`bot_settings`**
   - Kolom: `id`, `bot_name` (default `'YUME WA Bot'`), `bot_phone` (nullable), `bot_enabled` (default `false`), `worker_url` (nullable), `max_duration_seconds` (default `10` pada model saat inisialisasi), `allow_public_gallery` (default `true`), `connection_status` (default `'disconnected'`), `last_connected_at` (nullable), `timestamps`.

---

## 4. Penjelasan Mendalam 6 Komponen Wajib API

### 1. Authentikasi

Diimplementasikan pada [AuthController.php](app/Http/Controllers/Api/AuthController.php) menggunakan **Laravel Sanctum** (`HasApiTokens` pada [User.php](app/Models/User.php)) dengan beberapa jalur autentikasi:

- **Register Klasik (`POST /api/register`)**: Validasi melalui [RegisterRequest.php](app/Http/Requests/Api/RegisterRequest.php), hash password dengan `Hash::make()`, dan menetapkan role dari `UserRoleResolver::resolveForEmail()`.
- **Login & Scoped Abilities (`POST /api/login`)**: Memverifikasi kredensial dan menerbitkan Bearer Token berdasarkan parameter `mode` (`read`, `edit`, `delete`, atau `manage`).
- **Email OTP 6 Digit (`POST /api/auth/otp/request`, `POST /api/auth/otp/verify`, `POST /api/register/otp`)**: Mengirim kode acak 6 digit yang di-hash menggunakan [OtpCodeGenerator.php](app/Support/OtpCodeGenerator.php) (masa berlaku 5 menit, sekali pakai via `used_at`).
- **Firebase Authentication (`POST /api/auth/firebase`)**: Memverifikasi Firebase ID Token RS256 melalui [FirebaseIdTokenVerifier.php](app/Services/FirebaseIdTokenVerifier.php) untuk Google Sign-In maupun Phone Auth lalu memetakan akun ke Sanctum Bearer Token.
- **Profile & Logout (`GET /api/profile`, `POST /api/logout`)**: Memeriksa user login, status tautan WhatsApp (`whatsapp_linked`), daftar `abilities` aktif, serta mencabut token aktif saat logout.

### 2. Otorisasi

Otorisasi dijalankan secara berlapis untuk mencegah eskalasi hak akses maupun kebocoran data privat:

- **Lapisan 1 — Sanctum Token Abilities ([TokenAbilityResolver.php](app/Support/TokenAbilityResolver.php)):**
  - `read` -> `['stickers:read']`
  - `edit` -> `['stickers:read', 'stickers:update']`
  - `delete` -> `['stickers:read', 'stickers:delete']`
  - `manage` -> `['stickers:read', 'stickers:create', 'stickers:update', 'stickers:delete', 'stickers:send']`
  - Middleware `abilities:...` pada `routes/api.php` langsung menolak token yang tidak memiliki ability terkait dengan `403 Forbidden`.
- **Lapisan 2 — Kepemilikan Resource ([EnsureOwnerTrait.php](app/Trait/EnsureOwnerTrait.php) & [StickerOwnership.php](app/Support/StickerOwnership.php)):**
  - Operasi `edit`, `delete`, `sendWhatsApp`, serta `read` untuk stiker dengan `is_public = false` memeriksa `$sticker->user_id === $request->user()->id`. Non-pemilik ditolak dengan `403 Forbidden`.
- **Lapisan 3 — Role Admin ([EnsureAdminMiddleware.php](app/Http/Middleware/EnsureAdminMiddleware.php) & [UserRoleResolver.php](app/Support/UserRoleResolver.php)):**
  - Seluruh route `/api/admin/bot*` hanya dapat diakses akun dengan `role === 'admin'`; user biasa akan menerima `403 Forbidden`.

### 3. CRUD, Pemrosesan Media & Bridge WhatsApp

Dikelola oleh [StickerController.php](app/Http/Controllers/Api/StickerController.php) dan [StickerMediaProcessor.php](app/Services/StickerMediaProcessor.php):

- **Create (`POST /api/stickers` & Mode Tamu `POST /api/studio/guest`)**:
  - Mengonversi gambar (`PNG`, `JPG`, `WebP`), animasi (`GIF`), dan video (`MP4`, `WebM`, `MOV`) ke kanvas **WebP 512x512** via `ffmpeg` (`libwebp`), dengan pilihan `aspect_mode` (`square` atau `original`) serta kompresi adaptif agar ukuran file aman untuk WhatsApp (`<= 950 KiB`).
  - Mendukung pemotongan segmen media & audio (`media_start_ms`–`media_end_ms`, `audio_start_ms`–`audio_end_ms`) hingga batas `BotSetting::maxDurationSeconds()` (maks 10 detik / `10000 ms`), ekstraksi audio otomatis dari video, maupun normalisasi audio unggahan/rekaman VN menjadi **OGG Opus mono 48 kHz**.
  - Menjaga beban server dengan pembatasan proses `ffmpeg` konkuren (`MAX_CONCURRENT_FFMPEG = 2`) dan rate limiter `throttle:sticker-create` (10x/menit).
- **Browse & Search (`GET /api/stickers` & `GET /api/gallery/public`)**:
  - Menampilkan stiker publik serta stiker privat milik user login, lengkap dengan filter `?mine=1`, `?type=static|animated|audio`, dan pencarian `?q=` pada `title`, `pack_name`, `author_name`, atau `share_code`.
- **Read (`GET /api/stickers/{id}` & `GET /api/gallery/public/{id}`)**: Mengembalikan metadata terformat, `image_url`, `audio_url`, dan `wa_claim_url` (`https://wa.me/...`).
- **Update (`PUT /api/stickers/{id}`)**: Memperbarui `title`, `pack_name`, `author_name` (sesuai aturan watermark), `emojis`, dan visibilitas `is_public`.
- **Delete (`DELETE /api/stickers/{id}`)**: Menghapus baris database sekaligus file fisik `image_path` dan `audio_path` di storage `public`.
- **WhatsApp Delivery & Bridge ([WhatsAppBridgeController.php](app/Http/Controllers/Api/WhatsAppBridgeController.php) & [wa-worker/server.js](wa-worker/server.js))**:
  - Mendukung pengiriman langsung (`POST /api/stickers/{id}/send-whatsapp`, `/api/studio/guest/send-whatsapp`, `/api/gallery/public/{id}/send-whatsapp`), tautan permanen `LINK YUME-...`, klaim via `AMBIL STK-...`, penyematan EXIF Pack/Publisher/Emoji ke WebP, serta siaran stiker publik baru secara asinkron (`async: true`) ke saluran WhatsApp (`@newsletter`) dan fitur **Auto-Relay** (`/auto-relay`).

### 4. Validation

Seluruh aturan input dipisahkan ke kelas Form Request di [app/Http/Requests/Api/](app/Http/Requests/Api) dan helper [StickerMetadataValidator.php](app/Support/StickerMetadataValidator.php):

- [StoreStickerRequest.php](app/Http/Requests/Api/StoreStickerRequest.php):
  - `title` (`required|string|min:2|max:100`), `pack_name` (`required|string|min:2|max:80`), `emojis` (`nullable|string|max:32`), `aspect_mode` (`nullable|in:square,original`), `is_public` (`nullable|boolean`).
  - `image` (`required|file|mimes:png,jpg,jpeg,webp,gif,mp4,webm,mov|max:15360`), `audio` (`nullable|file|mimes:mp3,ogg,wav,m4a,webm|max:5120`).
  - `audio_duration_ms` & rentang trim (`media_start_ms`/`media_end_ms`, `audio_start_ms`/`audio_end_ms`) divalidasi lewat `withValidator()` agar tidak melebihi batas durasi aktif (default **10 detik / 10000 ms**) dan `end > start`.
  - **Aturan Watermark Author**: Untuk user non-admin, `author_name` wajib kosong atau sama dengan `https://sticker.yume.tech`; nilai selain itu akan ditolak `422`.
- [UpdateStickerRequest.php](app/Http/Requests/Api/UpdateStickerRequest.php): Memvalidasi pembaruan `title`, `pack_name`, `author_name` (aturan watermark yang sama untuk non-admin), `emojis`, dan `is_public`.
- [SendStickerRequest.php](app/Http/Requests/Api/SendStickerRequest.php): Memvalidasi `whatsapp_number` menggunakan `StickerMetadataValidator::normalizeWhatsAppTarget()` (mendukung format lokal `08...` -> `628...` maupun tautan/JID `@newsletter`).
- [RegisterRequest.php](app/Http/Requests/Api/RegisterRequest.php), [LoginRequest.php](app/Http/Requests/Api/LoginRequest.php), [RequestOtpRequest.php](app/Http/Requests/Api/RequestOtpRequest.php), [VerifyOtpRequest.php](app/Http/Requests/Api/VerifyOtpRequest.php), [FirebaseAuthRequest.php](app/Http/Requests/Api/FirebaseAuthRequest.php), dan [UpdateBotSettingsRequest.php](app/Http/Requests/Api/UpdateBotSettingsRequest.php): Validasi akun, mode token, kode OTP 6 digit, token Firebase, dan konfigurasi admin bot.

### 5. Integration Testing (Feature Tests)

Berada di [tests/Feature/Api/](tests/Feature/Api) menggunakan **Pest PHP** dan `LazilyRefreshDatabase` pada SQLite `:memory:`:

- [AuthTest.php](tests/Feature/Api/AuthTest.php): Menguji registrasi valid & 4 skenario gagal (`422`), login semua mode token (`read`, `edit`, `delete`, `manage`), penolakan kredensial/mode asing (`422`), `/api/profile` (`401` vs `200`), serta pencabutan token pada `logout`.
- [FirebaseAndOtpAuthTest.php](tests/Feature/Api/FirebaseAndOtpAuthTest.php): Menguji login Firebase ID Token & penolakan token tidak valid (`401`), permintaan & verifikasi Email OTP 6 digit (`200`), penolakan OTP kedaluwarsa/salah/sudah dipakai (`422`), serta `role` admin.
- [StickerCrudTest.php](tests/Feature/Api/StickerCrudTest.php): Menguji pembuatan stiker statis, audio sticker (hingga 10 detik), dan video MP4 dengan `Storage::fake('public')` & `UploadedFile::fake()`, filter `?mine=1`/`?type=`/`?q=`, detail (`200`), update metadata (`200`), penghapusan record beserta file fisik (`200`), validasi error (`422`, termasuk pelanggaran watermark `author_name`), `404`, serta mocking pengiriman ke worker WhatsApp dengan `Http::fake()` (`200` & `503`).
- [StickerAuthorizationTest.php](tests/Feature/Api/StickerAuthorizationTest.php): Menguji penolakan request tanpa token (`401`), penolakan token tanpa ability yang sesuai (`403`), serta isolasi akses privat/edit/delete/kirim WA terhadap user lain (`403`).
- [WhatsAppBridgeTest.php](tests/Feature/Api/WhatsAppBridgeTest.php): Menguji pembuatan `link-code` + URL `wa.me`, sinkronisasi `whatsapp_jid` dari worker, klaim stiker via `share_code` (`AMBIL <kode>`), kirim stiker ke WhatsApp tertaut, studio mode tamu (`POST /api/studio/guest`), registrasi via Email OTP (`POST /api/register/otp`), akses & kirim galeri publik tanpa login, serta auto-broadcast saluran WhatsApp.
- [AdminBotTest.php](tests/Feature/Api/AdminBotTest.php): Menguji kontrol akses `admin` vs `user` biasa (`403`), pembaruan konfigurasi `BotSetting`, toggle status bot, serta pemicu koneksi `wa-worker`.

### 6. Unit Testing

Berada di [tests/Unit/](tests/Unit) untuk menguji aturan domain dan utilitas murni secara terisolasi tanpa melalui HTTP layer:

- [StickerMetadataValidatorTest.php](tests/Unit/StickerMetadataValidatorTest.php): Dataset Pest untuk batas durasi audio `<= 10000 ms`, normalisasi nomor WhatsApp ke `62...`, deteksi tipe stiker (`static`/`animated`/`audio`), serta sanitasi `pack_name`.
- [StickerOwnershipTest.php](tests/Unit/StickerOwnershipTest.php): Memverifikasi `StickerOwnership::allows()` untuk pemilik, non-pemilik, dan `ownerId` null.
- [TokenAbilityResolverTest.php](tests/Unit/TokenAbilityResolverTest.php): Memverifikasi pemetaan mode ke array abilities, default fallback (`read`), validasi mode, dan `InvalidArgumentException`.
- [UserRoleResolverTest.php](tests/Unit/UserRoleResolverTest.php): Memverifikasi resolusi role admin (`gunturafandy5@gmail.com`) secara case-insensitive dan helper `User::isAdmin()`.
- [OtpCodeGeneratorTest.php](tests/Unit/OtpCodeGeneratorTest.php): Memverifikasi panjang kode OTP tepat 6 digit, verifikasi HMAC hash case-insensitive, dan status kedaluwarsa OTP.

---

## 5. Dokumentasi Endpoint API & Contoh Request/Response

### Header Standar

```http
Accept: application/json
Authorization: Bearer <token>   # Wajib untuk endpoint terproteksi (auth:sanctum)
```

*(Gunakan `Content-Type: application/json` untuk payload JSON, dan `multipart/form-data` saat mengunggah file gambar/video/audio).*

### Contoh 1: Login (`POST /api/login`)

**Request:**

```json
{
    "email": "rina@example.com",
    "password": "password123",
    "mode": "manage"
}
```

**Response `200 OK`:**

```json
{
    "token_type": "Bearer",
    "token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx",
    "mode": "manage",
    "abilities": [
        "stickers:read",
        "stickers:create",
        "stickers:update",
        "stickers:delete",
        "stickers:send"
    ],
    "user": {
        "id": 1,
        "name": "Rina",
        "email": "rina@example.com",
        "auth_provider": "local",
        "role": "user",
        "phone_number": null,
        "whatsapp_jid": null,
        "whatsapp_link_code": null,
        "whatsapp_linked": false
    }
}
```

### Contoh 2: Membuat Audio Sticker (`POST /api/stickers`)

**Request (`multipart/form-data`):**

- `title`: `Halo Suara`
- `pack_name`: `Rina Pack`
- `author_name`: `https://sticker.yume.tech` *(opsional bagi non-admin; dikunci ke watermark default)*
- `emojis`: `cat`
- `image`: `@clip.mp4` *(PNG/JPG/WebP/GIF/MP4/WebM/MOV)*
- `audio`: `@halo.ogg` *(opsional MP3/OGG/WAV/M4A/WebM, maks 10 detik)*
- `media_start_ms`: `0`, `media_end_ms`: `4500` *(opsional trim durasi)*
- `aspect_mode`: `square` *(atau `original`)*
- `is_public`: `1`

**Response `201 Created`:**

```json
{
    "message": "Stiker berhasil dibuat dan disimpan",
    "data": {
        "id": 12,
        "share_code": "STK-AB12CD",
        "wa_claim_url": "https://wa.me/6285713150253?text=AMBIL%20STK-AB12CD",
        "user_id": 1,
        "title": "Halo Suara",
        "pack_name": "Rina Pack",
        "author_name": "https://sticker.yume.tech",
        "emojis": "cat",
        "sticker_type": "audio",
        "image_path": "stickers/images/xxxx.webp",
        "image_url": "https://sticker.yume.tech/storage/stickers/images/xxxx.webp",
        "audio_path": "stickers/audio/xxxx.ogg",
        "audio_url": "https://sticker.yume.tech/storage/stickers/audio/xxxx.ogg",
        "audio_duration_ms": 3500,
        "mime_type": "image/webp",
        "file_size": 148920,
        "is_public": true,
        "is_owner": true,
        "date": "1 second ago",
        "created_at": "2026-12-06T01:00:00+00:00",
        "user": {
            "id": 1,
            "name": "Rina"
        }
    }
}
```

### Contoh 3: Penanganan Error (`422` & `429`)

**Validation Error `422 Unprocessable Content`** (contoh saat `audio_duration_ms` > `10000` atau `author_name` non-admin diubah):

```json
{
    "message": "Durasi audio stiker maksimal 10 detik. (and 1 more error)",
    "errors": {
        "audio_duration_ms": [
            "Durasi audio stiker maksimal 10 detik."
        ],
        "author_name": [
            "Author stiker dikunci otomatis ke https://sticker.yume.tech."
        ]
    }
}
```

**Rate Limit `429 Too Many Requests`** (melebihi 10x/menit create atau 6x/menit kirim WA):

```json
{
    "message": "Batas kirim ke WhatsApp tercapai (maks 6x/menit). Gunakan tombol Ambil di WA atau tunggu sebentar."
}
```

### Ringkasan Seluruh Endpoint API (Laravel)

| Group | Method | Endpoint | Akses / Ability / Throttle | Deskripsi |
| --- | --- | --- | --- | --- |
| Auth | `POST` | `/api/register` | Publik | Registrasi akun klasik |
| Auth | `POST` | `/api/register/otp` | Publik | Registrasi via Email + OTP 6 digit + Password |
| Auth | `POST` | `/api/login` | Publik | Login & terbitkan Bearer Token (`mode`) |
| Auth | `POST` | `/api/auth/firebase` | Publik | Bridge Firebase ID Token (Google/Phone) ke Sanctum |
| Auth | `POST` | `/api/auth/otp/request` | Publik | Kirim kode OTP 6 digit ke email |
| Auth | `POST` | `/api/auth/otp/verify` | Publik | Verifikasi OTP 6 digit & login |
| Auth | `GET` | `/api/profile` | `auth:sanctum` | Profil user, status WA, & daftar ability aktif |
| Auth | `POST` | `/api/logout` | `auth:sanctum` | Cabut token Sanctum aktif |
| Studio Tamu | `POST` | `/api/studio/guest` | Publik (`throttle:sticker-create`) | Konversi stiker WebP/Audio tanpa login & tanpa simpan DB (10x/menit) |
| Studio Tamu | `POST` | `/api/studio/guest/send-whatsapp` | Publik (`throttle:sticker-send`) | Kirim hasil stiker tamu langsung ke WhatsApp (6x/menit) |
| Galeri Publik | `GET` | `/api/gallery/public` | Publik | Daftar stiker publik (`?type=`, `?q=`) |
| Galeri Publik | `GET` | `/api/gallery/public/{id}` | Publik | Detail stiker publik |
| Galeri Publik | `POST` | `/api/gallery/public/{id}/send-whatsapp` | Publik (`throttle:sticker-send`) | Kirim stiker publik ke WhatsApp tanpa login (6x/menit) |
| Stickers | `GET` | `/api/stickers` | `stickers:read` | Daftar stiker (`?mine=1`, `?type=`, `?q=`) |
| Stickers | `POST` | `/api/stickers` | `stickers:create`, `throttle:sticker-create` | Buat, konversi `ffmpeg`, & simpan stiker (10x/menit) |
| Stickers | `GET` | `/api/stickers/{id}` | `stickers:read` | Detail stiker (stiker privat hanya pemilik) |
| Stickers | `PUT` | `/api/stickers/{id}` | `stickers:update` | Ubah metadata stiker (khusus pemilik) |
| Stickers | `DELETE` | `/api/stickers/{id}` | `stickers:delete` | Hapus stiker & file fisik media (khusus pemilik) |
| Stickers | `POST` | `/api/stickers/{id}/send-whatsapp` | `stickers:send`, `throttle:sticker-send` | Kirim stiker ke WhatsApp tertaut / nomor tujuan (6x/menit) |
| WA Bridge | `POST` | `/api/whatsapp/link-code` | `auth:sanctum` | Buat kode tautan permanen `LINK YUME-...` & link `wa.me` |
| Worker Bridge | `POST` | `/api/wa-worker/link` | Internal Worker | Simpan `whatsapp_jid` user saat bot menerima `LINK <kode>` |
| Worker Bridge | `GET` | `/api/wa-worker/sticker/{code}` | Internal Worker | Klaim stiker berdasarkan `share_code` (`AMBIL STK-...`) |
| Admin Bot | `GET` | `/api/admin/bot` | `auth:sanctum`, `admin` | Status bot WhatsApp, QR code, & konfigurasi `BotSetting` |
| Admin Bot | `PUT` | `/api/admin/bot` | `auth:sanctum`, `admin` | Ubah pengaturan bot & batas durasi (1–10 detik) |
| Admin Bot | `POST` | `/api/admin/bot/toggle` | `auth:sanctum`, `admin` | Aktifkan / nonaktifkan layanan bot |
| Admin Bot | `POST` | `/api/admin/bot/connect` | `auth:sanctum`, `admin` | Memicu koneksi / pairing ulang sesi `wa-worker` |

### Endpoint Internal Worker WhatsApp (`wa-worker`, default `http://127.0.0.1:4010`)

| Method | Endpoint | Fungsi |
| --- | --- | --- |
| `GET` | `/health` | Status koneksi Baileys, `audioStickerProto`, dan ringkasan `autoRelay` |
| `POST` | `/connect` | Memulai atau menghubungkan ulang sesi WhatsApp (`wa-worker/session`) |
| `POST` | `/send-sticker` | Mengirim stiker / `AudioStickerMessage` dengan EXIF ke chat personal atau `@newsletter` (mendukung `async: true`) |
| `GET` / `POST` | `/auto-relay` | Membaca atau memperbarui konfigurasi & status **Auto-Relay** antarsaluran WhatsApp |
| `GET` / `POST` | `/channel-info`, `/channel-follow`, `/channel-messages`, `/channel-relay-latest` | Inspeksi metadata saluran, follow saluran sumber, baca pesan, & relay pesan terbaru ke saluran target |

---

## 6. Struktur Pengujian (Integration & Unit Testing)

Seluruh test suite dibangun dengan **Pest PHP v4** (`phpunit.xml` menggunakan SQLite `:memory:`):

| Kategori | File Test | Blok `it`/`test` | Cakupan Uji Utama |
| --- | --- | --- | --- |
| Feature API | [AuthTest.php](tests/Feature/Api/AuthTest.php) | 6 | Register valid & error `422`, login semua `mode`, `/api/profile`, `logout` |
| Feature API | [FirebaseAndOtpAuthTest.php](tests/Feature/Api/FirebaseAndOtpAuthTest.php) | 5 | Firebase token verify (`401`/`200`), Email OTP 6 digit, expiry/reuse (`422`), role admin |
| Feature API | [StickerCrudTest.php](tests/Feature/Api/StickerCrudTest.php) | 8 | CRUD media gambar/video/audio (10 detik), watermark lock `422`, filter, `404`, `Http::fake()` WA |
| Feature API | [StickerAuthorizationTest.php](tests/Feature/Api/StickerAuthorizationTest.php) | 3 | Penolakan `401` tanpa token, `403` kurang ability, `403` lintas kepemilikan |
| Feature API | [WhatsAppBridgeTest.php](tests/Feature/Api/WhatsAppBridgeTest.php) | 8 | `LINK` WA, `AMBIL` `share_code`, kirim WA tertaut, studio tamu, OTP register, galeri publik, channel broadcast |
| Feature API | [AdminBotTest.php](tests/Feature/Api/AdminBotTest.php) | 3 | Middleware `admin` (`403` user biasa), update setting, toggle, connect worker |
| Feature Web | [ExampleTest.php](tests/Feature/ExampleTest.php) | 1 | Smoke test halaman utama |
| Unit | [StickerMetadataValidatorTest.php](tests/Unit/StickerMetadataValidatorTest.php) | 4 (+ dataset) | Batas 10000 ms, normalisasi `62...`, deteksi tipe, sanitasi `pack_name` |
| Unit | [OtpCodeGeneratorTest.php](tests/Unit/OtpCodeGeneratorTest.php) | 3 | Format OTP 6 digit, hash verification, cek expiry |
| Unit | [TokenAbilityResolverTest.php](tests/Unit/TokenAbilityResolverTest.php) | 3 (+ dataset) | Pemetaan mode -> abilities, fallback, `InvalidArgumentException` |
| Unit | [UserRoleResolverTest.php](tests/Unit/UserRoleResolverTest.php) | 2 (+ dataset) | Penentuan role `admin` vs `user` |
| Unit | [StickerOwnershipTest.php](tests/Unit/StickerOwnershipTest.php) | 1 (+ dataset) | Logika `StickerOwnership::allows()` |
| Unit | [ExampleTest.php](tests/Unit/ExampleTest.php) | 1 | Sanity check unit test |

Perintah untuk menjalankan pengujian pada environment development *(yang memasang dependency `require-dev` Composer; server produksi dengan `composer install --no-dev` tidak menyertakan binary `pest`)*:

```bash
# Menjalankan seluruh test suite
php artisan test --compact

# Menjalankan hanya Integration Test API
php artisan test tests/Feature/Api --compact

# Menjalankan hanya Unit Test
php artisan test tests/Unit --compact
```

---

## 7. Cara Instalasi & Menjalankan Secara Lokal

### A. Backend Laravel & Frontend Studio

Pastikan **PHP >= 8.3**, **Composer**, **Node.js**, dan **`ffmpeg`** terpasang di sistem.

```bash
# 1. Clone repository
git clone https://github.com/callmezext/Sticker-Yume.git
cd Sticker-Yume

# 2. Install dependensi PHP & Frontend
composer install
npm install

# 3. Konfigurasi environment & SQLite database
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link

# 4. Build aset Vite & jalankan server lokal
npm run build
php artisan serve --port=8091
```

### B. Worker WhatsApp (`wa-worker`, Opsional)

```bash
cd wa-worker
npm install
node server.js
```

Worker akan berjalan di `http://127.0.0.1:4010`. Atur `WHATSAPP_WORKER_URL=http://127.0.0.1:4010` di `.env` Laravel atau melalui tab **Admin** di antarmuka web.

---

## 8. Antarmuka Web Liquid Glass & Integrasi WhatsApp Live

Antarmuka web di [resources/views/welcome.blade.php](resources/views/welcome.blade.php) dan [resources/js/app.js](resources/js/app.js) tersedia secara live di **https://sticker.yume.tech**:

- **Studio Pembuat Stiker & Pemotong Durasi (Trimmer 10 Detik):** Mendukung pratinjau langsung video/audio dengan slider titik awal–akhir (`mediaStartMs`/`mediaEndMs`, `audioStartMs`/`audioEndMs`), pilihan aspek kanvas `1:1 Square` atau `Original`, serta perekam Voice Note langsung dari browser.
- **Mode Tamu & Persistensi State:** Pengguna tanpa login dapat langsung membuat stiker, mengunduh `.webp`, atau mengirim stiker tamu/galeri publik ke WhatsApp sesuai kuota rate limit.
- **Galeri Grid & Pemutar Suara:** Menampilkan kartu stiker dalam grid responsif (`3` kolom mobile, `4` kolom desktop) dengan tombol speaker langsung di kartu serta modal detail berisi `share_code` (`STK-...`), tombol **Ambil di WA**, **Kirim WA**, **Unduh .webp**, **Edit**, dan **Hapus**.
- **Colorless Liquid Glass & Dock Navigasi:** Menggunakan latar video responsif (landscape di desktop, portrait di mobile), dock navigasi bawah (`Bikin | Galeri | Masuk/Akun | Donasi | Admin`) dengan pil geser mulus, dukungan bahasa **Indonesia / English**, serta menu **Donasi (Saweria)**.
- **Auto-Relay & Broadcast Saluran WhatsApp:** Stiker publik baru disiarkan otomatis ke saluran target `@newsletter`, disertai scheduler **Auto-Relay** di `wa-worker` yang menjaga kuota per jam, interval minimum, dan jeda jitter agar pengiriman bot tetap stabil.
