# YUME STICKER

Studio Pembuatan Stiker WebP 512x512 & Audio Sticker (<= 5 detik) berbasis **Laravel 13**, **Laravel Sanctum v4**, **Pest v4**, `ffmpeg`, dan antarmuka **Tactile Micro-UI** (Blade + Alpine.js v3 + Tailwind CSS v4 + Vite 8).

## Fitur Utama
- **Authentikasi Sanctum:** Register, Login dengan mode ability (`read`, `edit`, `delete`, `manage`), Profile, dan Logout.
- **Otorisasi Berlapis:** Middleware `abilities:stickers:*` serta validasi kepemilikan resource (`StickerOwnership` + `EnsureOwnerTrait`).
- **CRUD & Media Pipeline:** Unggah gambar/GIF (otomatis dikonversi ke WebP 512x512 via `ffmpeg`) + audio opsional maksimal 5 detik (Opus OGG), filter (`?mine=1`, `?type=`, `?q=`), ubah metadata, unduh `.webp`, hapus stiker + file, serta bridge kirim WhatsApp (`ourin-baileys`).
- **Validation:** Form Requests terpisah (`RegisterRequest`, `LoginRequest`, `StoreStickerRequest`, `UpdateStickerRequest`, `SendStickerRequest`) dengan respons JSON 422.
- **Testing Lengkap:** 56 test Pest (Integration/Feature Tests & Unit Tests, 167 assertions).
- **Antarmuka YUME STICKER:** Klien studio responsif (Desktop, Tablet, Mobile) dengan tema Light/Dark, pemutar audio stiker, dan inspektor respons HTTP langsung.

## Dokumentasi
- Laporan Praktikum: [LAPORAN_PRAKTIKUM.md](./LAPORAN_PRAKTIKUM.md)
- Sistem Desain: [DESIGN.md](./DESIGN.md)
- OpenAPI Interaktif: `/docs/api`

## Instalasi & Menjalankan Lokal
```bash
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
