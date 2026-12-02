# YUME GATEWAY

Konsol Praktikum REST API Manajemen Blog berbasis **Laravel 13**, **Laravel Sanctum v4**, **Pest v4**, dan antarmuka klien **Tactile Micro-UI** (Blade + Alpine.js v3 + Tailwind CSS v4 + Vite 8).

## Fitur Utama
- **Authentikasi Sanctum:** Register, Login dengan mode ability (`read`, `edit`, `delete`, `manage`), Profile, dan Logout.
- **Otorisasi Berlapis:** Middleware `abilities:blogs:*` serta validasi kepemilikan resource (`BlogOwnership` + `EnsureOwnerTrait`).
- **CRUD (BREAD) Blog:** Browse (dengan filter `?mine=1` & pencarian `?q=`), Read, Edit, Add, dan Delete.
- **Validation:** Form Request terpisah (`RegisterRequest`, `LoginRequest`, `StoreBlogRequest`, `UpdateBlogRequest`) dengan respons JSON 422.
- **Testing Lengkap:** 43 test Pest (Integration/Feature Tests & Unit Tests, 128 assertions).
- **Antarmuka YUME GATEWAY:** Klien API responsif (Desktop, Tablet, Mobile) dengan mode Light/Dark dan inspektor respons HTTP langsung.

## Laporan Praktikum
Dokumentasi lengkap praktikum tersedia di [LAPORAN_PRAKTIKUM.md](./LAPORAN_PRAKTIKUM.md), dan panduan sistem desain tersedia di [DESIGN.md](./DESIGN.md).

## Instalasi & Menjalankan Lokal
```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm run build
php artisan test --compact
php artisan serve
```

Setelah server aktif, buka `http://127.0.0.1:8000` untuk konsol **YUME GATEWAY** atau `http://127.0.0.1:8000/docs/api` untuk dokumentasi OpenAPI.
